@extends('layouts.auth')

@section('title', 'Accedi a RECAPP')
@section('auth_title', 'Accedi a RECAPP')
@section('auth_description', 'Entra nel tuo spazio di studio con le credenziali del tuo account RecApp.')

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
                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-input-border accent-brand" @checked(old('remember'))>
                    <span>Ricordami</span>
                </label>
                <a href="{{ route('identity.reset-password') }}" class="flex min-h-11 items-center text-sm font-semibold text-brand hover:underline">
                    Password dimenticata?
                </a>
            </div>

            <x-ui.button type="submit" variant="primary">
                Accedi
                <x-ui.icon name="arrow-right" :size="16" />
            </x-ui.button>
        </form>

        <p class="mt-4 text-sm text-muted">
            Non hai un account?
            <a class="inline-flex min-h-11 items-center font-semibold text-brand hover:underline" href="{{ route('identity.register') }}">
                Registrati
            </a>
        </p>
    </div>
@endsection
