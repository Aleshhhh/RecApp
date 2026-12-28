@extends('layouts.app')

@section('title', 'Impostazioni')

@section('content')
    <div x-data="{ confirmDeleteOpen: @js($errors->has('current_password')) }">
        <x-ui.title title="Impostazioni" description="Gestisci la sessione attiva, il tema di studio e la sicurezza del tuo account." />

        <div class="grid max-w-3xl gap-4">
            <x-ui.panel class="p-5">
                <h2 class="mb-1 font-display text-lg font-extrabold tracking-[-.025em]">Aspetto e tema di studio</h2>
                <p class="mb-4 text-pretty text-muted">
                    Il tema scuro affatica meno la vista nelle sessioni serali.
                </p>
                <div class="grid max-w-md grid-cols-2 gap-3">
                    @foreach ([['Chiaro', 'sun', 'false', 'border-brand dark:border-line', 'bg-[#f7f8fc]', 'bg-white', 'bg-[#4940cf]', 'bg-[#d5d9e8]'], ['Scuro', 'moon', 'true', 'border-line dark:border-brand', 'bg-[#0e1222]', 'bg-[#1c2440]', 'bg-[#818cf8]', 'bg-[#3a4467]']] as [$theme, $icon, $isDark, $border, $page, $card, $accent, $text])
                        <button
                            type="button"
                            class="rounded-2xl border-2 bg-panel p-1.5 text-left transition-[border-color,scale] duration-160 ease-out motion-safe:active:scale-[0.98] {{ $border }}"
                            :aria-pressed="($store.recapp.darkMode === {{ $isDark }}).toString()"
                            x-on:click="$store.recapp.setDarkMode({{ $isDark }})"
                        >
                            <span aria-hidden="true" class="block rounded-[10px] p-3 {{ $page }}">
                                <span class="block h-2 w-2/5 rounded-full {{ $accent }}"></span>
                                <span class="mt-2.5 block rounded-md p-2 {{ $card }}">
                                    <span class="block h-1.5 w-4/5 rounded-full {{ $text }}"></span>
                                    <span class="mt-1.5 block h-1.5 w-3/5 rounded-full {{ $text }}"></span>
                                </span>
                            </span>
                            <span class="flex min-h-9 items-center gap-2 px-1.5 font-bold">
                                <x-ui.icon :name="$icon" :size="16" />
                                {{ $theme }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </x-ui.panel>

            <x-ui.panel class="p-5">
                <h2 class="mb-1 font-display text-lg font-extrabold tracking-[-.025em]">Sessione attiva</h2>
                <p class="mb-4 text-muted">
                    Connesso come <strong>{{ $user->name }}</strong> ({{ $user->email }}), {{ mb_strtolower($user->role->label()) }}.
                </p>
                <form method="POST" action="{{ route('identity.logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">
                        Esci dalla sessione
                    </x-ui.button>
                </form>
            </x-ui.panel>

            <x-ui.panel class="border-danger/40 p-5">
                <h2 class="mb-2 font-display text-lg font-extrabold text-danger">Eliminazione account (GDPR)</h2>
                <p class="mb-4 text-pretty text-muted">
                    Non si può annullare. Cancella i tuoi dati personali, il profilo, i piani privati e le iscrizioni ai corsi. Materiali, piani pubblici e messaggi che hai condiviso restano, ma senza il tuo nome.
                </p>

                <x-ui.button type="button" variant="danger-subtle" class="-ml-4" x-on:click="confirmDeleteOpen = true">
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

                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button type="button" variant="secondary" x-on:click="confirmDeleteOpen = false">
                        Annulla
                    </x-ui.button>
                    <x-ui.button type="submit" variant="danger">
                        Conferma eliminazione definitiva
                    </x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection
