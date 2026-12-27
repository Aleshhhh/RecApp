<aside
    x-show="!$store.recapp.planGuideDismissed"
    x-cloak
    data-plan-guide
    aria-label="Guida alla creazione del piano di studio"
    class="recapp-plan-guide relative isolate grid gap-4 overflow-hidden rounded-2xl border p-4 sm:p-5"
>
    <div aria-hidden="true" class="recapp-plan-guide-glow pointer-events-none absolute inset-0 -z-10"></div>

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.pill>
                <x-ui.icon name="sparkles" :size="13" />
                Guida alla creazione
            </x-ui.pill>
            <p class="text-xs font-extrabold text-brand tabular-nums" x-text="`Passaggio ${guideStageIndex + 1} di 4`"></p>
        </div>

        <button
            type="button"
            x-on:click="$store.recapp.dismissPlanGuide()"
            class="inline-flex min-h-9 items-center gap-1.5 rounded-xl px-2.5 text-xs font-bold text-muted transition-colors hover:bg-panel/70 hover:text-ink"
        >
            <x-ui.icon name="x" :size="14" />
            Nascondi guida
        </button>
    </div>

    <div class="flex items-start gap-3">
        <span aria-hidden="true" class="recapp-guide-emblem grid size-11 shrink-0 place-items-center rounded-xl border border-panel bg-panel text-2xl shadow-sm motion-safe:animate-[recapp-guide-float_2.7s_ease-in-out_2]" x-text="guideEntry.emoji"></span>
        <div class="min-w-0">
            <h2 class="font-display text-lg leading-tight font-extrabold tracking-tight text-ink" x-text="guideEntry.title"></h2>
            <p class="mt-1 max-w-[77ch] text-pretty text-muted" x-text="guideEntry.text"></p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 sm:pl-14" aria-label="Sequenza consigliata del piano">
        <span
            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-panel px-2.5 py-1 text-xs font-bold"
            :class="guideHasMeta ? 'text-success bg-success-soft' : 'text-brand'"
        >
            <x-ui.icon name="book-open" :size="14" />
            1. Corso e titolo
        </span>
        <x-ui.icon name="arrow-right" :size="14" class="text-brand" />
        <span
            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-panel px-2.5 py-1 text-xs font-bold"
            :class="guideHasMaterials ? 'text-success bg-success-soft' : 'text-brand'"
        >
            <x-ui.icon name="file-text" :size="14" />
            2. Materiali
        </span>
        <x-ui.icon name="arrow-right" :size="14" class="text-brand" />
        <span
            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-panel px-2.5 py-1 text-xs font-bold"
            :class="guideHasQuiz ? 'text-success bg-success-soft' : 'text-brand'"
        >
            <x-ui.icon name="list-checks" :size="14" />
            3. Quiz (opz.)
        </span>
        <x-ui.icon name="arrow-right" :size="14" class="text-brand" />
        <span
            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-panel px-2.5 py-1 text-xs font-bold"
            :class="guideReadyToSave ? 'text-success bg-success-soft' : 'text-brand'"
        >
            <x-ui.icon name="check" :size="14" />
            4. Salva piano
        </span>
    </div>

    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
        <div
            role="progressbar"
            aria-label="Avanzamento preparazione piano di studio"
            :aria-valuenow="guideProgressPercent"
            aria-valuemin="0"
            aria-valuemax="100"
            class="h-2 w-full overflow-hidden rounded-full bg-line sm:max-w-56"
        >
            <div class="h-full rounded-full bg-current text-brand transition-[width] duration-300 ease-out" :class="`recapp-w-${guideProgressPercent}`"></div>
        </div>

        <p role="status" class="flex items-center gap-1.5 text-xs font-bold text-brand">
            <template x-if="guideReadyToSave"><x-ui.icon name="check" :size="16" /></template>
            <template x-if="!guideReadyToSave"><x-ui.icon name="arrow-down" :size="15" /></template>
            <span x-text="guideStatus"></span>
        </p>
    </div>
</aside>
