@props(['subjectId' => null])

@php
    $periods = ['Generale', 'Mensile', 'Settimanale'];
@endphp

<div
    class="space-y-4"
    x-data="{
        subject: @js($subjectId),
        filter: '',
        periods: ['Generale', 'Mensile', 'Settimanale'],
        period: (() => {
            const p = new URLSearchParams(window.location.search).get('periodo');
            return ['Generale', 'Mensile', 'Settimanale'].find(x => x.toLowerCase() === p) || 'Generale';
        })(),
        setPeriod(label) {
            this.period = label;
            const url = new URL(window.location.href);
            url.searchParams.set('periodo', label.toLowerCase());
            window.history.replaceState({}, '', url);
        },
        get list() {
            const days = this.period === 'Generale' ? Infinity : this.period === 'Mensile' ? 30 : 7;
            return this.$store.recapp.ranking(this.subject || this.filter || '', days);
        }
    }"
>
    @if (! $subjectId)
        <x-ui.title title="Classifiche" description="Confronta i tuoi progressi con gli altri studenti e scopri la tua posizione.">
            <x-slot:action>
                <x-ui.select x-model="filter" aria-label="Filtra per materia">
                    <option value="">Tutte le materie</option>
                    <template x-for="s in $store.recapp.subjects" :key="s.id">
                        <option :value="s.id" x-text="s.name"></option>
                    </template>
                </x-ui.select>
            </x-slot:action>
        </x-ui.title>
    @endif

    <x-ui.tabs :options="$periods" active-expr="period" on-select-expr="setPeriod($val)" />

    <x-ui.panel class="overflow-x-auto" tabindex="0" aria-label="Tabella classifica">
        <table class="w-full min-w-[620px] text-left">
            <thead class="bg-surface">
                <tr>
                    @foreach (['Posizione', 'Studente', 'Punti', 'Quiz completati', 'PDF completati', 'Livello'] as $heading)
                        <th scope="col" class="px-4 py-3 font-bold">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <template x-for="(row, i) in list" :key="row.p.id">
                    <tr class="border-t border-line" :class="$store.recapp.me?.id === row.p.id ? 'bg-[#f1efff]' : ''">
                        <td class="px-4 py-3 font-bold text-brand" x-text="`#${i + 1}`"></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <x-ui.avatar person="row.p" />
                                <span class="font-bold">
                                    <span x-text="$store.recapp.fullName(row.p)"></span>
                                    <template x-if="$store.recapp.me?.id === row.p.id">
                                        <x-ui.pill class="ml-1">Tu</x-ui.pill>
                                    </template>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-bold" x-text="row.points.toLocaleString('it-IT')"></td>
                        <td class="px-4 py-3" x-text="row.quiz"></td>
                        <td class="px-4 py-3" x-text="row.pdf"></td>
                        <td class="px-4 py-3">
                            <x-ui.pill tone="orange">
                                <span x-text="`Liv. ${$store.recapp.level(row.points)}`"></span>
                            </x-ui.pill>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </x-ui.panel>
</div>
