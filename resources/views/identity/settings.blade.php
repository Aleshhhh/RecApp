@extends('layouts.app')

@section('title', 'Impostazioni')

@section('content')
    <div x-data="{ confirmDeleteOpen: @js($errors->has('current_password')) }">
        <x-ui.title icon="settings-2" :tone="11" video="settings" title="Impostazioni" description="Gestisci la sessione attiva, il tema di studio e la sicurezza del tuo account." />

        {{-- On the left what it is, on the right what can be done. --}}
        <x-ui.panel class="max-w-5xl divide-y divide-line">
            <section class="grid gap-x-10 gap-y-4 p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]">
                <div>
                    <h2 class="font-display text-lg font-extrabold tracking-[-.025em]">Aspetto e tema di studio</h2>
                    <p class="mt-1 text-muted">
                        Il tema scuro affatica meno la vista nelle sessioni serali.
                    </p>
                </div>
                <div class="grid max-w-md grid-cols-2 gap-3">
                    @foreach ([['Chiaro', 'sun', 'false', 'border-brand dark:border-line', 'bg-[#f7f8fc]', 'bg-white', 'bg-[#4940cf]', 'bg-[#d5d9e8]'], ['Scuro', 'moon', 'true', 'border-line dark:border-brand', 'bg-[#0e1222]', 'bg-[#1c2440]', 'bg-[#818cf8]', 'bg-[#3a4467]']] as [$theme, $icon, $isDark, $border, $page, $card, $accent, $text])
                        <button
                            type="button"
                            class="rounded-2xl border-2 bg-panel p-1.5 text-left transition-[border-color,scale] duration-160 ease-out motion-safe:active:scale-[0.98] {{ $border }}"
                            :aria-pressed="($store.recapp.darkMode === {{ $isDark }}).toString()"
                            x-on:click="$store.recapp.setDarkMode({{ $isDark }})"
                        >
                            <span aria-hidden="true" class="block rounded-lg p-3 {{ $page }}">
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
            </section>

            <section class="grid gap-x-10 gap-y-4 p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]">
                <div>
                    <h2 class="font-display text-lg font-extrabold tracking-[-.025em]">Sessione attiva</h2>
                    <p class="mt-1 text-muted">
                        Connesso come <strong>{{ $user->name }}</strong> ({{ $user->email }}), {{ mb_strtolower($user->role->label()) }}.
                    </p>
                </div>
                <form method="POST" action="{{ route('identity.logout') }}" class="self-center">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">
                        Esci dalla sessione
                    </x-ui.button>
                </form>
            </section>

            <section class="grid gap-x-10 gap-y-4 p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]">
                <div>
                    <h2 class="font-display text-lg font-extrabold tracking-[-.025em] text-danger">Eliminazione account (GDPR)</h2>
                    <p class="mt-1 text-muted">
                        Non si può annullare. Cancella i tuoi dati personali, il profilo, i piani privati e le iscrizioni ai corsi. Materiali, piani pubblici e messaggi che hai condiviso restano, ma senza il tuo nome.
                    </p>
                </div>
                <x-ui.button type="button" variant="danger-subtle" class="justify-self-start self-center -ml-4" x-on:click="confirmDeleteOpen = true">
                    <x-ui.icon name="trash-2" :size="16" />
                    Elimina definitivamente il mio account
                </x-ui.button>
            </section>
        </x-ui.panel>

        <x-ui.modal title="Conferma eliminazione account" open-expr="confirmDeleteOpen" close-expr="confirmDeleteOpen = false">
            <p class="mb-4 text-sm text-muted">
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
