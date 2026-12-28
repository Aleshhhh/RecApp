@extends('layouts.app')

@section('title', 'Pannello Amministrazione')

@section('content')
    @php
        $hasLogFilters = ($filters['event_type'] ?? '') !== '' || ($filters['level'] ?? '') !== '' || ($filters['q'] ?? '') !== '';
        // On phones every row becomes a stacked block, so no column ends up off screen.
        $stackedTable = 'w-full border-collapse text-left text-sm max-md:block max-md:wrap-anywhere max-md:[&_tbody]:block max-md:[&_td]:block max-md:[&_td]:py-1 max-md:[&_td]:pr-0 max-md:[&_thead]:sr-only max-md:[&_tr]:block max-md:[&_tr]:py-2';
    @endphp

    <div class="grid grid-cols-1 gap-6">
        <x-ui.title
            title="Pannello Amministrazione"
            description="Gestione dei parametri dinamici di sistema, registro eventi e monitoraggio degli accessi."
        />

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Utenti totali</p>
                <p class="mt-1 font-display text-2xl font-extrabold tabular-nums">{{ $stats['total_users'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Studenti attivi</p>
                <p class="mt-1 font-display text-2xl font-extrabold tabular-nums">{{ $stats['active_students'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Parametri sistema</p>
                <p class="mt-1 font-display text-2xl font-extrabold tabular-nums">{{ $stats['total_parameters'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Eventi registrati</p>
                <p class="mt-1 font-display text-2xl font-extrabold tabular-nums">{{ $stats['total_event_logs'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Accessi negati (24h)</p>
                <p class="mt-1 font-display text-2xl font-extrabold tabular-nums {{ $stats['denied_accesses_24h'] > 0 ? 'text-danger' : 'text-ink' }}">{{ $stats['denied_accesses_24h'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Corsi archiviati</p>
                <p class="mt-1 font-display text-2xl font-extrabold tabular-nums">{{ $stats['archived_courses'] }}</p>
            </x-ui.panel>
        </div>

        <nav aria-label="Sezioni del pannello" class="flex flex-wrap gap-2">
            @foreach (['insegnamenti' => 'Insegnamenti', 'parametri' => 'Parametri', 'log-eventi' => 'Log eventi', 'accessi' => 'Accessi'] as $anchor => $label)
                <x-ui.button variant="secondary" :href="'#'.$anchor">{{ $label }}</x-ui.button>
            @endforeach
        </nav>

        <x-ui.panel id="insegnamenti" class="scroll-mt-24 p-5">
            <h2 class="mb-4 font-display text-lg font-extrabold">Gestione archiviazione insegnamenti</h2>
            <p class="mb-4 text-sm text-muted">
                Un insegnamento archiviato resta consultabile in sola lettura storica (materiali, piani di studio e discussioni) senza consentire nuove iscrizioni, caricamenti o modifiche.
            </p>

            <form method="GET" action="{{ route('admin.dashboard') }}#insegnamenti" class="mb-4 flex flex-wrap items-center gap-2">
                <x-ui.input
                    type="search"
                    name="course_q"
                    aria-label="Cerca insegnamento per nome o codice"
                    value="{{ $courseSearch }}"
                    maxlength="200"
                    placeholder="Cerca nome o codice…"
                    class="w-full rounded-lg py-2 sm:w-72"
                />
                <x-ui.button type="submit" variant="secondary">Cerca</x-ui.button>
                @if ($courseSearch !== '')
                    <x-ui.button variant="subtle" :href="route('admin.dashboard').'#insegnamenti'">Azzera ricerca</x-ui.button>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="{{ $stackedTable }} md:min-w-[720px]">
                    <thead>
                        <tr class="border-b border-line text-xs uppercase text-muted">
                            <th scope="col" class="py-2 pr-4">Codice</th>
                            <th scope="col" class="py-2 pr-4">Insegnamento</th>
                            <th scope="col" class="py-2 pr-4">Stato</th>
                            <th scope="col" class="py-2 pr-4">Dettagli archivio</th>
                            <th scope="col" class="py-2">Azione</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($courses as $course)
                            @php
                                $archive = $course->archive;
                                $courseParams = ['course' => $course] + request()->only(['course_q', 'courses_page']);
                            @endphp
                            <tr>
                                <td class="py-3 pr-4 font-mono text-xs font-bold text-ink">{{ $course->code }}</td>
                                <td class="py-3 pr-4">
                                    <p class="font-bold text-ink">{{ $course->name }}</p>
                                    <p class="text-xs text-muted">{{ $course->degreeProgram?->name ?? 'CdL' }} &middot; {{ $course->getAttribute('enrollments_count') ?? 0 }} iscritti &middot; {{ $course->getAttribute('materials_count') ?? 0 }} materiali</p>
                                </td>
                                <td class="py-3 pr-4">
                                    @if ($archive !== null)
                                        <x-ui.pill tone="orange">Archiviato</x-ui.pill>
                                    @else
                                        <x-ui.pill tone="teal">Attivo</x-ui.pill>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-xs text-muted {{ $archive === null ? 'max-md:!hidden' : '' }}">
                                    @if ($archive !== null)
                                        <p class="tabular-nums">{{ $archive->archived_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} ({{ $archive->archivedBy?->username ?? 'Admin' }})</p>
                                        @if ($archive->reason)
                                            <p class="mt-0.5 text-ink">{{ $archive->reason }}</p>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3">
                                    @if ($archive !== null)
                                        <form method="POST" action="{{ route('admin.courses.restore', $courseParams) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="secondary">Ripristina</x-ui.button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.courses.archive', $courseParams) }}" class="flex items-center gap-2">
                                            @csrf
                                            <x-ui.input
                                                type="text"
                                                name="reason"
                                                maxlength="500"
                                                placeholder="Motivo (opz.)"
                                                aria-label="Motivo archiviazione per {{ $course->code }}"
                                                class="min-w-0 rounded-lg py-2 text-xs md:min-w-36"
                                            />
                                            <x-ui.button type="submit" variant="secondary">Archivia</x-ui.button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-muted">{{ $courseSearch === '' ? 'Nessun insegnamento presente.' : 'Nessun insegnamento corrisponde alla ricerca.' }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $courses->links() }}
            </div>
        </x-ui.panel>

        <x-ui.panel id="parametri" class="scroll-mt-24 p-5">
            <h2 class="mb-4 font-display text-lg font-extrabold">Parametri di sistema configurabili</h2>

            <div class="overflow-x-auto">
                <table class="{{ $stackedTable }} md:min-w-[680px]">
                    <thead>
                        <tr class="border-b border-line text-xs uppercase text-muted">
                            <th scope="col" class="py-2 pr-4">Chiave</th>
                            <th scope="col" class="py-2 pr-4">Tipo</th>
                            <th scope="col" class="py-2 pr-4">Descrizione</th>
                            <th scope="col" class="py-2 pr-4">Valore</th>
                            <th scope="col" class="py-2">Ultimo aggiornamento</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($parameters as $parameter)
                            <tr>
                                <td class="py-3 pr-4 font-mono text-xs font-bold text-ink">{{ $parameter->key }}</td>
                                <td class="py-3 pr-4"><x-ui.pill tone="neutral">{{ $parameter->type }}</x-ui.pill></td>
                                <td class="py-3 pr-4 text-muted">{{ $parameter->description ?? '—' }}</td>
                                <td class="py-3 pr-4">
                                    <form method="POST" action="{{ route('admin.parameters.update', $parameter) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.input
                                            type="text"
                                            name="value"
                                            value="{{ $parameter->value }}"
                                            required
                                            aria-label="Valore per {{ $parameter->key }}"
                                            class="min-w-0 rounded-lg py-2 font-mono text-xs tabular-nums md:min-w-44"
                                        />
                                        <x-ui.button type="submit" variant="primary">Salva</x-ui.button>
                                    </form>
                                </td>
                                <td class="py-3 text-xs text-muted tabular-nums">
                                    {{ $parameter->updated_at?->format('d/m/Y H:i') ?? '—' }}
                                    @if ($parameter->updatedBy)
                                        <br>da {{ $parameter->updatedBy->username }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-muted">Nessun parametro configurato.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.panel>

        <x-ui.panel id="log-eventi" class="scroll-mt-24 p-5">
            <h2 class="mb-4 font-display text-lg font-extrabold">Log eventi di sistema</h2>

            <form method="GET" action="{{ route('admin.dashboard') }}#log-eventi" class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-[14rem_11rem_minmax(0,1fr)_auto]">
                <x-ui.select name="event_type" aria-label="Filtra per tipo evento" class="rounded-lg py-2">
                    <option value="">Tutti i tipi</option>
                    @foreach ($eventTypes as $type)
                        <option value="{{ $type }}" @selected($filters['event_type'] === $type)>{{ $type }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="level" aria-label="Filtra per livello" class="rounded-lg py-2">
                    <option value="">Tutti i livelli</option>
                    <option value="info" @selected($filters['level'] === 'info')>Info</option>
                    <option value="warning" @selected($filters['level'] === 'warning')>Avviso</option>
                    <option value="error" @selected($filters['level'] === 'error')>Errore</option>
                </x-ui.select>
                <x-ui.input
                    type="search"
                    name="q"
                    aria-label="Cerca nella descrizione eventi"
                    value="{{ $filters['q'] }}"
                    placeholder="Cerca descrizione…"
                    class="rounded-lg py-2"
                />
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" variant="secondary">Filtra</x-ui.button>
                    @if ($hasLogFilters)
                        <x-ui.button variant="subtle" :href="route('admin.dashboard').'#log-eventi'">Azzera filtri</x-ui.button>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="{{ $stackedTable }} md:min-w-[640px]">
                    <thead>
                        <tr class="border-b border-line text-xs uppercase text-muted">
                            <th scope="col" class="py-2 pr-4">Data</th>
                            <th scope="col" class="py-2 pr-4">Livello</th>
                            <th scope="col" class="py-2 pr-4">Evento</th>
                            <th scope="col" class="py-2 pr-4">Attore</th>
                            <th scope="col" class="py-2">Descrizione</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($eventLogs as $log)
                            @php
                                [$levelTone, $levelLabel] = match (strtolower((string) $log->level)) {
                                    'error', 'critical' => ['danger', 'Errore'],
                                    'warning' => ['orange', 'Avviso'],
                                    default => ['blue', 'Info'],
                                };
                            @endphp
                            <tr>
                                <td class="py-2.5 pr-4 whitespace-nowrap text-xs text-muted tabular-nums">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="py-2.5 pr-4"><x-ui.pill :tone="$levelTone">{{ $levelLabel }}</x-ui.pill></td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ $log->event_type }}</td>
                                <td class="py-2.5 pr-4 text-xs text-muted">{{ $log->actor?->username ?? 'Sistema' }}</td>
                                <td class="py-2.5 text-sm">{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-muted">Nessun evento trovato con i filtri selezionati.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $eventLogs->links() }}
            </div>
        </x-ui.panel>

        <x-ui.panel id="accessi" class="scroll-mt-24 p-5">
            <h2 class="mb-4 font-display text-lg font-extrabold">Ultimi tentativi di accesso</h2>
            <div class="overflow-x-auto">
                <table class="{{ $stackedTable }} md:min-w-[640px]">
                    <thead>
                        <tr class="border-b border-line text-xs uppercase text-muted">
                            <th scope="col" class="py-2 pr-4">Data</th>
                            <th scope="col" class="py-2 pr-4">Esito</th>
                            <th scope="col" class="py-2 pr-4">Email</th>
                            <th scope="col" class="py-2 pr-4">IP</th>
                            <th scope="col" class="py-2">Dettaglio</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($accessLogs as $access)
                            @php
                                $accessTone = $access->status->value === 'denied' ? 'danger' : 'teal';
                            @endphp
                            <tr>
                                <td class="py-2.5 pr-4 whitespace-nowrap text-xs text-muted tabular-nums">{{ $access->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="py-2.5 pr-4"><x-ui.pill :tone="$accessTone">{{ $access->status->label() }}</x-ui.pill></td>
                                <td class="py-2.5 pr-4 text-xs">{{ $access->email }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs text-muted tabular-nums">{{ $access->ip_address ?? '—' }}</td>
                                <td class="py-2.5 text-xs text-muted">{{ $access->failure_reason ?? 'Accesso consentito' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-muted">Nessun accesso registrato.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.panel>
    </div>
@endsection
