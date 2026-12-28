@props(['id', 'name'])

{{-- The notebook of a course. The slot is what is written on its label. --}}
<div {{ $attributes->class(['recapp-cover', 'recapp-tone-'.\App\Support\CourseCover::tone((int) $id)]) }}>
    <x-recapp.course-motif :motif="\App\Support\CourseCover::motif($name)" />
    <div class="recapp-cover-label">{{ $slot }}</div>
</div>
