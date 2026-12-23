@extends('layouts.auth')

@section('title', 'Crea il tuo account')
@section('auth_title', 'Crea il tuo account')
@section('auth_description', 'Registrazione simulata. Usa dati fittizi e non inserire una password reale.')

@section('content')
    <div x-data="recappRegister({ universities: @js($universities) })">
        <div class="mb-4 grid grid-cols-2 gap-2">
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

        <form method="POST" action="{{ route('identity.register.submit') }}" class="grid gap-3" x-on:submit.prevent="next($event)">
            @csrf
            <x-ui.honeypot />

            <template x-if="step === 0">
                <div class="grid gap-3">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.label title="Nome">
                            <x-ui.input name="first" required maxlength="40" x-model="p.first" />
                        </x-ui.label>
                        <x-ui.label title="Cognome">
                            <x-ui.input name="last" required maxlength="50" x-model="p.last" />
                        </x-ui.label>
                    </div>
                    <x-ui.label title="Username">
                        <x-ui.input
                            name="username"
                            required
                            pattern="[a-zA-Z0-9._]{3,30}"
                            title="Da 3 a 30 caratteri: lettere, numeri, punti o trattini bassi"
                            x-model="p.username"
                        />
                    </x-ui.label>
                    <x-ui.label title="Email universitaria">
                        <x-ui.input name="email" required type="email" x-model="p.email" />
                    </x-ui.label>
                    <x-ui.password-field label="Password" name="password" model="password" :min-length="8" />
                    <x-ui.password-field label="Conferma password" name="password_confirmation" model="confirm" :min-length="8" />
                </div>
            </template>

            <template x-if="step === 1">
                <div class="grid gap-3">
                    <x-ui.label title="Università">
                        <x-ui.select name="university" x-model="p.university" x-on:change="syncDegree()">
                            <template x-for="uni in universities" :key="uni.id">
                                <option :value="uni.id" x-text="`${uni.name} (${uni.short})`"></option>
                            </template>
                        </x-ui.select>
                    </x-ui.label>
                    <label class="grid gap-1.5 font-bold">
                        <span x-text="`Email autorizzata: @${currentUni.domain}`"></span>
                        <x-ui.input name="email_verify" required type="email" x-model="p.email" />
                    </label>
                </div>
            </template>

            <template x-if="step === 2">
                <div class="grid gap-3">
                    <x-ui.label title="Università">
                        <x-ui.select name="university_step2" x-model="p.university" x-on:change="syncDegree()">
                            <template x-for="uni in universities" :key="uni.id">
                                <option :value="uni.id" x-text="uni.name"></option>
                            </template>
                        </x-ui.select>
                    </x-ui.label>
                    <x-ui.label title="Corso di laurea">
                        <x-ui.select name="degree" x-model="p.degree">
                            <template x-for="d in currentUni.degrees" :key="d">
                                <option :value="d" x-text="d"></option>
                            </template>
                        </x-ui.select>
                    </x-ui.label>
                    <x-ui.label title="Anno accademico di immatricolazione">
                        <x-ui.select name="enrollment" x-model.number="p.enrollment">
                            <template x-for="y in years" :key="y">
                                <option :value="y" x-text="academicLabel(y)"></option>
                            </template>
                        </x-ui.select>
                    </x-ui.label>
                    <p class="text-muted" x-text="`${yearLabel(p)} · Anno accademico corrente ${academicLabel(currentAcademicYear)}`"></p>
                </div>
            </template>

            <template x-if="step === 3">
                <dl class="grid gap-2 rounded-xl bg-surface p-4">
                    <template x-for="[k, v] in summaryRows" :key="k">
                        <div class="break-words">
                            <dt class="inline font-bold" x-text="`${k}: `"></dt>
                            <dd class="inline text-muted" x-text="v"></dd>
                        </div>
                    </template>
                </dl>
            </template>

            <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>

            <div class="flex flex-wrap gap-2">
                <template x-if="step > 0">
                    <x-ui.button type="button" variant="secondary" x-on:click="error = ''; step = step - 1">
                        Indietro
                    </x-ui.button>
                </template>
                <x-ui.button type="submit" variant="primary">
                    <span x-text="step === 3 ? 'Completa registrazione' : 'Continua'"></span>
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
    window.Alpine.data('recappRegister', ({ universities }) => {
        const h = window.RecAppHelpers;
        const currYear = h.academicYear();
        const initialUni = universities[0];
        return {
            universities,
            steps: ['Dati personali', 'Università', 'Percorso', 'Riepilogo'],
            step: 0,
            furthest: 0,
            error: '',
            password: '',
            confirm: '',
            currentAcademicYear: currYear,
            years: Array.from({ length: 14 }, (_, i) => currYear - i),
            p: {
                id: '',
                first: '',
                last: '',
                username: '',
                email: '',
                university: initialUni.id,
                degree: initialUni.degrees[0],
                enrollment: currYear,
            },
            get currentUni() {
                return this.universities.find((u) => u.id === this.p.university) || this.universities[0];
            },
            get summaryRows() {
                return [
                    ['Nome', `${this.p.first} ${this.p.last}`],
                    ['Username', this.p.username],
                    ['Email', this.p.email],
                    ['Password', 'Impostata (nascosta)'],
                    ['Università', this.currentUni.name],
                    ['Corso', this.p.degree],
                    ['Immatricolazione', h.academicLabel(this.p.enrollment)],
                    ['Anno teorico', h.yearLabel(this.p)],
                ];
            },
            academicLabel(y) {
                return h.academicLabel(y);
            },
            yearLabel(profile) {
                return h.yearLabel(profile);
            },
            syncDegree() {
                this.p.degree = this.currentUni.degrees[0];
            },
            next(e) {
                const check = window.RecAppSecurity.guardForm(e.target);
                if (!check.ok) {
                    this.error = check.message;
                    return;
                }
                this.error = '';
                const first = window.RecAppSecurity.sanitizeText(this.p.first).trim();
                const last = window.RecAppSecurity.sanitizeText(this.p.last).trim();
                const username = window.RecAppSecurity.sanitizeText(this.p.username).trim();
                const email = window.RecAppSecurity.sanitizeText(this.p.email).trim().toLowerCase();
                const basic = !first || !last || !username || this.password.length < 8 || this.password !== this.confirm;
                const duplicate = this.$store.recapp.state.people.some(
                    (x) => x.email === email || x.username.toLowerCase() === username.toLowerCase()
                );
                if (basic || duplicate) {
                    this.step = 0;
                    this.error = basic
                        ? 'Completa tutti i campi e verifica che le password coincidano.'
                        : 'Email o username già presenti nella demo.';
                    return;
                }
                const domain = email.split('@')[1];
                if (this.step >= 1 && domain !== this.currentUni.domain) {
                    this.step = 1;
                    this.error = `Usa un indirizzo @${this.currentUni.domain}.`;
                    return;
                }
                if (this.step < 3) {
                    this.step = this.step + 1;
                    this.furthest = Math.max(this.furthest, this.step);
                    return;
                }
                const person = { ...this.p, id: h.uid(), email, first, last, username };
                this.$store.recapp.mutate((s) => ({
                    ...s,
                    people: [...s.people, person],
                    passwords: { ...s.passwords, [person.id]: this.password },
                    active: person.id,
                    remember: true,
                }));
                this.$store.recapp.toast('Account dimostrativo creato.');
                window.location.replace('{{ route('dashboard') }}');
            },
        };
    });
});
@endscript
