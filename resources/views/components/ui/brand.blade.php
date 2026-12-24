@props(['tone' => 'default'])

@php
    $isRail = $tone === 'rail';
    $sealClass = $isRail
        ? 'border border-rail-line bg-rail-active text-rail-ink'
        : 'border border-brand-border bg-brand text-brand-contrast';
    $wordmarkClass = $isRail ? 'text-rail-ink' : 'text-ink';
    $dotClass = $isRail ? 'text-rail-accent' : 'text-brand';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="grid size-8 shrink-0 place-items-center rounded-md {{ $sealClass }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="4" y="4" width="16" height="16" rx="2" stroke="currentColor" stroke-width="1.8" />
            <path d="M9.5 4v16M13 9h4M13 13h4" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" />
        </svg>
    </span>
    <span class="font-editorial text-[20px] font-bold tracking-[-0.03em] {{ $wordmarkClass }}">RECAPP<span class="{{ $dotClass }}">.</span></span>
</span>
