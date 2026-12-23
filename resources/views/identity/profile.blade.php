@extends('layouts.app')

@section('title', 'Il mio profilo')

@section('content')
    <div x-data="{ editOpen: @js($errors->any()) }">
        <x-ui.title title="Il mio profilo" description="Le tue informazioni universitarie, i punti e i progressi su RecApp.">
            <x-slot:action>
                <div class="flex flex-wrap gap-2">
                    @if ($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink hover:border-brand hover:text-brand">
                            Pannello Admin
                        </a>
                    @endif
                    <x-ui.button type="button" variant="primary" x-on:click="editOpen = true">
                        <x-ui.icon name="pencil" :size="16" />
                        Modifica profilo
                    </x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.title>

        <div class="mb-5 grid gap-4 md:grid-cols-[1.5fr_1fr]">
            <x-ui.panel class="flex flex-wrap items-center gap-4 p-5">
                <div class="grid size-16 shrink-0 place-items-center rounded-full bg-[#eeecff] font-display text-xl font-extrabold text-brand">
                    {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-display text-2xl font-extrabold">{{ $user->name }}</h2>
                        <x-ui.pill>{{ $user->role->label() }}</x-ui.pill>
                    </div>
                    <p class="text-muted">{{ '@' . $user->username }} &middot; {{ $user->email }}</p>

                    @if ($degreeProgram !== null)
                        <p class="mt-2 flex items-center gap-2 font-bold">
                            <x-ui.icon name="graduation-cap" :size="17" class="shrink-0 text-brand" />
                            <span>Politecnico di Bari &middot; {{ $degreeProgram->name }} ({{ $degreeProgram->code }})</span>
                        </p>
                    @endif

                    <p class="mt-1 text-muted">
                        @if ($profile?->enrollment_year)
                            Immatricolazione {{ $profile->enrollment_year }}/{{ substr((string) ($profile->enrollment_year + 1), -2) }} &middot;
                        @endif
                        @if ($profile?->matriculation_number)
                            Matricola {{ $profile->matriculation_number }} &middot;
                        @endif
                        {{ $enrolledCourseCount }} insegnamenti attivi
                    </p>

                    @if ($profile?->bio)
                        <p class="mt-2 text-sm text-ink">{{ $profile->bio }}</p>
                    @endif
                </div>
            </x-ui.panel>

            <x-ui.panel class="grid gap-2 p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 font-bold">
                        <x-ui.icon name="zap" :size="20" class="text-brand" />
                        <span>{{ number_format($user->total_points, 0, ',', '.') }} punti</span>
                    </span>
                    <x-ui.pill>Streak {{ $user->current_streak }}g (max {{ $user->longest_streak }}g)</x-ui.pill>
                </div>
                <p class="text-muted">Livello {{ intdiv($user->total_points, 250) + 1 }} &middot; {{ 250 - ($user->total_points % 250) }} punti al prossimo livello</p>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface">
                    <div class="h-full rounded-full bg-brand" style="width: {{ round(($user->total_points % 250) / 250 * 100) }}%"></div>
                </div>
                <div class="mt-2">
                    <a href="{{ route('identity.settings') }}" class="font-bold text-brand hover:underline">
                        Impostazioni account e privacy GDPR
                    </a>
                </div>
            </x-ui.panel>
        </div>

        <x-ui.modal title="Modifica profilo" open-expr="editOpen" close-expr="editOpen = false">
            <form method="POST" action="{{ route('identity.profile.update') }}" class="grid gap-3">
                @csrf
                @method('PATCH')
                <x-ui.honeypot />

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.label title="Nome">
                        <x-ui.input name="first" required maxlength="40" value="{{ old('first', $firstName) }}" />
                    </x-ui.label>
                    <x-ui.label title="Cognome">
                        <x-ui.input name="last" required maxlength="50" value="{{ old('last', $lastName) }}" />
                    </x-ui.label>
                </div>

                <x-ui.label title="Username">
                    <x-ui.input name="username" required maxlength="30" value="{{ old('username', $user->username) }}" />
                </x-ui.label>

                @if ($user->isStudent())
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.label title="Anno immatricolazione">
                            <x-ui.input name="enrollment_year" type="number" min="2010" max="{{ (int) date('Y') + 1 }}" value="{{ old('enrollment_year', $profile?->enrollment_year) }}" />
                        </x-ui.label>
                        <x-ui.label title="Matricola">
                            <x-ui.input name="matriculation_number" maxlength="32" value="{{ old('matriculation_number', $profile?->matriculation_number) }}" />
                        </x-ui.label>
                    </div>

                    <x-ui.label title="Biografia (facoltativa)">
                        <x-ui.textarea name="bio" rows="3" maxlength="500">{{ old('bio', $profile?->bio) }}</x-ui.textarea>
                    </x-ui.label>
                @endif

                <div class="flex flex-wrap gap-2 pt-2">
                    <x-ui.button type="submit" variant="primary">Salva profilo</x-ui.button>
                    <x-ui.button type="button" variant="secondary" x-on:click="editOpen = false">Annulla</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection
