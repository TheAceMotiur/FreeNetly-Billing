<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'FreeNetly Billing')</title>
<meta name="description" content="@yield('description', 'Licenses for the FreeNetly Web Control Panel. Manage Apache websites, databases, email, DNS, FTP and backups from one page.')">
<meta name="theme-color" content="#f4f8ff">
<script>
    (function () {
        var key = 'freenetly-theme';
        var saved = null;
        try {
            saved = localStorage.getItem(key);
        } catch (error) {}
        var dark = saved
            ? saved === 'dark'
            : window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        var root = document.documentElement;
        root.classList.toggle('dark', dark);
        root.style.colorScheme = dark ? 'dark' : 'light';
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) {
            meta.setAttribute('content', dark ? '#050b17' : '#f4f8ff');
        }
    })();
</script>
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/svg+xml" href="{{ asset('brand/favicon.svg') }}">
<link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('brand/site.webmanifest') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
