{{-- The icon follows <html>, not Alpine: it is already the right one before any script runs. --}}
<x-ui.button
    type="button"
    variant="icon"
    ::aria-label="$store.recapp.darkMode ? 'Attiva tema chiaro' : 'Attiva tema scuro di studio'"
    ::aria-pressed="$store.recapp.darkMode.toString()"
    ::title="$store.recapp.darkMode ? 'Tema chiaro' : 'Tema scuro di studio'"
    x-on:click="$store.recapp.toggleDarkMode()"
>
    <span class="recapp-swap" data-swap="theme">
        <x-ui.icon name="moon" :size="19" />
        <x-ui.icon name="sun" :size="19" />
    </span>
</x-ui.button>
