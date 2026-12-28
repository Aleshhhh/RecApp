@props(['safe' => true])

@php
    $fieldName = $attributes->get('name');
    $hasError = is_string($fieldName) && $fieldName !== '' && isset($errors) && $errors->has($fieldName);
@endphp

<input
    @if ($safe) data-safe-input @endif
    @if ($hasError) aria-invalid="true" @endif
    {{ $attributes->merge([
        'class' => 'min-h-11 w-full rounded-xl border bg-panel px-3 text-sm text-ink placeholder:text-muted transition-colors '
            . ($attributes->get('type') === 'file'
                ? '!pl-1.5 py-1.5 file:mr-3 file:min-h-8 file:cursor-pointer file:rounded-md file:border-0 file:bg-brand-soft file:px-3 file:font-bold file:text-brand-ink '
                : 'py-2.5 ')
            . ($hasError ? 'border-danger' : 'border-input-border hover:border-ink/60'),
    ]) }}
>
