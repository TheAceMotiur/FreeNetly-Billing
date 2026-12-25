<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_guest_can_register_a_normal_account(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create an account');

        $this->post('/register', [
            'name' => 'Jane Doe',
            'email' => 'Jane@Example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'is_admin' => '1',
        ])->assertRedirect(route('account.index'));

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->assertFalse($user->is_admin);
        $this->assertAuthenticatedAs($user);

        $this->get('/account')->assertOk()->assertSee('jane@example.com')->assertSee('No license uses this email yet.');
    }

    public function test_register_needs_unique_email_and_strong_password(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => 'Jane',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => Hash::make('secret1234'),
            'is_admin' => false,
        ]);

        $this->get('/login')->assertOk()->assertSee('Log in');

        $this->post('/login', [
            'email' => 'JANE@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('/login', [
            'email' => 'JANE@example.com',
            'password' => 'secret1234',
        ])->assertRedirect(route('account.index'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_guest_is_sent_to_the_right_login_page(): void
    {
        $this->get('/account')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_normal_user_sees_no_admin_navigation_and_cannot_open_admin_pages(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('My account')
            ->assertDontSee(route('admin.dashboard'))
            ->assertDontSee('Admin panel');

        $this->actingAs($user)->get('/docs/billing')->assertOk()
            ->assertDontSee(route('admin.login'));

        $this->actingAs($user)->get('/admin')->assertForbidden();

        $this->actingAs($admin)->get('/')->assertOk()
            ->assertSee(route('admin.dashboard'));

        $this->actingAs($admin)->get('/account')->assertOk()
            ->assertSee(route('admin.dashboard'));

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_admin_login_rejects_normal_users_and_accepts_admins(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('secret1234'),
            'is_admin' => false,
        ]);
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret1234'),
            'is_admin' => true,
        ]);

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'secret1234',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'secret1234',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_account_lists_only_the_users_own_orders_and_licenses(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com', 'is_admin' => false]);
        $free = Plan::where('slug', 'free')->firstOrFail();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $ownOrder = $this->makeOrder($free->id, 'jane@example.com');
        $otherOrder = $this->makeOrder($pro->id, 'other@example.com');

        License::create([
            'order_id' => $ownOrder->id,
            'plan_id' => $free->id,
            'license_key' => 'FNET-AAAA-BBBB-CCCC-DDDD',
            'customer_email' => 'jane@example.com',
            'status' => 'active',
            'max_ips' => 1,
        ]);
        License::create([
            'order_id' => $otherOrder->id,
            'plan_id' => $pro->id,
            'license_key' => 'FNET-ZZZZ-YYYY-XXXX-WWWW',
            'customer_email' => 'other@example.com',
            'status' => 'active',
            'max_ips' => 5,
        ]);

        $this->actingAs($user)->get('/account')->assertOk()
            ->assertSee($ownOrder->order_number)
            ->assertSee('FNET-AAAA-BBBB-CCCC-DDDD')
            ->assertDontSee($otherOrder->order_number)
            ->assertDontSee('FNET-ZZZZ-YYYY-XXXX-WWWW');
    }

    public function test_logged_in_user_data_prefills_checkout(): void
    {
        $user = User::factory()->create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'is_admin' => false,
        ]);
        $free = Plan::where('slug', 'free')->firstOrFail();

        $this->actingAs($user)->get(route('checkout.create', $free->slug))
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('jane@example.com');
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/pricing', '/faq', '/forum', '/terms', '/privacy', '/refund-policy', '/contact', '/docs', '/docs/faq'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/faq')->assertSee('Frequently asked questions');
        $this->get('/')->assertSee('Common questions')->assertSee(route('faq'));
    }

    public function test_account_dashboard_pages_and_profile_update(): void
    {
        $user = User::factory()->create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => Hash::make('secret1234'),
            'is_admin' => false,
        ]);

        foreach (['/account', '/account/licenses', '/account/orders', '/account/profile', '/account/tickets', '/account/tickets/create'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        $this->actingAs($user)->put('/account/profile', ['name' => 'Jane Smith'])
            ->assertRedirect(route('account.profile'));
        $this->assertSame('Jane Smith', $user->fresh()->name);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'wrong-password',
            'password' => 'newsecret1234',
            'password_confirmation' => 'newsecret1234',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'secret1234',
            'password' => 'newsecret1234',
            'password_confirmation' => 'newsecret1234',
        ])->assertRedirect(route('account.profile'));

        $this->assertTrue(Hash::check('newsecret1234', $user->fresh()->password));
    }

    private function makeOrder(int $planId, string $email): Order
    {
        return Order::create([
            'order_number' => 'FN-TEST-'.uniqid(),
            'plan_id' => $planId,
            'billing_cycle' => 'monthly',
            'customer_name' => 'Jane Doe',
            'customer_email' => $email,
            'amount' => 0,
            'currency' => 'USD',
            'status' => 'pending',
            'payment_method' => 'demo',
        ]);
    }
}
