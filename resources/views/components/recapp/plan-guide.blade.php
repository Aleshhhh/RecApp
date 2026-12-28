<aside
    x-show="!$store.recapp.planGuideDismissed"
    x-cloak
    data-plan-guide
    aria-label="Guida alla creazione del piano di studio"
    class="recapp-squared relative isolate overflow-hidden rounded-2xl border border-brand/20 bg-brand-soft p-5"
>
    <div class="flex items-start justify-between gap-6">
        <p class="pt-3 text-xs font-bold text-brand tabular-nums">Guida alla creazione<span x-text="`, passaggio ${guideStageIndex + 1} di 4`"></span></p>
        <button
            type="button"
            x-on:click="$store.recapp.dismissPlanGuide()"
            class="-mr-2 inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3 text-xs font-bold text-muted transition-colors hover:bg-panel/70 hover:text-ink"
        >
            <x-ui.icon name="x" :size="16" />
            <span class="max-sm:sr-only">Nascondi guida</span>
        </button>
    </div>

    <h2 class="mt-1 font-display text-xl leading-tight font-extrabold tracking-[-.03em] text-balance text-ink" x-text="guideEntry.title"></h2>
    <p class="mt-1.5 max-w-[77ch] text-pretty text-muted" x-text="guideEntry.text"></p>

    <ol aria-label="Sequenza consigliata del piano" class="mt-4 flex flex-wrap gap-2">
        @foreach (['guideHasMeta' => '1. Corso e titolo', 'guideHasMaterials' => '2. Materiali', 'guideHasQuiz' => '3. Quiz (opz.)', 'guideReadyToSave' => '4. Salva piano'] as $done => $label)
            <li
                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-3 text-xs font-bold transition-colors"
                :class="guideStageIndex === {{ $loop->index }} ? 'bg-brand text-white dark:bg-indigo-600' : ({{ $done }} ? 'bg-success-soft text-success' : 'bg-panel text-muted')"
                :aria-current="guideStageIndex === {{ $loop->index }} ? 'step' : null"
            >
                <template x-if="{{ $done }} && guideStageIndex !== {{ $loop->index }}"><x-ui.icon name="check" :size="14" :stroke-width="2.6" /></template>
                {{ $label }}
            </li>
        @endforeach
    </ol>

    <p role="status" class="mt-3 flex items-center gap-1.5 text-xs font-bold text-brand">
        <template x-if="guideReadyToSave"><x-ui.icon name="check" :size="16" /></template>
        <template x-if="!guideReadyToSave"><x-ui.icon name="arrow-down" :size="15" /></template>
        <span x-text="guideStatus"></span>
    </p>
</aside>
