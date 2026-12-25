@props(['code', 'title'])

{{--
    Tampilan bersama halaman kesalahan: penjelasan di $slot, tombol di slot actions.
    Tidak memakai layout publik, karena layout itu membaca keranjang dan database yang bisa jadi sedang bermasalah.
--}}
<x-layouts.base :title="$title" site>
    <main class="error-page">
        <x-site.logo />

        <div class="pay-card">
            <h1 class="error-page__title">{{ $title }}</h1>
            <p>{{ $slot }}</p>
            @isset($actions)
                <div class="error-page__actions">{{ $actions }}</div>
            @endisset
            <p class="pay-card__note">Kode kesalahan {{ $code }}</p>
        </div>
    </main>
</x-layouts.base>
