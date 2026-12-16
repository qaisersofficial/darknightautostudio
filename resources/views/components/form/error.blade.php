@props(['name', 'errors', 'prefix'])
@if ($errors->has($name))
    <p id="{{ $name }}-error" class="field-error">
        <span class="sr-only">{{ $prefix }}</span> {{ $errors->first($name) }}
    </p>
@endif
