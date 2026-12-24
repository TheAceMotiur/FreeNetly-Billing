@extends('layouts.docs')

@section('title', 'License API — FreeNetly Docs')
@section('description', 'Reference for the FreeNetly License API: activate, validate and deactivate a server IP with JSON requests.')

@section('content')
    <h1 class="text-3xl font-bold">License API</h1>
    <p class="mt-3 text-muted">
        The FreeNetly panel calls these JSON endpoints. Base path: <code class="font-mono text-body-strong">/api/v1</code>.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Activate a server IP</h2>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>POST /api/v1/licenses/activate
Content-Type: application/json

{
  "license_key": "FNET-XXXX-XXXX-XXXX-XXXX",
  "ip": "203.0.113.10",
  "domain": "panel.example.com",
  "instance_id": "optional-id"
}</code></pre>
    <p class="mt-2 text-sm text-body">
        Response <code class="font-mono">200</code>:
    </p>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>{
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
    <p class="mt-2 text-sm text-muted">Calling activate again with the same IP is safe. It updates the domain and last seen time.</p>

    <h2 class="mt-8 text-xl font-semibold">Validate a license</h2>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>POST /api/v1/licenses/validate
Content-Type: application/json

{ "license_key": "FNET-XXXX-XXXX-XXXX-XXXX", "ip": "203.0.113.10" }</code></pre>
    <p class="mt-2 text-sm text-body">
        Returns <code class="font-mono">valid: true</code> and the license details, or <code class="font-mono">valid: false</code> with a reason:
    </p>
    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-body">
        <li><code class="font-mono">not_found</code> — no license has this key.</li>
        <li><code class="font-mono">revoked</code> — an admin revoked the license.</li>
        <li><code class="font-mono">expired</code> — the license end date has passed.</li>
        <li><code class="font-mono">inactive</code> — the license is not active.</li>
        <li><code class="font-mono">ip_not_activated</code> — the license has activated IPs, and this IP is not one of them.</li>
    </ul>
    <p class="mt-2 text-sm text-muted">
        The <code class="font-mono">ip</code> field is optional. Without it, only the license status and expiry are checked.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Deactivate a server IP</h2>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>POST /api/v1/licenses/deactivate
Content-Type: application/json

{ "license_key": "FNET-XXXX-XXXX-XXXX-XXXX", "ip": "203.0.113.10" }</code></pre>
    <p class="mt-2 text-sm text-body">This frees one IP slot on the license.</p>

    <h2 class="mt-8 text-xl font-semibold">Errors</h2>
    <p class="mt-2 text-sm text-body">
        Activate and deactivate return <code class="font-mono">422</code> when the action fails:
    </p>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>{ "activated": false, "reason": "ip_limit_reached" }</code></pre>
    <p class="mt-2 text-sm text-muted">
        Reasons: <code class="font-mono">not_found</code>, <code class="font-mono">revoked</code>, <code class="font-mono">expired</code>, <code class="font-mono">inactive</code>, <code class="font-mono">ip_limit_reached</code>, <code class="font-mono">invalid_ip</code>, <code class="font-mono">activation_not_found</code>.
        Missing or invalid fields return <code class="font-mono">422</code> with validation errors.
    </p>
@endsection
