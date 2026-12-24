@extends('layouts.auth')

@section('title', 'Recupera la password')
@section('auth_title', 'Recupera la password')
@section('auth_description', 'Inserisci la tua email universitaria per richiedere il recupero della password.')

@section('content')
    <div x-data="recappResetPassword">
        <form
            method="POST"
            action="{{ route('identity.reset-password.submit') }}"
            class="grid gap-4"
            x-on:submit="handleSubmit($event)"
        >
            @csrf
            <x-ui.honeypot />
            <x-ui.label title="Email universitaria">
                <x-ui.input name="email" type="email" placeholder="nome.cognome@studenti.poliba.it" required value="{{ old('email') }}" autocomplete="username" />
                <x-ui.field-error name="email" />
            </x-ui.label>
            <p x-show="error" x-cloak role="alert" class="text-xs font-semibold text-danger" x-text="error"></p>
            <x-ui.button type="submit" variant="primary" class="w-full">Invia richiesta</x-ui.button>
        </form>

        <p class="mt-5 border-t border-line pt-4 text-[13px]">
            <a href="{{ route('identity.login') }}" class="font-medium text-accent hover:underline">
                Torna al login
            </a>
        </p>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappResetPassword', () => ({
        error: '',
        handleSubmit(event) {
            const check = window.RecAppSecurity.guardForm(event.currentTarget);
            if (!check.ok) {
                event.preventDefault();
                this.error = check.message;
                return;
            }
            this.error = '';
        },
    }));
});
@endscript
