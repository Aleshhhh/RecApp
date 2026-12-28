@extends('layouts.auth')

@section('title', 'Crea il tuo account')
@section('auth_title', 'Crea il tuo account')
@section('auth_description', 'Registrati con la tua email istituzionale @' . $allowedDomain . ' per accedere ai corsi del Politecnico di Bari.')

@section('content')
    @php
        $resolvedCurrentAcademicYear = (int) ($currentAcademicYear ?? \App\Services\Identity\AcademicYearResolver::currentAcademicYear());
        $programsData = $degreePrograms->map(static fn ($program): array => [
            'id' => $program->id,
            'code' => $program->code,
            'name' => $program->name,
            'department' => $program->department,
            'duration_years' => max(1, (int) $program->duration_years),
        ])->values()->all();
        $coursesData = $coursesByProgram ?? [];
        $initialStudyYear = max(1, (int) old('year_of_study', 1));
        $defaultEnrollmentYear = max(2010, $resolvedCurrentAcademicYear - ($initialStudyYear - 1));
        $oldPreviousCourseIds = array_values(array_map(
            static fn (mixed $id): int => (int) $id,
            is_array(old('previous_course_ids')) ? old('previous_course_ids') : [],
        ));
        $step1Fields = ['degree_program_id', 'year_of_study', 'previous_course_ids', 'enrollment_year', 'matriculation_number'];
        $step0Fields = ['first', 'last', 'username', 'email', 'password'];
        $initialStep = 0;
        if (isset($errors) && $errors->any() && ! $errors->hasAny($step0Fields) && $errors->hasAny($step1Fields)) {
            $initialStep = 1;
        }
    @endphp

    <div x-data="recappRegister({
        allowedDomain: @js($allowedDomain),
        emailPattern: @js($emailPattern ?? \App\Services\Identity\InstitutionalEmailValidator::studentClientPattern()),
        degreePrograms: @js($programsData),
        coursesByProgram: @js($coursesData),
        currentAcademicYear: @js($resolvedCurrentAcademicYear),
        initialStep: @js($initialStep),
        initial: {
            first: @js(old('first', '')),
            last: @js(old('last', '')),
            username: @js(old('username', '')),
            email: @js(old('email', '')),
            degree_program_id: @js((string) old('degree_program_id')),
            year_of_study: @js($initialStudyYear),
            previous_course_ids: @js($oldPreviousCourseIds),
            enrollment_year: @js((int) old('enrollment_year', $defaultEnrollmentYear)),
            matriculation_number: @js(old('matriculation_number', '')),
        }
    })">
        <div class="mb-4 grid grid-cols-3 gap-2">
            <template x-for="(label, i) in steps" :key="label">
                <button
                    type="button"
                    x-bind:disabled="i > furthest"
                    :aria-current="i === step ? 'step' : undefined"
                    :class="i === step
                        ? 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand px-1.5 py-2 text-xs font-bold sm:px-4 sm:text-sm text-white transition-[color,background-color,border-color,scale] duration-160 ease-out motion-safe:active:scale-[0.97] hover:bg-brand-hover disabled:opacity-60'
                        : 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-panel px-1.5 py-2 text-xs font-bold sm:px-4 sm:text-sm text-ink transition-[color,background-color,border-color,scale] duration-160 ease-out motion-safe:active:scale-[0.97] hover:border-brand hover:text-brand disabled:opacity-60'"
                    x-on:click="step = i; error = ''"
                    x-text="`${i + 1}. ${label}`"
                ></button>
            </template>
        </div>

        <form method="POST" action="{{ route('identity.register.submit') }}" class="grid gap-3" x-on:submit="handleSubmit($event)">
            @csrf
            <x-ui.honeypot />

            {{-- Hidden fields ensure all wizard values are submitted to the server on the final step --}}
            <input type="hidden" name="first" x-model="p.first">
            <input type="hidden" name="last" x-model="p.last">
            <input type="hidden" name="username" x-model="p.username">
            <input type="hidden" name="email" x-model="p.email">
            <input type="hidden" name="password" x-model="password">
            <input type="hidden" name="password_confirmation" x-model="confirm">
            <input type="hidden" name="degree_program_id" x-model="p.degree_program_id">
            <input type="hidden" name="year_of_study" x-model="p.year_of_study">
            <input type="hidden" name="enrollment_year" x-model="p.enrollment_year">
            <input type="hidden" name="matriculation_number" x-model="p.matriculation_number">
            <template x-for="courseId in p.previous_course_ids" :key="courseId">
                <input type="hidden" name="previous_course_ids[]" :value="courseId">
            </template>

            <div x-show="step === 0" class="grid gap-3">
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.label title="Nome">
                        <x-ui.input id="register_first" x-bind:required="step === 0" maxlength="40" autocomplete="given-name" autocapitalize="words" x-model="p.first" />
                        <x-ui.field-error name="first" />
                    </x-ui.label>
                    <x-ui.label title="Cognome">
                        <x-ui.input id="register_last" x-bind:required="step === 0" maxlength="50" autocomplete="family-name" autocapitalize="words" x-model="p.last" />
                        <x-ui.field-error name="last" />
                    </x-ui.label>
                </div>
                <x-ui.label title="Username">
                    <x-ui.input
                        id="register_username"
                        x-bind:required="step === 0"
                        pattern="[a-zA-Z0-9._]{3,30}"
                        title="Da 3 a 30 caratteri: lettere, numeri, punti o trattini bassi"
                        autocomplete="nickname"
                        autocapitalize="none"
                        spellcheck="false"
                        x-model="p.username"
                    />
                    <x-ui.field-error name="username" />
                </x-ui.label>
                <x-ui.label :title="'Email universitaria (@' . $allowedDomain . ')'">
                    <x-ui.input
                        id="register_email"
                        x-bind:required="step === 0"
                        type="email"
                        autocomplete="username"
                        :pattern="$emailPattern ?? \App\Services\Identity\InstitutionalEmailValidator::studentClientPattern()"
                        :title="'Inserisci la tua email istituzionale @' . $allowedDomain"
                        placeholder="m.rossi{{ '@' . $allowedDomain }}"
                        x-model="p.email"
                    />
                    <x-ui.field-error name="email" />
                </x-ui.label>
                <div>
                    <x-ui.password-field label="Password" name="password_visible" :omit-name="true" required-expr="step === 0" model="password" :min-length="8" />
                    <x-ui.field-error name="password" />
                </div>
                <x-ui.password-field label="Conferma password" name="password_confirmation_visible" :omit-name="true" required-expr="step === 0" model="confirm" :min-length="8" />
            </div>

            <div x-show="step === 1" x-cloak class="recapp-enter grid gap-3">
                <x-ui.label title="Corso di Laurea (Politecnico di Bari)">
                    <x-ui.select id="register_degree_program" x-model="p.degree_program_id" x-on:change="syncYearAndPreviousCourses()">
                        @if ($degreePrograms->isEmpty())
                            <option value="">Nessun Corso di Laurea disponibile</option>
                        @else
                            <option value="">Scegli il tuo corso di laurea</option>
                        @endif
                        @foreach ($degreePrograms as $program)
                            <option value="{{ $program->id }}">
                                {{ $program->name }} ({{ $program->code }})
                            </option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.field-error name="degree_program_id" />
                </x-ui.label>

                <x-ui.label title="Anno di corso">
                    <x-ui.select id="register_year_of_study" x-model.number="p.year_of_study" x-on:change="onYearOfStudyChange()">
                        <template x-for="yr in studyYears" :key="yr">
                            <option :value="yr" x-text="`${yr}° anno`"></option>
                        </template>
                    </x-ui.select>
                    <x-ui.field-error name="year_of_study" />
                </x-ui.label>

                <div x-show="currentYearCourses.length > 0" x-cloak class="rounded-xl border border-line bg-surface px-3.5 py-2.5 text-xs text-muted">
                    <p class="font-bold text-ink" x-text="`Iscrizione automatica a ${currentYearCourses.length} insegnamenti del ${p.year_of_study}° anno`"></p>
                    <p class="mt-0.5 leading-relaxed" x-text="currentYearCourses.map((c) => c.name).join(' · ')"></p>
                </div>

                <div x-show="previousYearGroups.length > 0" x-cloak class="space-y-3 rounded-xl border border-line bg-surface p-3.5">
                    <div>
                        <p class="text-sm font-bold text-ink">Esami di anni precedenti (facoltativo)</p>
                        <p class="mt-0.5 text-xs text-muted">
                            Seleziona eventuali insegnamenti degli anni precedenti a cui vuoi iscriverti subito.
                        </p>
                    </div>

                    <div class="max-h-56 space-y-3 overflow-y-auto pr-1">
                        <template x-for="group in previousYearGroups" :key="group.year">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-ink" x-text="`${group.year}° anno`"></span>
                                    <button
                                        type="button"
                                        class="relative text-xs font-bold text-brand after:absolute after:-inset-3 hover:underline"
                                        x-on:click="toggleYearGroup(group.year)"
                                        x-text="isYearGroupFullySelected(group.year) ? 'Deseleziona tutti' : 'Seleziona tutti'"
                                    ></button>
                                </div>

                                <div class="grid gap-1.5">
                                    <template x-for="course in group.courses" :key="course.id">
                                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-line bg-panel px-3 py-2 text-sm transition-colors hover:border-brand has-checked:border-brand has-checked:bg-brand-soft">
                                            <input
                                                type="checkbox"
                                                class="mt-0.5"
                                                :checked="isPreviousCourseSelected(course.id)"
                                                x-on:change="togglePreviousCourse(course.id)"
                                            >
                                            <span class="min-w-0 flex-1">
                                                <span class="block font-semibold text-ink" x-text="course.name"></span>
                                                <span class="block text-xs text-muted" x-text="`${course.code} · ${course.credits} CFU`"></span>
                                            </span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <x-ui.field-error name="previous_course_ids" />
                </div>

                <x-ui.label title="Anno accademico di immatricolazione">
                    <x-ui.select id="register_enrollment_year" x-model.number="p.enrollment_year" x-on:change="onEnrollmentYearChange()">
                        <template x-for="y in years" :key="y">
                            <option :value="y" x-text="academicLabel(y)"></option>
                        </template>
                    </x-ui.select>
                    <x-ui.field-error name="enrollment_year" />
                </x-ui.label>
                <x-ui.label title="Matricola (facoltativa)">
                    <x-ui.input id="register_matriculation_number" maxlength="32" x-model="p.matriculation_number" />
                    <x-ui.field-error name="matriculation_number" />
                </x-ui.label>
            </div>

            <div x-show="step === 2" x-cloak class="recapp-enter">
                <dl class="grid gap-2 rounded-xl bg-surface p-4">
                    <template x-for="[k, v] in summaryRows" :key="k">
                        <div>
                            <dt class="inline font-bold" x-text="`${k}: `"></dt>
                            <dd class="inline text-muted" x-text="v"></dd>
                        </div>
                    </template>
                </dl>
            </div>

            <p x-show="error" x-cloak role="alert" class="text-danger" x-text="error"></p>

            <div class="flex flex-wrap gap-2">
                <template x-if="step > 0">
                    <x-ui.button type="button" variant="secondary" x-on:click="error = ''; step = step - 1">
                        Indietro
                    </x-ui.button>
                </template>
                <x-ui.button type="submit" variant="primary" class="flex-1">
                    <span x-text="step === 2 ? 'Completa registrazione' : 'Continua'"></span>
                    <x-ui.icon name="arrow-right" :size="16" />
                </x-ui.button>
            </div>
        </form>

        <a href="{{ route('identity.login') }}" class="mt-3 inline-flex min-h-11 items-center gap-2 justify-self-start font-bold text-brand hover:underline">
            <x-ui.icon name="arrow-left" :size="16" />
            Torna al login
        </a>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappRegister', ({ allowedDomain, emailPattern, degreePrograms, coursesByProgram = {}, currentAcademicYear = null, initialStep = 0, initial }) => {
        const now = new Date();
        const fallbackAcademicYear = now.getFullYear() - Number(now.getMonth() < 8);
        const currYear = Number(currentAcademicYear) || fallbackAcademicYear;
        const minEnrollmentYear = 2010;
        const yearCount = Math.max(1, currYear - minEnrollmentYear + 1);
        const emailRegex = new RegExp(emailPattern, 'i');

        return {
            allowedDomain,
            emailRegex,
            degreePrograms,
            coursesByProgram,
            currentAcademicYear: currYear,
            steps: ['Dati personali', 'Percorso', 'Riepilogo'],
            step: initialStep,
            furthest: initialStep,
            error: '',
            password: '',
            confirm: '',
            years: Array.from({ length: yearCount }, (_, i) => currYear - i),
            p: {
                first: initial.first || '',
                last: initial.last || '',
                username: initial.username || '',
                email: initial.email || '',
                degree_program_id: initial.degree_program_id || '',
                year_of_study: Number(initial.year_of_study) || 1,
                previous_course_ids: Array.isArray(initial.previous_course_ids)
                    ? initial.previous_course_ids.map((id) => Number(id)).filter((id) => Number.isInteger(id) && id > 0)
                    : [],
                enrollment_year: Number(initial.enrollment_year) || currYear,
                matriculation_number: initial.matriculation_number || '',
            },
            get selectedProgram() {
                return this.degreePrograms.find((d) => String(d.id) === String(this.p.degree_program_id)) || null;
            },
            get selectedProgramName() {
                const match = this.selectedProgram;
                return match ? `${match.name} (${match.code})` : 'Non selezionato';
            },
            get studyYears() {
                const duration = Math.max(1, Number(this.selectedProgram?.duration_years || 3));
                return Array.from({ length: duration }, (_, idx) => idx + 1);
            },
            get selectedProgramCourses() {
                const key = String(this.p.degree_program_id || '');
                const list = this.coursesByProgram[key] || this.coursesByProgram[Number(key)] || [];
                return Array.isArray(list) ? list : [];
            },
            get currentYearCourses() {
                const targetYear = Number(this.p.year_of_study) || 1;
                return this.selectedProgramCourses.filter((c) => Number(c.year_of_study) === targetYear);
            },
            get previousYearCourses() {
                const targetYear = Number(this.p.year_of_study) || 1;
                if (targetYear <= 1) {
                    return [];
                }
                return this.selectedProgramCourses.filter((c) => Number(c.year_of_study) < targetYear);
            },
            get previousYearGroups() {
                const targetYear = Number(this.p.year_of_study) || 1;
                const groups = [];
                for (let yr = 1; yr < targetYear; yr += 1) {
                    const courses = this.previousYearCourses.filter((c) => Number(c.year_of_study) === yr);
                    if (courses.length > 0) {
                        groups.push({ year: yr, courses });
                    }
                }
                return groups;
            },
            onYearOfStudyChange() {
                const maxYear = Math.max(1, Number(this.selectedProgram?.duration_years || 3));
                const clampedYear = Math.max(1, Math.min(maxYear, Number(this.p.year_of_study) || 1));
                this.p.year_of_study = clampedYear;
                this.p.enrollment_year = Math.max(minEnrollmentYear, this.currentAcademicYear - (clampedYear - 1));
                this.syncYearAndPreviousCourses();
            },
            onEnrollmentYearChange() {
                const maxYear = Math.max(1, Number(this.selectedProgram?.duration_years || 3));
                const chosenEnrollment = Number(this.p.enrollment_year) || this.currentAcademicYear;
                const derivedYear = this.currentAcademicYear - chosenEnrollment + 1;
                this.p.year_of_study = Math.max(1, Math.min(maxYear, derivedYear));
                this.syncYearAndPreviousCourses();
            },
            syncYearAndPreviousCourses() {
                // Without a program the later steps cannot be reached through the step tabs either.
                if (!this.p.degree_program_id) {
                    this.furthest = Math.min(this.furthest, 1);
                }
                const maxYear = Math.max(1, Number(this.selectedProgram?.duration_years || 3));
                if (Number(this.p.year_of_study) > maxYear || Number(this.p.year_of_study) < 1) {
                    this.p.year_of_study = 1;
                    this.p.enrollment_year = this.currentAcademicYear;
                }
                const allowedIds = new Set(this.previousYearCourses.map((c) => Number(c.id)));
                this.p.previous_course_ids = this.p.previous_course_ids.filter((id) => allowedIds.has(Number(id)));
            },
            isPreviousCourseSelected(courseId) {
                return this.p.previous_course_ids.includes(Number(courseId));
            },
            togglePreviousCourse(courseId) {
                const numericId = Number(courseId);
                if (this.p.previous_course_ids.includes(numericId)) {
                    this.p.previous_course_ids = this.p.previous_course_ids.filter((id) => id !== numericId);
                } else {
                    this.p.previous_course_ids = [...this.p.previous_course_ids, numericId];
                }
            },
            isYearGroupFullySelected(year) {
                const courses = this.previousYearCourses.filter((c) => Number(c.year_of_study) === Number(year));
                return courses.length > 0 && courses.every((c) => this.p.previous_course_ids.includes(Number(c.id)));
            },
            toggleYearGroup(year) {
                const groupIds = this.previousYearCourses
                    .filter((c) => Number(c.year_of_study) === Number(year))
                    .map((c) => Number(c.id));
                if (this.isYearGroupFullySelected(year)) {
                    const removeSet = new Set(groupIds);
                    this.p.previous_course_ids = this.p.previous_course_ids.filter((id) => !removeSet.has(id));
                } else {
                    this.p.previous_course_ids = Array.from(new Set([...this.p.previous_course_ids, ...groupIds]));
                }
            },
            get summaryRows() {
                const rows = [
                    ['Nome', `${this.p.first} ${this.p.last}`.trim()],
                    ['Username', this.p.username],
                    ['Email', this.p.email],
                    ['Corso di Laurea', this.selectedProgramName],
                    ['Anno di corso', `${this.p.year_of_study}° anno`],
                    ['Esami anno corrente', `${this.currentYearCourses.length} insegnamenti (iscrizione automatica)`],
                ];
                const selectedPrevious = this.previousYearCourses.filter((c) => this.p.previous_course_ids.includes(Number(c.id)));
                if (selectedPrevious.length > 0) {
                    rows.push(['Esami anni precedenti', selectedPrevious.map((c) => c.name).join(', ')]);
                }
                rows.push(['Immatricolazione', this.academicLabel(this.p.enrollment_year)]);
                if (this.p.matriculation_number.trim() !== '') {
                    rows.push(['Matricola', this.p.matriculation_number.trim()]);
                }
                return rows;
            },
            academicLabel(y) {
                return `${y}/${y + 1}`;
            },
            handleSubmit(e) {
                this.error = '';

                // The server never sends a password back: after one of its errors it has to be typed again.
                if (this.step > 0 && this.password === '') {
                    e.preventDefault();
                    this.step = 0;
                    this.error = 'Per sicurezza la password non viene conservata: scrivila di nuovo.';
                    return;
                }

                if (this.step === 0) {
                    const email = this.p.email.trim().toLowerCase();

                    if (!this.p.first.trim() || !this.p.last.trim() || !this.p.username.trim() || this.password.length < 8 || this.password !== this.confirm) {
                        e.preventDefault();
                        this.error = 'Completa tutti i campi e verifica che le password coincidano (minimo 8 caratteri).';
                        return;
                    }

                    if (!this.emailRegex.test(email)) {
                        e.preventDefault();
                        this.error = `È consentita esclusivamente la registrazione con email @${this.allowedDomain}.`;
                        return;
                    }

                    e.preventDefault();
                    this.step = 1;
                    this.furthest = Math.max(this.furthest, 1);
                    return;
                }

                if (this.step === 1) {
                    this.syncYearAndPreviousCourses();

                    if (!this.p.degree_program_id) {
                        e.preventDefault();
                        this.error = 'Seleziona il tuo Corso di Laurea.';
                        return;
                    }

                    if (!this.p.year_of_study || Number(this.p.year_of_study) < 1) {
                        e.preventDefault();
                        this.error = 'Seleziona l\'anno di corso a cui sei iscritto.';
                        return;
                    }

                    e.preventDefault();
                    this.step = 2;
                    this.furthest = Math.max(this.furthest, 2);
                    return;
                }

                // Step 2: allow native HTTP POST submission to Laravel RegisterController
            },
        };
    });
});
@endscript
