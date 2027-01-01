@extends('layouts.account')

@section('title', 'Ticket #'.$ticket->id.' — OneNetly')

@section('content')
    <a href="{{ route('account.tickets.index') }}" class="text-sm text-muted hover:text-heading">← Back to support tickets</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="lifebuoy" class="h-3.5 w-3.5" /> Ticket #{{ $ticket->id }}</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">{{ $ticket->subject }}</h1>
            <p class="mt-1 text-sm text-muted">
                {{ $ticket->categoryLabel() }} · Priority: {{ $ticket->priorityLabel() }} · Opened {{ $ticket->created_at?->format('Y-m-d H:i') }}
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

    @if ($ticket->diagnostic_code)
        <div class="card mt-4 p-4 text-sm text-muted">
            Panel support code: <span class="font-mono font-semibold text-body-strong">{{ $ticket->diagnostic_code }}</span>
        </div>
    @endif

    <div class="mt-6 space-y-4">
        @foreach ($ticket->messages as $message)
            <article class="card p-5 {{ $message->isFromAdmin() ? 'border-accent/30' : '' }}">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                    <span class="font-semibold text-body-strong">
                        {{ $message->isFromAdmin() ? 'OneNetly support' : ($message->user?->name ?? 'You') }}
                    </span>
                    <span>{{ $message->created_at?->format('Y-m-d H:i') }}</span>
                </div>
                <div class="mt-3 text-sm leading-relaxed text-body">{!! nl2br(e($message->body)) !!}</div>
            </article>
        @endforeach
    </div>

    @if ($ticket->isClosed())
        <div class="card mt-6 p-5 text-sm text-muted">
            This ticket is closed. Open a new ticket if you need more help.
            <a href="{{ route('account.tickets.create') }}" class="link ml-1">New ticket</a>
        </div>
    @else
        <form method="POST" action="{{ route('account.tickets.reply', $ticket) }}" class="card mt-6 space-y-4 p-6">
            @csrf
            <h2 class="text-lg font-semibold text-heading">Reply to support</h2>
            @if ($errors->any())
                <div class="alert-error">
                    <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif
            <div>
                <label for="body" class="label">Message</label>
                <textarea id="body" name="body" rows="5" maxlength="5000" required class="input">{{ old('body') }}</textarea>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="btn btn-primary">
                    <x-icon name="arrow-right" class="h-4 w-4" /> Send reply
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('account.tickets.close', $ticket) }}" class="mt-4">
            @csrf
            <button type="submit" class="btn btn-secondary btn-sm">Close ticket</button>
        </form>
    @endif
@endsection
