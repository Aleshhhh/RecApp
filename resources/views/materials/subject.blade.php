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
            <a href="{{ route('materials.subjects') }}" class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="15" />
                Torna alle materie
            </a>
        </div>

        <x-ui.panel class="p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <h1 class="font-display text-2xl font-bold tracking-[-0.02em] text-ink sm:text-3xl">{{ $course->name }}</h1>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                        <x-ui.pill tone="info" class="font-mono">{{ $course->code }}</x-ui.pill>
                        <span class="text-xs text-muted tabular-nums">
                            {{ $course->degreeProgram->name ?? 'Politecnico di Bari' }} &middot; <span class="font-mono">{{ $course->year_of_study }}°</span> anno &middot; <span class="font-mono">{{ $course->semester }}°</span> semestre &middot; <span class="font-mono">{{ $course->credits }} CFU</span>
                        </span>
                        @if ($isElective)
                            <x-ui.pill tone="warning">Esame a scelta</x-ui.pill>
                        @elseif ($isEnrolled)
                            <x-ui.pill tone="success">Iscritto</x-ui.pill>
                        @endif
                    </div>

                    @if ($course->professor_name)
                        <p class="mt-2 text-sm font-medium text-ink">Docente: {{ $course->professor_name }}</p>
                    @endif
                    @if ($course->description)
                        <p class="mt-1.5 max-w-[72ch] text-sm text-muted">{{ $course->description }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    @if (! $isEnrolled && $course->is_active)
                        <form method="POST" action="{{ route('materials.courses.enroll', $course) }}">
                            @csrf
                            <x-ui.honeypot />
                            <x-ui.button type="submit" variant="primary">
                                Iscriviti (Esame a scelta)
                            </x-ui.button>
                        </form>
                    @elseif ($isElective)
                        <form method="POST" action="{{ route('materials.courses.unenroll', $course) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.honeypot />
                            <x-ui.button type="submit" variant="secondary">
                                Disiscriviti
                            </x-ui.button>
                        </form>
                    @endif
                </div>
            </div>
        </x-ui.panel>

        @if (! $canAccessContent)
            <x-ui.empty
                title="Iscriviti per accedere ai contenuti del corso"
                description="Materiali didattici, piani di studio e discussioni della community sono riservati agli studenti iscritti a questo insegnamento."
            >
                <x-slot:action>
                    <form method="POST" action="{{ route('materials.courses.enroll', $course) }}">
                        @csrf
                        <x-ui.honeypot />
                        <x-ui.button type="submit" variant="primary">Iscriviti ora</x-ui.button>
                    </form>
                </x-slot:action>
            </x-ui.empty>
        @else
            <nav aria-label="Sezioni della materia" class="flex flex-wrap gap-1 border-b border-line">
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
                        class="flex min-h-11 items-center border-b-2 px-3.5 text-sm font-semibold transition-colors duration-150 {{ $isActive ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink' }}"
                    >
                        {{ $tabItem['label'] }}
                    </a>
                @endforeach
            </nav>

            @if ($activeTab === 'materials')
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-bold text-ink">Materiali del corso</h2>
                        <x-ui.button variant="primary" :href="route('materials.index', ['course' => $course->id])">
                            Carica o filtra avanzato
                        </x-ui.button>
                    </div>

                    @php
                        $hasCourseMatFilters = ($materialFilters['q'] ?? '') !== ''
                            || ($materialFilters['type'] ?? '') !== ''
                            || ($materialFilters['academic_year'] ?? '') !== '';
                    @endphp

                    <x-ui.panel class="p-4">
                        <form method="GET" action="{{ route('materials.subject', ['course' => $course, 'tab' => 'materials']) }}" class="grid gap-3 md:grid-cols-[1.2fr_1fr_1fr_auto] md:items-end">
                            <x-ui.label title="Titolo">
                                <x-ui.input name="q" type="search" value="{{ $materialFilters['q'] }}" placeholder="Cerca..." />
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
                        <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel">
                            @foreach ($courseMaterials as $material)
                                <article class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:flex-nowrap">
                                    <div class="min-w-0">
                                        <h3 class="truncate font-display text-base font-bold text-ink">{{ $material->title }}</h3>
                                        <div class="mt-1 flex flex-wrap items-center gap-2">
                                            <x-ui.pill tone="neutral">{{ $material->type->label() }}</x-ui.pill>
                                            <span class="font-mono text-xs text-muted tabular-nums">A.A. {{ $material->academic_year }}</span>
                                            @if ($material->storedFile !== null)
                                                <x-ui.pill tone="neutral" class="font-mono">{{ $material->storedFile->format->label() }}</x-ui.pill>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-xs text-muted tabular-nums">
                                            {{ $material->author->name ?? 'Utente eliminato' }}
                                            &middot; {{ $material->download_count }} download
                                        </p>
                                    </div>
                                    <x-ui.button variant="primary" :href="route('materials.download', $material)" class="shrink-0">
                                        <x-ui.icon name="download" :size="15" />
                                        Scarica
                                    </x-ui.button>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <x-ui.empty title="Nessun materiale trovato" description="Non risultano materiali corrispondenti ai filtri selezionati." />
                    @endif
                </section>
            @elseif ($activeTab === 'plans')
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-bold text-ink">Piani di studio pubblici</h2>
                        <x-ui.button variant="primary" :href="route('study-plans.create', ['course' => $course->id])">
                            Nuovo piano di studio
                        </x-ui.button>
                    </div>

                    @if ($publicPlans->isNotEmpty())
                        <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel">
                            @foreach ($publicPlans as $plan)
                                <article class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                                    <div class="min-w-0">
                                        <h3 class="font-display text-base font-bold text-ink">{{ $plan->title }}</h3>
                                        <p class="mt-0.5 text-xs text-muted tabular-nums">
                                            Di {{ $plan->author->name ?? 'Studente RecApp' }}
                                            &middot; <span class="font-mono">{{ (int) ($plan->getAttribute('items_count') ?? 0) }}</span> passaggi
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <a href="{{ route('gamification.leaderboard.study-plan', $plan) }}" class="text-xs font-semibold text-muted hover:text-brand">Classifica</a>
                                        <a href="{{ route('study-plans.show', $plan) }}" class="inline-flex min-h-10 items-center gap-1 text-xs font-semibold text-brand hover:underline">
                                            Apri piano
                                            <x-ui.icon name="arrow-right" :size="14" />
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <x-ui.empty title="Nessun piano pubblico" description="Crea il primo percorso di studio per questo insegnamento." />
                    @endif
                </section>
            @elseif ($activeTab === 'community')
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-bold text-ink">Discussioni del corso</h2>
                        <x-ui.button variant="primary" :href="route('community.create', ['course' => $course->id])">
                            Nuova discussione
                        </x-ui.button>
                    </div>

                    @if ($recentThreads->isNotEmpty())
                        <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel">
                            @foreach ($recentThreads as $thread)
                                <article class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('community.show', $thread) }}" class="font-display text-base font-bold text-ink hover:text-brand">
                                            {{ $thread->title }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-muted tabular-nums">
                                            {{ $thread->author->name ?? 'Utente eliminato' }}
                                            &middot; {{ (int) ($thread->getAttribute('replies_count') ?? 0) }} risposte
                                        </p>
                                    </div>
                                    <a href="{{ route('community.show', $thread) }}" class="inline-flex min-h-10 items-center gap-1 text-xs font-semibold text-brand hover:underline">
                                        Apri
                                        <x-ui.icon name="arrow-right" :size="14" />
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <x-ui.empty title="Nessuna discussione" description="Apri il primo quesito nella community di questo corso." />
                    @endif
                </section>
            @elseif ($activeTab === 'leaderboard')
                <x-ui.panel class="space-y-3 p-5">
                    <h2 class="font-display text-lg font-bold text-ink">Classifiche del corso</h2>
                    <p class="text-sm text-muted">Consulta la Classifica Generale oppure apri la classifica dedicata a uno dei piani di studio di questo insegnamento.</p>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="primary" :href="route('gamification.leaderboard')">Classifica generale</x-ui.button>
                        @foreach ($publicPlans->take(4) as $plan)
                            <x-ui.button variant="secondary" :href="route('gamification.leaderboard.study-plan', $plan)">
                                {{ \Illuminate\Support\Str::limit($plan->title, 28) }}
                            </x-ui.button>
                        @endforeach
                    </div>
                </x-ui.panel>
            @else
                <div class="grid grid-cols-2 divide-x divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel sm:grid-cols-4 sm:divide-y-0">
                    <div class="px-5 py-4">
                        <p class="text-xs font-medium text-muted">Materiali</p>
                        <p class="mt-1 font-mono text-2xl font-semibold text-brand tabular-nums">{{ $materialsCount }}</p>
                    </div>
                    <div class="px-5 py-4">
                        <p class="text-xs font-medium text-muted">Piani</p>
                        <p class="mt-1 font-mono text-2xl font-semibold text-ink tabular-nums">{{ $plansCount }}</p>
                    </div>
                    <div class="px-5 py-4">
                        <p class="text-xs font-medium text-muted">Discussioni</p>
                        <p class="mt-1 font-mono text-2xl font-semibold text-ink tabular-nums">{{ $threadsCount }}</p>
                    </div>
                    <div class="px-5 py-4">
                        <p class="text-xs font-medium text-muted">Iscritti</p>
                        <p class="mt-1 font-mono text-2xl font-semibold text-success tabular-nums">{{ $enrollmentsCount }}</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.panel class="p-5">
                        <x-ui.section-title title="Materiali recenti" :to="route('materials.subject', ['course' => $course, 'tab' => 'materials'])" link="Vedi tutti" />
                        <ul class="divide-y divide-line">
                            @forelse ($recentMaterials->take(4) as $material)
                                <li class="py-1">
                                    <a href="{{ route('materials.download', $material) }}" class="flex min-h-11 items-center justify-between gap-2 text-sm font-medium text-ink hover:text-brand">
                                        <span class="truncate">{{ $material->title }}</span>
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
                                    <a href="{{ route('community.show', $thread) }}" class="flex min-h-11 items-center text-sm font-medium text-ink hover:text-brand">{{ $thread->title }}</a>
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
