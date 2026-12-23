<textarea
    data-safe-input
    {{ $attributes->merge(['class' => 'min-h-11 w-full rounded-xl border border-line bg-white px-3 py-2.5 text-sm text-ink placeholder:text-muted']) }}
>{{ $slot }}</textarea>
