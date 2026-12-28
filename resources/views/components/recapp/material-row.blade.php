@props(['material', 'showCourse' => true])

@php
    $file = $material->storedFile;
    $sizeKb = $file !== null ? $file->size_bytes / 1024 : 0;
    $reviewsCount = (int) ($material->getAttribute('reviews_count') ?? 0);
    $average = (float) ($material->getAttribute('reviews_avg_rating') ?? 0);
@endphp

{{-- One material in a list: the whole row opens its page. The slot holds the actions of its owner. --}}
<li class="recapp-row relative flex items-start gap-3 p-4 sm:gap-4 sm:px-5">
    <x-recapp.file-sheet :format="$file?->format" class="mt-0.5" />

    <div class="min-w-0 flex-1">
        <h3 class="font-display text-base leading-snug font-extrabold tracking-[-.015em] text-ink">
            <a href="{{ route('materials.reviews.index', $material) }}" class="recapp-stretch hover:text-brand">{{ $material->title }}</a>
        </h3>
        @if ($material->description)
            <p class="mt-1 line-clamp-2 max-w-[75ch] text-muted">{{ $material->description }}</p>
        @endif

        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-muted tabular-nums">
            @if ($showCourse)
                <x-recapp.course-chip :course="$material->course" />
            @endif
            @if ($reviewsCount > 0)
                <span class="inline-flex items-center gap-1.5 font-semibold">
                    <x-ui.stars :value="$average" />
                    <strong class="text-ink">{{ number_format($average, 1, ',', '.') }}</strong>
                    ({{ trans_choice(':count recensione|:count recensioni', $reviewsCount) }})
                </span>
            @else
                Nessuna recensione
            @endif
        </div>

        <p class="mt-1.5 text-xs text-muted tabular-nums">
            {{ $material->type->label() }} {{ $material->academic_year }}@if ($file !== null), {{ $sizeKb >= 1024 ? number_format($sizeKb / 1024, 1, ',', '.').' MB' : number_format($sizeKb, 0, ',', '.').' KB' }}@endif
            &middot; {{ $material->author->name ?? 'Utente eliminato' }}, {{ $material->created_at?->timezone(config('app.timezone'))->format('d/m/Y') }}
            &middot; {{ $material->download_count }} download
        </p>
    </div>

    <div class="relative flex shrink-0 gap-1 max-sm:flex-col">
        <x-ui.button variant="soft" :href="route('materials.download', $material)" aria-label="Scarica {{ $material->title }}" class="max-sm:w-11">
            <x-ui.icon name="download" :size="16" />
            <span class="max-sm:hidden">Scarica</span>
        </x-ui.button>
        {{ $slot }}
    </div>
</li>
