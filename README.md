# Sistem Manajemen PT UGIN

Aplikasi web internal untuk **PD. Ugin Sugianto** (usaha kayu, material bangunan, dan furnitur di Bandung). Dibangun menggunakan **Laravel 12+**, **PHP 8.3+**, **MySQL**, **Blade + Vite**, dan **Laravel Breeze (Blade)**.

## Fitur Utama

- **Dashboard**: Ringkasan kas masuk/keluar, saldo kas, nilai stok, gaji bulan berjalan, total piutang & utang, grafik 6 bulan terakhir, 5 transaksi terakhir, dan daftar stok menipis.
- **Transaksi Masuk & Keluar**: Pencatatan transaksi kas dengan nomor bukti otomatis (`TRX-0001`, dst.), filter tanggal/jenis/kategori/pencarian, dan integrasi otomatis mutasi stok.
- **Stok Barang**: Master barang, kartu riwayat mutasi stok (`masuk`, `keluar`, `penyesuaian`), peringatan stok menipis, dan pencegahan stok negatif.
- **Karyawan & Penggajian**: Data karyawan (`Aktif`, `Cuti`, `Nonaktif`), generate gaji bulanan untuk karyawan aktif tanpa duplikat, edit tunjangan/potongan, pembayaran gaji tercatat otomatis ke kas, serta cetak **Slip Gaji PDF**.
- **Piutang & Utang**: Ringkasan per pembeli/pemasok, riwayat saldo berjalan, pencatatan cicilan/pembayaran yang otomatis mencatat transaksi kas dan menolak nominal melebihi sisa.
- **Media Sosial**: Perencanaan dan kalender konten bulanan (`Rencana`, `Siap`, `Terbit`).
- **Pembukuan**: Buku Kas dengan saldo awal & saldo berjalan, Laporan Laba Rugi bulanan, serta ekspor **Excel (.xlsx)** dan **PDF**.
- **Peran & Hak Akses**:
  - `owner` (Pemilik): akses seluruh modul termasuk **Kelola Pengguna** & **Sinkronkan Google Sheets**.
  - `admin` (Admin): akses seluruh modul operasional kecuali **Kelola Pengguna** dan sinkronisasi Google Sheets.
  - `staf` (Staf): hanya dapat mengakses **Transaksi** dan **Stok** (akses langsung ke URL lain menghasilkan `403`).
  - Pembatasan percobaan masuk (*rate limit*) login maksimal **5 kali per menit**.
- **Impor Pembukuan & Sinkronisasi Google Sheets**:
  - Perintah CLI `php artisan import:pembukuan {path}` (dengan opsi `--dry-run`) untuk mengimpor sheet `Buku Kas`, `Piutang`, dan `Utang` dari berkas Excel tanpa memicu mutasi stok/kas ganda.
  - Sinkronisasi satu arah database → Google Sheets (satu tab per fitur) via `php artisan sheets:sync` atau tombol **Sinkronkan** di halaman Pembukuan (khusus pemilik).

---

## Kebutuhan Sistem

Pastikan perangkat/server memiliki versi berikut:

- **PHP** `>= 8.3` (disarankan PHP `8.4`) dengan ekstensi: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- **Composer** `>= 2.x`
- **Node.js** `>= 20.x` dan **npm**
- **MySQL** `>= 8.0` (atau MariaDB `>= 10.6`)

---

## Instalasi dari Nol (Lokal)

1. **Masuk ke direktori proyek dan instal dependensi PHP & JavaScript:**

   ```bash
   composer install
   npm install
   ```

2. **Salin berkas environment dan buat `APP_KEY`:**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   *(Di Windows PowerShell gunakan `Copy-Item .env.example .env`.)*

3. **Konfigurasi `.env`:**

   Sesuaikan pengaturan aplikasi, timezone, locale, database MySQL, dan akun pemilik awal pada `.env`:

   ```env
   APP_NAME="Sistem Manajemen PT UGIN"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id
   APP_FAKER_LOCALE=id_ID

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pd_ugin
   DB_USERNAME=root
   DB_PASSWORD=

   OWNER_NAME="Pemilik PT UGIN"
   OWNER_EMAIL="owner@pdugin.id"
   OWNER_PASSWORD="ganti-password-aman"
   ```

   Pastikan database `pd_ugin` sudah dibuat di MySQL sebelum menjalankan migrasi.

4. **Jalankan migrasi dan seeder awal:**

   ```bash
   php artisan migrate --seed
   ```

   Perintah ini membuat seluruh tabel dan akun `owner` sesuai `OWNER_EMAIL` dan `OWNER_PASSWORD` di `.env` beserta data contoh awal.

5. **Build aset frontend (Vite):**

   ```bash
   npm run build
   ```

