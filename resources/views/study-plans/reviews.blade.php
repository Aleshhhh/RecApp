@extends('layouts.app')

@section('title', 'Recensioni piano · '.$canonicalPlan->title)

@section('content')
    @php
        $average = $summary['average_rating'];
        $ratingsCount = $summary['ratings_count'];
        $totalReviews = $summary['reviews_count'];
        $userReview = $summary['user_review'];
        $canReview = $eligibility['can_review'];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <a href="{{ route('study-plans.show', $studyPlan) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna al piano di studio
            </a>
            <x-recapp.tutorial video="plans" />
        </div>

        <x-ui.panel class="flex flex-wrap items-start gap-x-5 gap-y-4 p-5 sm:p-6">
            <x-recapp.course-tile :id="$canonicalPlan->course_id" :name="$canonicalPlan->course?->name ?? ''" class="recapp-cover-tile-large max-sm:hidden" />

            <div class="min-w-0 flex-[1_1_18rem]">
                <h1 class="font-display text-2xl leading-tight font-extrabold tracking-[-.025em] text-ink sm:text-3xl">{{ $canonicalPlan->title }}</h1>
                @if ($canonicalPlan->description)
                    <p class="mt-2 max-w-3xl text-muted">{{ $canonicalPlan->description }}</p>
                @endif
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @if ($canonicalPlan->course)
                        <x-recapp.course-chip :course="$canonicalPlan->course" />
                    @endif
                    @if ($isArchived)
                        <x-ui.pill tone="orange">Archiviato · Sola lettura</x-ui.pill>
                    @endif
                </div>
                <p class="mt-2 text-xs text-muted tabular-nums">
                    Creato da {{ $canonicalPlan->author?->name ?? 'Studente RecApp' }}
                    &middot; {{ trans_choice(':count recensione|:count recensioni', $totalReviews) }}
                </p>
            </div>

            @can('clone', $canonicalPlan)
                <form method="POST" action="{{ route('study-plans.clone', $canonicalPlan) }}">
                    @csrf
                    <x-ui.honeypot />
                    <x-ui.button type="submit" variant="secondary">
                        Importa nella mia area
                    </x-ui.button>
                </form>
            @endcan
        </x-ui.panel>

        {{-- Riepilogo valutazioni in stelle --}}
        @if ($ratingsCount > 0)
            <x-ui.panel class="grid items-center gap-x-10 gap-y-5 p-5 sm:grid-cols-[auto_minmax(0,1fr)] sm:p-6">
                <div>
                    <p class="font-display text-5xl leading-none font-extrabold tracking-[-.04em] text-ink tabular-nums">
                        {{ number_format((float) $average, 1, ',', '.') }}<span class="text-xl font-bold tracking-normal text-muted"> su 5</span>
                    </p>
                    <x-ui.stars :value="$average" :size="22" class="mt-3" />
                    <p class="mt-1 text-muted tabular-nums">
                        {{ trans_choice(':count valutazione in stelle|:count valutazioni in stelle', $ratingsCount) }}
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
                                <span class="block h-full rounded-full bg-star recapp-w-{{ (int) round(($countForStar / $ratingsCount) * 100) }}"></span>
                            </dd>
                        </div>
                    @endfor
                </dl>
            </x-ui.panel>
        @endif

        {{-- Form recensione (solo chi ha importato e completato >= 20%) --}}
        @if ($canReview)
            <x-ui.panel class="p-5 sm:p-6">
                <h2 class="mb-1 font-display text-lg font-extrabold text-ink">
                    {{ $userReview !== null ? 'Aggiorna la tua recensione' : 'Recensisci questo piano di studio' }}
                </h2>
                <p class="mb-4 text-xs text-muted">
                    Hai importato questo piano e completato il {{ str_replace('.', ',', (string) $eligibility['completion_percentage']) }}%. Puoi lasciare una valutazione in stelle, un commento o entrambi.
                </p>

                <form method="POST" action="{{ route('study-plans.reviews.store', $studyPlan) }}" class="grid max-w-2xl gap-4">
                    @csrf
                    <x-ui.honeypot />

                    <div>
                        <x-ui.star-input name="rating" title="Valutazione in stelle (facoltativa se scrivi un commento)" :value="old('rating', $userReview?->rating)" :required="false" />
                        <x-ui.field-error name="rating" />
                    </div>

                    <x-ui.label title="Commento (facoltativo se selezioni le stelle, max 1000 caratteri)">
                        <x-ui.textarea name="comment" rows="3" maxlength="1000" placeholder="Racconta come ti sei trovato con questo percorso di studio, l'ordine dei materiali e i quiz…">{{ old('comment', $userReview?->comment) }}</x-ui.textarea>
                        <x-ui.field-error name="comment" />
                    </x-ui.label>

                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" variant="primary">
                            {{ $userReview !== null ? 'Aggiorna recensione' : 'Pubblica recensione' }}
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.panel>
        @elseif ($isArchived)
            <x-ui.notice tone="warning" icon="lock-keyhole">
                Questo insegnamento è archiviato in sola lettura storica: le recensioni restano consultabili ma non è possibile aggiungerne o eliminarne.
            </x-ui.notice>
        @elseif ($eligibility['reason'])
            <x-ui.notice icon="lock-keyhole">{{ $eligibility['reason'] }}</x-ui.notice>
        @endif

        {{-- Lista recensioni --}}
        <section aria-label="Elenco recensioni piano di studio" class="space-y-3">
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
                                    @if ($review->rating !== null)
                                        <x-ui.stars :value="$review->rating" :size="14" />
                                        <span class="sr-only">{{ $review->rating }} su 5,</span>
                                    @endif
                                    {{ $review->updated_at?->timezone(config('app.timezone'))->format('d/m/Y') }}
                                </p>
                                @if ($review->comment)
                                    <p class="mt-2 max-w-[75ch] leading-relaxed whitespace-pre-wrap text-ink">{{ $review->comment }}</p>
                                @endif
                            </div>
                            @can('delete', $review)
                                <form method="POST" action="{{ route('study-plans.reviews.destroy', ['studyPlan' => $studyPlan, 'review' => $review]) }}">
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
                <x-ui.empty icon="star" title="Ancora nessuna recensione" :description="$canReview ? 'Sii il primo studente a condividere la tua esperienza con questo piano di studio.' : 'Quando uno studente che ha importato e usato il piano almeno al 20% lascia una recensione, apparirà qui.'" />
            @endif
        </section>
    </div>
@endsection
