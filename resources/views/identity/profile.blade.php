@extends('layouts.app')

@section('title', 'Il mio profilo')

@section('content')
    <div x-data="{ editOpen: @js($errors->any()) }">
        <x-ui.title title="Il mio profilo" description="Le tue informazioni universitarie, i punti e i progressi su RecApp.">
            <x-slot:action>
                <div class="flex flex-wrap gap-2">
                    @if ($user->isAdmin())
                        <x-ui.button variant="secondary" :href="route('admin.dashboard')">
                            Pannello Admin
                        </x-ui.button>
                    @endif
                    <x-ui.button type="button" variant="primary" x-on:click="editOpen = true">
                        <x-ui.icon name="pencil" :size="16" />
                        Modifica profilo
                    </x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.title>

        <div class="mb-5 grid gap-4 md:grid-cols-[1.5fr_1fr]">
            <x-ui.panel class="flex flex-wrap items-center gap-4 p-5">
                <x-ui.avatar :name="$user->name" size="size-16 text-xl" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-display text-2xl font-extrabold">{{ $user->name }}</h2>
                        <x-ui.pill>{{ $user->role->label() }}</x-ui.pill>
                    </div>
                    <p class="text-muted">{{ '@' . $user->username }} &middot; {{ $user->email }}</p>

                    @if ($degreeProgram !== null)
                        <p class="mt-2 flex items-center gap-2 font-bold">
                            <x-ui.icon name="graduation-cap" :size="17" class="shrink-0 text-brand" />
                            <span>Politecnico di Bari &middot; {{ $degreeProgram->name }} ({{ $degreeProgram->code }})</span>
                        </p>
                    @endif

                    <p class="mt-1 text-muted">
                        @if (! empty($yearOfStudy))
                            {{ $yearOfStudy }}° anno &middot;
                        @endif
                        @if ($profile?->enrollment_year)
                            Immatricolazione {{ $profile->enrollment_year }}/{{ substr((string) ($profile->enrollment_year + 1), -2) }} &middot;
                        @endif
                        @if ($profile?->matriculation_number)
                            Matricola {{ $profile->matriculation_number }} &middot;
                        @endif
                        {{ $enrolledCourseCount }} insegnamenti attivi
                    </p>

                    @if ($profile?->bio)
                        <p class="mt-2 text-sm text-ink">{{ $profile->bio }}</p>
                    @endif
                </div>
            </x-ui.panel>

            <x-ui.panel class="grid gap-2 p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 font-bold tabular-nums">
                        <x-ui.icon name="zap" :size="20" class="text-brand" />
                        <span>{{ number_format($user->total_points, 0, ',', '.') }} punti</span>
                    </span>
                    <x-ui.pill class="tabular-nums">Streak {{ $user->current_streak }}g (max {{ $user->longest_streak }}g)</x-ui.pill>
                </div>
                <p class="text-muted tabular-nums">Livello {{ intdiv($user->total_points, 250) + 1 }} &middot; {{ 250 - ($user->total_points % 250) }} punti al prossimo livello</p>
                <x-ui.progress-bar
                    :value="(int) round(($user->total_points % 250) / 250 * 100)"
                    :label="'Avanzamento verso il livello ' . (intdiv($user->total_points, 250) + 2)"
                />
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                    <a href="{{ route('identity.settings') }}" class="inline-flex min-h-11 items-center font-bold text-brand hover:underline">
                        Impostazioni account e privacy
                    </a>
                    <a href="{{ route('gamification.leaderboard') }}" class="inline-flex min-h-11 items-center font-bold text-brand hover:underline">
                        Classifiche
                    </a>
                </div>
            </x-ui.panel>
        </div>

        @if (! empty($badgeShowcase['unnotified_badges']))
            <div role="status" class="mb-5 rounded-2xl border border-indigo-200 bg-[#eeecff] px-5 py-4 text-sm text-ink">
                <p class="font-extrabold">Nuovi badge sbloccati!</p>
                <p class="mt-1">
                    {{ implode(', ', array_map(static fn (array $b): string => sprintf('%s (+%d pt)', $b['name'], $b['points']), $badgeShowcase['unnotified_badges'])) }}
                </p>
            </div>
        @endif

        <section aria-label="I miei badge e progressi" class="mb-6">
            <x-ui.section-title
                title="I miei badge ({{ $badgeShowcase['earned_count'] }}/{{ $badgeShowcase['total_count'] }})"
                :to="route('gamification.badges')"
                link="Vedi catalogo completo"
            />
            @if (! empty($badgeShowcase['badges']))
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach (array_slice($badgeShowcase['badges'], 0, 8) as $badge)
                        <article class="rounded-2xl border p-4 {{ $badge['earned'] ? 'border-[#9ad8c6] bg-white' : 'border-line bg-surface/60' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $badge['earned'] ? 'bg-[#dff6ef] text-[#146b56]' : 'bg-white text-muted border border-line' }}">
                                    <x-ui.icon :name="$badge['icon_key']" :size="18" />
                                </span>
                                <span class="text-xs font-extrabold tabular-nums {{ $badge['earned'] ? 'text-[#146b56]' : 'text-muted' }}">
                                    {{ $badge['earned'] ? '+'.$badge['points_awarded'].' pt' : $badge['progress_current'].'/'.$badge['progress_target'] }}
                                </span>
                            </div>
                            <h3 class="mt-2.5 font-display text-sm font-extrabold text-ink">{{ $badge['name'] }}</h3>
                            <p class="mt-1 text-xs text-muted line-clamp-2">{{ $badge['description'] }}</p>
                            <div class="mt-2.5">
                                <x-ui.progress-bar :value="$badge['progress_percent']" :label="'Progresso badge ' . $badge['name']" />
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-ui.panel class="p-4 text-sm text-muted">
                    Nessun badge disponibile al momento.
                </x-ui.panel>
            @endif
        </section>

        <x-ui.modal title="Modifica profilo" open-expr="editOpen" close-expr="editOpen = false">
            <form method="POST" action="{{ route('identity.profile.update') }}" class="grid gap-3">
                @csrf
                @method('PATCH')
                <x-ui.honeypot />

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.label title="Nome">
                        <x-ui.input name="first" required maxlength="40" value="{{ old('first', $firstName) }}" />
                        <x-ui.field-error name="first" />
                    </x-ui.label>
                    <x-ui.label title="Cognome">
                        <x-ui.input name="last" required maxlength="50" value="{{ old('last', $lastName) }}" />
                        <x-ui.field-error name="last" />
                    </x-ui.label>
                </div>

                <x-ui.label title="Username">
                    <x-ui.input name="username" required maxlength="30" value="{{ old('username', $user->username) }}" />
                    <x-ui.field-error name="username" />
                </x-ui.label>

                @if ($user->isStudent())
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.label title="Anno immatricolazione">
                            <x-ui.input name="enrollment_year" type="number" min="2010" max="{{ (int) date('Y') + 1 }}" value="{{ old('enrollment_year', $profile?->enrollment_year) }}" />
                            <x-ui.field-error name="enrollment_year" />
                        </x-ui.label>
                        <x-ui.label title="Matricola">
                            <x-ui.input name="matriculation_number" maxlength="32" value="{{ old('matriculation_number', $profile?->matriculation_number) }}" />
                            <x-ui.field-error name="matriculation_number" />
                        </x-ui.label>
                    </div>

                    <x-ui.label title="Biografia (facoltativa)">
                        <x-ui.textarea name="bio" rows="3" maxlength="500">{{ old('bio', $profile?->bio) }}</x-ui.textarea>
                        <x-ui.field-error name="bio" />
                    </x-ui.label>
                @endif

                <div class="flex flex-wrap gap-2 pt-2">
                    <x-ui.button type="submit" variant="primary">Salva profilo</x-ui.button>
                    <x-ui.button type="button" variant="secondary" x-on:click="editOpen = false">Annulla</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection
