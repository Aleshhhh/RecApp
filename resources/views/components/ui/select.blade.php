@php
    $fieldName = $attributes->get('name');
    $hasError = is_string($fieldName) && $fieldName !== '' && isset($errors) && $errors->has($fieldName);
@endphp

<select
    @if ($hasError) aria-invalid="true" @endif
    {{ $attributes->merge([
        'class' => 'recapp-select min-h-11 w-full rounded-lg border bg-panel px-3.5 py-2 text-sm text-ink transition-colors duration-150 ' . ($hasError ? 'border-danger' : 'border-input-border hover:border-line-strong'),
    ]) }}
>
    {{ $slot }}
</select>
