# Penulis dan Pengembang

Dokumen ini mencatat secara resmi identitas pengembang utama aplikasi **SIMAGANG - Kejaksaan Negeri Sleman** (Sistem Informasi Pendaftaran dan Manajemen Magang, PKL, serta Layanan Kegiatan Mahasiswa/Siswa).

## Pengembang Utama

- **Nama**: Bagus Pradita
- **Email**: `baguspradita050205@gmail.com`
- **GitHub**: [@baguspradita](https://github.com/baguspradita)
- **Program**: Program Magang Diskominfo Kabupaten Sleman untuk **SIMAGANG - Kejaksaan Negeri Sleman** (2026)

## Lokasi Atribusi Terpusat

Identitas pengembang dikelola secara terpusat agar tetap konsisten di seluruh antarmuka serta terlindungi oleh pengujian otomatis:

1. **Konfigurasi Terpusat (`config/attribution.php`)**: Menyimpan nilai `label` dan `developer_name` sebagai sumber kebenaran tunggal.
2. **Komponen Blade (`resources/views/components/developer-credit.blade.php`)**: Komponen antarmuka terpusat untuk varian `sidebar` dan `footer` (digunakan pada `resources/views/admin/layouts/sidebar.blade.php`, `resources/views/components/portal-layout.blade.php`, dan `resources/views/landing.blade.php`).
3. **Penjaga Otomatis (`tests/Feature/DeveloperAttributionTest.php`)**: Pengujian otomatis berbasis Pest PHP yang memverifikasi konfigurasi atribusi, rendering komponen, serta tampilannya pada halaman publik, portal pemohon, dan panel admin.

## Tata Kelola Repositori

Perlindungan perubahan terhadap berkas atribusi dan tata kelola repositori diatur melalui `.github/CODEOWNERS` (dengan pemilik kode `@baguspradita`), dokumentasi pada `README.md`, serta pipeline CI GitHub Actions pada `.github/workflows/ci.yml`.
