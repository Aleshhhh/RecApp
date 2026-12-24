@props(['tone' => 'default'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <span class="grid size-7 shrink-0 place-items-center rounded-md bg-brand text-brand-contrast">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="4" y="4" width="16" height="16" rx="2" stroke="currentColor" stroke-width="2" />
            <path d="M9.5 4v16M13 9h4M13 13.5h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
        </svg>
    </span>
    <span class="text-[15px] font-semibold tracking-[-0.02em] text-ink">RecApp</span>
</span>
