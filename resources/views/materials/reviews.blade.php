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
        <div>
            <a href="{{ route('materials.index', ['course' => $material->course_id]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna ai materiali didattici
            </a>
        </div>

        <x-ui.panel class="p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <x-ui.pill>{{ $material->course?->code ?? 'Corso' }} · {{ $material->course?->name ?? 'Insegnamento' }}</x-ui.pill>
                        <x-ui.pill tone="neutral">{{ $material->type->label() }} &middot; A.A. {{ $material->academic_year }}</x-ui.pill>
                        @if ($isArchived)
                            <x-ui.pill tone="orange">Archiviato · Sola lettura</x-ui.pill>
                        @endif
                    </div>

                    <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">{{ $material->title }}</h1>
                    @if ($material->description)
                        <p class="mt-2 max-w-3xl text-sm text-muted text-pretty">{{ $material->description }}</p>
                    @endif
                    <p class="mt-2 text-xs text-muted tabular-nums">
                        Caricato da <strong>{{ $material->author?->name ?? 'Utente eliminato' }}</strong>
                        &middot; {{ $material->download_count }} download
                    </p>
                </div>

                <x-ui.button variant="primary" :href="route('materials.download', $material)">
                    <x-ui.icon name="download" :size="15" />
                    Scarica
                </x-ui.button>
            </div>
        </x-ui.panel>

        {{-- Riepilogo valutazioni --}}
        <div class="grid gap-4 lg:grid-cols-[280px_minmax(0,1fr)]">
            <x-ui.panel class="flex flex-col items-center justify-center p-6 text-center">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Valutazione media</p>
                <p class="mt-2 font-display text-5xl font-extrabold text-brand tabular-nums">
                    {{ $average !== null ? number_format($average, 1, ',', '.') : '—' }}
                </p>
                <p class="mt-2 text-sm font-semibold text-ink tabular-nums">
                    @if ($totalReviews === 0)
                        Nessuna recensione
                    @elseif ($totalReviews === 1)
                        Basata su 1 recensione
                    @else
                        Basata su {{ $totalReviews }} recensioni
                    @endif
                </p>
            </x-ui.panel>

            <x-ui.panel class="space-y-3 p-5 sm:p-6">
                <h2 class="font-display text-lg font-extrabold text-ink">Distribuzione punteggi</h2>
                <div class="space-y-2.5">
                    @for ($stars = 5; $stars >= 1; $stars--)
                        @php
                            $countForStar = $summary['distribution'][$stars] ?? 0;
                            $percent = $totalReviews > 0 ? (int) round(($countForStar / $totalReviews) * 100) : 0;
                        @endphp
                        <div class="grid grid-cols-[5rem_1fr_2rem] items-center gap-3 text-sm tabular-nums">
                            <span class="flex items-center gap-1 font-bold whitespace-nowrap text-ink">
                                <x-ui.icon name="star" :size="14" class="text-warning" />
                                {{ $stars }} {{ $stars === 1 ? 'stella' : 'stelle' }}
                            </span>
                            <x-ui.progress-bar :value="$percent" :label="'Percentuale valutazioni da '.$stars.' stelle'" />
                            <span class="text-right text-xs font-bold text-muted">{{ $countForStar }}</span>
                        </div>
                    @endfor
                </div>
            </x-ui.panel>
        </div>

        {{-- Form valutazione --}}
        @if ($canReview)
            <x-ui.panel class="p-5 sm:p-6">
                <h2 class="mb-4 font-display text-lg font-extrabold text-ink">
                    {{ $userReview !== null ? 'Aggiorna la tua recensione' : 'Lascia una recensione' }}
                </h2>

                <form method="POST" action="{{ route('materials.reviews.store', $material) }}" class="grid gap-4 max-w-2xl">
                    @csrf
                    <x-ui.honeypot />

                    <x-ui.label title="Valutazione (da 1 a 5 stelle)">
                        <x-ui.select name="rating" required>
                            @for ($score = 5; $score >= 1; $score--)
                                <option value="{{ $score }}" @selected((int) old('rating', $userReview?->rating ?? 5) === $score)>
                                    {{ $score }} {{ $score === 1 ? 'stella' : 'stelle' }}
                                </option>
                            @endfor
                        </x-ui.select>
                        <x-ui.field-error name="rating" />
                    </x-ui.label>

                    <x-ui.label title="Commento (facoltativo, max 1000 caratteri)">
                        <x-ui.textarea name="comment" rows="3" maxlength="1000" placeholder="Segnala chiarezza, completezza ed eventuali suggerimenti utili ai colleghi...">{{ old('comment', $userReview?->comment) }}</x-ui.textarea>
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
            <div role="status" class="rounded-2xl border border-warning/40 bg-warning-soft/40 px-4 py-3 text-sm font-semibold text-warning">
                Questo insegnamento è archiviato in sola lettura storica (RNF-2.5): le recensioni restano consultabili ma non è possibile aggiungerne o eliminarne.
            </div>
        @elseif ($isAuthor)
            <div role="status" class="rounded-2xl border border-line bg-surface px-4 py-3 text-sm font-semibold text-muted">
                Non puoi valutare un materiale didattico caricato da te.
            </div>
        @endif

        {{-- Lista recensioni --}}
        <section aria-label="Elenco recensioni" class="space-y-3">
            <h2 class="font-display text-xl font-extrabold text-ink tabular-nums">
                Recensioni ({{ $totalReviews }})
            </h2>

            @forelse ($summary['reviews'] as $review)
                <x-ui.panel class="p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <x-ui.avatar :name="$review->user?->name ?? 'Utente eliminato'" size="size-9 text-xs" />
                            <div>
                                <p class="font-bold text-ink">{{ $review->user?->name ?? 'Utente eliminato' }}</p>
                                <p class="text-xs text-muted tabular-nums">
                                    {{ $review->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.pill tone="orange" class="tabular-nums">
                                ★ {{ $review->rating }}/5
                            </x-ui.pill>

                            @can('delete', $review)
                                <form method="POST" action="{{ route('materials.reviews.destroy', ['material' => $material, 'review' => $review]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.honeypot />
                                    <x-ui.button type="submit" variant="secondary">
                                        <x-ui.icon name="trash-2" :size="14" />
                                        Elimina
                                    </x-ui.button>
                                </form>
                            @endcan
                        </div>
                    </div>

                    @if ($review->comment)
                        <p class="mt-3 text-sm leading-relaxed break-words whitespace-pre-wrap text-ink">{{ $review->comment }}</p>
                    @endif
                </x-ui.panel>
            @empty
                <x-ui.empty title="Ancora nessuna recensione" description="Sii il primo studente del corso a valutare l'utilità di questo materiale." />
            @endforelse
        </section>
    </div>
@endsection
