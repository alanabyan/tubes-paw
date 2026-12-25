# PRD – Website Penjualan Biji Kopi (Laravel)

Dec 2, 2026 · @ENAK

## 1. Ringkasan dan tujuan

Fakoe Kopi menjual **biji kopi** (bukan minuman) secara online. Pelanggan membeli tanpa membuat akun, minimal **50 kg per produk**, membayar lewat Midtrans Virtual Account, dan barang dikirim lewat Lalamove dengan pelacakan driver. Harga per kg **ditetapkan manual oleh admin**, dan setiap perubahan harga dicatat sebagai riwayat. Admin mengelola harga, stok, dan pengiriman, Owner memantau penjualan dan menyetujui restok.

Tujuan produk:

- Pelanggan bisa memesan biji kopi dalam jumlah besar dari HP atau laptop tanpa daftar.
- Admin bisa mengubah harga per kg dengan mudah, dan riwayat perubahan harga tercatat.
- Admin tahu stok menipis lebih awal dan bisa mengajukan restok.
- Owner melihat grafik penjualan dan memegang keputusan restok.

Konteks: tim 5 mahasiswa, tenggat sekitar 19 Desember 2026.

## 2. Ruang lingkup

**Termasuk:**

- Katalog biji kopi dengan harga per kg dan stok
- Keranjang belanja: satu pesanan boleh berisi banyak produk
- Pemesanan tanpa akun (guest checkout), minimal 50 kg per produk
- Pembayaran Midtrans Virtual Account
- Pengiriman Lalamove (ongkir, pesan kurir, pelacakan) atau ambil di tempat
- Harga per kg diatur manual oleh admin, dengan riwayat perubahan harga
- Panel Admin dan Owner (stok, produk, harga, restok, pesanan, grafik penjualan)
- Notifikasi otomatis saat stok menipis

**Tidak termasuk:**

- Akun atau login pelanggan
- Penjualan minuman, menu kedai, kasir (POS)
- Pesanan di bawah 50 kg
- Harga otomatis dari harga kopi dunia atau API harga komoditas dan kurs
- Refund otomatis, kupon, program poin
- Aplikasi mobile native dan multi-bahasa (cukup Bahasa Indonesia)

## 3. Peran pengguna dan hak akses

| Peran | Login | Bisa melakukan |
| --- | --- | --- |
| Pelanggan | Tidak | Melihat katalog, memesan, membayar, melacak pesanan dan pengiriman |
| Admin | Ya | Produk, harga, stok, pengajuan restok, supplier, semua pesanan dan pengiriman, pesan kurir |
| Owner | Ya | Melihat stok, grafik penjualan, menyetujui atau menolak restok |
| Sistem | Otomatis | Potong stok, alert stok menipis, kedaluwarsa pesanan, webhook Midtrans dan Lalamove |

Admin dan Owner dibuat lewat seeder. Tidak ada halaman registrasi. Kolom `users.role` berisi `admin` atau `owner`.

## 4. Kebutuhan fungsional

**Pelanggan (tanpa login)**

- **C1** Melihat katalog: nama, jenis (Arabika/Robusta), asal, harga per kg, stok tersedia (stok fisik dikurangi reservasi pesanan yang belum dibayar).
- **C2** Memasukkan produk ke keranjang beserta jumlah kg (bilangan bulat, minimal 50 per produk, tidak boleh melebihi stok). Keranjang bisa berisi banyak produk; pelanggan bisa mengubah jumlah atau menghapus produk dari keranjang. Keranjang disimpan di session (tanpa akun).
- **C3** Mengisi data pemesan: nama, no. HP, email, pilihan antar Lalamove atau ambil di tempat. Jika antar, mengisi alamat dan menandai titik lokasi di peta (koordinat lat/lng wajib untuk Lalamove).
- **C4** Melihat ongkir Lalamove sebelum membayar (quotation). Ongkir ikut ditagih dalam VA.
- **C5** Membayar lewat Midtrans Virtual Account (bank dipilih pelanggan).
- **C6** Melihat status pesanan lewat kode pesanan + no. HP atau email.
- **C7** Melihat pelacakan pengiriman (status, posisi driver, link share Lalamove).

**Admin**

