@props(['safe' => true])

@php
    $fieldName = $attributes->get('name');
    $hasError = is_string($fieldName) && $fieldName !== '' && isset($errors) && $errors->has($fieldName);
@endphp

<input
    @if ($safe) data-safe-input @endif
    @if ($hasError) aria-invalid="true" @endif
    {{ $attributes->merge([
        'class' => 'min-h-10 sm:min-h-9 w-full rounded-md border bg-panel px-3 py-1.5 text-sm text-ink placeholder:text-muted/70 transition-colors duration-150 ' . ($hasError ? 'border-danger' : 'border-input-border hover:border-muted/60'),
    ]) }}
>
