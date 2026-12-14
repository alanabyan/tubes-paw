<x-layouts.public title="Cek pesanan">
    <div class="mx-auto flex w-full max-w-md flex-col gap-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-3xl font-semibold tracking-tight text-kopi-950">Cek pesanan</h1>
            <p class="text-stone-500">Masukkan kode pesanan dan no. HP atau email yang dipakai saat checkout.</p>
        </div>

        <form method="POST" action="{{ route('orders.track.store') }}" class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
            @csrf
            <x-form.input name="code" label="Kode pesanan" :value="$code" placeholder="FK-261214-7KQ2M" autocomplete="off" autocapitalize="characters" maxlength="30" required class="font-mono uppercase" />
            <x-form.input name="contact" label="No. HP atau email" autocomplete="email" maxlength="150" required />

            <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-kopi-900">Lihat pesanan</button>
        </form>
    </div>
</x-layouts.public>
