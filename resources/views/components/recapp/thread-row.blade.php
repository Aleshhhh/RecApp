@props(['thread', 'showCourse' => true])

@php
    $repliesCount = (int) ($thread->getAttribute('replies_count') ?? 0);
    $isSolved = $thread->correctReply !== null;
    $boxTone = match (true) {
        $isSolved => 'bg-success-soft text-success',
        $repliesCount === 0 => 'bg-warning-soft text-warning',
        default => 'bg-surface text-muted',
    };
@endphp

{{-- One discussion in a list: the box on the left says at a glance if somebody has already answered. --}}
<li class="relative flex items-start gap-4 p-4 transition-colors hover:bg-surface/70 sm:px-5">
    <p class="grid w-[74px] shrink-0 justify-items-center rounded-xl py-2.5 text-xs leading-tight font-semibold tabular-nums max-sm:w-14 {{ $boxTone }}">
        <strong class="flex items-center gap-1 font-display text-lg leading-none font-extrabold">
            @if ($isSolved)
                <x-ui.icon name="check" :size="15" :stroke-width="3" />
            @endif
            {{ $repliesCount }}
        </strong>
        <span class="mt-1 max-sm:text-[11px]">{{ $repliesCount === 1 ? 'risposta' : 'risposte' }}</span>
    </p>

    <div class="min-w-0 flex-1">
        <h3 class="font-display text-base leading-snug font-extrabold tracking-[-.015em] text-ink text-pretty">
            <a href="{{ route('community.show', $thread) }}" class="after:absolute after:inset-0 hover:text-brand focus-visible:outline-none focus-visible:after:rounded-2xl focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-brand">{{ $thread->title }}</a>
        </h3>
        <p class="mt-1 line-clamp-2 max-w-[75ch] text-pretty text-muted">{{ \Illuminate\Support\Str::limit($thread->body, 180) }}</p>

        <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1.5 text-xs text-muted">
            @if ($showCourse)
                <x-recapp.course-chip :course="$thread->course" />
            @endif
            <x-recapp.thread-status :$thread :show-open="false" />
            @foreach ($thread->relationLoaded('tags') ? $thread->tags : [] as $tag)
                <span class="font-semibold">#{{ $tag->name }}</span>
            @endforeach
            @if ($thread->stored_file_id !== null)
                <span class="inline-flex items-center gap-1 font-semibold"><x-ui.icon name="paperclip" :size="13" /> Allegato</span>
            @endif
        </div>

        <p class="mt-2 text-xs text-muted tabular-nums">
            <x-ui.avatar :name="$thread->author?->name ?? 'Utente eliminato'" size="size-5 text-[9px]" class="mr-1 !inline-grid align-middle" aria-hidden="true" />
            {{ $thread->author?->name ?? 'Utente eliminato' }},
            <time datetime="{{ $thread->created_at?->toIso8601String() }}" title="{{ $thread->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}">{{ $thread->created_at?->diffForHumans() }}</time>,
            {{ $thread->views_count }} {{ $thread->views_count === 1 ? 'visualizzazione' : 'visualizzazioni' }}
        </p>
    </div>
</li>
