{{--
    What the guided tour draws over the page (resources/js/tour.js, ADR-026): the light on one element and the card that
    speaks of it. A step points at an element marked with data-tour="name". The script writes the texts.
--}}
<div
    popover="manual"
    data-tour-layer
    data-page="{{ implode('/', array_filter([request()->route()?->getName(), request()->route('tab')])) }}"
    data-user="{{ auth()->id() }}"
    @if (session('start_site_tutorial')) data-autostart @endif
    class="recapp-tour"
>
    <div data-tour-ring aria-hidden="true" class="recapp-tour-ring"><span></span></div>

    <section data-tour-card aria-label="Tutorial guidato" class="recapp-tour-card rounded-2xl border border-line bg-panel p-4 text-sm shadow-xl sm:p-5">
        <div class="-mt-2 flex items-center justify-between gap-3">
            <p data-part="count" class="font-bold text-brand tabular-nums"></p>
            <x-ui.button type="button" variant="icon" data-part="leave" aria-label="Esci dal tutorial" title="Esci dal tutorial" class="-mr-2.5">
                <x-ui.icon name="x" :size="18" />
            </x-ui.button>
        </div>
        <div aria-hidden="true" class="h-1.5 overflow-hidden rounded-full bg-line">
            <span data-part="bar" class="block h-full rounded-full bg-brand transition-[width] duration-300 ease-out"></span>
        </div>

        <div data-tour-step class="mt-4">
            <div aria-live="polite">
                <h2 data-part="title" class="font-display text-lg leading-tight font-extrabold tracking-[-.025em]"></h2>
                <p data-part="text" class="mt-1.5 text-muted"></p>
                <p data-part="action" class="mt-3 font-bold text-brand empty:hidden"></p>
            </div>
            <div data-tour-missing class="mt-4">
                <x-ui.button type="button" data-part="skip">Prosegui con il tutorial</x-ui.button>
            </div>
        </div>

        <div data-tour-asking class="mt-4">
            <h2 class="font-display text-lg leading-tight font-extrabold tracking-[-.025em]">Vuoi uscire dal tutorial?</h2>
            <p class="mt-1.5 text-muted">Lo riprendi da questo passaggio quando vuoi, con «Guida RecApp» nel menu.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <x-ui.button type="button" data-part="stay">Resta nel tutorial</x-ui.button>
                <x-ui.button type="button" variant="quiet" data-part="quit">Esci</x-ui.button>
            </div>
        </div>
    </section>
</div>
