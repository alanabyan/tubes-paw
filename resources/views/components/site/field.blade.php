@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'multiline' => false])

{{-- Kolom isian halaman publik (desain Figma: label 14px, kolom 48px, fokus cincin 2px). Atribut lain diteruskan ke input; isi komponen (mis. tombol) tampil di ujung kolom. --}}
@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = $hasError || $hint ? $id.'-desc' : null;
@endphp

<div class="field">
    <label for="{{ $id }}" class="field__label">{{ $label }}</label>

    <div @class(['field__control', 'field__control--multiline' => $multiline, 'is-invalid' => $hasError])>
        @if ($multiline)
            <textarea
                id="{{ $id }}"
                name="{{ $name }}"
                {{ $attributes->except('id')->class('field__input') }}
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                @if ($hasError) aria-invalid="true" @endif
            >{{ old($name, $value) }}</textarea>
        @else
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="{{ $type }}"
                value="{{ old($name, $value) }}"
                {{ $attributes->except('id')->class('field__input') }}
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                @if ($hasError) aria-invalid="true" @endif
            >
        @endif

        {{ $slot }}
    </div>

    @if ($hasError)
        <p id="{{ $id }}-desc" class="field__error" role="alert">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-desc" class="field__hint">{{ $hint }}</p>
    @endif
</div>
