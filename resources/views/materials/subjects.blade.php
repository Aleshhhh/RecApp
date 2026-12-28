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
                        class="recapp-row inline-flex min-h-11 items-center rounded-lg px-3.5 text-xs font-bold tabular-nums {{ $scope === 'enrolled' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                    >
                        I miei corsi ({{ count($enrolledCourseIds) }})
                    </a>
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'all', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'all') aria-current="page" @endif
                        class="recapp-row inline-flex min-h-11 items-center rounded-lg px-3.5 text-xs font-bold {{ $scope === 'all' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                    >
                        Tutti i corsi<span class="max-sm:sr-only">&nbsp;(Esami a scelta)</span>
                    </a>
                    <a
                        href="{{ route('materials.subjects', array_filter(['scope' => 'archived', 'degree_program' => $selectedDegreeProgramId, 'q' => $search])) }}"
                        @if ($scope === 'archived') aria-current="page" @endif
                        class="recapp-row inline-flex min-h-11 items-center rounded-lg px-3.5 text-xs font-bold {{ $scope === 'archived' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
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
            <div class="grid gap-x-5 gap-y-8 sm:grid-cols-2 xl:grid-cols-3">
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
                        class="group flex min-w-0 flex-col"
                    >
                        <x-recapp.course-cover :id="$course->id" :name="$course->name" class="recapp-cover-lift min-h-36 p-5 pl-8 sm:min-h-40">
                            <h2 class="font-display {{ mb_strlen($course->name) > 45 ? 'text-sm' : 'text-[17px]' }} leading-tight font-extrabold tracking-[-.02em]">
                                <a href="{{ route('materials.subject', $course) }}">{{ $course->name }}</a>
                            </h2>
                            <p class="recapp-cover-line tabular-nums">{{ $course->code }} &middot; {{ $course->credits }} CFU</p>
                        </x-recapp.course-cover>

                        <div class="flex flex-1 flex-wrap items-start justify-between gap-x-3 gap-y-2 pt-3 pl-1">
                            <div class="min-w-0 flex-[1_1_12rem]">
                                <p class="flex flex-wrap items-center gap-x-2 gap-y-1 font-semibold text-ink">
                                    {{ $course->year_of_study }}° anno
                                    @if ($isArchived)
                                        <x-ui.pill tone="orange">Archiviato · Sola lettura</x-ui.pill>
                                    @elseif ($isElective)
                                        <x-ui.pill tone="orange">Esame a scelta</x-ui.pill>
                                    @elseif ($isEnrolled && $scope !== 'enrolled')
                                        <x-ui.pill tone="teal">Iscritto</x-ui.pill>
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-muted tabular-nums">
                                    {{ trans_choice(':count materiale|:count materiali', $materialsCount) }},
                                    {{ trans_choice(':count piano|:count piani', $plansCount) }},
                                    {{ trans_choice(':count discussione|:count discussioni', $threadsCount) }}
                                </p>
                                @if ($course->description)
                                    <p class="mt-1 line-clamp-2 text-xs text-muted">{{ $course->description }}</p>
                                @endif
                                @if ($course->professor_name)
                                    <p class="mt-1 text-xs text-muted">Docente: {{ $course->professor_name }}</p>
                                @endif
                                @if ($scope !== 'enrolled')
                                    {{-- Courses shared by many degree programs would stretch the whole row: the course page lists them all. --}}
                                    <p class="mt-1 line-clamp-2 text-xs text-muted">
                                        {{ $course->degreeProgramLabel($selectedDegreeProgramId ?? $userDegreeProgramId) }}
                                    </p>
                                @endif
                            </div>

                            @if (! $isArchived && ! $isEnrolled)
                                <form method="POST" action="{{ route('materials.courses.enroll', $course) }}">
                                    @csrf
                                    <x-ui.honeypot />
                                    <x-ui.button type="submit" variant="soft" aria-label="Iscriviti a {{ $course->name }}">Iscriviti</x-ui.button>
                                </form>
                            @elseif (! $isArchived && in_array($course->id, $leavableCourseIds, true))
                                <form method="POST" action="{{ route('materials.courses.unenroll', $course) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.honeypot />
                                    <x-ui.button type="submit" variant="quiet" aria-label="Rimuovi {{ $course->name }} dai miei corsi">Rimuovi</x-ui.button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $courses->links() }}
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
