@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'required' => false,
    'full' => false,
    'rows' => 3,
])

@php
    $id = $attributes->get('id') ?? str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id . '-hint ' : '') . ($hasError ? $id . '-error' : ''));
@endphp

<div @class(['field', 'field--full' => $full])>
    @if ($label)
        <label class="field__label" for="{{ $id }}">
            {{ $label }}@if ($required)<span class="field__req" aria-hidden="true">*</span>@endif
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @class(['form-control', 'is-invalid' => $hasError])
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except(['id']) }}>{{ old($name, $value) }}</textarea>
    @else
        <input
            id="{{ $id }}"
            type="{{ $type }}"
            name="{{ $name }}"
            @if ($type !== 'password' && $type !== 'file') value="{{ old($name, $value) }}" @endif
            @class(['form-control', 'is-invalid' => $hasError])
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($required) required @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except(['id']) }}>
    @endif

    @if ($hint)
        <p class="field__hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif

    @if ($hasError)
        <p class="field__error" id="{{ $id }}-error">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ $errors->first($name) }}</span>
        </p>
    @endif
</div>
