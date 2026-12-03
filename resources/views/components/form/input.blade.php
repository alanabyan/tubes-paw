@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'suffix' => null, 'prefix' => null])

@php($id = $attributes->get('id', $name))

<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-sm font-medium text-stone-700">{{ $label }}</label>

    <div @class([
        'flex items-stretch overflow-hidden rounded-lg border bg-white transition focus-within:ring-2',
        'border-stone-300 focus-within:border-kopi-500 focus-within:ring-kopi-200' => ! $errors->has($name),
        'border-red-400 focus-within:border-red-500 focus-within:ring-red-100' => $errors->has($name),
    ])>
        @if ($prefix)
            <span class="flex items-center bg-stone-50 px-3 text-sm text-stone-500">{{ $prefix }}</span>
        @endif
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            {{ $attributes->except('id')->class('w-full min-w-0 px-3 py-2 text-sm outline-none') }}
            @if ($hint || $errors->has($name)) aria-describedby="{{ $id }}-desc" @endif
            @error($name) aria-invalid="true" @enderror
        >
        @if ($suffix)
            <span class="flex items-center bg-stone-50 px-3 text-sm text-stone-500">{{ $suffix }}</span>
        @endif
    </div>

    @error($name)
        <p id="{{ $id }}-desc" class="text-sm text-red-600">{{ $message }}</p>
    @else
        @if ($hint)
            <p id="{{ $id }}-desc" class="text-xs text-stone-500">{{ $hint }}</p>
        @endif
    @enderror
</div>
