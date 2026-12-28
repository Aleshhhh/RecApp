{{-- On a phone the five places of every day are one tap away. The menu keeps all the others. --}}
<nav aria-label="Sezioni principali" class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-line bg-panel pb-[env(safe-area-inset-bottom)] md:hidden">
    @foreach ([
        ['Dashboard', 'house', route('dashboard'), ['dashboard']],
        ['Materie', 'book-open', route('materials.subjects'), ['subjects', 'subjects/*']],
        ['Piani', 'layers-3', route('study-plans.index'), ['plans', 'plans/*']],
        ['Materiali', 'folder-open', route('materials.index'), ['materials', 'materials/*']],
        ['Community', 'messages-square', route('community.index'), ['community', 'threads/*']],
    ] as [$label, $icon, $url, $match])
        @php($isActive = request()->is(...$match))
        <a
            href="{{ $url }}"
            @if ($isActive) aria-current="page" @endif
            class="group grid min-h-14 content-center justify-items-center gap-0.5 text-[11px] font-semibold {{ $isActive ? 'text-brand' : 'text-muted' }}"
        >
            <span class="grid h-7 w-13 place-items-center rounded-full transition-[background-color,scale] duration-160 ease-out group-active:bg-brand-soft motion-safe:group-active:scale-[0.94] {{ $isActive ? 'bg-brand-soft' : '' }}">
                <x-ui.icon :name="$icon" :size="20" :stroke-width="1.8" />
            </span>
            {{ $label }}
        </a>
    @endforeach
</nav>