6. **Jalankan server pengembangan lokal:**

   ```bash
   php artisan serve
   ```

   Buka `http://localhost:8000` di browser dan masuk menggunakan akun pemilik yang dikonfigurasi di `.env`.

---

## Impor Data Pembukuan Excel

Untuk mengimpor data sheet `Buku Kas`, `Piutang`, dan `Utang` dari berkas Excel (misalnya data simulasi `Pembukuan_PT_UGIN_Hebel_Agustus-Oktober_2026.xlsx`):

1. **Simulasi terlebih dahulu (`--dry-run`, tidak mengubah database):**

   ```bash
   php artisan import:pembukuan "/path/ke/Pembukuan_PT_UGIN_Hebel_Agustus-Oktober_2026.xlsx" --dry-run
   ```

2. **Jalankan impor sebenarnya:**

   ```bash
   php artisan import:pembukuan "/path/ke/Pembukuan_PT_UGIN_Hebel_Agustus-Oktober_2026.xlsx"
   ```

Catatan:
- Baris dengan `no_bukti` yang sudah ada di tabel target akan dilewati otomatis sehingga impor ulang tidak menggandakan data.
- Impor menulis langsung ke `transaksi`, `piutang`, dan `utang` dalam transaksi database tanpa memicu mutasi stok atau duplikasi transaksi kas.

---

## Setup Sinkronisasi Google Sheets (Opsional)

Fitur sinkronisasi Google Sheets bersifat opsional dan **aktif hanya jika** `GOOGLE_SHEETS_SPREADSHEET_ID` dan `GOOGLE_SHEETS_CREDENTIALS` diisi pada `.env`.

1. Buka [Google Cloud Console](https://console.cloud.google.com/), buat atau pilih project, lalu aktifkan **Google Sheets API**.
2. Buka menu **IAM & Admin → Service Accounts**, buat Service Account baru, lalu buat key bertipe **JSON** dan unduh berkasnya.
3. Simpan berkas JSON tersebut di lokasi aman di luar folder publik web (misalnya `storage/app/google-service-account.json` — sudah diabaikan di `.gitignore`).
4. Buat atau buka Google Spreadsheet target, salin **Spreadsheet ID** dari URL (`https://docs.google.com/spreadsheets/d/<SPREADSHEET_ID>/edit`), lalu klik **Bagikan / Share** ke alamat `client_email` milik Service Account dengan hak akses **Editor**.
5. Isi `.env`:

   ```env
   GOOGLE_SHEETS_SPREADSHEET_ID=isi_spreadsheet_id_anda
   GOOGLE_SHEETS_CREDENTIALS=storage/app/google-service-account.json
   ```

   *(Atau dapat juga diisi dengan JSON kredensial service account dalam satu baris.)*

6. Sinkronisasi dapat dijalankan melalui:
   - CLI: `php artisan sheets:sync`
   - Antarmuka web: tombol **Sinkronkan** di halaman **Pembukuan** (khusus akun `owner`).

Tab yang dibuat/diperbarui secara satu arah (database → Google Sheets): `Transaksi`, `Stok`, `Karyawan`, `Penggajian`, `Piutang`, `Utang`, dan `Media Sosial`.

---

## Menjalankan Pengujian

Pengujian otomatis menggunakan PHPUnit dengan database SQLite in-memory (konfigurasi di `phpunit.xml`):

```bash
php artisan test
```

---

## Cara Deploy ke Hosting / VPS

1. **Siapkan server (Ubuntu/Debian VPS contoh):**
   - Instal Nginx (atau Apache), PHP 8.4-FPM beserta ekstensi yang dibutuhkan, Composer, Node.js, dan MySQL.
   - Arahkan **Document Root** web server ke direktori `public/` proyek (bukan root proyek).

2. **Unggah/pull kode dan instal dependensi produksi:**

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```

3. **Siapkan `.env` produksi:**
   - Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda.com`.
   - Gunakan kredensial MySQL produksi dan password `OWNER_PASSWORD` yang kuat.
   - Jangan pernah menaruh berkas `.env` atau JSON Service Account di Git maupun direktori `public/`.

4. **Jalankan key, migrasi, cache, dan izin direktori:**

   ```bash
   php artisan key:generate --force
   php artisan migrate --force
   php artisan db:seed --force   # Hanya saat setup awal untuk akun owner
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

   Pastikan web server memiliki hak tulis ke `storage/` dan `bootstrap/cache/`:

   ```bash
   chown -R www-data:www-data storage bootstrap/cache
   chmod -R 775 storage bootstrap/cache
   ```

5. **Keamanan & Pemeliharaan:**
   - Aktifkan HTTPS (SSL/TLS via Certbot / Let's Encrypt).
   - Jadwalkan backup rutin database MySQL (`mysqldump`).
   - Pastikan latar belakang foto `public/images/bg.jpg` tersedia sebelum deploy.
