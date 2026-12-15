@props(['photo' => false])

{{-- Cara memesan, dari fakta yang sudah ada di katalog dan detail produk. --}}
<section @class(['site-section', 'site-section--band' => $photo]) aria-labelledby="cara-pesan-heading">
    <div class="site-container">
        <div @class(['steps-split' => $photo])>
            <div>
                <h2 id="cara-pesan-heading" class="t-section">Cara memesan</h2>

                <ol @class(['steps', 'steps--wide' => ! $photo])>
                    <li>
                        <div>
                            <h3>Pilih biji dan jumlahnya</h3>
                            <p>Minimal 50 kg per produk. Tidak perlu daftar akun.</p>
                        </div>
                    </li>
                    <li>
                        <div>
                            <h3>Bayar lewat Virtual Account</h3>
                            <p>Harga dikunci saat checkout.</p>
                        </div>
                    </li>
                    <li>
                        <div>
                            <h3>Ambil di gudang atau kirim dengan Lalamove</h3>
                            <p>Ongkir Lalamove dihitung di halaman checkout bila memilih diantar.</p>
                        </div>
                    </li>
                </ol>
            </div>

            @if ($photo)
                <x-site.photo name="karung" class="steps-split__photo" sizes="(min-width: 60rem) 40vw, 100vw" />
            @endif
        </div>
    </div>
</section>
