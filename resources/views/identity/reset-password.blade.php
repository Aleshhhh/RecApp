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
                <x-ui.input name="email" type="email" required value="{{ old('email') }}" autocomplete="username" />
                <x-ui.field-error name="email" />
            </x-ui.label>
            <p x-show="error" x-cloak role="alert" class="text-xs font-semibold text-danger" x-text="error"></p>
            <x-ui.button type="submit" variant="primary">Invia richiesta</x-ui.button>
        </form>

        <a href="{{ route('identity.login') }}" class="mt-3 inline-flex min-h-11 items-center gap-2 justify-self-start text-sm font-semibold text-brand hover:underline">
            <x-ui.icon name="arrow-left" :size="16" />
            Torna al login
        </a>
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
