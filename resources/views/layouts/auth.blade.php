<!DOCTYPE html>
<html lang="it"@if (request()->cookie('recapp_theme') === 'dark') data-theme="dark"@endif>
<head>
    @include('layouts.partials.head')
</head>
<body class="min-h-dvh bg-surface font-sans text-sm text-ink antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-brand focus:px-4 focus:py-2 focus:font-bold focus:text-white focus:shadow-lg">
        Salta al contenuto principale
    </a>

    <main id="main-content" class="grid min-h-dvh p-4 sm:content-center sm:p-7">
        <div class="mx-auto grid w-full max-w-[1100px] overflow-hidden rounded-2xl border border-line bg-panel max-lg:grid-rows-[auto_1fr] lg:min-h-[calc(100dvh-56px)] lg:grid-cols-[1fr_1.1fr]">
            {{-- The notebooks are in the row between two equal ones: always half way down. --}}
            <div class="recapp-squared relative isolate grid gap-8 overflow-hidden bg-brand-soft p-5 sm:p-8 lg:grid-rows-[1fr_auto_1fr] lg:p-10">
                <div>
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center">
                        <x-ui.brand />
                    </a>
                    <p class="mt-8 font-display text-4xl leading-[1.12] font-extrabold tracking-[-0.03em] text-ink max-lg:hidden xl:text-5xl">
                        Studiare insieme, un passo alla volta.
                    </p>
                </div>
                <div aria-hidden="true" class="recapp-desk recapp-desk-whole max-lg:hidden">
                    @foreach ([5 => 'Analisi Matematica', 2 => 'Fisica Generale', 0 => 'Reti di Telecomunicazioni'] as $tone => $course)
                        <x-recapp.course-cover :id="$tone" :name="$course">
                            <span class="block font-display text-base leading-tight font-extrabold tracking-[-.02em] text-balance">{{ $course }}</span>
                        </x-recapp.course-cover>
                    @endforeach
                </div>
                <p class="max-w-md self-end text-muted max-lg:hidden">
                    Dispense, quiz e percorsi di studio a tappe per preparare gli esami durante il semestre. Riservato al Politecnico di Bari.
                </p>
            </div>
            <div class="grid content-center p-5 sm:p-10 lg:p-12">
                @include('layouts.partials.flash')
                <h1 class="font-display text-3xl font-extrabold tracking-[-0.03em]">@yield('auth_title')</h1>
                <p class="mt-2 mb-6 text-muted">@yield('auth_description')</p>
                @yield('content')
                <div class="mt-5 flex flex-wrap gap-3 border-t border-line pt-5">
                    <x-recapp.tutorial video="showcase" label="Scopri RecApp" />
                    <x-recapp.tutorial video="access" label="Come si accede" />
                </div>
            </div>
        </div>
    </main>

    @stack('scripts')
</body>
</html>
