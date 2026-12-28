<!DOCTYPE html>
<html lang="it"@if (request()->cookie('recapp_theme') === 'dark') data-theme="dark"@endif{{ request()->cookie('recapp_compact') === '1' ? ' data-compact' : '' }}>
<head>
    @include('layouts.partials.head')
</head>
<body class="min-h-dvh bg-surface font-sans text-sm text-ink antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-brand focus:px-4 focus:py-2 focus:font-bold focus:text-white focus:shadow-lg">
        Salta al contenuto principale
    </a>

    <div class="min-h-dvh lg:grid lg:grid-cols-[238px_minmax(0,1fr)] lg:compact:grid-cols-[76px_minmax(0,1fr)]">
        <aside class="sticky top-0 hidden h-dvh flex-col border-r border-line bg-panel lg:flex" aria-label="Navigazione principale">
            <x-recapp.sidebar />
        </aside>

        <dialog
            data-drawer
            x-data
            x-effect="if ($store.recapp.mobileOpen) { if (!$el.open) $el.showModal(); } else { if ($el.open) $el.close(); }"
            x-on:cancel.prevent="$store.recapp.mobileOpen = false"
            x-on:click="if ($event.target === $el) { $store.recapp.mobileOpen = false; }"
            aria-label="Navigazione principale mobile"
            class="m-0 h-dvh max-h-dvh w-[min(86vw,300px)] overflow-y-auto border-r border-line bg-panel p-0 text-ink shadow-xl backdrop:bg-black/50 lg:hidden"
        >
            <aside class="flex min-h-full flex-col" aria-label="Navigazione mobile">
                <x-recapp.sidebar :mobile="true" />
            </aside>
        </dialog>

        <div class="flex min-w-0 flex-col max-md:pb-[calc(3.5rem+1px+env(safe-area-inset-bottom))]">
            <x-recapp.topbar />

            {{-- drafts.js: whose texts to keep, and which form has just arrived. --}}
            <main id="main-content" data-user="{{ auth()->id() }}" @if (session('taken_form')) data-taken="{{ session('taken_form') }}" @endif @if (request()->routeIs(...\App\Http\Middleware\SanitizeHtmlInput::VERBATIM_ROUTES)) data-verbatim @endif class="mx-auto w-full max-w-[1530px] flex-1 px-4 py-6 sm:px-7 lg:px-8 lg:py-7">
                @include('layouts.partials.flash')

                @yield('content')
            </main>

            @include('layouts.partials.footer')
        </div>
    </div>

    <x-recapp.tab-bar />
    <x-recapp.global-modals />
    <template data-draft-note>
        <x-ui.notice class="recapp-enter col-span-full">
            Ecco quello che avevi iniziato: non è ancora stato inviato.
            <span data-draft-file>Se avevi scelto un file, sceglilo di nuovo.</span>
            <button type="button" class="relative font-bold text-brand underline after:absolute after:-inset-x-2 after:-inset-y-3">Ricomincia da capo</button>
        </x-ui.notice>
    </template>
    @auth
        <x-recapp.onboarding-dialog />
    @endauth

    @stack('scripts')
</body>
</html>
