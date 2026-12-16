@props(['banks', 'title' => 'Pembayaran'])

{{-- Pilihan bank Virtual Account (desain Figma P3: kartu pilihan); dipakai di checkout dan halaman pesanan. --}}
<fieldset {{ $attributes->class('pay-picker') }}>
    <legend class="pay-picker__title">{{ $title }}</legend>
    <p class="pay-picker__intro">Bayar lewat Virtual Account. Pilih bank yang kamu pakai:</p>

    <div class="option-grid option-grid--banks">
        @foreach ($banks as $bank)
            <label class="option">
                <input type="radio" name="bank" value="{{ $bank->value }}" required @checked(old('bank') === $bank->value) class="option__radio">
                <span class="option__title">{{ $bank->label() }}</span>
            </label>
        @endforeach
    </div>

    @error('bank')
        <p class="field__error" role="alert">{{ $message }}</p>
    @enderror
</fieldset>
