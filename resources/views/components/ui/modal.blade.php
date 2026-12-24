@props([
    'title' => '',
    'openExpr',
    'closeExpr',
])

<dialog
    x-data
    x-effect="if ({{ $openExpr }}) { if (!$el.open) $el.showModal(); } else { if ($el.open) $el.close(); }"
    x-on:cancel.prevent="{{ $closeExpr }}"
    x-on:click="if ($event.target === $el) { {{ $closeExpr }}; }"
    aria-label="{{ $title }}"
    {{ $attributes->merge(['class' => 'm-auto max-h-[90dvh] w-[min(94vw,640px)] overflow-auto rounded-lg border border-line bg-panel p-0 text-ink shadow-xl backdrop:bg-ink/40']) }}
>
    <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
        <h2 class="text-[15px] font-semibold tracking-[-0.015em] text-ink" @if ($attributes->has('data-title-expr')) x-text="{{ $attributes->get('data-title-expr') }}" @endif>
            {{ $title }}
        </h2>
        <button
            type="button"
            class="inline-grid size-8 place-items-center rounded-md text-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
            x-on:click="{{ $closeExpr }}"
            aria-label="Chiudi"
        >
            <x-ui.icon name="x" :size="17" />
        </button>
    </div>
    <div class="p-5">
        {{ $slot }}
    </div>
</dialog>
