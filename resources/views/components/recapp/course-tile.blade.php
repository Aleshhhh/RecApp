@props(['id', 'name'])

{{-- The notebook of a course, as small as an icon. The name of the course is always written next to it. --}}
<span aria-hidden="true" {{ $attributes->class(['recapp-cover-tile inline-grid shrink-0 place-items-center', 'recapp-tone-'.\App\Support\CourseCover::tone((int) $id)]) }}>
    <x-recapp.course-motif :motif="\App\Support\CourseCover::motif($name)" />
</span>
