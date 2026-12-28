@props(['format'])

{{-- A sheet of paper with a folded corner: the colour is the format of the file. --}}
<span {{ $attributes->class(['recapp-sheet inline-grid shrink-0 items-end', "recapp-sheet-{$format?->value}"]) }}><span>{{ mb_strtoupper($format->value ?? 'file') }}</span></span>
