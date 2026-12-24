{{-- Form tambah atau ubah supplier di dalam daftar. Butuh: $supplier, $page. --}}
@php($focusField = collect(['name', 'phone', 'address'])->first(fn (string $field): bool => $errors->has($field), 'name'))

<form
    method="POST"
    action="{{ $supplier->exists ? route('admin.suppliers.update', ['supplier' => $supplier, ...$page]) : route('admin.suppliers.store') }}"
    class="supplier-form"
    novalidate
>
    @csrf
    @if ($supplier->exists)
        @method('PUT')
    @endif

    <h2>{{ $supplier->exists ? 'Ubah '.$supplier->name : 'Supplier baru' }}</h2>

    <div class="supplier-form__fields">
        <x-site.field name="name" label="Nama supplier" :value="$supplier->name" required maxlength="255" autocomplete="off" placeholder="Contoh: Koperasi Tani Gayo" :autofocus="$focusField === 'name'" />
        <x-site.field name="phone" label="No. telepon" type="tel" :value="$supplier->phone" required maxlength="30" inputmode="tel" autocomplete="off" placeholder="Contoh: 0812 3456 7890" :autofocus="$focusField === 'phone'" />
        <x-site.field name="address" label="Alamat (opsional)" :value="Str::squish((string) $supplier->address)" maxlength="1000" autocomplete="off" placeholder="Contoh: Takengon, Aceh Tengah" :autofocus="$focusField === 'address'" />
    </div>

    <div class="panel-form__buttons">
        <button type="submit" @class(['btn btn--sm', 'btn--dark' => $supplier->exists, 'btn--primary' => ! $supplier->exists])>Simpan supplier</button>
        <a href="{{ route('admin.suppliers.index', $page) }}" class="btn btn--ghost btn--sm">Batal</a>
    </div>
</form>
