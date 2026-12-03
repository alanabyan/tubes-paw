@props(['value'])

{{-- Format uang: Rp 1.234.567 --}}
<span {{ $attributes->class('tabular-nums') }}>{{ Illuminate\Support\Number::currency((int) $value, in: 'IDR', locale: 'id', precision: 0) }}</span>
