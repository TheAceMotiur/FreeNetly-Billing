@extends('layouts.app')

@section('title', 'My License — FreeNetly Billing')

@section('content')
    <div class="mx-auto max-w-xl">
        <h1 class="text-2xl font-bold">Look up your license</h1>
        <p class="mt-1 text-sm text-slate-400">Enter the license key and the email you used at checkout.</p>

        @if (! empty($error))
            <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">{{ $error }}</div>
        @endif

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('licenses.show') }}" class="mt-6 space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
            @csrf
            <div>
                <label for="license_key" class="mb-1 block text-sm text-slate-300">License key</label>
                <input id="license_key" name="license_key" type="text" value="{{ old('license_key', $license_key ?? '') }}" placeholder="FNET-XXXX-XXXX-XXXX-XXXX" required
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-slate-100 focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label for="customer_email" class="mb-1 block text-sm text-slate-300">Email</label>
                <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $customer_email ?? '') }}" required
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
                View license
            </button>
        </form>
    </div>
@endsection
