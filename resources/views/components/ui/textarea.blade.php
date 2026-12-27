@php
    $fieldName = $attributes->get('name');
    $hasError = is_string($fieldName) && $fieldName !== '' && isset($errors) && $errors->has($fieldName);
@endphp

<textarea
    data-safe-input
    @if ($hasError) aria-invalid="true" @endif
    {{ $attributes->merge([
        'class' => 'min-h-11 w-full rounded-xl border bg-panel px-3 py-2.5 text-sm text-ink placeholder:text-muted transition-colors ' . ($hasError ? 'border-danger' : 'border-input-border hover:border-ink/60'),
    ]) }}
>{{ $slot }}</textarea>
