@extends('layouts.admin')

@section('title', 'Webhooks — Admin')

@section('content')
    @php
        $statuses = [null => 'All', 'processed' => 'Processed', 'failed' => 'Failed'];
        $query = array_filter(['type' => $type !== '' ? $type : null, 'status' => $status], fn ($value) => $value !== null && $value !== '');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Polar webhooks</h1>
            <p class="mt-1 text-sm text-muted">Every Polar webhook that reaches the site is saved here. Failed events can be retried.</p>
        </div>
    </div>

    <div class="mt-5 flex flex-wrap gap-2 text-sm">
        @foreach ($statuses as $key => $label)
            <a href="{{ route('admin.webhooks.index', array_filter(['status' => $key] + $query)) }}"
               class="rounded-lg px-3 py-1.5 {{ $status === $key ? 'bg-chip text-heading' : 'text-muted hover:text-heading' }}">{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.webhooks.index') }}" class="mt-3 flex flex-wrap items-end gap-3 rounded-xl border border-line bg-surface p-4 text-sm">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="min-w-52">
            <label for="type" class="mb-1 block text-xs text-muted">Event type</label>
            <select id="type" name="type" class="rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                <option value="">All events</option>
                @foreach ($types as $eventType)
                    <option value="{{ $eventType }}" @selected($type === $eventType)>{{ $eventType }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2 font-semibold text-on-accent hover:bg-accent-bg-hover">Apply</button>
        @if ($query)
            <a href="{{ route('admin.webhooks.index') }}" class="px-2 py-2 text-muted hover:text-heading">Clear</a>
        @endif
    </form>

    <div class="mt-6 overflow-x-auto rounded-xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3">Time</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Webhook ID</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($events as $event)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $event->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $event->type }}</td>
                        <td class="px-4 py-3">
                            @if ($event->processed_at)
                                <span class="inline-flex rounded-full border border-success/30 bg-success/10 px-2.5 py-0.5 text-xs text-success">Processed</span>
                            @else
                                <span class="inline-flex rounded-full border border-danger/30 bg-danger/10 px-2.5 py-0.5 text-xs text-danger">Failed</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-muted">{{ $event->webhook_id }}</td>
                        <td class="px-4 py-3 text-right">
                            @if (! $event->processed_at)
                                <form method="POST" action="{{ route('admin.webhooks.retry', $event) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-line-strong px-3 py-1.5 text-xs text-body hover:border-accent hover:text-heading">Retry</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5" class="px-4 pb-3">
                            @if ($event->error)
                                <p class="mb-2 text-sm text-danger">Error: {{ $event->error }}</p>
                            @endif
                            <details class="text-xs text-muted">
                                <summary class="cursor-pointer">Show payload</summary>
                                <pre class="mt-2 max-h-72 overflow-auto rounded-lg bg-surface-deep p-3 font-mono text-[11px]">{{ json_encode($event->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-muted">No webhook events yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $events->links() }}</div>
@endsection
