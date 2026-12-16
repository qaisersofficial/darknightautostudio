{{-- A group of radio buttons in a fieldset, with its error. --}}
@props(['name', 'legend', 'options', 'errors', 'prefix', 'old' => [], 'hint' => ''])
@php
    $describedBy = trim(($hint !== '' ? $name.'-hint ' : '').($errors->has($name) ? $name.'-error' : ''));
    $chosen = $old[$name] ?? null;
@endphp
<fieldset @class(['field', 'field-invalid' => $errors->has($name)])
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
    <legend class="field-label">{{ $legend }}</legend>
    @if ($hint !== '')
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint }}</p>
    @endif
    <x-form.error :name="$name" :errors="$errors" :prefix="$prefix" />
    <div class="mt-1 grid gap-1 sm:grid-cols-2">
        @foreach ($options as $value => $text)
            <label class="choice" for="booking-{{ $name }}-{{ $value }}">
                <input id="booking-{{ $name }}-{{ $value }}" type="radio" name="{{ $name }}" value="{{ $value }}" @checked($chosen === $value)>
                <span>{{ $text }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
