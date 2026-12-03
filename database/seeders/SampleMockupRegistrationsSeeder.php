<?php

namespace Database\Seeders;

use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SampleMockupRegistrationsSeeder extends Seeder
{
    /**
     * Run the database seeds for 5 Mockup registrations.
     */
    public function run(): void
    {
        // 1. Pastikan data prasyarat dasar telah tersedia
        $admin = User::where('email', 'admin@kejaksaan.go.id')->first()
            ?? User::whereIn('role', User::ADMIN_ROLES)->first();

        $activePeriod = Period::where('is_active', true)->first()
            ?? Period::first();

        if (! $activePeriod) {
            $this->call(PeriodSeeder::class);
            $activePeriod = Period::where('is_active', true)->first() ?? Period::first();
        }

        $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
        $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
        $penelitian = SubmissionCategory::whereIn('slug', ['penelitian', 'penelitian-riset'])->first();

        if (! $magangHukum || ! $magangNonHukum || ! $penelitian) {
            $this->call(CategorySeeder::class);
            $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
            $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
            $penelitian = SubmissionCategory::whereIn('slug', ['penelitian', 'penelitian-riset'])->first();
        }

        $this->call(StudyProgramSeeder::class);

        // Alias untuk kompatibilitas variabel sebelumnya
        $magangReguler = $magangHukum;
        $penelitianRiset = $penelitian;
        $pklSmk = $magangNonHukum;

        // Prodi untuk relasi detail
        $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->where('name', 'Ilmu Hukum')->first();
        $prodiSmkPerkantoran = StudyProgram::where('kategori', 'SMA_SMK')->where('name', 'Otomatisasi dan Tata Kelola Perkantoran')->first()
            ?? StudyProgram::where('kategori', 'SMA_SMK')->first();
        $prodiHukumBisnis = StudyProgram::where('kategori', 'HUKUM')->where('name', 'Hukum Bisnis')->first();

        // Dokumen types (skema baru: Dokumen Persyaratan PDF Gabungan + KRS Semester 5)
        $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->first();
        $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->first();

        if (! $docPersyaratan || ! $docKrs) {
            $this->call(DocumentTypeSeeder::class);
            $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->first();
            $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->first();
        }

        // 2. Siapkan dummy file aman di disk local agar SecureDocumentController bisa stream tanpa 404
        $disk = Storage::disk('local');
        $dummyPdfContent = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Resources<<>>>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000052 00000 n \n0000000108 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n185\n%%EOF";

        $sampleFiles = [
            'documents/dokumen-persyaratan-sample.pdf' => $dummyPdfContent,
            'documents/krs-semester-5-sample.pdf' => $dummyPdfContent,
        ];
        foreach ($sampleFiles as $path => $content) {
            if (! $disk->exists($path)) {
                $disk->put($path, $content);
            }
        }

        // =========================================================================
        // 1. AULIA RAHMA (Univ. Gadjah Mada, Magang Hukum, status 'diajukan', 2 berkas tersimpan)
        // =========================================================================
        $userAulia = User::updateOrCreate(
            ['email' => 'aulia.rahma@mail.ugm.ac.id'],
            [
                'name' => 'Aulia Rahma',
                'password' => Hash::make('password'),
                'phone_number' => '081234567001',
                'role' => User::ROLE_PEMOHON,
                'must_change_password' => false,
                'is_active' => true,
            ]
        );

        ApplicantProfile::updateOrCreate(
            ['user_id' => $userAulia->id],
            [
                'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
                'jenjang_pendidikan' => 'S1',
                'birth_place' => 'Sleman',
                'birth_date' => '2003-05-12',
                'gender' => 'P',
                'address' => 'Jl. Kaliurang KM 5, Caturtunggal, Depok, Sleman',
                'emergency_contact_name' => 'Bpk. Rahmad Hidayat',
                'emergency_contact_phone' => '081399887766',
                'institution_name' => 'Universitas Gadjah Mada',
                'nim_nisn' => '21/478921/HK/22819',
                'faculty' => 'Fakultas Hukum',
                'study_program' => 'Ilmu Hukum',
                'semester' => 6,
                'gpa' => 3.82,
            ]
        );

        $regAulia = Registration::updateOrCreate(
            ['registration_number' => 'REG-2026-0001'],
            [
                'user_id' => $userAulia->id,
                'period_id' => $activePeriod->id,
                'category_id' => $magangHukum->id,
                'status' => 'diajukan',
                'keterangan_admin' => null,
                'cover_letter_number' => '045/UN1.FH/WD.1/KM/2026',
                'cover_letter_date' => now()->subDays(3)->toDateString(),
                'motivation' => 'Ingin mempelajari dan mempraktikkan proses hukum serta tata kelola administrasi di Kejaksaan Negeri Sleman.',
                'research_abstract' => null,
                'submitted_at' => now()->subDays(2),
            ]
        );

        RegistrationPracticeDetail::updateOrCreate(
            ['registration_id' => $regAulia->id],
            [
                'study_program_id' => $prodiHukum?->id,
                'study_program' => $prodiHukum?->name ?? 'Ilmu Hukum',
                'faculty' => 'Fakultas Hukum',
                'study_program_category' => StudyProgram::KATEGORI_HUKUM,
                'jenis_program' => 'MAGANG',
                'asal_instansi' => 'Universitas Gadjah Mada',
                'semester' => '6',
                'jumlah_peserta' => 1,
                'tujuan' => 'Ingin mempelajari dan mempraktikkan proses hukum serta tata kelola administrasi di Kejaksaan Negeri Sleman.',
            ]
        );

        // 2 berkas wajib Magang Hukum tersimpan (status pending: Dokumen Persyaratan PDF Gabungan & KRS Semester 5)
        $auliaDocs = [
            ['type' => $docPersyaratan, 'path' => 'documents/dokumen-persyaratan-sample.pdf', 'name' => 'Dokumen_Persyaratan_UGM_Aulia.pdf', 'ext' => 'pdf', 'size' => 1460, 'status' => 'pending', 'ket' => null],
            ['type' => $docKrs, 'path' => 'documents/krs-semester-5-sample.pdf', 'name' => 'KRS_Semester_5_UGM_Aulia.pdf', 'ext' => 'pdf', 'size' => 390, 'status' => 'pending', 'ket' => null],
        ];
        $this->syncMockupDocuments($regAulia, $auliaDocs, null, null);

        // =========================================================================
        // 2. BIMA PRATAMA (SMK Negeri 1 Sleman, PKL SMK, status 'terverifikasi')
        // =========================================================================
        $userBima = User::updateOrCreate(
            ['email' => 'bima.pratama@smkn1sleman.sch.id'],
            [
                'name' => 'Bima Pratama',
                'password' => Hash::make('password'),
                'phone_number' => '081234567002',
                'role' => User::ROLE_PEMOHON,
                'must_change_password' => false,
                'is_active' => true,
            ]
        );

        ApplicantProfile::updateOrCreate(
            ['user_id' => $userBima->id],
            [
                'applicant_type' => ApplicantProfile::TYPE_SISWA_SMK,
                'jenjang_pendidikan' => 'SMK',
                'birth_place' => 'Sleman',
                'birth_date' => '2007-08-14',
                'gender' => 'L',
                'address' => 'Jl. Magelang KM 12, Tridadi, Sleman',
                'emergency_contact_name' => 'Ibu Sri Handayani',
                'emergency_contact_phone' => '081322110099',
                'institution_name' => 'SMK Negeri 1 Sleman',
                'nim_nisn' => '0075849102',
                'faculty' => null,
                'study_program' => 'Otomatisasi dan Tata Kelola Perkantoran',
                'semester' => null,
                'gpa' => 3.65,
            ]
        );

        $regBima = Registration::updateOrCreate(
            ['registration_number' => 'REG-2026-0002'],
            [
                'user_id' => $userBima->id,
                'period_id' => $activePeriod->id,
                'category_id' => $magangNonHukum->id,
                'status' => 'terverifikasi',
                'keterangan_admin' => 'Seluruh berkas persyaratan PKL SMK lengkap dan sah.',
                'cover_letter_number' => '421.5/312/SMKN1SLM/2026',
                'cover_letter_date' => now()->subDays(6)->toDateString(),
                'motivation' => 'Praktik kerja lapangan administrasi kelembagaan dan tata kelola perkantoran di Kejari Sleman.',
                'research_abstract' => null,
                'submitted_at' => now()->subDays(5),
            ]
        );

        RegistrationPracticeDetail::updateOrCreate(
            ['registration_id' => $regBima->id],
            [
                'study_program_id' => $prodiSmkPerkantoran?->id,
                'study_program' => $prodiSmkPerkantoran?->name ?? 'Otomatisasi dan Tata Kelola Perkantoran',
                'faculty' => null,
                'study_program_category' => StudyProgram::KATEGORI_NON_HUKUM,
                'jenis_program' => 'PKL',
                'asal_instansi' => 'SMK Negeri 1 Sleman',
                'semester' => null,
                'jumlah_peserta' => 1,
                'tujuan' => 'Praktik kerja lapangan administrasi kelembagaan dan tata kelola perkantoran di Kejari Sleman.',
            ]
        );

        $bimaDocs = [
            ['type' => $docPersyaratan, 'path' => 'documents/dokumen-persyaratan-sample.pdf', 'name' => 'Dokumen_Persyaratan_SMKN1Sleman_Bima.pdf', 'ext' => 'pdf', 'size' => 1140, 'status' => 'sah', 'ket' => 'Dokumen valid dan sesuai ketentuan.'],
        ];
        $this->syncMockupDocuments($regBima, $bimaDocs, $admin?->id, now()->subDays(3));

        // =========================================================================
        // 3. CITRA LESTARI (Univ. Islam Indonesia, Riset Skripsi, status 'perlu_perbaikan')
        //    Dokumen Persyaratan (PDF Gabungan) berstatus 'ditolak' dengan keterangan "KTP buram, harap unggah ulang yang jelas"
        // =========================================================================
        $userCitra = User::updateOrCreate(
            ['email' => 'citra.lestari@students.uii.ac.id'],
            [
                'name' => 'Citra Lestari',
                'password' => Hash::make('password'),
                'phone_number' => '081234567003',
                'role' => User::ROLE_PEMOHON,
                'must_change_password' => false,
                'is_active' => true,
            ]
        );

        ApplicantProfile::updateOrCreate(
            ['user_id' => $userCitra->id],
            [
                'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
                'jenjang_pendidikan' => 'S1',
                'birth_place' => 'Yogyakarta',
                'birth_date' => '2002-09-21',
                'gender' => 'P',
                'address' => 'Jl. Kaliurang KM 14.5, Ngaglik, Sleman',
                'emergency_contact_name' => 'Bpk. Hartono',
                'emergency_contact_phone' => '081277665544',
                'institution_name' => 'Universitas Islam Indonesia',
                'nim_nisn' => '20410188',
                'faculty' => 'Fakultas Hukum',
                'study_program' => 'Hukum Bisnis',
                'semester' => 8,
                'gpa' => 3.75,
            ]
        );

        $citraAbstract = 'Penelitian ini bertujuan menganalisis implementasi mekanisme keadilan restoratif (restorative justice) oleh Jaksa Penuntut Umum dalam penyelesaian perkara tindak pidana tertentu di Kejaksaan Negeri Sleman berdasarkan Peraturan Kejaksaan RI Nomor 15 Tahun 2020. Fokus telaah mencakup pertimbangan kemanfaatan hukum, persetujuan korban, serta efektivitas pemulihan keadaan semula di wilayah hukum Sleman.';

        $regCitra = Registration::updateOrCreate(
            ['registration_number' => 'REG-2026-0003'],
            [
                'user_id' => $userCitra->id,
                'period_id' => null,
                'category_id' => $penelitian->id,
                'status' => 'perlu_perbaikan',
                'keterangan_admin' => 'KTP buram, harap unggah ulang yang jelas',
                'cover_letter_number' => '118/FH/UII/X/2026',
                'cover_letter_date' => now()->subDays(8)->toDateString(),
                'motivation' => 'Pengambilan data empiris putusan penghentian penuntutan berdasarkan keadilan restoratif di Kejari Sleman.',
                'research_abstract' => $citraAbstract,
                'submitted_at' => now()->subDays(7),
            ]
        );

        RegistrationActivityDetail::updateOrCreate(
            ['registration_id' => $regCitra->id],
            [
                'jenis_kegiatan' => 'PENELITIAN',
                'judul_kegiatan' => 'Implementasi Mekanisme Keadilan Restoratif oleh Jaksa Penuntut Umum di Kejaksaan Negeri Sleman',
                'deskripsi_kegiatan' => $citraAbstract,
                'tanggal_pelaksanaan' => now()->addDays(14)->toDateString(),
                'jumlah_peserta' => 1,
                'asal_instansi' => 'Universitas Islam Indonesia',
            ]
        );

        $citraDocs = [
            ['type' => $docPersyaratan, 'path' => 'documents/dokumen-persyaratan-sample.pdf', 'name' => 'Dokumen_Persyaratan_UII_Citra.pdf', 'ext' => 'pdf', 'size' => 1900, 'status' => 'ditolak', 'ket' => 'KTP buram, harap unggah ulang yang jelas'],
        ];
        $this->syncMockupDocuments($regCitra, $citraDocs, $admin?->id, now()->subDays(1));

        // =========================================================================
        // 4. DEWI ANGGRAINI (Univ. Atma Jaya, status 'disetujui' Admin, siap antrean penempatan)
        // =========================================================================
        $userDewi = User::updateOrCreate(
            ['email' => 'dewi.anggraini@students.uajy.ac.id'],
            [
                'name' => 'Dewi Anggraini',
                'password' => Hash::make('password'),
                'phone_number' => '081234567004',
                'role' => User::ROLE_PEMOHON,
                'must_change_password' => false,
                'is_active' => true,
            ]
        );

        ApplicantProfile::updateOrCreate(
            ['user_id' => $userDewi->id],
            [
                'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
                'jenjang_pendidikan' => 'S1',
                'birth_place' => 'Sleman',
                'birth_date' => '2002-03-05',
                'gender' => 'P',
                'address' => 'Babarsari No. 44, Depok, Sleman',
                'emergency_contact_name' => 'Bpk. Anggoro',
                'emergency_contact_phone' => '081355443322',
                'institution_name' => 'Universitas Atma Jaya Yogyakarta',
                'nim_nisn' => '190513482',
                'faculty' => 'Fakultas Hukum',
                'study_program' => 'Ilmu Hukum',
                'semester' => 7,
                'gpa' => 3.88,
            ]
        );

        $regDewi = Registration::updateOrCreate(
            ['registration_number' => 'REG-2026-0004'],
            [
                'user_id' => $userDewi->id,
                'period_id' => $activePeriod->id,
                'category_id' => $magangHukum->id,
                'status' => 'disetujui',
                'keterangan_admin' => 'Disetujui Admin Kejaksaan Negeri Sleman untuk ditempatkan ke Jaksa Pembimbing.',
                'cover_letter_number' => '567/UAJY/FH/XI/2026',
                'cover_letter_date' => now()->subDays(12)->toDateString(),
                'motivation' => 'Memperdalam penanganan perkara di Seksi Perdata dan Tata Usaha Negara (Datun).',
                'research_abstract' => null,
                'submitted_at' => now()->subDays(10),
            ]
        );

        RegistrationPracticeDetail::updateOrCreate(
            ['registration_id' => $regDewi->id],
            [
                'study_program_id' => $prodiHukum?->id,
                'study_program' => $prodiHukum?->name ?? 'Ilmu Hukum',
                'faculty' => 'Fakultas Hukum',
                'study_program_category' => StudyProgram::KATEGORI_HUKUM,
                'jenis_program' => 'MAGANG',
                'asal_instansi' => 'Universitas Atma Jaya Yogyakarta',
                'semester' => '7',
                'jumlah_peserta' => 1,
                'tujuan' => 'Memperdalam penanganan perkara di Seksi Perdata dan Tata Usaha Negara (Datun).',
            ]
        );

        $dewiDocs = [
            ['type' => $docPersyaratan, 'path' => 'documents/dokumen-persyaratan-sample.pdf', 'name' => 'Dokumen_Persyaratan_UAJY_Dewi.pdf', 'ext' => 'pdf', 'size' => 1490, 'status' => 'sah', 'ket' => 'Terverifikasi dan disetujui Admin.'],
            ['type' => $docKrs, 'path' => 'documents/krs-semester-5-sample.pdf', 'name' => 'KRS_Semester_5_Dewi_Anggraini.pdf', 'ext' => 'pdf', 'size' => 410, 'status' => 'sah', 'ket' => 'Terverifikasi dan disetujui Admin.'],
        ];
        $this->syncMockupDocuments($regDewi, $dewiDocs, $admin?->id, now()->subDays(6));

        // =========================================================================
        // 5. EKO SAPUTRA (Univ. Negeri Yogyakarta, status 'penempatan', rotasi aktif dg Jaksa)
        // =========================================================================
        $userEko = User::updateOrCreate(
            ['email' => 'eko.saputra@student.uny.ac.id'],
            [
                'name' => 'Eko Saputra',
                'password' => Hash::make('password'),
                'phone_number' => '081234567005',
                'role' => User::ROLE_PEMOHON,
                'must_change_password' => false,
                'is_active' => true,
            ]
        );

        ApplicantProfile::updateOrCreate(
            ['user_id' => $userEko->id],
            [
                'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
                'jenjang_pendidikan' => 'S1',
                'birth_place' => 'Bantul',
                'birth_date' => '2001-11-10',
                'gender' => 'L',
                'address' => 'Jl. Colombo No. 1, Caturtunggal, Depok, Sleman',
                'emergency_contact_name' => 'Ibu Maryani',
                'emergency_contact_phone' => '081233445566',
                'institution_name' => 'Universitas Negeri Yogyakarta',
                'nim_nisn' => '21201241033',
                'faculty' => 'Fakultas Ilmu Sosial dan Hukum',
                'study_program' => 'Ilmu Hukum',
                'semester' => 6,
                'gpa' => 3.70,
            ]
        );

        $regEko = Registration::updateOrCreate(
            ['registration_number' => 'REG-2026-0005'],
            [
                'user_id' => $userEko->id,
                'period_id' => $activePeriod->id,
                'category_id' => $magangHukum->id,
                'status' => 'penempatan',
                'keterangan_admin' => 'Telah dialokasikan rotasi penempatan aktif ke Jaksa Pembimbing Seksi Tindak Pidana Umum.',
                'cover_letter_number' => '089/UN34.14/KM/2026',
                'cover_letter_date' => now()->subDays(20)->toDateString(),
                'motivation' => 'Praktik langsung administrasi penuntutan tindak pidana umum di Kejari Sleman.',
                'research_abstract' => null,
                'submitted_at' => now()->subDays(18),
            ]
        );

        RegistrationPracticeDetail::updateOrCreate(
            ['registration_id' => $regEko->id],
            [
                'study_program_id' => $prodiHukum?->id,
                'study_program' => $prodiHukum?->name ?? 'Ilmu Hukum',
                'faculty' => 'Fakultas Ilmu Sosial dan Hukum',
                'study_program_category' => StudyProgram::KATEGORI_HUKUM,
                'jenis_program' => 'MAGANG',
                'asal_instansi' => 'Universitas Negeri Yogyakarta',
                'semester' => '6',
                'jumlah_peserta' => 1,
                'tujuan' => 'Praktik langsung administrasi penuntutan tindak pidana umum di Kejari Sleman.',
            ]
        );

        $ekoDocs = [
            ['type' => $docPersyaratan, 'path' => 'documents/dokumen-persyaratan-sample.pdf', 'name' => 'Dokumen_Persyaratan_UNY_Eko.pdf', 'ext' => 'pdf', 'size' => 1410, 'status' => 'sah', 'ket' => 'Lengkap dan sah.'],
            ['type' => $docKrs, 'path' => 'documents/krs-semester-5-sample.pdf', 'name' => 'KRS_Semester_5_UNY_Eko.pdf', 'ext' => 'pdf', 'size' => 390, 'status' => 'sah', 'ket' => 'Lengkap dan sah.'],
        ];
        $this->syncMockupDocuments($regEko, $ekoDocs, $admin?->id, now()->subDays(14));

        // Relasi rotasi aktif dengan Jaksa (Jaksa Pidum: Budi Santoso)
        $jaksa = JaksaMentor::where('department', 'pidum')->first()
            ?? JaksaMentor::where('is_active', true)->first();

        if ($jaksa) {
            PlacementRotation::updateOrCreate(
                [
                    'registration_id' => $regEko->id,
                    'rotation_round' => 1,
                ],
                [
                    'jaksa_id' => $jaksa->id,
                    'department' => $jaksa->department,
                    'start_date' => now()->subDays(3)->toDateString(),
                    'end_date' => now()->addDays(11)->toDateString(), // 14 hari
                    'status' => 'active',
                    'assignment_type' => 'manual',
                    'notes' => 'Rotasi Putaran I - Penugasan telaah berkas perkara tilang dan prapenuntutan (Praktek Sidang & Administrasi Perkara Pidum)',
                    'assigned_by' => $admin?->id,
                ]
            );
        }

        // =========================================================================
        // 6. FAJAR NUGROHO (Univ. Ahmad Dahlan, Penelitian Hukum, status 'disetujui')
        // =========================================================================
        if ($penelitian) {
            $userFajar = User::updateOrCreate(
                ['email' => 'fajar.nugroho@law.uad.ac.id'],
                [
                    'name' => 'Fajar Nugroho (Mahasiswa Riset UAD)',
                    'password' => Hash::make('password'),
                    'phone_number' => '081234567006',
                    'role' => User::ROLE_PEMOHON,
                    'must_change_password' => false,
                    'is_active' => true,
                ]
            );

            ApplicantProfile::updateOrCreate(
                ['user_id' => $userFajar->id],
                [
                    'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
                    'jenjang_pendidikan' => 'S1',
                    'birth_place' => 'Yogyakarta',
                    'birth_date' => '2001-04-12',
                    'gender' => 'L',
                    'address' => 'Jl. Ringroad Selatan, Banguntapan, Bantul',
                    'emergency_contact_name' => 'Bpk. Subagyo',
                    'emergency_contact_phone' => '081266554433',
                    'institution_name' => 'Universitas Ahmad Dahlan',
                    'nim_nisn' => '2000024001',
                    'faculty' => 'Fakultas Hukum',
                    'study_program' => 'Ilmu Hukum',
                    'semester' => 6,
                    'gpa' => 3.78,
                ]
            );

            $abstractFajar = 'Penelitian yuridis normatif mengenai efektivitas penyusunan surat dakwaan dan pembuktian tindak pidana korupsi pada Kejaksaan Negeri Sleman.';

            $regFajar = Registration::updateOrCreate(
                ['registration_number' => 'REG-2026-0006'],
                [
                    'user_id' => $userFajar->id,
                    'period_id' => null,
                    'category_id' => $penelitian->id,
                    'status' => 'disetujui',
                    'keterangan_admin' => 'Permohonan izin penelitian skripsi hukum disetujui.',
                    'cover_letter_number' => '078/FH-UAD/E/XI/2026',
                    'cover_letter_date' => now()->subDays(5)->toDateString(),
                    'motivation' => 'Melakukan riset akademik dan wawancara narasumber Jaksa mengenai penanganan perkara tindak pidana korupsi.',
                    'research_abstract' => $abstractFajar,
                    'submitted_at' => now()->subDays(4),
                ]
            );

            RegistrationActivityDetail::updateOrCreate(
                ['registration_id' => $regFajar->id],
                [
                    'jenis_kegiatan' => 'PENELITIAN',
                    'judul_kegiatan' => 'Efektivitas Pembuktian Perkara Tindak Pidana Korupsi di Kejaksaan Negeri Sleman',
                    'deskripsi_kegiatan' => $abstractFajar,
                    'tanggal_pelaksanaan' => now()->addDays(21)->toDateString(),
                    'jumlah_peserta' => 1,
                    'asal_instansi' => 'Universitas Ahmad Dahlan',
                ]
            );

            $fajarDocs = [
                ['type' => $docPersyaratan, 'path' => 'documents/dokumen-persyaratan-sample.pdf', 'name' => 'Dokumen_Persyaratan_UAD_Fajar.pdf', 'ext' => 'pdf', 'size' => 1310, 'status' => 'sah', 'ket' => 'Valid dan disetujui.'],
            ];
            $this->syncMockupDocuments($regFajar, $fajarDocs, $admin?->id, now()->subDays(3));
        }

        // =========================================================================
        // UPDATE KUOTA TERISI PADA GELOMBANG AKTIF SESUAI DATA TERSEBUT
        // =========================================================================
        $quotas = Quota::with('category')->where('period_id', $activePeriod->id)->get();
        foreach ($quotas as $quota) {
            $count = Quota::calculateFilled($activePeriod->id, $quota->category_id, $quota->category);
            $quota->update(['filled' => $count]);
        }
    }

    /**
     * Sinkronkan berkas mockup agar selaras dengan skema dokumen terbaru dan bersih dari dokumen lama.
     *
     * @param  list<array{type: ?DocumentType, path: string, name: string, ext: string, size: int, status: string, ket: ?string}>  $documents
     */
    private function syncMockupDocuments(
        Registration $registration,
        array $documents,
        ?int $verifiedBy,
        mixed $verifiedAt
    ): void {
        $activeTypeIds = [];

        foreach ($documents as $document) {
            if (! $document['type']) {
                continue;
            }

            $activeTypeIds[] = $document['type']->id;

            RegistrationDocument::updateOrCreate(
                [
                    'registration_id' => $registration->id,
                    'document_type_id' => $document['type']->id,
                ],
                [
                    'file_path' => $document['path'],
                    'original_name' => $document['name'],
                    'file_size_kb' => $document['size'],
                    'file_extension' => $document['ext'],
                    'status' => $document['status'],
                    'keterangan' => $document['ket'],
                    'verified_by' => $verifiedBy,
                    'verified_at' => $verifiedAt,
                ]
            );
        }

        if ($activeTypeIds === []) {
            return;
        }

        RegistrationDocument::where('registration_id', $registration->id)
            ->whereNotIn('document_type_id', $activeTypeIds)
            ->delete();
    }
}
