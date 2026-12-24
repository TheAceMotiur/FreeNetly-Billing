@extends('layouts.account')

@section('title', 'My Licenses — FreeNetly')

@section('content')
    <div>
        <p class="eyebrow"><x-icon name="key" class="h-3.5 w-3.5" /> Licenses</p>
        <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">My licenses</h1>
        <p class="mt-1 text-sm text-muted">All licenses that use {{ $user->email }}.</p>
    </div>

    @if ($licenses->isEmpty())
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 p-6 text-sm text-muted">
            <span>No license uses this email yet.</span>
            <a href="{{ route('pricing') }}" class="link">See plans</a>
        </div>
    @else
        <div class="mt-6 grid gap-4">
            @foreach ($licenses as $license)
                @include('account._license-card', ['license' => $license])
            @endforeach
        </div>
    @endif

    <div class="mt-8 flex flex-wrap gap-3 text-sm">
        <a href="{{ route('pricing') }}" class="btn btn-primary"><x-icon name="credit-card" class="h-4 w-4" /> Buy a license</a>
        <a href="{{ route('licenses.index') }}" class="btn btn-secondary"><x-icon name="magnifying-glass" class="h-4 w-4" /> Look up another license</a>
    </div>
@endsection
