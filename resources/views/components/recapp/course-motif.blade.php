@props(['motif'])

{{-- Drawn on a 48x48 box, along the lines of a squared notebook page. "fine" is the thinner pen. --}}
<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->class('recapp-motif') }}>
    @switch($motif)
        @case('curve')
            <path d="M8 4v36h36" /><path d="M8 36c8 0 10-24 18-24s10 24 18 24" /><path class="fine" d="M20 40V17.3M24 40V12.6M28 40V12.6M32 40V17.3" />
            @break
        @case('wave')
            <path class="fine" d="M4 24h40" /><path class="fine" stroke-dasharray="2 2.5" d="M4 12h40M4 36h40" /><path d="M4 24c3-16 7-16 10 0s7 16 10 0 7-16 10 0 7 16 10 0" />
            @break
        @case('circuit')
            <path d="M10 20V10h6l2-4 4 8 4-8 4 8 2-4h8v10M34 20h12M34 25h12M40 25v15H10v-8" /><circle cx="10" cy="26" r="6" /><path class="fine" d="M10 29v-6m-2 2 2-2 2 2" />
            @break
        @case('tree')
            <path class="fine" d="M24 9 12 24M24 9l12 15M12 24 6 39M12 24l6 15M36 24l-6 15M36 24l6 15" /><g fill="currentColor" stroke="none"><circle cx="24" cy="9" r="4" /><circle cx="12" cy="24" r="3.5" /><circle cx="36" cy="24" r="3.5" /><circle cx="6" cy="39" r="3" /><circle cx="18" cy="39" r="3" /><circle cx="30" cy="39" r="3" /><circle cx="42" cy="39" r="3" /></g>
            @break
        @case('network')
            <path class="fine" d="m10 12 16-5 14 9-4 21-18 4L7 28zM24 23 10 12M24 23l16-7M24 23 18 41M24 23l12 14" /><g fill="currentColor" stroke="none"><circle cx="10" cy="12" r="3" /><circle cx="26" cy="7" r="2.5" /><circle cx="40" cy="16" r="3" /><circle cx="36" cy="37" r="3" /><circle cx="18" cy="41" r="2.5" /><circle cx="7" cy="28" r="2.5" /><circle cx="24" cy="23" r="4" /></g>
            @break
        @case('loop')
            <circle cx="12" cy="18" r="4" /><path d="M2 18h6M16 18h6M36 18h10m-3-3 3 3-3 3M41 18v20H12V22m-2.5 2.5L12 22l2.5 2.5" /><rect x="22" y="10" width="14" height="16" rx="1" /><path class="fine" d="M10.5 18h3M12 16.5v3M26 22c2-8 4-8 6-8" />
            @break
        @case('truss')
            <path d="M4 34 14 18l10 16 10-16 10 16zM14 18h20" /><path class="fine" d="m4 34-3 6h6zM41 40h6M14 4v9m-2-2 2 2 2-2M34 4v9m-2-2 2 2 2-2" /><circle class="fine" cx="44" cy="37" r="2.5" /><g fill="currentColor" stroke="none"><circle cx="4" cy="34" r="1.8" /><circle cx="14" cy="18" r="1.8" /><circle cx="24" cy="34" r="1.8" /><circle cx="34" cy="18" r="1.8" /><circle cx="44" cy="34" r="1.8" /></g>
            @break
        @case('gear')
            <circle cx="19" cy="28" r="10" /><circle cx="19" cy="28" r="3" /><path d="m31 28 3 0M27.5 36.5l2.1 2.1M19 40v3M10.5 36.5l-2.1 2.1M7 28H4M10.5 19.5l-2.1-2.1M19 16v-3M27.5 19.5l2.1-2.1" stroke-width="4.5" stroke-linecap="butt" /><circle cx="38" cy="11" r="5" /><circle class="fine" cx="38" cy="11" r="1.5" /><path d="M43.5 11h2M40.8 15.8l1 1.7M35.2 15.8l-1 1.7M32.5 11h-2M35.2 6.2l-1-1.7M40.8 6.2l1-1.7" stroke-width="3" stroke-linecap="butt" />
            @break
        @case('molecule')
            <path d="m24 8 13 7.5v15L24 38l-13-7.5v-15zM24 38v5M37 15.5l5-3M11 15.5l-5-3" /><path class="fine" d="m24 12.5 9 5.2M33 28.3l-9 5.2M15 28.3V17.7" /><g fill="currentColor" stroke="none"><circle cx="24" cy="45" r="2" /><circle cx="44" cy="11.5" r="2" /><circle cx="4" cy="11.5" r="2" /></g>
            @break
        @case('contour')
            <path d="M5 26C3 13 16 3 28 5s19 13 15 25-17 15-25 11S7 37 5 26z" /><path d="M12 25c-1-9 7-14 15-13s13 9 10 16-11 10-16 7-8-4-9-10z" /><path class="fine" d="M19 23c0-4 4-6 8-5s6 5 4 8-6 5-9 3-3-3-3-6z" /><path fill="currentColor" stroke="none" d="m25 20.5 2 3.5h-4z" />
            @break
        @case('solid')
            <path d="m27 6 15 8.5v17L27 40l-15-8.5v-17zM12 14.5 27 23l15-8.5M27 23v17" /><path class="fine" d="M5 14.5v17M3 14.5h4M3 31.5h4" /><ellipse class="fine" cx="27" cy="14.5" rx="6" ry="3.4" />
            @break
        @case('bars')
            <path d="M5 42h38M9 42V32h6v10M20 42V25h6v17M31 42V18h6v24" /><path class="fine" d="M7 24 17 15l8 3L41 6m-6 0h6v6" />
            @break
        @case('gauge')
            <path d="M5 34a19 19 0 0 1 38 0M24 34l8.5-9.5" /><path class="fine" d="M5 34h4M7.5 24.5l3.5 2M14.5 17.5l2 3.5M24 15v4M33.5 17.5l-2 3.5M40.5 24.5l-3.5 2M43 34h-4M14 41h20" /><circle fill="currentColor" stroke="none" cx="24" cy="34" r="2.5" />
            @break
        @case('film')
            <rect x="4" y="9" width="40" height="30" rx="2" /><path class="fine" d="M4 15h40M4 33h40M11 9v6M18 9v6M24 9v6M30 9v6M37 9v6M11 33v6M18 33v6M24 33v6M30 33v6M37 33v6" /><path fill="currentColor" stroke="none" d="m21 19.5 8 4.5-8 4.5z" />
            @break
        @case('letters')
            <path class="fine" d="M3 36h42M3 12h42" /><path class="fine" stroke-dasharray="2 2.5" d="M3 22h42" /><path d="m7 36 9-24 9 24M10.5 27h11M40.5 23v13" /><circle cx="34" cy="29.5" r="6.5" />
            @break
        @case('cycle')
            <path d="M6 4v38h38" /><path d="M13 9c4 4 9 5 15 5 2 9 6 15 13 18-7 0-12-1-16-4C19 24 15 18 13 9z" /><g fill="currentColor" stroke="none"><circle cx="13" cy="9" r="2" /><circle cx="28" cy="14" r="2" /><circle cx="41" cy="32" r="2" /><circle cx="25" cy="28" r="2" /></g>
            @break
        @case('incline')
            <path d="M4 40 42 14v26zM18.9 29.8 27.1 24.2 22 16.8 13.8 22.4z" /><path class="fine" d="M20.5 23.3v13m-2-2 2 2 2-2M20.5 23.3 12 11m.3 3L12 11l2.8.9M14 40c0-2.5-.7-4.7-2-6.5" />
            @break
        @case('chip')
            <rect x="13" y="13" width="22" height="22" rx="2" /><rect class="fine" x="19" y="19" width="10" height="10" rx="1" /><path d="M18 13V5M24 13V5M30 13V5M18 43v-8M24 43v-8M30 43v-8M13 18H5M13 24H5M13 30H5M43 18h-8M43 24h-8M43 30h-8" />
            @break
        @case('cylinder')
            <ellipse cx="24" cy="10" rx="15" ry="5" /><path d="M9 10v28c0 2.8 6.7 5 15 5s15-2.2 15-5V10" /><path class="fine" d="M9 19.3c0 2.8 6.7 5 15 5s15-2.2 15-5M9 28.7c0 2.8 6.7 5 15 5s15-2.2 15-5" />
            @break
        @case('uml')
            <rect x="4" y="5" width="18" height="15" rx="1" /><rect x="26" y="28" width="18" height="15" rx="1" /><path d="M4 11h18M26 34h18M13 28v8h13" /><path fill="currentColor" stroke="none" d="m13 20-2.5 4 2.5 4 2.5-4z" /><path class="fine" d="M8 15.5h8M30 38.5h8" />
            @break
        @case('neurons')
            <path class="fine" d="M8 10 24 6M8 10l16 12M8 10l16 28M8 24 24 6M8 24l16-2M8 24l16 14M8 38 24 6M8 38l16-16M8 38h16M24 6l16 18M24 22l16 2M24 38l16-14" /><g fill="currentColor" stroke="none"><circle cx="8" cy="10" r="3" /><circle cx="8" cy="24" r="3" /><circle cx="8" cy="38" r="3" /><circle cx="24" cy="6" r="3" /><circle cx="24" cy="22" r="3" /><circle cx="24" cy="38" r="3" /><circle cx="40" cy="24" r="4" /></g>
            @break
        @case('airfoil')
            <path d="M5 26c4-10 20-13 38 3-14 4-34 6-38-3z" /><path class="fine" d="M2 16c12-9 28-8 44 3M2 8c14-7 30-6 44 3M2 36c14 5 30 3 44-1M2 43c14 3 30 2 44-1" />
            @break
        @case('scales')
            <path d="M24 6v35M15 42h18M9 13h30M3 27h12a6 6 0 0 1-12 0zM33 27h12a6 6 0 0 1-12 0z" /><path class="fine" d="M9 13 4 27M9 13l5 14M39 13l-5 14M39 13l5 14" />
            @break
        @case('arcs')
            <circle cx="17" cy="24" r="13" /><circle cx="31" cy="24" r="13" /><path class="fine" d="M2 24h44" /><path class="fine" stroke-dasharray="2 2.5" d="M24 4v40" />
            @break
    @endswitch
</svg>
