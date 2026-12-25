@props(['compact' => false, 'subtitle' => 'Web Control Panel'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="h-9 w-9 shrink-0" width="36" height="36" viewBox="0 0 64 64" fill="none" aria-hidden="true">
        <rect width="64" height="64" rx="16" fill="#050505" />
        <rect x=".75" y=".75" width="62.5" height="62.5" rx="15.25" stroke="#fff" stroke-opacity=".18" stroke-width="1.5" />
        <g fill="#fff">
            <rect x="15" y="14" width="8" height="36" rx="2.5" />
            <rect x="15" y="14" width="30" height="8" rx="4" />
            <rect x="15" y="28" width="22" height="8" rx="4" />
        </g>
        <path d="M51 23 37 41.5h8l-4.5 14L57 37h-9z" fill="#FF6B35" />
    </svg>
    @unless ($compact)
        <span class="logo-text flex flex-col leading-none">
            <span class="text-[17px] font-bold tracking-tight text-heading">FreeNetly</span>
            <span class="mt-1 text-[9.5px] font-medium uppercase tracking-[0.22em] text-muted">{{ $subtitle }}</span>
        </span>
    @endunless
</span>
