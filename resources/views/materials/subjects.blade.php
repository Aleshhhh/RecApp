@extends('layouts.app')

@section('title', 'Catalogo insegnamenti')

@section('content')
    <div class="space-y-6">
        <x-ui.title title="Le mie materie" description="Esplora gli insegnamenti del tuo Corso di Laurea e aggiungi eventuali esami a scelta.">
            <x-slot:action>
                <div class="inline-flex rounded-xl border border-line bg-surface p-1">
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'enrolled', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'enrolled') aria-current="page" @endif
                        class="inline-flex min-h-10 items-center rounded-lg px-3.5 text-xs font-semibold tabular-nums transition-colors duration-150 {{ $scope === 'enrolled' ? 'bg-panel text-brand shadow-2xs ring-1 ring-line' : 'text-muted hover:text-ink' }}"
                    >
                        I miei corsi ({{ count($enrolledCourseIds) }})
                    </a>
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'all', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'all') aria-current="page" @endif
                        class="inline-flex min-h-10 items-center rounded-lg px-3.5 text-xs font-semibold transition-colors duration-150 {{ $scope === 'all' ? 'bg-panel text-brand shadow-2xs ring-1 ring-line' : 'text-muted hover:text-ink' }}"
                    >
                        Tutti i corsi (Esami a scelta)
                    </a>
                </div>
            </x-slot:action>
        </x-ui.title>

        <div class="rounded-xl border border-line bg-surface p-4">
            <form method="GET" action="{{ route('materials.subjects') }}" class="grid gap-3 md:grid-cols-[1fr_260px_auto] md:items-end">
                <input type="hidden" name="scope" value="{{ $scope }}">

                <x-ui.label title="Cerca insegnamento, codice o docente">
                    <x-ui.input name="q" type="search" value="{{ $search }}" placeholder="Es. Algoritmi, INF-101, Rossi..." />
                </x-ui.label>

                <x-ui.label title="Corso di Laurea">
                    <x-ui.select name="degree_program">
                        <option value="">Tutti i Corsi di Laurea</option>
                        @foreach ($degreePrograms as $program)
                            <option value="{{ $program->id }}" @selected($selectedDegreeProgramId === $program->id)>
                                {{ $program->code }} — {{ $program->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </x-ui.label>

                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="primary">Filtra</x-ui.button>
                    @if ($selectedDegreeProgramId !== null || $search !== '')
                        <x-ui.button variant="secondary" :href="route('materials.subjects', ['scope' => $scope])">Azzera filtri</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        @if ($courses->isNotEmpty())
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($courses as $course)
                    @php
                        $isEnrolled = in_array($course->id, $enrolledCourseIds, true);
                        $isElective = in_array($course->id, $electiveCourseIds, true);
                        $materialsCount = (int) ($course->getAttribute('materials_count') ?? 0);
                        $plansCount = (int) ($course->getAttribute('study_plans_count') ?? 0);
                        $threadsCount = (int) ($course->getAttribute('threads_count') ?? 0);
                    @endphp
                    <article class="flex flex-col justify-between rounded-xl border border-line bg-panel p-5 transition-colors duration-150 hover:border-brand/45">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <h2 class="font-display text-lg font-bold tracking-[-0.02em] text-ink">
                                    <a href="{{ route('materials.subject', $course) }}" class="hover:text-brand">
                                        {{ $course->name }}
                                    </a>
                                </h2>
                                @if ($isElective)
                                    <x-ui.pill tone="warning" class="shrink-0">A scelta</x-ui.pill>
                                @elseif ($isEnrolled)
                                    <x-ui.pill tone="success" class="shrink-0">Iscritto</x-ui.pill>
                                @endif
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                <x-ui.pill tone="info">{{ $course->code }}</x-ui.pill>
                                <span class="font-medium text-muted tabular-nums">{{ $course->credits }} CFU</span>
                                <span class="text-muted tabular-nums">{{ $course->year_of_study }}° anno</span>
                            </div>

                            <p class="mt-3 text-xs font-semibold text-brand">
                                {{ $course->degreeProgram->name ?? 'Politecnico di Bari' }}
                            </p>

                            @if ($course->professor_name)
                                <p class="mt-1 text-xs text-muted">Docente: {{ $course->professor_name }}</p>
                            @endif

                            @if ($course->description)
                                <p class="mt-2.5 line-clamp-2 text-sm leading-relaxed text-muted">{{ $course->description }}</p>
                            @endif
                        </div>

                        <div class="mt-5 space-y-3.5 border-t border-line pt-4">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted tabular-nums">
                                <span><strong class="font-semibold text-ink">{{ $materialsCount }}</strong> {{ $materialsCount === 1 ? 'materiale' : 'materiali' }}</span>
                                <span><strong class="font-semibold text-ink">{{ $plansCount }}</strong> {{ $plansCount === 1 ? 'piano' : 'piani' }}</span>
                                <span><strong class="font-semibold text-ink">{{ $threadsCount }}</strong> {{ $threadsCount === 1 ? 'discussione' : 'discussioni' }}</span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <x-ui.button variant="primary" :href="route('materials.subject', $course)">
                                    Apri corso
                                </x-ui.button>

                                @if (! $isEnrolled)
                                    <form method="POST" action="{{ route('materials.courses.enroll', $course) }}">
                                        @csrf
                                        <x-ui.honeypot />
                                        <x-ui.button type="submit" variant="secondary">
                                            Iscriviti
                                        </x-ui.button>
                                    </form>
                                @elseif ($isElective)
                                    <form method="POST" action="{{ route('materials.courses.unenroll', $course) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.honeypot />
                                        <x-ui.button type="submit" variant="secondary">
                                            Rimuovi
                                        </x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <x-ui.empty
                title="{{ $scope === 'enrolled' ? 'Non risulti ancora iscritto a nessun corso' : 'Nessun insegnamento trovato' }}"
                description="{{ $scope === 'enrolled' ? 'Esplora tutti i corsi disponibili per aggiungere insegnamenti o esami a scelta.' : 'Prova a modificare i filtri di ricerca o selezionare un altro Corso di Laurea.' }}"
            >
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects', ['scope' => 'all'])">
                        Mostra tutti i corsi
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        @endif
    </div>
@endsection
