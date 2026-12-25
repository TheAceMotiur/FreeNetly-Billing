@props(['compact' => false, 'subtitle' => 'Web Control Panel'])

@php
    $uid = 'l'.substr(md5(uniqid('', true)), 0, 7);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="h-9 w-9 shrink-0 drop-shadow-[0_4px_12px_rgba(6,143,255,0.35)]" width="36" height="36" viewBox="0 0 64 64" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="fn-bg-{{ $uid }}" x1="6" y1="2" x2="58" y2="62" gradientUnits="userSpaceOnUse">
                <stop stop-color="#068FFF" />
                <stop offset="1" stop-color="#8A3FE0" />
            </linearGradient>
            <linearGradient id="fn-gloss-{{ $uid }}" x1="32" y1="0" x2="32" y2="33" gradientUnits="userSpaceOnUse">
                <stop stop-color="#fff" stop-opacity=".16" />
                <stop offset="1" stop-color="#fff" stop-opacity="0" />
            </linearGradient>
            <linearGradient id="fn-bolt-{{ $uid }}" x1="52" y1="22.5" x2="42" y2="56.5" gradientUnits="userSpaceOnUse">
                <stop stop-color="#FFE98A" />
                <stop offset="1" stop-color="#FFAE1A" />
            </linearGradient>
        </defs>
        <rect width="64" height="64" rx="15" fill="url(#fn-bg-{{ $uid }})" />
        <rect width="64" height="64" rx="15" fill="url(#fn-gloss-{{ $uid }})" />
        <rect x=".75" y=".75" width="62.5" height="62.5" rx="14.25" stroke="#fff" stroke-opacity=".28" stroke-width="1.5" />
        <g fill="#fff">
            <rect x="14" y="13" width="9" height="38" rx="3.5" />
            <rect x="14" y="13" width="31" height="9" rx="4.5" />
            <rect x="14" y="27.5" width="22.5" height="9" rx="4.5" />
        </g>
        <path d="M52 22.5 37.5 41.5H46l-4.5 15L58 37.5h-9z" fill="url(#fn-bolt-{{ $uid }})" />
    </svg>
    @unless ($compact)
        <span class="logo-text flex flex-col leading-none">
            <span class="text-[17px] font-bold tracking-tight text-heading">FreeNetly</span>
            <span class="mt-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-accent">{{ $subtitle }}</span>
        </span>
    @endunless
</span>
