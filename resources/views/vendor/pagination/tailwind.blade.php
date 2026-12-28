@if ($paginator->hasPages())
    @php
        $box = 'inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-xl border px-3 text-sm font-bold tabular-nums';
        $link = "{$box} border-line bg-panel text-ink shadow-(--raised) transition-[color,border-color,scale] duration-160 ease-out hover:border-brand hover:text-brand motion-safe:active:scale-[0.97]";
        $off = "{$box} border-line bg-surface text-muted opacity-60";
    @endphp
    <nav aria-label="{{ $label ?? 'Pagine' }}" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted tabular-nums">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} di {{ $paginator->total() }}</p>

        <ul class="flex flex-wrap items-center gap-1.5">
            <li>
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="{{ $off }}"><x-ui.icon name="arrow-left" :size="15" /> Precedente</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }}"><x-ui.icon name="arrow-left" :size="15" /> Precedente</a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-hidden="true" class="hidden px-1 text-muted md:block">{{ $element }}</li>
                @else
                    @foreach ($element as $page => $url)
                        <li class="hidden md:block">
                            @if ($page === $paginator->currentPage())
                                <span aria-current="page" class="{{ $box }} border-brand/50 bg-brand-soft text-brand">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Pagina {{ $page }}" class="{{ $link }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }}">Successiva <x-ui.icon name="arrow-right" :size="15" /></a>
                @else
                    <span aria-disabled="true" class="{{ $off }}">Successiva <x-ui.icon name="arrow-right" :size="15" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
