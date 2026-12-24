@extends('layouts.app')

@section('title', 'Impostazioni')

@section('content')
    <div>
        <x-ui.title title="Impostazioni" description="Gestisci la sessione attiva, la sicurezza dell'account e i diritti GDPR." />

        <div class="grid max-w-3xl gap-4">
            <x-ui.panel class="p-5">
                <h2 class="mb-2 font-display text-lg font-extrabold">Sessione attiva</h2>
                <p class="mb-4 text-muted">
                    Connesso come <strong>{{ $user->name }}</strong> ({{ $user->email }}) &middot; Ruolo: {{ $user->role->label() }}.
                </p>
                <form method="POST" action="{{ route('identity.logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">
                        Esci dalla sessione
                    </x-ui.button>
                </form>
            </x-ui.panel>

            <x-ui.panel class="border-red-200 p-5">
                <h2 class="mb-2 font-display text-lg font-extrabold text-red-900">Eliminazione account (GDPR — RNF-3.6)</h2>
                <p class="mb-4 text-muted">
                    L'eliminazione è definitiva e irreversibile: i tuoi dati personali, il profilo studente e le iscrizioni ai corsi saranno rimossi e i log di accesso saranno anonimizzati in modo atomico.
                </p>

                <form method="POST" action="{{ route('identity.profile.destroy') }}" class="grid max-w-md gap-3">
                    @csrf
                    @method('DELETE')
                    <x-ui.honeypot />

                    <x-ui.label title="Conferma con la tua password attuale">
                        <x-ui.input name="current_password" type="password" required autocomplete="current-password" />
                        <x-ui.field-error name="current_password" />
                    </x-ui.label>

                    <div>
                        <x-ui.button type="submit" variant="danger">
                            Elimina definitivamente il mio account
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.panel>
        </div>
    </div>
@endsection
