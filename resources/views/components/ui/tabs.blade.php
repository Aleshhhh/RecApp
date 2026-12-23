@props([
    'options' => [],
    'activeExpr' => null,
    'onSelectExpr' => null,
])

<div class="flex flex-wrap gap-1 border-b border-line" aria-label="Sezioni">
    @foreach ($options as $option)
        <button
            type="button"
            @if ($activeExpr)
                :aria-pressed="({{ $activeExpr }} === @js($option)).toString()"
                :class="{{ $activeExpr }} === @js($option) ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-brand'"
            @endif
            @if ($onSelectExpr)
                x-on:click="{{ str_replace('$val', "'" . addslashes($option) . "'", $onSelectExpr) }}"
            @endif
            class="min-h-11 border-b-2 px-3 font-bold"
        >
            {{ $option }}
        </button>
    @endforeach
</div>
