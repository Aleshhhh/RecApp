@props([
    'person' => null,
    'name' => null,
    'size' => 'size-9',
])

@if (is_string($name) && trim($name) !== '')
    @php
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $initials = count($parts) >= 2
            ? mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1))
            : mb_strtoupper(mb_substr(trim($name), 0, 2));
    @endphp
    <span
        aria-label="{{ trim($name) }}"
        {{ $attributes->merge(['class' => "{$size} relative grid shrink-0 place-items-center overflow-hidden rounded-full bg-[#eeebff] text-sm font-bold text-[#4e3cc0]"]) }}
    >{{ $initials }}</span>
@elseif ($person)
    <span
        x-bind:aria-label="$store.recapp.fullName({{ $person }})"
        x-bind:class="$store.recapp.toneClass($store.recapp.avatarTone({{ $person }}))"
        {{ $attributes->merge(['class' => "{$size} relative grid shrink-0 place-items-center overflow-hidden rounded-full text-sm font-bold"]) }}
    >
        <span x-text="$store.recapp.initials({{ $person }})"></span>
        <template x-if="{{ $person }} && {{ $person }}.avatar && $store.recapp.isSafeUrl({{ $person }}.avatar)">
            <img
                x-bind:src="{{ $person }}.avatar"
                alt=""
                x-on:error="$el.hidden = true"
                class="absolute inset-0 size-full object-cover"
            >
        </template>
    </span>
@else
    <span
        aria-label="Studente RECAPP"
        {{ $attributes->merge(['class' => "{$size} relative grid shrink-0 place-items-center overflow-hidden rounded-full bg-[#eeebff] text-sm font-bold text-[#4e3cc0]"]) }}
    >R</span>
@endif
