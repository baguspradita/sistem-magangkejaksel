# Analisis & Rekomendasi Alur Registrasi, Profil Pendidikan, dan Pemilihan Kategori Magang
**Sistem Informasi Manajemen Magang (SIMAGANG) — Kejaksaan Negeri Sleman**

---

## 1. Latar Belakang Masalah

Dalam perancangan alur interaksi pemohon (*Applicant Experience*), terdapat pertanyaan mendasar mengenai pembagian tahapan pengisian data:
1. **Kapan pemohon memilih kategori pengajuan** (*Magang Hukum*, *Magang/PKL Non-Hukum & SMA/SMK*, atau *Penelitian*)? Apakah saat membuat akun atau saat mengajukan permohonan?
2. **Kapan pemohon mengisi biodata akademik & identitas** (NIK, Asal Kampus/Sekolah, Jurusan/Prodi, Semester, NIM/NISN)? Apakah langsung di form registrasi akun atau bertahap setelah berhasil masuk (*login*) ke sistem?

---

## 2. Pemilihan Kategori Magang: Saat Register vs Saat Pengajuan

> [!IMPORTANT]
> **Keputusan Arsitektur:** Pemilihan Kategori Magang **MUTLAK HARUS DILAKUKAN SAAT MENGAJUKAN LAYANAN (SETELAH LOGIN)**, dan **TIDAK BOLEH** diletakkan pada form pembuatan akun (*register*).

### Alasan Teknis & Bisnis:

1. **Siklus Hidup Akun Bersifat Jangka Panjang (*Long-lived Identity*):**
   - Akun pengguna (`users`) merepresentasikan individu pendaftar.
   - Pendaftar yang sama berpotensi mengajukan layanan yang berbeda di masa mendatang (contoh: di semester 6 mengajukan *Magang Hukum*, kemudian di semester 8 mengajukan izin *Penelitian Skripsi*).
   - Mengunci kategori saat pendaftaran akun membuat akun menjadi kaku dan menimbulkan duplikasi akun jika mahasiswa yang sama ingin mengajukan jenis kegiatan berbeda.

2. **Kategori Terikat Erat dengan Kuota & Periode Gelombang:**
   - Kategori pengajuan bukan sekadar label, melainkan memiliki aturan kapasitas kuota per periode (maksimal 25 peserta untuk Magang Hukum dan 25 peserta untuk Non-Hukum/SMA-SMK).
   - Pemilihan kategori hanya valid jika dilakukan bersamaan dengan pemilihan **Periode Gelombang Aktif** yang kuotanya masih tersedia.

3. **Kebutuhan Dokumen Berbeda Antar Kategori:**
   - Setiap kategori memiliki persyaratan dokumen yang spesifik (contoh: *KRS Semester 5* wajib untuk Magang Hukum, sedangkan *Abstrak Riset* wajib untuk Penelitian). Dokumen ini baru relevan diunggah saat formulir pengajuan dikirimkan.

---

## 3. Komparasi Pengisian Biodata Pendidikan

Terdapat dua pendekatan dalam penanganan biodata pendidikan:

```
+---------------------------------------------------------------------------------------------------------+
| Model A: Registrasi Sekaligus (All-in-One Form)                                                         |
| [Form Register] Isi Akun + NIK + Pribadi + Sekolah/Kampus/Prodi ---> [Login] ---> [Ajukan Layanan]      |
+---------------------------------------------------------------------------------------------------------+
| Model B: Registrasi Bertahap (Lightweight Register + Profile Gate) [DIREKOMENDASIKAN]                   |
| [Form Register] Akun Ringkas ---> [Login] ---> [Lengkapi Profil Akademik] ---> [Menu Pengajuan Terbuka] |
+---------------------------------------------------------------------------------------------------------+
```

### Tabel Perbandingan Rinci

