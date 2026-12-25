@php
    $seoTitle = trim($__env->yieldContent('title', 'FreeNetly — Web Control Panel for Debian and Ubuntu Servers'));
    $seoDescription = trim($__env->yieldContent('description', 'FreeNetly is a web control panel for Debian and Ubuntu servers. Manage Apache websites, MariaDB databases, email, DNS, FTP and backups from one dashboard.'));
    $seoRobots = trim($__env->yieldContent('robots', $robots ?? 'index, follow'));
    $seoType = trim($__env->yieldContent('og_type', 'website'));
    $seoCanonical = url()->current();
    $seoImage = asset('brand/icon-512.png');
    $seoImageAlt = 'FreeNetly logo';
    $seoSchema = trim($__env->yieldContent('schema'));
    if ($seoSchema === '') {
        $seoSchema = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'FreeNetly',
            'url' => url('/'),
            'logo' => $seoImage,
            'description' => 'FreeNetly is a web control panel for Debian and Ubuntu servers.',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ $seoRobots }}">
<meta name="author" content="FreeNetly">
<meta name="application-name" content="FreeNetly">
<meta name="theme-color" content="#f4f8ff">
<link rel="canonical" href="{{ $seoCanonical }}">

<meta property="og:type" content="{{ $seoType }}">
<meta property="og:site_name" content="FreeNetly">
<meta property="og:locale" content="en_US">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:image:alt" content="{{ $seoImageAlt }}">
<meta property="og:image:width" content="512">
<meta property="og:image:height" content="512">

<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
<meta name="twitter:image:alt" content="{{ $seoImageAlt }}">

<script type="application/ld+json">{!! $seoSchema !!}</script>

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
<link rel="icon" type="image/svg+xml" href="{{ asset('brand/favicon.svg') }}?v=2">
<link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="16x16 32x32 48x48">
<link rel="icon" type="image/png" href="{{ asset('brand/favicon-32.png') }}?v=2" sizes="32x32">
<link rel="icon" type="image/png" href="{{ asset('brand/favicon-16.png') }}?v=2" sizes="16x16">
<link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png') }}?v=2" sizes="180x180">
<link rel="manifest" href="{{ asset('brand/site.webmanifest') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