- **A1** Login, melihat stok semua produk.
- **A2** Tambah, ubah, nonaktifkan produk (nama, jenis, asal, harga per kg, minimal stok, minimal order).
- **A3** Mengajukan restok: pilih produk, supplier, jumlah kg.
- **A4** Mencatat penerimaan barang restok yang sudah disetujui; stok bertambah.
- **A5** Melihat semua pesanan, status bayar, dan status pengiriman beserta log tracking.
- **A6** Memesan kurir Lalamove untuk pesanan yang sudah lunas dan ingin diantar. Sistem meminta quotation baru saat tombol ditekan dan menampilkan biaya aktual sebelum admin mengonfirmasi.
- **A7** Menerima notifikasi otomatis saat stok produk menipis.
- **A8** Mengelola daftar supplier.
- **A9** Mengubah harga per kg produk dan melihat riwayat perubahan harga.
- **A10** Untuk pesanan ambil di tempat yang sudah lunas: menandai pesanan **siap diambil**, lalu menandai **sudah diambil** setelah mencocokkan kode pesanan dan nama/no. HP pengambil.

**Owner**

- **O1** Login, melihat stok semua produk.
- **O2** Melihat grafik penjualan (per hari, minggu, bulan; per produk).
- **O3** Menyetujui atau menolak pengajuan restok dari admin.

**Sistem (otomatis)**

- **S1** Memotong stok setelah pembayaran lunas.
- **S2** Membuat alert dan notifikasi bila stok kurang dari atau sama dengan batas minimum.
- **S3** Membatalkan pesanan bila VA kedaluwarsa.
- **S4** Menerima webhook Midtrans (pembayaran) dan Lalamove (status pengiriman).

## 5. Aturan bisnis

1. Satu pesanan boleh berisi banyak produk (satu baris `order_items` per produk, produk yang sama tidak boleh dua baris). Jumlah tiap produk minimal 50 kg (`products.min_order_kg`, default 50) dan tidak boleh melebihi `stock_kg`. Stok dan harga dicek ulang saat checkout, bukan hanya saat dimasukkan ke keranjang.
2. Harga per kg (`products.price_per_kg`) diisi admin secara manual dan harus lebih dari 0. Setiap perubahan harga disimpan ke `product_prices` (harga, berlaku mulai, siapa yang mengubah).
3. Harga disalin ke `order_items.price_per_kg` saat pesanan dibuat, jadi pesanan lama tidak ikut berubah saat harga diubah.
4. Stok hanya boleh berubah lewat tabel `stock_movements`. Tidak ada kode yang mengubah `products.stock_kg` langsung tanpa mencatat mutasi.
5. Stok fisik (`stock_kg`) dipotong saat pembayaran lunas (webhook Midtrans). Agar stok tidak minus, stok **direservasi saat checkout** (lihat Aturan 18).
6. VA kedaluwarsa dalam 12 jam sejak checkout (`orders.expires_at` = waktu checkout + 12 jam, dikirim ke Midtrans sebagai `custom_expiry`). Pesanan yang belum dibayar lalu kedaluwarsa menjadi `expired` dan reservasi stoknya lepas. Waktu kedaluwarsa ditampilkan ke pelanggan di halaman pesanan.
7. Stok menipis bila `stock_kg` ≤ `min_stock_kg`. Satu produk hanya punya satu alert aktif sampai stok pulih.
8. Restok: admin mengajukan (`pending`), owner menyetujui atau menolak (`approved` atau `rejected`), admin mencatat barang datang (`received`). `approved_by` kosong selama `pending`.
9. Kurir Lalamove hanya bisa dipesan untuk pesanan yang sudah lunas dan bertipe antar.
10. Admin dan owner tidak bisa mendaftar sendiri. Hanya dibuat lewat seeder.
11. Quotation Lalamove hanya berlaku sebentar (sekitar 5 menit). Quotation saat checkout hanya dipakai untuk menghitung ongkir yang ditagih ke pelanggan (`orders.delivery_fee`). Saat admin memesan kurir, sistem selalu meminta **quotation baru** lalu langsung membuat order Lalamove dengan quotation itu; biaya aktualnya disimpan di `deliveries.fee`.
12. Jika `deliveries.fee` berbeda dari `orders.delivery_fee`, selisihnya ditanggung toko dan tidak ditagihkan ke pelanggan. Kedua nilai tetap tersimpan agar selisihnya bisa dilihat.
13. `orders.total` = `orders.subtotal` (jumlah subtotal `order_items`) + `orders.delivery_fee`. Untuk ambil di tempat, `delivery_fee` = 0.
14. Jenis kendaraan Lalamove (`deliveries.service_type`) dipilih otomatis berdasarkan total berat pesanan, sesuai batas muatan tiap jenis kendaraan Lalamove. Motor tidak dipakai karena pesanan minimal 50 kg. Pesanan yang melebihi muatan kendaraan terbesar tidak bisa memilih antar.
15. Titik jemput (alamat dan koordinat gudang Fakoe Kopi) disimpan di konfigurasi (`.env` / `config`), bukan diisi pelanggan.
16. Status pesanan (`orders.status`):

    | Status | Arti | Berlaku untuk |
    | --- | --- | --- |
    | `pending_payment` | Menunggu pembayaran VA | Semua |
    | `paid` | Lunas, stok sudah dipotong | Semua |
    | `expired` | VA kedaluwarsa sebelum dibayar | Semua |
    | `failed` | Pembayaran dibatalkan/ditolak | Semua |
    | `needs_refund` | Sudah dibayar tetapi stok tidak cukup (kasus darurat, lihat Aturan 19); diproses admin secara manual | Semua |
    | `refunded` | Dana sudah dikembalikan manual dan dicatat admin | Semua |
    | `shipping` | Kurir Lalamove sudah dipesan dan sedang mengantar | Antar |
    | `delivered` | Lalamove melaporkan `COMPLETED` | Antar |
    | `ready_for_pickup` | Barang sudah disiapkan di gudang | Ambil di tempat |
    | `picked_up` | Barang sudah diambil pelanggan | Ambil di tempat |

    Alur antar: `pending_payment` → `paid` → `shipping` → `delivered`. Alur ambil di tempat: `pending_payment` → `paid` → `ready_for_pickup` → `picked_up`. Kasus darurat: `needs_refund` → `refunded`. Status tidak boleh mundur atau melompat ke jalur lain.
