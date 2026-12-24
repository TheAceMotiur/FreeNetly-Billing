@extends('layouts.admin')

@section('title', 'Support Tickets — Admin')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="lifebuoy" class="h-3.5 w-3.5" /> Support</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Support tickets</h1>
            <p class="mt-1 text-sm text-muted">Read customer tickets and reply by email from one place.</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-2 text-sm">
        @php
            $statusTabs = ['all' => 'All'] + \App\Models\SupportTicket::STATUSES;
        @endphp
        @foreach ($statusTabs as $value => $label)
            @php
                $query = array_filter(['status' => $value === 'all' ? null : $value, 'priority' => $priority], fn ($v) => $v !== null && $v !== '');
                $active = ($value === 'all' && ! in_array($status, array_keys(\App\Models\SupportTicket::STATUSES), true)) || $status === $value;
            @endphp
            <a href="{{ route('admin.tickets.index', $query) }}"
               class="rounded-full border px-3 py-1.5 text-xs font-medium transition {{ $active ? 'border-accent/40 bg-accent/10 text-accent' : 'border-line bg-chip text-muted hover:text-heading' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($tickets->isEmpty())
        <div class="card mt-6 p-6 text-sm text-muted">No support tickets match this filter.</div>
    @else
        <div class="table-wrap mt-4">
            <table class="w-full text-left text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-4 py-3">Ticket</th>
                        <th class="px-4 py-3">Customer</th>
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
                            $priorityClass = match ($ticket->priority) {
                                'high' => 'text-danger',
                                'low' => 'text-muted',
                                default => 'text-body',
                            };
                        @endphp
                        <tr class="transition hover:bg-hover">
                            <td class="px-4 py-3">
                                <p class="font-medium text-body-strong">{{ $ticket->subject }}</p>
                                <p class="mt-0.5 text-xs text-faint">#{{ $ticket->id }} · {{ $ticket->categoryLabel() }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-body">{{ $ticket->user?->name ?? 'Unknown' }}</p>
                                <p class="text-xs text-muted">{{ $ticket->user?->email }}</p>
                            </td>
                            <td class="px-4 py-3 font-medium {{ $priorityClass }}">{{ $ticket->priorityLabel() }}</td>
                            <td class="px-4 py-3"><span class="badge {{ $statusClass }}">{{ $ticket->statusLabel() }}</span></td>
                            <td class="px-4 py-3 text-muted">{{ $ticket->last_reply_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="link">Manage</a>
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
