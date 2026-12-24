@extends('layouts.docs')

@section('title', 'Activate a License — FreeNetly Docs')
@section('description', 'Learn how to activate a FreeNetly license key on your server IP, validate it from the panel and change the IP when you move servers.')

@section('content')
    <h1 class="text-3xl font-bold">Activate a license</h1>
    <p class="mt-3 text-muted">
        A license key is tied to a server IP address. You can use it on as many servers as your plan allows.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Step 1: Buy a plan</h2>
    <p class="mt-2 text-sm text-body">
        Go to <a href="{{ route('pricing') }}" class="text-accent underline">Pricing</a>, pick a plan and billing cycle, and pay on Polar. Your license key appears on the order page.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Step 2: Enter the key in the panel</h2>
    <p class="mt-2 text-sm text-body">
        Open the FreeNetly admin panel on port 2087, go to the license page and paste the key. The panel sends its public server IP to the FreeNetly license service:
    </p>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>POST https://freenetly.com/api/v1/licenses/activate
Content-Type: application/json

{
  "license_key": "FNET-XXXX-XXXX-XXXX-XXXX",
  "ip": "203.0.113.10"
}</code></pre>
    <p class="mt-2 text-sm text-body">
        If the server IP is free on the license, the answer is <code class="font-mono">activated: true</code> and the panel is unlocked.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Step 3: The panel checks the license</h2>
    <p class="mt-2 text-sm text-body">
        On each license check, the panel calls:
    </p>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>POST /api/v1/licenses/validate
{ "license_key": "FNET-XXXX-XXXX-XXXX-XXXX", "ip": "203.0.113.10" }

{ "valid": true, "status": "active", "plan": "Pro", "expires_at": "2027-01-18T15:13:53+00:00" }</code></pre>
    <p class="mt-2 text-sm text-body">
        If the IP is not activated on the license, the answer is <code class="font-mono">valid: false</code> with reason <code class="font-mono">ip_not_activated</code>.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Moved to a new server?</h2>
    <ol class="mt-3 list-inside list-decimal space-y-1 text-sm text-body">
        <li>Open <a href="{{ route('licenses.index') }}" class="text-accent underline">My License</a>.</li>
        <li>Enter your license key and the email you used at checkout.</li>
        <li>Find the old server IP and enter the new server IP in <strong>Change IP</strong>.</li>
        <li>The old IP stops working at the next license check. The new IP works right away.</li>
    </ol>
    <p class="mt-3 text-sm text-muted">
        You keep the same number of server IPs. If you need more servers, upgrade your plan in Admin → Plans or buy a larger plan.
    </p>

    <div class="mt-8 rounded-lg border border-accent/30 bg-accent/10/60 p-4 text-sm text-body">
        Next step: <a href="{{ route('docs.show', 'api') }}" class="text-accent underline">see the full License API</a>.
    </div>
@endsection
