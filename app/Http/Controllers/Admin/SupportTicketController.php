<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportBundle;
use App\Models\SupportTicket;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $priority = $request->query('priority');

        $tickets = SupportTicket::with('user')
            ->when(in_array($status, array_keys(SupportTicket::STATUSES), true), fn ($q) => $q->where('status', $status))
            ->when(in_array($priority, array_keys(SupportTicket::PRIORITIES), true), fn ($q) => $q->where('priority', $priority))
            ->latest('last_reply_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'status' => $status,
            'priority' => $priority,
        ]);
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['user', 'messages.user']);
        $bundle = $ticket->diagnostic_code ? SupportBundle::findUsable($ticket->diagnostic_code) : null;

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'diagnosticBundle' => $bundle,
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message = $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'author_type' => 'admin',
            'body' => $data['body'],
        ]);

        $ticket->update([
            'status' => 'pending',
            'closed_at' => null,
            'last_reply_at' => now(),
        ]);

        $this->notifications->ticketReply($ticket, $message, false);

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('status', 'Reply sent to the customer.');
    }

    public function update(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(SupportTicket::STATUSES))],
            'priority' => ['required', 'in:'.implode(',', array_keys(SupportTicket::PRIORITIES))],
        ]);

        $ticket->update([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'closed_at' => $data['status'] === 'closed' ? now() : null,
        ]);

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('status', 'Ticket updated.');
    }
}
