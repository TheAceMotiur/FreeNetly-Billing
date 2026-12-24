@extends('layouts.docs')

@section('title', 'Install the Panel — FreeNetly Docs')
@section('description', 'Install the FreeNetly web control panel on a fresh Debian, Ubuntu, Linux Mint or Pop!_OS server with one command.')

@section('content')
    <h1 class="text-3xl font-bold">Install the panel</h1>
    <p class="mt-3 text-muted">
        FreeNetly runs on a fresh Debian, Ubuntu, Linux Mint or Pop!_OS server. The installer needs a root shell.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Install the panel</h2>
    <p class="mt-2 text-sm text-muted">Run this command on the server:</p>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>curl -fsSL https://freenetly.com/install.sh | sudo bash -s -- --token=YOUR_PANEL_TOKEN</code></pre>
    <p class="mt-2 text-sm text-muted">
        The panel code is private. Ask for a read-only panel token, or download the panel and run the installer from its folder.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Or from a local copy</h2>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>sudo ./install.sh</code></pre>

    <h2 class="mt-8 text-xl font-semibold">What the installer does</h2>
    <ul class="mt-3 list-inside list-disc space-y-1 text-sm text-body">
        <li>Installs Apache, MariaDB, PHP with PHP-FPM, Certbot, phpMyAdmin, Roundcube, vsftpd and WP-CLI.</li>
        <li>Creates the panel database in MariaDB.</li>
        <li>Installs the panel in <code class="font-mono text-body-strong">/var/www/freenetly-panel</code>.</li>
        <li>Serves the user panel on HTTPS port 2083 and the admin panel on HTTPS port 2087.</li>
        <li>Adds a daily backup job at 02:30.</li>
    </ul>

    <h2 class="mt-8 text-xl font-semibold">Open the panel</h2>
    <p class="mt-2 text-sm text-body">
        The installer prints the panel URLs. Log in with the server user that ran the installer (or <code class="font-mono">root</code>) and the server password.
    </p>
    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
        <div class="rounded-lg border border-line bg-surface p-4">
            <dt class="text-muted">User panel</dt>
            <dd class="mt-1 font-mono">https://your-server-ip:2083</dd>
        </div>
        <div class="rounded-lg border border-line bg-surface p-4">
            <dt class="text-muted">Admin panel</dt>
            <dd class="mt-1 font-mono">https://your-server-ip:2087</dd>
        </div>
    </dl>

    <h2 class="mt-8 text-xl font-semibold">Useful options</h2>
    <pre class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-4 text-xs text-body-strong"><code>sudo ./install.sh --port=2083 --admin-port=2087 --email=you@example.com
sudo ./install.sh --ip=203.0.113.10
sudo ./install.sh --check</code></pre>
    <p class="mt-2 text-sm text-muted">
        <code class="font-mono">--ip</code> sets the public server address. <code class="font-mono">--check</code> shows the server state and changes nothing.
    </p>

    <div class="mt-8 rounded-lg border border-accent/30 bg-accent/10/60 p-4 text-sm text-body">
        Next step: <a href="{{ route('docs.show', 'activation') }}" class="text-accent underline">activate your license key</a>.
    </div>
@endsection