17. Pesanan ambil di tempat hanya bisa ditandai `picked_up` oleh admin setelah kode pesanan dan nama atau no. HP pengambil dicocokkan. Waktu dan admin yang menandai dicatat (`orders.picked_up_at`, `orders.handled_by`).
18. **Reservasi stok.** Stok tersedia = `stock_kg` − jumlah `qty_kg` di `order_items` milik pesanan berstatus `pending_payment` yang `expires_at`-nya belum lewat. Angka inilah yang ditampilkan di katalog dan dipakai untuk validasi keranjang dan checkout. Reservasi tidak dicatat sebagai mutasi di `stock_movements` (karena barang fisik belum bergerak) dan tidak mengubah `stock_kg`; reservasi dihitung dari pesanan. Pengecekan saat checkout wajib di dalam transaksi dengan `lockForUpdate` pada baris produk supaya dua checkout bersamaan tidak sama-sama lolos.
19. **Pengaman terakhir.** Jika saat webhook `settlement` stok fisik ternyata tetap tidak cukup (misalnya admin baru saja melakukan penyesuaian stok ke bawah), stok tidak dipotong, pesanan menjadi `needs_refund`, dan admin diberi notifikasi untuk menghubungi pelanggan dan mengembalikan dana secara manual. `stock_kg` tidak boleh pernah bernilai negatif.

**Asumsi yang perlu dikonfirmasi tim:** kelipatan jumlah beli bebas selama bilangan bulat ≥ 50; area pengiriman dibatasi sesuai jangkauan Lalamove.

## 6. Alur utama

**Alur 1: Pemesanan dan pembayaran**

1. Pelanggan memasukkan satu atau beberapa produk ke keranjang (masing-masing ≥ 50 kg), sistem cek stok tiap produk.
2. Pelanggan mengisi data dan memilih antar atau ambil sendiri.
3. Jika antar, pelanggan menandai lokasi di peta; sistem memilih jenis kendaraan sesuai total berat, meminta quotation Lalamove, dan menampilkan ongkir.
4. Dalam satu transaksi dengan `lockForUpdate`, sistem mengecek ulang stok tersedia (setelah dikurangi reservasi, lihat Aturan 18) lalu membuat `orders` (status `pending_payment`, berisi `subtotal`, `delivery_fee`, `total`) + `order_items` dengan harga yang disalin. Jika antar, sistem juga membuat baris `deliveries` berisi alamat, koordinat, dan jenis kendaraan (belum dipesan).
5. Sistem mengirim email berisi kode pesanan, total, dan batas waktu bayar, lalu membuat VA di Midtrans sebesar `orders.total` dan menyimpannya di `payments`.
6. Pelanggan membayar. Midtrans memanggil webhook.
7. Webhook `settlement`: pesanan jadi `paid`, stok dipotong lewat `stock_movements`, cek stok menipis, lalu pelanggan menerima email bahwa pembayaran diterima. Jika stok fisik tidak cukup, pesanan jadi `needs_refund` (Aturan 19).
8. Webhook `expire`: pesanan jadi `expired` dan reservasi stoknya lepas.

