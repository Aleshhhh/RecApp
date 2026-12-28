@extends('layouts.app')

@section('title', 'Catalogo insegnamenti')

@section('content')
    <div class="space-y-6">
        <x-ui.title title="Le mie materie" description="Esplora gli insegnamenti del tuo Corso di Laurea e aggiungi eventuali esami a scelta.">
            <x-slot:action>
                <div class="flex flex-wrap rounded-xl border border-line bg-panel p-1">
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'enrolled', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'enrolled') aria-current="page" @endif
                        class="inline-flex min-h-11 items-center rounded-lg px-3.5 py-2 text-xs font-bold tabular-nums {{ $scope === 'enrolled' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                    >
                        I miei corsi ({{ count($enrolledCourseIds) }})
                    </a>
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'all', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'all') aria-current="page" @endif
                        class="inline-flex min-h-11 items-center rounded-lg px-3.5 py-2 text-xs font-bold {{ $scope === 'all' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                    >
                        Tutti i corsi<span class="max-sm:sr-only">&nbsp;(Esami a scelta)</span>
                    </a>
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'archived', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'archived') aria-current="page" @endif
                        class="inline-flex min-h-11 items-center rounded-lg px-3.5 py-2 text-xs font-bold {{ $scope === 'archived' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                    >
                        Archiviati
                    </a>
                </div>
            </x-slot:action>
        </x-ui.title>

        <x-ui.panel class="p-4">
            <form method="GET" action="{{ route('materials.subjects') }}" class="grid gap-3 md:grid-cols-[1fr_260px_auto] md:items-end">
                <input type="hidden" name="scope" value="{{ $scope }}">

                <x-ui.label title="Cerca insegnamento o codice">
                    <x-ui.input name="q" type="search" value="{{ $search }}" placeholder="Es. Analisi Matematica, 4000MATBA" />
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
                        $isArchived = $course->isArchived();
                        $materialsCount = (int) ($course->getAttribute('materials_count') ?? 0);
                        $plansCount = (int) ($course->getAttribute('study_plans_count') ?? 0);
                        $threadsCount = (int) ($course->getAttribute('threads_count') ?? 0);
                    @endphp
                    <article
                        data-tutorial-course-id="{{ $course->id }}"
                        data-tutorial-course-name="{{ $course->name }} ({{ $course->code }})"
                        data-tutorial-course-enrolled="{{ $isEnrolled ? '1' : '0' }}"
                        class="flex flex-col justify-between rounded-2xl border border-line bg-panel p-5 transition hover:border-brand/50"
                    >
                        <div>
                            <div class="mb-2 flex flex-wrap items-center gap-1.5">
                                <x-ui.pill>{{ $course->code }}</x-ui.pill>
                                <span class="rounded-full bg-surface px-2.5 py-0.5 text-xs font-bold text-muted">
                                    {{ $course->credits }} CFU · {{ $course->year_of_study }}° anno
                                </span>

                                @if ($isArchived)
                                    <span class="rounded-full bg-warning-soft px-2.5 py-0.5 text-xs font-extrabold text-warning">
                                        Archiviato · Sola lettura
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

                            <h2 class="font-display text-lg font-extrabold tracking-[-.02em] text-ink">
                                <a href="{{ route('materials.subject', $course) }}" class="hover:text-brand">
                                    {{ $course->name }}
                                </a>
                            </h2>

                            {{-- Courses shared by many degree programs would stretch the whole row: the course page lists them all. --}}
                            <p class="mt-1 line-clamp-2 text-xs font-semibold text-brand">
                                {{ $course->degreeProgramLabel($selectedDegreeProgramId ?? $userDegreeProgramId) }}
                            </p>

                            @if ($course->professor_name)
                                <p class="mt-1 text-xs text-muted">Docente: {{ $course->professor_name }}</p>
                            @endif

                            @if ($course->description)
                                <p class="mt-2 line-clamp-2 text-sm text-muted">{{ $course->description }}</p>
                            @endif
                        </div>

                        <div class="mt-4 space-y-3 border-t border-line pt-3">
                            <div class="flex flex-wrap gap-3 text-xs font-semibold text-muted">
                                <span>{{ trans_choice(':count materiale|:count materiali', $materialsCount) }}</span>
                                <span>{{ trans_choice(':count piano|:count piani', $plansCount) }}</span>
                                <span>{{ trans_choice(':count discussione|:count discussioni', $threadsCount) }}</span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <x-ui.button variant="primary" :href="route('materials.subject', $course)">
                                    Apri corso
                                </x-ui.button>

                                @if (! $isArchived)
                                    @if (! $isEnrolled)
                                        <form method="POST" action="{{ route('materials.courses.enroll', $course) }}">
                                            @csrf
                                            <x-ui.honeypot />
                                            <x-ui.button type="submit" variant="secondary">
                                                Iscriviti
                                            </x-ui.button>
                                        </form>
                                    @elseif (in_array($course->id, $leavableCourseIds, true))
                                        <form method="POST" action="{{ route('materials.courses.unenroll', $course) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.honeypot />
                                            <x-ui.button type="submit" variant="secondary">
                                                Rimuovi
                                            </x-ui.button>
                                        </form>
                                    @endif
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
