@props(['tone' => 'default'])

@php
    $isBlueprint = $tone === 'blueprint';
    $sealClass = $isBlueprint
        ? 'bg-white/15 text-blueprint-ink ring-1 ring-white/25'
        : 'bg-brand text-brand-contrast shadow-xs';
    $wordmarkClass = $isBlueprint ? 'text-blueprint-ink' : 'text-ink';
    $dotClass = $isBlueprint ? 'text-blueprint-accent' : 'text-brand';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $sealClass }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="3.5" y="3.5" width="17" height="17" rx="3.5" stroke="currentColor" stroke-width="1.9" />
            <path d="M9.5 3.5v17M13 9h4M13 13.5h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
        </svg>
    </span>
    <span class="font-display text-[19px] font-bold tracking-[-0.03em] {{ $wordmarkClass }}">RecApp<span class="{{ $dotClass }}">.</span></span>
</span>