**Alur 2: Pengiriman Lalamove**

1. Admin membuka pesanan lunas bertipe antar dan menekan pesan kurir.
2. Sistem meminta quotation baru ke Lalamove dan menampilkan biaya aktual beserta selisihnya dengan ongkir yang dibayar pelanggan.
3. Admin mengonfirmasi. Sistem langsung membuat order Lalamove memakai quotation baru tersebut (jika quotation keburu kedaluwarsa, sistem meminta ulang), lalu menyimpan `lalamove_quotation_id`, `lalamove_order_id`, `fee`, `share_link`, dan `booked_by`. Pesanan menjadi `shipping`.
4. Webhook Lalamove masuk: sistem menyimpan data driver dan menambah baris `delivery_tracking_logs`.
5. Pelanggan dan admin melihat status serta link pelacakan.
6. Status `COMPLETED`: pesanan jadi `delivered`.

**Alur 2b: Ambil di tempat**

1. Pesanan ambil di tempat menjadi `paid` setelah webhook `settlement`.
2. Admin menyiapkan barang lalu menandai pesanan `ready_for_pickup`. Pelanggan melihat status "Siap diambil" beserta alamat gudang di halaman `/pesanan/{code}` dan menerima email pemberitahuan.
3. Pelanggan datang ke gudang membawa kode pesanan.
4. Admin mencocokkan kode pesanan dengan nama atau no. HP pengambil, lalu menandai `picked_up`. Sistem mengisi `picked_up_at` dan `handled_by`.

**Alur 2c: Reservasi stok (mencegah stok minus)**

1. Saat checkout, dalam satu transaksi database, sistem mengunci baris produk yang ada di keranjang (`lockForUpdate`).
2. Sistem menghitung stok tersedia tiap produk: `stock_kg` − total `qty_kg` dari pesanan `pending_payment` yang belum kedaluwarsa.
3. Jika ada produk yang jumlahnya melebihi stok tersedia, checkout ditolak dengan pesan jelas (nama produk dan sisa stok yang bisa dibeli). Jika semua cukup, pesanan dibuat; mulai saat itu jumlahnya terhitung sebagai reservasi.
4. Webhook `settlement`: stok fisik dipotong lewat `stock_movements` (tipe `sale`); reservasi otomatis hilang karena pesanan bukan lagi `pending_payment`.
5. Webhook `expire` / `cancel` / `deny`, atau scheduler `ExpireOrders`: pesanan jadi `expired`/`failed`, reservasi otomatis lepas; `stock_kg` tidak berubah.

**Alur 3: Restok**

1. Stok turun ke batas minimum, sistem membuat `stock_alerts` dan notifikasi ke admin.
2. Admin membuat `restock_requests` (status `pending`).
3. Owner menyetujui (`approved`, isi `approved_by`) atau menolak (`rejected`).
4. Barang datang: admin mengisi `received_kg`, status `received`, stok naik lewat `stock_movements`, alert ditutup.

**Alur 4: Perubahan harga**

1. Admin membuka `/admin/harga` dan mengisi harga per kg baru untuk sebuah produk.
2. Dalam satu transaksi, sistem menutup riwayat harga lama (`effective_to` = sekarang), menyimpan baris baru di `product_prices` (`effective_from` = sekarang, `changed_by` = admin), lalu memperbarui `products.price_per_kg`.
3. Pesanan baru memakai harga baru. Pesanan lama tetap memakai harga yang sudah disalin ke `order_items`.

## 7. Model data

ERD di bawah dibuat dari migration yang dipakai website. Semua jumlah dalam kg, harga dalam Rupiah, semua tabel memakai `id` dan `created_at`/`updated_at` kecuali dinyatakan lain.

