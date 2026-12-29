@props(['action', 'inUse' => 0, 'reset' => null, 'submit' => 'Filtra'])

{{--
    The filters of a list; the class sets the columns from md up. On phones only the search stays in view: the other
    fields open from "Filtri", which says how many are in use.
--}}
<x-ui.panel class="p-4">
    <form
        method="GET"
        action="{{ $action }}"
        x-data="{ filtersOpen: false }"
        {{ $attributes->class('grid items-end gap-3 max-md:grid-cols-[minmax(0,1fr)_auto]') }}
    >
        {{ $search }}
        <x-ui.button type="submit" variant="primary" class="md:hidden">
            <x-ui.icon name="search" :size="18" />
            <span class="sr-only">Cerca</span>
        </x-ui.button>

        <div class="col-span-full flex flex-wrap gap-2 md:hidden">
            <x-ui.button type="button" variant="secondary" x-on:click="filtersOpen = ! filtersOpen" ::aria-expanded="filtersOpen.toString()">
                Filtri
                @if ($inUse > 0)
                    <x-ui.pill class="ml-0.5 tabular-nums">{{ $inUse }}</x-ui.pill>
                @endif
                <x-ui.icon name="chevron-down" :size="16" class="transition-[rotate] duration-160 ease-out" ::class="filtersOpen && 'rotate-180'" />
            </x-ui.button>
            @if ($reset !== null)
                <x-ui.button variant="subtle" :href="$reset">Azzera filtri</x-ui.button>
            @endif
        </div>

        <div class="contents max-md:hidden max-md:*:col-span-full" :class="{ 'max-md:hidden': ! filtersOpen }">
            {{ $slot }}
            <div @class(['flex flex-wrap gap-2', 'md:max-xl:col-span-full' => isset($extra)])>
                <x-ui.button type="submit" variant="primary">{{ $submit }}</x-ui.button>
                {{ $extra ?? '' }}
                @if ($reset !== null)
                    <x-ui.button variant="subtle" :href="$reset" class="max-md:hidden">Azzera filtri</x-ui.button>
                @endif
            </div>
            {{ $more ?? '' }}
        </div>
    </form>
</x-ui.panel>
