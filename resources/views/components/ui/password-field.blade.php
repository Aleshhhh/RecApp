@props([
    'label' => 'Password',
    'name' => 'password',
    'model' => null,
    'minLength' => null,
    'required' => true,
    'requiredExpr' => null,
    'omitName' => false,
])

@php
    $hasError = ! $omitName && is_string($name) && $name !== '' && isset($errors) && $errors->has($name);
@endphp

<div class="relative" x-data="{ show: false }">
    <x-ui.label :title="$label">
        <input
            :type="show ? 'text' : 'password'"
            @if (! $omitName) name="{{ $name }}" @endif
            autocomplete="{{ $minLength ? 'new-password' : 'current-password' }}"
            @if ($requiredExpr) :required="{{ $requiredExpr }}" @elseif ($required) required @endif
            @if ($minLength) minlength="{{ $minLength }}" @endif
            @if ($model) x-model="{{ $model }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            class="min-h-10 sm:min-h-9 w-full rounded-md border bg-panel px-3 py-1.5 pr-10 text-sm text-ink placeholder:text-muted/70 transition-colors duration-150 {{ $hasError ? 'border-danger' : 'border-input-border hover:border-muted/60' }}"
        >
    </x-ui.label>
    <button
        type="button"
        class="absolute right-0 bottom-0 inline-grid min-h-10 min-w-10 sm:min-h-9 sm:min-w-9 place-items-center rounded-md text-muted transition-colors duration-150 hover:text-ink"
        :aria-label="show ? 'Nascondi password' : 'Mostra password'"
        :aria-pressed="show.toString()"
        x-on:click="show = !show"
    >
        <span x-show="show" x-cloak><x-ui.icon name="eye-off" :size="16" /></span>
        <span x-show="!show"><x-ui.icon name="eye" :size="16" /></span>
    </button>
</div>
