@props(['action', 'value', 'placeholder' => 'Nama atau asal kopi'])

{{-- Cari produk di daftar panel internal, dikirim sebagai `?q=`. --}}
<form method="GET" action="{{ $action }}" class="product-search" role="search">
    <x-site.field name="q" label="Cari produk" type="search" :value="$value" :placeholder="$placeholder" maxlength="100" autocomplete="off" />
    <button type="submit" class="btn btn--secondary">Cari</button>
</form>
