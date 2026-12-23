@props([
    'placeholder' => 'Cerca…',
    'model' => null,
])

<label class="relative block min-w-0">
    <span class="sr-only">{{ $placeholder }}</span>
    <x-ui.icon name="search" :size="17" class="pointer-events-none absolute top-3.5 left-3 text-muted" />
    <input
        type="search"
        data-safe-input
        placeholder="{{ $placeholder }}"
        @if ($model) x-model="{{ $model }}" @endif
        {{ $attributes->merge(['class' => 'min-h-11 w-full rounded-xl border border-line bg-white py-2.5 pr-3 pl-9 text-sm text-ink placeholder:text-muted']) }}
    >
</label>
