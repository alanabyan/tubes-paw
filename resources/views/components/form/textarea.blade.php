@props(['name', 'label', 'value' => null, 'hint' => null, 'rows' => 3])

@php($id = $attributes->get('id', $name))

<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-sm font-medium text-stone-700">{{ $label }}</label>

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        {{ $attributes->except('id')->class([
            'w-full rounded-lg border bg-white px-3 py-2 text-sm outline-none transition focus:ring-2',
            'border-stone-300 focus:border-kopi-500 focus:ring-kopi-200' => ! $errors->has($name),
            'border-red-400 focus:border-red-500 focus:ring-red-100' => $errors->has($name),
        ]) }}
        @if ($hint || $errors->has($name)) aria-describedby="{{ $id }}-desc" @endif
        @error($name) aria-invalid="true" @enderror
    >{{ old($name, $value) }}</textarea>

    @error($name)
        <p id="{{ $id }}-desc" class="text-sm text-red-600">{{ $message }}</p>
    @else
        @if ($hint)
            <p id="{{ $id }}-desc" class="text-xs text-stone-600">{{ $hint }}</p>
        @endif
    @enderror
</div>
