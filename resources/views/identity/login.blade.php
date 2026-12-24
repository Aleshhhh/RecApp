@extends('layouts.auth')

@section('title', 'Accedi a RECAPP')
@section('auth_title', 'Accedi a RECAPP')
@section('auth_description', 'Inserisci le credenziali del tuo account universitario per accedere.')

@section('content')
    <div x-data="{ email: @js(old('email', '')), password: '' }">
        <form method="POST" action="{{ route('identity.login.submit') }}" class="grid gap-4">
            @csrf
            <x-ui.honeypot />

            <x-ui.label title="Email universitaria">
                <x-ui.input
                    name="email"
                    autocomplete="username"
                    type="email"
                    placeholder="nome.cognome@studenti.poliba.it"
                    required
                    value="{{ old('email') }}"
                    x-model="email"
                />
                <x-ui.field-error name="email" />
            </x-ui.label>

            <div>
                <x-ui.password-field label="Password" name="password" model="password" />
                <x-ui.field-error name="password" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="flex min-h-9 cursor-pointer items-center gap-2 text-[13px] text-ink">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-input-border accent-brand" @checked(old('remember'))>
                    <span>Ricordami</span>
                </label>
                <a href="{{ route('identity.reset-password') }}" class="text-[13px] font-medium text-accent hover:underline">
                    Password dimenticata?
                </a>
            </div>

            <x-ui.button type="submit" variant="primary" class="mt-1 w-full">
                Accedi
            </x-ui.button>
        </form>

        <p class="mt-5 border-t border-line pt-4 text-[13px] text-muted">
            Non hai ancora un account?
            <a class="ml-1 font-medium text-accent hover:underline" href="{{ route('identity.register') }}">
                Registrati
            </a>
        </p>
    </div>
@endsection
