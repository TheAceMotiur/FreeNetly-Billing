@props(['compact' => false, 'subtitle' => 'Web Control Panel'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="h-9 w-9 shrink-0" width="36" height="36" viewBox="0 0 64 64" fill="none" aria-hidden="true">
        <rect width="64" height="64" rx="16" fill="#050505" />
        <rect x=".75" y=".75" width="62.5" height="62.5" rx="15.25" stroke="#fff" stroke-opacity=".18" stroke-width="1.5" />
        <g fill="#fff">
            <rect x="14" y="13" width="8.5" height="38" rx="2.5" />
            <rect x="41.5" y="13" width="8.5" height="38" rx="2.5" />
        </g>
        <path d="M22.5 13H31l19 38h-8.5z" fill="#FF6B35" />
    </svg>
    @unless ($compact)
        <span class="logo-text flex flex-col leading-none">
            <span class="text-[17px] font-bold tracking-tight text-heading">OneNetly</span>
            <span class="mt-1 text-[9.5px] font-medium uppercase tracking-[0.22em] text-muted">{{ $subtitle }}</span>
        </span>
    @endunless
</span>
