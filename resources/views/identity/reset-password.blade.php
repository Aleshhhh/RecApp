@extends('layouts.auth')

@section('title', 'Recupera la password')
@section('auth_title', 'Recupera la password')
@section('auth_description', 'Il recupero è dimostrativo: RECAPP non invia email.')

@section('content')
    <div x-data="recappResetPassword()">
        <template x-if="sent">
            <p role="status" class="rounded-xl bg-[#dff6ef] p-4 font-bold text-[#146b56]">
                Richiesta di recupero simulata. Per rientrare, puoi usare l’account demo dalla pagina di accesso.
            </p>
        </template>

        <template x-if="!sent">
            <form method="POST" action="{{ route('identity.reset-password.submit') }}" class="grid gap-4" x-on:submit.prevent="submit($event)">
                @csrf
                <x-ui.honeypot />
                <x-ui.label title="Email universitaria">
                    <x-ui.input name="email" type="email" required x-model="email" />
                </x-ui.label>
                <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>
                <x-ui.button type="submit" variant="primary">Simula richiesta</x-ui.button>
            </form>
        </template>

        <a href="{{ route('identity.login') }}" class="mt-3 inline-flex min-h-11 items-center gap-2 justify-self-start font-bold text-brand hover:underline">
            <x-ui.icon name="arrow-left" :size="16" />
            Torna al login
        </a>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappResetPassword', () => ({
        email: '',
        sent: false,
        error: '',
        submit(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) {
                this.error = check.message;
                return;
            }
            this.error = '';
            this.sent = true;
        },
    }));
});
@endscript
