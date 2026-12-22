@extends('layouts.admin')

@section('title', 'New plan — Admin')

@section('content')
    <a href="{{ route('admin.plans.index') }}" class="text-sm text-slate-400 hover:text-white">← Back to plans</a>
    <h1 class="mt-2 text-2xl font-bold">New plan</h1>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.plans.store') }}" class="mt-6 max-w-2xl space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
        @csrf
        @include('admin.plans._form', ['plan' => null])

        <button type="submit" class="rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
            Create plan
        </button>
    </form>
@endsection
