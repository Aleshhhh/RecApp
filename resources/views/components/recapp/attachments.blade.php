@props(['filesExpr'])

<div x-data="{ openFile: null }">
    <template x-if="{{ $filesExpr }} && {{ $filesExpr }}.length">
        <div class="mt-3 flex flex-wrap gap-2">
            <template x-for="(f, i) in {{ $filesExpr }}" :key="i">
                <button
                    type="button"
                    class="inline-flex min-h-11 max-w-full items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold break-all text-ink transition-colors hover:border-brand hover:text-brand"
                    x-on:click="openFile = f"
                >
                    <x-ui.icon name="paperclip" :size="16" class="shrink-0" />
                    <span x-text="f.name"></span>
                </button>
            </template>
        </div>
    </template>

    <x-ui.modal
        title="Allegato"
        data-title-expr="openFile ? openFile.name : 'Allegato'"
        open-expr="openFile !== null"
        close-expr="openFile = null"
    >
        <template x-if="openFile && $store.recapp.isSafeUrl(openFile.data)">
            <div>
                <template x-if="openFile.data.startsWith('data:image/')">
                    <img :src="openFile.data" :alt="openFile.name" class="mb-3 max-h-[55vh] max-w-full object-contain">
                </template>
                <template x-if="!openFile.data.startsWith('data:image/')">
                    <object :data="openFile.data" :aria-label="openFile.name" class="mb-3 h-[50vh] w-full">
                        <p>Anteprima non disponibile. Scarica l’allegato.</p>
                    </object>
                </template>
                <a
                    :href="openFile.data"
                    :download="openFile.name"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-[#3930ae]"
                >
                    Scarica allegato
                </a>
            </div>
        </template>
    </x-ui.modal>
</div>
