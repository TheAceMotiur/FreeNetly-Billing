@extends('layouts.app')

@section('title', 'License Lookup — FreeNetly')
@section('description', 'Look up a FreeNetly license with your license key and email. View status, server IPs and change the IP when you move servers.')
@section('robots', 'noindex, follow')

@section('content')
    <div class="mx-auto max-w-xl">
        <h1 class="text-2xl font-bold">Look up your license</h1>
        <p class="mt-1 text-sm text-muted">Enter the license key and the email you used at checkout.</p>

        @if (! empty($error))
            <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $error }}</div>
        @endif

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('licenses.show') }}" class="mt-6 space-y-4 rounded-xl border border-line bg-surface p-6">
            @csrf
            <div>
                <label for="license_key" class="mb-1 block text-sm text-body">License key</label>
                <input id="license_key" name="license_key" type="text" value="{{ old('license_key', $license_key ?? '') }}" placeholder="FNET-XXXX-XXXX-XXXX-XXXX" required
                       class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-heading focus:border-accent focus:outline-none">
            </div>
            <div>
                <label for="customer_email" class="mb-1 block text-sm text-body">Email</label>
                <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $customer_email ?? '') }}" required
                       class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-heading focus:border-accent focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
                View license
            </button>
        </form>
    </div>
@endsection
