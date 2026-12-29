@props(['plan', 'item', 'completed', 'pageCount' => 0, 'review' => null, 'variant' => 'soft'])

{{-- What to do after this file: complete it, then the next review of today, then the next file. --}}
@php
    $next = $plan->items->firstWhere('position', '>', $item->position);
    [$label, $url, $hint] = match (true) {
        $review !== null => ['Fai il prossimo ripasso', route('study-plans.show', ['studyPlan' => $review['plan_id'], 'item' => $review['item_id']]), $review['item_title'].', '.$review['plan_title']],
        $next !== null => ['Vai al prossimo file', route('study-plans.show', ['studyPlan' => $plan, 'item' => $next]), $next->title ?? $next->material?->title],
        default => ['Torna alla dashboard', route('dashboard'), null],
    };
@endphp

@if (! $completed)
    <form method="POST" action="{{ route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item]) }}" class="flex flex-wrap items-center gap-x-3.5 gap-y-1.5">
        @csrf
        <input type="hidden" name="page" x-bind:value="currentPage">
        <x-ui.button type="submit" :variant="$variant" ::disabled="! atLastPage" aria-describedby="complete-hint">
            <x-ui.icon name="check" :size="16" />
            {{ $next === null ? 'Segna file come completato' : 'Segna file come completato e sblocca il prossimo' }}
        </x-ui.button>
        <span id="complete-hint" x-show="! atLastPage" x-cloak class="min-w-0 flex-[1_1_14rem] text-pretty text-muted">Quando arrivi in fondo al PDF, scrivi {{ $pageCount }} in «Sei a pagina».</span>
    </form>
@else
    <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1.5">
        <x-ui.button :variant="$variant" :href="$url">
            {{ $label }}
            <x-ui.icon name="arrow-right" :size="16" />
        </x-ui.button>
        @if ($hint)
            <span class="min-w-0 flex-[1_1_12rem] text-pretty text-muted">{{ $hint }}</span>
        @endif
    </div>
@endif
