# TokoKasir

Sistem Point of Sale (POS) berbasis web untuk mendukung penjualan dan pengelolaan stok toko retail.
Proyek Capstone — Teknik Informatika, Universitas Nusantara PGRI Kediri, 2026.

**Teknologi:** Laravel 12 (PHP 8.2+, pola MVC) · Blade + Alpine.js · Tailwind CSS 4 · MySQL/MariaDB · Chart.js · DomPDF

---

## Cara menjalankan

### Alamat lokal tetap (Windows)

Klik dua kali `Jalankan-TokoKasir.bat`, lalu buka **<http://127.0.0.1:8000>**. Biarkan jendela
server tetap terbuka. Alamat ini sama di setiap laptop yang menjalankan aplikasi: tidak perlu
hosting online, tunnel, atau IP Wi-Fi. Jika port 8000 dipakai aplikasi lain, hentikan pemakainya
sebelum menjalankan TokoKasir. Server tidak berpindah ke port lain secara otomatis.

Jika memakai MySQL/MariaDB standar (misalnya XAMPP), jalankan database terlebih dahulu. Untuk
menjalankan dari PowerShell atau di sistem lain, gunakan perintah `php artisan serve` di bawah.

### 1. Prasyarat

- PHP 8.2+ dengan ekstensi `pdo_mysql`, `mbstring`, `xml`, `gd`, `zip`
- Composer 2, Node.js 20+, MySQL 8 / MariaDB 10.6+

### 2. Buat database

```bash
sudo mysql -e "CREATE DATABASE tokokasir CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'tokokasir'@'localhost' IDENTIFIED BY 'password_anda';
GRANT ALL ON tokokasir.* TO 'tokokasir'@'localhost';
CREATE DATABASE tokokasir_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL ON tokokasir_test.* TO 'tokokasir'@'localhost';"
```

Isi `DB_PASSWORD` pada file `.env` dengan password yang sama.

### 3. Instal & isi data

```bash
composer install
npm install && npm run build
cp .env.example .env        # lewati jika .env sudah ada
php artisan key:generate    # lewati jika APP_KEY sudah terisi
php artisan migrate --seed  # tabel + data demo 30 hari
php artisan serve --host=127.0.0.1 --port=8000 --tries=0 --no-reload
```

Buka <http://127.0.0.1:8000>. Agar bisa diakses dari tablet/komputer lain di jaringan yang sama:
`php artisan serve --host=0.0.0.0 --port=8000 --tries=0` lalu buka `http://<ip-komputer>:8000`.
Alamat `127.0.0.1` tidak dapat dipakai dari tablet/HP; untuk alamat LAN yang tetap, buat reservasi
IP laptop pada router. Scan kamera di perangkat lain memerlukan HTTPS (lihat *Scan kamera*).

### 4. Akun demo

| Peran | Email |
|---|---|
| Kasir | `kasir@tokokasir.test` (Siti) · `kasir2@tokokasir.test` (Budi) |
| Admin | `admin@tokokasir.test` |
| Pemilik Toko | `pemilik@tokokasir.test` |

Seeder membuat 37 produk, 4 supplier, ±800 transaksi, dan riwayat shift 30 hari terakhir
melalui service aplikasi, sehingga stok, kartu stok, dan laporan saling konsisten. Seeder juga
membuat jadwal shift 14 hari ke depan; kasir pertama mendapat jadwal 8 jam mulai jam saat seeder
dijalankan agar dapat langsung masuk. Di luar jadwal, tambahkan jadwal kasir lewat akun admin.
Untuk membuat ulang **database demo yang boleh dihapus**, gunakan `php artisan migrate:fresh --seed`.
Perintah itu menghapus data yang ada; jangan jalankan pada database hasil pindahan.

### 5. Pengujian

```bash
php artisan test
```

