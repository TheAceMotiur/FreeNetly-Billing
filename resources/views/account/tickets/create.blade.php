@extends('layouts.account')

@section('title', 'New Support Ticket — OneNetly')

@section('content')
    <a href="{{ route('account.tickets.index') }}" class="text-sm text-muted hover:text-heading">← Back to support tickets</a>

    <div class="mt-3">
        <p class="eyebrow"><x-icon name="lifebuoy" class="h-3.5 w-3.5" /> Support</p>
        <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Open a support ticket</h1>
        <p class="mt-1 text-sm text-muted">Tell us what happened. Include your order number or license key when it helps.</p>
    </div>

    @if ($errors->any())
        <div class="alert-error mt-4">
            <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('account.tickets.store') }}" class="card mt-6 max-w-2xl space-y-4 p-6">
        @csrf
        <div>
            <label for="subject" class="label">Subject</label>
            <input id="subject" name="subject" type="text" maxlength="150" value="{{ old('subject') }}" required class="input">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="category" class="label">Category</label>
                <select id="category" name="category" required class="input">
                    @foreach (\App\Models\SupportTicket::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', 'general') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="priority" class="label">Priority</label>
                <select id="priority" name="priority" required class="input">
                    @foreach (\App\Models\SupportTicket::PRIORITIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="diagnostic_code" class="label">Panel support code (optional)</label>
            <input id="diagnostic_code" name="diagnostic_code" type="text" maxlength="32" value="{{ old('diagnostic_code', request('diagnostic_code')) }}" placeholder="For example A7K3M9P2QX" class="input font-mono uppercase">
            <p class="mt-1.5 text-xs text-faint">Open Support bundle in your OneNetly panel, click Send to support, then paste the code here. The report hides secrets.</p>
        </div>
        <div>
            <label for="body" class="label">Message</label>
            <textarea id="body" name="body" rows="7" maxlength="5000" required class="input">{{ old('body') }}</textarea>
            <p class="mt-1.5 text-xs text-faint">Do not send your password or full payment card details.</p>
        </div>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check" class="h-4 w-4" /> Open ticket
        </button>
    </form>
@endsection
