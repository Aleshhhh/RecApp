@props([
    'searchable' => null,
    'searchPlaceholder' => 'Cerca opzione…',
    'emptyMessage' => 'Nessuna opzione trovata',
    'placeholder' => 'Seleziona…',
])

@php
    $fieldName = $attributes->get('name');
    $hasError = is_string($fieldName) && $fieldName !== '' && isset($errors) && $errors->has($fieldName);
    $customClass = trim((string) $attributes->get('class', ''));
    $isAutoWidth = (bool) preg_match('/(?:^|\s)(?:[a-z0-9-]+:)?w-auto(?:\s|$)/', $customClass);
    $hasCustomRadius = (bool) preg_match('/(?:^|\s)(?:[a-z0-9-]+:)?rounded(?:-|\s|$)/', $customClass);
    $hasCustomPy = (bool) preg_match('/(?:^|\s)(?:[a-z0-9-]+:)?py-/', $customClass);

    $wrapperClass = $isAutoWidth
        ? 'relative inline-block w-auto max-w-full align-middle'
        // Its longest option must not widen the form: on a phone the form would leave the screen.
        : 'relative block w-full contain-inline-size';

    $triggerClass = implode(' ', array_filter([
        'flex min-h-11 items-center justify-between gap-2.5 border bg-panel px-3 text-left text-sm font-medium transition-colors',
        $isAutoWidth ? 'w-auto min-w-[10.5rem] max-w-full' : 'w-full',
        $hasCustomRadius ? null : 'rounded-xl',
        $hasCustomPy ? null : 'py-2.5',
        'disabled:cursor-not-allowed disabled:opacity-60',
        $customClass,
    ]));

    $nativeFallbackClass = implode(' ', array_filter([
        'min-h-11 border bg-panel px-3 text-sm text-ink placeholder:text-muted transition-colors',
        $isAutoWidth ? 'w-auto' : 'w-full',
        $hasCustomRadius ? null : 'rounded-xl',
        $hasCustomPy ? null : 'py-2.5',
        $hasError ? 'border-danger' : 'border-input-border hover:border-ink/60',
        $customClass,
    ]));

    $searchMode = $searchable === true ? 'always' : ($searchable === false ? 'never' : 'auto');
    $selectAttributes = $attributes->except(['class']);
@endphp

<div
    x-data="recappSelect({
        searchMode: @js($searchMode),
        fallbackLabel: @js($placeholder),
        hasServerError: @js($hasError),
    })"
    class="{{ $wrapperClass }}"
    data-recapp-select
