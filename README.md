# SIPADU

**Sistem Pengaduan Mahasiswa — Universitas Pamulang Kampus Serang**

![Tests](https://github.com/ItsGass/siPADU/actions/workflows/tests.yml/badge.svg)

SIPADU adalah website untuk menyampaikan pengaduan, saran, dan kritik mahasiswa. Mahasiswa (pelapor) dapat mengirim laporan, mengunggah bukti pendukung, dan memantau status penanganan. Proses penanganan melibatkan tiga tingkat peran:

- **Super Admin / Penanggung Jawab** — memvalidasi (ACC) hasil kerja admin atau mengembalikannya untuk revisi, mengelola akun pengguna, memantau log aktivitas admin dan pelapor, serta mengekspor rekapitulasi PDF.
- **Admin Kampus** — memverifikasi/menolak laporan, menangani pengaduan, menulis progres, dan mengunggah bukti penyelesaian untuk diajukan ke superadmin.
- **Mahasiswa / Pelapor** — mengirim pengaduan, saran, dan kritik, serta memantau status penanganan.

Setiap peran memiliki dashboard dan akses terpisah. Akun admin dan pelapor dibuat oleh superadmin melalui menu **Manajemen Pengguna**.

![Halaman utama SIPADU](docs/screenshots/home.png)

---

## Mulai Cepat (Windows)

Panduan ini untuk komputer yang sudah memiliki **Laragon**, **Git**, dan **Composer**. Kalau belum, lihat bagian [Persiapan](#persiapan).

### 1. Buka Laragon

Buka **Laragon**, lalu klik **Start All**. Pastikan **MySQL** berwarna hijau/running.

### 2. Buka terminal

Gunakan **Laragon Terminal** (tombol **Terminal** di Laragon) atau terminal di **VSCode**.

### 3. Clone dan setup

Jalankan perintah berikut satu per satu:

```bash
git clone https://github.com/ItsGass/siPADU.git
cd siPADU
.\setup.bat
```

`setup.bat` akan otomatis:

- membuat file `.env`,
- menginstall dependensi PHP,
- membuat application key,
- membuat database `sipadu`,
- membuat tabel dan mengisi data contoh.

> **Penting:** `setup.bat` akan mengosongkan database `sipadu` dan membuat ulang akun superadmin awal. Jalankan sekali saat pertama kali. Jangan jalankan lagi setelah ada data asli.

### 4. Jalankan aplikasi

```bash
.\start.bat
```

Browser akan terbuka otomatis di:

**http://127.0.0.1:8000**

Jangan tutup jendela terminal selama memakai aplikasi. Tekan `Ctrl+C` atau tutup jendelanya untuk menghentikan server.

> Kalau memakai **Command Prompt**, perintah `.\setup.bat` dan `.\start.bat` juga bisa ditulis `setup.bat` dan `start.bat`.

---

## Akun Awal

Seeder hanya membuat **satu akun superadmin**. Akun admin dan mahasiswa dibuat melalui menu **Manajemen Pengguna** di panel superadmin.

| Peran | Email | Password | Dashboard |
| --- | --- | --- | --- |
| Super Admin / Penanggung Jawab | `penanggungjawab@unpam.ac.id` | `password` | `/superadmin/dashboard` |

Setelah login, setiap peran otomatis diarahkan ke dashboard-nya masing-masing. Superadmin juga dapat membuka panel admin untuk membantu penanganan.

![Halaman login SIPADU](docs/screenshots/login.png)

> Ganti password akun superadmin sebelum aplikasi dipakai untuk data sungguhan.

---

## Panduan Singkat

### A. Membuat pengaduan (mahasiswa)

1. Buka **http://127.0.0.1:8000**.
2. Klik **Buat Pengaduan**.
3. Kalau belum punya akun, klik **Daftar sekarang** dan isi:
   - nama lengkap,
   - NIM,
   - program studi,
   - email,
   - password.
4. Login memakai akun yang baru dibuat.
5. Pilih kategori pengaduan:
   - Akademik
   - Fasilitas Kampus
   - Pelayanan Administrasi
   - Keuangan & Pembayaran
   - Dosen & Pembelajaran
   - Lainnya
6. Isi judul dan kronologi kejadian. Kronologi minimal 30 karakter.
7. Lokasi dan tanggal kejadian boleh dikosongkan.
8. Unggah bukti pendukung jika ada:
   - format JPG, PNG, WEBP, atau PDF,
   - maksimal 5 file,
   - maksimal 5 MB per file.
9. Aktifkan **Sembunyikan identitas saya (anonim)** kalau nama tidak ingin ditampilkan.
10. Klik **Kirim Pengaduan**.
11. Simpan **nomor tiket** yang muncul, contohnya `SPD-261027-A1B2C`.

![Formulir pengaduan](docs/screenshots/buat-pengaduan.png)

### B. Memantau pengaduan

- Buka menu **Pengaduan Saya** untuk melihat semua laporan.
- Klik salah satu laporan untuk melihat status dan riwayat penanganan (tanggapan admin dan superadmin).
- Buka **Cek Status** kalau ingin mengecek tanpa login.

### C. Cek status tanpa login

1. Buka menu **Cek Status**.
2. Masukkan nomor tiket, contoh `SPD-261027-A1B2C`.
3. Klik **Cek Status**.
4. Status dan riwayat penanganan akan ditampilkan.

![Halaman cek status](docs/screenshots/cek-status.png)

### D. Mengirim saran atau kritik

1. Login sebagai mahasiswa.
2. Buka menu **Saran & Kritik**.
3. Pilih jenis **Saran** atau **Kritik**.
4. Isi subjek dan pesan.
5. Aktifkan opsi anonim jika perlu.
6. Kirim.

### E. Memverifikasi & menangani pengaduan (admin)

1. Login memakai akun admin yang dibuat oleh superadmin.
2. Setelah login, admin diarahkan ke **/admin**.
3. Buka **Kelola Pengaduan** untuk:
   - mencari pengaduan,
   - memfilter berdasarkan status, kategori, atau admin penanggung jawab,
   - membuka detail laporan,
   - mengubah status verifikasi (`baru`, `diverifikasi`, `ditolak`) dan prioritas,
   - menulis tanggapan resmi.
4. Setelah laporan diverifikasi, admin menanganinya langsung melalui panel **Penanganan Pengaduan**: tulis **Catatan pengerjaan**, klik **Simpan Progres**, lalu unggah **Bukti penyelesaian** dan klik **Ajukan Validasi**.
5. Status berubah menjadi `menunggu_validasi` dan menunggu persetujuan superadmin.
6. Admin juga dapat membuka **Log Aktivitas Pengguna** untuk memantau aktivitas pelapor dan mengekspor rekapitulasi PDF.
7. Buka **Saran & Kritik** untuk meninjau saran/kritik mahasiswa.

![Dashboard admin](docs/screenshots/admin-dashboard.png)

> Admin **tidak** dapat langsung menandai pengaduan sebagai `selesai`. Penyelesaian wajib divalidasi oleh superadmin.

### F. Memvalidasi penyelesaian (superadmin)

1. Login memakai akun `penanggungjawab@unpam.ac.id`.
2. Dashboard superadmin menampilkan **Antrean Validasi**, rekap per bidang, kinerja admin, serta log aktivitas admin dan pelapor.
3. Buka salah satu pengaduan berstatus `menunggu_validasi`.
4. Periksa catatan dan bukti penyelesaian admin.
5. Klik **ACC & Tandai Selesai** untuk menyelesaikan, atau **Kembalikan ke Admin** dengan catatan revisi (minimal 10 karakter) sehingga status kembali ke `diproses`.
6. Buka **Rekap & Validasi** untuk memfilter berdasarkan status, bidang, admin, dan periode, lalu klik **Export PDF** untuk mengunduh laporan.

### G. Mengelola pengguna & log aktivitas (superadmin)

1. Buka **Manajemen Pengguna** untuk membuat, mengubah, atau menghapus akun superadmin, admin, dan mahasiswa.
2. Saat membuat akun, pilih role yang sesuai. Akun admin wajib memiliki bidang/unit; akun mahasiswa wajib memiliki NIM dan program studi.
3. Sistem mencegah penghapusan akun sendiri dan menghapus superadmin terakhir.
4. Buka **Log Aktivitas** untuk melihat aktivitas login, pembuatan pengaduan, saran/kritik, perubahan status, validasi, dan pengelolaan akun.

> Menghapus akun mahasiswa juga akan menghapus seluruh pengaduan miliknya. Pastikan data sudah diekspor sebelum menghapus.

---

## Alur Status Pengaduan

| Status | Arti | Penanggung |
| --- | --- | --- |
| `baru` | Pengaduan baru masuk dan belum diperiksa. | Admin |
| `diverifikasi` | Pengaduan sudah diperiksa dan dianggap valid. | Admin |
| `diproses` | Pengaduan sedang ditangani oleh admin kampus. | Admin |
| `menunggu_validasi` | Admin menyatakan selesai dan menunggu persetujuan superadmin. | Superadmin |
| `selesai` | Penyelesaian telah divalidasi superadmin. | — |
| `ditolak` | Pengaduan ditolak atau tidak dapat ditindaklanjuti. | — |

Alur normal:

```text
baru -> diverifikasi -> diproses
     -> (admin ajukan validasi) -> menunggu_validasi
     -> (superadmin ACC) -> selesai
```

Jika hasil kerja belum sesuai, superadmin dapat mengembalikan laporan:

```text
menunggu_validasi -> (superadmin kembalikan + catatan revisi) -> diproses
```

Pengaduan juga dapat berakhir di `ditolak` setelah diverifikasi oleh admin.

---

## Persiapan

Minimal yang dibutuhkan:

- **Windows 10/11**
- **Laragon Full** — sudah berisi PHP, MySQL, dan Composer.
- **Git** — untuk clone repository.
- **Browser** — Chrome, Edge, Firefox, atau lainnya.

Opsional:

- **VSCode** — untuk membuka dan mengedit kode.
- **Node.js 20+** — hanya diperlukan kalau ingin mengubah tampilan/CSS/JavaScript. Untuk menjalankan aplikasi saja, Node.js **tidak wajib** karena hasil build sudah disertakan di folder `public/build`.

### Kalau laptop masih benar-benar kosong

1. Install **Laragon Full**:
   - Buka https://laragon.org/download/
   - Pilih **Laragon Full** (bukan versi Lite).
   - Jalankan installer, klik **Next** sampai **Finish**.
2. Install **Git**:
   - Buka https://git-scm.com/download/win
   - Download installer Windows, lalu klik **Next** sampai **Install**.
3. Buka **Laragon**, klik **Start All**.
4. Buka **Laragon Terminal**, lalu cek ketiga perintah ini:

   ```bash
   php -v
   composer --version
   git --version
   ```

   Kalau ketiganya menampilkan versi, lanjut ke bagian **Mulai Cepat**.
5. VSCode **tidak wajib** untuk menjalankan aplikasi. Node.js juga **tidak wajib**.

### Kalau belum punya Git

Download repository dalam bentuk ZIP:

1. Buka https://github.com/ItsGass/siPADU
2. Klik tombol hijau **Code**.
3. Pilih **Download ZIP**.
4. Extract ke folder, misalnya `C:\laragon\www\siPADU`.
5. Buka terminal di folder tersebut, lalu jalankan `.\setup.bat` dan `.\start.bat`.

### Kalau PHP atau Composer tidak dikenali

Gunakan **Laragon Terminal**, bukan Command Prompt biasa. Laragon Terminal sudah mengatur PATH untuk PHP dan Composer.

`setup.bat` juga sudah mencoba mencari PHP dan Composer di lokasi default Laragon:

```text
C:\laragon\bin\php\php-*\php.exe
C:\laragon\bin\composer\composer.bat
```

---

## Cara Manual (Kalau setup.bat Gagal)

Kalau `setup.bat` tidak berjalan, ikuti langkah berikut dari terminal di folder project.

### 1. Salin file environment

```bash
copy .env.example .env
```

### 2. Install dependensi PHP

```bash
composer install
```

### 3. Buat application key

```bash
php artisan key:generate
```

### 4. Buat database

Cara otomatis:

```bash
php scripts/create-database.php
```

Atau lewat **phpMyAdmin**:

1. Buka Laragon → **Database**.
2. Buat database bernama `sipadu`.
3. Pilih collation `utf8mb4_unicode_ci`.

### 5. Buat tabel dan data contoh

```bash
php artisan migrate:fresh --seed
```

### 6. Jalankan server

```bash
php artisan serve
```

Buka **http://127.0.0.1:8000**.

### Kalau password MySQL tidak kosong

Secara default Laragon memakai user `root` tanpa password. Kalau MySQL Anda memakai password, edit file `.env`:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sipadu
DB_USERNAME=root
DB_PASSWORD=password_mysql_anda
```

Lalu jalankan ulang:

```bash
php scripts/create-database.php
php artisan migrate:fresh --seed
```

---

## Troubleshooting

### `PHP tidak ditemukan` atau `Composer tidak ditemukan`

- Buka **Laragon Terminal**, lalu jalankan `setup.bat` dari sana.
- Pastikan Laragon sudah terinstall lengkap.
- Tutup terminal lama, buka terminal baru, lalu coba lagi.

### `Gagal membuat database` / `Connection refused`

- Buka Laragon, klik **Start All**.
- Pastikan MySQL berjalan dan port `3306` tidak dipakai aplikasi lain.
- Coba buka phpMyAdmin dari Laragon.

### `Access denied for user 'root'`

- Buka `.env`.
- Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` dengan akun MySQL Anda.
- Jalankan lagi `php scripts/create-database.php`.

### `Unknown database 'sipadu'`

Database belum dibuat. Jalankan:

```bash
php scripts/create-database.php
php artisan migrate:fresh --seed
```

### Port 8000 sudah dipakai

Tutup terminal lain yang sedang menjalankan `php artisan serve`, lalu jalankan `start.bat` lagi.

Alternatif, jalankan manual di port lain:

```bash
php artisan serve --port=8001
```

Lalu buka `http://127.0.0.1:8001`.

### `Vite manifest not found`

Folder `public/build` hilang atau belum dibangun. Kalau Node.js tersedia:

```bash
npm install
npm run build
```

Kalau tidak ingin memakai Node.js, clone ulang repository karena folder `public/build` sudah disertakan di repo.

### Halaman blank atau error 500

Jalankan:

```bash
php artisan optimize:clear
```

Lalu cek log:

```text
storage/logs/laravel.log
```

### `Class not found`

Jalankan:

```bash
composer dump-autoload
php artisan optimize:clear
```

### Ingin mengulang setup dari awal

> **Peringatan:** perintah ini menghapus semua data di database `sipadu`.

```bash
php artisan migrate:fresh --seed
```

### PowerShell menolak `npm.ps1`

Gunakan `npm.cmd`:

```bash
npm.cmd install
npm.cmd run build
```

---

## Untuk Pengembang

### Menjalankan dalam mode pengembangan

```bash
composer install
npm install
php artisan serve
npm run dev
```

### Build aset frontend

```bash
npm run build
```

### Menjalankan test

Test memakai database MySQL `sipadu_testing`.

Buat database testing:

```bash
php scripts/create-database.php sipadu_testing
```

Jalankan test:

```bash
php artisan test
```

> **Catatan:** `phpunit.xml` menyetel `DB_PASSWORD=""`. Jika MySQL Anda memakai password, jalankan test dengan override, misalnya:
>
> ```bash
> DB_PASSWORD=password_mysql_anda php artisan test
> ```
>
> Di PowerShell:
>
> ```powershell
> $env:DB_PASSWORD="password_mysql_anda"; php artisan test
> ```

Atau jalankan semua pemeriksaan:

```bash
composer ci:check
```

### GitHub Actions

Workflow `.github/workflows/tests.yml` otomatis:

- menyiapkan PHP 8.3 dan Node.js 22,
- menjalankan service MySQL 8,
- membuat database `sipadu` dan `sipadu_testing`,
- menginstall dependensi,
- menjalankan Pint, PHPStan, dan Pest.

---

## Struktur Folder Penting

| Lokasi | Isi |
| --- | --- |
| `app/` | Logika aplikasi, model, dan Livewire component (termasuk `SuperAdmin/` dan `Admin/`). |
| `resources/views/` | Tampilan halaman dan komponen Blade. |
| `routes/web.php` | Daftar route publik serta area pelapor, admin, dan superadmin. |
| `app/Http/Middleware/EnsureUserHasRole.php` | Middleware isolasi akses berbasis role. |
| `app/Services/ActivityLogger.php` | Pencatatan log aktivitas pengguna. |
| `database/seeders/DatabaseSeeder.php` | Membuat satu akun superadmin awal. |
| `public/build/` | Hasil build CSS/JS yang sudah disertakan. |
| `storage/app/private/` | Bukti pengaduan yang disimpan privat. |
| `setup.bat` | Setup otomatis untuk Windows. |
| `start.bat` | Menjalankan server lokal dan membuka browser. |
| `docs/screenshots/` | Gambar untuk dokumentasi. |

---

## Keamanan

- File `.env` tidak ikut di-commit. Jangan pernah membagikan isi `.env`.
- Bukti pengaduan disimpan di `storage/app/private` dan hanya bisa diakses pemilik laporan, admin, atau superadmin.
- Bukti penyelesaian dari admin juga disimpan privat dan diakses lewat controller ber-otorisasi.
- Akses antar peran dipisahkan dengan middleware `role`; pengguna tidak dapat membuka halaman peran lain.
- Setiap login dan perubahan data penting dicatat pada tabel `activity_logs`.
- Ganti password akun superadmin sebelum dipakai untuk data sungguhan.
- Untuk penggunaan produksi:
  - set `APP_ENV=production`,
  - set `APP_DEBUG=false`,
  - gunakan password database yang kuat,
  - gunakan layanan email sungguhan,
  - pasang HTTPS.

---

## Teknologi

- Laravel 13
- Livewire 4
- Flux UI 2
- Tailwind CSS 4 + Vite
- MySQL 8
- Pest
- barryvdh/laravel-dompdf (export PDF)

---

Dibuat untuk **Universitas Pamulang Kampus Serang**.
