@extends('layouts.admin')

@section('title', 'Edit plan — Admin')

@section('content')
    <a href="{{ route('admin.plans.index') }}" class="text-sm text-muted hover:text-heading">← Back to plans</a>
    <h1 class="mt-2 text-2xl font-bold">Edit plan: {{ $plan->name }}</h1>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="mt-6 max-w-2xl space-y-4 rounded-xl border border-line bg-surface p-6">
        @csrf
        @method('PUT')
        @include('admin.plans._form', ['plan' => $plan])

        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
            Save plan
        </button>
    </form>

    <form method="POST" action="{{ route('admin.plans.sync-polar', $plan) }}" class="mt-4 max-w-2xl rounded-xl border border-line bg-surface p-6">
        @csrf
        <h2 class="font-semibold">Sync to Polar</h2>
        <p class="mt-1 text-xs text-muted">Create or update the monthly and yearly products in Polar with the name, description and prices above. Save the plan first if you changed them.</p>
        <button type="submit" class="mt-3 rounded-lg border border-line-strong px-4 py-2 text-sm text-body hover:border-accent hover:text-heading">
            Create or update in Polar
        </button>
    </form>

    <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="mt-4 max-w-2xl rounded-xl border border-danger/30 bg-surface p-6">
        @csrf
        @method('DELETE')
        <h2 class="font-semibold text-danger">Delete plan</h2>
        <p class="mt-1 text-xs text-muted">You can delete a plan only when it has no orders and no licenses.</p>
        <button type="submit" class="mt-3 rounded-lg border border-danger/30 px-4 py-2 text-sm text-danger hover:bg-danger/10">
            Delete plan
        </button>
    </form>
@endsection
