@props(['threadExpr'])

<article class="rounded-2xl border border-line bg-white p-4">
    <div class="flex items-center gap-2.5">
        <x-ui.avatar person="$store.recapp.personById({{ $threadExpr }}.author)" />
        <div class="min-w-0">
            <p class="font-bold" x-text="$store.recapp.fullName($store.recapp.personById({{ $threadExpr }}.author))"></p>
            <p class="text-muted" x-text="`${$store.recapp.dateLabel({{ $threadExpr }}.date)} · ${$store.recapp.subjectName({{ $threadExpr }}.subject)}`"></p>
        </div>
    </div>
    <a
        :href="`/threads/${ {{ $threadExpr }}.id }`"
        class="mt-2 flex min-h-11 items-center justify-between gap-3 rounded-lg font-display text-lg font-extrabold hover:text-brand"
    >
        <span class="break-words" x-text="{{ $threadExpr }}.title"></span>
        <x-ui.icon name="arrow-right" :size="17" class="shrink-0 text-brand" />
    </a>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        <template x-for="tag in {{ $threadExpr }}.tags" :key="tag">
            <x-ui.pill><span x-text="tag"></span></x-ui.pill>
        </template>
        <span
            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold"
            :class="$store.recapp.toneClass({{ $threadExpr }}.solution ? 'teal' : 'blue')"
            x-text="{{ $threadExpr }}.solution ? 'Risolta' : 'Aperta'"
        ></span>
    </div>
    <div class="mt-3 flex flex-wrap gap-4 text-muted">
        <span class="flex items-center gap-1.5">
            <x-ui.icon name="message-circle" :size="16" />
            <span x-text="`${ {{ $threadExpr }}.replies.length } risposte`"></span>
        </span>
        <span class="flex items-center gap-1.5">
            <x-ui.icon name="eye" :size="16" />
            <span x-text="{{ $threadExpr }}.views"></span>
        </span>
        <template x-if="{{ $threadExpr }}.attachments && {{ $threadExpr }}.attachments.length">
            <span class="flex items-center gap-1.5">
                <x-ui.icon name="paperclip" :size="16" />
                <span x-text="`${ {{ $threadExpr }}.attachments.length } allegati`"></span>
            </span>
        </template>
    </div>
</article>
