@props(['material', 'showCourse' => true])

@php
    $file = $material->storedFile;
    $sizeKb = $file !== null ? $file->size_bytes / 1024 : 0;
    $reviewsCount = (int) ($material->getAttribute('reviews_count') ?? 0);
    $average = (float) ($material->getAttribute('reviews_avg_rating') ?? 0);
@endphp

{{--
    One material in a list: the whole row opens its page. The slot holds the actions of its owner.
    On a wide screen votes and details have their own column, so that a list can be compared at a glance.
--}}
<li class="recapp-row relative flex items-start gap-3 p-4 sm:gap-4 sm:px-5">
    <x-recapp.file-sheet :format="$file?->format" class="mt-0.5" />

    <div class="min-w-0 flex-1 lg:grid lg:grid-cols-[minmax(0,1fr)_17.5rem] lg:gap-x-8">
        <h3 class="col-start-1 font-display text-base leading-snug font-extrabold tracking-[-.015em] text-ink">
            <a href="{{ route('materials.reviews.index', $material) }}" class="recapp-stretch hover:text-brand">{{ $material->title }}</a>
        </h3>
        @if ($material->description)
            <p class="col-start-1 mt-1 line-clamp-2 max-w-[75ch] text-muted">{{ $material->description }}</p>
        @endif

        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-muted tabular-nums lg:contents">
            @if ($showCourse)
                <x-recapp.course-chip :course="$material->course" class="col-start-1 lg:mt-2 lg:justify-self-start" />
            @endif
            @if ($reviewsCount > 0)
                <span class="col-start-2 row-start-1 inline-flex items-center gap-1.5 font-semibold">
                    <x-ui.stars :value="$average" />
                    <strong class="text-ink">{{ number_format($average, 1, ',', '.') }}</strong>
                    ({{ trans_choice(':count recensione|:count recensioni', $reviewsCount) }})
                </span>
            @else
                <span class="col-start-2 row-start-1 self-center">Nessuna recensione</span>
            @endif
        </div>

        <p class="col-start-2 row-span-3 row-start-2 mt-1.5 text-xs text-muted tabular-nums lg:mt-1">
            <span class="lg:block">{{ $material->type->label() }} {{ $material->academic_year }}@if ($file !== null), {{ $sizeKb >= 1024 ? number_format($sizeKb / 1024, 1, ',', '.').' MB' : number_format($sizeKb, 0, ',', '.').' KB' }}@endif</span>
            <span class="lg:hidden">&middot;</span>
            <span class="lg:mt-0.5 lg:block">{{ $material->author->name ?? 'Utente eliminato' }}, {{ $material->created_at?->timezone(config('app.timezone'))->format('d/m/Y') }} &middot; {{ $material->download_count }} download</span>
        </p>
    </div>

    {{-- Same width with and without the actions of the owner, which come first: the columns stay in line. --}}
    <div class="relative flex shrink-0 gap-1 max-sm:flex-col sm:flex-row-reverse lg:w-38">
        <x-ui.button variant="soft" :href="route('materials.download', $material)" aria-label="Scarica {{ $material->title }}" class="max-sm:w-11">
            <x-ui.icon name="download" :size="16" />
            <span class="max-sm:hidden">Scarica</span>
        </x-ui.button>
        {{ $slot }}
    </div>
</li>