| Tabel | Kolom penting | Catatan |
| --- | --- | --- |
| users | name, email, password, role (admin/owner) | Dibuat lewat seeder |
| products | name, type, origin, image\_path (boleh kosong), stock\_kg, min\_stock\_kg, min\_order\_kg (50), price\_per\_kg, is\_active | Stok hanya berubah lewat stock\_movements; harga diisi admin |
| product\_prices | product\_id, price\_per\_kg, effective\_from, effective\_to (boleh kosong), changed\_by (users) | Riwayat harga; baris dengan effective\_to kosong adalah harga yang berlaku |
| orders | code (unik), customer\_name, phone, email, delivery\_type, status, subtotal, delivery\_fee, total, picked\_up\_at (boleh kosong), handled\_by (users, boleh kosong) | Tanpa user\_id (guest); delivery\_fee = ongkir yang dibayar pelanggan; status lihat Aturan 16 |
| order\_items | order\_id, product\_id, qty\_kg (≥ 50), price\_per\_kg, subtotal | Banyak produk per pesanan; unik (order\_id, product\_id); harga disalin saat order |
| payments | order\_id, midtrans\_order\_id, bank, va\_number, status, paid\_at, expires\_at | Satu order boleh punya beberapa VA |
| deliveries | order\_id (unik), dropoff\_address, dropoff\_lat, dropoff\_lng, service\_type, lalamove\_quotation\_id, lalamove\_order\_id (unik, boleh kosong), fee (boleh kosong), driver\_name, driver\_phone, plate, share\_link, status, booked\_by (users, boleh kosong) | Hanya untuk pesanan antar; dibuat saat checkout, diisi data Lalamove saat admin memesan kurir; fee = biaya aktual ke Lalamove |
| delivery\_tracking\_logs | delivery\_id, status, lat, lng, raw\_payload, logged\_at | Dari webhook Lalamove |
| stock\_movements | product\_id, user\_id (boleh kosong), type (sale/restock/adjustment), qty\_kg, note | user\_id kosong bila otomatis |
| stock\_alerts | product\_id, stock\_kg, min\_stock\_kg, status (open/closed), restock\_request\_id (boleh kosong) |  |
| restock\_requests | product\_id, supplier\_id, requested\_kg, status, requested\_by (wajib), approved\_by (boleh kosong), received\_kg | requested\_by admin, approved\_by owner |
| suppliers | name, phone, address |  |
| product\_photos | id (uuid), product\_id, mime\_type, large\_base64, small\_base64 | Foto produk yang diunggah admin; disimpan di database karena Vercel tidak punya disk permanen |
| notifications | id (uuid), type, notifiable\_type, notifiable\_id, data, read\_at (boleh kosong) | Tabel bawaan Laravel untuk ikon lonceng admin dan owner |

Relasi (satu ke banyak, dibaca dari sisi "satu"):

- products → product\_prices, product\_photos, order\_items, stock\_movements, stock\_alerts, restock\_requests
- orders → order\_items, payments; orders → deliveries (nol atau satu); deliveries → delivery\_tracking\_logs
- suppliers → restock\_requests; users → restock\_requests (dua kali: requested\_by dan approved\_by), stock\_movements, deliveries (booked\_by), product\_prices (changed\_by), orders (handled\_by)
- restock\_requests → stock\_alerts (nol atau satu)
- users → notifications (relasi polimorfik `notifiable`, tanpa foreign key di database)

**ERD** (tabel bawaan Laravel seperti `sessions`, `cache`, dan `jobs` tidak ditampilkan)

![ERD Fakoe Kopi: 14 tabel dan relasinya](ERD-Fakoe-Kopi.png)

Versi teks dari diagram yang sama (Mermaid), supaya mudah diperbarui bila tabel berubah:

