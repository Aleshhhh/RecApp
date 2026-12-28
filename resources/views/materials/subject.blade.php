@extends('layouts.app')

@section('title', $course->name)

@section('content')
    @php
        $tabs = [
            ['key' => '', 'label' => 'Panoramica'],
            ['key' => 'plans', 'label' => 'Piani di studio'],
            ['key' => 'materials', 'label' => 'Materiali'],
            ['key' => 'community', 'label' => 'Community'],
            ['key' => 'leaderboard', 'label' => 'Classifiche'],
        ];
        $materialsCount = (int) ($course->getAttribute('materials_count') ?? 0);
        $plansCount = (int) ($course->getAttribute('study_plans_count') ?? 0);
        $threadsCount = (int) ($course->getAttribute('threads_count') ?? 0);
        $enrollmentsCount = (int) ($course->getAttribute('enrollments_count') ?? 0);
    @endphp

    <div class="space-y-5">
        <div>
            <a href="{{ route('materials.subjects') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna alle materie
            </a>
        </div>

        <x-ui.panel class="!bg-brand-soft p-5 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <x-ui.pill class="!bg-panel">{{ $course->code }}</x-ui.pill>
                        <span class="text-xs font-bold text-brand">
                            {{ $course->degreeProgramLabel($userDegreeProgramId ?? null) }} · {{ $course->year_of_study }}° anno · {{ $course->semester }}° semestre · {{ $course->credits }} CFU
                        </span>
                        @if ($isArchived)
                            <span class="rounded-full bg-warning-soft px-2.5 py-0.5 text-xs font-extrabold text-warning">
                                Archiviato · Sola lettura storica
                            </span>
                        @elseif ($isElective)
                            <span class="rounded-full bg-warning-soft px-2.5 py-0.5 text-xs font-extrabold text-warning">
                                Esame a scelta
                            </span>
                        @elseif ($isEnrolled)
                            <span class="rounded-full bg-success-soft px-2.5 py-0.5 text-xs font-extrabold text-success">
                                Iscritto
                            </span>
                        @endif
                    </div>

                    <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">{{ $course->name }}</h1>
                    @if ($course->professor_name)
                        <p class="mt-1 text-sm font-semibold text-brand-ink">Docente: {{ $course->professor_name }}</p>
                    @endif
                    @if ($course->description)
                        <p class="mt-2 max-w-3xl text-muted">{{ $course->description }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    @if (! $isArchived)
                        @if (! $isEnrolled && $course->is_active)
                            <form method="POST" action="{{ route('materials.courses.enroll', $course) }}">
                                @csrf
                                <x-ui.honeypot />
                                <x-ui.button type="submit" variant="primary">
                                    {{ $userDegreeProgramId !== null && ! $course->belongsToDegreeProgram($userDegreeProgramId) ? 'Iscriviti (Esame a scelta)' : 'Iscriviti' }}
                                </x-ui.button>
                            </form>
                        @elseif ($canLeave)
                            <form method="POST" action="{{ route('materials.courses.unenroll', $course) }}">
                                @csrf
                                @method('DELETE')
                                <x-ui.honeypot />
                                <x-ui.button type="submit" variant="secondary">
                                    Disiscriviti
                                </x-ui.button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </x-ui.panel>

        @if ($isArchived)
            <div role="status" class="rounded-2xl border border-warning/40 bg-warning-soft/40 px-4 py-3 text-sm font-semibold text-warning">
                Questo insegnamento è stato archiviato in sola lettura storica: i contenuti restano consultabili ma non sono ammessi nuovi caricamenti, piani, discussioni o iscrizioni.
                @if ($course->archive?->reason)
                    <span class="block mt-1 font-normal">Motivo: {{ $course->archive->reason }}</span>
                @endif
            </div>
        @endif

        @if (! $canAccessContent)
            <x-ui.empty
                title="{{ $isArchived ? 'Insegnamento archiviato riservato agli iscritti' : 'Iscriviti per accedere ai contenuti del corso' }}"
                description="{{ $isArchived ? 'Questo corso è in sola lettura storica e non accetta nuove iscrizioni.' : 'Materiali didattici, piani di studio e discussioni della community sono riservati agli studenti iscritti a questo insegnamento.' }}"
            >
                @if (! $isArchived)
                    <x-slot:action>
                        <form method="POST" action="{{ route('materials.courses.enroll', $course) }}">
                            @csrf
                            <x-ui.honeypot />
                            <x-ui.button type="submit" variant="primary">Iscriviti ora</x-ui.button>
                        </form>
                    </x-slot:action>
                @endif
            </x-ui.empty>
        @else
            <nav
                aria-label="Sezioni della materia"
                x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' })"
                class="-mx-4 flex gap-1 overflow-x-auto border-b border-line px-4 [scrollbar-width:none] sm:mx-0 sm:px-0"
            >
                @foreach ($tabs as $tabItem)
                    @php
                        $isActive = $activeTab === $tabItem['key'];
                        $tabUrl = $tabItem['key'] !== ''
                            ? route('materials.subject', ['course' => $course, 'tab' => $tabItem['key']])
                            : route('materials.subject', ['course' => $course]);
                    @endphp
                    <a
                        href="{{ $tabUrl }}"
                        @if ($isActive) aria-current="page" @endif
                        class="flex min-h-11 shrink-0 items-center border-b-2 px-3 font-bold {{ $isActive ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-brand' }}"
                    >
                        {{ $tabItem['label'] }}
                    </a>
                @endforeach
            </nav>

            @if ($activeTab === 'materials')
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-xl font-extrabold">Materiali del corso</h2>
                        @if (! $isArchived)
                            <x-ui.button variant="primary" :href="route('materials.index', ['course' => $course->id]).'#carica'">
                                <x-ui.icon name="upload" :size="16" />
                                Carica materiale
                            </x-ui.button>
                        @endif
                    </div>

                    @php
                        $hasCourseMatFilters = ($materialFilters['q'] ?? '') !== ''
                            || ($materialFilters['type'] ?? '') !== ''
                            || ($materialFilters['academic_year'] ?? '') !== '';
                    @endphp

                    <x-ui.panel class="p-4">
                        <form method="GET" action="{{ route('materials.subject', ['course' => $course, 'tab' => 'materials']) }}" class="grid gap-3 md:grid-cols-[1.2fr_1fr_1fr_auto] md:items-end">
                            <x-ui.label title="Titolo">
                                <x-ui.input name="q" type="search" value="{{ $materialFilters['q'] }}" placeholder="Cerca…" />
                            </x-ui.label>
                            <x-ui.label title="Tipologia">
                                <x-ui.select name="type">
                                    <option value="">Tutte</option>
                                    @foreach ($materialTypes as $type)
                                        <option value="{{ $type->value }}" @selected($materialFilters['type'] === $type->value)>{{ $type->label() }}</option>
                                    @endforeach
                                </x-ui.select>
                            </x-ui.label>
                            <x-ui.label title="Anno accademico">
                                <x-ui.select name="academic_year">
                                    <option value="">Tutti</option>
                                    @foreach ($academicYears as $year)
                                        <option value="{{ $year }}" @selected($materialFilters['academic_year'] === $year)>{{ $year }}</option>
                                    @endforeach
                                </x-ui.select>
                            </x-ui.label>
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button type="submit" variant="primary">Filtra</x-ui.button>
                                @if ($hasCourseMatFilters)
                                    <x-ui.button variant="subtle" :href="route('materials.subject', ['course' => $course, 'tab' => 'materials'])">Azzera filtri</x-ui.button>
                                @endif
                            </div>
                        </form>
                    </x-ui.panel>

                    @php
                        $courseMaterials = $filteredMaterials ?? $recentMaterials;
                    @endphp

                    @if ($courseMaterials->isNotEmpty())
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            @foreach ($courseMaterials as $material)
                                <x-ui.panel class="flex flex-col justify-between gap-3 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-brand">{{ $material->type->label() }} · {{ $material->academic_year }}</p>
                                            <h3 class="mt-1 line-clamp-2 font-display text-base leading-snug font-extrabold text-ink">{{ $material->title }}</h3>
                                            <p class="mt-1 text-xs text-muted tabular-nums">
                                                {{ $material->author->name ?? 'Utente eliminato' }}
                                                &middot; {{ $material->download_count }} download
                                                @if ((int) ($material->getAttribute('reviews_count') ?? 0) > 0)
                                                    &middot; ★ {{ number_format((float) $material->getAttribute('reviews_avg_rating'), 1, ',', '.') }} ({{ (int) $material->getAttribute('reviews_count') }})
                                                @endif
                                            </p>
                                        </div>
                                        @if ($material->storedFile !== null)
                                            <span class="shrink-0 rounded-full bg-surface px-2.5 py-0.5 text-xs font-bold text-muted">
                                                {{ $material->storedFile->format->label() }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button variant="primary" :href="route('materials.download', $material)">
                                            <x-ui.icon name="download" :size="15" />
                                            Scarica
                                        </x-ui.button>
                                        <x-ui.button variant="secondary" :href="route('materials.reviews.index', $material)">
                                            <x-ui.icon name="star" :size="15" />
                                            Recensioni
                                        </x-ui.button>
                                    </div>
                                </x-ui.panel>
                            @endforeach
                        </div>
                        {{ $filteredMaterials?->links() }}
                    @else
                        <x-ui.empty title="Nessun materiale trovato" description="Non risultano materiali corrispondenti ai filtri selezionati." />
                    @endif
                </section>
            @elseif ($activeTab === 'plans')
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-xl font-extrabold">Piani di studio</h2>
                        @if (! $isArchived)
                            <x-ui.button variant="primary" :href="route('study-plans.create', ['course' => $course->id])">
                                Nuovo piano di studio
                            </x-ui.button>
                        @endif
                    </div>

                    @if ($studyPlans->isNotEmpty())
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            @foreach ($studyPlans as $plan)
                                <x-ui.panel class="flex flex-col justify-between gap-3 p-4">
                                    <div>
                                        <h3 class="font-display text-base font-extrabold text-ink">{{ $plan->title }}</h3>
                                        <p class="mt-1 text-xs text-muted">
                                            Di {{ $plan->author->name ?? 'Studente RecApp' }}
                                            &middot; {{ trans_choice(':count passaggio|:count passaggi', (int) ($plan->getAttribute('items_count') ?? 0)) }}
                                            @if (! $plan->is_public)
                                                &middot; Privato, lo vedi solo tu
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button variant="secondary" :href="route('study-plans.show', $plan)">Apri piano</x-ui.button>
                                        <x-ui.button variant="subtle" :href="route('gamification.leaderboard.study-plan', $plan)">
                                            <x-ui.icon name="trophy" :size="15" />
                                            Classifica
                                        </x-ui.button>
                                    </div>
                                </x-ui.panel>
                            @endforeach
                        </div>
                        {{ $studyPlans->links() }}
                    @else
                        <x-ui.empty title="Nessun piano di studio" description="Crea il primo percorso di studio per questo insegnamento." />
                    @endif
                </section>
            @elseif ($activeTab === 'community')
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-xl font-extrabold">Discussioni del corso</h2>
                        @if (! $isArchived)
                            <x-ui.button variant="primary" :href="route('community.create', ['course' => $course->id])">
                                Nuova discussione
                            </x-ui.button>
                        @endif
                    </div>

                    @if ($recentThreads->isNotEmpty())
                        <div class="space-y-3">
                            @foreach ($recentThreads as $thread)
                                <x-ui.panel class="relative flex flex-wrap items-center justify-between gap-3 p-4 transition-colors hover:border-brand/50">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('community.show', $thread) }}" class="font-display text-base font-extrabold text-ink after:absolute after:inset-0 after:rounded-2xl hover:text-brand focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-brand">
                                            {{ $thread->title }}
                                        </a>
                                        <p class="mt-1 text-xs text-muted">
                                            {{ $thread->author->name ?? 'Utente eliminato' }}
                                            &middot; {{ trans_choice(':count risposta|:count risposte', (int) ($thread->getAttribute('replies_count') ?? 0)) }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <x-recapp.thread-status :$thread />
                                    </div>
                                </x-ui.panel>
                            @endforeach
                        </div>
                        {{ $recentThreads->links() }}
                    @else
                        <x-ui.empty title="Nessuna discussione" description="Apri il primo quesito nella community di questo corso." />
                    @endif
                </section>
            @elseif ($activeTab === 'leaderboard')
                <x-ui.panel class="space-y-3 p-5">
                    <h2 class="font-display text-xl font-extrabold text-ink">Classifiche del corso</h2>
                    <p class="text-sm text-muted">Consulta la Classifica Generale oppure apri la classifica dedicata a uno dei piani di studio di questo insegnamento.</p>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="primary" :href="route('gamification.leaderboard')">Classifica generale</x-ui.button>
                        @foreach ($studyPlans->take(4) as $plan)
                            <x-ui.button variant="secondary" :href="route('gamification.leaderboard.study-plan', $plan)">
                                {{ \Illuminate\Support\Str::limit($plan->title, 28) }}
                            </x-ui.button>
                        @endforeach
                    </div>
                </x-ui.panel>
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <x-ui.panel class="p-4">
                        <p class="text-xs font-bold uppercase text-muted">Materiali</p>
                        <p class="mt-1 font-display text-2xl font-extrabold text-brand tabular-nums">{{ $materialsCount }}</p>
                    </x-ui.panel>
                    <x-ui.panel class="p-4">
                        <p class="text-xs font-bold uppercase text-muted">Piani</p>
                        <p class="mt-1 font-display text-2xl font-extrabold text-ink tabular-nums">{{ $plansCount }}</p>
                    </x-ui.panel>
                    <x-ui.panel class="p-4">
                        <p class="text-xs font-bold uppercase text-muted">Discussioni</p>
                        <p class="mt-1 font-display text-2xl font-extrabold text-ink tabular-nums">{{ $threadsCount }}</p>
                    </x-ui.panel>
                    <x-ui.panel class="p-4">
                        <p class="text-xs font-bold uppercase text-muted">Iscritti</p>
                        <p class="mt-1 font-display text-2xl font-extrabold text-success tabular-nums">{{ $enrollmentsCount }}</p>
                    </x-ui.panel>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-ui.panel class="p-5">
                        <x-ui.section-title title="Materiali recenti" :to="route('materials.subject', ['course' => $course, 'tab' => 'materials'])" link="Vedi tutti" />
                        <ul class="divide-y divide-line">
                            @forelse ($recentMaterials->take(4) as $material)
                                <li class="py-1">
                                    <a href="{{ route('materials.download', $material) }}" class="flex min-h-11 items-center justify-between gap-2 text-sm font-semibold text-ink hover:text-brand">
                                        <span class="line-clamp-2">{{ $material->title }}</span>
                                        <x-ui.icon name="download" :size="15" class="shrink-0 text-muted" />
                                    </a>
                                </li>
                            @empty
                                <li class="py-2.5 text-sm text-muted">Nessun materiale recente.</li>
                            @endforelse
                        </ul>
                    </x-ui.panel>

                    <x-ui.panel class="p-5">
                        <x-ui.section-title title="Discussioni recenti" :to="route('materials.subject', ['course' => $course, 'tab' => 'community'])" link="Vedi tutte" />
                        <ul class="divide-y divide-line">
                            @forelse ($recentThreads->take(4) as $thread)
                                <li class="py-1">
                                    <a href="{{ route('community.show', $thread) }}" class="flex min-h-11 items-center text-sm font-semibold text-ink hover:text-brand">{{ $thread->title }}</a>
                                </li>
                            @empty
                                <li class="py-2.5 text-sm text-muted">Nessuna discussione recente.</li>
                            @endforelse
                        </ul>
                    </x-ui.panel>
                </div>
            @endif
        @endif
    </div>
@endsection