>
    <button
        type="button"
        x-ref="rsTrigger"
        x-cloak
        x-show="_rsReady"
        x-on:click.prevent="_rsToggle()"
        x-on:keydown="_rsTriggerKeydown($event)"
        x-bind:disabled="_rsDisabled"
        x-bind:aria-expanded="_rsOpen ? 'true' : 'false'"
        x-bind:aria-controls="_rsListId"
        x-bind:aria-label="_rsAriaLabel || null"
        x-bind:aria-invalid="_rsInvalid ? 'true' : null"
        role="combobox"
        aria-haspopup="listbox"
        class="{{ $triggerClass }}"
        x-bind:class="{
            'border-danger ring-2 ring-danger/15': _rsInvalid,
            'border-brand ring-2 ring-brand/15': !_rsInvalid && _rsOpen,
            'border-input-border hover:border-ink/60': !_rsInvalid && !_rsOpen,
        }"
    >
        <span
            class="min-w-0 flex-1 truncate"
            x-bind:class="_rsIsPlaceholder ? 'font-normal text-muted' : 'text-ink'"
            x-text="_rsLabel"
        ></span>
        <span
            class="inline-flex shrink-0 items-center text-muted transition-transform duration-150"
            x-bind:class="{ 'rotate-180 text-brand': _rsOpen }"
            aria-hidden="true"
        >
            <x-ui.icon name="chevron-down" :size="16" />
        </span>
    </button>

    <select
        x-ref="rsSelect"
        @if ($hasError) aria-invalid="true" @endif
        x-bind:tabindex="_rsReady ? -1 : null"
        x-bind:aria-hidden="_rsReady ? 'true' : null"
        x-bind:class="_rsReady && 'recapp-select-native'"
        class="{{ $nativeFallbackClass }}"
        {{ $selectAttributes }}
    >
        {{ $slot }}
    </select>

    <div
        x-ref="rsMenu"
        x-cloak
        x-show="_rsOpen"
        x-transition:enter="transition-[opacity,scale] ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-[0.98]"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition-[opacity,scale] ease-out duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-[0.98]"
        x-on:click="if (!$event.target.closest('input, button')) { $event.preventDefault(); $event.stopPropagation(); }"
        x-on:keydown.escape.stop.prevent="_rsClose(true)"
        class="recapp-select-menu fixed z-[80] overflow-hidden rounded-2xl border border-line bg-panel font-normal text-ink"
    >
        <template x-if="_rsShowSearch">
            <div class="border-b border-line p-2">
                <div class="relative flex items-center">
                    <span class="pointer-events-none absolute left-2.5 text-muted" aria-hidden="true">
                        <x-ui.icon name="search" :size="15" />
                    </span>
                    <input
                        x-ref="rsSearch"
                        type="text"
                        role="combobox"
                        aria-expanded="true"
                        aria-autocomplete="list"
                        x-bind:aria-controls="_rsListId"
                        x-bind:aria-activedescendant="_rsActiveId"
                        x-model="_rsQuery"
                        x-on:input="_rsOnSearchInput()"
                        x-on:keydown="_rsMenuKeydown($event)"
                        placeholder="{{ $searchPlaceholder }}"
                        aria-label="{{ $searchPlaceholder }}"
                        autocomplete="off"
                        class="min-h-10 w-full rounded-lg border border-line bg-surface py-2 pr-10 pl-8 text-sm font-normal text-ink placeholder:text-muted transition-colors focus:border-brand focus:bg-panel focus:ring-2 focus:ring-brand/15 focus:!outline-none"
                    >
                    <button
                        type="button"
                        x-show="_rsQuery !== ''"
                        x-on:click.prevent.stop="_rsClearSearch()"
                        aria-label="Cancella ricerca"
                        class="absolute right-1.5 inline-grid size-7 place-items-center rounded-md text-muted transition-colors after:absolute after:-inset-1.5 hover:bg-brand-soft hover:text-brand"
                    >
                        <x-ui.icon name="x" :size="14" />
                    </button>
                </div>
            </div>
        </template>

        <div
            x-ref="rsList"
            x-bind:id="_rsListId"
            role="listbox"
            tabindex="-1"
            x-bind:aria-activedescendant="_rsActiveId"
            x-on:keydown="_rsMenuKeydown($event)"
            x-bind:aria-label="_rsAriaLabel || 'Opzioni'"
            class="recapp-select-list max-h-64 overflow-y-auto overscroll-contain p-1.5"
        >
            <template x-for="(opt, optIdx) in _rsFilteredOptions" :key="`${opt.index}-${opt.value}`">
                <div>
                    <template x-if="opt.group && (optIdx === 0 || _rsFilteredOptions[optIdx - 1].group !== opt.group)">
                        <div
                            class="px-3 pt-2 pb-1 text-xs font-semibold text-muted"
                            x-text="opt.group"
                        ></div>
                    </template>
                    <button
                        type="button"
                        role="option"
                        x-bind:id="`${_rsListId}-${optIdx}`"
                        x-bind:data-rs-index="optIdx"
                        x-bind:disabled="opt.disabled"
                        x-bind:aria-selected="opt.value === _rsValue ? 'true' : 'false'"
                        x-on:click.prevent.stop="_rsSelect(opt)"
                        x-on:mouseenter="if (!opt.disabled) _rsActiveIndex = optIdx"
                        class="flex min-h-10 w-full items-center justify-between gap-2.5 rounded-[9px] px-3 py-2 text-left text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-45"
                        x-bind:class="{
                            'bg-brand-soft font-semibold text-brand': opt.value === _rsValue,
                            'bg-surface font-normal text-ink': opt.value !== _rsValue && _rsActiveIndex === optIdx,
                            'font-normal text-ink hover:bg-surface': opt.value !== _rsValue && _rsActiveIndex !== optIdx,
                        }"
                    >
                        <span class="min-w-0 flex-1 leading-snug" x-text="opt.label"></span>
                        <span
                            x-show="opt.value === _rsValue"
                            class="inline-flex shrink-0 items-center text-brand"
                            aria-hidden="true"
                        >
                            <x-ui.icon name="check" :size="15" :stroke-width="2.5" />
                        </span>
                    </button>
                </div>
            </template>

            <div
                x-show="_rsFilteredOptions.length === 0"
                class="px-3 py-5 text-center text-xs font-medium text-muted"
            >
                {{ $emptyMessage }}
            </div>
        </div>
    </div>
</div>
