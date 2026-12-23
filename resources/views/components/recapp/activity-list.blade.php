@props(['itemsExpr'])

<div x-data="{
    toneFor(kind) {
        return { quiz: 'teal', pdf: 'blue', reply: 'violet', plan: 'orange', upload: 'teal', info: 'orange' }[kind] || 'orange';
    },
    iconFor(kind) {
        return { quiz: 'check', pdf: 'file-text', reply: 'message-circle', plan: 'clipboard-list', upload: 'file-text', info: 'book-open' }[kind] || 'book-open';
    }
}">
    <template x-if="{{ $itemsExpr }}.length">
        <div>
            <template x-for="(e, i) in {{ $itemsExpr }}" :key="e.key">
                <div class="flex items-start gap-3 py-3.5" :class="i ? 'border-t border-line' : ''">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl" :class="$store.recapp.toneClass(toneFor(e.kind))">
                        <template x-if="e.kind === 'quiz'"><x-ui.icon name="check" :size="17" /></template>
                        <template x-if="e.kind === 'pdf' || e.kind === 'upload'"><x-ui.icon name="file-text" :size="17" /></template>
                        <template x-if="e.kind === 'reply'"><x-ui.icon name="message-circle" :size="17" /></template>
                        <template x-if="e.kind === 'plan'"><x-ui.icon name="clipboard-list" :size="17" /></template>
                        <template x-if="e.kind === 'info'"><x-ui.icon name="book-open" :size="17" /></template>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="leading-5 font-bold break-words" x-text="e.text"></p>
                        <p class="mt-0.5 text-muted" x-text="$store.recapp.subjectName(e.subject)"></p>
                        <p class="mt-1 text-xs font-semibold text-muted" x-text="$store.recapp.relative(e.date)"></p>
                    </div>
                    <template x-if="e.points">
                        <span class="shrink-0">
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold" :class="$store.recapp.toneClass(toneFor(e.kind))" x-text="`+${e.points} pt`"></span>
                        </span>
                    </template>
                </div>
            </template>
        </div>
    </template>
    <template x-if="!{{ $itemsExpr }}.length">
        <p class="py-3 text-muted">Le tue attività appariranno qui.</p>
    </template>
</div>
