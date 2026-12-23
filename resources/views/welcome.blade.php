@extends('layouts.guest')

@section('title', 'Benvenuto su RecApp')

@section('content')
    <section class="rounded-2xl border border-line bg-white p-8 shadow-sm text-center">
        <div class="mb-5 flex justify-center">
            <x-ui.brand />
        </div>
        <h1 class="font-display text-3xl font-extrabold tracking-tight text-ink">
            RecApp
        </h1>
        <p class="mt-3 text-base text-muted">
            Piattaforma di apprendimento attivo collaborativo per gli studenti del Politecnico di Bari.
        </p>
        <p class="mt-4 text-sm text-muted">
            Condividi materiali didattici, organizza percorsi di studio con ripasso distribuito, partecipa alla community e monitora i tuoi progressi.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <x-ui.button variant="primary" :href="route('dashboard')">
                Apri la dashboard
                <x-ui.icon name="arrow-right" :size="16" />
            </x-ui.button>
            <x-ui.button variant="secondary" :href="route('identity.login')">
                Accedi
            </x-ui.button>
        </div>
    </section>
@endsection
