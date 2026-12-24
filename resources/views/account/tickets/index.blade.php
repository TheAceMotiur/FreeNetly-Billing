@extends('layouts.account')

@section('title', 'Support Tickets — FreeNetly')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="lifebuoy" class="h-3.5 w-3.5" /> Support</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Support tickets</h1>
            <p class="mt-1 text-sm text-muted">Open a ticket for help with an order, a license or your server.</p>
        </div>
        <a href="{{ route('account.tickets.create') }}" class="btn btn-primary">
            <x-icon name="plus" class="h-4 w-4" /> New ticket
        </a>
    </div>

    @if ($tickets->isEmpty())
        <div class="card mt-6 p-6 text-sm text-muted">
            <p>You have no support tickets yet.</p>
            <a href="{{ route('account.tickets.create') }}" class="link mt-2 inline-block">Open your first ticket</a>
        </div>
    @else
        <div class="table-wrap mt-6">
            <table class="w-full text-left text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-4 py-3">Ticket</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Last reply</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($tickets as $ticket)
                        @php
                            $statusClass = match ($ticket->status) {
                                'open' => 'border-accent/30 bg-accent/10 text-accent',
                                'pending' => 'border-warning/30 bg-warning/10 text-warning',
                                default => 'border-line-strong bg-chip text-body',
                            };
                        @endphp
                        <tr class="transition hover:bg-hover">
                            <td class="px-4 py-3">
                                <p class="font-medium text-body-strong">{{ $ticket->subject }}</p>
                                <p class="mt-0.5 text-xs text-faint">#{{ $ticket->id }}</p>
                            </td>
                            <td class="px-4 py-3 text-body">{{ $ticket->categoryLabel() }}</td>
                            <td class="px-4 py-3 text-body">{{ $ticket->priorityLabel() }}</td>
                            <td class="px-4 py-3"><span class="badge {{ $statusClass }}">{{ $ticket->statusLabel() }}</span></td>
                            <td class="px-4 py-3 text-muted">{{ $ticket->last_reply_at?->format('Y-m-d H:i') ?? $ticket->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('account.tickets.show', $ticket) }}" class="link">Open</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $tickets->links() }}
        </div>
    @endif
@endsection
