@props(['materialExpr'])

<div
    x-data="{ page: 1, zoom: 100 }"
    x-effect="if ({{ $materialExpr }}?.id) { page = 1; zoom = 100; }"
>
    <template x-if="{{ $materialExpr }}?.data && $store.recapp.isSafeUrl({{ $materialExpr }}.data)">
        <div class="grid gap-3">
            <object
                :data="{{ $materialExpr }}.data"
                type="application/pdf"
                :aria-label="{{ $materialExpr }}.title"
                class="h-[55vh] w-full rounded-xl border border-line"
            >
                <p class="p-4">Anteprima non supportata dal browser. Scarica il file per visualizzarlo.</p>
            </object>
            <a
                :href="{{ $materialExpr }}.data"
                :download="{{ $materialExpr }}.file"
                class="inline-flex min-h-11 items-center justify-center gap-2 justify-self-start rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand"
            >
                <x-ui.icon name="download" :size="16" />
                Scarica PDF
            </a>
        </div>
    </template>

    <template x-if="{{ $materialExpr }} && !{{ $materialExpr }}.data">
        <div class="overflow-hidden rounded-xl border border-line">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-white p-2">
                <div class="flex items-center gap-1">
                    <x-ui.button type="button" variant="secondary" x-bind:disabled="page <= 1" x-on:click="page = Math.max(1, page - 1)">Indietro</x-ui.button>
                    <span class="px-1 text-muted" x-text="`${page} / ${ {{ $materialExpr }}.pages }`"></span>
                    <x-ui.button type="button" variant="secondary" x-bind:disabled="page >= {{ $materialExpr }}.pages" x-on:click="page = Math.min({{ $materialExpr }}.pages, page + 1)">Avanti</x-ui.button>
                </div>
                <div class="flex items-center gap-1">
                    <x-ui.button type="button" variant="secondary" aria-label="Riduci zoom" x-bind:disabled="zoom <= 75" x-on:click="zoom = Math.max(75, zoom - 25)">
                        <x-ui.icon name="minus" :size="15" />
                    </x-ui.button>
                    <span class="px-1 text-muted" x-text="`${zoom}%`"></span>
                    <x-ui.button type="button" variant="secondary" aria-label="Aumenta zoom" x-bind:disabled="zoom >= 175" x-on:click="zoom = Math.min(175, zoom + 25)">
                        <x-ui.icon name="plus" :size="15" />
                    </x-ui.button>
                </div>
            </div>
            <div class="max-h-[58vh] overflow-auto bg-[#eeedf7] p-3 sm:p-6">
                <article
                    class="mx-auto min-h-72 max-w-none rounded-md bg-white p-5 shadow-sm sm:p-8"
                    :style="`width: ${zoom}%; font-size: ${Math.max(14, (16 * zoom) / 100)}px`"
                >
                    <p class="mb-3 text-xs font-extrabold tracking-widest text-brand uppercase" x-text="`Dispensa dimostrativa · ${page}`"></p>
                    <h3 class="mb-4 font-display text-xl font-extrabold" x-text="{{ $materialExpr }}.title"></h3>
                    <p x-text="{{ $materialExpr }}.description"></p>
                    <hr class="my-4 border-line">
                    <p class="font-bold" x-text="page === 1 ? 'Obiettivi del capitolo' : `Scheda di ripasso ${page - 1}`"></p>
                    <p
                        class="mt-2 text-muted"
                        x-text="page === 1
                            ? 'Individua le definizioni principali e prova a spiegare il concetto con un esempio. Usa il quiz del percorso per verificare la comprensione.'
                            : (page % 2 === 0
                                ? 'Esercizio: costruisci un esempio e un controesempio. Spiega quali ipotesi sono necessarie in ciascun caso.'
                                : 'Verifica: scrivi in tre passaggi il procedimento che useresti per risolvere un esercizio su questo argomento.')"
                    ></p>
                </article>
            </div>
        </div>
    </template>
</div>
