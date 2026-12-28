@props(['name', 'title', 'value' => null, 'required' => true])

{{-- Five radio buttons drawn as stars: keyboard and screen readers use them as such. --}}
<fieldset {{ $attributes->class('grid gap-1') }}>
    <legend class="font-bold">{{ $title }}</legend>
    <div class="recapp-star-input -ml-2 flex">
        @for ($score = 1; $score <= 5; $score++)
            <label class="relative grid size-11 cursor-pointer place-items-center rounded-xl">
                <input type="radio" name="{{ $name }}" value="{{ $score }}" @if ($required) required @endif class="absolute inset-0 size-full cursor-pointer opacity-0" @checked((int) $value === $score)>
                <x-ui.icon name="star" :size="28" :stroke-width="1.6" />
                <span class="sr-only">{{ $score }} {{ $score === 1 ? 'stella' : 'stelle' }}</span>
            </label>
        @endfor
    </div>
</fieldset>
