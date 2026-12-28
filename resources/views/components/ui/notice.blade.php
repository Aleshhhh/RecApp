@props(['tone' => 'neutral', 'icon' => null])

@php
    [$colors, $defaultIcon] = match ($tone) {
        'success' => ['border-success/35 bg-success-soft text-success', 'check'],
        'danger' => ['border-danger/35 bg-danger-soft text-danger', 'circle-alert'],
        'warning' => ['border-warning/35 bg-warning-soft text-warning', 'circle-alert'],
        default => ['border-line bg-panel text-muted', 'circle-help'],
    };
@endphp

<div {{ $attributes->merge(['role' => 'status', 'class' => "flex items-start gap-2.5 rounded-xl border px-4 py-3 text-sm font-semibold {$colors}"]) }}>
    <x-ui.icon :name="$icon ?? $defaultIcon" :size="18" class="mt-px" />
    <div class="min-w-0 flex-1 text-pretty">{{ $slot }}</div>
</div>
