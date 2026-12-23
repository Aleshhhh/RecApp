<aside aria-label="Missione del primo piano di studio" class="relative isolate grid gap-4 overflow-hidden rounded-2xl border border-[#dfd9fb] bg-[#f0edff] p-4 sm:p-5">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,#e0d8ff,transparent_63%)]"></div>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <x-ui.pill>
            <x-ui.icon name="sparkles" :size="13" />
            Missione · Primo piano
        </x-ui.pill>
        <p class="font-extrabold text-brand" x-text="`Passaggio ${step + 1} di 5`"></p>
    </div>
    <div class="flex items-start gap-3">
        <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-xl border border-white bg-white text-2xl shadow-sm motion-safe:animate-[recapp-guide-float_2.7s_ease-in-out_2]" x-text="guideEntry.emoji"></span>
        <div>
            <h2 class="font-display text-lg leading-tight font-extrabold tracking-tight" x-text="guideEntry.title"></h2>
            <p class="mt-1 max-w-[77ch] text-muted" x-text="guideEntry.text"></p>
        </div>
    </div>
    <template x-if="step === 3">
        <div class="flex flex-wrap items-center gap-2 sm:pl-14" aria-label="Sequenza da ottenere: PDF 1, quiz intermedio, PDF 2, quiz finale">
            <span class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-white px-2.5 py-1 font-bold text-brand">
                <x-ui.icon name="file-text" :size="15" /> PDF 1
            </span>
            <x-ui.icon name="arrow-right" :size="15" class="text-brand" />
            <span class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-[#dff6ef] px-2.5 py-1 font-bold text-[#146b56]">
                <x-ui.icon name="list-checks" :size="15" /> Quiz intermedio
            </span>
            <x-ui.icon name="arrow-right" :size="15" class="text-brand" />
            <span class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-white px-2.5 py-1 font-bold text-brand">
                <x-ui.icon name="file-text" :size="15" /> PDF 2
            </span>
            <x-ui.icon name="arrow-right" :size="15" class="text-brand" />
            <span class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-[#dff6ef] px-2.5 py-1 font-bold text-[#146b56]">
                <x-ui.icon name="list-checks" :size="15" /> Quiz finale
            </span>
        </div>
    </template>
    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
        <div class="w-full sm:max-w-56">
            <x-ui.progress-bar expr="((step + (validStages[step] && step < 4 ? 1 : 0)) / 5) * 100" />
        </div>
        <p role="status" class="flex items-center gap-1.5 font-bold text-brand">
            <template x-if="step === 4"><x-ui.icon name="arrow-down" :size="15" /></template>
            <template x-if="step < 4 && validStages[step]"><x-ui.icon name="check" :size="16" /></template>
            <template x-if="step < 4 && !validStages[step]"><x-ui.icon name="lock-keyhole" :size="14" /></template>
            <span x-text="guideStatus"></span>
        </p>
    </div>
</aside>
