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
    {{ $attributes->merge(['class' => 'm-auto max-h-[90dvh] w-[min(94vw,740px)] overflow-auto rounded-lg border border-line bg-panel p-0 text-ink shadow-2xl backdrop:bg-ink/55']) }}
>
    <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3.5 sm:px-6">
        <h2 class="font-display text-lg font-bold tracking-[-0.015em] text-ink" @if ($attributes->has('data-title-expr')) x-text="{{ $attributes->get('data-title-expr') }}" @endif>
            {{ $title }}
        </h2>
        <button
            type="button"
            class="inline-grid min-h-11 min-w-11 place-items-center rounded-md text-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
            x-on:click="{{ $closeExpr }}"
            aria-label="Chiudi"
        >
            <x-ui.icon name="x" :size="19" />
        </button>
    </div>
    <div class="p-4 sm:p-6">
        {{ $slot }}
    </div>
</dialog>
