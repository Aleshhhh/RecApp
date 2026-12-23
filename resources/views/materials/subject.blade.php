@extends('layouts.app')

@section('title', $subject['name'])

@section('content')
    <div class="space-y-5" x-data="recappSubjectPage({ subject: @js($subject) })">
        <x-ui.panel class="!bg-[#efedff] p-5 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex min-w-0 items-start gap-3">
                    <x-ui.subject-icon :icon="$subject['icon']" :color="$subject['color']" />
                    <div>
                        <p class="mb-1 font-bold text-brand">
                            <span x-text="subject.degrees.includes($store.recapp.degrees.indexOf($store.recapp.me?.degree || '')) ? $store.recapp.me?.degree : 'Politecnico di Bari'"></span>
                            · {{ $subject['year'] }}° anno
                        </p>
                        <h1 class="font-display text-3xl font-extrabold tracking-tight">{{ $subject['name'] }}</h1>
                        <p class="mt-2 text-muted">{{ $subject['description'] }}</p>
                    </div>
                </div>
                <x-recapp.subject-pin :subject-id="$subject['id']" />
            </div>
        </x-ui.panel>

        <nav aria-label="Sezioni della materia" class="flex flex-wrap gap-1 border-b border-line">
            @foreach ($subjectTabs as $tabItem)
                @php
                    $isActive = $activeTab === $tabItem['key'];
                    $tabUrl = $tabItem['key']
                        ? route('materials.subject', ['id' => $subject['id'], 'tab' => $tabItem['key']])
                        : route('materials.subject', ['id' => $subject['id']]);
                @endphp
                <a
                    href="{{ $tabUrl }}"
                    class="flex min-h-11 items-center border-b-2 px-3 font-bold {{ $isActive ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-brand' }}"
                >
                    {{ $tabItem['label'] }}
                </a>
            @endforeach
        </nav>

        @if ($activeTab === 'leaderboard')
            <x-recapp.leaderboard-section :subject-id="$subject['id']" />
        @elseif ($activeTab === 'plans')
            <x-recapp.plan-catalog :subject-id="$subject['id']" />
        @elseif ($activeTab === 'materials')
            <x-recapp.materials-section :subject-id="$subject['id']" />
        @elseif ($activeTab === 'community')
            <x-recapp.community-section :subject-id="$subject['id']" />
        @else
            <div class="grid gap-3 sm:grid-cols-3">
                <x-ui.panel class="flex items-center gap-3 p-4">
                    <x-ui.icon name="book-open" :size="22" class="text-brand" />
                    <strong x-text="`${plans.length} piani pubblicati`"></strong>
                </x-ui.panel>
                <x-ui.panel class="flex items-center gap-3 p-4">
                    <x-ui.icon name="file-text" :size="22" class="text-brand" />
                    <strong x-text="`${files.length} materiali`"></strong>
                </x-ui.panel>
                <x-ui.panel class="flex items-center gap-3 p-4">
                    <x-ui.icon name="messages-square" :size="22" class="text-brand" />
                    <strong x-text="`${discussions.length} discussioni`"></strong>
                </x-ui.panel>
            </div>

            <section>
                <x-ui.section-title title="Piani più popolari" :to="route('materials.subject', ['id' => $subject['id'], 'tab' => 'plans'])" />
                <template x-if="plans.length">
                    <div class="grid gap-3 md:grid-cols-2">
                        <template x-for="p in plans.slice(0, 2)" :key="p.id">
                            <x-recapp.plan-card plan-expr="p" />
                        </template>
                    </div>
                </template>
                <template x-if="!plans.length">
                    <x-ui.empty />
                </template>
            </section>

            <div class="grid gap-4 md:grid-cols-2">
                <section>
                    <x-ui.section-title title="Materiali recenti" :to="route('materials.subject', ['id' => $subject['id'], 'tab' => 'materials'])" />
                    <x-ui.panel class="divide-y divide-line p-3">
                        <template x-for="m in files.slice(0, 3)" :key="m.id">
                            <a :href="`/subjects/${subject.id}/materials?document=${encodeURIComponent(m.id)}`" class="flex min-h-11 items-center gap-2 p-2 font-bold hover:text-brand">
                                <x-ui.icon name="file-text" :size="17" class="shrink-0 text-brand" />
                                <span x-text="m.title"></span>
                            </a>
                        </template>
                    </x-ui.panel>
                </section>

                <section>
                    <x-ui.section-title title="Discussioni recenti" :to="route('materials.subject', ['id' => $subject['id'], 'tab' => 'community'])" />
                    <template x-for="t in discussions.slice(0, 1)" :key="t.id">
                        <x-recapp.thread-card thread-expr="t" />
                    </template>
                </section>
            </div>
        @endif
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappSubjectPage', ({ subject }) => ({
        subject,
        get plans() {
            const store = this.$store.recapp;
            return store.state.plans
                .filter((p) => p.subject === this.subject.id && !p.draft)
                .sort((a, b) => store.followers(b) - store.followers(a));
        },
        get files() {
            return this.$store.recapp.state.materials
                .filter((m) => m.subject === this.subject.id)
                .sort((a, b) => b.date.localeCompare(a.date));
        },
        get discussions() {
            return this.$store.recapp.state.threads
                .filter((t) => t.subject === this.subject.id)
                .sort((a, b) => b.date.localeCompare(a.date));
        },
    }));
});
@endscript
