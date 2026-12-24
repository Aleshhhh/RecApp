@extends('layouts.app')

@section('title', 'Catalogo insegnamenti')

@section('content')
    <div class="space-y-6">
        <x-ui.title title="Le mie materie" description="Esplora gli insegnamenti del tuo Corso di Laurea e aggiungi eventuali esami a scelta.">
            <x-slot:action>
                <div class="inline-flex rounded-md border border-line bg-panel p-1">
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'enrolled', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'enrolled') aria-current="page" @endif
                        class="inline-flex min-h-10 items-center rounded px-3.5 text-xs font-semibold tabular-nums transition-colors duration-150 {{ $scope === 'enrolled' ? 'bg-brand text-brand-contrast' : 'text-muted hover:text-ink' }}"
                    >
                        I miei corsi ({{ count($enrolledCourseIds) }})
                    </a>
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'all', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'all') aria-current="page" @endif
                        class="inline-flex min-h-10 items-center rounded px-3.5 text-xs font-semibold transition-colors duration-150 {{ $scope === 'all' ? 'bg-brand text-brand-contrast' : 'text-muted hover:text-ink' }}"
                    >
                        Tutti i corsi (Esami a scelta)
                    </a>
                </div>
            </x-slot:action>
        </x-ui.title>

        <x-ui.panel class="p-4">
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
                                {{ $program->code }} · {{ $program->name }}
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
        </x-ui.panel>

        @if ($courses->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($courses as $course)
                    @php
                        $isEnrolled = in_array($course->id, $enrolledCourseIds, true);
                        $isElective = in_array($course->id, $electiveCourseIds, true);
                        $materialsCount = (int) ($course->getAttribute('materials_count') ?? 0);
                        $plansCount = (int) ($course->getAttribute('study_plans_count') ?? 0);
                        $threadsCount = (int) ($course->getAttribute('threads_count') ?? 0);
                    @endphp
                    <article class="flex flex-col justify-between rounded-lg border border-line bg-panel p-5 transition-colors duration-150 hover:border-brand">
                        <div>
                            <h2 class="font-display text-lg font-bold tracking-[-0.015em] text-ink">
                                <a href="{{ route('materials.subject', $course) }}" class="hover:text-brand">
                                    {{ $course->name }}
                                </a>
                            </h2>

                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <x-ui.pill tone="info" class="font-mono">{{ $course->code }}</x-ui.pill>
                                <x-ui.pill tone="neutral" class="font-mono tabular-nums">
                                    {{ $course->credits }} CFU · {{ $course->year_of_study }}° anno
                                </x-ui.pill>

                                @if ($isElective)
                                    <x-ui.pill tone="warning">Esame a scelta</x-ui.pill>
                                @elseif ($isEnrolled)
                                    <x-ui.pill tone="success">Iscritto</x-ui.pill>
                                @endif
                            </div>

                            <p class="mt-2.5 text-xs font-semibold text-brand">
                                {{ $course->degreeProgram->name ?? 'Politecnico di Bari' }}
                            </p>

                            @if ($course->professor_name)
                                <p class="mt-1 text-xs text-muted">Docente: {{ $course->professor_name }}</p>
                            @endif

                            @if ($course->description)
                                <p class="mt-2 line-clamp-2 text-sm text-muted">{{ $course->description }}</p>
                            @endif
                        </div>

                        <div class="mt-4 space-y-3 border-t border-line pt-3">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted tabular-nums">
                                <span><span class="font-mono font-medium text-ink">{{ $materialsCount }}</span> {{ $materialsCount === 1 ? 'materiale' : 'materiali' }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <span><span class="font-mono font-medium text-ink">{{ $plansCount }}</span> {{ $plansCount === 1 ? 'piano' : 'piani' }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <span><span class="font-mono font-medium text-ink">{{ $threadsCount }}</span> {{ $threadsCount === 1 ? 'discussione' : 'discussioni' }}</span>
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
