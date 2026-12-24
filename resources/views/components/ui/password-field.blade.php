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
            class="min-h-11 w-full rounded-lg border bg-panel px-3.5 py-2 pr-12 text-sm text-ink placeholder:text-muted/80 transition-colors duration-150 {{ $hasError ? 'border-danger' : 'border-input-border hover:border-line-strong' }}"
        >
    </x-ui.label>
    <button
        type="button"
        class="absolute right-0 bottom-0 inline-grid min-h-11 min-w-11 place-items-center rounded-lg text-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
        :aria-label="show ? 'Nascondi password' : 'Mostra password'"
        :aria-pressed="show.toString()"
        x-on:click="show = !show"
    >
        <span x-show="show" x-cloak><x-ui.icon name="eye-off" :size="17" /></span>
        <span x-show="!show"><x-ui.icon name="eye" :size="17" /></span>
    </button>
</div>
