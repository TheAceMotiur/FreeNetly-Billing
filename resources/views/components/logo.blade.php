@props(['compact' => false, 'subtitle' => 'Web Control Panel'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="h-9 w-9 shrink-0 drop-shadow-[0_4px_12px_rgba(6,143,255,0.35)]" width="36" height="36" viewBox="0 0 32 32" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="fn-logo-gradient" x1="4" y1="2" x2="28" y2="30" gradientUnits="userSpaceOnUse">
                <stop stop-color="#068FFF" />
                <stop offset="1" stop-color="#9B50D7" />
            </linearGradient>
        </defs>
        <rect width="32" height="32" rx="9" fill="url(#fn-logo-gradient)" />
        <rect x=".5" y=".5" width="31" height="31" rx="8.5" stroke="#fff" stroke-opacity=".25" />
        <path d="M8.5 9.8A1.8 1.8 0 0 1 10.3 8h11.4a1.8 1.8 0 0 1 0 3.6h-9.6v2.2h6a1.8 1.8 0 0 1 0 3.6h-6v4.8a1.8 1.8 0 0 1-3.6 0V9.8Z" fill="#fff" />
        <path d="M24.8 14.6 18.2 22.6h4.2L21.2 28l6.2-7.4h-4.2l1.6-6Z" fill="#FDE68A" />
    </svg>
    @unless ($compact)
        <span class="flex flex-col leading-none">
            <span class="text-[17px] font-bold tracking-tight text-heading">FreeNetly</span>
            <span class="mt-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-accent">{{ $subtitle }}</span>
        </span>
    @endunless
</span>
