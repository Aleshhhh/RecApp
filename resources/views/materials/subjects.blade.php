@extends('layouts.app')

@section('title', 'Le mie materie')

@section('content')
    <div x-data="recappSubjects()">
        <x-ui.title title="Le mie materie" description="Scopri i percorsi, i materiali e le discussioni del tuo corso di laurea." />

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <x-ui.search-field placeholder="Cerca una materia…" model="query" />
            <x-ui.button type="button" variant="secondary" x-bind:aria-pressed="all.toString()" x-on:click="all = !all">
                <span x-text="all ? 'Mostra il mio corso' : 'Mostra tutte le materie'"></span>
            </x-ui.button>
        </div>

        <template x-if="list.length">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <template x-for="s in list" :key="s.id">
                    <x-recapp.subject-card subject-expr="s" />
                </template>
            </div>
        </template>
        <template x-if="!list.length">
            <x-ui.empty />
        </template>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappSubjects', () => ({
        query: '',
        all: false,
        get list() {
            const store = this.$store.recapp;
            const me = store.me;
            const degIdx = store.degrees.indexOf(me?.degree || '');
            const pinned = (id) => store.isPinned(me?.id || '', id);
            const q = this.query.toLowerCase();
            return store.subjects
                .filter((s) => (this.all || pinned(s.id) || s.degrees.includes(degIdx)) && s.name.toLowerCase().includes(q))
                .sort((a, b) => Number(pinned(b.id)) - Number(pinned(a.id)));
        },
    }));
});
@endscript
