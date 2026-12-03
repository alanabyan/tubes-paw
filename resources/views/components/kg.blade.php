@props(['value'])

{{-- Format berat: 1.200 kg / 12,5 kg --}}
<span {{ $attributes->class('tabular-nums') }}>{{ Illuminate\Support\Number::format((float) $value, maxPrecision: 2, locale: 'id') }} kg</span>
