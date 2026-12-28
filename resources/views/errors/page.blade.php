{{-- Shared by every page of this folder: they only set "title" and "description". --}}
@php
    $status = $exception->getStatusCode();
    // A 5xx may be the database or the session store failing: ask them nothing.
    $signedIn = $status < 500 && auth()->check();
    $previous = $status < 500 ? url()->previous() : null;
@endphp

@extends($signedIn ? 'layouts.app' : 'layouts.guest')

@section('content')
    @unless ($signedIn)
        <a href="{{ url('/') }}" class="mb-6 inline-flex min-h-11 items-center"><x-ui.brand /></a>
    @endunless

    <section class="recapp-squared relative isolate overflow-hidden rounded-3xl border border-brand/20 bg-brand-soft px-5 py-8 sm:px-8 lg:px-9 lg:py-12">
        <x-ui.study-art />
        <div class="relative max-w-[52ch] sm:max-w-[58%]">
            <p class="font-bold text-brand-ink tabular-nums">Errore {{ $status }}</p>
            <h1 class="mt-1 font-display text-[clamp(1.75rem,4vw,2.5rem)] leading-[1.12] font-extrabold tracking-[-0.03em]">@yield('title')</h1>
            <p class="mt-3 text-[15px] leading-relaxed text-muted">@yield('description')</p>
            @unless (request()->isMethod('GET'))
                <p data-draft-waiting hidden class="mt-3 font-semibold">Quello che avevi scritto non è andato perso: riapri la pagina e lo ritrovi nel modulo.</p>
            @endunless
            <div class="mt-6 flex flex-wrap gap-2.5">
                @if ($signedIn)
                    <x-ui.button :href="route('dashboard')">Vai alla dashboard</x-ui.button>
                @else
                    <x-ui.button :href="url('/')">Vai alla pagina iniziale</x-ui.button>
                @endif
                @if ($previous !== null && $previous !== url()->current())
                    <x-ui.button variant="secondary" :href="$previous">Torna indietro</x-ui.button>
                @endif
            </div>
        </div>
    </section>
@endsection
