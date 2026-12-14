{{-- Form bersama untuk tambah & ubah supplier. Butuh: $supplier. --}}
<div class="grid gap-5 sm:grid-cols-2">
    <x-form.input name="name" label="Nama supplier" :value="$supplier->name" required maxlength="255" placeholder="Contoh: Koperasi Tani Gayo" />

    <x-form.input name="phone" label="No. telepon" type="tel" :value="$supplier->phone" required maxlength="30" inputmode="tel" placeholder="Contoh: 0812 3456 7890" />

    <div class="sm:col-span-2">
        <x-form.textarea name="address" label="Alamat" :value="$supplier->address" maxlength="1000" hint="Opsional." />
    </div>
</div>
