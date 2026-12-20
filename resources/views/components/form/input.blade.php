{{-- A text field with its label, hint and error, linked for screen readers. --}}
@props(['name', 'label', 'errors', 'prefix', 'old' => [], 'hint' => '', 'type' => 'text', 'form' => 'booking'])
@php
    $describedBy = trim(($hint !== '' ? $name.'-hint ' : '').($errors->has($name) ? $name.'-error' : ''));
    $value = $old[$name] ?? '';
@endphp
<div @class(['field', 'field-invalid' => $errors->has($name)])>
    <label class="field-label" for="{{ $form }}-{{ $name }}">{{ $label }}</label>
    @if ($hint !== '')
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint }}</p>
    @endif
    <x-form.error :name="$name" :errors="$errors" :prefix="$prefix" />
    @if ($type === 'textarea')
        <textarea id="{{ $form }}-{{ $name }}" name="{{ $name }}" rows="5"
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($errors->has($name)) aria-invalid="true" @endif
            {{ $attributes->merge(['class' => 'field-input']) }}>{{ is_string($value) ? $value : '' }}</textarea>
    @else
        <input id="{{ $form }}-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ is_string($value) ? $value : '' }}"
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($errors->has($name)) aria-invalid="true" @endif
            {{ $attributes->merge(['class' => 'field-input']) }}>
    @endif
</div>