Pengujian memakai database `tokokasir_test` (lihat `phpunit.xml`), mencakup autentikasi & hak akses,
transaksi (harga dari server, stok kurang, transaksi ganda, uang kurang), shift & selisih kas, jadwal shift kasir,
barang masuk, penyesuaian stok, dan perhitungan laba.

## Akses dari jaringan lain lewat browser

### Tanpa domain sendiri: Tailscale Funnel

Gunakan [Tailscale Funnel](https://tailscale.com/docs/use-cases/application-testing/share-local-dev-server-with-internet)
untuk mendapat alamat HTTPS `*.ts.net`. Hanya laptop server yang perlu memasang dan masuk ke Tailscale;
penerima link tidak memerlukan aplikasi atau akun Tailscale.

1. Ganti kata sandi akun demo yang masih aktif. Pada `.env` laptop server, atur `APP_DEBUG=false`
   dan `TRUST_LOOPBACK_PROXY=true`. Jalankan `php artisan config:clear`, lalu mulai ulang server lokal.
2. Di terminal Administrator di laptop server, jalankan `tailscale funnel --bg http://127.0.0.1:8000`.
   Jika diminta, aktifkan Funnel melalui tautan yang ditampilkan. `tailscale funnel status` menampilkan
   alamat HTTPS yang bisa dibagikan. Atur `APP_URL` di `.env` ke alamat itu untuk tautan yang dibuat
   di luar permintaan browser, misalnya lewat perintah Artisan.
3. Buka alamat dari perangkat dengan jaringan yang berbeda. Pengunjung akan melihat halaman login
   TokoKasir. Laptop server harus tetap menyala, terhubung ke internet, dan menjalankan TokoKasir.

Alamat tetap selama memakai nama perangkat dan jaringan Tailscale yang sama. Bila pindah server,
konfigurasi Funnel di mesin tujuan dan pastikan nama DNS yang terbit sebelum membagikan tautan.

### Dengan domain sendiri: Cloudflare Tunnel

Gunakan [Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/get-started/) dengan domain
yang dikelola di Cloudflare. Laptop server tetap menjalankan TokoKasir pada `127.0.0.1:8000` dan
menjalankan `cloudflared`. HP atau laptop lain cukup membuka alamat HTTPS, tanpa memasang aplikasi.

1. Tentukan subdomain tetap, misalnya `kasir.namatoko.id`. Buat aplikasi
   [Cloudflare Access](https://developers.cloudflare.com/cloudflare-one/access-controls/applications/http-apps/self-hosted-public-app/)
   untuk subdomain tersebut dan izinkan pengguna yang memang boleh masuk, sebelum menerbitkan rute.
2. Pada `.env` laptop server, atur `APP_DEBUG=false`, `TRUST_LOOPBACK_PROXY=true`, dan
   `APP_URL=https://kasir.namatoko.id` (ganti dengan subdomain sendiri). Jalankan `php artisan config:clear`
   dan buka ulang server lokal. Jika database masih memakai akun demo, ubah kata sandinya sebelum
   memberi akses dari luar.
3. Jalankan konektor `cloudflared` sesuai instruksi untuk tunnel yang dibuat di Cloudflare. Buat
   rute aplikasi untuk subdomain di atas ke `http://127.0.0.1:8000`. Jangan simpan token tunnel
   di kode atau paket pindahan.
4. Dari HP dengan Wi-Fi dimatikan, buka alamat HTTPS dan uji bahwa Cloudflare meminta autentikasi,
   lalu halaman login TokoKasir terbuka untuk pengguna yang diizinkan.

Laptop server harus menyala dan terhubung ke internet. Jika pindah laptop, pasang kembali konektor
untuk tunnel yang sama agar subdomain tidak berubah. Alamat lokal tetap dapat dipakai di laptop server.

## Pindah ke laptop lain (kode dan data)

### Pulihkan data dari GitHub

Setelah `git pull`, arsip terenkripsi tersedia di `database/snapshots/tokokasir.zip.enc`.
Ambil `kunci-snapshot-tokokasir.txt` dari laptop sumber melalui jalur privat dan letakkan
di `storage/app/private` pada laptop tujuan. Jalankan perintah berikut dari folder proyek
di PowerShell:

```powershell
php database/snapshots/snapshot.php decrypt database/snapshots/tokokasir.zip.enc storage/app/private/tokokasir-restore.zip storage/app/private/kunci-snapshot-tokokasir.txt
Expand-Archive -LiteralPath storage/app/private/tokokasir-restore.zip -DestinationPath storage/app/private/tokokasir-restore
```

1. Nyalakan MySQL/MariaDB. Buat **database kosong dengan nama baru**, misalnya
   `tokokasir_pulihan`, lalu impor `storage/app/private/tokokasir-restore/tokokasir.sql` ke database itu
   melalui tab **Import** di phpMyAdmin.
2. Sesuaikan `DB_*` di `.env` dengan koneksi database tujuan. Jika `.env` atau dependensi belum
   tersedia, ikuti langkah instalasi di atas sampai pembuatan `APP_KEY`. Setelah impor,
   jalankan `php artisan config:clear` dan `php artisan migrate`.
3. Buat folder `public/images` jika belum ada dan salin `qris.png` dari folder hasil ekstrak ke
   folder tersebut. Jalankan aplikasi dan masuk dengan akun dari database sumber.

Snapshot memuat data saat ekspor, termasuk akun, produk, stok, jadwal, dan transaksi.
Konfigurasi toko yang ada di `.env` disalin secara privat bila diperlukan. Gunakan database
kosong untuk setiap pemulihan agar data di laptop tujuan tetap aman. Simpan kunci, ZIP hasil
dekripsi, dan hasil ekstrak di luar Git.

### Pulihkan data dari paket pindah

**Jika memakai paket pindah:** ekstrak ZIP ke folder biasa. Paket sudah berisi dependensi PHP dan
aset hasil build, jadi laptop tujuan tidak perlu Composer atau Node.js. Siapkan PHP 8.2+ dan
MySQL/MariaDB (misalnya XAMPP dengan PHP 8.2). Nyalakan MySQL, buat database kosong `tokokasir`,
lalu impor `storage/app/private/cadangan-tokokasir.sql` melalui phpMyAdmin atau klien MySQL.
Sesuaikan pengaturan `DB_*` di `.env` dengan koneksi database pada laptop tujuan.
Klik dua kali `Jalankan-TokoKasir.bat`;
launcher membuat `APP_KEY` hanya jika masih kosong. Masuk dengan akun dari database sumber.

**Jika menyalin sendiri:** ekspor database sumber sebagai SQL dan impor ke database kosong di
laptop tujuan. Salin kode beserta `composer.lock` dan `package-lock.json`; tidak perlu menyalin
`node_modules`, cache Laravel, atau folder data mentah MySQL/MariaDB. Jalankan `composer install`,
`npm ci`, dan `npm run build`. Salin `.env` secara pribadi, ubah koneksi database jika perlu, dan
pertahankan `APP_ENV=local` serta `APP_URL=http://127.0.0.1:8000`. Salin juga gambar QRIS jika ada.
Jalankan `php artisan migrate` jika versi aplikasi tujuan memiliki migrasi baru. Jangan jalankan
seeder saat memulihkan data lama. Hentikan transaksi pada laptop asal sebelum ekspor final supaya
tidak ada transaksi baru yang tertinggal. Simpan ZIP atau cadangan SQL secara pribadi.

---

## Pemetaan kebutuhan fungsional

| Kode | Use case | Aktor | Halaman / Kode |
|---|---|---|---|
| UC-01 | Login / Logout | Semua | `/login` · `Auth/LoginController` · middleware `role` |
| UC-02 | Transaksi penjualan | Kasir | `/kasir/transaksi` · `Kasir/PosController` · `resources/js/pos.js` · `Services/CheckoutService` |
| UC-03 | Pembayaran multi-metode | Kasir | Modal pembayaran (tunai / transfer / QRIS) |
| UC-04 | Cetak / simpan struk | Kasir | `/struk/{id}` (printer thermal 58/80 mm) · `/struk/{id}/pdf` |
| UC-05 | Kas awal & kas akhir (shift) | Kasir | `/kasir/shift/buka` · `/kasir/shift/tutup` · `Kasir/ShiftController` |
| – | Jadwal shift kasir | Admin, Pemilik | `/jadwal` · `ScheduleController` · middleware `jadwal` (`EnsureKasirSchedule`) |
| UC-06 | Produk & kategori | Admin | `/admin/produk` · `/admin/kategori` |
| UC-07 | Supplier | Admin | `/admin/supplier` |
| UC-08 | Barang masuk | Admin | `/admin/barang-masuk` · `Services/PurchaseService` |
| UC-09 | Penyesuaian stok | Admin | `/admin/stok` (kartu stok + form penyesuaian) |
| UC-10 | Akun pengguna | Admin | `/admin/pengguna` |
| UC-11 | Laporan penjualan | Pemilik | `/pemilik/laporan/penjualan` (+ ekspor CSV) |
| UC-12 | Stok & produk terlaris | Pemilik | `/pemilik/laporan/stok` · Dashboard |
| UC-13 | Laba & aktivitas kasir | Pemilik | `/pemilik/laporan/laba-kasir` |

## Catatan desain

- **Skema database** mengikuti ERD pada proposal (Gambar 3), termasuk nama kolom dan primary key
  (`user_id`, `product_id`, …). Kolom tambahan diberi komentar `tambahan` di
  `database/migrations/2026_10_23_000001_create_tokokasir_tables.php`, mis. `kode_transaksi`,
  `client_ref`, `stok_sebelum/stok_sesudah`, `kas_seharusnya`, `selisih`.
- **Keandalan transaksi:** penyimpanan transaksi, barang masuk, dan penyesuaian stok berjalan dalam
  `DB::transaction` dengan penguncian baris produk (`lockForUpdate`) agar stok tidak minus saat dua
  kasir menjual barang yang sama. Setiap checkout membawa `client_ref` (UUID) sehingga klik ganda
  atau kirim ulang saat koneksi putus tidak membuat transaksi ganda.
- **Harga** selalu diambil dari database saat checkout; harga beli disimpan per item transaksi
  sehingga laba historis tidak berubah ketika harga beli produk diperbarui.
- **Semua perubahan stok** melewati `Services/StockService` dan tercatat di `stock_movements`.
  Stok produk tidak dapat diedit langsung dari form produk.
- **Selisih kas** = kas akhir − (kas awal + penjualan tunai). Transfer dan QRIS tidak masuk laci.
- **Jadwal shift kasir** dibuat admin atau pemilik di `/jadwal` (per tanggal atau rentang tanggal dengan
  pilihan hari; jam selesai lebih kecil dari jam mulai berarti melewati tengah malam). Kasir:
  - hanya dapat masuk dan membuka shift mulai 15 menit sebelum jadwal hingga jadwal selesai;
    satu jadwal hanya untuk satu shift;
  - dapat keluar dari akun tanpa menutup shift atau meminta persetujuan. Waktu keluar dan status
    shift saat itu tercatat di **Dashboard Admin → Aktivitas masuk dan keluar kasir**. Saat kasir
    masuk lagi dengan shift masih terbuka, aktivitas muncul sebagai **Masuk kembali**. Tombol Keluar tidak
    menghitung kas akhir. Penutupan shift tetap tersedia mulai 15 menit sebelum jadwal selesai;
    bila kasir perlu menutup shift lebih awal, admin/pemilik mengubah jam selesai;
  - masih dapat bertransaksi hingga 15 menit setelah jadwal selesai, setelah itu hanya dapat
    menutup shift; sesi tanpa jadwal yang berlaku langsung diakhiri.

  Toleransi 15 menit diatur dengan `TOKO_JADWAL_TOLERANSI`. Halaman jadwal menampilkan kehadiran
  (hadir, terlambat, tidak hadir) berdasarkan jam buka/tutup shift yang sebenarnya.
- **Pembayaran transfer/QRIS** dicatat manual tanpa payment gateway, sesuai ruang lingkup.
  Letakkan gambar QRIS statis toko di `public/images/qris.png` agar tampil di layar pembayaran,
  dan atur nomor rekening pada `TOKO_REKENING` di `.env`.
- **Barcode scanner** bekerja sebagai keyboard: kolom pencarian di halaman kasir selalu fokus,
  kode yang dipindai + Enter langsung masuk keranjang. Pintasan: `F2` cari, `F9` bayar, `Esc` tutup.
- **Scan di halaman admin:** tombol **Scan Kamera** di **Tambah Produk** mengisi kode produk.
  Di **Barang Masuk**, scan produk aktif untuk menambah baris atau menaikkan jumlahnya. Scanner USB
  dan input manual tetap bisa dipakai melalui kolom barcode.
- **Scan kamera:** tombol kamera di halaman kasir memindai barcode (EAN-13/8, UPC-A/E, Code 128/39,
  QR) lewat kamera HP, tablet, atau webcam (`resources/js/barcode-scanner.js`). Produk langsung masuk
  keranjang dengan bunyi bip. Barcode yang tetap di depan kamera tidak ditambahkan berulang; jauhkan
  lalu arahkan lagi untuk menambah jumlah. Hanya area di dalam bingkai yang dipindai. Memakai
  `BarcodeDetector` bawaan browser bila ada (Chrome Android), selain itu ZXing (WebAssembly) yang
  disajikan dari server toko sendiri, sehingga tidak perlu internet. Kamera dimatikan selama
  pembayaran dan menyala lagi otomatis untuk transaksi berikutnya.

  Browser hanya mengizinkan kamera pada **HTTPS atau `localhost`**. Bila tablet/HP membuka aplikasi
  lewat `http://<ip-komputer>:8000`, pasang HTTPS di server. Untuk uji coba di Chrome Android: buka
  `chrome://flags/#unsafely-treat-insecure-origin-as-secure`, isi alamat aplikasi
  (mis. `http://192.168.1.10:8000`), pilih *Enabled*, lalu mulai ulang Chrome.
- **Keamanan:** password di-hash (bcrypt), CSRF, validasi input di server, pembatasan percobaan login,
  akun nonaktif langsung dikeluarkan dari sesi, dan URL dipaksa HTTPS saat `APP_ENV=production`.

## Identitas toko

Atur pada `.env`:

```dotenv
TOKO_NAMA="TokoKasir Mart"
TOKO_ALAMAT=
TOKO_TELEPON=
TOKO_REKENING=
TOKO_FOOTER="Terima kasih atas kunjungan Anda"
TOKO_JADWAL_TOLERANSI=15
```

## Struktur penting

```
app/
├── Http/Controllers/{Auth,Kasir,Admin,Pemilik}/   controller per aktor
├── Http/Middleware/EnsureRole.php, EnsureOpenShift.php
├── Models/                                       model sesuai ERD
├── Services/  CheckoutService, PurchaseService, StockService, ReportService
└── Support/   DateRange (filter periode laporan), Icons
resources/
├── views/{kasir,admin,pemilik,receipts,components,layouts}
└── js/  pos.js (halaman kasir), purchase-form.js, charts.js
database/seeders/   UserSeeder, CatalogSeeder, DemoHistorySeeder
tests/Feature/      AuthTest, CheckoutTest, ShiftTest, ScheduleTest, InventoryTest, ReportTest
```
