@props([
    'label' => 'Password',
    'name' => 'password',
    'model' => null,
    'minLength' => null,
    'required' => true,
])

<div class="relative" x-data="{ show: false }">
    <x-ui.label :title="$label">
        <input
            :type="show ? 'text' : 'password'"
            name="{{ $name }}"
            autocomplete="{{ $minLength ? 'new-password' : 'current-password' }}"
            @if ($required) required @endif
            @if ($minLength) minlength="{{ $minLength }}" @endif
            @if ($model) x-model="{{ $model }}" @endif
            class="min-h-11 w-full rounded-xl border border-line bg-white px-3 py-2.5 pr-12 text-sm text-ink placeholder:text-muted"
        >
    </x-ui.label>
    <button
        type="button"
        class="inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-[#eeeff8] hover:text-brand absolute right-0 bottom-0"
        :aria-label="show ? 'Nascondi password' : 'Mostra password'"
        :aria-pressed="show.toString()"
        x-on:click="show = !show"
    >
        <span x-show="show" x-cloak><x-ui.icon name="eye-off" :size="17" /></span>
        <span x-show="!show"><x-ui.icon name="eye" :size="17" /></span>
    </button>
</div>
