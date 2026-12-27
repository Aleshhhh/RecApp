@extends('layouts.auth')

@section('title', 'Imposta nuova password')
@section('auth_title', 'Imposta nuova password')
@section('auth_description', 'Scegli una nuova password sicura di almeno 8 caratteri per il tuo account RecApp.')

@section('content')
    <div x-data="{ password: '', confirm: '', error: '' }">
        <form
            method="POST"
            action="{{ route('identity.password.reset.update') }}"
            class="grid gap-4"
            x-on:submit="if (password.length < 8 || password !== confirm) { $event.preventDefault(); error = 'La password deve contenere almeno 8 caratteri e coincidere con la conferma.'; } else { error = ''; }"
        >
            @csrf
            <x-ui.honeypot />
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <x-ui.password-field label="Nuova password" name="password" model="password" :min-length="8" />
                <x-ui.field-error name="password" />
            </div>

            <div>
                <x-ui.password-field label="Conferma nuova password" name="password_confirmation" model="confirm" :min-length="8" />
                <x-ui.field-error name="password_confirmation" />
            </div>

            <p x-show="error" x-cloak role="alert" class="text-sm font-semibold text-red-700" x-text="error"></p>

            <x-ui.button type="submit" variant="primary">
                Aggiorna password
                <x-ui.icon name="arrow-right" :size="16" />
            </x-ui.button>
        </form>

        <a href="{{ route('identity.login') }}" class="mt-3 inline-flex min-h-11 items-center gap-2 justify-self-start font-bold text-brand hover:underline">
            <x-ui.icon name="arrow-left" :size="16" />
            Torna al login
        </a>
    </div>
@endsection
