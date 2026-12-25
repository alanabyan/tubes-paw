# Fakoe Kopi

Website penjualan biji kopi grosir. Pelanggan memesan tanpa akun (minimal 50 kg per produk), membayar lewat Virtual Account, lalu memilih barang diantar atau diambil di gudang. Admin mengelola produk, harga, stok, dan pesanan. Owner memantau penjualan dan menyetujui restok.

Website: https://fakoe.vercel.app

Pembayaran dan pengiriman memakai mode uji coba (sandbox), jadi tidak ada uang atau kurir sungguhan.

## Fitur

**Pelanggan**

- Katalog biji kopi dengan harga per kg dan stok yang tersedia
- Keranjang berisi banyak produk, checkout tanpa akun
- Ongkir Lalamove dihitung dari titik di peta sebelum membayar
- Pembayaran Virtual Account lewat Midtrans, berlaku 12 jam
- Cek pesanan dengan kode pesanan dan nomor HP atau email, termasuk pelacakan kurir
- Email saat pesanan dibuat, pembayaran diterima, dan barang siap diambil
- Bukti bayar PDF

**Admin**

- Produk beserta fotonya, harga dan riwayat perubahannya, stok, dan supplier
- Pesan kurir Lalamove, atau catat serah terima untuk pesanan yang diambil di gudang
- Notifikasi stok menipis dan pengajuan restok
- Grafik penjualan dan ekspor CSV

**Owner**

- Grafik penjualan dan stok per produk, ekspor CSV
- Menyetujui atau menolak pengajuan restok

## Teknologi

| Bagian | Yang dipakai |
| --- | --- |
| Backend | Laravel 13, PHP 8.3 atau lebih baru |
| Tampilan | Blade, JavaScript, Tailwind CSS 4, Vite, Chart.js, Leaflet |
| Database | PostgreSQL di Neon |
| Pembayaran | Midtrans Core API (Virtual Account) |
| Pengiriman | Lalamove API v3 |
| Hosting | Vercel |

## Menjalankan di komputer sendiri

Yang dibutuhkan: PHP 8.3 atau lebih baru (dengan ekstensi `gd`, `intl`, `pdo_pgsql`, dan `pdo_sqlite`), Composer, serta Node.js dan npm.

1. Unduh proyek dan pasang paketnya.

   ```bash
   git clone https://github.com/alanabyan/tubes-paw.git
   cd tubes-paw
   composer install
   npm install
   ```

2. Salin `.env.example` menjadi `.env`, lalu buat kunci aplikasi.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Atur database di `.env`. Cara termudah untuk mencoba adalah SQLite:

   ```dotenv
   DB_CONNECTION=sqlite
   DB_URL=
   DB_URL_DIRECT=
   ```

   Lalu buat berkas databasenya:

   ```bash
   php -r "touch('database/database.sqlite');"
   ```

   Untuk PostgreSQL, isi `DB_URL` dan `DB_URL_DIRECT`. Pakai database terpisah, jangan database website yang sedang berjalan.

4. Ganti `SEED_ADMIN_PASSWORD` dan `SEED_OWNER_PASSWORD` di `.env`, lalu buat tabel dan data awal.

   ```bash
   php artisan migrate --seed
   ```

5. Bangun tampilan dan jalankan server.

   ```bash
   npm run build
   php artisan serve
   ```

Buka http://localhost:8000. Halaman masuk staf ada di `/login`, dengan email dan password dari variabel `SEED_*` di `.env`.

## Pengaturan layanan luar

Halaman toko dan panel tetap bisa dibuka tanpa kunci di bawah, tetapi fitur terkait tidak berfungsi.

| Variabel di `.env` | Dipakai untuk |
| --- | --- |
| `MIDTRANS_SERVER_KEY` | Membuat Virtual Account dan mengecek pembayaran |
| `LALAMOVE_API_KEY`, `LALAMOVE_API_SECRET` | Ongkir dan pemesanan kurir |
| `WAREHOUSE_*` | Alamat, koordinat, dan kontak gudang sebagai titik jemput |
| `MAIL_*` | Mengirim email; dengan `MAIL_MAILER=log`, email hanya ditulis ke file log |
| `CRON_SECRET` | Mengamankan tugas terjadwal di Vercel |

Alamat webhook yang perlu didaftarkan:

- **Midtrans:** `https://DOMAIN/midtrans/notification`, diisi di dashboard Midtrans
- **Lalamove:** jalankan `php artisan lalamove:webhook https://DOMAIN/lalamove/webhook`

Webhook tidak bisa menjangkau `localhost`. Di komputer sendiri, status pembayaran tetap diperbarui saat halaman pesanan dibuka.

## Pengujian

```bash
php artisan test
```

Tes memakai SQLite di memori dan balasan tiruan untuk Midtrans dan Lalamove, jadi database asli dan layanan luar tidak tersentuh. Jalankan `npm run build` dulu bila belum pernah.

## Struktur proyek

| Folder | Isi |
| --- | --- |
| `app/Actions` | Proses bisnis: membuat pesanan, mencatat pembayaran, mutasi stok, restok |
| `app/Services` | Midtrans, Lalamove, keranjang, laporan penjualan |
| `app/Http/Controllers` | Halaman publik, `Admin`, `Owner`, dan webhook |
| `app/Mail`, `app/Notifications` | Email pelanggan dan notifikasi panel |
| `resources/views` | Tampilan Blade |
| `tests/Feature` | Tes otomatis |

Stok hanya boleh berubah lewat `app/Actions/ApplyStockMovement.php`, supaya setiap perubahan tercatat.

## Anggota tim

| No. | Nama | NIM |
| --- | --- | --- |
| 1 | Alan Abiyan Maftuh | 102042500006 |
| 2 | Vito Dzaki Adhitya | 102042530023 |
| 3 | Faqih Alfaro Bahrudin | 102042500082 |
| 4 | Almira Maulida Azmi | 102042500142 |
| 5 | Putri Astiana Azahra | 102042500051 |

## Dokumentasi

- [PRD.md](PRD.md): kebutuhan, aturan bisnis, alur, dan model data
- [ERD-Fakoe-Kopi.png](ERD-Fakoe-Kopi.png): diagram database

![ERD Fakoe Kopi](ERD-Fakoe-Kopi.png)
