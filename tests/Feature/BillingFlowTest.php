<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BillingFlowTest extends TestCase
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
        ]);
    }

    public function test_homepage_and_docs_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('FreeNetly')->assertSee('Buy a license');

        $this->get('/pricing')->assertOk()->assertSee('Free')->assertSee('Pro')->assertSee('20.00')->assertSee('216.00')->assertSee('Save 10%')->assertDontSee('Starter')->assertDontSee('Lifetime');

        $this->get('/docs')->assertOk()->assertSee('FreeNetly docs');

        foreach (['install', 'activation', 'api', 'billing', 'faq'] as $page) {
            $this->get('/docs/'.$page)->assertOk();
        }

        $this->get('/docs/not-a-page')->assertNotFound();
    }

    public function test_customer_can_create_an_order(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $response = $this->post(route('checkout.store', $plan->slug), [
            'billing_cycle' => 'monthly',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
        ]);

        $order = Order::firstOrFail();

        $response->assertRedirect(route('orders.show', $order->order_number));
        $this->assertSame('pending', $order->status);
        $this->assertSame('20.00', $order->amount);
    }

    public function test_plans_are_free_and_pro(): void
    {
        $free = Plan::where('slug', 'free')->firstOrFail();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $this->assertSame('0.00', $free->price_monthly);
        $this->assertSame('0.00', $free->price_yearly);
        $this->assertFalse($free->allows_api);
        $this->assertFalse($free->allows_reseller);
        $this->assertSame(1, $free->max_ips);

        $this->assertSame('20.00', $pro->price_monthly);
        $this->assertSame('216.00', $pro->price_yearly);
        $this->assertTrue($pro->allows_api);
        $this->assertTrue($pro->allows_reseller);

        $this->assertSame(2, Plan::where('is_active', true)->count());
    }

    public function test_free_plan_issues_a_license_with_no_payment(): void
    {
        $plan = Plan::where('slug', 'free')->firstOrFail();

        $response = $this->post(route('checkout.store', $plan->slug), [
            'billing_cycle' => 'monthly',
            'customer_name' => 'Free User',
            'customer_email' => 'free@example.com',
        ]);

        $order = Order::firstOrFail();

        $response->assertRedirect(route('orders.show', $order->order_number));
        $this->assertSame('paid', $order->status);
        $this->assertSame('0.00', $order->amount);

        $license = License::firstOrFail();

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
        ])->assertOk()->assertJson([
            'valid' => true,
            'plan' => 'Free',
            'max_ips' => 1,
            'allows_api' => false,
            'allows_reseller' => false,
        ]);
    }

    public function test_pro_license_reports_api_access(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $license = $this->issueLicense($plan->id, 'yearly');

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
        ])->assertOk()->assertJson([
            'valid' => true,
            'plan' => 'Pro',
            'allows_api' => true,
            'allows_reseller' => true,
        ]);

        $this->assertNotNull($license->fresh()->last_checked_at);
    }

    public function test_refund_webhooks_update_order_and_license(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $license = $this->issueLicense($plan->id, 'yearly');
        $order = $license->order;
        $order->update(['polar_order_id' => 'polar-order-ref-1', 'polar_subscription_id' => null]);

        // Partial refund keeps the order active.
        $partial = json_encode([
            'type' => 'refund.updated',
            'data' => ['id' => 'refund-1', 'order_id' => 'polar-order-ref-1', 'amount' => 500, 'status' => 'succeeded'],
        ]);
        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($partial, 'msg_ref_part_1'), $partial)->assertStatus(202);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('5.00', $order->fresh()->refund_amount);
        $this->assertSame('active', $license->fresh()->status);

        // order.refunded with the full refunded amount closes the order.
        $full = json_encode([
            'type' => 'order.refunded',
            'data' => ['id' => 'polar-order-ref-1', 'refunded_amount' => 1000, 'refunds' => [['id' => 'refund-2', 'amount' => 500, 'status' => 'succeeded']]],
        ]);
        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($full, 'msg_ref_full_1'), $full)->assertStatus(202);
        $order->refresh();
        $this->assertSame('refunded', $order->status);
        $this->assertSame('10.00', $order->refund_amount);
        $this->assertSame('revoked', $license->fresh()->status);
    }

    public function test_payment_for_cancelled_order_is_flagged_and_cancel_state_keeps_license(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $license = $this->issueLicense($plan->id, 'monthly');
        $order = $license->order;
        $order->update([
            'status' => 'cancelled',
            'polar_order_id' => 'polar-order-late-1',
            'polar_subscription_id' => 'sub-cancel-state',
        ]);

        $paid = json_encode([
            'type' => 'order.paid',
            'data' => ['id' => 'polar-order-late-1', 'metadata' => ['order_number' => $order->order_number]],
        ]);
        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($paid, 'msg_late_paid_1'), $paid)->assertStatus(202);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertStringContainsString('refund it if needed', (string) $order->fresh()->notes);

        $license->update(['status' => 'active', 'expires_at' => now()->addMonth()]);

        $canceled = json_encode([
            'type' => 'subscription.canceled',
            'data' => ['id' => 'sub-cancel-state', 'current_period_end' => '2027-04-01T00:00:00Z'],
        ]);
        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($canceled, 'msg_sub_canceled_1'), $canceled)->assertStatus(202);

        $this->assertSame('active', $license->fresh()->status);
        $this->assertSame('2027-04-01', $license->fresh()->expires_at->format('Y-m-d'));
        $this->assertStringContainsString('cancel at period end', (string) $order->fresh()->notes);
    }

    public function test_paid_order_gets_a_working_license(): void
    {
        $plan = Plan::where('slug', 'free')->firstOrFail(); // 1 IP
        $order = $this->makeOrder($plan->id, 'monthly', 'jane@example.com');

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post(route('admin.orders.pay', $order))->assertRedirect();

        $order->refresh();
        $this->assertSame('paid', $order->status);

        $license = License::firstOrFail();
        $this->assertMatchesRegularExpression('/^FNET(-[A-Z2-9]{4}){4}$/', $license->license_key);
        $this->assertTrue($license->expires_at->isFuture());

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
        ])->assertOk()->assertJson([
            'valid' => true,
            'plan' => 'Free',
            'max_ips' => 1,
            'allows_api' => false,
            'allows_reseller' => false,
        ]);
    }

    public function test_ip_activation_limit_and_validation(): void
    {
        $plan = Plan::where('slug', 'free')->firstOrFail(); // 1 IP
        $license = $this->issueLicense($plan->id, 'monthly');

        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
            'domain' => 'panel.example.com',
        ])->assertOk()->assertJson([
            'activated' => true,
            'max_ips' => 1,
            'activated_ips' => ['203.0.113.10'],
        ]);

        // Same IP again is fine.
        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
        ])->assertOk()->assertJson(['activated' => true]);

        // A second IP is rejected for a 1-IP plan.
        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.20',
        ])->assertStatus(422)->assertJson(['activated' => false, 'reason' => 'ip_limit_reached']);

        // Validating from the activated IP passes; from another IP it fails.
        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
        ])->assertOk()->assertJson(['valid' => true]);

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.20',
        ])->assertOk()->assertJson(['valid' => false, 'reason' => 'ip_not_activated']);

        // Invalid IP is rejected.
        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => 'not-an-ip',
        ])->assertStatus(422)->assertJsonValidationErrors('ip');

        $this->postJson('/api/v1/licenses/deactivate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
        ])->assertOk()->assertJson(['deactivated' => true, 'activated_ips' => []]);
    }

    public function test_revoked_license_is_rejected(): void
    {
        $plan = Plan::where('slug', 'free')->firstOrFail();
        $license = $this->issueLicense($plan->id, 'lifetime');
        $license->update(['status' => 'revoked']);

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
        ])->assertOk()->assertJson(['valid' => false, 'reason' => 'revoked']);
    }

    public function test_customer_can_change_server_ip_from_the_website(): void
    {
        $plan = Plan::where('slug', 'free')->firstOrFail();
        $license = $this->issueLicense($plan->id, 'monthly');

        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
        ])->assertOk();

        // Lookup page needs key + matching email.
        $lookup = $this->post(route('licenses.show'), [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
        ]);
        $lookup->assertOk()->assertSee('203.0.113.10')->assertSee('Change IP');

        // Wrong email cannot change the IP.
        $this->post(route('licenses.change-ip'), [
            'license_key' => $license->license_key,
            'customer_email' => 'someone@example.com',
            'old_ip' => '203.0.113.10',
            'new_ip' => '198.51.100.42',
        ])->assertRedirect(route('licenses.index'));

        $this->assertDatabaseHas('license_activations', ['license_id' => $license->id, 'ip_address' => '203.0.113.10']);

        // Correct owner changes the IP.
        $this->post(route('licenses.change-ip'), [
            'license_key' => $license->license_key,
            'customer_email' => 'jane@example.com',
            'old_ip' => '203.0.113.10',
            'new_ip' => '198.51.100.42',
        ])->assertRedirect(route('licenses.view', [
            'license_key' => $license->license_key,
            'customer_email' => 'jane@example.com',
        ]));

        $this->get(route('licenses.view', [
            'license_key' => $license->license_key,
            'customer_email' => 'jane@example.com',
        ]))->assertOk()->assertSee('198.51.100.42')->assertSee('Server IP changed');

        $this->assertDatabaseHas('license_activations', ['license_id' => $license->id, 'ip_address' => '198.51.100.42']);
        $this->assertDatabaseMissing('license_activations', ['license_id' => $license->id, 'ip_address' => '203.0.113.10']);

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
            'ip' => '198.51.100.42',
        ])->assertOk()->assertJson(['valid' => true]);

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key,
            'ip' => '203.0.113.10',
        ])->assertOk()->assertJson(['valid' => false, 'reason' => 'ip_not_activated']);
    }

    public function test_polar_checkout_redirects_and_webhook_issues_license(): void
    {
        config(['billing.payment_gateway' => 'polar_sandbox']);

        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $plan->update(['polar_product_monthly' => '11111111-1111-4111-8111-111111111111']);

        Http::fake([
            'sandbox-api.polar.sh/v1/customers/?*' => Http::response(['items' => []], 200),
            'sandbox-api.polar.sh/v1/customers/' => Http::response([
                'id' => '66666666-6666-4666-8666-666666666666',
                'email' => 'jane@example.com',
            ], 201),
            'sandbox-api.polar.sh/v1/checkouts/*' => Http::response([
                'id' => '22222222-2222-4222-8222-222222222222',
                'url' => 'https://sandbox.polar.sh/checkout/abc',
            ], 201),
        ]);

        $response = $this->post(route('checkout.store', $plan->slug), [
            'billing_cycle' => 'monthly',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
        ]);

        $response->assertRedirect('https://sandbox.polar.sh/checkout/abc');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://sandbox-api.polar.sh/v1/checkouts/'
                && $request['products'] === ['11111111-1111-4111-8111-111111111111']
                && $request['customer_id'] === '66666666-6666-4666-8666-666666666666'
                && ! isset($request['customer_email'])
                && isset($request['metadata']['order_number']);
        });

        $order = Order::firstOrFail();
        $this->assertSame('22222222-2222-4222-8222-222222222222', $order->polar_checkout_id);

        // Polar sends order.paid to the webhook.
        $payload = json_encode([
            'type' => 'order.paid',
            'data' => [
                'id' => '33333333-3333-4333-8333-333333333333',
                'customer' => ['email' => 'jane@example.com'],
                'metadata' => ['order_number' => $order->order_number],
                'subscription' => ['id' => '44444444-4444-4444-8444-444444444444'],
            ],
        ]);

        $headers = $this->polarHeaders($payload, 'msg_paid_1');

        // Bad signature is rejected.
        $this->call('POST', '/webhooks/polar', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_WEBHOOK_ID' => 'msg_bad',
            'HTTP_WEBHOOK_TIMESTAMP' => (string) time(),
            'HTTP_WEBHOOK_SIGNATURE' => 'v1,not-a-valid-signature',
        ], $payload)->assertStatus(403);

        $this->call('POST', '/webhooks/polar', [], [], [], $headers, $payload)->assertStatus(202);

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('33333333-3333-4333-8333-333333333333', $order->polar_order_id);
        $this->assertSame('44444444-4444-4444-8444-444444444444', $order->polar_subscription_id);

        $license = License::firstOrFail();
        $expiresAt = $license->expires_at->copy();

        // Same webhook id again is ignored.
        $this->call('POST', '/webhooks/polar', [], [], [], $headers, $payload)->assertStatus(202);
        $this->assertSame($expiresAt->toDateTimeString(), $license->fresh()->expires_at->toDateTimeString());

        // A renewal payment extends the license by one month.
        $renewal = json_encode([
            'type' => 'order.paid',
            'data' => [
                'id' => '55555555-5555-4555-8555-555555555555',
                'metadata' => ['order_number' => $order->order_number],
                'subscription' => ['id' => '44444444-4444-4444-8444-444444444444'],
            ],
        ]);
        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($renewal, 'msg_renewal_1'), $renewal)->assertStatus(202);
        $this->assertTrue($license->fresh()->expires_at->greaterThan($expiresAt));

        // subscription.revoked revokes the license.
        $revoked = json_encode([
            'type' => 'subscription.revoked',
            'data' => ['id' => '44444444-4444-4444-8444-444444444444'],
        ]);
        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($revoked, 'msg_revoked_1'), $revoked)->assertStatus(202);
        $this->assertSame('revoked', $license->fresh()->status);
    }

    public function test_customer_can_switch_between_monthly_and_yearly(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $plan->update([
            'polar_product_monthly' => '11111111-1111-4111-8111-111111111111',
            'polar_product_yearly' => '22222222-2222-4222-8222-222222222222',
        ]);

        $license = $this->issueLicense($plan->id, 'monthly');
        $order = $license->order;
        $order->update(['polar_subscription_id' => '44444444-4444-4444-8444-444444444444']);

        $yearEnd = now()->addYear()->startOfSecond();
        $monthEnd = now()->addMonth()->startOfSecond();

        Http::fake([
            'sandbox-api.polar.sh/v1/subscriptions/*' => function ($request) use ($yearEnd, $monthEnd) {
                $yearly = $request['product_id'] === '22222222-2222-4222-8222-222222222222';

                return Http::response([
                    'id' => '44444444-4444-4444-8444-444444444444',
                    'product_id' => $request['product_id'],
                    'status' => 'active',
                    'current_period_end' => ($yearly ? $yearEnd : $monthEnd)->toIso8601String(),
                ], 200);
            },
        ]);

        // Wrong email cannot switch the cycle.
        $this->post(route('licenses.switch-cycle'), [
            'license_key' => $license->license_key,
            'customer_email' => 'someone@example.com',
            'cycle' => 'yearly',
        ])->assertRedirect(route('licenses.index'));
        Http::assertNothingSent();
        $this->assertSame('monthly', $order->fresh()->billing_cycle);

        // The owner switches monthly -> yearly.
        $this->post(route('licenses.switch-cycle'), [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
            'cycle' => 'yearly',
        ])->assertRedirect(route('licenses.view', [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
        ]))->assertSessionHas('status', fn ($m) => str_contains($m, 'Yearly'));

        $this->assertSame('yearly', $order->fresh()->billing_cycle);
        $this->assertSame($yearEnd->toDateTimeString(), $license->fresh()->expires_at->toDateTimeString());

        Http::assertSent(function ($request) {
            return $request->method() === 'PATCH'
                && $request->url() === 'https://sandbox-api.polar.sh/v1/subscriptions/44444444-4444-4444-8444-444444444444'
                && $request['product_id'] === '22222222-2222-4222-8222-222222222222'
                && $request['proration_behavior'] === 'invoice';
        });

        // The license page now offers the switch back to monthly.
        $this->get(route('licenses.view', [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
        ]))->assertOk()->assertSee('Change billing cycle')->assertSee('Switch to Monthly');

        // A renewal after the switch adds one year, not one month.
        $renewal = json_encode([
            'type' => 'order.paid',
            'data' => [
                'id' => '66666666-6666-4666-8666-666666666666',
                'metadata' => ['order_number' => $order->order_number],
                'subscription' => ['id' => '44444444-4444-4444-8444-444444444444'],
            ],
        ]);
        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($renewal, 'msg_renewal_yearly'), $renewal)->assertStatus(202);
        $this->assertSame($yearEnd->copy()->addYear()->toDateTimeString(), $license->fresh()->expires_at->toDateTimeString());

        // Downgrade yearly -> monthly.

        $this->post(route('licenses.switch-cycle'), [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
            'cycle' => 'monthly',
        ])->assertRedirect(route('licenses.view', [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
        ]));

        $this->assertSame('monthly', $order->fresh()->billing_cycle);
        $this->assertSame($monthEnd->toDateTimeString(), $license->fresh()->expires_at->toDateTimeString());
    }

    public function test_cycle_switch_is_not_offered_without_a_polar_subscription(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $plan->update([
            'polar_product_monthly' => '11111111-1111-4111-8111-111111111111',
            'polar_product_yearly' => '22222222-2222-4222-8222-222222222222',
        ]);

        $license = $this->issueLicense($plan->id, 'monthly');

        $this->assertNull($license->fresh()->switchCycleTarget());

        $this->get(route('licenses.view', [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
        ]))->assertOk()->assertDontSee('Change billing cycle');

        Http::fake();

        $this->post(route('licenses.switch-cycle'), [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
            'cycle' => 'yearly',
        ])->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertSame('monthly', $license->order->fresh()->billing_cycle);
    }

    public function test_subscription_updated_webhook_applies_a_cycle_change(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $plan->update([
            'polar_product_monthly' => '11111111-1111-4111-8111-111111111111',
            'polar_product_yearly' => '22222222-2222-4222-8222-222222222222',
        ]);

        $license = $this->issueLicense($plan->id, 'monthly');
        $order = $license->order;
        $order->update(['polar_subscription_id' => '44444444-4444-4444-8444-444444444444']);

        $periodEnd = now()->addYear()->startOfSecond();

        $updated = json_encode([
            'type' => 'subscription.updated',
            'data' => [
                'id' => '44444444-4444-4444-8444-444444444444',
                'product_id' => '22222222-2222-4222-8222-222222222222',
                'status' => 'active',
                'current_period_end' => $periodEnd->toIso8601String(),
            ],
        ]);

        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($updated, 'msg_sub_updated_1'), $updated)->assertStatus(202);

        $this->assertSame('yearly', $order->fresh()->billing_cycle);
        $this->assertSame($periodEnd->toDateTimeString(), $license->fresh()->expires_at->toDateTimeString());

        // A later renewal event with the same product keeps the license valid and
        // does not change the cycle back.
        $renewal = json_encode([
            'type' => 'subscription.updated',
            'data' => [
                'id' => '44444444-4444-4444-8444-444444444444',
                'product_id' => '22222222-2222-4222-8222-222222222222',
                'status' => 'active',
                'current_period_end' => $periodEnd->copy()->addYear()->toIso8601String(),
            ],
        ]);

        $this->call('POST', '/webhooks/polar', [], [], [], $this->polarHeaders($renewal, 'msg_sub_updated_2'), $renewal)->assertStatus(202);

        $this->assertSame('yearly', $order->fresh()->billing_cycle);
        $this->assertSame($periodEnd->toDateTimeString(), $license->fresh()->expires_at->toDateTimeString());
    }

    private function polarHeaders(string $payload, string $webhookId): array
    {
        $timestamp = (string) time();
        $secret = base64_decode(substr((string) config('billing.polar.sandbox.webhook_secret'), 6));
        $signature = base64_encode(hash_hmac('sha256', $webhookId.'.'.$timestamp.'.'.$payload, $secret, true));

        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_WEBHOOK_ID' => $webhookId,
            'HTTP_WEBHOOK_TIMESTAMP' => $timestamp,
            'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.$signature,
        ];
    }

    private function makeOrder(int $planId, string $cycle, string $email): Order
    {
        return Order::create([
            'order_number' => 'FN-TEST-'.uniqid(),
            'plan_id' => $planId,
            'billing_cycle' => $cycle,
            'customer_name' => 'Jane Doe',
            'customer_email' => $email,
            'amount' => 10,
            'currency' => 'USD',
            'status' => 'pending',
            'payment_method' => 'polar_sandbox',
        ]);
    }

    private function issueLicense(int $planId, string $cycle): License
    {
        $order = $this->makeOrder($planId, $cycle, 'jane@example.com');
        app(\App\Services\BillingService::class)->markPaid($order);

        return License::where('order_id', $order->id)->firstOrFail();
    }
}
