@extends('layouts.admin')

@section('title', 'Edit plan — Admin')

@section('content')
    <a href="{{ route('admin.plans.index') }}" class="text-sm text-slate-400 hover:text-white">← Back to plans</a>
    <h1 class="mt-2 text-2xl font-bold">Edit plan: {{ $plan->name }}</h1>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="mt-6 max-w-2xl space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
        @csrf
        @method('PUT')
        @include('admin.plans._form', ['plan' => $plan])

        <button type="submit" class="rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
            Save plan
        </button>
    </form>

    <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="mt-4 max-w-2xl rounded-xl border border-rose-900 bg-slate-900 p-6">
        @csrf
        @method('DELETE')
        <h2 class="font-semibold text-rose-300">Delete plan</h2>
        <p class="mt-1 text-xs text-slate-400">You can delete a plan only when it has no orders and no licenses.</p>
        <button type="submit" class="mt-3 rounded-lg border border-rose-700 px-4 py-2 text-sm text-rose-300 hover:bg-rose-950">
            Delete plan
        </button>
    </form>
@endsection
