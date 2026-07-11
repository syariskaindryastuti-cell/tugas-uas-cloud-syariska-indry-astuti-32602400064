# AWS Console Manager (S3 & EC2) — LocalStack Edition + Toko Kembang 🌸

Aplikasi web PHP untuk mengelola S3 (storage) dan EC2 (compute instance)
melalui satu dashboard. Dibuat untuk Tugas Besar (Individu).

**Fitur tambahan:** modul **penjualan bunga** ("Toko Kembang") — katalog,
keranjang, checkout untuk pelanggan, plus panel admin (kelola produk &
pesanan) yang terintegrasi langsung dengan AWS Manager: foto produk
disimpan sebagai object di **S3** (bucket `flower-shop-images` via
LocalStack), dan menu **EC2** tetap tersedia sebagai manajemen server.
Lihat bagian [8. Modul Toko Bunga](#8-modul-toko-bunga-baru) di bawah.

Versi ini jalan melawan **[LocalStack](https://localstack.cloud)** — emulator
AWS yang jalan lokal lewat Docker. Tidak perlu akun AWS asli, tidak perlu
Access Key/Secret Key sungguhan, dan **tidak ada form login** — app langsung
connect otomatis ke LocalStack pakai dummy credentials (`test`/`test`).

## 1. Persyaratan

- PHP 8.0+ dengan ekstensi `curl`, `json`, `mbstring`, `simplexml`
- Composer
- Docker + Docker Compose (untuk menjalankan LocalStack)

## 2. Jalankan LocalStack

Buat file `docker-compose.yml` di root project (kalau belum ada):

```yaml
version: "3.8"
services:
  localstack:
    image: localstack/localstack
    container_name: localstack
    ports:
      - "4566:4566"
    environment:
      - SERVICES=s3,ec2,cloudwatch
      - DEBUG=1
    volumes:
      - "./localstack-data:/var/lib/localstack"
```

Lalu jalankan:

```bash
docker compose up -d
```

Cek sudah jalan dengan `docker ps` (harus ada container `localstack`), atau
`curl http://localhost:4566/_localstack/health`.

## 3. Instalasi & jalankan app

```bash
cd aws-manager
composer install
php -S localhost:8000
```

Buka `http://localhost:8000` di browser — langsung masuk ke Dashboard,
tanpa login.

## 4. Catatan tentang LocalStack

- Semua konfigurasi endpoint LocalStack ada di satu tempat:
  `includes/aws_clients.php` (konstanta `LOCALSTACK_ENDPOINT`).
- **EC2 di LocalStack (edisi gratis) fiturnya terbatas** — instance yang
  dibuat cuma simulasi (state, tag, describe berfungsi normal), tidak
  benar-benar boot OS.
- **CloudWatch metrics** juga terbatas di edisi gratis; grafik monitoring
  CPU mungkin kosong/flat kalau LocalStack tidak menghasilkan data metrik.
- Data LocalStack tersimpan di folder `localstack-data/` (dari volume di
  `docker-compose.yml`) dan akan hilang kalau folder itu dihapus/container
  di-reset dengan `docker compose down -v`.
- Kalau suatu saat mau pindah ke AWS asli: tinggal hapus baris `endpoint`
  dan `use_path_style_endpoint` di `includes/aws_clients.php`, lalu ganti
  `currentCredentials()`/`currentRegion()` supaya baca dari input asli
  (misalnya form login atau environment variable) alih-alih nilai dummy.

## 5. Fitur

**S3**
- List, buat, hapus bucket
- Jelajah folder/objek (prefix-based)
- Upload, download, hapus file
- Buat folder
- Toggle izin akses bucket: Publik (read-only) / Privat

**EC2**
- List instance beserta status (running/stopped/dll)
- Launch instance baru (AMI, instance type, key pair, security group)
- Start / Stop / Reboot / Terminate
- Resize instance type (saat instance stopped)
- Kelola tag (tambah/hapus)
- Monitoring CPU utilization (CloudWatch, 3 jam terakhir)

## 6. Struktur Proyek

```
aws-manager/
├── index.php, dashboard.php     (login.php & logout.php cuma redirect stub)
├── s3/            (bucket & object management)
├── ec2/           (instance lifecycle, monitoring, tags, resize)
├── includes/      (aws_clients.php = konfigurasi LocalStack, layout partials)
├── assets/        (css, js)
├── docker-compose.yml
└── composer.json
```

## 7. Modul Toko Bunga (baru)

Aplikasi ini sekarang juga berfungsi sebagai **toko online penjualan bunga**,
dibangun di atas AWS Manager yang sudah ada:

**Storefront (pelanggan)** — `http://localhost:8000/toko/index.php`
- Katalog bunga dengan filter kategori & pencarian
- Halaman detail produk
- Keranjang belanja (session-based)
- Checkout (nama, telepon, alamat, metode bayar) → membuat pesanan & mengurangi stok
- Halaman konfirmasi pesanan dengan kode unik (mis. `BG-260710-3A25F`)

**Panel Admin** — menu baru "TOKO BUNGA" di sidebar dashboard
(`/admin/products/index.php` & `/admin/orders/index.php`)
- CRUD produk bunga (nama, kategori, harga, stok, deskripsi, foto, unggulan)
- **Foto produk otomatis diunggah ke S3** (bucket `flower-shop-images`,
  dibuat otomatis lewat LocalStack) memakai `getS3Client()` yang sama
  dengan modul S3 di atas — jadi foto produk juga akan terlihat kalau
  Anda buka bucket ini lewat `/s3/index.php`
- Kelola status pesanan (Menunggu Konfirmasi → Diproses → Dikirim → Selesai)
- Menu **EC2** (`/ec2/index.php`) tetap berdiri sendiri sebagai manajemen
  server, tidak digabung ke alur toko — sesuai fungsinya sebagai infrastruktur

**Data toko** (produk, pesanan) disimpan terpisah dari S3/EC2, di file SQLite
lokal `data/shop.sqlite` (dibuat & di-seed otomatis saat pertama kali
diakses, lewat `includes/db.php`). File ini sengaja di-`.gitignore`-kan.

**Struktur tambahan:**
```
toko/            (storefront: index, produk, keranjang, checkout, image proxy)
admin/products/  (CRUD produk + upload foto ke S3)
admin/orders/    (daftar & detail pesanan)
includes/db.php     (koneksi + skema SQLite)
includes/shop.php   (helper: rupiah, keranjang, integrasi S3 foto produk)
data/shop.sqlite    (dibuat otomatis, jangan di-commit)
```

Jalankan seperti biasa (`docker compose up -d` lalu `php -S localhost:8000`),
lalu buka `/toko/index.php` untuk sisi pelanggan atau `/dashboard.php` untuk
admin. Kalau LocalStack belum jalan, halaman katalog & keranjang tetap bisa
diakses (tidak perlu S3), tapi upload foto produk baru butuh LocalStack aktif.

## 8. Catatan

- Ini mode development/demo lokal — dummy credentials (`test`/`test`) memang
  disengaja dan aman karena tidak menyentuh AWS asli sama sekali.
- Kalau nanti project ini dipakai melawan AWS sungguhan, kembalikan mekanisme
  login + credentials asli (jangan hardcode dummy key seperti sekarang), dan
  jalankan di atas HTTPS.
