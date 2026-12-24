@extends('layouts.auth')

@section('title', 'Crea il tuo account')
@section('auth_title', 'Crea il tuo account')
@section('auth_description', 'Registrati con la tua email istituzionale @' . $allowedDomain . ' per accedere ai corsi del Politecnico di Bari.')

@section('content')
    @php
        $programsData = $degreePrograms->map(static fn ($program): array => [
            'id' => $program->id,
            'code' => $program->code,
            'name' => $program->name,
            'department' => $program->department,
        ])->values()->all();
    @endphp

    <div x-data="recappRegister({
        allowedDomain: @js($allowedDomain),
        degreePrograms: @js($programsData),
        initial: {
            first: @js(old('first', '')),
            last: @js(old('last', '')),
            username: @js(old('username', '')),
            email: @js(old('email', '')),
            degree_program_id: @js((string) old('degree_program_id', (string) ($programsData[0]['id'] ?? ''))),
            enrollment_year: @js((int) old('enrollment_year', (int) date('Y'))),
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
                        ? 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-[#3930ae] disabled:opacity-60'
                        : 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand disabled:opacity-60'"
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
            <input type="hidden" name="enrollment_year" x-model="p.enrollment_year">
            <input type="hidden" name="matriculation_number" x-model="p.matriculation_number">

            <div x-show="step === 0" class="grid gap-3">
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.label title="Nome">
                        <x-ui.input id="register_first" required maxlength="40" x-model="p.first" />
                    </x-ui.label>
                    <x-ui.label title="Cognome">
                        <x-ui.input id="register_last" required maxlength="50" x-model="p.last" />
                    </x-ui.label>
                </div>
                <x-ui.label title="Username">
                    <x-ui.input
                        id="register_username"
                        required
                        pattern="[a-zA-Z0-9._]{3,30}"
                        title="Da 3 a 30 caratteri: lettere, numeri, punti o trattini bassi"
                        x-model="p.username"
                    />
                </x-ui.label>
                <x-ui.label :title="'Email universitaria (@' . $allowedDomain . ')'">
                    <x-ui.input id="register_email" required type="email" placeholder="m.rossi{{ '@' . $allowedDomain }}" x-model="p.email" />
                </x-ui.label>
                <x-ui.password-field label="Password" name="password_visible" model="password" :min-length="8" />
                <x-ui.password-field label="Conferma password" name="password_confirmation_visible" model="confirm" :min-length="8" />
            </div>

            <div x-show="step === 1" x-cloak class="grid gap-3">
                <x-ui.label title="Corso di Laurea (Politecnico di Bari)">
                    <x-ui.select id="register_degree_program" x-model="p.degree_program_id">
                        @forelse ($degreePrograms as $program)
                            <option value="{{ $program->id }}">
                                {{ $program->name }} ({{ $program->code }})
                            </option>
                        @empty
                            <option value="">Nessun Corso di Laurea disponibile</option>
                        @endforelse
                    </x-ui.select>
                </x-ui.label>
                <x-ui.label title="Anno accademico di immatricolazione">
                    <x-ui.select id="register_enrollment_year" x-model.number="p.enrollment_year">
                        <template x-for="y in years" :key="y">
                            <option :value="y" x-text="academicLabel(y)"></option>
                        </template>
                    </x-ui.select>
                </x-ui.label>
                <x-ui.label title="Matricola (facoltativa)">
                    <x-ui.input id="register_matriculation_number" maxlength="32" x-model="p.matriculation_number" />
                </x-ui.label>
            </div>

            <div x-show="step === 2" x-cloak>
                <dl class="grid gap-2 rounded-xl bg-surface p-4">
                    <template x-for="[k, v] in summaryRows" :key="k">
                        <div class="break-words">
                            <dt class="inline font-bold" x-text="`${k}: `"></dt>
                            <dd class="inline text-muted" x-text="v"></dd>
                        </div>
                    </template>
                </dl>
            </div>

            <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>

            <div class="flex flex-wrap gap-2">
                <template x-if="step > 0">
                    <x-ui.button type="button" variant="secondary" x-on:click="error = ''; step = step - 1">
                        Indietro
                    </x-ui.button>
                </template>
                <x-ui.button type="submit" variant="primary">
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
    window.Alpine.data('recappRegister', ({ allowedDomain, degreePrograms, initial }) => {
        const h = window.RecAppHelpers;
        const currYear = h ? h.academicYear() : new Date().getFullYear();

        return {
            allowedDomain,
            degreePrograms,
            steps: ['Dati personali', 'Percorso', 'Riepilogo'],
            step: 0,
            furthest: 0,
            error: '',
            password: '',
            confirm: '',
            years: Array.from({ length: 14 }, (_, i) => currYear - i),
            p: {
                first: initial.first || '',
                last: initial.last || '',
                username: initial.username || '',
                email: initial.email || '',
                degree_program_id: initial.degree_program_id || (degreePrograms[0] ? String(degreePrograms[0].id) : ''),
                enrollment_year: initial.enrollment_year || currYear,
                matriculation_number: initial.matriculation_number || '',
            },
            get selectedProgramName() {
                const match = this.degreePrograms.find((d) => String(d.id) === String(this.p.degree_program_id));
                return match ? `${match.name} (${match.code})` : 'Non selezionato';
            },
            get summaryRows() {
                return [
                    ['Nome', `${this.p.first} ${this.p.last}`.trim()],
                    ['Username', this.p.username],
                    ['Email', this.p.email],
                    ['Corso di Laurea', this.selectedProgramName],
                    ['Immatricolazione', this.academicLabel(this.p.enrollment_year)],
                ];
            },
            academicLabel(y) {
                return h ? h.academicLabel(y) : `${y}/${String(y + 1).slice(-2)}`;
            },
            handleSubmit(e) {
                this.error = '';

                if (this.step === 0) {
                    const email = this.p.email.trim().toLowerCase();
                    const domain = email.split('@')[1] || '';

                    if (!this.p.first.trim() || !this.p.last.trim() || !this.p.username.trim() || this.password.length < 8 || this.password !== this.confirm) {
                        e.preventDefault();
                        this.error = 'Completa tutti i campi e verifica che le password coincidano (minimo 8 caratteri).';
                        return;
                    }

                    if (domain !== this.allowedDomain) {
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
                    if (!this.p.degree_program_id) {
                        e.preventDefault();
                        this.error = 'Seleziona il tuo Corso di Laurea.';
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
