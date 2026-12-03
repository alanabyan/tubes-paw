@props(['name', 'label', 'checked' => false, 'hint' => null])

<label class="flex items-start gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input
        type="checkbox"
        name="{{ $name }}"
        value="1"
        {{ $attributes->class('mt-0.5 size-4 rounded border-stone-300 accent-kopi-700') }}
        @checked(old($name, $checked))
    >
    <span class="flex flex-col">
        <span class="text-sm font-medium text-stone-700">{{ $label }}</span>
        @if ($hint)
            <span class="text-xs text-stone-500">{{ $hint }}</span>
        @endif
    </span>
</label>
