@extends('layouts.auth')

@section('title', 'Recupera la password')
@section('auth_title', 'Recupera la password')
@section('auth_description', 'Inserisci la tua email universitaria per richiedere il recupero della password.')

@section('content')
    @php
        $resolvedDomain = $allowedDomain ?? \App\Services\Identity\InstitutionalEmailValidator::allowedStudentDomain();
        $resolvedPattern = $emailPattern ?? \App\Services\Identity\InstitutionalEmailValidator::resetClientPattern();
    @endphp

    <div x-data="recappResetPassword({ allowedDomain: @js($resolvedDomain), emailPattern: @js($resolvedPattern) })">
        <form
            method="POST"
            action="{{ route('identity.reset-password.submit') }}"
            class="grid gap-4"
            x-on:submit="handleSubmit($event)"
        >
            @csrf
            <x-ui.honeypot />
            <x-ui.label :title="'Email universitaria (@' . $resolvedDomain . ')'">
                <x-ui.input
                    name="email"
                    type="email"
                    required
                    :pattern="$resolvedPattern"
                    :title="'Inserisci un indirizzo email istituzionale @' . $resolvedDomain"
                    placeholder="m.rossi{{ '@' . $resolvedDomain }}"
                    value="{{ old('email') }}"
                    autocomplete="username"
                />
                <x-ui.field-error name="email" />
            </x-ui.label>
            <p x-show="error" x-cloak role="alert" class="text-sm font-semibold text-red-700" x-text="error"></p>
            <x-ui.button type="submit" variant="primary">Invia richiesta</x-ui.button>
        </form>

        <a href="{{ route('identity.login') }}" class="mt-3 inline-flex min-h-11 items-center gap-2 justify-self-start font-bold text-brand hover:underline">
            <x-ui.icon name="arrow-left" :size="16" />
            Torna al login
        </a>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappResetPassword', ({ allowedDomain, emailPattern }) => {
        const emailRegex = new RegExp(emailPattern, 'i');

        return {
            error: '',
            handleSubmit(event) {
                const check = window.RecAppSecurity.guardForm(event.currentTarget);
                if (!check.ok) {
                    event.preventDefault();
                    this.error = check.message;
                    return;
                }

                const emailInput = event.currentTarget.querySelector('input[name="email"]');
                const emailValue = emailInput ? emailInput.value.trim().toLowerCase() : '';
                if (!emailRegex.test(emailValue)) {
                    event.preventDefault();
                    this.error = `Inserisci un indirizzo email istituzionale (@${allowedDomain}).`;
                    return;
                }

                this.error = '';
            },
        };
    });
});
@endscript
