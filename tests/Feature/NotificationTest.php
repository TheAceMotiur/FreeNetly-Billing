<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\OrderPaidNotification;
use App\Notifications\TestEmailNotification;
use App\Services\BillingService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_paid_order_sends_the_license_email_to_the_customer(): void
    {
        Notification::fake();

        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $order = Order::create([
            'order_number' => 'FN-TEST-ORDER-1',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'pending',
            'payment_method' => 'polar_sandbox',
        ]);

        app(BillingService::class)->markPaid($order);

        $this->assertSame('paid', $order->fresh()->status);

        Notification::assertSentOnDemand(
            OrderPaidNotification::class,
            fn (OrderPaidNotification $notification, array $channels, object $notifiable) => ($notifiable->routes['mail'] ?? null) === 'jane@example.com'
                && $notification->order->license !== null,
        );
    }

    public function test_admin_can_send_a_test_email(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.settings.test-email'), [
            'email' => 'test@example.com',
        ])->assertRedirect()->assertSessionHas('status');

        Notification::assertSentOnDemand(
            TestEmailNotification::class,
            fn (TestEmailNotification $notification, array $channels, object $notifiable) => ($notifiable->routes['mail'] ?? null) === 'test@example.com',
        );
    }

    public function test_admin_can_save_email_and_deploy_settings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'payment_gateway' => 'polar_sandbox',
            'currency' => 'USD',
            'license_prefix' => 'FNET',
            'notification_email' => 'inbox@example.com',
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.example.com',
            'mail_port' => 587,
            'mail_scheme' => 'smtp',
            'mail_username' => 'mailer@example.com',
            'mail_password' => 'smtp-secret',
            'mail_from_address' => 'hello@example.com',
            'mail_from_name' => 'FreeNetly',
            'deploy_token' => 'deploy-secret',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('inbox@example.com', Setting::getValue('notification_email'));
        $this->assertSame('smtp', Setting::getValue('mail_mailer'));
        $this->assertSame('smtp.example.com', Setting::getValue('mail_host'));
        $this->assertSame('587', Setting::getValue('mail_port'));
        $this->assertSame('smtp-secret', Setting::getValue('mail_password'));
        $this->assertSame('deploy-secret', Setting::getValue('deploy_token'));

        // A fresh app boot applies the saved settings to config.
        (new \App\Providers\AppServiceProvider(app()))->boot();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame('587', config('mail.mailers.smtp.port'));
        $this->assertSame('mailer@example.com', config('mail.mailers.smtp.username'));
        $this->assertSame('smtp-secret', config('mail.mailers.smtp.password'));
        $this->assertSame('hello@example.com', config('mail.from.address'));
        $this->assertSame('FreeNetly', config('mail.from.name'));
        $this->assertSame('inbox@example.com', config('billing.notification_email'));
        $this->assertSame('deploy-secret', config('billing.deploy_token'));
    }

    public function test_deploy_endpoint_needs_the_token_and_runs_migrations(): void
    {
        config(['billing.deploy_token' => 'deploy-secret']);

        $this->postJson('/deploy/run')->assertForbidden();
        $this->postJson('/deploy/run', [], ['X-Deploy-Token' => 'wrong-token'])->assertForbidden();

        $this->postJson('/deploy/run', [], ['X-Deploy-Token' => 'deploy-secret'])
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['ok', 'steps' => ['vendor', 'migrate', 'cache']]);
    }

    public function test_deploy_endpoint_is_locked_when_no_token_is_saved(): void
    {
        config(['billing.deploy_token' => '']);

        $this->postJson('/deploy/run', [], ['X-Deploy-Token' => 'anything'])->assertForbidden();
    }
}