```mermaid
erDiagram
    products ||--o{ product_prices : "riwayat harga"
    products ||--o{ product_photos : "foto"
    products ||--o{ order_items : "dipesan di"
    products ||--o{ stock_movements : "mutasi stok"
    products ||--o{ stock_alerts : "alert stok"
    products ||--o{ restock_requests : "direstok lewat"
    orders ||--|{ order_items : "berisi"
    orders ||--o{ payments : "dibayar lewat"
    orders ||--o| deliveries : "diantar lewat"
    deliveries ||--o{ delivery_tracking_logs : "log lacak"
    suppliers ||--o{ restock_requests : "memasok"
    restock_requests |o--o| stock_alerts : "menindaklanjuti alert"
    users ||--o{ restock_requests : "requested_by"
    users |o--o{ restock_requests : "approved_by"
    users |o--o{ stock_movements : "user_id"
    users |o--o{ product_prices : "changed_by"
    users |o--o{ orders : "handled_by"
    users |o--o{ deliveries : "booked_by"
    users ||--o{ notifications : "notifiable"

    users {
        bigint id PK
        string name
        string email UK
        string role "admin / owner"
        string password
    }

    suppliers {
        bigint id PK
        string name
        string phone
        text address "boleh kosong"
    }

    products {
        bigint id PK
        string name
        string type
        string origin
        string image_path "boleh kosong"
        decimal stock_kg
        decimal min_stock_kg
        int min_order_kg "default 50"
        bigint price_per_kg
        boolean is_active
    }

    product_prices {
        bigint id PK
        bigint product_id FK
        bigint price_per_kg
        timestamp effective_from
        timestamp effective_to "kosong = berlaku"
        bigint changed_by FK "users, boleh kosong"
    }

    product_photos {
        uuid id PK
        bigint product_id FK
        string mime_type
        text large_base64
        text small_base64
    }

    orders {
        bigint id PK
        string code UK
        string customer_name
        string phone
        string email
        string delivery_type
        string status
        bigint subtotal
        bigint delivery_fee
        bigint total
        timestamp expires_at
        timestamp picked_up_at "boleh kosong"
        bigint handled_by FK "users, boleh kosong"
    }

    order_items {
        bigint id PK
        bigint order_id FK "unik bersama product_id"
        bigint product_id FK
        int qty_kg
        bigint price_per_kg
        bigint subtotal
    }

    payments {
        bigint id PK
        bigint order_id FK
        string midtrans_order_id UK
        string bank
        string va_number "boleh kosong"
        string status
        timestamp paid_at "boleh kosong"
        timestamp expires_at "boleh kosong"
    }

    deliveries {
        bigint id PK
        bigint order_id FK, UK
        text dropoff_address
        decimal dropoff_lat
        decimal dropoff_lng
        string service_type
        string lalamove_quotation_id "boleh kosong"
        string lalamove_order_id UK "boleh kosong"
        bigint fee "boleh kosong"
        string driver_name "boleh kosong"
        string driver_phone "boleh kosong"
        string plate "boleh kosong"
        string share_link "boleh kosong"
        string status
        bigint booked_by FK "users, boleh kosong"
    }

    delivery_tracking_logs {
        bigint id PK
        bigint delivery_id FK
        string status
        decimal lat "boleh kosong"
        decimal lng "boleh kosong"
        json raw_payload
        timestamp logged_at
    }

    stock_movements {
        bigint id PK
        bigint product_id FK
        bigint user_id FK "boleh kosong"
        string type
        decimal qty_kg
        string note "boleh kosong"
    }

    restock_requests {
        bigint id PK
        bigint product_id FK
        bigint supplier_id FK
        decimal requested_kg
        string status
        bigint requested_by FK "users"
        bigint approved_by FK "users, boleh kosong"
        decimal received_kg "boleh kosong"
    }

    stock_alerts {
        bigint id PK
        bigint product_id FK
        decimal stock_kg
        decimal min_stock_kg
        string status
        bigint restock_request_id FK "boleh kosong"
    }

    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at "boleh kosong"
    }
```

## 8. Integrasi

**Midtrans (Virtual Account, mode sandbox dulu)**

- Buat transaksi VA lewat **Core API** (`POST /v2/charge`, `payment_type: bank_transfer`, bank dipilih pelanggan, `custom_expiry` 12 jam). Nomor VA ditampilkan di halaman `/pesanan/{code}` milik kita sendiri, bukan popup Midtrans. Simpan `midtrans_order_id`, bank, nomor VA, dan waktu kedaluwarsa.
- Hanya `MIDTRANS_SERVER_KEY` yang dipakai (charge dan cek status transaksi); `MIDTRANS_CLIENT_KEY` tidak dibutuhkan untuk VA lewat Core API.
- Endpoint webhook `POST /midtrans/notification`: isi notifikasi tidak dipercaya, hanya menjadi pemicu. Status asli selalu diambil dari API Midtrans (`GET /v2/{order_id}/status` dengan server key), jadi notifikasi palsu tidak bisa melunasi pesanan. Prosesnya idempoten (notifikasi yang sama dua kali tidak memotong stok dua kali).
- Status yang dipetakan: `settlement` → paid, `expire` → expired, `cancel`/`deny` → failed.

**Lalamove API**

- Quotation untuk ongkir, lalu Orders untuk memesan kurir, lalu webhook untuk status dan lokasi driver. Simpan `share_link` untuk pelacakan.
- Quotation dipanggil dua kali per pesanan antar: saat checkout (untuk ongkir pelanggan) dan saat admin memesan kurir (untuk order sungguhan). Jangan pernah membuat order Lalamove dengan quotation dari checkout.
- Request quotation memakai koordinat titik jemput (gudang, dari konfigurasi) dan titik antar (dari peta pelanggan), serta jenis kendaraan sesuai total berat.
- Endpoint `POST /lalamove/webhook`: verifikasi signature, simpan payload mentah di `delivery_tracking_logs.raw_payload`.
- Pakai sandbox Lalamove selama pengembangan.

