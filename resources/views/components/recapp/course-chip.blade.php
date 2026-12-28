@props(['course'])

{{-- Same colour as the notebook of the course: a list with many courses can be read at a glance. --}}
<span {{ $attributes->class([
    'inline-flex max-w-full items-center rounded-l-[3px] rounded-r-full border-l-4 border-(--cover) bg-(--cover-soft) py-1 pr-2.5 pl-2 text-xs font-bold text-(--cover-ink)',
    'recapp-tone-'.\App\Support\CourseCover::tone((int) ($course?->id ?? 0)),
]) }}>{{ $course?->name ?? 'Insegnamento' }}</span>
