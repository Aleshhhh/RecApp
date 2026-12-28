@extends('layouts.app')

@section('title', 'Recensioni · '.$material->title)

@section('content')
    @php
        $average = $summary['average_rating'];
        $totalReviews = $summary['reviews_count'];
        $userReview = $summary['user_review'];
        $isAuthor = $material->author_id === $user->id;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <a href="{{ route('materials.index', ['course' => $material->course_id]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna ai materiali didattici
            </a>
            <x-recapp.tutorial video="materials" />
        </div>

        <x-ui.panel class="flex flex-wrap items-start gap-x-5 gap-y-4 p-5 sm:p-6">
            <x-recapp.file-sheet :format="$material->storedFile?->format" class="recapp-sheet-large max-sm:hidden" />

            <div class="min-w-0 flex-[1_1_18rem]">
                <h1 class="font-display text-2xl leading-tight font-extrabold tracking-[-.025em] text-ink sm:text-3xl">{{ $material->title }}</h1>
                @if ($material->description)
                    <p class="mt-2 max-w-3xl text-muted">{{ $material->description }}</p>
                @endif
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-recapp.course-chip :course="$material->course" />
                    @if ($isArchived)
                        <x-ui.pill tone="orange">Archiviato · Sola lettura</x-ui.pill>
                    @endif
                </div>
                <p class="mt-2 text-xs text-muted tabular-nums">
                    {{ $material->type->label() }} {{ $material->academic_year }}
                    &middot; {{ $material->author?->name ?? 'Utente eliminato' }}
                    &middot; {{ $material->download_count }} download
                </p>
            </div>

            <x-ui.button variant="primary" :href="route('materials.download', $material)">
                <x-ui.icon name="download" :size="15" />
                Scarica
            </x-ui.button>
        </x-ui.panel>

        {{-- Riepilogo valutazioni --}}
        @if ($totalReviews > 0)
            <x-ui.panel class="grid items-center gap-x-10 gap-y-5 p-5 sm:grid-cols-[auto_minmax(0,1fr)] sm:p-6">
                <div>
                    <p class="font-display text-5xl leading-none font-extrabold tracking-[-.04em] text-ink tabular-nums">
                        {{ number_format((float) $average, 1, ',', '.') }}<span class="text-xl font-bold tracking-normal text-muted"> su 5</span>
                    </p>
                    <x-ui.stars :value="$average" :size="22" class="mt-3" />
                    <p class="mt-1 text-muted tabular-nums">
                        {{ trans_choice(':count recensione|:count recensioni', $totalReviews) }}
                    </p>
                </div>

                <dl class="grid gap-2 sm:border-l sm:border-line sm:pl-10">
                    @for ($stars = 5; $stars >= 1; $stars--)
                        @php
                            $countForStar = $summary['distribution'][$stars] ?? 0;
                        @endphp
                        <div class="grid grid-cols-[4.5rem_1fr_1.5rem] items-center gap-3 tabular-nums">
                            <dt class="font-semibold whitespace-nowrap">{{ $stars }} {{ $stars === 1 ? 'stella' : 'stelle' }}</dt>
                            <dd class="order-last text-right text-xs font-bold text-muted">{{ $countForStar }}</dd>
                            <dd aria-hidden="true" class="h-2 overflow-hidden rounded-full bg-line">
                                <span class="block h-full rounded-full bg-star recapp-w-{{ (int) round(($countForStar / $totalReviews) * 100) }}"></span>
                            </dd>
                        </div>
                    @endfor
                </dl>
            </x-ui.panel>
        @endif

        {{-- Form valutazione --}}
        @if ($canReview)
            <x-ui.panel class="p-5 sm:p-6">
                <h2 class="mb-4 font-display text-lg font-extrabold text-ink">
                    {{ $userReview !== null ? 'Aggiorna la tua recensione' : 'Lascia una recensione' }}
                </h2>

                <form method="POST" action="{{ route('materials.reviews.store', $material) }}" class="grid gap-4 max-w-2xl">
                    @csrf
                    <x-ui.honeypot />

                    <div>
                        <x-ui.star-input name="rating" title="Quanto ti è stato utile?" :value="old('rating', $userReview?->rating)" />
                        <x-ui.field-error name="rating" />
                    </div>

                    <x-ui.label title="Commento (facoltativo, max 1000 caratteri)">
                        <x-ui.textarea name="comment" rows="3" maxlength="1000" placeholder="Segnala chiarezza, completezza ed eventuali suggerimenti utili ai colleghi…">{{ old('comment', $userReview?->comment) }}</x-ui.textarea>
                        <x-ui.field-error name="comment" />
                    </x-ui.label>

                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" variant="primary">
                            {{ $userReview !== null ? 'Aggiorna valutazione' : 'Pubblica valutazione' }}
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.panel>
        @elseif ($isArchived)
            <x-ui.notice tone="warning" icon="lock-keyhole">
                Questo insegnamento è archiviato in sola lettura storica: le recensioni restano consultabili ma non è possibile aggiungerne o eliminarne.
            </x-ui.notice>
        @elseif ($isAuthor)
            <x-ui.notice>Non puoi valutare un materiale didattico caricato da te.</x-ui.notice>
        @endif

        {{-- Lista recensioni --}}
        <section aria-label="Elenco recensioni" class="space-y-3">
            <h2 class="font-display text-xl font-extrabold text-ink tabular-nums">
                Recensioni ({{ $totalReviews }})
            </h2>

            @if ($totalReviews > 0)
                <ul class="divide-y divide-line rounded-2xl border border-line bg-panel">
                    @foreach ($summary['reviews'] as $review)
                        <li class="flex items-start gap-3.5 p-4 sm:p-5">
                            <x-ui.avatar :name="$review->user?->name ?? 'Utente eliminato'" size="size-10" aria-hidden="true" />
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-ink">{{ $review->user?->name ?? 'Utente eliminato' }}</p>
                                <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-muted tabular-nums">
                                    <x-ui.stars :value="$review->rating" :size="14" />
                                    <span class="sr-only">{{ $review->rating }} su 5,</span>
                                    {{ $review->updated_at?->timezone(config('app.timezone'))->format('d/m/Y') }}
                                </p>
                                @if ($review->comment)
                                    <p class="mt-2 max-w-[75ch] leading-relaxed whitespace-pre-wrap text-ink">{{ $review->comment }}</p>
                                @endif
                            </div>
                            @can('delete', $review)
                                <form method="POST" action="{{ route('materials.reviews.destroy', ['material' => $material, 'review' => $review]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.honeypot />
                                    <x-ui.button type="submit" variant="danger-subtle" title="Elimina la recensione">
                                        <x-ui.icon name="trash-2" :size="16" />
                                        <span class="sr-only">Elimina la recensione di {{ $review->user?->name ?? 'Utente eliminato' }}</span>
                                    </x-ui.button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty icon="star" title="Ancora nessuna recensione" :description="$canReview ? 'Sii il primo studente del corso a valutare l\'utilità di questo materiale.' : 'Quando qualcuno lo valuta, la recensione appare qui.'" />
            @endif
        </section>
    </div>
@endsection
