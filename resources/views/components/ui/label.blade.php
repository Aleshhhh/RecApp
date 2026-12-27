@props(['title'])

<label {{ $attributes->merge(['class' => 'grid gap-1.5']) }}>
    <span class="font-bold">{{ $title }}</span>
    {{ $slot }}
</label>
