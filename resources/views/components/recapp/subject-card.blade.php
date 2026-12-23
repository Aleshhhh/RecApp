@props(['subjectExpr'])

<a
    :href="`/subjects/${ {{ $subjectExpr }}.id }`"
    class="block min-w-0 rounded-2xl border border-line bg-white p-4 transition hover:border-[#afa6fa] hover:shadow-sm"
>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-1">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl" :class="$store.recapp.toneClass({{ $subjectExpr }}.color)">
            <template x-if="{{ $subjectExpr }}.icon === 'sigma'"><x-ui.icon name="sigma" :size="21" /></template>
            <template x-if="{{ $subjectExpr }}.icon === 'code'"><x-ui.icon name="code-xml" :size="21" /></template>
            <template x-if="{{ $subjectExpr }}.icon === 'atom'"><x-ui.icon name="atom" :size="21" /></template>
            <template x-if="{{ $subjectExpr }}.icon === 'shapes'"><x-ui.icon name="shapes" :size="21" /></template>
            <template x-if="{{ $subjectExpr }}.icon === 'layers'"><x-ui.icon name="layers-3" :size="21" /></template>
            <template x-if="{{ $subjectExpr }}.icon === 'network'"><x-ui.icon name="network" :size="21" /></template>
        </span>
        <template x-if="$store.recapp.me && $store.recapp.isPinned($store.recapp.me.id, {{ $subjectExpr }}.id)">
            <x-ui.pill>Preferita</x-ui.pill>
        </template>
        <template x-if="!$store.recapp.me || !$store.recapp.isPinned($store.recapp.me.id, {{ $subjectExpr }}.id)">
            <x-ui.icon name="arrow-right" :size="17" class="text-brand" />
        </template>
    </div>
    <h3 class="font-display font-extrabold" x-text="{{ $subjectExpr }}.name"></h3>
    <p
        class="mt-1 text-muted"
        x-text="(() => {
            const sid = {{ $subjectExpr }}.id;
            const st = $store.recapp.state;
            const pc = st.plans.filter(p => p.subject === sid && !p.draft).length;
            const mc = st.materials.filter(m => m.subject === sid).length;
            const tc = st.threads.filter(t => t.subject === sid).length;
            return `${pc} piani · ${mc} materiali · ${tc} thread`;
        })()"
    ></p>
</a>
