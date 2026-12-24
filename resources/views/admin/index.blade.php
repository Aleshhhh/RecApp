@extends('layouts.app')

@section('title', 'Pannello Amministrazione')

@section('content')
    @php
        $hasLogFilters = ($filters['event_type'] ?? '') !== '' || ($filters['level'] ?? '') !== '' || ($filters['q'] ?? '') !== '';
    @endphp

    <div class="grid gap-6">
        <x-ui.title
            title="Pannello Amministrazione"
            description="Gestione dei parametri dinamici di sistema, registro eventi e monitoraggio degli accessi."
        />

        <section aria-label="Indicatori di sistema" class="grid grid-cols-2 gap-3.5 lg:grid-cols-5">
            <div class="rounded-xl border border-line bg-surface p-4 sm:p-5">
                <p class="text-xs font-medium text-muted">Utenti totali</p>
                <p class="mt-2 font-display text-2xl font-bold text-ink tabular-nums">{{ $stats['total_users'] }}</p>
            </div>
            <div class="rounded-xl border border-line bg-surface p-4 sm:p-5">
                <p class="text-xs font-medium text-muted">Studenti attivi</p>
                <p class="mt-2 font-display text-2xl font-bold text-ink tabular-nums">{{ $stats['active_students'] }}</p>
            </div>
            <div class="rounded-xl border border-line bg-surface p-4 sm:p-5">
                <p class="text-xs font-medium text-muted">Parametri sistema</p>
                <p class="mt-2 font-display text-2xl font-bold text-ink tabular-nums">{{ $stats['total_parameters'] }}</p>
            </div>
            <div class="rounded-xl border border-line bg-surface p-4 sm:p-5">
                <p class="text-xs font-medium text-muted">Eventi registrati</p>
                <p class="mt-2 font-display text-2xl font-bold text-ink tabular-nums">{{ $stats['total_event_logs'] }}</p>
            </div>
            <div class="col-span-2 rounded-xl border p-4 sm:p-5 lg:col-span-1 {{ $stats['denied_accesses_24h'] > 0 ? 'border-danger-border bg-danger-soft/50' : 'border-line bg-surface' }}">
                <p class="text-xs font-medium {{ $stats['denied_accesses_24h'] > 0 ? 'text-danger' : 'text-muted' }}">Accessi negati (24h)</p>
                <p class="mt-2 font-display text-2xl font-bold tabular-nums {{ $stats['denied_accesses_24h'] > 0 ? 'text-danger' : 'text-ink' }}">{{ $stats['denied_accesses_24h'] }}</p>
            </div>
        </section>

        <x-ui.panel class="p-5">
            <h2 class="mb-4 font-display text-lg font-bold text-ink">Parametri di sistema configurabili</h2>

            <div class="overflow-x-auto">
                <table class="recapp-table w-full min-w-[680px] border-collapse text-left text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="py-2.5 pr-4">Chiave</th>
                            <th scope="col" class="py-2.5 pr-4">Tipo</th>
                            <th scope="col" class="py-2.5 pr-4">Descrizione</th>
                            <th scope="col" class="py-2.5 pr-4">Valore</th>
                            <th scope="col" class="py-2.5">Ultimo aggiornamento</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($parameters as $parameter)
                            <tr>
                                <td class="py-3 pr-4 font-mono text-xs font-semibold text-ink">{{ $parameter->key }}</td>
                                <td class="py-3 pr-4"><x-ui.pill tone="neutral" class="font-mono">{{ $parameter->type }}</x-ui.pill></td>
                                <td class="py-3 pr-4 text-muted">{{ $parameter->description ?? '—' }}</td>
                                <td class="py-3 pr-4">
                                    <form method="POST" action="{{ route('admin.parameters.update', $parameter) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.input
                                            type="text"
                                            name="value"
                                            value="{{ $parameter->value }}"
                                            required
                                            aria-label="Valore per {{ $parameter->key }}"
                                            class="w-52 py-2 font-mono text-xs tabular-nums"
                                        />
                                        <x-ui.button type="submit" variant="primary">Salva</x-ui.button>
                                    </form>
                                </td>
                                <td class="py-3 font-mono text-xs text-muted tabular-nums">
                                    {{ $parameter->updated_at?->format('d/m/Y H:i') ?? '—' }}
                                    @if ($parameter->updatedBy)
                                        <br><span class="font-sans">da {{ $parameter->updatedBy->username }}</span>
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

        <x-ui.panel class="p-5">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <h2 class="font-display text-lg font-bold text-ink">Log eventi di sistema</h2>

                <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
                    <x-ui.select name="event_type" aria-label="Filtra per tipo evento" class="w-auto py-2">
                        <option value="">Tutti i tipi</option>
                        @foreach ($eventTypes as $type)
                            <option value="{{ $type }}" @selected($filters['event_type'] === $type)>{{ $type }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select name="level" aria-label="Filtra per livello" class="w-auto py-2">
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
                        placeholder="Cerca descrizione..."
                        class="w-auto py-2"
                    />
                    <x-ui.button type="submit" variant="secondary">Filtra</x-ui.button>
                    @if ($hasLogFilters)
                        <x-ui.button variant="subtle" :href="route('admin.dashboard')">Azzera filtri</x-ui.button>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="recapp-table w-full min-w-[640px] border-collapse text-left text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="py-2.5 pr-4">Data</th>
                            <th scope="col" class="py-2.5 pr-4">Livello</th>
                            <th scope="col" class="py-2.5 pr-4">Evento</th>
                            <th scope="col" class="py-2.5 pr-4">Attore</th>
                            <th scope="col" class="py-2.5">Descrizione</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($eventLogs as $log)
                            @php
                                $levelTone = match (strtolower((string) $log->level)) {
                                    'error', 'critical' => 'danger',
                                    'warning' => 'warning',
                                    default => 'info',
                                };
                            @endphp
                            <tr>
                                <td class="py-2.5 pr-4 font-mono text-xs whitespace-nowrap text-muted tabular-nums">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="py-2.5 pr-4"><x-ui.pill :tone="$levelTone" class="font-mono">{{ $log->level }}</x-ui.pill></td>
                                <td class="py-2.5 pr-4 font-mono text-xs text-ink">{{ $log->event_type }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs text-muted">{{ $log->actor?->username ?? 'Sistema' }}</td>
                                <td class="py-2.5 text-sm text-ink">{{ $log->description }}</td>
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

        <x-ui.panel class="p-5">
            <h2 class="mb-4 font-display text-lg font-bold text-ink">Ultimi tentativi di accesso</h2>
            <div class="overflow-x-auto">
                <table class="recapp-table w-full min-w-[640px] border-collapse text-left text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="py-2.5 pr-4">Data</th>
                            <th scope="col" class="py-2.5 pr-4">Esito</th>
                            <th scope="col" class="py-2.5 pr-4">Email</th>
                            <th scope="col" class="py-2.5 pr-4">IP</th>
                            <th scope="col" class="py-2.5">Dettaglio</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($accessLogs as $access)
                            @php
                                $accessTone = $access->status->value === 'denied' ? 'danger' : 'success';
                            @endphp
                            <tr>
                                <td class="py-2.5 pr-4 font-mono text-xs whitespace-nowrap text-muted tabular-nums">{{ $access->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="py-2.5 pr-4"><x-ui.pill :tone="$accessTone">{{ $access->status->label() }}</x-ui.pill></td>
                                <td class="py-2.5 pr-4 font-mono text-xs text-ink">{{ $access->email }}</td>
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
