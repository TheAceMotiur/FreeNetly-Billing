<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_guests_and_normal_users_cannot_open_admin_pages(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/admin/settings')->assertForbidden();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_open_every_admin_page(): void
    {
        $admin = $this->admin();

        foreach ([
            '/admin',
            '/admin/orders',
            '/admin/tickets',
            '/admin/forum',
            '/admin/licenses',
            '/admin/licenses/create',
            '/admin/plans',
            '/admin/plans/create',
            '/admin/users',
            '/admin/users/create',
            '/admin/webhooks',
            '/admin/settings',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_admin_can_create_and_edit_users_and_toggle_is_admin(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'is_admin' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'second@example.com')->firstOrFail();
        $this->assertTrue($user->is_admin);

        // Remove admin rights (is_admin not sent).
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Second User',
            'email' => 'second@example.com',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertFalse($user->fresh()->is_admin);

        // Admin cannot remove their own admin rights.
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_admin' => '1',
        ]);
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
        ])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_admin);

        // Admin cannot delete their own account.
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Admin can delete another user.
        $this->actingAs($admin)->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_can_manage_plans(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.plans.store'), [
            'name' => 'Agency',
            'description' => 'Many servers',
            'price_monthly' => 99,
            'price_yearly' => 990,
            'price_lifetime' => '',
            'max_ips' => 25,
            'allows_api' => '1',
            'features' => "25 server IPs\nWhite label",
            'is_active' => '1',
            'sort_order' => 4,
            'polar_product_monthly' => 'prod-monthly',
        ])->assertRedirect(route('admin.plans.index'));

        $plan = Plan::where('slug', 'agency')->firstOrFail();
        $this->assertSame(25, $plan->max_ips);
        $this->assertTrue($plan->allows_api);
        $this->assertFalse($plan->allows_reseller);
        $this->assertSame(['25 server IPs', 'White label'], $plan->features);
        $this->assertSame('prod-monthly', $plan->polar_product_monthly);

        $this->actingAs($admin)->put(route('admin.plans.update', $plan), [
            'name' => 'Agency Plus',
            'price_monthly' => 120,
            'price_yearly' => 1200,
            'price_lifetime' => 499,
            'max_ips' => 30,
            'is_active' => '1',
            'sort_order' => 5,
        ])->assertRedirect(route('admin.plans.index'));
        $this->assertSame('Agency Plus', $plan->fresh()->name);
        $this->assertSame(30, $plan->fresh()->max_ips);

        // Unused plan can be deleted; a plan with orders cannot.
        $this->actingAs($admin)->delete(route('admin.plans.destroy', $plan))->assertRedirect(route('admin.plans.index'));
        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);

        // Edit page opens and saves the Polar product IDs.
        Plan::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price_monthly' => 9,
            'price_yearly' => 90,
            'max_ips' => 1,
            'is_active' => false,
        ]);
        $pro = Plan::where('slug', 'pro')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.plans.index'))->assertOk()->assertDontSee('Starter');
        $this->actingAs($admin)->get(route('admin.plans.edit', $pro))->assertOk()->assertSee('Polar product IDs');

        $this->actingAs($admin)->put(route('admin.plans.update', $pro), [
            'name' => 'Pro',
            'description' => 'Pro plan',
            'price_monthly' => 20,
            'price_yearly' => 216,
            'max_ips' => 5,
            'allows_api' => '1',
            'features' => "5 server IPs\nAPI access",
            'is_active' => '1',
            'sort_order' => 2,
            'polar_product_monthly' => 'prod-pro-monthly',
            'polar_product_yearly' => 'prod-pro-yearly',
        ])->assertRedirect(route('admin.plans.index'));

        $pro->refresh();
        $this->assertSame('prod-pro-monthly', $pro->polar_product_monthly);
        $this->assertSame('prod-pro-yearly', $pro->polar_product_yearly);
        $this->assertSame(['5 server IPs', 'API access'], $pro->features);

        $free = Plan::where('slug', 'free')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.licenses.store'), [
            'plan_id' => $free->id,
            'customer_email' => 'jane@example.com',
            'billing_cycle' => 'monthly',
        ]);
        $this->actingAs($admin)->delete(route('admin.plans.destroy', $free))->assertSessionHas('error');
        $this->assertDatabaseHas('plans', ['id' => $free->id]);
    }

    public function test_admin_can_issue_license_change_ip_and_extend(): void
    {
        $admin = $this->admin();
        $plan = Plan::where('slug', 'free')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.licenses.store'), [
            'plan_id' => $plan->id,
            'customer_email' => 'client@example.com',
            'billing_cycle' => 'monthly',
        ])->assertRedirect();

        $license = License::firstOrFail();
        $this->assertTrue($license->isUsable());
        $expires = $license->expires_at->copy();

        // Admin extends by one year.
        $this->actingAs($admin)->post(route('admin.licenses.extend', $license), [
            'billing_cycle' => 'yearly',
        ])->assertRedirect();
        $this->assertTrue($license->fresh()->expires_at->gt($expires));

        // Customer activates an IP through the API.
        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
        ])->assertOk();

        $activation = $license->activations()->firstOrFail();

        // Admin changes the IP.
        $this->actingAs($admin)->post(route('admin.licenses.activations.ip', [$license, $activation->id]), [
            'new_ip' => '198.51.100.7',
        ])->assertRedirect();

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
            'ip' => '198.51.100.7',
        ])->assertOk()->assertJson(['valid' => true]);

        $this->assertSame('198.51.100.7', $license->activations()->first()->ip_address);
    }

    public function test_admin_settings_control_billing_config(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'payment_gateway' => 'polar_live',
            'currency' => 'eur',
            'license_prefix' => 'fnet',
            'pending_order_cancel_days' => 10,
            'polar_sandbox_access_token' => 'polar_oat_sandbox',
            'polar_sandbox_webhook_secret' => 'whsec_c2FuZGJveA==',
            'polar_live_access_token' => 'polar_oat_saved',
            'polar_live_webhook_secret' => 'whsec_c2F2ZWQ=',
            'update_token' => 'github_pat_saved',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('polar_live', Setting::getValue('payment_gateway'));
        $this->assertSame('EUR', Setting::getValue('currency'));
        $this->assertSame('FNET', Setting::getValue('license_prefix'));
        $this->assertSame('10', (string) Setting::getValue('pending_order_cancel_days'));
        $this->assertSame('polar_oat_sandbox', Setting::getValue('polar_sandbox_access_token'));
        $this->assertSame('polar_oat_saved', Setting::getValue('polar_live_access_token'));
        $this->assertSame('github_pat_saved', Setting::getValue('update_token'));

        // Blank secrets keep the saved values.
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'payment_gateway' => 'polar_live',
            'currency' => 'USD',
            'license_prefix' => 'FNET',
            'polar_sandbox_access_token' => '',
            'polar_sandbox_webhook_secret' => '',
            'polar_live_access_token' => '',
            'polar_live_webhook_secret' => '',
            'update_token' => '',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('polar_oat_sandbox', Setting::getValue('polar_sandbox_access_token'));
        $this->assertSame('polar_oat_saved', Setting::getValue('polar_live_access_token'));
        $this->assertSame('github_pat_saved', Setting::getValue('update_token'));

        // A fresh app boot applies the saved settings to config (as on a new request).
        (new \App\Providers\AppServiceProvider($this->app))->boot();
        $this->assertSame('polar_live', config('billing.payment_gateway'));
        $this->assertSame('https://sandbox-api.polar.sh/v1', config('billing.polar.sandbox.api_url'));
        $this->assertSame('https://api.polar.sh/v1', config('billing.polar.live.api_url'));
        $this->assertSame('polar_oat_sandbox', config('billing.polar.sandbox.access_token'));
        $this->assertSame('polar_oat_saved', config('billing.polar.live.access_token'));
        $this->assertSame('github_pat_saved', config('billing.update_token'));

        // Manual and demo gateways are not accepted.
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'payment_gateway' => 'manual',
            'currency' => 'USD',
            'license_prefix' => 'FNET',
        ])->assertSessionHasErrors('payment_gateway');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'payment_gateway' => 'polar_sandbox',
            'currency' => 'USD',
            'license_prefix' => 'FNET',
            'clear_polar_sandbox_access_token' => '1',
            'clear_polar_live_access_token' => '1',
            'clear_update_token' => '1',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('polar_sandbox', Setting::getValue('payment_gateway'));
        $this->assertSame('', Setting::getValue('polar_sandbox_access_token'));
        $this->assertSame('', Setting::getValue('polar_live_access_token'));
        $this->assertSame('', Setting::getValue('update_token'));
    }

    public function test_admin_dashboard_orders_licenses_and_users_have_filters_and_export(): void
    {
        $admin = $this->admin();
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $paid = Order::create([
            'order_number' => 'ORD-PAID-1001',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $pending = Order::create([
            'order_number' => 'ORD-PEND-2002',
            'plan_id' => $plan->id,
            'billing_cycle' => 'yearly',
            'customer_name' => 'Bob Smith',
            'customer_email' => 'bob@example.com',
            'amount' => 216,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        // Dashboard range filter and new report cards.
        $this->actingAs($admin)->get(route('admin.dashboard', ['range' => '7']))
            ->assertOk()->assertSee('Last 7 days')->assertSee('Revenue by month')->assertSee('Top plans by revenue');

        // Orders search, status, plan and date filters.
        $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'paid', 'q' => 'jane']))
            ->assertOk()->assertSee($paid->order_number)->assertDontSee($pending->order_number);
        $this->actingAs($admin)->get(route('admin.orders.index', ['plan_id' => $plan->id, 'from' => now()->subDay()->toDateString()]))
            ->assertOk()->assertSee($paid->order_number)->assertSee($pending->order_number);
        $this->actingAs($admin)->get(route('admin.orders.index', ['to' => now()->subYear()->toDateString()]))
            ->assertOk()->assertDontSee($paid->order_number);

        $export = $this->actingAs($admin)->get(route('admin.orders.export', ['status' => 'paid']));
        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('ORD-PAID-1001', $csv);
        $this->assertStringNotContainsString('ORD-PEND-2002', $csv);

        // License filters and export.
        $active = License::create([
            'order_id' => $paid->id,
            'plan_id' => $plan->id,
            'license_key' => 'FNET-AAAA-BBBB-CCCC-DDDD',
            'customer_email' => 'jane@example.com',
            'status' => 'active',
            'expires_at' => now()->addMonth(),
            'max_ips' => 5,
        ]);
        $revoked = License::create([
            'order_id' => $pending->id,
            'plan_id' => $plan->id,
            'license_key' => 'FNET-EEEE-FFFF-GGGG-HHHH',
            'customer_email' => 'bob@example.com',
            'status' => 'revoked',
            'expires_at' => now()->addMonth(),
            'max_ips' => 5,
        ]);

        $this->actingAs($admin)->get(route('admin.licenses.index', ['status' => 'revoked']))
            ->assertOk()->assertSee($revoked->license_key)->assertDontSee($active->license_key);
        $this->actingAs($admin)->get(route('admin.licenses.index', ['status' => 'active', 'plan_id' => $plan->id, 'q' => 'jane']))
            ->assertOk()->assertSee($active->license_key)->assertDontSee($revoked->license_key);

        $licenseCsv = $this->actingAs($admin)->get(route('admin.licenses.export', ['status' => 'active']))->streamedContent();
        $this->assertStringContainsString('FNET-AAAA-BBBB-CCCC-DDDD', $licenseCsv);
        $this->assertStringNotContainsString('FNET-EEEE-FFFF-GGGG-HHHH', $licenseCsv);

        // User role and search filters, plus last login after admin sign in.
        $customer = User::factory()->create(['name' => 'Customer One', 'email' => 'customer@example.com', 'is_admin' => false]);
        $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'admin']))
            ->assertOk()->assertSee($admin->email)->assertDontSee($customer->email);
        $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'Customer One']))
            ->assertOk()->assertSee($customer->email)->assertDontSee($admin->email);

        auth()->logout();
        $loginAdmin = User::factory()->create(['email' => 'login-admin@example.com', 'password' => 'secret1234', 'is_admin' => true]);
        $this->assertNull($loginAdmin->last_login_at);
        $this->post(route('admin.login.submit'), ['email' => 'login-admin@example.com', 'password' => 'secret1234'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertNotNull($loginAdmin->fresh()->last_login_at);
    }

    public function test_admin_can_cancel_paid_order_and_polar_subscription(): void
    {
        config([
            'billing.payment_gateway' => 'polar_live',
            'billing.polar.live.access_token' => 'polar_oat_live',
        ]);

        $admin = $this->admin();
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORD-PAID-SUB-1',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'paid',
            'payment_method' => 'polar_live',
            'paid_at' => now(),
            'polar_subscription_id' => 'sub-1234',
        ]);
        $license = License::create([
            'order_id' => $order->id,
            'plan_id' => $plan->id,
            'license_key' => 'FNET-SUBC-AAAA-BBBB-CCCC',
            'customer_email' => 'jane@example.com',
            'status' => 'active',
            'expires_at' => now()->addMonth(),
            'max_ips' => 5,
        ]);

        // First Polar call fails and keeps the live order active so the admin can retry.
        Http::fakeSequence('api.polar.sh/v1/subscriptions/*')
            ->push(['detail' => 'Polar is down'], 500)
            ->push(['id' => 'sub-1234', 'status' => 'canceled'], 200);

        $this->actingAs($admin)->post(route('admin.orders.cancel', $order))->assertSessionHas('error');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('active', $license->fresh()->status);
        $this->actingAs($admin)->post(route('admin.orders.cancel', $order), ['notes' => 'Customer request'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('revoked', $license->fresh()->status);
        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && $request->url() === 'https://api.polar.sh/v1/subscriptions/sub-1234');
    }

    public function test_sandbox_order_can_cancel_locally_when_polar_fails(): void
    {
        config([
            'billing.payment_gateway' => 'polar_sandbox',
            'billing.polar.sandbox.access_token' => 'polar_oat_sandbox',
        ]);

        $admin = $this->admin();
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORD-SANDBOX-CANCEL',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Sandbox Buyer',
            'customer_email' => 'sandbox@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'paid',
            'payment_method' => 'polar_sandbox',
            'paid_at' => now(),
            'polar_subscription_id' => 'sub-sandbox-locked',
        ]);
        $license = License::create([
            'order_id' => $order->id,
            'plan_id' => $plan->id,
            'license_key' => 'FNET-SAND-AAAA-BBBB-CCCC',
            'customer_email' => 'sandbox@example.com',
            'status' => 'active',
            'expires_at' => now()->addMonth(),
            'max_ips' => 5,
        ]);

        Http::fake([
            'sandbox-api.polar.sh/v1/subscriptions/*' => Http::response(['error' => 'SubscriptionLocked', 'detail' => 'Subscription is pending an update.'], 409),
        ]);

        $this->actingAs($admin)->post(route('admin.orders.cancel', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertStringContainsString('Polar cancel failed', (string) $order->notes);
    }

    public function test_live_order_can_force_cancel_when_polar_fails(): void
    {
        config([
            'billing.payment_gateway' => 'polar_live',
            'billing.polar.live.access_token' => 'polar_oat_live',
        ]);

        $admin = $this->admin();
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $order = Order::create([
            'order_number' => 'ORD-LIVE-FORCE',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Live Buyer',
            'customer_email' => 'live@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'paid',
            'payment_method' => 'polar_live',
            'paid_at' => now(),
            'polar_subscription_id' => 'sub-live-locked',
        ]);

        Http::fake([
            'api.polar.sh/v1/subscriptions/*' => Http::response(['detail' => 'Polar is down'], 500),
        ]);

        $this->actingAs($admin)->post(route('admin.orders.cancel', $order))->assertSessionHas('error');
        $this->assertSame('paid', $order->fresh()->status);

        $this->actingAs($admin)->post(route('admin.orders.cancel', $order), ['force' => '1'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('error');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertStringContainsString('Polar cancel failed', (string) $order->fresh()->notes);
    }

    public function test_old_pending_orders_cancel_automatically_and_cancelled_orders_can_be_deleted(): void
    {
        $admin = $this->admin();
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $old = Order::create([
            'order_number' => 'ORD-OLD-1',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Old Buyer',
            'customer_email' => 'old@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'pending',
        ]);
        $old->forceFill(['created_at' => now()->subDays(8)])->save();
        $fresh = Order::create([
            'order_number' => 'ORD-NEW-1',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'New Buyer',
            'customer_email' => 'new@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->assertSame('cancelled', $old->fresh()->status);
        $this->assertSame('pending', $fresh->fresh()->status);

        // A pending order cannot be deleted.
        $this->actingAs($admin)->delete(route('admin.orders.destroy', $fresh))->assertSessionHas('error');
        $this->assertDatabaseHas('orders', ['id' => $fresh->id]);

        // Deleting a cancelled paid order removes its license too.
        $paidCancelled = Order::create([
            'order_number' => 'ORD-CANC-2',
            'plan_id' => $plan->id,
            'billing_cycle' => 'yearly',
            'customer_name' => 'Cancel Buyer',
            'customer_email' => 'cancel@example.com',
            'amount' => 216,
            'currency' => 'USD',
            'status' => 'cancelled',
        ]);
        $license = License::create([
            'order_id' => $paidCancelled->id,
            'plan_id' => $plan->id,
            'license_key' => 'FNET-DELE-AAAA-BBBB-CCCC',
            'customer_email' => 'cancel@example.com',
            'status' => 'revoked',
            'expires_at' => now()->addYear(),
            'max_ips' => 5,
        ]);

        $this->actingAs($admin)->delete(route('admin.orders.destroy', $paidCancelled))
            ->assertRedirect(route('admin.orders.index'));
        $this->assertDatabaseMissing('orders', ['id' => $paidCancelled->id]);
        $this->assertDatabaseMissing('licenses', ['id' => $license->id]);

        // Setting 0 turns automatic cancel off.
        Setting::setValue('pending_order_cancel_days', '0');
        $anotherOld = Order::create([
            'order_number' => 'ORD-OLD-2',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Old Buyer 2',
            'customer_email' => 'old2@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'pending',
        ]);
        $anotherOld->forceFill(['created_at' => now()->subDays(30)])->save();
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->assertSame('pending', $anotherOld->fresh()->status);
    }

    public function test_admin_can_sync_and_delete_plan_products_in_polar(): void
    {
        config([
            'billing.payment_gateway' => 'polar_sandbox',
            'billing.polar.sandbox.access_token' => 'polar_oat_sandbox',
        ]);

        $admin = $this->admin();
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $plan->update(['polar_product_monthly' => null, 'polar_product_yearly' => null]);

        $created = 0;
        Http::fake([
            'sandbox-api.polar.sh/v1/products/' => function ($request) use (&$created) {
                if ($request->method() === 'POST') {
                    $created++;

                    return Http::response(['id' => $created === 1 ? 'prod-monthly-new' : 'prod-yearly-new'], 201);
                }

                return Http::response(['ok' => true], 200);
            },
            'sandbox-api.polar.sh/v1/products/*' => function ($request) {
                if ($request->method() === 'DELETE') {
                    return Http::response('', 204);
                }

                return Http::response(['id' => 'prod-monthly-new'], 200);
            },
        ]);

        $this->actingAs($admin)->post(route('admin.plans.sync-polar', $plan))->assertRedirect();

        $plan->refresh();
        $this->assertSame('prod-monthly-new', $plan->polar_product_monthly);
        $this->assertSame('prod-yearly-new', $plan->polar_product_yearly);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['name'] === 'Pro — Monthly'
            && $request['recurring_interval'] === 'month'
            && $request['prices'][0]['price_amount'] === 2000);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['recurring_interval'] === 'year'
            && $request['prices'][0]['price_amount'] === 21600);

        // Saving again updates the existing products in Polar.
        $this->actingAs($admin)->put(route('admin.plans.update', $plan), [
            'name' => 'Pro Plus',
            'description' => 'New description',
            'price_monthly' => 25,
            'price_yearly' => 250,
            'max_ips' => 5,
            'allows_api' => '1',
            'features' => "5 server IPs\nAPI access",
            'is_active' => '1',
            'sort_order' => 2,
            'sync_polar' => '1',
        ])->assertRedirect(route('admin.plans.index'));

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_contains($request->url(), '/products/prod-monthly-new')
            && $request['prices'][0]['price_amount'] === 2500);

        // Deleting an unused plan also deletes its Polar products.
        $unused = Plan::create([
            'name' => 'Extra',
            'slug' => 'extra',
            'price_monthly' => 5,
            'price_yearly' => 50,
            'max_ips' => 1,
            'is_active' => false,
            'polar_product_monthly' => 'prod-extra',
        ]);
        $this->actingAs($admin)->delete(route('admin.plans.destroy', $unused))->assertRedirect(route('admin.plans.index'));
        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && $request->url() === 'https://sandbox-api.polar.sh/v1/products/prod-extra');
    }

    public function test_admin_can_refund_order_and_refresh_subscription_in_polar(): void
    {
        config([
            'billing.payment_gateway' => 'polar_sandbox',
            'billing.polar.sandbox.access_token' => 'polar_oat_sandbox',
        ]);

        $admin = $this->admin();
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $makeOrder = function (string $number) use ($plan) {
            $order = Order::create([
                'order_number' => $number,
                'plan_id' => $plan->id,
                'billing_cycle' => 'monthly',
                'customer_name' => 'Jane Doe',
                'customer_email' => 'jane@example.com',
                'amount' => 20,
                'currency' => 'USD',
                'status' => 'paid',
                'payment_method' => 'polar_sandbox',
                'paid_at' => now(),
                'polar_order_id' => 'polar-order-'.$number,
                'polar_subscription_id' => 'polar-sub-'.$number,
            ]);

            $license = License::create([
                'order_id' => $order->id,
                'plan_id' => $plan->id,
                'license_key' => 'FNET-'.substr(md5($number), 0, 4).'-AAAA-BBBB-CCCC',
                'customer_email' => 'jane@example.com',
                'status' => 'active',
                'expires_at' => now()->addMonth(),
                'max_ips' => 5,
            ]);

            return [$order, $license];
        };

        [$order, $license] = $makeOrder('REFUND-FULL');

        $refunds = 0;
        Http::fake([
            'sandbox-api.polar.sh/v1/refunds/' => function ($request) use (&$refunds) {
                $refunds++;

                return Http::response(['id' => 'refund-'.$refunds, 'status' => 'pending'], 201);
            },
            'sandbox-api.polar.sh/v1/subscriptions/polar-sub-REFUND-FULL' => Http::response(['id' => 'polar-sub-REFUND-FULL', 'status' => 'canceled'], 200),
            'sandbox-api.polar.sh/v1/subscriptions/*' => Http::response([
                'id' => 'polar-sub-REFUND-PART',
                'status' => 'active',
                'current_period_end' => '2027-03-01T00:00:00Z',
            ], 200),
        ]);

        $this->actingAs($admin)->post(route('admin.orders.refund', $order), [
            'amount' => '20.00',
            'reason' => 'customer_request',
            'comment' => 'Asked for a refund',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('refunded', $order->status);
        $this->assertSame('20.00', $order->refund_amount);
        $this->assertSame('refund-1', $order->polar_refund_id);
        $this->assertSame('revoked', $license->fresh()->status);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://sandbox-api.polar.sh/v1/refunds/'
            && $request['order_id'] === 'polar-order-REFUND-FULL'
            && $request['amount'] === 2000
            && $request['reason'] === 'customer_request');
        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && $request->url() === 'https://sandbox-api.polar.sh/v1/subscriptions/polar-sub-REFUND-FULL');

        // A partial refund keeps the order active and the license working.
        [$partial, $partialLicense] = $makeOrder('REFUND-PART');

        $this->actingAs($admin)->post(route('admin.orders.refund', $partial), [
            'amount' => '5.00',
            'reason' => 'service_disruption',
        ])->assertRedirect();

        $partial->refresh();
        $this->assertSame('paid', $partial->status);
        $this->assertSame('5.00', $partial->refund_amount);
        $this->assertSame('active', $partialLicense->fresh()->status);

        // Refreshing the subscription reads Polar and updates the license end date.
        $this->actingAs($admin)->post(route('admin.orders.sync-polar', $partial))->assertSessionHas('status');
        $this->assertSame('2027-03-01', $partialLicense->fresh()->expires_at->format('Y-m-d'));

        // Cancel does not refund. A cancelled order still shows the refund option.
        [$cancelled, $cancelledLicense] = $makeOrder('CANCEL-THEN-REFUND');
        $this->actingAs($admin)->post(route('admin.orders.cancel', $cancelled))->assertRedirect(route('admin.orders.show', $cancelled));
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertSame('revoked', $cancelledLicense->fresh()->status);
        $this->assertSame(2, $refunds);
        $this->assertSame('0.00', $cancelled->fresh()->refund_amount);

        $this->actingAs($admin)->get(route('admin.orders.show', $cancelled))->assertOk()->assertSee('Refund in Polar');

        $this->actingAs($admin)->post(route('admin.orders.refund', $cancelled), [
            'amount' => '20.00',
            'reason' => 'customer_request',
        ])->assertRedirect();

        $cancelled->refresh();
        $this->assertSame('refunded', $cancelled->status);
        $this->assertSame('20.00', $cancelled->refund_amount);
        $this->assertSame('refund-3', $cancelled->polar_refund_id);
    }

    public function test_issue_license_form_hides_old_starter_and_lifetime_plans(): void
    {
        $admin = $this->admin();

        $starter = Plan::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price_monthly' => 5,
            'price_yearly' => 50,
            'max_ips' => 1,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        Plan::create([
            'name' => 'Lifetime',
            'slug' => 'lifetime',
            'price_monthly' => 99,
            'price_yearly' => 990,
            'price_lifetime' => 199,
            'max_ips' => 10,
            'is_active' => true,
            'sort_order' => 10,
        ]);

        $this->actingAs($admin)->get(route('admin.licenses.create'))
            ->assertOk()
            ->assertSee('Free (max 1 IPs)')
            ->assertSee('Pro (max 5 IPs)')
            ->assertDontSee('Starter')
            ->assertDontSee('Lifetime');

        $this->actingAs($admin)->post(route('admin.licenses.store'), [
            'plan_id' => $starter->id,
            'customer_email' => 'old@example.com',
            'billing_cycle' => 'monthly',
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('licenses', 0);
    }

    public function test_admin_can_test_polar_connection_and_run_migrations(): void
    {
        $admin = $this->admin();

        config([
            'billing.payment_gateway' => 'polar_sandbox',
            'billing.polar.sandbox.access_token' => 'polar_oat_sandbox',
            'billing.polar.sandbox.webhook_secret' => 'whsec_c2VjcmV0',
        ]);

        Http::fakeSequence('sandbox-api.polar.sh/v1/products/*')
            ->push(['items' => [['id' => 'prod-1']]], 200)
            ->push(['detail' => 'Invalid token'], 401);

        $this->actingAs($admin)->post(route('admin.settings.test-polar'))
            ->assertRedirect()
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'Polar sandbox token works'));

        $this->actingAs($admin)->post(route('admin.settings.test-polar'))
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'Invalid token'));

        $this->actingAs($admin)->post(route('admin.settings.migrate'))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'migrations are done'));
    }

    public function test_admin_can_sync_all_subscriptions_from_polar(): void
    {
        $admin = $this->admin();
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $order = Order::create([
            'order_number' => 'ORD-SYNC-ALL',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Sync User',
            'customer_email' => 'sync@example.com',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'paid',
            'payment_method' => 'polar_sandbox',
            'paid_at' => now(),
            'polar_subscription_id' => 'sub-sync-1',
        ]);
        $license = License::create([
            'order_id' => $order->id,
            'plan_id' => $plan->id,
            'license_key' => 'FNET-SYNC-AAAA-BBBB-CCCC',
            'customer_email' => 'sync@example.com',
            'status' => 'active',
            'expires_at' => now()->addMonth(),
            'max_ips' => 5,
        ]);

        config([
            'billing.payment_gateway' => 'polar_sandbox',
            'billing.polar.sandbox.access_token' => 'polar_oat_sandbox',
        ]);

        Http::fake([
            'sandbox-api.polar.sh/v1/subscriptions/sub-sync-1' => Http::response([
                'id' => 'sub-sync-1',
                'status' => 'active',
                'current_period_end' => '2027-06-15T00:00:00Z',
            ], 200),
        ]);

        $this->actingAs($admin)->post(route('admin.licenses.sync-subscriptions'))
            ->assertRedirect()
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'Checked: 1') || str_contains($message, 'checked: 1'));

        $this->assertSame('2027-06-15', $license->fresh()->expires_at->format('Y-m-d'));
    }
}
