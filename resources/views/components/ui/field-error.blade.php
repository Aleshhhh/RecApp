@props(['name'])

@error($name)
    <p role="alert" {{ $attributes->merge(['class' => 'mt-1 text-xs font-semibold text-danger']) }}>
        {{ $message }}
    </p>
@enderror
