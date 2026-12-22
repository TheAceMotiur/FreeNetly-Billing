@extends('layouts.docs')

@section('title', 'License API')

@section('content')
    <h1 class="text-3xl font-bold">License API</h1>
    <p class="mt-3 text-slate-400">
        The FreeNetly panel calls these JSON endpoints. Base path: <code class="font-mono text-slate-200">/api/v1</code>.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Authentication</h2>
    <p class="mt-2 text-sm text-slate-300">
        If an API key is set in Admin → Settings, send it in every request:
    </p>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-slate-800 bg-slate-900 p-4 text-xs text-slate-200"><code>X-API-Key: your-api-key</code></pre>
    <p class="mt-2 text-sm text-slate-400">When no key is set, the endpoints accept requests without the header (local testing only).</p>

    <h2 class="mt-8 text-xl font-semibold">Activate a server IP</h2>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-slate-800 bg-slate-900 p-4 text-xs text-slate-200"><code>POST /api/v1/licenses/activate
Content-Type: application/json

{
  "license_key": "FNET-XXXX-XXXX-XXXX-XXXX",
  "ip": "203.0.113.10",
  "domain": "panel.example.com",
  "instance_id": "optional-id"
}</code></pre>
    <p class="mt-2 text-sm text-slate-300">
        Response <code class="font-mono">200</code>:
    </p>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-slate-800 bg-slate-900 p-4 text-xs text-slate-200"><code>{
  "activated": true,
  "reason": null,
  "license_key": "FNET-XXXX-XXXX-XXXX-XXXX",
  "status": "active",
  "plan": "Pro",
  "plan_slug": "pro",
  "expires_at": "2027-01-18T15:13:53+00:00",
  "max_ips": 5,
  "activated_ips": ["203.0.113.10"],
  "activations": [
    {
      "ip_address": "203.0.113.10",
      "domain": "panel.example.com",
      "instance_id": null,
      "activated_at": "2026-12-18T15:13:53+00:00",
      "last_seen_at": "2026-12-18T15:13:53+00:00"
    }
  ],
  "features": ["5 server IPs", "All core features", "Priority support"]
}</code></pre>
    <p class="mt-2 text-sm text-slate-400">Calling activate again with the same IP is safe. It updates the domain and last seen time.</p>

    <h2 class="mt-8 text-xl font-semibold">Validate a license</h2>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-slate-800 bg-slate-900 p-4 text-xs text-slate-200"><code>POST /api/v1/licenses/validate
Content-Type: application/json

{ "license_key": "FNET-XXXX-XXXX-XXXX-XXXX", "ip": "203.0.113.10" }</code></pre>
    <p class="mt-2 text-sm text-slate-300">
        Returns <code class="font-mono">valid: true</code> and the license details, or <code class="font-mono">valid: false</code> with a reason:
    </p>
    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-slate-300">
        <li><code class="font-mono">not_found</code> — no license has this key.</li>
        <li><code class="font-mono">revoked</code> — an admin revoked the license.</li>
        <li><code class="font-mono">expired</code> — the license end date has passed.</li>
        <li><code class="font-mono">inactive</code> — the license is not active.</li>
        <li><code class="font-mono">ip_not_activated</code> — the license has activated IPs, and this IP is not one of them.</li>
    </ul>
    <p class="mt-2 text-sm text-slate-400">
        The <code class="font-mono">ip</code> field is optional. Without it, only the license status and expiry are checked.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Deactivate a server IP</h2>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-slate-800 bg-slate-900 p-4 text-xs text-slate-200"><code>POST /api/v1/licenses/deactivate
Content-Type: application/json

{ "license_key": "FNET-XXXX-XXXX-XXXX-XXXX", "ip": "203.0.113.10" }</code></pre>
    <p class="mt-2 text-sm text-slate-300">This frees one IP slot on the license.</p>

    <h2 class="mt-8 text-xl font-semibold">Errors</h2>
    <p class="mt-2 text-sm text-slate-300">
        Activate and deactivate return <code class="font-mono">422</code> when the action fails:
    </p>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-slate-800 bg-slate-900 p-4 text-xs text-slate-200"><code>{ "activated": false, "reason": "ip_limit_reached" }</code></pre>
    <p class="mt-2 text-sm text-slate-400">
        Reasons: <code class="font-mono">not_found</code>, <code class="font-mono">revoked</code>, <code class="font-mono">expired</code>, <code class="font-mono">inactive</code>, <code class="font-mono">ip_limit_reached</code>, <code class="font-mono">invalid_ip</code>, <code class="font-mono">activation_not_found</code>.
        A bad or missing API key returns <code class="font-mono">401</code>. Missing or invalid fields return <code class="font-mono">422</code> with validation errors.
    </p>
@endsection
