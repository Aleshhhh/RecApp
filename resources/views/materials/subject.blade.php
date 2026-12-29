@extends('layouts.app')

@section('title', $course->name)

@section('content')
    @php
        $tabs = [
            ['key' => '', 'label' => 'Panoramica'],
            ['key' => 'plans', 'label' => 'Piani di studio', 'count' => (int) ($course->getAttribute('study_plans_count') ?? 0)],
            ['key' => 'materials', 'label' => 'Materiali', 'count' => (int) ($course->getAttribute('materials_count') ?? 0)],
            ['key' => 'community', 'label' => 'Community', 'count' => (int) ($course->getAttribute('threads_count') ?? 0)],
            ['key' => 'leaderboard', 'label' => 'Classifiche'],
        ];
        $enrollmentsCount = (int) ($course->getAttribute('enrollments_count') ?? 0);
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <a href="{{ route('materials.subjects') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna alle materie
            </a>
            <x-recapp.tutorial video="subject" />
        </div>

        <x-recapp.course-cover :id="$course->id" :name="$course->name" class="recapp-cover-wide p-5 pl-8 sm:p-7 sm:pl-12">
            <h1 class="font-display text-2xl leading-tight font-extrabold tracking-[-.025em] sm:text-3xl">{{ $course->name }}</h1>
            <p class="recapp-cover-line tabular-nums">
                {{ $course->code }} &middot; {{ $course->credits }} CFU &middot; {{ $course->year_of_study }}° anno, {{ $course->semester }}° semestre
            </p>
        </x-recapp.course-cover>

        <div class="flex flex-wrap items-start justify-between gap-4 px-1">
            <div class="min-w-0 flex-[1_1_20rem] space-y-1 text-muted">
                <p class="flex flex-wrap items-center gap-x-2 gap-y-1 font-semibold text-ink">
                    {{ $course->degreeProgramLabel($userDegreeProgramId ?? null) }}
                    @if ($isArchived)
                        <x-ui.pill tone="orange">Archiviato · Sola lettura storica</x-ui.pill>
                    @elseif ($isElective)
                        <x-ui.pill tone="orange">Esame a scelta</x-ui.pill>
                    @elseif ($isEnrolled)
                        <x-ui.pill tone="teal">Iscritto</x-ui.pill>
                    @endif
                </p>
                <p class="flex flex-wrap items-center gap-x-5 gap-y-1 tabular-nums">
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="user-round" :size="15" /> {{ trans_choice(':count studente iscritto|:count studenti iscritti', $enrollmentsCount) }}</span>
                    @if ($course->professor_name)
                        <span class="inline-flex items-center gap-1.5"><x-ui.icon name="graduation-cap" :size="15" /> Docente {{ $course->professor_name }}</span>
                    @endif
                    @if ($course->description)
                        <span class="max-w-3xl">{{ $course->description }}</span>
                    @endif
                </p>
            </div>

            @if (! $isArchived && ! $isEnrolled && $course->is_active)
                <form method="POST" action="{{ route('materials.courses.enroll', $course) }}">
                    @csrf
                    <x-ui.honeypot />
                    <x-ui.button type="submit" variant="primary">
                        {{ $userDegreeProgramId !== null && ! $course->belongsToDegreeProgram($userDegreeProgramId) ? 'Iscriviti (Esame a scelta)' : 'Iscriviti' }}
                    </x-ui.button>
                </form>
            @elseif (! $isArchived && $canLeave)
                <form method="POST" action="{{ route('materials.courses.unenroll', $course) }}">
                    @csrf
                    @method('DELETE')
                    <x-ui.honeypot />
                    <x-ui.button type="submit" variant="quiet">Disiscriviti</x-ui.button>
                </form>
            @endif
        </div>

        @if ($isArchived)
            <x-ui.notice tone="warning" icon="lock-keyhole">
                Questo insegnamento è stato archiviato in sola lettura storica: i contenuti restano consultabili ma non sono ammessi nuovi caricamenti, piani, discussioni o iscrizioni.
                @if ($course->archive?->reason)
                    <span class="mt-1 block font-normal">Motivo: {{ $course->archive->reason }}</span>
                @endif
            </x-ui.notice>
        @endif

        @if (! $canAccessContent)
            <x-ui.empty
                icon="lock-keyhole"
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
                        @if ($tabItem['key'] === 'plans') data-tour="course-plans" @endif
                        @if ($isActive) aria-current="page" @endif
                        class="flex min-h-11 shrink-0 items-center gap-1.5 border-b-2 px-3 font-bold transition-colors {{ $isActive ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-brand' }}"
                    >
                        {{ $tabItem['label'] }}
                        @isset($tabItem['count'])
                            <span class="rounded-full px-1.5 py-px text-xs tabular-nums {{ $isActive ? 'bg-brand-soft' : 'bg-line/70' }}">{{ $tabItem['count'] }}</span>
                        @endisset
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

                    <x-ui.filters
                        :action="route('materials.subject', ['course' => $course, 'tab' => 'materials'])"
                        :in-use="(int) ($materialFilters['type'] !== '') + (int) ($materialFilters['academic_year'] !== '')"
                        :reset="$hasCourseMatFilters ? route('materials.subject', ['course' => $course, 'tab' => 'materials']) : null"
                        class="md:grid-cols-[1.2fr_1fr_1fr_auto]"
                    >
                        <x-slot:search>
                            <x-ui.label title="Titolo">
                                <x-ui.input name="q" type="search" value="{{ $materialFilters['q'] }}" placeholder="Cerca…" />
                            </x-ui.label>
                        </x-slot:search>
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
                    </x-ui.filters>

                    @php
                        $courseMaterials = $filteredMaterials ?? $recentMaterials;
                    @endphp

                    @if ($courseMaterials->isNotEmpty())
                        <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel">
                            @foreach ($courseMaterials as $material)
                                <x-recapp.material-row :$material :show-course="false" />
                            @endforeach
                        </ul>
                        {{ $filteredMaterials?->links() }}
                    @else
                        <x-ui.empty icon="folder-open" title="Nessun materiale trovato" :description="$hasCourseMatFilters ? 'Non risultano materiali corrispondenti ai filtri selezionati.' : 'Appunti, dispense ed esercizi di questo corso compariranno qui.'" />
                    @endif
                </section>
            @elseif ($activeTab === 'plans')
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-xl font-extrabold">Piani di studio</h2>
                        @if (! $isArchived)
                            <x-ui.button variant="primary" data-tour="new-plan" :href="route('study-plans.create', ['course' => $course->id])">
                                Nuovo piano di studio
                            </x-ui.button>
                        @endif
                    </div>

                    @if ($studyPlans->isNotEmpty())
                        <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel">
                            @foreach ($studyPlans as $plan)
                                <li class="recapp-row relative flex flex-wrap items-center justify-between gap-x-4 gap-y-2 p-4 sm:px-5">
                                    <div class="min-w-0 flex-[1_1_16rem]">
                                        <h3 class="font-display text-base leading-snug font-extrabold tracking-[-.015em] text-ink">
                                            <a href="{{ route('study-plans.show', $plan) }}" class="recapp-stretch hover:text-brand">{{ $plan->title }}</a>
                                        </h3>
                                        <p class="mt-1 text-xs text-muted tabular-nums">
                                            {{ trans_choice(':count passaggio|:count passaggi', (int) ($plan->getAttribute('items_count') ?? 0)) }},
                                            di {{ $plan->author->name ?? 'Studente RecApp' }}
                                            @if (! $plan->is_public)
                                                &middot; Privato, lo vedi solo tu
                                            @endif
                                        </p>
                                    </div>
                                    <div class="relative flex flex-wrap gap-1">
                                        <x-ui.button variant="quiet" :href="route('gamification.leaderboard.study-plan', $plan)">
                                            <x-ui.icon name="trophy" :size="15" />
                                            Classifica
                                        </x-ui.button>
                                        <x-ui.button variant="soft" :href="route('study-plans.show', $plan)">Apri piano</x-ui.button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        {{ $studyPlans->links() }}
                    @else
                        <x-ui.empty icon="layers-3" title="Nessun piano di studio" description="Crea il primo percorso di studio per questo insegnamento." />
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
                        <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel">
                            @foreach ($recentThreads as $thread)
                                <x-recapp.thread-row :$thread :show-course="false" />
                            @endforeach
                        </ul>
                        {{ $recentThreads->links() }}
                    @else
                        <x-ui.empty icon="messages-square" title="Nessuna discussione" description="Apri il primo quesito nella community di questo corso." />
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
                @if ($studyPlans->isNotEmpty())
                    <section>
                        <x-ui.section-title title="Piani di studio" :to="route('materials.subject', ['course' => $course, 'tab' => 'plans'])" link="Vedi tutti" />
                        <ul class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,19rem),1fr))] gap-3">
                            @foreach ($studyPlans->take(3) as $plan)
                                <li>
                                    <a href="{{ route('study-plans.show', $plan) }}" class="recapp-row group flex h-full items-start justify-between gap-3 rounded-2xl border border-line bg-panel p-4 hover:border-brand/50">
                                        <span class="min-w-0">
                                            <span class="block font-display text-base leading-snug font-extrabold tracking-[-.015em] text-ink group-hover:text-brand">{{ $plan->title }}</span>
                                            <span class="mt-1 block text-xs text-muted tabular-nums">
                                                {{ trans_choice(':count passaggio|:count passaggi', (int) ($plan->getAttribute('items_count') ?? 0)) }}, di {{ $plan->author->name ?? 'Studente RecApp' }}
                                            </span>
                                        </span>
                                        <x-ui.icon name="arrow-right" :size="17" class="mt-0.5 text-brand" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
                    <section>
                        <x-ui.section-title title="Materiali recenti" :to="route('materials.subject', ['course' => $course, 'tab' => 'materials'])" link="Vedi tutti" />
                        <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel">
                            @forelse ($recentMaterials->take(4) as $material)
                                <li>
                                    <a href="{{ route('materials.download', $material) }}" class="recapp-row group flex items-center gap-3.5 px-4 py-3">
                                        <x-recapp.file-sheet :format="$material->storedFile?->format" />
                                        <span class="min-w-0 flex-1">
                                            <span class="line-clamp-2 font-bold text-ink group-hover:text-brand">{{ $material->title }}</span>
                                            <span class="block truncate text-xs text-muted">{{ $material->type->label() }}, {{ $material->author->name ?? 'Utente eliminato' }}</span>
                                        </span>
                                        <x-ui.icon name="download" :size="17" class="text-muted group-hover:text-brand" />
                                        <span class="sr-only">Scarica</span>
                                    </a>
                                </li>
                            @empty
                                <li class="p-4 text-muted">Nessun materiale recente.</li>
                            @endforelse
                        </ul>
                    </section>

                    <section>
                        <x-ui.section-title title="Discussioni recenti" :to="route('materials.subject', ['course' => $course, 'tab' => 'community'])" link="Vedi tutte" />
                        <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel">
                            @forelse ($recentThreads->take(4) as $thread)
                                <li>
                                    <a href="{{ route('community.show', $thread) }}" class="recapp-row group block px-4 py-3">
                                        <span class="line-clamp-2 font-bold text-ink group-hover:text-brand">{{ $thread->title }}</span>
                                        <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted tabular-nums">
                                            {{ trans_choice(':count risposta|:count risposte', (int) ($thread->getAttribute('replies_count') ?? 0)) }}, {{ $thread->created_at?->diffForHumans() }}
                                            <x-recapp.thread-status :$thread :show-open="false" />
                                        </span>
                                    </a>
                                </li>
                            @empty
                                <li class="p-4 text-muted">Nessuna discussione recente.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
            @endif
        @endif
    </div>
@endsection
