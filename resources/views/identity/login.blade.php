@extends('layouts.auth')

@section('title', 'Accedi a RECAPP')
@section('auth_title', 'Accedi a RECAPP')
@section('auth_description', 'Entra nel tuo spazio di studio con un account dimostrativo.')

@section('content')
    <div x-data="recappLogin({ demoEmail: @js($demoEmail), demoPassword: @js($demoPassword) })">
        <form method="POST" action="{{ route('identity.login.submit') }}" class="grid gap-4" x-on:submit.prevent="submit($event)">
            @csrf
            <x-ui.honeypot />

            <x-ui.label title="Email universitaria">
                <x-ui.input name="email" autocomplete="username" type="email" required x-model="email" />
            </x-ui.label>

            <x-ui.password-field label="Password" name="password" model="password" />

            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="flex min-h-11 items-center gap-2">
                    <input type="checkbox" name="remember" x-model="remember">
                    Ricordami
                </label>
                <a href="{{ route('identity.reset-password') }}" class="flex min-h-11 items-center font-bold text-brand hover:underline">
                    Password dimenticata?
                </a>
            </div>

            <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>

            <x-ui.button type="submit" variant="primary">
                Accedi
                <x-ui.icon name="arrow-right" :size="16" />
            </x-ui.button>
        </form>

        <div class="mt-5 grid gap-2 rounded-xl bg-surface p-4">
            <p class="font-extrabold">
                <x-ui.icon name="book-open" :size="16" class="mr-2 inline text-brand" />
                Account dimostrativo
            </p>
            <p class="break-all text-muted">
                {{ $demoEmail }}<br>
                Password: <strong>{{ $demoPassword }}</strong>
            </p>
            <x-ui.button type="button" variant="secondary" class="justify-self-start" x-on:click="enterDemo()">
                Entra con la demo
            </x-ui.button>
        </div>

        <p class="mt-3 text-muted">
            Non hai un account?
            <a class="inline-flex min-h-11 items-center font-bold text-brand hover:underline" href="{{ route('identity.register') }}">
                Registrati
            </a>
        </p>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappLogin', ({ demoEmail }) => ({
        email: '',
        password: '',
        remember: true,
        error: '',
        enter(id) {
            this.$store.recapp.login(id, this.remember);
            window.location.replace('{{ route('dashboard') }}');
        },
        enterDemo() {
            const demo = this.$store.recapp.state.people.find((p) => p.email === demoEmail) || this.$store.recapp.state.people[0];
            if (demo) {
                this.enter(demo.id);
            }
        },
        submit(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) {
                this.error = check.message;
                return;
            }
            this.error = '';
            const normalized = window.RecAppSecurity.sanitizeText(this.email).trim().toLowerCase();
            const account = this.$store.recapp.state.people.find((p) => p.email === normalized);
            if (!account || this.$store.recapp.state.passwords[account.id] !== this.password) {
                this.error = 'Email o password dimostrativa non valida.';
                return;
            }
            this.enter(account.id);
        },
    }));
});
@endscript
