@extends('layouts.admin')

@section('title', 'Ticket #'.$ticket->id.' — Admin')

@section('content')
    <a href="{{ route('admin.tickets.index') }}" class="text-sm text-muted hover:text-heading">← Back to support tickets</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">#{{ $ticket->id }} — {{ $ticket->subject }}</h1>
            <p class="mt-1 text-sm text-muted">
                {{ $ticket->categoryLabel() }} · Opened {{ $ticket->created_at?->format('Y-m-d H:i') }}
            </p>
        </div>
        @php
            $statusClass = match ($ticket->status) {
                'open' => 'border-accent/30 bg-accent/10 text-accent',
                'pending' => 'border-warning/30 bg-warning/10 text-warning',
                default => 'border-line-strong bg-chip text-body',
            };
        @endphp
        <span class="badge {{ $statusClass }}">{{ $ticket->statusLabel() }}</span>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            @foreach ($ticket->messages as $message)
                <article class="rounded-xl border border-line bg-surface p-5 {{ $message->isFromAdmin() ? 'border-accent/30' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                        <span class="font-semibold text-body-strong">
                            {{ $message->isFromAdmin() ? 'Admin' : ($message->user?->name ?? 'Customer') }}
                            @if (! $message->isFromAdmin() && $message->user)
                                <span class="font-normal text-muted">({{ $message->user->email }})</span>
                            @endif
                        </span>
                        <span>{{ $message->created_at?->format('Y-m-d H:i') }}</span>
                    </div>
                    <div class="mt-3 text-sm leading-relaxed text-body">{!! nl2br(e($message->body)) !!}</div>
                </article>
            @endforeach

            <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="rounded-xl border border-line bg-surface p-5">
                @csrf
                <h2 class="font-semibold">Reply to customer</h2>
                <p class="mt-1 text-xs text-muted">This sends an email to {{ $ticket->user?->email }} and sets the ticket to pending.</p>
                @if ($errors->any())
                    <div class="mt-3 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $errors->first() }}</div>
                @endif
                <textarea name="body" rows="5" maxlength="5000" required class="mt-3 w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-sm focus:border-accent focus:outline-none">{{ old('body') }}</textarea>
                <button type="submit" class="btn btn-primary btn-sm mt-3">
                    <x-icon name="arrow-right" class="h-4 w-4" /> Send reply
                </button>
            </form>
        </div>

        <div class="space-y-4">
            @if ($ticket->diagnostic_code)
                <div class="rounded-xl border border-line bg-surface p-5 text-sm">
                    <h2 class="font-semibold">Panel diagnostic report</h2>
                    <p class="mt-1 text-xs text-muted">Code: <span class="font-mono">{{ $ticket->diagnostic_code }}</span></p>
                    @if ($diagnosticBundle)
                        <pre class="mt-3 max-h-96 overflow-auto whitespace-pre-wrap break-all rounded-lg bg-surface-deep p-3 font-mono text-xs text-body">{{ json_encode($diagnosticBundle->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    @else
                        <p class="mt-3 text-sm text-muted">The report is not found or it has expired.</p>
                    @endif
                </div>
            @endif

            <div class="rounded-xl border border-line bg-surface p-5 text-sm">
                <h2 class="font-semibold">Customer</h2>
                <dl class="mt-3 space-y-2">
                    <div>
                        <dt class="text-muted">Name</dt>
                        <dd class="font-medium">{{ $ticket->user?->name ?? 'Unknown' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Email</dt>
                        <dd class="font-medium break-all">{{ $ticket->user?->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Last reply</dt>
                        <dd class="font-medium">{{ $ticket->last_reply_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}" class="rounded-xl border border-line bg-surface p-5">
                @csrf
                @method('PUT')
                <h2 class="font-semibold">Status and priority</h2>
                <div class="mt-3 space-y-3 text-sm">
                    <div>
                        <label for="status" class="mb-1 block text-body">Status</label>
                        <select id="status" name="status" class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                            @foreach (\App\Models\SupportTicket::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="priority" class="mb-1 block text-body">Priority</label>
                        <select id="priority" name="priority" class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                            @foreach (\App\Models\SupportTicket::PRIORITIES as $value => $label)
                                <option value="{{ $value }}" @selected($ticket->priority === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm mt-4">Save ticket</button>
            </form>
        </div>
    </div>
@endsection
