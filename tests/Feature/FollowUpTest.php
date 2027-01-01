<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseNotification;
use App\Models\Order;
use App\Models\PanelNotice;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\LicenseActivityNotification;
use App\Notifications\LicenseLifecycleNotification;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FollowUpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
        config([
            'billing.payment_gateway' => 'polar_sandbox',
            'billing.polar.sandbox.access_token' => 'polar_oat_test',
            'billing.polar.sandbox.webhook_secret' => 'whsec_'.base64_encode('test-webhook-secret'),
            'billing.polar.live.access_token' => '',
            'billing.polar.live.webhook_secret' => '',
            'billing.update_token' => 'github_pat_test',
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function makeLicense(string $email = 'customer@example.com', ?string $expiresAt = null): License
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $order = Order::create([
            'order_number' => 'FN-TEST-'.uniqid(),
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Test Customer',
            'customer_email' => $email,
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'paid',
            'payment_method' => 'polar_sandbox',
            'paid_at' => now(),
        ]);

        return License::create([
            'order_id' => $order->id,
            'plan_id' => $plan->id,
            'license_key' => 'FNET-'.strtoupper(bin2hex(random_bytes(6))),
            'customer_email' => $email,
            'status' => 'active',
            'expires_at' => $expiresAt ? now()->addDays((int) $expiresAt) : now()->addDays(20),
            'max_ips' => 5,
        ]);
    }

    public function test_activation_binds_instance_and_returns_signed_notices(): void
    {
        $license = $this->makeLicense();
        PanelNotice::create([
            'title' => 'Security update',
            'body' => 'Please update the panel.',
            'level' => 'warning',
            'is_active' => true,
        ]);
        Notification::fake();

        $response = $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
            'domain' => 'panel.example.com',
            'instance_id' => 'instance-abc',
            'version' => '1.54.0',
        ])->assertOk()->assertJsonPath('activated', true)
            ->assertJsonPath('instance_id', 'instance-abc')
            ->assertJsonPath('notices.0.title', 'Security update');

        $secret = $response->json('instance_secret');
        $signature = $response->json('signature');
        $this->assertNotEmpty($secret);
        $this->assertNotEmpty($signature);

        $expected = hash_hmac('sha256', implode('|', [
            $license->license_key,
            'active',
            'pro',
            now()->addDays(20)->toIso8601String(),
            '5',
            '1',
            '1',
        ]), $secret);

        $this->assertSame($expected, $signature);

        $activation = LicenseActivation::where('instance_id', 'instance-abc')->firstOrFail();
        $this->assertSame('1.54.0', $activation->panel_version);
        $this->assertSame('203.0.113.10', $activation->ip_address);
        $this->assertDatabaseHas('license_activation_events', [
            'license_id' => $license->id,
            'event' => 'activated',
        ]);
        Notification::assertSentOnDemand(LicenseActivityNotification::class);
    }

    public function test_validate_rejects_a_different_instance_and_updates_heartbeat(): void
    {
        $license = $this->makeLicense();
        Notification::fake();

        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
            'instance_id' => 'instance-one',
        ])->assertOk();

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
            'instance_id' => 'instance-two',
        ])->assertOk()->assertJsonPath('valid', false)->assertJsonPath('reason', 'instance_mismatch');

        $this->assertDatabaseHas('license_activation_events', [
            'license_id' => $license->id,
            'event' => 'instance_mismatch',
        ]);

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
            'instance_id' => 'instance-one',
            'version' => '1.55.0',
            'info' => ['php' => '8.3'],
        ])->assertOk()->assertJsonPath('valid', true)->assertJsonStructure(['signature']);

        $activation = LicenseActivation::where('instance_id', 'instance-one')->firstOrFail();
        $this->assertSame('1.55.0', $activation->panel_version);
        $this->assertSame('8.3', $activation->panel_info['php']);
        $this->assertNotNull($activation->last_seen_at);
    }

    public function test_fleet_page_lists_servers_and_can_filter_stale_ones(): void
    {
        $license = $this->makeLicense();
        Notification::fake();

        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
            'domain' => 'panel.example.com',
            'instance_id' => 'instance-abc',
            'version' => '1.54.0',
        ])->assertOk();

        $activation = LicenseActivation::firstOrFail();
        $activation->update(['last_seen_at' => now()->subDays(2)]);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/fleet')
            ->assertOk()
            ->assertSee('Installed servers')
            ->assertSee('203.0.113.10')
            ->assertSee('1.54.0');

        $this->actingAs($admin)->get('/admin/fleet?filter=stale')->assertOk()->assertSee('203.0.113.10');
    }

    public function test_admin_can_manage_panel_notices(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/notices')->assertOk()->assertSee('Messages for the panel');

        $this->actingAs($admin)->post('/admin/notices', [
            'title' => 'Maintenance',
            'body' => 'We will update later.',
            'level' => 'info',
            'is_active' => 1,
        ])->assertRedirect(route('admin.notices.index'));

        $notice = PanelNotice::firstOrFail();
        $this->assertTrue($notice->is_active);

        $this->actingAs($admin)->post(route('admin.notices.toggle', $notice))->assertRedirect();
        $this->assertFalse($notice->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.notices.destroy', $notice))->assertRedirect();
        $this->assertDatabaseCount('panel_notices', 0);
    }

    public function test_lifecycle_command_sends_reminders_and_expired_notice_once(): void
    {
        Notification::fake();

        $soon = $this->makeLicense('soon@example.com', '3');
        $expired = $this->makeLicense('old@example.com');
        $expired->update(['expires_at' => now()->subDay()]);

        $this->artisan('licenses:lifecycle-emails')->assertSuccessful();

        Notification::assertSentOnDemand(LicenseLifecycleNotification::class);
        Notification::assertSentOnDemand(LicenseLifecycleNotification::class, function ($notification, $channels, $notifiable) {
            return $notifiable->routes['mail'] === 'soon@example.com' && $notification->type === 'expiry_3';
        });
        Notification::assertSentOnDemand(LicenseLifecycleNotification::class, function ($notification, $channels, $notifiable) {
            return $notifiable->routes['mail'] === 'old@example.com' && $notification->type === 'expired';
        });

        $this->assertSame(2, LicenseNotification::count());
        $this->assertSame('expired', $expired->fresh()->status);

        Notification::fake();
        $this->artisan('licenses:lifecycle-emails')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_failed_renewal_webhook_sends_a_payment_email_once_per_day(): void
    {
        Notification::fake();

        $license = $this->makeLicense();
        $license->order->update(['polar_subscription_id' => 'sub-failed-1']);

        $payload = json_encode([
            'type' => 'subscription.updated',
            'data' => ['id' => 'sub-failed-1', 'status' => 'past_due', 'product_id' => 'prod-1'],
        ]);

        $headers = $this->polarHeaders($payload, 'msg_failed_1');
        $this->call('POST', '/webhooks/polar', [], [], [], $headers, $payload)->assertStatus(202);

        Notification::assertSentOnDemand(LicenseLifecycleNotification::class, function ($notification) {
            return $notification->type === 'payment_failed' && ($notification->extra['status'] ?? null) === 'past_due';
        });
        $this->assertSame(1, LicenseNotification::where('type', 'payment_failed')->count());
    }

    public function test_billing_page_shows_renewal_and_opens_polar_customer_portal(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com', 'is_admin' => false]);
        $license = $this->makeLicense('jane@example.com', '20');

        $this->actingAs($user)->get('/account/billing')
            ->assertOk()
            ->assertSee('Billing and renewals')
            ->assertSee('Manage billing in Polar')
            ->assertSee($license->expires_at->format('Y-m-d'));

        Http::fake([
            'sandbox-api.polar.sh/v1/customers/*' => Http::response(['items' => [['id' => 'cust-1', 'email' => 'jane@example.com']]]),
            'sandbox-api.polar.sh/v1/customer-sessions/*' => Http::response(['customer_portal_url' => 'https://sandbox.polar.sh/onenetly/portal?session=abc']),
        ]);

        $this->actingAs($user)->post(route('account.billing.portal'))
            ->assertRedirect('https://sandbox.polar.sh/onenetly/portal?session=abc');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/customer-sessions/')
            && $request['customer_id'] === 'cust-1');
    }

    public function test_panel_support_bundle_uploads_and_attaches_to_a_ticket(): void
    {
        $this->postJson('/api/v1/support-bundles', [
            'code' => 'ABCD123456',
            'bundle' => ['panel_version' => '1.54.0', 'php' => '8.3'],
        ])->assertCreated()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('support_bundles', ['code' => 'ABCD123456']);

        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->post('/account/tickets', [
            'subject' => 'Panel problem',
            'category' => 'technical',
            'priority' => 'normal',
            'body' => 'The panel has a problem.',
            'diagnostic_code' => 'abcd123456',
        ])->assertRedirect();

        $ticket = SupportTicket::firstOrFail();
        $this->assertSame('ABCD123456', $ticket->diagnostic_code);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Panel diagnostic report')
            ->assertSee('ABCD123456')
            ->assertSee('1.54.0');

        $this->actingAs($user)->post('/account/tickets', [
            'subject' => 'Bad code',
            'category' => 'technical',
            'priority' => 'normal',
            'body' => 'Hello',
            'diagnostic_code' => 'NOPE123456',
        ])->assertSessionHasErrors('diagnostic_code');
    }

    public function test_panel_release_proxy_lists_releases_and_checksum_matches_download(): void
    {
        $fakeArchive = str_repeat('panel-archive-bytes', 10);
        $hash = hash('sha256', $fakeArchive);

        Http::fake([
            'api.github.com/repos/TheAceMotiur/OneNetly/releases*' => Http::response([
                ['tag_name' => 'v1.54.0', 'name' => 'v1.54.0', 'published_at' => '2027-01-02T00:00:00Z', 'prerelease' => false],
            ]),
            'api.github.com/repos/TheAceMotiur/OneNetly/tarball/v1.54.0' => Http::response($fakeArchive),
        ]);

        $list = $this->getJson('/api/v1/panel/releases')->assertOk()->assertJsonPath('0.tag_name', 'v1.54.0');
        $downloadUrl = $list->json('0.download_url');

        $this->assertStringContainsString('/api/v1/panel/download/v1.54.0', $downloadUrl);

        $this->getJson('/api/v1/panel/download/v1.54.0/checksum')
            ->assertOk()
            ->assertJson(['tag' => 'v1.54.0', 'sha256' => $hash]);

        $this->get('/api/v1/panel/download/v1.54.0')
            ->assertOk()
            ->assertHeader('X-Checksum-Sha256', $hash);
    }

    /**
     * @return array<string, string>
     */
    private function polarHeaders(string $payload, string $id): array
    {
        $timestamp = (string) time();
        $secret = base64_decode(substr((string) config('billing.polar.sandbox.webhook_secret'), 6));
        $signature = base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$payload, $secret, true));

        return [
            'HTTP_WEBHOOK_ID' => $id,
            'HTTP_WEBHOOK_TIMESTAMP' => $timestamp,
            'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.$signature,
            'CONTENT_TYPE' => 'application/json',
        ];
    }
}
