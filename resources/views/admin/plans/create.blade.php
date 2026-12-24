@extends('layouts.admin')

@section('title', 'New plan — Admin')

@section('content')
    <a href="{{ route('admin.plans.index') }}" class="text-sm text-muted hover:text-heading">← Back to plans</a>
    <h1 class="mt-2 text-2xl font-bold">New plan</h1>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.plans.store') }}" class="mt-6 max-w-2xl space-y-4 rounded-xl border border-line bg-surface p-6">
        @csrf
        @include('admin.plans._form', ['plan' => null])

        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
            Create plan
        </button>
    </form>
@endsection