| Kriteria Evaluasi | **Model A: Sekaligus Saat Register (Kondisi Eksisting)** | **Model B: Registrasi Ringkas + Onboarding Profil (Rekomendasi)** |
|---|---|---|
| **Kemudahan Pendaftaran Akun** | Rendah. Form sangat panjang (15+ kolom isian: akun, NIK, TTL, alamat, darurat, institusi, prodi, semester). | **Tinggi.** Form hanya 4 input: Nama Lengkap, Email, No. WhatsApp, dan Password. |
| **Resiko *Drop-off Rate* (Gagal Daftar)** | **Tinggi.** Calon pendaftar yang membuka website via HP sering membatalkan proses karena lelah mengisi data panjang sebelum melihat isi sistem. | **Sangat Rendah.** Pendaftar langsung memiliki akun dalam 30 detik. |
| **Ketahanan terhadap Gangguan Koneksi** | **Rentan.** Jika koneksi terputus atau sesi kedaluwarsa saat mengisi NIK/sekolah, pendaftar harus mengulang dari awal. | **Aman.** Akun sudah terbuat terlebih dahulu. Pengisian data akademik dapat disimpan bertahap. |
| **Validasi & Kerapian Data** | Data diisi terburu-buru saat mendaftar sehingga rawan salah ketik nama prodi atau NIK. | Pendaftar memiliki waktu memeriksa data di dashboard sebelum mengajukan permohonan. |
| **Kesiapan Pengajuan Pasca Login** | Pemohon bisa langsung mengklik "Ajukan Layanan" tanpa langkah tambahan. | Pemohon diarahkan melengkapi data profil terlebih dahulu jika belum 100% lengkap (*profile gating*). |

---

## 4. Diagram Alur Kerja yang Direkomendasikan (Model B)

```mermaid
flowchart TD
    subgraph Tahap 1: Registrasi Akun Ringkas
        A["Calon Pemohon Membuka Halaman Register"]
        A --> B["Isi Data Akun Dasar:<br>• Nama Lengkap<br>• Alamat Email<br>• No. WhatsApp<br>• Password"]
        B --> C["Akun Terbentuk & Otomatis Login"]
    end

    subgraph Tahap 2: Dashboard & Verifikasi Kelengkapan Data
        C --> D["Masuk Dashboard Pemohon"]
        D --> E{"Apakah Profil Akademik & NIK<br>Sudah Dilengkapi?"}
        
        E -- "Belum Lengkap" --> F["Tampilkan Banner Peringatan:<br>'Lengkapi Profil Anda Sebelum Mengajukan Layanan'"]
        F --> G["Tombol 'Ajukan Layanan' Terkunci /<br>Otomatis Mengarahkan ke Menu 'Profil Akun'"]
        G --> H["Halaman Profil: Pendaftar Mengisi NIK, Asal Sekolah/Kampus, Rumpun Prodi/Jurusan"]
        H --> I["Data Profil Tersimpan (100% Lengkap)"]
        
        E -- "Sudah Lengkap" --> I
    end

    subgraph Tahap 3: Pengajuan Layanan
        I --> J["Menu 'Ajukan Layanan' Terbuka Penuh"]
        J --> K["Pilih Periode Gelombang Aktif"]
        K --> L["Sistem Membaca Profil Pemohon & Menyaring Kategori Otomatis:<br>• Mahasiswa S1 Hukum -> Magang Hukum (KRS Smt 5)<br>• Mahasiswa Non-Hukum & SMK -> Magang/PKL Non-Hukum<br>• Semua Pemohon -> Penelitian (Abstrak)"]
        L --> M["Unggah Dokumen & Kirim Pengajuan"]
    end

    style A fill:#f8fafc,stroke:#cbd5e1,stroke-width:1px
    style C fill:#ecfdf5,stroke:#10b981,stroke-width:2px
    style F fill:#fffbeb,stroke:#f59e0b,stroke-width:2px
    style I fill:#ecfdf5,stroke:#0F3E2C,stroke-width:2px
    style M fill:#0F3E2C,stroke:#0F3E2C,stroke-width:2px,color:#fff
```

---

## 5. Ringkasan Rekomendasi untuk Kejaksaan Negeri Sleman

1. **Pisahkan Pendaftaran Akun dari Pendaftaran Magang:**
   - Registrasi (`/register`) bertujuan untuk membuat identitas digital pendaftar.
   - Formulir pengajuan (`/portal/applications/create`) bertujuan untuk mendaftar gelombang magang tertentu.
2. **Terapkan *Profile Gating*:**
   - Setelah membuat akun dan login, pemohon diwajibkan melengkapi data pendidikan di menu **Profil Akun** (`/portal/profile`) jika data belum terisi lengkap.
   - Menu **Ajukan Layanan** memberikan peringatan ramah dan tidak dapat di-submit sebelum profil pendidikan terisi.
3. **Penyaringan Kategori Otomatis & Bebas Human-Error:**
   - Karena profil pendidikan sudah tersimpan rapi di akun pemohon, saat pemohon memilih kategori pengajuan, sistem secara otomatis mencocokkan kelayakan pendaftar (misal: pendaftar dari prodi Manajemen tidak akan bisa salah memilih Magang Hukum).