Tidak ada integrasi API harga kopi dunia atau kurs. Harga sepenuhnya diatur admin (lihat Aturan 2 dan Alur 4).

Semua kunci API disimpan di `.env`, tidak boleh masuk repository.

## 9. Tech stack dan struktur proyek

- **Backend:** Laravel (versi stabil terbaru), PHP 8.3, PostgreSQL di **Neon** (koneksi `pgsql`, `sslmode=require`). Pengembangan lokal boleh memakai PostgreSQL lokal atau branch Neon terpisah; jangan memakai database produksi untuk development.
- **Catatan Neon:** pakai connection string *pooled* untuk aplikasi di Vercel dan connection string *direct* untuk menjalankan migration. Hindari query khusus MySQL (misalnya `ENUM` bawaan MySQL); enum dibuat dengan kolom string + validasi atau PHP enum.
- **Frontend:** Blade, JavaScript, Tailwind CSS, Chart.js untuk grafik penjualan.
- **Login admin/owner:** dibuat sendiri dengan fitur autentikasi Laravel, hak akses lewat `users.role` dan middleware `role`.
- **Tugas terjadwal:** Laravel Scheduler (kedaluwarsa pesanan, cek stok). **Antrean:** driver `database`.
- **Pengujian:** Pest atau PHPUnit; semua panggilan API luar di-fake dengan `Http::fake()`.
- Zona waktu `Asia/Jakarta`, bahasa antarmuka Indonesia, format `Rp 1.234.567`.

Struktur proyek:

```
app/Models             // satu model per tabel
app/Enums              // status pesanan, pembayaran, pengiriman, restok, peran
app/Services           // Midtrans, Lalamove, Cart, SalesReport, PaymentReceipt, dan lainnya
app/Actions            // PlaceOrder, HandleMidtransNotification, ApplyStockMovement, DecideRestockRequest, UpdateProductPrice, dan lainnya
app/Mail               // email pelanggan
app/Notifications      // notifikasi panel admin dan owner
app/Console/Commands   // ExpireOrders, SetLalamoveWebhook
app/Http/Controllers   // halaman publik dan webhook; Admin, Owner, dan Auth di subfolder
```

Semua perubahan stok wajib lewat satu action `ApplyStockMovement` di dalam transaksi database dengan penguncian baris (`lockForUpdate`).

## 10. Halaman dan route

| Area | Route | Fungsi |
| --- | --- | --- |
| Publik | `/` | Beranda dan katalog biji kopi |
| Publik | `/produk/{id}` | Detail produk dan form jumlah, tombol masukkan ke keranjang |
| Publik | `/keranjang` | Isi keranjang, ubah jumlah, hapus produk, total sementara |
| Publik | `/checkout` | Data pemesan, pilihan antar atau ambil di tempat, ongkir |
| Publik | `/pesanan/{code}` | Status pesanan, VA, pelacakan (butuh no. HP atau email) |
| Webhook | `/midtrans/notification` | Tanpa CSRF; status dicek langsung ke API Midtrans |
| Webhook | `/lalamove/webhook` | Tanpa CSRF, dengan verifikasi signature |
| Auth | `/login` | Login admin dan owner |
| Admin | `/admin/dashboard` | Ringkasan stok, alert, pesanan terbaru |
| Admin | `/admin/produk` | CRUD produk |
| Admin | `/admin/pesanan`, `/admin/pesanan/{id}` | Daftar, detail, pesan kurir, log tracking, tandai siap diambil / sudah diambil |
| Admin | `/admin/restok` | Ajukan restok, catat penerimaan |
| Admin | `/admin/supplier` | CRUD supplier |
| Admin | `/admin/harga` | Ubah harga per kg produk, riwayat harga |
| Owner | `/owner/dashboard` | Stok, grafik penjualan |
| Owner | `/owner/restok` | Setujui atau tolak pengajuan |

## 11. Non-fungsional dan keamanan

- Validasi semua input di server (Form Request). Kuantitas harus ≥ `min_order_kg` dan ≤ stok.
- Pastikan keaslian kedua webhook (Midtrans: cek status ke API Midtrans; Lalamove: verifikasi signature) dan proses secara idempoten.
- Halaman status pesanan hanya terbuka bila kode pesanan dan no. HP atau email cocok; batasi percobaan (rate limit).
- Batasi laju pada checkout dan login.
- Route admin dan owner dilindungi middleware peran; owner tidak bisa membuat produk, admin tidak bisa menyetujui restok.
- Rahasia (kunci Midtrans dan Lalamove) hanya di `.env`; sediakan `.env.example`.
- Data pribadi pelanggan (nama, HP, alamat) tidak ditulis ke log.
- Halaman publik harus nyaman di HP (responsif) dan tampil dalam kurang dari 3 detik pada koneksi biasa.
- Pesanan, mutasi stok, dan pembayaran tidak pernah dihapus; hanya diberi status.

