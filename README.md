# SIMAGANG - Kejaksaan Negeri Sleman

Sistem Informasi Pendaftaran dan Manajemen Magang, PKL, serta Layanan Kegiatan Mahasiswa/Siswa pada **Kejaksaan Negeri Sleman**. Aplikasi ini mengelola alur pendaftaran pemohon dari halaman publik, verifikasi dokumen persyaratan, pemantauan kuota gelombang *First-Come, First-Served* (FCFS), penempatan serta rotasi pembimbing/bidang, hingga pengarsipan siklus periode dan ekspor laporan PDF.

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Panduan Penggunaan Sistem](#panduan-penggunaan-sistem)
  - [Alur Pemohon](#alur-pemohon)
  - [Alur Admin](#alur-admin)
  - [Siklus Status Pengajuan](#siklus-status-pengajuan)
- [Peran dan Hak Akses](#peran-dan-hak-akses)
- [Tech Stack](#tech-stack)
- [Struktur Direktori dan Dokumentasi Terkait](#struktur-direktori-dan-dokumentasi-terkait)
- [Instalasi dan Menjalankan Secara Lokal](#instalasi-dan-menjalankan-secara-lokal)
- [Akun Demo](#akun-demo)
- [Penjadwalan Otomatis](#penjadwalan-otomatis)
- [Pengujian dan Kualitas Kode](#pengujian-dan-kualitas-kode)
- [Troubleshooting Umum](#troubleshooting-umum)
- [Checklist Deployment Produksi](#checklist-deployment-produksi)
- [Pengembang dan Kredit](#pengembang-dan-kredit)
- [Lisensi](#lisensi)

---

## Fitur Utama

### 1. Landing Page Publik (`/`)
- Informasi layanan aktif: **Magang Hukum (S1)**, **Magang/PKL Non-Hukum & SMA/SMK**, serta layanan non-kuota sepanjang tahun (**Penelitian**, **Penkum/Luhkum**, **Pendampingan Pengadilan Semu**).
- Pemantauan kuota periode aktif secara *real-time* beserta jadwal pendaftaran dan pelaksanaan magang.
- Daftar program studi/jurusan mitra, rincian berkas persyaratan dinamis per kategori, alur pendaftaran, dan FAQ.

### 2. Portal Pemohon (`/portal`)
- Registrasi akun, manajemen profil/biodata akademik, serta pembaruan kata sandi aman (memerlukan kata sandi saat ini dan rotasi sesi).
- Pengajuan layanan secara **individu (1 peserta)** dengan penomoran otomatis harian berformat `YYYYMMDD-NNN`.
- Unggah dan unggah ulang dokumen persyaratan pada disk privat (`storage/app/private`) sesuai aturan tipe file dan ukuran per kategori.
- Pemantauan status verifikasi, riwayat penempatan/pembimbing, dan notifikasi dalam aplikasi.

### 3. Panel Administrasi (`/admin`)
- **Dashboard**: ringkasan metrik status pendaftar, sebaran per bidang/seksi, kategori pengajuan, serta monitoring kuota dual-pool (`Magang Hukum` dan `Magang/PKL Non-Hukum & SMA/SMK`).
- **Verifikasi Berkas**: pemeriksaan dokumen privat ter-sandbox (`Content-Security-Policy` + MIME validation), permintaan perbaikan berkas, dan persetujuan pengajuan sesuai sisa kuota pool serta verifikasi KRS Semester 5 (untuk S1 Hukum).
- **Kelola Pendaftar & Peserta**: pencarian, filter PRG berbasis sesi, tampilan detail dengan aksi **Edit Lengkap** untuk pembaruan data pemohon dan pengajuan (status dikelola otomatis oleh sistem), serta penghapusan pendaftaran beserta pembersihan berkas privat.
- **Penempatan & Rotasi**:
  - **Magang Hukum**: penempatan dan *Random Picker* 1:1 ke Jaksa Pembimbing dengan rotasi berkala 2 mingguan serta transisi otomatis status `penempatan` menjadi `berlangsung` hingga `selesai`.
  - **Non-Hukum & SMA/SMK**: penempatan manual langsung ke Bidang / Subbagian tanpa Jaksa Pembimbing.
- **Laporan & Cetak PDF**: rekapitulasi peserta dan pengajuan dengan filter PRG berbasis sesi serta ekspor cetak PDF (`/admin/reports` & `/admin/reports/print`).
- **Master Data & Sistem**: Periode & Kuota (termasuk *Reset Siklus*, arsip `period_histories`, serta ekspor PDF per periode), Kategori Pengajuan (termasuk whitelist program studi & rincian berkas PDF gabungan), Program Studi & Jurusan, Jenis Dokumen, Aturan Persyaratan, Jaksa Pembimbing, Manajemen Bidang, serta Pengguna Staf (`super_admin`).

---

## Panduan Penggunaan Sistem

### Alur Pemohon

1. **Daftar Akun (`/register`)**: Buat akun pemohon dengan mengisi nama lengkap, email aktif, nomor WhatsApp, tempat/tanggal lahir, jenis kelamin, alamat, dan kata sandi. Setelah pendaftaran berhasil, sistem otomatis masuk ke Portal Pemohon (`/portal`).
2. **Lengkapi Profil (`/portal/profile`)**: Buka menu **Profil Akun** untuk melengkapi biodata akademik (jenjang pendidikan `S1`, `D3`, `D4`, `SMA`, atau `SMK`, nama kampus/sekolah, NIM/NISN, fakultas untuk mahasiswa, program studi/jurusan, serta semester bagi mahasiswa).
3. **Ajukan Layanan & Unggah Berkas (`/portal/applications/create`)**: Buka menu **Ajukan Layanan**, pilih kategori kegiatan yang sesuai dengan profil serta periode aktif (untuk layanan Magang/PKL), isi detail pengajuan, lalu unggah dokumen persyaratan yang diwajibkan. Pengajuan tersimpan dengan nomor registrasi `YYYYMMDD-NNN` dan status awal `diajukan`.
4. **Pantau Status & Perbaiki Berkas (`/portal/applications` & `/portal/notifications`)**: Pantau perkembangan pengajuan melalui menu **Riwayat Pengajuan** atau **Notifikasi**. Jika ada berkas yang ditolak (`perlu_perbaikan`), buka detail pengajuan untuk membaca catatan Admin dan mengunggah ulang dokumen perbaikan. Setelah semua dokumen yang ditolak diperbarui, status pengajuan otomatis kembali menjadi `diajukan` untuk diverifikasi ulang.
5. **Lihat Penempatan & Jadwal (`/portal/assignments`)**: Setelah pengajuan berstatus `disetujui` dan dijadwalkan oleh Admin (`penempatan` atau `berlangsung`), lihat Bidang/Subbagian tujuan, Jaksa Pembimbing (khusus Magang Hukum), serta jadwal rotasi pada menu **Penugasan** atau halaman detail pengajuan.

### Alur Admin

1. **Atur Periode & Kuota (`/admin/periods`)**: Buka menu **Periode & Kuota** untuk mengaktifkan gelombang pendaftaran, mengatur tanggal pendaftaran dan pelaksanaan magang, serta menetapkan kapasitas kuota dual-pool (`Magang Hukum` dan `Magang/PKL Non-Hukum & SMA/SMK`). Gunakan aksi *Reset Siklus* bila gelombang telah selesai untuk mengarsipkan rekapitulasi ke **Histori Periode** (`/admin/period-histories`).
2. **Verifikasi Berkas (`/admin/verifications`)**: Buka menu **Verifikasi Berkas** (badge angka di sidebar menunjukkan jumlah pengajuan yang menunggu pemeriksaan). Telaah dokumen atau PDF gabungan secara aman, lalu tentukan status per dokumen (`sah` / Diterima atau `ditolak` beserta alasan). Jika ada dokumen yang perlu diperbaiki pemohon, klik **Minta Perbaikan** (`perlu_perbaikan`), atau tolak pengajuan secara permanen (`ditolak`).
3. **Setujui Pengajuan (`/admin/verifications/{registration}`)**: Setelah seluruh dokumen wajib berstatus `sah` (termasuk verifikasi berkas **KRS Semester 5** untuk kategori **Magang Hukum**) dan kuota periode masih tersedia, setujui pengajuan hingga status berubah menjadi `disetujui`.
4. **Penempatan Jaksa atau Bidang (`/admin/placements`)**: Buka menu **Penempatan & Rotasi** untuk mengelola peserta yang sudah disetujui:
   - **Magang Hukum**: Jalankan **Random Picker** (otomatis penuh atau semi-otomatis) maupun penempatan manual untuk memasangkan 1 peserta dengan 1 Jaksa Pembimbing pada siklus rotasi 14 hari dengan aturan tanpa pengulangan mentor (*no-repeat*).
   - **Non-Hukum & SMA/SMK**: Tempatkan peserta secara manual langsung ke Bidang / Subbagian tanpa Jaksa Pembimbing sesuai rekomendasi kebutuhan bidang.
5. **Pantau Rotasi & Cetak Laporan PDF (`/admin/placements` & `/admin/reports`)**: Pantau masa rotasi berjalan, selesaikan rotasi yang berakhir atau tandai peserta telah selesai magang (`selesai`), lalu cetak rekapitulasi laporan PDF melalui `/admin/reports` maupun cetak per periode di menu **Periode & Kuota** / **Histori Periode**.

### Siklus Status Pengajuan

| Kode Status | Label di Aplikasi | Arti dan Tindak Lanjut |
|---|---|---|
| `diajukan` | Diajukan | Pengajuan baru dikirim oleh pemohon (atau hasil unggah ulang revisi) dan sedang menunggu verifikasi berkas oleh Admin. |
| `perlu_perbaikan` | Perlu Perbaikan | Satu atau lebih dokumen ditolak Admin; pemohon wajib membaca catatan revisi dan mengunggah ulang dokumen melalui Portal. |
| `ditolak` | Ditolak | Pengajuan ditolak secara permanen oleh Admin (tidak memenuhi persyaratan atau alasan administratif lainnya) dan kuota dilepas. |
| `disetujui` | Disetujui | Seluruh dokumen dinyatakan sah dan kuota tersedia; untuk layanan Magang/PKL, peserta masuk ke antrean penempatan. |
| `penempatan` | Penempatan | Peserta telah ditetapkan ke Jaksa Pembimbing atau Bidang/Subbagian untuk tanggal mulai penempatan yang akan datang. |
| `berlangsung` | Berlangsung | Peserta sedang aktif menjalani masa magang atau kegiatan (aktif otomatis ketika tanggal mulai penempatan tiba). |
| `selesai` | Selesai | Masa magang atau seluruh rangkaian rotasi peserta telah diselesaikan. |

> **Catatan skema basis data:** Kolom `registrations.status` juga menyediakan nilai `draft` dan `terverifikasi` untuk kompatibilitas skema, sedangkan status per dokumen (`registration_documents.status`) menggunakan `pending` (*Menunggu Telaah*), `sah` (*Diterima*), dan `ditolak` (*Ditolak*).

```mermaid
flowchart LR
    A["diajukan (Menunggu Verifikasi)"] -->|"Berkas ditolak"| B["perlu_perbaikan"]
    B -->|"Pemohon unggah ulang"| A
    A -->|"Ditolak permanen"| C["ditolak"]
    B -->|"Ditolak permanen"| C
    A -->|"Berkas sah dan kuota tersedia"| D["disetujui"]
    D -->|"Penempatan jadwal mendatang"| E["penempatan"]
    D -->|"Penempatan langsung aktif"| F["berlangsung"]
    E -->|"Memasuki tanggal mulai"| F
    F -->|"Masa kegiatan selesai"| G["selesai"]
```

---

## Peran dan Hak Akses

Aplikasi menggunakan tiga peran utama (`pemohon`, `admin`, `super_admin`) dengan middleware global `ForcePasswordChange` dan `SecurityHeaders` pada grup `web`, serta validasi akun aktif (`is_active = true`) dan non-terhapus (`EnsureApplicantRole` dan `EnsureAdminRole`) yang didefinisikan pada `routes/web.php`:

| Modul / Grup Route | Prefix / Endpoint & Middleware | Pemohon (`pemohon`) | Admin Staf (`admin`) | Super Admin (`super_admin`) |
|---|---|---|---|---|
| Landing Page & Autentikasi | `/`, `/login`, `/register`, `/logout` (Publik; `POST /register` dibatasi `throttle:6,1`) | Ya | Ya | Ya |
| Ganti Kata Sandi | `/password/change` (`middleware: auth`; `POST` dibatasi `throttle:6,1`) | Ya | Ya | Ya |
| Portal Pemohon: Beranda, Profil & Notifikasi | `/portal`, `/portal/profile` (`PUT` `throttle:10,1`), `/portal/notifications*` (`middleware: ['auth', 'applicant']`) | Ya (data sendiri) | Tidak (`403`) | Tidak (`403`) |
| Portal Pemohon: Pengajuan, Berkas & Penugasan | `/portal/applications*`, `/portal/assignments` (`middleware: ['auth', 'applicant']`) | Ya (data sendiri) | Tidak (`403`) | Tidak (`403`) |
| Dashboard & Notifikasi Admin | `/admin`, `/admin/notifications` (`middleware: ['web', 'admin']`) | Tidak (`403`) | Ya | Ya |
| Kelola Pendaftar, Verifikasi & Stream Dokumen Privat | `/admin/registrations*`, `/admin/verifications*`, `/admin/documents/stream/{document}` (`middleware: ['web', 'admin']`) | Tidak (`403`; stream dokumen hanya milik sendiri) | Ya | Ya |
| Penempatan, Rotasi Jaksa & Laporan PDF | `/admin/placements*`, `/admin/reports*` (`middleware: ['web', 'admin']`) | Tidak (`403`) | Ya | Ya |
| Master Data & Konfigurasi Sistem | `/admin/periods*`, `/admin/period-histories*`, `/admin/categories*`, `/admin/study-programs*`, `/admin/document-types*`, `/admin/documents*`, `/admin/jaksa-mentors*`, `/admin/departments*` (`middleware: ['web', 'admin']`) | Tidak (`403`) | Ya | Ya |
| Manajemen Pengguna Staf & RBAC | `/admin/staff*` (`middleware: ['web', 'admin', 'admin:super_admin']`) | Tidak (`403`) | Tidak (`403`) | Ya (Eksklusif) |

---

## Tech Stack

- **Backend**: PHP `^8.3`, Laravel Framework `^13.17`
- **Database**: MySQL (pengembangan & produksi), SQLite `:memory:` (lingkungan uji otomatis)
- **Frontend**: Blade, Tailwind CSS `^4.0`, Vite `^8.0` (`laravel-vite-plugin ^3.1`)
- **Testing & Code Quality**: Pest PHP `^5.3`, Laravel Pint `^1.27`

---

## Struktur Direktori dan Dokumentasi Terkait

```text
.
├── app/         # Console command, Controller, Middleware, Request, Model, Service, dan Support
├── config/      # Konfigurasi Laravel dan pengaturan terpusat (termasuk config/attribution.php)
├── database/    # Migrations, Seeders, dan Factories basis data
├── docs/        # Dokumentasi engineering dan analisis arsitektur aplikasi
├── public/      # Entry point publik (index.php), aset statis, dan hasil build Vite (public/build)
├── resources/   # Template Blade (views/), stylesheet Tailwind (css/), dan JavaScript (js/)
├── routes/      # Definisi rute web (routes/web.php) dan scheduler konsol (routes/console.php)
└── tests/       # Automated test suite berbasis Pest PHP (Feature/ dan Unit/)
```

### Dokumentasi Terkait
- [Catatan Engineering dan Guardrail Anti-Regresi](docs/CATATAN_ENGINEERING.md)
- [Analisis Alur Registrasi dan Profil Pemohon](docs/ANALISIS_ALUR_REGISTRASI_DAN_PROFIL_PEMOHON.md)

---

## Instalasi dan Menjalankan Secara Lokal

### Prasyarat
- PHP `>= 8.3` (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`)
- Composer
- Node.js & npm
- MySQL Server (atau MariaDB yang kompatibel)

### Langkah Setup

1. **Salin konfigurasi environment dan buat database**
   ```bash
   cp .env.example .env
   ```
   Sesuaikan koneksi database di `.env` (bawaan `.env.example` mengarah ke MySQL `127.0.0.1:3306`, nama database `magangkejaksle`).

2. **Pasang dependensi PHP dan Node.js**
   ```bash
   composer install
   npm install
   ```

3. **Generate application key, migrasi, dan seeding awal**
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```
   > **Catatan:** Pada `APP_ENV=local`, `DatabaseSeeder` juga menjalankan `ComprehensiveFeatureSeeder` untuk mengisi data contoh lengkap.

4. **Build aset frontend**
   ```bash
   npm run build
   ```

5. **Jalankan server pengembangan**
   ```bash
   composer run dev
   ```
   Perintah di atas menjalankan `php artisan serve`, `php artisan queue:listen --tries=1`, dan `npm run dev` secara bersamaan. Jika menjalankan server PHP secara terpisah tanpa `npm run dev`, pastikan `npm run build` sudah dijalankan dan file `public/hot` tidak ada.

---

## Akun Demo

`Database\Seeders\UserSeeder` hanya membuat akun bawaan apabila aplikasi berjalan pada environment `local` atau `testing`:

| Peran | Email | Password |
|---|---|---|
| Super Admin (`super_admin`) | `admin@kejaksaan.go.id` | `password` |
| Admin Staf (`admin`) | `admin.staf@kejaksaan.go.id` | `password` |
| Pemohon (`pemohon`) | `pemohon@mahasiswa.ac.id` | `password` |

---

## Penjadwalan Otomatis

Aplikasi mendaftarkan command otomatis di `routes/console.php`:
- `placements:auto-rotate`: dijalankan setiap hari pukul `00:05` untuk menyelesaikan rotasi/masa magang yang berakhir dan memproses rotasi peserta berikutnya.

Jalankan scheduler Laravel secara berkala di server melalui cron tiap menit:
```bash
* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1
```

---

## Pengujian dan Kualitas Kode

```bash
# Jalankan seluruh test suite (Pest)
php artisan test

# Atau melalui skrip Composer (membersihkan cache config terlebih dahulu)
composer test

# Cek standar format kode PHP (Laravel Pint)
php vendor/bin/pint --test
```

> Pengujian di `phpunit.xml` menggunakan SQLite `:memory:` (`array` cache & session). Untuk memverifikasi locking MySQL (`SELECT ... FOR UPDATE`), uji juga skenario konkurensi langsung terhadap database MySQL.

---

## Troubleshooting Umum

### 1. CSS/JS tidak termuat atau tampilan berantakan saat `npm run dev` tidak berjalan
File penanda dev server Vite (`public/hot`) masih tertinggal sehingga Laravel mengarahkan permintaan aset ke server dev yang sedang mati. Hapus `public/hot` lalu jalankan build aset lokal:
```bash
# Linux / macOS / Git Bash
rm -f public/hot && npm run build
```
```powershell
# Windows PowerShell
Remove-Item -Force public/hot -ErrorAction SilentlyContinue; npm run build
```

### 2. Error koneksi MySQL `SQLSTATE[HY000] [2002]`
Service MySQL/MariaDB belum aktif atau konfigurasi database di `.env` tidak cocok. Pastikan layanan MySQL sudah berjalan, database `magangkejaksle` sudah dibuat, serta nilai `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `.env` sudah sesuai.

### 3. Perubahan view Blade, route, atau konfigurasi tidak muncul
Cache view, konfigurasi, atau route masih tersimpan. Bersihkan seluruh cache Laravel dengan perintah:
```bash
php artisan optimize:clear
```

---

## Checklist Deployment Produksi

- Atur `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_ENCRYPT=true`, serta `SESSION_SECURE_COOKIE=true` (saat menggunakan HTTPS).
- Jalankan `npm run build` sebelum deploy dan pastikan berkas dev Vite (`public/hot`, `public/fonts-manifest.dev.json`) tidak berada di server produksi.
- Jalankan migrasi dan optimasi cache Laravel:
  ```bash
  php artisan migrate --force
  php artisan optimize
  ```
- Layani aplikasi melalui web server produksi (Nginx / Apache) dengan ekstensi PHP **OPcache** aktif.
- Jalankan `composer audit --no-interaction` secara berkala untuk memantau pembaruan keamanan dependensi.

---

## Pengembang dan Kredit

- **Pengembang**: **Bagus Pradita** (Magang Diskominfo Sleman untuk **Kejaksaan Negeri Sleman**).
- **Atribusi Antarmuka (UI)**: Identitas pengembang pada **Sidebar Admin** (`resources/views/admin/layouts/sidebar.blade.php`), **Sidebar Portal Pemohon** (`resources/views/components/portal-layout.blade.php`), dan **Footer Landing Page** (`resources/views/landing.blade.php`) dikelola secara terpusat melalui `config/attribution.php` dan komponen Blade `resources/views/components/developer-credit.blade.php`.

---

## Lisensi

Aplikasi ini dikembangkan menggunakan kerangka kerja [Laravel](https://laravel.com) di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
