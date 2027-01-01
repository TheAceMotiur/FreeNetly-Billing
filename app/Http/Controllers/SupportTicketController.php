<?php

namespace App\Http\Controllers;

use App\Models\SupportBundle;
use App\Models\SupportTicket;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): View
    {
        $tickets = SupportTicket::where('user_id', $request->user()->id)
            ->latest('last_reply_at')
            ->latest('id')
            ->paginate(10);

        return view('account.tickets.index', [
            'tickets' => $tickets,
        ]);
    }

    public function create(): View
    {
        return view('account.tickets.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:'.implode(',', array_keys(SupportTicket::CATEGORIES))],
            'priority' => ['required', 'in:'.implode(',', array_keys(SupportTicket::PRIORITIES))],
            'body' => ['required', 'string', 'max:5000'],
            'diagnostic_code' => ['nullable', 'string', 'max:32'],
        ]);

        $diagnosticCode = null;

        if (filled($data['diagnostic_code'] ?? null)) {
            $diagnosticCode = strtoupper(trim((string) $data['diagnostic_code']));

            if (preg_match('/^[A-Z0-9]{6,32}$/', $diagnosticCode) !== 1) {
                throw ValidationException::withMessages([
                    'diagnostic_code' => 'The panel support code is not valid. Use the code from the panel Support bundle page.',
                ]);
            }

            if (SupportBundle::findUsable($diagnosticCode) === null) {
                throw ValidationException::withMessages([
                    'diagnostic_code' => 'The panel support code was not found or has expired. Create a new code on the panel Support bundle page.',
                ]);
            }
        }

        [$ticket, $message] = DB::transaction(function () use ($request, $data, $diagnosticCode) {
            $ticket = SupportTicket::create([
                'user_id' => $request->user()->id,
                'subject' => $data['subject'],
                'category' => $data['category'],
                'priority' => $data['priority'],
                'status' => 'open',
                'last_reply_at' => now(),
                'diagnostic_code' => $diagnosticCode,
            ]);

            $message = $ticket->messages()->create([
                'user_id' => $request->user()->id,
                'author_type' => 'customer',
                'body' => $data['body'],
            ]);

            return [$ticket, $message];
        });

        $this->notifications->ticketCreated($ticket, $message);

        return redirect()
            ->route('account.tickets.show', $ticket)
            ->with('status', 'Your support ticket is open. We will reply by email.');
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        $this->authorizeOwner($request, $ticket);

        $ticket->load(['messages.user']);

        return view('account.tickets.show', [
            'ticket' => $ticket,
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeOwner($request, $ticket);

        if ($ticket->isClosed()) {
            return back()->with('error', 'This ticket is closed. Open a new ticket for new help.');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message = $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'author_type' => 'customer',
            'body' => $data['body'],
        ]);

        $ticket->update([
            'status' => 'open',
            'last_reply_at' => now(),
        ]);

        $this->notifications->ticketReply($ticket, $message, true);

        return redirect()
            ->route('account.tickets.show', $ticket)
            ->with('status', 'Your reply is sent to support.');
    }

    public function close(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeOwner($request, $ticket);

        if (! $ticket->isClosed()) {
            $ticket->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);
        }

        return redirect()
            ->route('account.tickets.show', $ticket)
            ->with('status', 'The ticket is closed.');
    }

    private function authorizeOwner(Request $request, SupportTicket $ticket): void
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);
    }
}
