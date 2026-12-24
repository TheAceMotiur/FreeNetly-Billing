<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Notifications\TicketCreatedNotification;
use App\Notifications\TicketReplyNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['billing.notification_email' => 'inbox@example.com']);
    }

    public function test_guest_cannot_open_tickets(): void
    {
        $this->get('/account/tickets')->assertRedirect(route('login'));
        $this->get('/account/tickets/create')->assertRedirect(route('login'));
    }

    public function test_customer_can_open_a_ticket_and_admin_is_notified(): void
    {
        Notification::fake();

        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

        $this->actingAs($user)->post(route('account.tickets.store'), [
            'subject' => 'License key not working',
            'category' => 'license',
            'priority' => 'high',
            'body' => 'Please help with my key.',
        ])->assertRedirect();

        $ticket = SupportTicket::firstOrFail();

        $this->assertSame('open', $ticket->status);
        $this->assertSame('high', $ticket->priority);
        $this->assertDatabaseHas('support_ticket_messages', [
            'ticket_id' => $ticket->id,
            'author_type' => 'customer',
            'body' => 'Please help with my key.',
        ]);

        $this->actingAs($user)->get(route('account.tickets.index'))
            ->assertOk()
            ->assertSee('License key not working');

        $this->actingAs($user)->get(route('account.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Please help with my key.');

        Notification::assertSentOnDemand(
            TicketCreatedNotification::class,
            fn (TicketCreatedNotification $notification, array $channels, object $notifiable) => ($notifiable->routes['mail'] ?? null) === 'inbox@example.com'
                && $notification->ticket->is($ticket),
        );
    }

    public function test_customer_cannot_view_or_reply_to_another_users_ticket(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ticket = $this->createTicket($owner);

        $this->actingAs($other)->get(route('account.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($other)->post(route('account.tickets.reply', $ticket), ['body' => 'Hi'])->assertForbidden();
        $this->actingAs($other)->post(route('account.tickets.close', $ticket))->assertForbidden();
    }

    public function test_customer_reply_notifies_admin_and_closed_ticket_takes_no_reply(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'jane@example.com']);
        $ticket = $this->createTicket($user);
        $ticket->update(['status' => 'pending']);

        $this->actingAs($user)->post(route('account.tickets.reply', $ticket), [
            'body' => 'Here is more detail.',
        ])->assertRedirect(route('account.tickets.show', $ticket));

        $this->assertSame('open', $ticket->fresh()->status);

        Notification::assertSentOnDemand(
            TicketReplyNotification::class,
            fn (TicketReplyNotification $notification, array $channels, object $notifiable) => ($notifiable->routes['mail'] ?? null) === 'inbox@example.com'
                && $notification->toAdmin === true,
        );

        $this->actingAs($user)->post(route('account.tickets.close', $ticket))->assertRedirect();
        $this->assertSame('closed', $ticket->fresh()->status);

        $this->actingAs($user)->post(route('account.tickets.reply', $ticket), [
            'body' => 'One more thing.',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('support_ticket_messages', [
            'ticket_id' => $ticket->id,
            'body' => 'One more thing.',
        ]);
    }

    public function test_admin_can_reply_update_ticket_and_customer_is_notified(): void
    {
        Notification::fake();

        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $admin = User::factory()->create(['is_admin' => true]);
        $ticket = $this->createTicket($user);

        $this->actingAs($user)->get('/admin/tickets')->assertForbidden();

        $this->actingAs($admin)->get(route('admin.tickets.index'))->assertOk()->assertSee($ticket->subject);
        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))->assertOk()->assertSee($ticket->subject);

        $this->actingAs($admin)->post(route('admin.tickets.reply', $ticket), [
            'body' => 'We fixed your license.',
        ])->assertRedirect(route('admin.tickets.show', $ticket));

        $this->assertSame('pending', $ticket->fresh()->status);

        Notification::assertSentOnDemand(
            TicketReplyNotification::class,
            fn (TicketReplyNotification $notification, array $channels, object $notifiable) => ($notifiable->routes['mail'] ?? null) === 'jane@example.com'
                && $notification->toAdmin === false,
        );

        $this->actingAs($admin)->put(route('admin.tickets.update', $ticket), [
            'status' => 'closed',
            'priority' => 'low',
        ])->assertRedirect(route('admin.tickets.show', $ticket));

        $this->assertSame('closed', $ticket->fresh()->status);
        $this->assertSame('low', $ticket->fresh()->priority);
        $this->assertNotNull($ticket->fresh()->closed_at);
    }

    private function createTicket(User $user): SupportTicket
    {
        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'subject' => 'Help with my license',
            'category' => 'license',
            'priority' => 'normal',
            'status' => 'open',
            'last_reply_at' => now(),
        ]);

        $ticket->messages()->create([
            'user_id' => $user->id,
            'author_type' => 'customer',
            'body' => 'My license does not activate.',
        ]);

        return $ticket;
    }
}
