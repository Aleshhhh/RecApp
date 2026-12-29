@extends('layouts.app')

@section('title', 'Il mio profilo')

@section('content')
    @php
        $resolvedCurrentAcademicYear = $currentAcademicYear ?? \App\Services\Identity\AcademicYearResolver::currentAcademicYear();
        $resolvedDurationYears = max(1, (int) ($durationYears ?? 3));
        $initialYearOfStudy = (int) old('year_of_study', $yearOfStudy ?? 1);
        $initialEnrollmentYear = (int) old(
            'enrollment_year',
            $profile?->enrollment_year ?? \App\Services\Identity\AcademicYearResolver::enrollmentYearForStudyYear($initialYearOfStudy),
        );
    @endphp
    <div x-data="recappProfileEdit({
        editOpen: @js($errors->any()),
        currentAcademicYear: @js($resolvedCurrentAcademicYear),
        durationYears: @js($resolvedDurationYears),
        savedYearOfStudy: @js($yearOfStudy),
        yearOfStudy: @js($initialYearOfStudy),
        enrollmentYear: @js($initialEnrollmentYear),
    })">
        <x-ui.title icon="user-round" :tone="10" video="profile" title="Il mio profilo" description="Le tue informazioni universitarie, i punti e i progressi su RecApp.">
            <x-slot:action>
                <div class="flex flex-wrap gap-2">
                    @if ($user->isAdmin())
                        <x-ui.button variant="secondary" :href="route('admin.dashboard')">
                            Pannello Admin
                        </x-ui.button>
                    @endif
                    <x-ui.button variant="secondary" data-tour="profile-settings" :href="route('identity.settings')">
                        <x-ui.icon name="settings-2" :size="16" />
                        Impostazioni
                    </x-ui.button>
                    <x-ui.button type="button" variant="primary" x-on:click="editOpen = true">
                        <x-ui.icon name="pencil" :size="16" />
                        Modifica profilo
                    </x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.title>

        @php
            $level = intdiv($user->total_points, 250) + 1;
            $facts = array_filter([
                'Corso di Laurea' => $degreeProgram !== null ? "{$degreeProgram->name} ({$degreeProgram->code})" : null,
                'Anno di corso' => ! empty($yearOfStudy) ? "{$yearOfStudy}° anno" : null,
                'Immatricolazione' => $profile?->enrollment_year ? $profile->enrollment_year.'/'.substr((string) ($profile->enrollment_year + 1), -2) : null,
                'Matricola' => $profile?->matriculation_number,
                'Insegnamenti' => trans_choice(':count insegnamento attivo|:count insegnamenti attivi', $enrolledCourseCount),
            ]);
        @endphp
        <section aria-label="Dati universitari" class="recapp-squared relative isolate mb-4 flex flex-wrap items-start gap-5 overflow-hidden rounded-3xl border border-brand/20 bg-brand-soft p-5 sm:gap-8 sm:p-8">
            <x-ui.avatar :name="$user->name" size="size-20 text-2xl sm:size-28 sm:text-4xl" class="ring-4 ring-panel" />
            <div class="min-w-0 flex-[1_1_18rem]">
                <h2 class="flex flex-wrap items-center gap-x-3 gap-y-1 font-display text-3xl leading-tight font-extrabold tracking-[-.035em]">
                    {{ $user->name }}
                    <x-ui.pill class="!bg-panel font-sans tracking-normal">{{ $user->role->label() }}</x-ui.pill>
                </h2>
                <p class="mt-1 wrap-anywhere text-muted">{{ '@' . $user->username }}, {{ $user->email }}</p>
                @if ($profile?->bio)
                    <p class="mt-3 max-w-[65ch]">{{ $profile->bio }}</p>
                @endif

                <dl class="mt-5 grid gap-x-10 gap-y-3 border-t border-brand/20 pt-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($facts as $term => $fact)
                        <div class="{{ $loop->first && $degreeProgram !== null ? 'sm:col-span-2 xl:col-span-4' : '' }}">
                            <dt class="text-xs text-muted">{{ $term }}</dt>
                            <dd class="mt-0.5 font-bold tabular-nums">{{ $fact }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        <x-ui.stat-strip role="group" aria-label="Punti e costanza" class="mb-6 grid-cols-2 sm:grid-cols-3" cell="first:max-sm:col-span-2" :items="[
            ['label' => 'Livello', 'value' => $level, 'progress' => (int) round(($user->total_points % 250) / 250 * 100), 'note' => (250 - ($user->total_points % 250)).' punti al livello '.($level + 1)],
            ['label' => 'Punti', 'value' => number_format($user->total_points, 0, ',', '.'), 'note' => 'Vedi la classifica', 'url' => route('gamification.leaderboard')],
            ['label' => 'Streak', 'value' => trans_choice(':count giorno|:count giorni', $user->current_streak), 'note' => 'Record: '.trans_choice(':count giorno|:count giorni', $user->longest_streak)],
        ]" />

        @if (! empty($badgeShowcase['unnotified_badges']))
            <x-recapp.badge-unlocked :badges="$badgeShowcase['unnotified_badges']" />
        @endif

        <section aria-label="I miei badge e progressi" class="mb-6">
            <x-ui.section-title
                title="I miei badge: {{ $badgeShowcase['earned_count'] }} di {{ $badgeShowcase['total_count'] }}"
                :to="route('gamification.badges')"
                link="Tutti i badge"
            />
            @if (! empty($badgeShowcase['badges']))
                <ul class="grid grid-cols-2 gap-x-4 gap-y-6 rounded-2xl border border-line bg-panel px-4 py-5 sm:grid-cols-4 xl:grid-cols-7">
                    {{-- Prima quelli vinti, dal più difficile, poi i più vicini --}}
                    @foreach (collect($badgeShowcase['badges'])->sortByDesc(static fn (array $badge): array => [$badge['earned'], $badge['earned'] ? $badge['points'] : $badge['progress_percent']])->take(7) as $badge)
                        <li class="recapp-pin-card group relative flex flex-col items-center text-center">
                            <x-recapp.badge-pin :badge="$badge" :size="92" :raw="! $badge['earned']" live />
                            <h3 class="mt-2 font-display text-sm leading-tight font-extrabold text-ink">
                                <a href="{{ route('gamification.badges') }}#{{ $badge['slug'] }}" class="after:absolute after:-inset-1.5 after:rounded-2xl focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-brand">{{ $badge['name'] }}</a>
                            </h3>
                            <p class="mt-1 text-xs font-bold tabular-nums {{ $badge['earned'] ? 'text-success' : 'text-muted' }}">
                                {{ $badge['earned'] ? "+{$badge['points_awarded']} punti" : "{$badge['progress_current']} di {$badge['progress_target']}" }}
                            </p>
                        </li>
                    @endforeach
                </ul>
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

                <x-ui.label title="Nome e cognome">
                    <x-ui.input name="name" required maxlength="91" autocomplete="name" autocapitalize="words" value="{{ old('name', $user->name) }}" />
                    <x-ui.field-error name="name" />
                </x-ui.label>

                <x-ui.label title="Username">
                    <x-ui.input name="username" required maxlength="30" autocomplete="nickname" autocapitalize="none" spellcheck="false" value="{{ old('username', $user->username) }}" />
                    <x-ui.field-error name="username" />
                </x-ui.label>

                @if ($user->isStudent())
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.label title="Anno di corso">
                            <x-ui.select
                                id="profile_year_of_study"
                                name="year_of_study"
                                x-model.number="yearOfStudy"
                                x-on:change="onYearOfStudyChange()"
                            >
                                <template x-for="yr in studyYears" :key="yr">
                                    <option :value="yr" x-text="`${yr}° anno`"></option>
                                </template>
                            </x-ui.select>
                            <x-ui.field-error name="year_of_study" />
                        </x-ui.label>
                        <x-ui.label title="Anno di immatricolazione">
                            <x-ui.select
                                id="profile_enrollment_year"
                                name="enrollment_year"
                                x-model.number="enrollmentYear"
                                x-on:change="onEnrollmentYearChange()"
                            >
                                <template x-for="y in enrollmentYears" :key="y">
                                    <option :value="y" x-text="academicLabel(y)"></option>
                                </template>
                            </x-ui.select>
                            <x-ui.field-error name="enrollment_year" />
                        </x-ui.label>
                    </div>

                    <p class="text-xs text-muted">
                        Modificando l'anno di corso si aggiorna automaticamente l'anno di immatricolazione (e viceversa).
                    </p>

                    @if ($degreeProgram !== null)
                        <label
                            x-show="savedYearOfStudy !== null && Number(yearOfStudy) !== Number(savedYearOfStudy)"
                            x-cloak
                            class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-surface px-3 py-2.5 text-sm"
                        >
                            <input
                                type="checkbox"
                                name="enroll_year_courses"
                                value="1"
                                class="mt-0.5"
                                @checked((bool) old('enroll_year_courses', false))
                            >
                            <span class="text-ink">
                                <span class="block font-semibold" x-text="`Iscrivimi automaticamente anche agli esami del ${yearOfStudy}° anno`"></span>
                                <span class="block text-xs text-muted">I corsi a cui sei già iscritto non verranno rimossi.</span>
                            </span>
                        </label>
                    @endif

                    <x-ui.label title="Matricola">
                        <x-ui.input name="matriculation_number" maxlength="32" value="{{ old('matriculation_number', $profile?->matriculation_number) }}" />
                        <x-ui.field-error name="matriculation_number" />
                    </x-ui.label>

                    <x-ui.label title="Biografia (facoltativa)">
                        <x-ui.textarea name="bio" rows="3" maxlength="500">{{ old('bio', $profile?->bio) }}</x-ui.textarea>
                        <x-ui.field-error name="bio" />
                    </x-ui.label>
                @endif

                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <x-ui.button type="button" variant="secondary" x-on:click="editOpen = false">Annulla</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Salva profilo</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappProfileEdit', ({
        editOpen = false,
        currentAcademicYear,
        durationYears = 3,
        savedYearOfStudy = null,
        yearOfStudy = 1,
        enrollmentYear,
    }) => {
        const minEnrollmentYear = 2010;
        const maxDuration = Math.max(1, Number(durationYears) || 3);
        const currYear = Number(currentAcademicYear);
        const yearCount = Math.max(1, currYear - minEnrollmentYear + 1);

        return {
            editOpen,
            currentAcademicYear: currYear,
            durationYears: maxDuration,
            savedYearOfStudy: savedYearOfStudy !== null ? Number(savedYearOfStudy) : null,
            yearOfStudy: Math.max(1, Math.min(maxDuration, Number(yearOfStudy) || 1)),
            enrollmentYear: Number(enrollmentYear) || currYear,
            studyYears: Array.from({ length: maxDuration }, (_, idx) => idx + 1),
            enrollmentYears: Array.from({ length: yearCount }, (_, idx) => currYear - idx),
            academicLabel(y) {
                return `${y}/${y + 1}`;
            },
            onYearOfStudyChange() {
                const clampedYear = Math.max(1, Math.min(this.durationYears, Number(this.yearOfStudy) || 1));
                this.yearOfStudy = clampedYear;
                this.enrollmentYear = Math.max(minEnrollmentYear, this.currentAcademicYear - (clampedYear - 1));
            },
            onEnrollmentYearChange() {
                const chosenEnrollment = Number(this.enrollmentYear) || this.currentAcademicYear;
                const derivedYear = this.currentAcademicYear - chosenEnrollment + 1;
                this.yearOfStudy = Math.max(1, Math.min(this.durationYears, derivedYear));
            },
        };
    });
});
@endscript
