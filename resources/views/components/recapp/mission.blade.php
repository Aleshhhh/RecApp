@props(['mission'])

{{-- One of the missions of the day: an empty circle until it is done. --}}
<li {{ $attributes->class('flex items-start gap-3') }}>
    <span class="mt-px grid size-6 shrink-0 place-items-center rounded-full {{ $mission['completed'] ? 'bg-success-soft text-success' : 'border-2 border-line' }}">
        @if ($mission['completed'])
            <x-ui.icon name="check" :size="14" :stroke-width="3" />
        @endif
    </span>
    <div class="min-w-0 flex-1">
        <p class="flex items-baseline justify-between gap-3">
            <span class="font-bold">{{ $mission['title'] }}</span>
            <span class="shrink-0 text-xs font-semibold tabular-nums {{ $mission['completed'] ? 'text-success' : 'text-muted' }}">
                {{ $mission['completed'] ? 'Completata' : '+'.$mission['reward_points'].' punti' }}
            </span>
        </p>
        <p class="mt-0.5 text-xs text-pretty text-muted">{{ $mission['description'] }}</p>
        @if ($mission['target_count'] > 1 && ! $mission['completed'])
            <p class="mt-1 text-xs font-semibold text-muted tabular-nums">{{ $mission['progress_count'] }} di {{ $mission['target_count'] }}</p>
        @endif
    </div>
</li>
