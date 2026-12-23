@props(['title'])

<label {{ $attributes->merge(['class' => 'grid gap-1.5 font-bold']) }}>
    <span>{{ $title }}</span>
    {{ $slot }}
</label>
