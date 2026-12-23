@props(['planExpr'])

<article class="flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 sm:p-5">
    <template x-if="{{ $planExpr }}.cover && $store.recapp.isSafeUrl({{ $planExpr }}.cover)">
        <div class="relative grid h-24 place-items-center overflow-hidden rounded-xl bg-[#eeebff] text-brand">
            <x-ui.icon name="book-open" :size="28" />
            <img alt="" :src="{{ $planExpr }}.cover" x-on:error="$el.hidden = true" class="absolute inset-0 size-full object-cover">
        </div>
    </template>

    <div class="flex flex-wrap gap-2">
        <span
            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold"
            :class="$store.recapp.toneClass($store.recapp.subjectOf({{ $planExpr }}.subject)?.color || 'violet')"
            x-text="$store.recapp.subjectName({{ $planExpr }}.subject)"
        ></span>
        <span
            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold"
            :class="$store.recapp.toneClass({{ $planExpr }}.difficulty === 'Avanzato' ? 'orange' : 'teal')"
            x-text="{{ $planExpr }}.difficulty"
        ></span>
    </div>

    <div>
        <h3 class="font-display text-lg font-extrabold break-words" x-text="{{ $planExpr }}.title"></h3>
        <p class="mt-1 text-muted" x-text="`Di ${$store.recapp.fullName($store.recapp.personById({{ $planExpr }}.author))}`"></p>
    </div>

    <p class="text-muted" x-text="{{ $planExpr }}.description"></p>

    <div class="flex flex-wrap gap-x-4 gap-y-2 text-muted">
        <span class="flex items-center gap-1.5">
            <x-ui.icon name="file-text" :size="16" />
            <span x-text="`${$store.recapp.planCounts({{ $planExpr }}).pdf} PDF · ${$store.recapp.planCounts({{ $planExpr }}).quiz} quiz`"></span>
        </span>
        <span class="flex items-center gap-1.5">
            <x-ui.icon name="clock-3" :size="16" />
            <span x-text="`${ {{ $planExpr }}.minutes } min`"></span>
        </span>
        <span class="flex items-center gap-1.5">
            <x-ui.icon name="users" :size="16" />
            <span x-text="$store.recapp.followers({{ $planExpr }})"></span>
        </span>
        <span class="flex items-center gap-1.5">
            <x-ui.icon name="star" :size="16" />
            <span x-text="{{ $planExpr }}.rating ? {{ $planExpr }}.rating.toFixed(1).replace('.', ',') : 'Non valutato'"></span>
        </span>
    </div>

    <template x-if="$store.recapp.state.progress[$store.recapp.progressKey($store.recapp.me?.id || '', {{ $planExpr }}.id)]">
        <div>
            <div
                class="mb-1 font-semibold text-brand"
                x-text="`${$store.recapp.percent({{ $planExpr }}, $store.recapp.state.progress[$store.recapp.progressKey($store.recapp.me?.id || '', {{ $planExpr }}.id)])}% completato`"
            ></div>
            <x-ui.progress-bar expr="$store.recapp.percent({{ $planExpr }}, $store.recapp.state.progress[$store.recapp.progressKey($store.recapp.me?.id || '', {{ $planExpr }}.id)])" />
        </div>
    </template>

    <div class="mt-auto flex flex-wrap gap-2 pt-1">
        <template x-if="!{{ $planExpr }}.draft">
            <a
                :href="`/plans/${ {{ $planExpr }}.id }`"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-[#3930ae]"
            >
                <span x-text="$store.recapp.state.progress[$store.recapp.progressKey($store.recapp.me?.id || '', {{ $planExpr }}.id)] ? 'Apri percorso' : 'Visualizza piano'"></span>
                <x-ui.icon name="arrow-right" :size="16" />
            </a>
        </template>
        <template x-if="{{ $planExpr }}.author === $store.recapp.me?.id">
            <a
                :href="`/plans/create?edit=${encodeURIComponent({{ $planExpr }}.id)}`"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand"
                x-text="{{ $planExpr }}.draft ? 'Riprendi bozza' : 'Modifica'"
            ></a>
        </template>
    </div>
</article>
