@props(['items', 'cell' => ''])

{{-- Numbers side by side: each one has a label and a fact that gives it a meaning. --}}
<div {{ $attributes->class('grid gap-px overflow-hidden rounded-2xl border border-line bg-line') }}>
    @foreach ($items as $item)
        <{{ isset($item['url']) ? 'a' : 'div' }}
            @isset($item['url']) href="{{ $item['url'] }}" @endisset
            class="group min-w-0 bg-panel px-5 py-4 {{ isset($item['url']) ? 'transition-colors hover:bg-surface' : '' }} {{ $cell }}"
        >
            <span class="block text-muted {{ isset($item['url']) ? 'group-hover:text-brand' : '' }}">{{ $item['label'] }}</span>
            <span class="mt-0.5 block font-display text-2xl leading-tight font-extrabold tracking-[-.03em] {{ $item['tone'] ?? '' }}">{{ $item['value'] }}</span>
            @isset($item['progress'])
                <x-ui.progress-bar :value="$item['progress']" :label="$item['label']" class="mt-2 mb-1.5" />
            @endisset
            <span class="mt-0.5 block text-xs text-muted tabular-nums">{{ $item['note'] }}</span>
        </{{ isset($item['url']) ? 'a' : 'div' }}>
    @endforeach
</div>
