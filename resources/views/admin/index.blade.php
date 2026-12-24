@extends('layouts.app')

@section('title', 'Pannello Amministrazione')

@section('content')
    <div class="grid gap-6">
        <x-ui.title
            title="Pannello Amministrazione"
            description="Gestione parametri di sistema (RNF-7.1), audit log degli eventi e monitoraggio degli accessi."
        />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Utenti totali</p>
                <p class="mt-1 font-display text-2xl font-extrabold">{{ $stats['total_users'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Studenti attivi</p>
                <p class="mt-1 font-display text-2xl font-extrabold">{{ $stats['active_students'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Parametri sistema</p>
                <p class="mt-1 font-display text-2xl font-extrabold">{{ $stats['total_parameters'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Eventi registrati</p>
                <p class="mt-1 font-display text-2xl font-extrabold">{{ $stats['total_event_logs'] }}</p>
            </x-ui.panel>
            <x-ui.panel class="p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Accessi negati (24h)</p>
                <p class="mt-1 font-display text-2xl font-extrabold text-red-700">{{ $stats['denied_accesses_24h'] }}</p>
            </x-ui.panel>
        </div>

        <x-ui.panel class="p-5">
            <h2 class="mb-4 font-display text-lg font-extrabold">Parametri di sistema configurabili (RNF-7.1)</h2>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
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
                                <td class="py-3 pr-4"><x-ui.pill>{{ $parameter->type }}</x-ui.pill></td>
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
                                            class="min-h-10 w-56 rounded-lg py-1.5 font-mono text-xs"
                                        />
                                        <x-ui.button type="submit" variant="primary">Salva</x-ui.button>
                                    </form>
                                </td>
                                <td class="py-3 text-xs text-muted">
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

        <x-ui.panel class="p-5">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <h2 class="font-display text-lg font-extrabold">Log eventi di sistema</h2>

                <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
                    <x-ui.select name="event_type" aria-label="Filtra per tipo evento" class="min-h-10 w-auto rounded-lg py-1.5">
                        <option value="">Tutti i tipi</option>
                        @foreach ($eventTypes as $type)
                            <option value="{{ $type }}" @selected($filters['event_type'] === $type)>{{ $type }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select name="level" aria-label="Filtra per livello" class="min-h-10 w-auto rounded-lg py-1.5">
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
                        class="min-h-10 w-auto rounded-lg py-1.5"
                    />
                    <x-ui.button type="submit" variant="secondary">Filtra</x-ui.button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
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
                            <tr>
                                <td class="py-2.5 pr-4 whitespace-nowrap text-xs text-muted">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="py-2.5 pr-4"><x-ui.pill>{{ $log->level }}</x-ui.pill></td>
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

        <x-ui.panel class="p-5">
            <h2 class="mb-4 font-display text-lg font-extrabold">Ultimi tentativi di accesso</h2>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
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
                            <tr>
                                <td class="py-2.5 pr-4 whitespace-nowrap text-xs text-muted">{{ $access->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="py-2.5 pr-4"><x-ui.pill>{{ $access->status->label() }}</x-ui.pill></td>
                                <td class="py-2.5 pr-4 text-xs">{{ $access->email }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs text-muted">{{ $access->ip_address ?? '—' }}</td>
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
