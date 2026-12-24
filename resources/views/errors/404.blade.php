@extends('layouts.app')

@section('title', 'Pagina non trovata')

@section('content')
    <x-ui.empty heading="h1" title="Pagina non trovata" description="La pagina potrebbe essere stata spostata o non essere più disponibile.">
        <x-slot:action>
            <x-ui.button variant="primary" :href="route('dashboard')">Torna alla dashboard</x-ui.button>
        </x-slot:action>
    </x-ui.empty>
@endsection
