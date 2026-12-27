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
            class="min-h-11 w-full rounded-xl border bg-panel px-3 py-2.5 pr-12 text-sm text-ink placeholder:text-muted transition-colors {{ $hasError ? 'border-danger' : 'border-input-border hover:border-ink/60' }}"
        >
    </x-ui.label>
    <button
        type="button"
        class="inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-brand-soft hover:text-brand absolute right-0 bottom-0"
        :aria-label="show ? 'Nascondi password' : 'Mostra password'"
        :aria-pressed="show.toString()"
        x-on:click="show = !show"
    >
        <span x-show="show" x-cloak><x-ui.icon name="eye-off" :size="17" /></span>
        <span x-show="!show"><x-ui.icon name="eye" :size="17" /></span>
    </button>
</div>
