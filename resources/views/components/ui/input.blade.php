@props(['safe' => true])

@php
    $fieldName = $attributes->get('name');
    $hasError = is_string($fieldName) && $fieldName !== '' && isset($errors) && $errors->has($fieldName);
@endphp

<input
    @if ($safe) data-safe-input @endif
    @if ($hasError) aria-invalid="true" @endif
    {{ $attributes->merge([
        'class' => 'min-h-11 w-full rounded-lg border bg-panel px-3.5 py-2 text-sm text-ink placeholder:text-muted/80 transition-colors duration-150 ' . ($hasError ? 'border-danger' : 'border-input-border hover:border-line-strong'),
    ]) }}
>
