<?php

namespace Database\Seeders;

use App\Models\ApplicantNotification;
use App\Models\ApplicantProfile;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PeriodHistory;
use App\Models\PlacementRotation;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\RegistrationNumberService;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ComprehensiveFeatureSeeder extends Seeder
{
    /**
     * Run the database seeds for complete feature and workflow verification.
     */
    public function run(): void
    {
        // 1. Jalankan baseline seeder sebagai fondasi master data jika belum ada di database
        if (User::where('email', 'admin@kejaksaan.go.id')->doesntExist()
            || SubmissionCategory::count() === 0
            || DocumentType::count() === 0
            || Period::count() === 0
            || Department::count() === 0
            || JaksaMentor::count() === 0
            || StudyProgram::count() === 0) {
            $this->call([
                UserSeeder::class,
                CategorySeeder::class,
                DocumentTypeSeeder::class,
                StudyProgramSeeder::class,
                DepartmentSeeder::class,
                JaksaMentorSeeder::class,
                SiteSettingSeeder::class,
                PeriodSeeder::class,
            ]);
        } else {
            if (SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->doesntExist()
                || SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->doesntExist()) {
                $this->call(CategorySeeder::class);
            }

            $this->call([
                DocumentTypeSeeder::class,
                StudyProgramSeeder::class,
                DepartmentSeeder::class,
            ]);

            if (Period::where('slug', 'gelombang-1-gasal-2026-2027')->doesntExist()
                || Period::where('slug', 'gelombang-2-genap-2026-2027')->doesntExist()) {
                $this->call(PeriodSeeder::class);
            }
        }

        $now = now();
        $activeDemoDate = $now->copy()->subDays(2);
        $activeDemoDateKey = $activeDemoDate->format('Ymd');
        $archiveDate = $now->copy()->subMonths(3);
        $archiveDateKey = $archiveDate->format('Ymd');
        $quotaResetAt = $now->copy()->subDays(10);

        $admin = User::whereIn('role', User::ADMIN_ROLES)
            ->orderByRaw("case when role = 'super_admin' then 0 else 1 end")
            ->first();

        // 2. Siapkan file fisik valid pada disk 'local' agar streaming PDF / gambar berfungsi inline 200 OK
        $disk = Storage::disk('local');
        $dummyPdfContent = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Resources<<>>>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000052 00000 n \n0000000108 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n185\n%%EOF";

        $sampleFiles = [
            'documents/demo/dokumen-persyaratan.pdf' => $dummyPdfContent,
            'documents/demo/krs-semester-5.pdf' => $dummyPdfContent,
            'documents/dokumen-persyaratan-sample.pdf' => $dummyPdfContent,
            'documents/krs-semester-5-sample.pdf' => $dummyPdfContent,
        ];

        foreach ($sampleFiles as $path => $content) {
            if (! $disk->exists($path)) {
                $disk->put($path, $content);
            }
        }

        // 3. Tambahan Akun Khusus & Mentor Jaksa (Seksi ke-6: Pembinaan)
        // 3a. Jaksa Pembinaan (Rina Marlina, S.H., M.H.)
        JaksaMentor::updateOrCreate(
            ['nip' => '199104182014032006'],
            [
                'user_id' => null,
                'name' => 'Rina Marlina, S.H., M.H.',
                'department' => 'pembinaan',
                'max_mentee_capacity' => 1,
                'is_active' => true,
            ]
        );

        // 3b. Mentor Jaksa Nonaktif (Bagus Prakoso, S.H.) untuk pengujian filter status
        JaksaMentor::updateOrCreate(
            ['nip' => '198603122011011009'],
            [
                'user_id' => null,
                'name' => 'Bagus Prakoso, S.H.',
                'department' => 'intel',
                'max_mentee_capacity' => 1,
                'is_active' => false,
            ]
        );

        // Pastikan seluruh 6 Jaksa Mentor aktif memiliki max_mentee_capacity = 1
        JaksaMentor::where('is_active', true)->update(['max_mentee_capacity' => 1]);

        // 3c. Akun Staff Wajib Ganti Password (ForcePasswordChange middleware)
        User::updateOrCreate(
            ['email' => 'staff.baru@kejaksaan.go.id'],
            [
                'name' => 'Staff Baru Tata Usaha',
                'password' => Hash::make('password'),
                'phone_number' => '081234567892',
                'role' => User::ROLE_ADMIN,
                'must_change_password' => true,
                'is_active' => true,
            ]
        );

        // 3d. Akun Staff Nonaktif (Uji blokade login & toggle status)
        User::updateOrCreate(
            ['email' => 'staff.nonaktif@kejaksaan.go.id'],
            [
                'name' => 'Staff Nonaktif',
                'password' => Hash::make('password'),
                'phone_number' => '081234567893',
                'role' => User::ROLE_ADMIN,
                'must_change_password' => false,
                'is_active' => false,
            ]
        );

        // 3e. Akun Staff Terhapus (Soft-deleted untuk uji riwayat & audit pengguna)
        $staffDihapus = User::withTrashed()->updateOrCreate(
            ['email' => 'staff.dihapus@kejaksaan.go.id'],
            [
                'name' => 'Staff Resign (Arsip)',
                'password' => Hash::make('password'),
                'phone_number' => '081234567894',
                'role' => User::ROLE_ADMIN,
                'must_change_password' => false,
                'is_active' => false,
            ]
        );
        if (! $staffDihapus->trashed()) {
            $staffDihapus->delete();
        }

        // 4. Periode Resmi (2 Gelombang dari PeriodSeeder) & Kategori
        $activePeriod = Period::where('slug', 'gelombang-1-gasal-2026-2027')->first();
        $wave2Period = Period::where('slug', 'gelombang-2-genap-2026-2027')->first();

        if ($activePeriod) {
            $activePeriod->update(['quota_reset_at' => $quotaResetAt]);
        }

        $allCategories = SubmissionCategory::all();

        // 5. Muat Kategori, Prodi, dan Tipe Dokumen
        $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first()
            ?? SubmissionCategory::first();
        $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first()
            ?? $magangHukum;
        $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first();
        $penkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->first();
        $pengadilanSemu = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->first();

        $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->where('name', 'Ilmu Hukum')->first();
        $prodiAdmPerkantoran = StudyProgram::where('kategori', 'NON_HUKUM')->where('name', 'Administrasi Perkantoran')->first();
        $prodiAdmPublik = StudyProgram::where('kategori', 'NON_HUKUM')->where('name', 'Administrasi Publik / Administrasi Negara')->first();
        $prodiManajemen = StudyProgram::where('kategori', 'NON_HUKUM')->where('name', 'Manajemen')->first();
        $prodiArsiparis = StudyProgram::where('kategori', 'NON_HUKUM')->where('name', 'Arsiparis')->first();
        $prodiOtkp = StudyProgram::where('kategori', 'SMA_SMK')->where('name', 'Otomatisasi dan Tata Kelola Perkantoran')->first();
        $prodiMultimedia = StudyProgram::where('kategori', 'SMA_SMK')->where('name', 'Multimedia')->first();

        $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->first();
        $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->first();

        if (! $docPersyaratan || ! $docKrs) {
            $this->call(DocumentTypeSeeder::class);
            $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->first();
            $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->first();
        }

        // 6 Jaksa Aktif
        $jaksaPidum = JaksaMentor::where('department', 'pidum')->where('is_active', true)->first();
        $jaksaPidsus = JaksaMentor::where('department', 'pidsus')->where('is_active', true)->first();
        $jaksaDatun = JaksaMentor::where('department', 'datun')->where('is_active', true)->first();
        $jaksaIntel = JaksaMentor::where('department', 'intel')->where('is_active', true)->first();
        $jaksaPb3r = JaksaMentor::whereIn('department', Department::matchingSlugs('barang-bukti'))->where('is_active', true)->first();
        $jaksaPembinaan = JaksaMentor::where('department', 'pembinaan')->where('is_active', true)->first();

        // 6. Reset penuh data demo, arsip, notifikasi, sequence, & snapshot histori demi idempotensi 100%
        $demoUserIds = User::withTrashed()
            ->where(function ($query): void {
                $query->where('email', 'like', 'peserta%@demo.test')
                    ->orWhere('email', 'like', '%@alumni.demo.test');
            })
            ->pluck('id');

        if ($demoUserIds->isNotEmpty()) {
            ApplicantNotification::whereIn('user_id', $demoUserIds)->delete();
        }

        $resetRegistrationIds = Registration::query()
            ->where(function ($query) use ($demoUserIds): void {
                $query->where('registration_number', 'like', 'REG-DEMO-%')
                    ->orWhere('registration_number', 'like', 'REG-ARSIP-%');

                if ($demoUserIds->isNotEmpty()) {
                    $query->orWhereIn('user_id', $demoUserIds);
                }
            })
            ->pluck('id');

        if ($resetRegistrationIds->isNotEmpty()) {
            ApplicantNotification::whereIn('registration_id', $resetRegistrationIds)->delete();
            PlacementRotation::whereIn('registration_id', $resetRegistrationIds)->delete();
            RegistrationDocument::whereIn('registration_id', $resetRegistrationIds)->delete();
            RegistrationPracticeDetail::whereIn('registration_id', $resetRegistrationIds)->delete();
            RegistrationActivityDetail::whereIn('registration_id', $resetRegistrationIds)->delete();
            Registration::whereIn('id', $resetRegistrationIds)->delete();
        }

        DB::table('registration_sequences')
            ->whereIn('sequence_date', array_values(array_unique([$archiveDateKey, $activeDemoDateKey])))
            ->delete();
        PeriodHistory::where('label', 'Siklus Gasal 2025/2026 (Arsip Seeder)')->delete();

        // Helper seed peserta
        $seedDemoStudent = function (
            string $num,
            string $email,
            string $name,
            string $applicantType,
            ?string $institution,
            ?string $nimNisn,
            ?string $faculty,
            ?string $prodiName,
            string $status,
            ?Period $period,
            SubmissionCategory $category,
            ?string $keteranganAdmin = null,
            mixed $submittedAt = null,
            ?string $coverNumber = null,
            ?string $emergencyContactName = null,
            ?string $emergencyContactPhone = null,
            ?float $gpa = null,
            array $profileOverrides = [],
            ?CarbonInterface $createdAt = null
        ) use ($now) {
            $digitsOnly = preg_replace('/\D/', '', $num);
            $tailDigits = str_pad((string) substr($digitsOnly !== '' ? $digitsOnly : '001', -3), 3, '0', STR_PAD_LEFT);

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'phone_number' => '0812'.str_pad($tailDigits, 8, '0', STR_PAD_LEFT),
                    'role' => User::ROLE_PEMOHON,
                    'must_change_password' => false,
                    'is_active' => true,
                ]
            );

            $defaultJenjang = match ($applicantType) {
                ApplicantProfile::TYPE_SISWA_SMK => 'SMK',
                ApplicantProfile::TYPE_MAHASISWA => 'S1',
                default => null,
            };
            $defaultSemester = $applicantType === ApplicantProfile::TYPE_MAHASISWA ? 6 : null;

            $profileData = array_merge([
                'applicant_type' => $applicantType,
                'jenjang_pendidikan' => $defaultJenjang,
                'birth_place' => 'Sleman',
                'birth_date' => '2003-04-12',
                'gender' => 'L',
                'address' => 'Jl. Magelang KM '.substr($tailDigits, -2).', Sleman, D.I. Yogyakarta',
                'emergency_contact_name' => $emergencyContactName,
                'emergency_contact_phone' => $emergencyContactPhone,
                'institution_name' => $institution,
                'nim_nisn' => $nimNisn,
                'faculty' => $faculty,
                'study_program' => $prodiName,
                'semester' => $defaultSemester,
                'gpa' => $gpa,
            ], $profileOverrides);

            ApplicantProfile::updateOrCreate(
                ['user_id' => $user->id],
                $profileData
            );

            $registration = Registration::updateOrCreate(
                ['registration_number' => $num],
                [
                    'user_id' => $user->id,
                    'period_id' => $period?->id,
                    'category_id' => $category->id,
                    'status' => $status,
                    'keterangan_admin' => $keteranganAdmin,
                    'cover_letter_number' => $coverNumber,
                    'cover_letter_date' => $submittedAt ? $now->copy()->subDays(5)->toDateString() : null,
                    'motivation' => 'Mempelajari implementasi hukum dan tata kelola di Kejaksaan Negeri Sleman.',
                    'research_abstract' => null,
                    'submitted_at' => $submittedAt,
                ]
            );

            if ($createdAt !== null) {
                $registration->timestamps = false;
                $registration->forceFill([
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ])->saveQuietly();
                $registration->timestamps = true;
            }

            return [$user, $registration];
        };

        $attachPracticeDetail = function (
            Registration $reg,
            ?StudyProgram $studyProgram,
            string $jenisProgram,
            string $asalInstansi,
            ?string $semester,
            string $tujuan,
            ?string $faculty = null,
            int $jumlahPeserta = 1
        ): void {
            $quotaCategory = $studyProgram?->kategori === StudyProgram::KATEGORI_HUKUM ? 'HUKUM' : 'NON_HUKUM';

            RegistrationPracticeDetail::updateOrCreate(['registration_id' => $reg->id], [
                'study_program_id' => $studyProgram?->id,
                'study_program' => $studyProgram?->name,
                'faculty' => $faculty,
                'study_program_category' => $quotaCategory,
                'jenis_program' => $jenisProgram,
                'asal_instansi' => $asalInstansi,
                'semester' => $semester,
                'jumlah_peserta' => $jumlahPeserta,
                'tujuan' => $tujuan,
            ]);
        };

        // Helper untuk memasang 1 file Dokumen Persyaratan (PDF Gabungan)
        $attachPersyaratan = function (
            Registration $reg,
            string $status = 'pending',
            ?int $verifiedBy = null,
            ?string $ket = null,
            string $originalName = 'Dokumen_Persyaratan_Gabungan.pdf',
            int $sizeKb = 640
        ) use ($docPersyaratan) {
            if (! $docPersyaratan) {
                return;
            }

            RegistrationDocument::updateOrCreate(
                [
                    'registration_id' => $reg->id,
                    'document_type_id' => $docPersyaratan->id,
                ],
                [
                    'file_path' => 'documents/demo/dokumen-persyaratan.pdf',
                    'original_name' => $originalName,
                    'file_size_kb' => $sizeKb,
                    'file_extension' => 'pdf',
                    'status' => $status,
                    'keterangan' => $ket,
                    'verified_by' => $verifiedBy,
                    'verified_at' => $verifiedBy ? now()->subDays(2) : null,
                ]
            );
        };

        $attachKrs = function (Registration $reg, string $status = 'pending', ?int $verifiedBy = null, ?string $ket = null) use ($docKrs) {
            if (! $docKrs) {
                return;
            }

            RegistrationDocument::updateOrCreate(
                [
                    'registration_id' => $reg->id,
                    'document_type_id' => $docKrs->id,
                ],
                [
                    'file_path' => 'documents/demo/krs-semester-5.pdf',
                    'original_name' => 'KRS_Semester_5.pdf',
                    'file_size_kb' => 320,
                    'file_extension' => 'pdf',
                    'status' => $status,
                    'keterangan' => $ket,
                    'verified_by' => $verifiedBy,
                    'verified_at' => $verifiedBy ? now()->subDays(2) : null,
                ]
            );
        };

        $attachKrsSah = function (Registration $reg) use ($attachKrs, $admin) {
            $attachKrs($reg, 'sah', $admin?->id, 'KRS Semester 5 lengkap dan sah.');
        };

        // =========================================================================
        // 22 DEMO REGISTRATIONS (FORMAT RESMI YYYYMMDD-001 s/d YYYYMMDD-022)
        // =========================================================================
        $numberService = app(RegistrationNumberService::class);

        // Demo 001 (draft): Magang Hukum
        [$u1, $reg1] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta01@demo.test', 'Aditya Pratama', 'mahasiswa', 'Universitas Gadjah Mada', '21/478901/HK/001', 'Fakultas Hukum', 'Ilmu Hukum', 'draft', $activePeriod, $magangHukum);
        $attachPracticeDetail($reg1, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Praktik kemahiran hukum peradilan pidana.', 'Fakultas Hukum');

        // Demo 002 (diajukan): Magang Hukum, 2 pending docs lengkap (PDF Gabungan + KRS Semester 5)
        [$u2, $reg2] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta02@demo.test', 'Bunga Citra', 'mahasiswa', 'Universitas Gadjah Mada', '21/478902/HK/002', 'Fakultas Hukum', 'Ilmu Hukum', 'diajukan', $activePeriod, $magangHukum, null, now()->subDays(2), '002/UN1.FH/KM/2026');
        $attachPracticeDetail($reg2, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Praktik penuntutan hukum tindak pidana umum.', 'Fakultas Hukum');
        $attachPersyaratan($reg2, 'pending');
        $attachKrs($reg2, 'pending');

        // Demo 003 (diajukan): Magang Non-Hukum (Manajemen)
        [$u3, $reg3] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta03@demo.test', 'Chandra Wijaya', 'mahasiswa', 'UPN Veteran Yogyakarta', '123200003', 'Fakultas Ekonomi dan Bisnis', 'Manajemen', 'diajukan', $activePeriod, $magangNonHukum, null, now()->subDays(2), '003/UPN.FEB/KM/2026');
        $attachPracticeDetail($reg3, $prodiManajemen, 'MAGANG', 'UPN Veteran Yogyakarta', '6', 'Praktik manajemen operasional dan kepegawaian di Kejari Sleman.', 'Fakultas Ekonomi dan Bisnis');
        $attachPersyaratan($reg3, 'pending');

        // Demo 004 (diajukan): Penelitian Hukum (tanpa periode / sepanjang tahun, activityDetail, abstract teks, pending PDF Gabungan)
        [$u4, $reg4] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta04@demo.test', 'Dian Anggraini', 'mahasiswa', 'Universitas Islam Indonesia', '20410004', 'Fakultas Hukum', 'Ilmu Hukum', 'diajukan', null, $penelitian, null, now()->subDays(2), '004/FH.UII/KM/2026');
        $abstractDian = 'Penelitian analisis yuridis terhadap efektivitas penerapan keadilan restoratif pada tindak pidana siber di Kejaksaan Negeri Sleman.';
        $reg4->update(['research_abstract' => $abstractDian]);
        RegistrationActivityDetail::updateOrCreate(['registration_id' => $reg4->id], [
            'jenis_kegiatan' => 'PENELITIAN',
            'judul_kegiatan' => 'Analisis Yuridis Penerapan Keadilan Restoratif pada Perkara Pidana Khusus Kejari Sleman',
            'deskripsi_kegiatan' => 'Wawancara narasumber Jaksa Penuntut Umum dan telaah berkas perkara penyelesaian tindak pidana melalui pendekatan keadilan restoratif.',
            'tanggal_pelaksanaan' => now()->addDays(14)->toDateString(),
            'jumlah_peserta' => 1,
            'asal_instansi' => 'Universitas Islam Indonesia',
        ]);
        $attachPersyaratan($reg4, 'pending', null, null, 'Dokumen_Persyaratan_Penelitian_Dian.pdf', 720);

        // Demo 005 (perlu_perbaikan): Magang Hukum dengan 1 doc 'ditolak' (PDF Gabungan) + 1 doc 'sah' (KRS Semester 5)
        [$u5, $reg5] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta05@demo.test', 'Eko Prasetyo', 'mahasiswa', 'Universitas Gadjah Mada', '21/478905/HK/005', 'Fakultas Hukum', 'Ilmu Hukum', 'perlu_perbaikan', $activePeriod, $magangHukum, 'Surat pengantar belum bertanda tangan Dekan Fakultas.', now()->subDays(4), '005/UN1.FH/KM/2026');
        $attachPracticeDetail($reg5, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Praktik bantuan hukum Datun Kejari Sleman.', 'Fakultas Hukum');
        $attachPersyaratan(
            $reg5,
            'ditolak',
            $admin?->id,
            'Surat pengantar dalam PDF gabungan belum bertanda tangan Dekan Fakultas.',
            'Dokumen_Persyaratan_Eko.pdf',
            610
        );
        $attachKrsSah($reg5);

        // Demo 006 (perlu_perbaikan - Upload Ulang): PKL SMK dengan seluruh berkas 'pending' dan 0 berkas 'ditolak'
        // Memunculkan status "Upload Ulang" pada Bell Notifikasi Admin
        [$u6, $reg6] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta06@demo.test', 'Fani Rahmawati', 'siswa_smk', 'SMK Negeri 1 Sleman', '0075849006', null, 'Multimedia', 'perlu_perbaikan', $activePeriod, $magangNonHukum, null, now()->subDays(3), '421.5/106/SMKN1SLM/2026');
        $attachPracticeDetail($reg6, $prodiMultimedia ?? $prodiOtkp, 'PKL', 'SMK Negeri 1 Sleman', null, 'Praktik kejuruan multimedia dan publikasi di Kejari Sleman.');
        $attachPersyaratan($reg6, 'pending');
        $reg6Doc = $reg6->documents()->first();
        if ($reg6Doc) {
            $reg6Doc->timestamps = false;
            $reg6Doc->forceFill([
                'created_at' => $now->copy()->subDays(3),
                'updated_at' => $now->copy()->subHours(6),
            ])->save();
            $reg6Doc->timestamps = true;
        }

        // Demo 007 (terverifikasi): Magang Hukum, seluruh berkas 'sah' (Menunggu persetujuan akhir Admin)
        [$u7, $reg7] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta07@demo.test', 'Gilang Ramadan', 'mahasiswa', 'Universitas Gadjah Mada', '21/478907/HK/007', 'Fakultas Hukum', 'Ilmu Hukum', 'terverifikasi', $activePeriod, $magangHukum, 'Seluruh dokumen persyaratan lengkap dan sah.', now()->subDays(5), '007/UN1.FH/KM/2026');
        $attachPracticeDetail($reg7, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Magang kemahiran hukum terpadu.', 'Fakultas Hukum');
        $attachPersyaratan($reg7, 'sah', $admin?->id, 'Dokumen sah.');
        $attachKrsSah($reg7);

        // Demo 008 (disetujui): Magang Hukum (Siap penempatan / antrean rotasi)
        [$u8, $reg8] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta08@demo.test', 'Hana Pertiwi', 'mahasiswa', 'Universitas Gadjah Mada', '21/478908/HK/008', 'Fakultas Hukum', 'Ilmu Hukum', 'disetujui', $activePeriod, $magangHukum, 'Permohonan magang disetujui.', now()->subDays(6), '008/UN1.FH/KM/2026');
        $attachPracticeDetail($reg8, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Praktik kerja hukum pidana dan perdata.', 'Fakultas Hukum');
        $attachPersyaratan($reg8, 'sah', $admin?->id, 'Dokumen sah.');
        $attachKrsSah($reg8);

        // Demo 009 (disetujui): Magang Non-Hukum (Administrasi Publik / Administrasi Negara)
        [$u9, $reg9] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta09@demo.test', 'Indra Setiawan', 'mahasiswa', 'UPN Veteran Yogyakarta', '153200009', 'Fakultas Ilmu Sosial dan Ilmu Politik', 'Administrasi Publik / Administrasi Negara', 'disetujui', $activePeriod, $magangNonHukum, 'Permohonan magang disetujui.', now()->subDays(6), '009/UPN.FISIP/KM/2026');
        $attachPracticeDetail($reg9, $prodiAdmPublik, 'MAGANG', 'UPN Veteran Yogyakarta', '6', 'Praktik administrasi publik dan pelayanan Kejari Sleman.', 'Fakultas Ilmu Sosial dan Ilmu Politik');
        $attachPersyaratan($reg9, 'sah', $admin?->id, 'Dokumen sah.');

        // Demo 010 (disetujui): PKL SMK (OTKP) - Siswa yang tersisa di Antrean saat seluruh Jaksa penuh 1/1
        [$u10, $reg10] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta10@demo.test', 'Joko Nugroho', 'siswa_smk', 'SMK Negeri 2 Depok Sleman', '0075849010', null, 'Otomatisasi dan Tata Kelola Perkantoran', 'disetujui', $activePeriod, $magangNonHukum, 'Permohonan PKL disetujui.', now()->subDays(6), '421.5/210/SMKN2DPK/2026');
        $attachPracticeDetail($reg10, $prodiOtkp, 'PKL', 'SMK Negeri 2 Depok Sleman', null, 'Praktik tata kelola perkantoran dan korespondensi dinas.');
        $attachPersyaratan($reg10, 'sah', $admin?->id, 'Dokumen sah.');

        // Demo 011 (disetujui): Penelitian Skripsi Hukum (tanpa periode / sepanjang tahun, dikecualikan dari antrean penempatan Jaksa)
        [$u11, $reg11] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta11@demo.test', 'Kartika Sari', 'mahasiswa', 'Universitas Islam Indonesia', '20410011', 'Fakultas Hukum', 'Ilmu Hukum', 'disetujui', null, $penelitian, 'Permohonan penelitian disetujui.', now()->subDays(6), '011/FH.UII/KM/2026');
        $abstractKartika = 'Penelitian hukum mengenai penerapan penuntutan perkara pidana khusus tindak pidana korupsi di Kejaksaan Negeri Sleman.';
        $reg11->update(['research_abstract' => $abstractKartika]);
        RegistrationActivityDetail::updateOrCreate(['registration_id' => $reg11->id], [
            'jenis_kegiatan' => 'PENELITIAN',
            'judul_kegiatan' => 'Analisis Yuridis Penuntutan Perkara Pidana Khusus di Kejaksaan Negeri Sleman',
            'deskripsi_kegiatan' => 'Pengambilan data sekunder perkara pidana khusus dan wawancara Jaksa Seksi Pidsus terkait penyusunan surat dakwaan.',
            'tanggal_pelaksanaan' => now()->addDays(20)->toDateString(),
            'jumlah_peserta' => 1,
            'asal_instansi' => 'Universitas Islam Indonesia',
        ]);
        $attachPersyaratan($reg11, 'sah', $admin?->id, 'Dokumen sah.');

        // Demo 012 (penempatan): Magang Hukum, Ronde 1 'active' di Pidum (-5 hari s/d +9 hari)
        [$u12, $reg12] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta12@demo.test', 'Lukman Hakim', 'mahasiswa', 'Universitas Gadjah Mada', '21/478912/HK/012', 'Fakultas Hukum', 'Ilmu Hukum', 'penempatan', $activePeriod, $magangHukum, null, now()->subDays(10), '012/UN1.FH/KM/2026');
        $attachPracticeDetail($reg12, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Praktik kemahiran tindak pidana umum.', 'Fakultas Hukum');
        $attachPersyaratan($reg12, 'sah', $admin?->id, 'Dokumen sah.');
        $attachKrsSah($reg12);
        PlacementRotation::updateOrCreate(
            ['registration_id' => $reg12->id, 'rotation_round' => 1],
            [
                'jaksa_id' => $jaksaPidum?->id,
                'department' => $jaksaPidum?->department,
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date' => now()->addDays(9)->toDateString(),
                'status' => 'active',
                'assignment_type' => 'random',
                'assigned_by' => $admin?->id,
            ]
        );

        // Demo 013 (penempatan): PKL D3 Non-Hukum (Arsiparis) ditempatkan langsung ke Bidang Pidsus tanpa Jaksa Pendamping
        [$u13, $reg13] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta13@demo.test', 'Mega Utami', 'mahasiswa', 'UPN Veteran Yogyakarta', '123200013', 'Fakultas Ilmu Budaya / Vokasi / Kearsipan', 'Arsiparis', 'penempatan', $activePeriod, $magangNonHukum, null, now()->subDays(18), '013/UPN.VOK/KM/2026', null, null, null, ['jenjang_pendidikan' => 'D3', 'semester' => 5]);
        $attachPracticeDetail($reg13, $prodiArsiparis, 'PKL', 'UPN Veteran Yogyakarta', '5', 'Praktik kearsipan dokumen perkara tindak pidana khusus.', 'Fakultas Ilmu Budaya / Vokasi / Kearsipan');
        $attachPersyaratan($reg13, 'sah', $admin?->id, 'Dokumen sah.');
        PlacementRotation::updateOrCreate(
            ['registration_id' => $reg13->id, 'rotation_round' => 1],
            [
                'jaksa_id' => null,
                'department' => 'pidsus',
                'start_date' => now()->subDays(14)->toDateString(),
                'end_date' => now()->addDays(16)->toDateString(),
                'status' => 'active',
                'assignment_type' => 'manual',
                'assigned_by' => $admin?->id,
            ]
        );

        // Demo 014 (penempatan): Magang Hukum, Ronde 1 'active' di Datun (-16 hari s/d -2 hari) -> Siap Auto-Complete & Auto-Rotate Ronde 2
        [$u14, $reg14] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta14@demo.test', 'Naufal Izzudin', 'mahasiswa', 'Universitas Gadjah Mada', '21/478914/HK/014', 'Fakultas Hukum', 'Ilmu Hukum', 'penempatan', $activePeriod, $magangHukum, null, now()->subDays(20), '014/UN1.FH/KM/2026');
        $attachPracticeDetail($reg14, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Praktik tata usaha negara dan perdata Kejari Sleman.', 'Fakultas Hukum');
        $attachPersyaratan($reg14, 'sah', $admin?->id, 'Dokumen sah.');
        $attachKrsSah($reg14);
        PlacementRotation::updateOrCreate(
            ['registration_id' => $reg14->id, 'rotation_round' => 1],
            [
                'jaksa_id' => $jaksaDatun?->id,
                'department' => $jaksaDatun?->department,
                'start_date' => now()->subDays(16)->toDateString(),
                'end_date' => now()->subDays(2)->toDateString(),
                'status' => 'active',
                'assignment_type' => 'random',
                'assigned_by' => $admin?->id,
            ]
        );

        // Demo 015 (penempatan): PKL SMK pada Gelombang 1 ditempatkan langsung di Bidang PB3R (barang-bukti) tanpa Jaksa Pendamping
        [$u15, $reg15] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta15@demo.test', 'Olivia Safitri', 'siswa_smk', 'SMK Negeri 1 Sleman', '0075849015', null, 'Multimedia', 'penempatan', $activePeriod, $magangNonHukum, null, now()->subDays(18), '421.5/315/SMKN1SLM/2026');
        $attachPracticeDetail($reg15, $prodiMultimedia ?? $prodiOtkp, 'PKL', 'SMK Negeri 1 Sleman', null, 'Praktik dokumentasi visual pengelolaan barang bukti dan rampasan.');
        $attachPersyaratan($reg15, 'sah', $admin?->id, 'Dokumen sah.');
        PlacementRotation::updateOrCreate(
            ['registration_id' => $reg15->id, 'rotation_round' => 1],
            [
                'jaksa_id' => null,
                'department' => 'barang-bukti',
                'start_date' => now()->subDays(14)->toDateString(),
                'end_date' => now()->addDays(16)->toDateString(),
                'status' => 'active',
                'assignment_type' => 'manual',
                'assigned_by' => $admin?->id,
            ]
        );

        // Demo 016 (berlangsung): Magang Hukum, Ronde 1 'completed' (Pidum) + Ronde 2 'active' di Pembinaan (-3 s/d +11)
        [$u16, $reg16] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta16@demo.test', 'Panji Gumilang', 'mahasiswa', 'Universitas Gadjah Mada', '21/478916/HK/016', 'Fakultas Hukum', 'Ilmu Hukum', 'berlangsung', $activePeriod, $magangHukum, null, now()->subDays(25), '016/UN1.FH/KM/2026');
        $attachPracticeDetail($reg16, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Praktik kemahiran hukum terpadu dua siklus.', 'Fakultas Hukum');
        $attachPersyaratan($reg16, 'sah', $admin?->id, 'Dokumen sah.');
        $attachKrsSah($reg16);
        PlacementRotation::updateOrCreate(
            ['registration_id' => $reg16->id, 'rotation_round' => 1],
            [
                'jaksa_id' => $jaksaPidum?->id,
                'department' => $jaksaPidum?->department,
                'start_date' => now()->subDays(17)->toDateString(),
                'end_date' => now()->subDays(4)->toDateString(),
                'status' => 'completed',
                'assignment_type' => 'random',
                'assigned_by' => $admin?->id,
            ]
        );
        PlacementRotation::updateOrCreate(
            ['registration_id' => $reg16->id, 'rotation_round' => 2],
            [
                'jaksa_id' => $jaksaPembinaan?->id,
                'department' => $jaksaPembinaan?->department,
                'start_date' => now()->subDays(3)->toDateString(),
                'end_date' => now()->addDays(11)->toDateString(),
                'status' => 'active',
                'assignment_type' => 'random',
                'assigned_by' => $admin?->id,
            ]
        );

        // Demo 017 (selesai): Alumni Magang Hukum, Ronde 1 'completed' (Intel) + Ronde 2 'completed' (Pidum)
        [$u17, $reg17] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta17@demo.test', 'Qonita Nurul', 'mahasiswa', 'Universitas Gadjah Mada', '21/478917/HK/017', 'Fakultas Hukum', 'Ilmu Hukum', 'selesai', $activePeriod, $magangHukum, 'Telah menyelesaikan seluruh program magang dengan predikat sangat memuaskan.', now()->subDays(40), '017/UN1.FH/KM/2026', 'Ibu Suyatmi', '081299887717', 3.85);
        $attachPracticeDetail($reg17, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Magang kemahiran pidana dan intelijen Kejaksaan.', 'Fakultas Hukum');
        $attachPersyaratan($reg17, 'sah', $admin?->id, 'Dokumen sah.');
        $attachKrsSah($reg17);
        PlacementRotation::updateOrCreate(
            ['registration_id' => $reg17->id, 'rotation_round' => 1],
            [
                'jaksa_id' => $jaksaIntel?->id,
                'department' => $jaksaIntel?->department,
                'start_date' => now()->subDays(32)->toDateString(),
                'end_date' => now()->subDays(18)->toDateString(),
                'status' => 'completed',
                'assignment_type' => 'random',
                'assigned_by' => $admin?->id,
            ]
        );
        PlacementRotation::updateOrCreate(
            ['registration_id' => $reg17->id, 'rotation_round' => 2],
            [
                'jaksa_id' => $jaksaPidum?->id,
                'department' => $jaksaPidum?->department,
                'start_date' => now()->subDays(17)->toDateString(),
                'end_date' => now()->subDays(3)->toDateString(),
                'status' => 'completed',
                'assignment_type' => 'random',
                'assigned_by' => $admin?->id,
            ]
        );

        // Demo 018 (ditolak): Magang Non-Hukum dengan catatan penolakan admin
        [$u18, $reg18] = $seedDemoStudent($numberService->generate($activeDemoDate), 'peserta18@demo.test', 'Rahmat Hidayat', 'mahasiswa', 'UPN Veteran Yogyakarta', '153200018', 'Fakultas Ilmu Sosial dan Ilmu Politik', 'Administrasi Publik / Administrasi Negara', 'ditolak', $activePeriod, $magangNonHukum, 'Mohon maaf, kuota peserta magang periode ini telah terpenuhi.', now()->subDays(15), '018/UPN.FISIP/KM/2026');
        $attachPracticeDetail($reg18, $prodiAdmPublik, 'MAGANG', 'UPN Veteran Yogyakarta', '6', 'Praktik kerja administrasi publik Kejaksaan.', 'Fakultas Ilmu Sosial dan Ilmu Politik');
        $attachPersyaratan($reg18, 'ditolak', $admin?->id, 'Kuota penempatan telah penuh.');

        // Demo 019 (diajukan): Penelitian Skripsi (tanpa periode / sepanjang tahun, activityDetail, abstract teks, pending PDF Gabungan)
        [$u19, $reg19] = $seedDemoStudent(
            $numberService->generate($activeDemoDate),
            'peserta19@demo.test',
            'Siti Aminah',
            'mahasiswa',
            'Universitas Negeri Yogyakarta',
            '21201244019',
            'Fakultas Ilmu Sosial dan Ilmu Politik',
            'Administrasi Publik / Administrasi Negara',
            'diajukan',
            null,
            $penelitian,
            null,
            now()->subDays(2),
            '019/UN34.FISIP/KM/2026'
        );
        $abstractSiti = 'Penelitian kebijakan publik mengenai efektivitas edukasi kesadaran hukum pencegahan cyberbullying di lingkungan Kejaksaan Negeri Sleman.';
        $reg19->update(['research_abstract' => $abstractSiti]);
        RegistrationActivityDetail::updateOrCreate(['registration_id' => $reg19->id], [
            'jenis_kegiatan' => 'PENELITIAN',
            'judul_kegiatan' => 'Efektivitas Kebijakan Preventif Penanganan Cyberbullying di Kejaksaan Negeri Sleman',
            'deskripsi_kegiatan' => 'Observasi program penyuluhan kesadaran hukum dan wawancara tim Intelijen Kejaksaan Negeri Sleman.',
            'tanggal_pelaksanaan' => now()->addDays(21)->toDateString(),
            'jumlah_peserta' => 1,
            'asal_instansi' => 'Universitas Negeri Yogyakarta',
        ]);
        $attachPersyaratan($reg19, 'pending', null, null, 'Dokumen_Persyaratan_Penelitian_Siti.pdf', 840);

        // Demo 020 (diajukan): Magang Hukum, Verifikasi Parsial (1 dokumen sah PDF Gabungan + 1 dokumen pending KRS Semester 5)
        // Spesifik untuk validasi verifikasi bertahap & proteksi tombol 'Setujui Pengajuan'
        [$u20, $reg20] = $seedDemoStudent(
            $numberService->generate($activeDemoDate),
            'peserta20@demo.test',
            'Taufik Hidayat',
            'mahasiswa',
            'Universitas Diponegoro',
            '11000121120020',
            'Fakultas Hukum',
            'Ilmu Hukum',
            'diajukan',
            $activePeriod,
            $magangHukum,
            null,
            now()->subDays(1),
            '020/UNDIP.FH/KM/2026'
        );
        $attachPracticeDetail($reg20, $prodiHukum, 'MAGANG', 'Universitas Diponegoro', '6', 'Praktik kemahiran hukum peradilan pidana khusus dan intelijen.', 'Fakultas Hukum');
        $attachPersyaratan(
            $reg20,
            'sah',
            $admin?->id,
            'Dokumen persyaratan gabungan lengkap dan terverifikasi.',
            'Dokumen_Persyaratan_Taufik.pdf',
            680
        );
        $attachKrs($reg20, 'pending');

        // Demo 021 (diajukan): Penerangan & Penyuluhan Hukum (Penkum / Luhkum) — Tanpa Periode & Tanpa Batas Kuota
        if ($penkum) {
            [$u21, $reg21] = $seedDemoStudent(
                $numberService->generate($activeDemoDate),
                'peserta21@demo.test',
                'Vina Maharani',
                'mahasiswa',
                'Universitas Gadjah Mada',
                '21/478921/HK/021',
                'Fakultas Hukum',
                'Ilmu Hukum',
                'diajukan',
                null,
                $penkum,
                null,
                now()->subHours(12),
                '021/UN1.FH/PKM/2026'
            );
            RegistrationActivityDetail::updateOrCreate(['registration_id' => $reg21->id], [
                'jenis_kegiatan' => 'PENKUM_LUHKUM',
                'judul_kegiatan' => 'Penyuluhan Hukum Pencegahan Judi Online & Kejahatan Siber bagi Pelajar Sleman',
                'deskripsi_kegiatan' => 'Permohonan narasumber Jaksa untuk kegiatan penerangan dan penyuluhan hukum (Jaksa Masuk Sekolah).',
                'tanggal_pelaksanaan' => now()->addDays(15)->toDateString(),
                'jumlah_peserta' => 1,
                'asal_instansi' => 'Universitas Gadjah Mada',
            ]);
            $attachPersyaratan($reg21, 'pending', null, null, 'Dokumen_Persyaratan_Penkum_Vina.pdf', 510);
        }

        // Demo 022 (diajukan): Pendampingan Pengadilan Semu (Moot Court) — Tanpa Periode & Tanpa Batas Kuota
        if ($pengadilanSemu) {
            [$u22, $reg22] = $seedDemoStudent(
                $numberService->generate($activeDemoDate),
                'peserta22@demo.test',
                'Wahyu Pratama',
                'mahasiswa',
                'Universitas Islam Indonesia',
                '21410022',
                'Fakultas Hukum',
                'Ilmu Hukum',
                'diajukan',
                null,
                $pengadilanSemu,
                null,
                now()->subHours(8),
                '022/FH.UII/MCC/2026'
            );
            RegistrationActivityDetail::updateOrCreate(['registration_id' => $reg22->id], [
                'jenis_kegiatan' => 'PENGADILAN_SEMU',
                'judul_kegiatan' => 'Pendampingan Teknis Persidangan Semu (Moot Court) Kompetisi Peradilan Pidana Nasional',
                'deskripsi_kegiatan' => 'Permohonan pendampingan teknis penyusunan berkas tuntutan dan simulasi sidang pidana oleh Jaksa Penuntut Umum.',
                'tanggal_pelaksanaan' => now()->addDays(18)->toDateString(),
                'jumlah_peserta' => 1,
                'asal_instansi' => 'Universitas Islam Indonesia',
            ]);
            $attachPersyaratan($reg22, 'pending', null, null, 'Dokumen_Persyaratan_MootCourt_UII.pdf', 540);
        }

        // =========================================================================
        // 4 SKENARIO TAMBAHAN FORMAT RESMI YYYYMMDD-023 s/d YYYYMMDD-026 (TANGGAL H-2)
        // =========================================================================

        // 1) PKL D4 individu (jumlah_peserta = 1), berlangsung, penempatan Pembinaan + jadwal rotasi ronde 2 (scheduled)
        $regNumExtra1 = $numberService->generate($activeDemoDate);
        [$uExtra1, $regExtra1] = $seedDemoStudent(
            $regNumExtra1,
            'peserta23@demo.test',
            'Raka Pradipta',
            ApplicantProfile::TYPE_MAHASISWA,
            'Sekolah Vokasi UGM',
            '22/501123/SV/21023',
            'Fakultas Ekonomi / Vokasi / Ilmu Sosial',
            'Administrasi Perkantoran',
            'berlangsung',
            $activePeriod,
            $magangNonHukum,
            'Penempatan PKL D4 (Individu) pada Sub Bagian Pembinaan.',
            $now->copy()->subDays(9),
            '023/SV-UGM/PKL/2026',
            null,
            null,
            null,
            ['jenjang_pendidikan' => 'D4', 'semester' => 6],
            $activeDemoDate
        );
        $attachPracticeDetail($regExtra1, $prodiAdmPerkantoran, 'PKL', 'Sekolah Vokasi UGM', '6', 'Praktik administrasi perkantoran dan tata usaha D4 (Individu).', 'Fakultas Ekonomi / Vokasi / Ilmu Sosial', 1);
        $attachPersyaratan($regExtra1, 'sah', $admin?->id, 'Dokumen persyaratan PKL D4 lengkap dan sah.', 'Dokumen_Persyaratan_D4_Raka.pdf', 780);
        PlacementRotation::create([
            'registration_id' => $regExtra1->id,
            'jaksa_id' => null,
            'department' => 'pembinaan',
            'rotation_round' => 1,
            'start_date' => $now->copy()->subDays(5)->toDateString(),
            'end_date' => $now->copy()->addDays(9)->toDateString(),
            'status' => 'active',
            'assignment_type' => 'manual',
            'notes' => 'Ronde 1 PKL D4 (Individu) di Sub Bagian Pembinaan.',
            'assigned_by' => $admin?->id,
        ]);
        PlacementRotation::create([
            'registration_id' => $regExtra1->id,
            'jaksa_id' => null,
            'department' => 'datun',
            'rotation_round' => 2,
            'start_date' => $now->copy()->addDays(10)->toDateString(),
            'end_date' => $now->copy()->addDays(24)->toDateString(),
            'status' => 'scheduled',
            'assignment_type' => 'manual',
            'notes' => 'Rencana rolling ronde 2 ke Seksi Datun.',
            'assigned_by' => $admin?->id,
        ]);

        // 2) PKL SMA (jenjang_pendidikan = 'SMA', semester = null), diajukan, dokumen pending
        $regNumExtra2 = $numberService->generate($activeDemoDate);
        [$uExtra2, $regExtra2] = $seedDemoStudent(
            $regNumExtra2,
            'peserta24@demo.test',
            'Salsa Anindita',
            ApplicantProfile::TYPE_SISWA_SMK,
            'SMA Negeri 1 Sleman',
            '0081234024',
            null,
            'Multimedia',
            'diajukan',
            $activePeriod,
            $magangNonHukum,
            null,
            $activeDemoDate,
            '421.3/024/SMAN1SLM/2026',
            null,
            null,
            null,
            ['jenjang_pendidikan' => 'SMA', 'semester' => null],
            $activeDemoDate
        );
        $attachPracticeDetail($regExtra2, $prodiMultimedia ?? $prodiOtkp, 'PKL', 'SMA Negeri 1 Sleman', null, 'Praktik kerja lapangan pengenalan administrasi dan publikasi di Kejari Sleman.');
        $attachPersyaratan($regExtra2, 'pending', null, null, 'Dokumen_Persyaratan_SMA_Salsa.pdf', 590);

        // 3) Pemohon Umum (kolom akademik null) mengajukan Penkum/Luhkum (period_id = null, status = selesai)
        $regExtra3 = null;
        if ($penkum) {
            $regNumExtra3 = $numberService->generate($activeDemoDate);
            [$uExtra3, $regExtra3] = $seedDemoStudent(
                $regNumExtra3,
                'peserta25@demo.test',
                'Hendra Wijaya',
                ApplicantProfile::TYPE_UMUM,
                null,
                null,
                null,
                null,
                'selesai',
                null,
                $penkum,
                'Kegiatan penerangan dan penyuluhan hukum bersama masyarakat telah terlaksana dengan baik.',
                $now->copy()->subDays(7),
                '025/KT-TRD/X/2026',
                null,
                null,
                null,
                [
                    'jenjang_pendidikan' => null,
                    'institution_name' => null,
                    'nim_nisn' => null,
                    'faculty' => null,
                    'study_program' => null,
                    'semester' => null,
                    'gpa' => null,
                ],
                $activeDemoDate
            );
            RegistrationActivityDetail::updateOrCreate(['registration_id' => $regExtra3->id], [
                'jenis_kegiatan' => 'PENKUM_LUHKUM',
                'judul_kegiatan' => 'Penyuluhan Hukum Anti-Penipuan Digital bagi Karang Taruna Tridadi',
                'deskripsi_kegiatan' => 'Permohonan narasumber penyuluhan hukum untuk warga dan pemuda di wilayah Tridadi, Sleman.',
                'tanggal_pelaksanaan' => $now->copy()->subDays(1)->toDateString(),
                'jumlah_peserta' => 1,
                'asal_instansi' => 'Karang Taruna Tridadi, Sleman',
            ]);
            $attachPersyaratan($regExtra3, 'sah', $admin?->id, 'Dokumen surat permohonan resmi valid.', 'Dokumen_Persyaratan_Penkum_Umum.pdf', 480);
        }

        // 4) Pemohon Pengadilan Semu berstatus perlu_perbaikan dengan dokumen ditolak + catatan admin
        $regExtra4 = null;
        if ($pengadilanSemu) {
            $regNumExtra4 = $numberService->generate($activeDemoDate);
            [$uExtra4, $regExtra4] = $seedDemoStudent(
                $regNumExtra4,
                'peserta26@demo.test',
                'Nadia Kusuma',
                ApplicantProfile::TYPE_MAHASISWA,
                'Universitas Muhammadiyah Yogyakarta',
                '20220610026',
                'Fakultas Hukum',
                'Ilmu Hukum',
                'perlu_perbaikan',
                null,
                $pengadilanSemu,
                'Jadwal simulasi sidang pada PDF gabungan belum memuat rincian sesi pendampingan Jaksa.',
                $now->copy()->subDays(4),
                '026/FH-UMY/MCC/2026',
                null,
                null,
                null,
                ['jenjang_pendidikan' => 'S1', 'semester' => 6],
                $activeDemoDate
            );
            RegistrationActivityDetail::updateOrCreate(['registration_id' => $regExtra4->id], [
                'jenis_kegiatan' => 'PENGADILAN_SEMU',
                'judul_kegiatan' => 'Pendampingan Persidangan Semu Tindak Pidana Korupsi FH UMY',
                'deskripsi_kegiatan' => 'Permohonan pendampingan teknis penyusunan dakwaan dan replik untuk tim peradilan semu.',
                'tanggal_pelaksanaan' => $now->copy()->addDays(20)->toDateString(),
                'jumlah_peserta' => 1,
                'asal_instansi' => 'Universitas Muhammadiyah Yogyakarta',
            ]);
            $attachPersyaratan(
                $regExtra4,
                'ditolak',
                $admin?->id,
                'Jadwal simulasi sidang pada PDF gabungan belum memuat rincian sesi pendampingan Jaksa.',
                'Dokumen_Persyaratan_MootCourt_UMY.pdf',
                560
            );
        }

        // =========================================================================
        // ARSIP SIKLUS LAMPAU (PeriodHistory + 4 Arsip Alumni YYYYMMDD-001..004 pada H-3 bulan, SEBELUM quota_reset_at)
        // =========================================================================
        $regArsip1 = null;
        $regArsip2 = null;
        $regArsip3 = null;
        $regArsip4 = null;
        $archiveCreatedAt = $archiveDate;

        if ($activePeriod) {
            $archiveStartedAt = $now->copy()->subMonths(6);

            PeriodHistory::create([
                'period_id' => $activePeriod->id,
                'label' => 'Siklus Gasal 2025/2026 (Arsip Seeder)',
                'name' => $activePeriod->name,
                'slug' => $activePeriod->slug,
                'registration_start_at' => $activePeriod->registration_start_at?->copy()->subMonths(6) ?? $archiveStartedAt,
                'registration_end_at' => $activePeriod->registration_end_at?->copy()->subMonths(6) ?? $now->copy()->subMonths(4),
                'internship_start_date' => $activePeriod->internship_start_date?->copy()->subMonths(6)?->toDateString() ?? $now->copy()->subMonths(5)->toDateString(),
                'internship_end_date' => $activePeriod->internship_end_date?->copy()->subMonths(6)?->toDateString() ?? $now->copy()->subMonths(2)->toDateString(),
                'kuota_hukum' => (int) ($activePeriod->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA),
                'kuota_non_hukum_sma' => (int) ($activePeriod->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA),
                'filled_hukum' => 2,
                'filled_non_hukum_sma' => 1,
                'total_registrations' => 4,
                'started_at' => $archiveStartedAt,
                'reset_at' => $quotaResetAt,
                'reset_by' => $admin?->id,
            ]);

            // Arsip Alumni 001: Magang Hukum Selesai (Siklus Lampau)
            [, $regArsip1] = $seedDemoStudent(
                $numberService->generate($archiveDate),
                'alumni01@alumni.demo.test',
                'Bagus Prakosa (Alumni)',
                ApplicantProfile::TYPE_MAHASISWA,
                'Universitas Gadjah Mada',
                '20/456001/HK/20201',
                'Fakultas Hukum',
                'Ilmu Hukum',
                'selesai',
                $activePeriod,
                $magangHukum,
                'Telah menuntaskan magang siklus gasal 2025/2026.',
                $archiveCreatedAt,
                'ARS/001/FH-UGM/2025',
                null,
                null,
                null,
                ['jenjang_pendidikan' => 'S1', 'semester' => 6],
                $archiveCreatedAt
            );
            $attachPracticeDetail($regArsip1, $prodiHukum, 'MAGANG', 'Universitas Gadjah Mada', '6', 'Arsip magang hukum siklus gasal 2025/2026.', 'Fakultas Hukum');
            $attachPersyaratan($regArsip1, 'sah', $admin?->id, 'Dokumen arsip valid.');
            $attachKrsSah($regArsip1);
            PlacementRotation::create([
                'registration_id' => $regArsip1->id,
                'jaksa_id' => $jaksaPidum?->id,
                'department' => $jaksaPidum?->department ?? 'pidum',
                'rotation_round' => 1,
                'start_date' => $archiveCreatedAt->copy()->addWeek()->toDateString(),
                'end_date' => $archiveCreatedAt->copy()->addWeeks(3)->toDateString(),
                'status' => 'completed',
                'assignment_type' => 'random',
                'assigned_by' => $admin?->id,
            ]);

            // Arsip Alumni 002: Magang Hukum Selesai (Siklus Lampau)
            [, $regArsip2] = $seedDemoStudent(
                $numberService->generate($archiveDate),
                'alumni02@alumni.demo.test',
                'Clara Widyasari (Alumni)',
                ApplicantProfile::TYPE_MAHASISWA,
                'Universitas Islam Indonesia',
                '20410902',
                'Fakultas Hukum',
                'Ilmu Hukum',
                'selesai',
                $activePeriod,
                $magangHukum,
                'Telah menuntaskan magang siklus gasal 2025/2026.',
                $archiveCreatedAt,
                'ARS/002/FH-UII/2025',
                null,
                null,
                null,
                ['jenjang_pendidikan' => 'S1', 'semester' => 7],
                $archiveCreatedAt
            );
            $attachPracticeDetail($regArsip2, $prodiHukum, 'MAGANG', 'Universitas Islam Indonesia', '7', 'Arsip magang hukum siklus gasal 2025/2026.', 'Fakultas Hukum');
            $attachPersyaratan($regArsip2, 'sah', $admin?->id, 'Dokumen arsip valid.');
            $attachKrsSah($regArsip2);
            PlacementRotation::create([
                'registration_id' => $regArsip2->id,
                'jaksa_id' => $jaksaDatun?->id,
                'department' => $jaksaDatun?->department ?? 'datun',
                'rotation_round' => 1,
                'start_date' => $archiveCreatedAt->copy()->addWeek()->toDateString(),
                'end_date' => $archiveCreatedAt->copy()->addWeeks(3)->toDateString(),
                'status' => 'completed',
                'assignment_type' => 'random',
                'assigned_by' => $admin?->id,
            ]);

            // Arsip Alumni 003: PKL Non-Hukum Selesai (Siklus Lampau)
            [, $regArsip3] = $seedDemoStudent(
                $numberService->generate($archiveDate),
                'alumni03@alumni.demo.test',
                'Dimas Kurniawan (Alumni)',
                ApplicantProfile::TYPE_MAHASISWA,
                'UPN Veteran Yogyakarta',
                '152210903',
                'Fakultas Ilmu Budaya / Vokasi / Kearsipan',
                'Arsiparis',
                'selesai',
                $activePeriod,
                $magangNonHukum,
                'Telah menuntaskan PKL kearsipan siklus gasal 2025/2026.',
                $archiveCreatedAt,
                'ARS/003/UPN-VOK/2025',
                null,
                null,
                null,
                ['jenjang_pendidikan' => 'D3', 'semester' => 5],
                $archiveCreatedAt
            );
            $attachPracticeDetail($regArsip3, $prodiArsiparis, 'PKL', 'UPN Veteran Yogyakarta', '5', 'Arsip PKL Non-Hukum siklus gasal 2025/2026.', 'Fakultas Ilmu Budaya / Vokasi / Kearsipan');
            $attachPersyaratan($regArsip3, 'sah', $admin?->id, 'Dokumen arsip valid.');
            PlacementRotation::create([
                'registration_id' => $regArsip3->id,
                'jaksa_id' => null,
                'department' => 'pembinaan',
                'rotation_round' => 1,
                'start_date' => $archiveCreatedAt->copy()->addWeek()->toDateString(),
                'end_date' => $archiveCreatedAt->copy()->addWeeks(5)->toDateString(),
                'status' => 'completed',
                'assignment_type' => 'manual',
                'assigned_by' => $admin?->id,
            ]);

            // Arsip Alumni 004: Magang Hukum Ditolak (Siklus Lampau)
            [, $regArsip4] = $seedDemoStudent(
                $numberService->generate($archiveDate),
                'alumni04@alumni.demo.test',
                'Erwin Mahendra (Alumni)',
                ApplicantProfile::TYPE_MAHASISWA,
                'Universitas Atma Jaya Yogyakarta',
                '210514904',
                'Fakultas Hukum',
                'Ilmu Hukum',
                'ditolak',
                $activePeriod,
                $magangHukum,
                'Kuota Magang Hukum pada siklus gasal 2025/2026 telah penuh.',
                $archiveCreatedAt,
                'ARS/004/FH-UAJY/2025',
                null,
                null,
                null,
                ['jenjang_pendidikan' => 'S1', 'semester' => 6],
                $archiveCreatedAt
            );
            $attachPracticeDetail($regArsip4, $prodiHukum, 'MAGANG', 'Universitas Atma Jaya Yogyakarta', '6', 'Arsip pengajuan magang hukum siklus gasal 2025/2026.', 'Fakultas Hukum');
            $attachPersyaratan($regArsip4, 'ditolak', $admin?->id, 'Kuota pada siklus tersebut telah penuh.');
        }

        // =========================================================================
        // NOTIFIKASI PEMOHON IDEMPOTEN (TANPA KODE REG-*, VARIASI READ & UNREAD)
        // =========================================================================
        // Tandai salah satu notifikasi penempatan otomatis (peserta15 / demo 015) sebagai sudah dibaca
        ApplicantNotification::where('registration_id', $reg15->id)->update([
            'read_at' => $now->copy()->subDay(),
        ]);

        $statusNotificationSpecs = [
            [$reg5, false],     // perlu_perbaikan (unread)
            [$reg6, true],      // perlu_perbaikan (read)
            [$reg7, false],     // terverifikasi (unread)
            [$reg8, false],     // disetujui menunggu penempatan (unread)
            [$reg9, true],      // disetujui menunggu penempatan (read)
            [$reg10, false],    // disetujui menunggu penempatan (unread)
            [$reg11, true],     // disetujui non-magang (read)
            [$reg18, false],    // ditolak (unread)
            [$reg16, true],     // berlangsung (read)
            [$reg17, true],     // selesai (read)
            [$regExtra1, false], // berlangsung D4 multi-peserta (unread)
            [$regExtra3, false], // selesai Penkum Umum (unread)
            [$regExtra4, false], // perlu_perbaikan Pengadilan Semu (unread)
            [$regArsip1, true], // selesai arsip (read)
            [$regArsip2, true], // selesai arsip (read)
            [$regArsip3, true], // selesai arsip (read)
            [$regArsip4, true], // ditolak arsip (read)
        ];

        foreach ($statusNotificationSpecs as [$targetReg, $isRead]) {
            if (! $targetReg) {
                continue;
            }

            $targetReg->loadMissing('category');
            $notification = ApplicantNotification::notifyStatusChange($targetReg);
            if ($isRead) {
                $notification->update([
                    'read_at' => $now->copy()->subDay(),
                ]);
            }
        }

        // Bersihkan sisa 2 periode legacy seeder bila sudah tidak memiliki registrasi terkait
        Period::whereIn('slug', ['gelombang-ii-genap-2027', 'gelombang-khusus-2025-2026'])
            ->doesntHave('registrations')
            ->get()
            ->each(function (Period $legacyPeriod): void {
                $legacyPeriod->quotas()->delete();
                $legacyPeriod->delete();
            });

        // Sinkronkan kuota terisi pada kedua gelombang resmi
        foreach ([$activePeriod, $wave2Period] as $period) {
            if (! $period) {
                continue;
            }
            foreach ($allCategories as $cat) {
                Quota::syncFilled($period->id, $cat->id);
            }
        }
    }
}
