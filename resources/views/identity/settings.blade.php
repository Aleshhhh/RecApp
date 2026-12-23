@extends('layouts.app')

@section('title', 'Impostazioni')

@section('content')
    <div x-data="recappSettings()">
        <x-ui.title title="Impostazioni" description="Gestisci le preferenze di navigazione e la tua sessione locale." />

        <div class="grid max-w-3xl gap-4">
            <x-ui.panel class="p-5">
                <h2 class="mb-2 font-display text-lg font-extrabold">Preferenze</h2>
                <label class="flex min-h-11 items-center gap-3">
                    <input type="checkbox" :checked="$store.recapp.state.compact" x-on:change="toggleCompact($event.target.checked)">
                    Barra laterale compatta su desktop
                </label>
                <label class="flex min-h-11 items-center gap-3">
                    <input type="checkbox" :checked="$store.recapp.state.remember" x-on:change="toggleRemember($event.target.checked)">
                    Ricordami dopo la chiusura del browser
                </label>
            </x-ui.panel>

            <x-ui.panel class="p-5">
                <h2 class="mb-2 font-display text-lg font-extrabold">Sessione dimostrativa</h2>
                <p class="mb-3 text-muted">
                    L’account, le attività e i file selezionati sono conservati nel browser. Non vengono inviati o sincronizzati con altri dispositivi. Non usare credenziali o documenti riservati.
                </p>
                <x-ui.button type="button" variant="secondary" x-on:click="$store.recapp.logout()">
                    Esci dalla sessione
                </x-ui.button>
            </x-ui.panel>
        </div>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappSettings', () => ({
        toggleCompact(val) {
            this.$store.recapp.setCompact(val);
        },
        toggleRemember(val) {
            this.$store.recapp.setRemember(val);
        },
    }));
});
@endscript
