@props(['subjectId'])

<button
    type="button"
    x-data="{ id: @js($subjectId) }"
    :aria-pressed="($store.recapp.me && $store.recapp.isPinned($store.recapp.me.id, id)).toString()"
    x-on:click="$store.recapp.togglePin(id)"
    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand"
>
    <span aria-hidden="true" x-text="$store.recapp.me && $store.recapp.isPinned($store.recapp.me.id, id) ? '★' : '☆'"></span>
    <span x-text="$store.recapp.me && $store.recapp.isPinned($store.recapp.me.id, id) ? 'Nei preferiti' : 'Aggiungi ai preferiti'"></span>
</button>
