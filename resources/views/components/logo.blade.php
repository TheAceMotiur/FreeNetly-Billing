@props(['compact' => false, 'subtitle' => 'Web Control Panel'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="h-9 w-9 shrink-0" width="36" height="36" viewBox="0 0 64 64" fill="none" aria-hidden="true">
        <rect width="64" height="64" rx="16" fill="#050505" />
        <g fill="#fff">
            <rect x="14" y="12" width="9" height="40" />
            <rect x="41" y="12" width="9" height="40" />
            <path d="M23 12h9l18 40h-9z" />
        </g>
    </svg>
    @unless ($compact)
        <span class="logo-text flex flex-col leading-none">
            <span class="text-[17px] font-bold tracking-tight text-heading">OneNetly</span>
            <span class="mt-1 text-[9.5px] font-medium uppercase tracking-[0.22em] text-muted">{{ $subtitle }}</span>
        </span>
    @endunless
</span>
