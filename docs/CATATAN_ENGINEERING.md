# Catatan Engineering (Project Learnings)

**Sistem Informasi Manajemen Magang (SIMAGANG) — Kejaksaan Negeri Sleman**

Dokumen ini merangkum pembelajaran teknis dan guardrail anti-regresi yang wajib diperhatikan tim selama pengembangan dan pemeliharaan aplikasi.

---

## 1. N+1 & Query Budgeting

- Jangan memanggil `Quota::calculateFilled()`, `Quota::syncFilled()`, `Department::where(...)`, atau `Schema::hasTable()` di dalam loop atau ViewComposer.
- Gunakan query batch/cache yang tersedia: `ApplicantQuotaService::snapshotsForPeriods()` / `snapshot()` dan `Department::cachedSlugLabelMap()`.
- Selalu eager-load relasi hingga nested yang diakses view/accessor (`statusNotifications.registration.category`, `activeRotation.jaksa`, `rotations.jaksa`), dan uji halaman utama dengan `Model::preventLazyLoading(true)`.

## 2. Kontrak `PeriodHistory::registrationsQuery()`

- Pertahankan return type `HasMany` (diverifikasi di `PeriodHistoryModelTest` & kontrak `PeriodQuotaController` yang memakai `HasMany`).
- Definisikan melalui `$this->hasMany(Registration::class, 'period_id', 'period_id')` agar tidak bergantung pada lazy-load `$this->period`, serta guard `when($this->reset_at, ...)` terhadap nilai `null`.

## 3. Validasi Request & Form Blade

- Jangan melakukan cast `(int)` secara membabi buta di `prepareForValidation()` (input `'abc'` akan berubah menjadi `0` dan mematikan rule `'integer'`). Parse angka hanya bila cocok dengan `/^-?\d+$/`.
- Jika field opsional (seperti `sort_order` atau `is_active` pada `categories/_form.blade.php`) tidak ada di UI, jangan menimpa nilai database saat update (`$validated['sort_order'] ?? $category->sort_order`).
- Guard semua kalkulasi numerik pada `old(...)` di Blade dengan `is_numeric()`.
- Pertahankan opsi kosong/nullable (`Pilih Jenis Kelamin`) pada dropdown profil opsional di form admin agar tidak diam-diam menulis nilai default (`Laki-laki`) saat disubmit tanpa perubahan, namun tetap izinkan request update mengirim/mengosongkan `gender` karena validasi mengirim `nullable`.
- Input angka (`phone_number`, `nip` `digits:18`, `nim_nisn`, `max_mentee_capacity`) & tanggal wajib dilengkapi atribut HTML + `data-input-guard` (`resources/js/app.js`) dan rule server yang konsisten (kolom `nik` sudah dihapus oleh migrasi `2026_12_01_150000_drop_nik_from_applicant_profiles_table.php`).

## 4. Migrasi, Foreign Key & Reset Kuota

- Jangan pernah menimpa `nullOnDelete()` menjadi `cascadeOnDelete()` pada FK riwayat (`placement_rotations.jaksa_id`) — riwayat penempatan alumni wajib tetap utuh saat mentor dihapus.
- Setiap penghitungan kapasitas/kuota (`Quota`, `ApplicantQuotaService`, `DashboardController`, `PeriodQuotaController`) wajib menghormati `periods.quota_reset_at`.
- Landing page memakai `approvedOnly: true` (kontrak `LandingPageTest`), sedangkan validasi pendaftar baru di `ApplicantQuotaService::ensureAvailable()` memakai `approvedOnly: false`.

## 5. Locking, Urutan Transaksi & Notifikasi Rotasi

- Gunakan `lockForUpdate()` baik pada `approve()` maupun `reject()` (serta operasi kapasitas/penempatan) dan cek ulang status/lock di dalam `DB::transaction`.
- Jaga urutan lock tetap konsisten (`User -> Period -> Registration -> JaksaMentor`) dan jangan mengandalkan retry di nested `DB::transaction`.
- Pastikan rotasi peserta Non-Hukum saat berstatus `'berlangsung'` juga mendapat notifikasi penempatan tanpa mengirim notifikasi ganda pada transisi `'disetujui'` -> `'penempatan'` atau `'berlangsung'` -> `'penempatan'`.

## 6. Keamanan & Lingkungan Uji

- Catatan historis: fitur ekspor CSV/Excel (`CsvSanitizer` / `fputcsv()`) sudah dihapus dan proyek saat ini memakai laporan PDF. Jika ekspor CSV diaktifkan lagi pada masa mendatang, wajib melalui sanitasi formula-injection dan argumen escape eksplisit `fputcsv(..., ',', '"', '\\')` untuk kompatibilitas PHP 8.4+.
- Streaming file privat (`SecureDocumentController`) wajib memverifikasi `realpath()` dalam boundary `storage_path('app')`, allowlist MIME untuk `inline`, dan header `Content-Security-Policy: default-src 'none'; sandbox`.
- Setiap Feature test yang menjalankan upload atau seeder berkas (`ComprehensiveFeatureSeeder` / `SampleMockupRegistrationsSeeder`) wajib memakai `Storage::fake('local')` agar tidak meninggalkan file orphan di `storage/app/private/`.
- `phpunit.xml` memakai SQLite `:memory:` yang mengabaikan `FOR UPDATE` dan melonggarkan `ONLY_FULL_GROUP_BY` / `ENUM`. Pastikan query & lock tetap diverifikasi pada MySQL lokal.

## 7. Kompleksitas Algoritma & Performa In-Memory

- Jangan lakukan `in_array()`, `firstWhere()`, atau `filter()->contains()` di dalam loop (`O(N^2)`).
- Gunakan pre-indexing / lookup `O(1)`: `array_flip()` + `isset()`, `keyBy()` + `get()`, single-pass grouping sebelum loop, serta `Set` di JS (seperti pada `RotationPickerService`, `DocumentSettingController`, `PlacementController`, `placements/index.blade.php`, dan `portal/applications/create.blade.php`).

## 8. Standar UI/UX & Aksesibilitas (Anti-Slop)

- Jaga `min-w-0` pada flex wrapper admin layout agar konten/tabel tidak overflow pada viewport mobile.
- Penuhi kontras WCAG AA (`text-slate-600` bukan `text-slate-400`, `border-slate-400`, `focus-visible:ring-[#0F3E2C]`) dan target sentuh mobile minimal `min-h-11`.
- Terapkan focus trap/restore & `inert` pada drawer/modal serta proteksi double-submit pada form.
- Hindari elemen UI anti-slop: tanpa `animate-ping`/`animate-pulse`, em dash (`—`/`&mdash;`), atau class `dark:*` mati.
