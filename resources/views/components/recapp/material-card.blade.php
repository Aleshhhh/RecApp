@props([
    'materialExpr',
    'onViewExpr',
    'onEditExpr' => null,
])

<article class="flex min-w-0 flex-col rounded-2xl border border-line bg-white p-4">
    <div class="mb-3 flex items-start gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#eeebff] text-brand">
            <x-ui.icon name="file-text" :size="20" />
        </span>
        <div class="min-w-0">
            <h3 class="font-display font-extrabold break-words" x-text="{{ $materialExpr }}.title"></h3>
            <p class="break-all text-muted" x-text="{{ $materialExpr }}.file"></p>
        </div>
    </div>
    <p class="mb-2 text-muted" x-text="{{ $materialExpr }}.description"></p>
    <p class="mb-2 text-muted" x-text="`${$store.recapp.fullName($store.recapp.personById({{ $materialExpr }}.author))} · ${$store.recapp.dateLabel({{ $materialExpr }}.date)}`"></p>
    <p
        class="mb-4 font-semibold text-muted"
        x-text="`${({{ $materialExpr }}.size / 1024).toFixed(0)} KB · ${ {{ $materialExpr }}.pages ? {{ $materialExpr }}.pages + ' pagine' : 'pagine nel PDF'} · ${$store.recapp.state.plans.filter(p => p.items.some(i => i.kind === 'pdf' && i.material === {{ $materialExpr }}.id)).length} piani`"
    ></p>
    <div class="mt-auto flex flex-wrap items-center gap-2">
        <x-ui.pill><span x-text="$store.recapp.subjectName({{ $materialExpr }}.subject)"></span></x-ui.pill>
        <x-ui.button type="button" variant="secondary" x-on:click="{{ $onViewExpr }}">
            <x-ui.icon name="eye" :size="16" />
            Anteprima
        </x-ui.button>
        @if ($onEditExpr)
            <template x-if="$store.recapp.me?.id === {{ $materialExpr }}.author">
                <x-ui.button type="button" variant="secondary" x-on:click="{{ $onEditExpr }}">
                    Modifica
                </x-ui.button>
            </template>
        @endif
    </div>
</article>
