@props(['name', 'label', 'options', 'value' => null, 'placeholder' => 'Pilih…'])

{{-- $options: array value => label --}}
@php($id = $attributes->get('id', $name))
@php($selected = (string) old($name, $value instanceof BackedEnum ? $value->value : $value))

<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-sm font-medium text-stone-700">{{ $label }}</label>

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        {{ $attributes->except('id')->class([
            'rounded-lg border bg-white px-3 py-2 text-sm outline-none transition focus:ring-2',
            'border-stone-300 focus:border-kopi-500 focus:ring-kopi-200' => ! $errors->has($name),
            'border-red-400 focus:border-red-500 focus:ring-red-100' => $errors->has($name),
        ]) }}
        @error($name) aria-invalid="true" aria-describedby="{{ $id }}-desc" @enderror
    >
        <option value="" disabled @selected($selected === '')>{{ $placeholder }}</option>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @error($name)
        <p id="{{ $id }}-desc" class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