## 12. Fase pengerjaan dan kriteria selesai

Tenggat 19 Desember 2026. Fase boleh tumpang tindih karena tim ada 5 orang.

| Fase | Tanggal | Isi | Selesai bila |
| --- | --- | --- | --- |
| 0 | 2–4 Des | Setup proyek, database, seeder admin/owner, login, middleware peran | Admin dan owner bisa login ke dashboard masing-masing |
| 1 | 4–7 Des | CRUD produk, katalog publik, tabel harga | Katalog tampil dengan harga dan stok |
| 2 | 7–10 Des | Checkout guest, Midtrans VA, webhook, potong stok | Pesanan sandbox lunas dan stok berkurang tepat sekali |
| 3 | 8–12 Des | Stok, mutasi, alert, restok dengan persetujuan owner | Alur restok dari alert sampai stok bertambah jalan |
| 4 | 10–14 Des | Lalamove: ongkir, pesan kurir, webhook, tracking | Status driver tampil di halaman pesanan |
| 5 | 13–15 Des | Halaman ubah harga + riwayat harga | Admin mengubah harga, riwayat tercatat, pesanan lama tidak berubah |
| 6 | 13–15 Des | Dashboard owner dan grafik penjualan | Grafik sesuai data pesanan lunas |
| 7 | 15–19 Des | Pengujian, perbaikan, tampilan, deploy | Semua kriteria di bawah terpenuhi |

**Kriteria selesai produk:**

- Pelanggan bisa memesan 50 kg tanpa akun, membayar VA sandbox, dan melihat status.
- Pesanan di bawah 50 kg atau melebihi stok ditolak dengan pesan jelas.
- Webhook Midtrans yang dikirim dua kali tidak memotong stok dua kali.
- Dua checkout bersamaan untuk stok yang sama tidak bisa sama-sama lolos; stok tidak pernah bernilai negatif.
- Admin bisa memesan kurir dan pelanggan melihat tracking.
- Alert stok menipis muncul, admin mengajukan restok, owner menyetujui, stok bertambah setelah barang diterima.
- Admin bisa mengubah harga per kg; perubahan tercatat di riwayat dan tidak mengubah harga pesanan yang sudah dibuat.
- Owner melihat grafik penjualan; hak akses admin dan owner tidak bisa saling menyeberang.
- Test otomatis untuk aturan stok, harga, webhook, dan hak akses lulus.

## 13. Instruksi untuk Claude Code

1. Baca seluruh PRD ini dulu. Bagian 7 (model data) dan bagian 5 (aturan bisnis) adalah sumber kebenaran; jangan menambah atau mengubah tabel tanpa bertanya.
2. Kerjakan per fase (bagian 12), satu fase per sesi. Di awal tiap fase tulis rencana singkat, lalu kerjakan.
3. Buat migration, model, factory, dan seeder sesuai bagian 7. Beri foreign key, indeks, dan batasan unik yang disebut di sana.
4. Semua perubahan stok lewat action `ApplyStockMovement` (transaksi + `lockForUpdate`). Jangan mengubah `stock_kg` di tempat lain.
5. Bungkus Midtrans dan Lalamove dalam service class. Tulis test dengan `Http::fake()`; jangan memanggil API sungguhan di test.
6. Webhook wajib dipastikan keasliannya (lihat bagian 11) dan idempoten.
7. Semua teks antarmuka berbahasa Indonesia, uang berformat `Rp 1.234.567`, zona waktu `Asia/Jakarta`.
8. Jalankan test dan `php artisan migrate:fresh --seed` sebelum menyatakan fase selesai. Commit kecil dengan pesan jelas.
9. Jangan commit `.env` atau kunci API apa pun.
10. Jika ada yang tidak jelas atau tidak ada di PRD, tanyakan; jangan menebak.

**Belum diputuskan (tanyakan ke tim sebelum mengerjakan):** library peta untuk menandai lokasi pelanggan (usulan: Leaflet + OpenStreetMap karena gratis); provider notifikasi untuk stok menipis (cukup notifikasi di dashboard dan email).
