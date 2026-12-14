@props(['banks'])

{{-- Pilihan bank Virtual Account; dipakai di checkout dan halaman pesanan. --}}
<fieldset {{ $attributes->class('flex flex-col gap-3 rounded-2xl bg-white p-5 ring-1 ring-kopi-100') }}>
    <legend class="sr-only">Bayar lewat Virtual Account</legend>
    <h2 class="text-lg font-semibold text-kopi-950" aria-hidden="true">Bayar lewat Virtual Account</h2>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($banks as $bank)
            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl p-3 text-sm font-medium text-kopi-950 ring-1 ring-kopi-300 has-checked:bg-kopi-50 has-checked:ring-2 has-checked:ring-kopi-600">
                <input type="radio" name="bank" value="{{ $bank->value }}" required @checked(old('bank') === $bank->value) class="accent-kopi-800">
                {{ $bank->label() }}
            </label>
        @endforeach
    </div>

    @error('bank')
        <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
    @enderror
</fieldset>
