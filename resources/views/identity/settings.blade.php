@extends('layouts.app')

@section('title', 'Impostazioni')

@section('content')
    <div x-data="{ confirmDeleteOpen: @js($errors->has('current_password')) }">
        <x-ui.title title="Impostazioni" description="Gestisci la sessione attiva, il tema di studio e la sicurezza del tuo account." />

        <div class="grid max-w-3xl gap-4">
            <x-ui.panel class="p-5">
                <h2 class="mb-2 font-display text-lg font-bold text-ink">Aspetto e tema di studio</h2>
                <p class="mb-4 text-pretty text-muted">
                    Passa dal tema chiaro al tema scuro a basso affaticamento visivo per le sessioni serali di studio.
                </p>
                <x-ui.button type="button" variant="secondary" x-on:click="$store.recapp.toggleDarkMode()">
                    <span x-show="$store.recapp.darkMode" x-cloak class="inline-flex items-center gap-2">
                        <x-ui.icon name="sun" :size="16" />
                        Attiva tema chiaro
                    </span>
                    <span x-show="!$store.recapp.darkMode" class="inline-flex items-center gap-2">
                        <x-ui.icon name="moon" :size="16" />
                        Attiva tema scuro di studio
                    </span>
                </x-ui.button>
            </x-ui.panel>

            <x-ui.panel class="p-5">
                <h2 class="mb-2 font-display text-lg font-bold text-ink">Sessione attiva</h2>
                <p class="mb-4 text-muted">
                    Connesso come <strong class="text-ink">{{ $user->name }}</strong> ({{ $user->email }}) &middot; Ruolo: {{ $user->role->label() }}.
                </p>
                <form method="POST" action="{{ route('identity.logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">
                        Esci dalla sessione
                    </x-ui.button>
                </form>
            </x-ui.panel>

            <x-ui.panel class="border-danger-border p-5">
                <h2 class="mb-2 font-display text-lg font-bold text-danger">Eliminazione account (GDPR)</h2>
                <p class="mb-4 text-pretty text-muted">
                    Questa azione è irreversibile: rimuove in modo atomico i tuoi dati personali, il profilo studente e le iscrizioni ai corsi, anonimizzando i log di accesso e i contributi nella community secondo il GDPR.
                </p>

                <x-ui.button type="button" variant="danger" x-on:click="confirmDeleteOpen = true">
                    <x-ui.icon name="trash-2" :size="16" />
                    Elimina definitivamente il mio account
                </x-ui.button>
            </x-ui.panel>
        </div>

        <x-ui.modal title="Conferma eliminazione account" open-expr="confirmDeleteOpen" close-expr="confirmDeleteOpen = false">
            <p class="mb-4 text-sm text-pretty text-muted">
                Stai per eliminare permanentemente l'account <strong>{{ $user->email }}</strong>. L'operazione non può essere annullata. Inserisci la tua password attuale per confermare.
            </p>

            <form method="POST" action="{{ route('identity.profile.destroy') }}" class="grid gap-4">
                @csrf
                @method('DELETE')
                <x-ui.honeypot />

                <x-ui.label title="Password attuale">
                    <x-ui.input name="current_password" type="password" required autocomplete="current-password" />
                    <x-ui.field-error name="current_password" />
                </x-ui.label>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" variant="danger">
                        Conferma eliminazione definitiva
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" x-on:click="confirmDeleteOpen = false">
                        Annulla
                    </x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection
