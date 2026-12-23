@extends('layouts.account')

@section('title', 'My licenses')

@section('content')
    <div>
        <h1 class="text-2xl font-bold">My licenses</h1>
        <p class="mt-1 text-sm text-slate-400">All licenses that use {{ $user->email }}.</p>
    </div>

    @if ($licenses->isEmpty())
        <div class="mt-6 rounded-xl border border-slate-800 bg-slate-900 p-6 text-sm text-slate-400">
            No license uses this email yet. <a href="{{ route('pricing') }}" class="text-sky-400 hover:underline">See plans</a>
        </div>
    @else
        <div class="mt-6 grid gap-4">
            @foreach ($licenses as $license)
                @include('account._license-card', ['license' => $license])
            @endforeach
        </div>
    @endif

    <div class="mt-8 flex flex-wrap gap-3 text-sm">
        <a href="{{ route('pricing') }}" class="rounded-lg bg-sky-500 px-4 py-2 font-semibold text-slate-950 hover:bg-sky-400">Buy a license</a>
        <a href="{{ route('licenses.index') }}" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-slate-500">Look up another license</a>
    </div>
@endsection
