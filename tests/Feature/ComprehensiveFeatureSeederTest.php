<?php

use App\Models\ApplicantNotification;
use App\Models\ApplicantProfile;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PeriodHistory;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\ApplicantQuotaService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ComprehensiveFeatureSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\JaksaMentorSeeder;
use Database\Seeders\PeriodSeeder;
use Database\Seeders\StudyProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

test('comprehensive feature seeder executes idempotently without error and creates all required baseline data', function () {
    $this->freezeTime();

    // 1. Run seeder first time
    $this->seed(ComprehensiveFeatureSeeder::class);

    // 2. Run seeder second time to verify full idempotency
    $this->seed(ComprehensiveFeatureSeeder::class);

    $activeDemoDateKey = now()->subDays(2)->format('Ymd');
    $archiveDateKey = now()->subMonths(3)->format('Ymd');
    $todayDateKey = now()->format('Ymd');

    expect(Registration::where('registration_number', 'like', 'REG-%')->count())->toBe(0);

    $allRegNumbers = Registration::orderBy('registration_number')->pluck('registration_number')->all();
    expect($allRegNumbers)->toHaveCount(30);
    foreach ($allRegNumbers as $regNumber) {
        expect($regNumber)->toMatch('/^\d{8}-\d{3}$/');
    }

    expect(Registration::where('registration_number', 'like', "{$activeDemoDateKey}-%")->count())->toBe(26)
        ->and(Registration::where('registration_number', 'like', "{$archiveDateKey}-%")->count())->toBe(4)
        ->and((int) DB::table('registration_sequences')->where('sequence_date', $activeDemoDateKey)->value('last_number'))->toBe(26)
        ->and((int) DB::table('registration_sequences')->where('sequence_date', $archiveDateKey)->value('last_number'))->toBe(4);
    $this->assertDatabaseMissing('registration_sequences', ['sequence_date' => $todayDateKey]);

    // Assert all 9 registration statuses exist across seeded registrations
    $expectedStatuses = [
        'draft',
        'diajukan',
        'perlu_perbaikan',
        'terverifikasi',
        'disetujui',
        'ditolak',
        'penempatan',
        'berlangsung',
        'selesai',
    ];

    $existingStatuses = Registration::distinct()->pluck('status')->all();
    foreach ($expectedStatuses as $status) {
        expect($existingStatuses)->toContain($status);
    }

    // Assert specific demo numbers exist in YYYYMMDD-NNN format
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-001")->value('status'))->toBe('draft');
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-002")->value('status'))->toBe('diajukan');
    $reg2 = Registration::with('documents.documentType')->where('registration_number', "{$activeDemoDateKey}-002")->first();
    expect($reg2->documents)->toHaveCount(2)
        ->and($reg2->hasUploadedKrsSemester5())->toBeTrue();
    $reg3 = Registration::with('documents.documentType')->where('registration_number', "{$activeDemoDateKey}-003")->first();
    expect($reg3->documents)->toHaveCount(1)
        ->and($reg3->documents->first()->documentType->slug)->toBe(DocumentType::SLUG_DOKUMEN_PERSYARATAN);
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-005")->value('status'))->toBe('perlu_perbaikan');
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-005")->first()->hasVerifiedKrsSemester5())->toBeTrue();
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-006")->value('status'))->toBe('perlu_perbaikan');
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-007")->value('status'))->toBe('terverifikasi');
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-007")->first()->hasVerifiedKrsSemester5())->toBeTrue();
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-008")->value('status'))->toBe('disetujui');
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-008")->first()->hasVerifiedKrsSemester5())->toBeTrue();
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-012")->value('status'))->toBe('penempatan');
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-016")->value('status'))->toBe('berlangsung');
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-017")->value('status'))->toBe('selesai');
    expect(Registration::where('registration_number', "{$activeDemoDateKey}-018")->value('status'))->toBe('ditolak');

    // Assert demo 019 (penelitian) with activityDetail and 1 pending PDF Gabungan document
    $reg19 = Registration::with(['category', 'activityDetail', 'documents.documentType'])->where('registration_number', "{$activeDemoDateKey}-019")->first();
    expect($reg19)->not->toBeNull();
    expect($reg19->status)->toBe('diajukan');
    expect($reg19->period_id)->toBeNull();
    expect($reg19->category->slug)->toBe('penelitian');
    expect($reg19->activityDetail)->not->toBeNull();
    expect($reg19->activityDetail->jenis_kegiatan)->toBe('PENELITIAN');
    expect($reg19->documents()->where('status', 'pending')->count())->toBe(1);
    expect($reg19->documents->first()->documentType->slug)->toBe(DocumentType::SLUG_DOKUMEN_PERSYARATAN);

    // Assert demo 020 (Magang Hukum with partial verification: 1 sah PDF Gabungan + 1 pending KRS Semester 5)
    $reg20 = Registration::with(['category', 'practiceDetail', 'documents'])->where('registration_number', "{$activeDemoDateKey}-020")->first();
    expect($reg20)->not->toBeNull();
    expect($reg20->status)->toBe('diajukan');
    expect($reg20->category->slug)->toBe('magang-hukum');
    expect($reg20->hasUploadedKrsSemester5())->toBeTrue();
    expect($reg20->documents()->where('status', 'sah')->count())->toBe(1);
    expect($reg20->documents()->where('status', 'pending')->count())->toBe(1);
    expect($reg20->allDocumentsApproved())->toBeFalse();

    // Assert all 5 submission categories are represented across active demo registrations
    $categoriesRepresented = Registration::where('registration_number', 'like', "{$activeDemoDateKey}-%")
        ->with('category')
        ->get()
        ->pluck('category.slug')
        ->unique()
        ->values()
        ->all();
    expect($categoriesRepresented)->toHaveCount(5)
        ->toContain('magang-hukum', 'magang-pkl-non-hukum', 'penelitian', 'penkum-luhkum', 'pengadilan-semu');
});

test('comprehensive feature seeder configures all 6 active jaksa departments with max_mentee_capacity 1 and <= 1 active rotation', function () {
    $this->seed(ComprehensiveFeatureSeeder::class);

    $departments = ['pidum', 'pidsus', 'datun', 'intel', 'barang_bukti', 'pembinaan'];

    foreach ($departments as $dept) {
        $mentor = JaksaMentor::where('department', $dept)->where('is_active', true)->first();
        expect($mentor)->not->toBeNull();
        expect($mentor->max_mentee_capacity)->toBe(1);

        $activeRotationsCount = PlacementRotation::where('jaksa_id', $mentor->id)
            ->where('status', 'active')
            ->count();
        expect($activeRotationsCount)->toBeLessThanOrEqual(1);
    }

    // Inactive mentor exists
    $inactiveMentor = JaksaMentor::where('nip', '198603122011011009')->first();
    expect($inactiveMentor)->not->toBeNull();
    expect($inactiveMentor->is_active)->toBeFalse();
    expect($inactiveMentor->department)->toBe('intel');

    // Force password change staff and inactive staff exist
    $staffBaru = User::where('email', 'staff.baru@kejaksaan.go.id')->first();
    expect($staffBaru)->not->toBeNull();
    expect($staffBaru->must_change_password)->toBeTrue();
    expect($staffBaru->is_active)->toBeTrue();

    $staffNonaktif = User::where('email', 'staff.nonaktif@kejaksaan.go.id')->first();
    expect($staffNonaktif)->not->toBeNull();
    expect($staffNonaktif->is_active)->toBeFalse();

    // Verify User::distinct()->pluck('role') contains ['admin', 'pemohon', 'super_admin']
    $roles = User::distinct()->pluck('role')->sort()->values()->all();
    expect($roles)->toBe(['admin', 'pemohon', 'super_admin']);
});

test('comprehensive feature seeder uses only the two official periods with valid quotas', function () {
    $this->seed(ComprehensiveFeatureSeeder::class);

    expect(Period::count())->toBe(2);

    $wave1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->first();
    expect($wave1)->not->toBeNull();
    expect($wave1->is_active)->toBeTrue();
    expect($wave1->quotas()->count())->toBe(2);

    $wave2 = Period::where('slug', 'gelombang-2-genap-2026-2027')->first();
    expect($wave2)->not->toBeNull();
    expect($wave2->is_active)->toBeFalse();
    expect($wave2->quotas()->count())->toBe(2);
});

test('comprehensive feature seeder removes legacy demo periods only when no registrations remain', function () {
    $this->seed(PeriodSeeder::class);

    $legacyEmpty = Period::create([
        'name' => 'Gelombang II Genap 2027',
        'slug' => 'gelombang-ii-genap-2027',
        'registration_start_at' => now()->addMonths(6),
        'registration_end_at' => now()->addMonths(8),
        'internship_start_date' => now()->addMonths(9)->toDateString(),
        'internship_end_date' => now()->addMonths(12)->toDateString(),
        'is_active' => false,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ]);

    $legacyWithExternalReg = Period::create([
        'name' => 'Gelombang Khusus 2025/2026',
        'slug' => 'gelombang-khusus-2025-2026',
        'registration_start_at' => now()->subDays(90),
        'registration_end_at' => now()->subDays(60),
        'internship_start_date' => now()->subDays(45)->toDateString(),
        'internship_end_date' => now()->subDays(2)->toDateString(),
        'is_active' => false,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ]);

    $category = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    if (! $category) {
        $this->seed(CategorySeeder::class);
        $category = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    }

    $legacyEmpty->quotas()->create([
        'category_id' => $category->id,
        'capacity' => 25,
        'filled' => 0,
    ]);

    $externalUser = User::factory()->create(['role' => 'pemohon']);
    Registration::create([
        'user_id' => $externalUser->id,
        'period_id' => $legacyWithExternalReg->id,
        'category_id' => $category->id,
        'registration_number' => 'REG-EXT-001',
        'status' => 'diajukan',
    ]);

    $this->seed(ComprehensiveFeatureSeeder::class);

    expect(Period::where('slug', 'gelombang-ii-genap-2027')->exists())->toBeFalse()
        ->and(Period::where('slug', 'gelombang-khusus-2025-2026')->exists())->toBeTrue();
});

test('needsAdminNotification scope picks up diajukan and upload ulang while excluding normal perlu_perbaikan', function () {
    $this->freezeTime();
    $this->seed(ComprehensiveFeatureSeeder::class);

    $activeDemoDateKey = now()->subDays(2)->format('Ymd');

    $notifiedRegNumbers = Registration::needsAdminNotification()
        ->where('registration_number', 'like', "{$activeDemoDateKey}-%")
        ->pluck('registration_number')
        ->all();

    // Picks up diajukan
    expect($notifiedRegNumbers)->toContain("{$activeDemoDateKey}-002");
    expect($notifiedRegNumbers)->toContain("{$activeDemoDateKey}-003");
    expect($notifiedRegNumbers)->toContain("{$activeDemoDateKey}-004");

    // Picks up demo 006 (Upload Ulang: perlu_perbaikan with pending docs and 0 ditolak docs)
    expect($notifiedRegNumbers)->toContain("{$activeDemoDateKey}-006");

    // Excludes demo 005 (has a ditolak doc)
    expect($notifiedRegNumbers)->not->toContain("{$activeDemoDateKey}-005");
});

test('readyForPlacement scope includes approved magang and excludes moot court activity', function () {
    $this->freezeTime();
    $this->seed(ComprehensiveFeatureSeeder::class);

    $activeDemoDateKey = now()->subDays(2)->format('Ymd');

    $readyRegNumbers = Registration::readyForPlacement()
        ->where('registration_number', 'like', "{$activeDemoDateKey}-%")
        ->pluck('registration_number')
        ->all();

    expect($readyRegNumbers)->toContain("{$activeDemoDateKey}-008");
    expect($readyRegNumbers)->toContain("{$activeDemoDateKey}-009");
    expect($readyRegNumbers)->toContain("{$activeDemoDateKey}-010");

    // Demo 011 is Penelitian (has activityDetail), so it must be excluded
    expect($readyRegNumbers)->not->toContain("{$activeDemoDateKey}-011");
});

test('visiting placements index auto-completes expired rotation, auto-finishes expired period student, and fills jaksa capacity', function () {
    $this->freezeTime();
    $this->seed(ComprehensiveFeatureSeeder::class);

    $activeDemoDateKey = now()->subDays(2)->format('Ymd');
    $admin = User::where('role', 'admin')->where('is_active', true)->where('must_change_password', false)->first();

    // Confirm initial state of demo 013 (Non-Hukum direct department), demo 014 (Hukum), and demo 015 (SMK direct department)
    $reg13 = Registration::where('registration_number', "{$activeDemoDateKey}-013")->first();
    $rot13Before = $reg13->rotations()->where('rotation_round', 1)->first();
    expect($rot13Before)->not->toBeNull()
        ->and($rot13Before->jaksa_id)->toBeNull()
        ->and($rot13Before->department)->toBe('pidsus')
        ->and($rot13Before->status)->toBe('active');

    $reg14 = Registration::where('registration_number', "{$activeDemoDateKey}-014")->first();
    $rot14Before = $reg14->rotations()->where('rotation_round', 1)->first();
    expect($rot14Before->status)->toBe('active')
        ->and($rot14Before->jaksa_id)->not->toBeNull()
        ->and($rot14Before->department)->toBe('datun');

    $reg15 = Registration::where('registration_number', "{$activeDemoDateKey}-015")->first();
    $rot15Before = $reg15->rotations()->where('rotation_round', 1)->first();
    expect($reg15->status)->toBe('penempatan')
        ->and($rot15Before->jaksa_id)->toBeNull()
        ->and($rot15Before->department)->toBe('barang-bukti');

    // Visit admin.placements.index as Admin while official active period is ongoing
    $response = $this->actingAs($admin)->get(route('admin.placements.index'));
    $response->assertOk();

    // 1. Demo 014 Datun rotation was expired (end_date: -2 days) -> marked completed, and auto-rotated to Round 2
    $rot14R1 = PlacementRotation::where('registration_id', $reg14->id)->where('rotation_round', 1)->first();
    expect($rot14R1->status)->toBe('completed');
    $rot14R2 = PlacementRotation::where('registration_id', $reg14->id)->where('status', 'active')->first();
    expect($rot14R2)->not->toBeNull()
        ->and($rot14R2->rotation_round)->toBe(2)
        ->and($rot14R2->jaksa_id)->not->toBeNull();

    // 2. Demo 013 Non-Hukum remains on direct department placement without Jaksa
    expect($rot13Before->fresh()->status)->toBe('active')
        ->and($rot13Before->fresh()->jaksa_id)->toBeNull();

    // 3. Demo 008 (Magang Hukum) is auto-assigned to an available Jaksa (start_date = today -> langsung 'berlangsung'),
    //    while demo 009 (Non-Hukum) & demo 010 (PKL SMK) stay in queue for direct department placement.
    $reg8 = Registration::where('registration_number', "{$activeDemoDateKey}-008")->first();
    expect($reg8->status)->toBe('berlangsung')
        ->and($reg8->activeRotation?->jaksa_id)->not->toBeNull();

    $viewQueue = $response->viewData('queueRegistrations');
    expect($viewQueue->count())->toBe(2)
        ->and($viewQueue->pluck('registration_number')->all())->toContain("{$activeDemoDateKey}-009", "{$activeDemoDateKey}-010")
        ->not->toContain("{$activeDemoDateKey}-008");

    // Every active Jaksa mentor has <= 1 active mentee, and 4 active Jaksa rotations exist across 6 active mentors
    $departments = ['pidum', 'pidsus', 'datun', 'intel', 'barang_bukti', 'pembinaan'];
    $totalActiveJaksaRotations = 0;
    foreach ($departments as $dept) {
        $mentor = JaksaMentor::where('department', $dept)->where('is_active', true)->first();
        $activeCount = PlacementRotation::where('jaksa_id', $mentor->id)->where('status', 'active')->count();
        expect($activeCount)->toBeLessThanOrEqual(1);
        $totalActiveJaksaRotations += $activeCount;
    }
    expect($totalActiveJaksaRotations)->toBe(4);

    // 4. Demo 015 (start_date sudah dimulai) disinkronkan ke 'berlangsung' sebelum periode berakhir, lalu otomatis 'selesai' saat periode berakhir
    expect($reg15->fresh()->status)->toBe('berlangsung')
        ->and($rot15Before->fresh()->status)->toBe('active');

    $reg15->period->update(['internship_end_date' => now()->subDays(2)->toDateString()]);

    $this->actingAs($admin)->get(route('admin.placements.index'))->assertOk();

    $reg15->refresh();
    expect($reg15->status)->toBe('selesai')
        ->and($rot15Before->fresh()->status)->toBe('completed');
});

test('seeded documents can be streamed inline without 404', function () {
    $this->freezeTime();
    $this->seed(ComprehensiveFeatureSeeder::class);

    $activeDemoDateKey = now()->subDays(2)->format('Ymd');
    $admin = User::where('role', 'admin')->where('is_active', true)->where('must_change_password', false)->first();

    // 1. Stream individual document
    $doc = RegistrationDocument::where('file_path', 'like', 'documents/demo/%')->first();
    expect($doc)->not->toBeNull();

    $streamResponse = $this->actingAs($admin)->get(route('admin.documents.stream', $doc));
    $streamResponse->assertOk();

    // 2. Stream combined registration PDF
    $regWithPdf = Registration::where('registration_number', "{$activeDemoDateKey}-002")->first();
    $combinedPdfResponse = $this->actingAs($admin)->get(route('admin.verifications.stream-pdf', $regWithPdf));
    $combinedPdfResponse->assertOk();
    expect($combinedPdfResponse->headers->get('Content-Disposition'))->toContain('Dokumen_Persyaratan_Gabungan.pdf');
});

test('comprehensive feature seeder and study program seeder restore canonical default study programs and pivots even on populated db', function () {
    $this->seed(UserSeeder::class);
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);
    $this->seed(JaksaMentorSeeder::class);
    $this->seed(PeriodSeeder::class);

    // DB sudah terisi baseline lain kecuali study_programs (atau hanya ada prodi usang)
    StudyProgram::create([
        'name' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'kategori' => 'NON_HUKUM',
    ]);

    $this->seed(ComprehensiveFeatureSeeder::class);

    expect(StudyProgram::where('kategori', 'HUKUM')->count())->toBe(3)
        ->and(StudyProgram::where('kategori', 'NON_HUKUM')->orderBy('name')->pluck('name')->all())->toBe([
            'Administrasi Perkantoran',
            'Administrasi Publik / Administrasi Negara',
            'Arsiparis',
            'Manajemen',
        ])
        ->and(StudyProgram::where('kategori', 'SMA_SMK')->orderBy('name')->pluck('name')->all())->toBe([
            'Administrasi Perkantoran',
            'Manajemen Perkantoran dan Layanan Bisnis',
            'Multimedia',
            'Otomatisasi dan Tata Kelola Perkantoran',
        ]);

    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    expect($catNonHukum->studyPrograms)->toHaveCount(8);
});

test('study program seeder runs standalone on empty database and ensures categories and pivots exist', function () {
    $this->seed(StudyProgramSeeder::class);

    expect(SubmissionCategory::count())->toBe(5)
        ->and(StudyProgram::count())->toBe(11)
        ->and(SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first()->studyPrograms)->toHaveCount(3)
        ->and(SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first()->studyPrograms)->toHaveCount(8)
        ->and(SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first()->studyPrograms)->toHaveCount(7)
        ->and(SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->first()->studyPrograms)->toHaveCount(11)
        ->and(SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->first()->studyPrograms)->toHaveCount(3);
});

test('seeding penuh menghasilkan tepat dua jenis dokumen aktif tanpa nonaktif dan profil demo nullable selaras', function () {
    $this->seed([
        DatabaseSeeder::class,
        ComprehensiveFeatureSeeder::class,
    ]);

    expect(DocumentType::count())->toBe(2)
        ->and(DocumentType::where('is_active', true)->count())->toBe(2)
        ->and(DocumentType::where('is_active', false)->count())->toBe(0);

    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    expect($docPersyaratan->descriptionItems())->toBe([
        'Surat Pengantar dari Kampus / Sekolah',
        'Daftar Riwayat Hidup (CV)',
        'Kartu Identitas (KTP / KTM / Kartu Pelajar)',
        'Transkrip Nilai Sementara (khusus Magang / PKL)',
        'Proposal Penelitian (khusus Penelitian)',
    ])->and($docKrs->is_active)->toBeTrue();

    $profileBaru = ApplicantProfile::whereHas('user', fn ($q) => $q->where('email', 'peserta01@demo.test'))->firstOrFail();
    expect($profileBaru->emergency_contact_name)->toBeNull()
        ->and($profileBaru->emergency_contact_phone)->toBeNull()
        ->and($profileBaru->gpa)->toBeNull();
});

test('registrasi penelitian demo memiliki teks research_abstract terisi dan hanya satu file dokumen persyaratan', function () {
    $this->freezeTime();

    $this->seed([
        DatabaseSeeder::class,
        ComprehensiveFeatureSeeder::class,
    ]);

    $activeDemoDateKey = now()->subDays(2)->format('Ymd');

    $penelitianRegs = Registration::with(['category', 'activityDetail', 'documents.documentType'])
        ->whereIn('registration_number', [
            "{$activeDemoDateKey}-004",
            "{$activeDemoDateKey}-011",
            "{$activeDemoDateKey}-019",
        ])
        ->orderBy('registration_number')
        ->get();

    expect($penelitianRegs)->toHaveCount(3);

    foreach ($penelitianRegs as $registration) {
        expect($registration->category->slug)->toBe(SubmissionCategory::SLUG_PENELITIAN)
            ->and($registration->period_id)->toBeNull()
            ->and(trim((string) $registration->research_abstract))->not->toBe('')
            ->and($registration->activityDetail)->not->toBeNull()
            ->and($registration->activityDetail->jenis_kegiatan)->toBe('PENELITIAN')
            ->and($registration->documents)->toHaveCount(1)
            ->and($registration->documents->first()->documentType->slug)->toBe(DocumentType::SLUG_DOKUMEN_PERSYARATAN);
    }
});

test('landing page setelah seeding penuh merender 200 ok dengan kuota disetujui hukum dan non-hukum serta rincian dokumen dan abstrak teks', function () {
    $this->seed([
        DatabaseSeeder::class,
        ComprehensiveFeatureSeeder::class,
    ]);

    $activePeriod = Period::where('is_active', true)->firstOrFail();
    $approvedSnapshot = app(ApplicantQuotaService::class)->snapshot($activePeriod, approvedOnly: true);

    expect($approvedSnapshot['law']['filled'])->toBeGreaterThan(0)
        ->and($approvedSnapshot['non_law']['filled'])->toBeGreaterThan(0);

    $lawFilled = $approvedSnapshot['law']['filled'];
    $lawCapacity = $approvedSnapshot['law']['capacity'];
    $lawRemaining = $approvedSnapshot['law']['remaining'];
    $nonLawFilled = $approvedSnapshot['non_law']['filled'];
    $nonLawCapacity = $approvedSnapshot['non_law']['capacity'];
    $nonLawRemaining = $approvedSnapshot['non_law']['remaining'];

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    $response->assertSee($activePeriod->name)
        ->assertSee("{$lawFilled}/{$lawCapacity}")
        ->assertSee("{$nonLawFilled}/{$nonLawCapacity}")
        ->assertSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('Surat Pengantar dari Kampus / Sekolah')
        ->assertSee('Daftar Riwayat Hidup (CV)')
        ->assertSee('Kartu Identitas (KTP / KTM / Kartu Pelajar)')
        ->assertSee('Transkrip Nilai Sementara (khusus Magang / PKL)')
        ->assertSee('Proposal Penelitian (khusus Penelitian)')
        ->assertSee('Persyaratan pengajuan')
        ->assertSee('Abstrak Penelitian')
        ->assertSee('Diisi melalui kolom teks formulir pengajuan');

    expect($html)
        ->toMatch("/<h3>Magang Hukum<\/h3>.*?<dl class=\"cat-stats\">.*?{$lawCapacity}<\/dd><dt>Kuota<\/dt>.*?{$lawFilled}<\/dd><dt>Disetujui<\/dt>.*?{$lawRemaining}<\/dd><dt>Sisa<\/dt>.*?<\/dl>/s")
        ->toMatch("/<h3>Magang\/PKL Non-Hukum &amp; SMA\/SMK<\/h3>.*?<dl class=\"cat-stats\">.*?{$nonLawCapacity}<\/dd><dt>Kuota<\/dt>.*?{$nonLawFilled}<\/dd><dt>Disetujui<\/dt>.*?{$nonLawRemaining}<\/dd><dt>Sisa<\/dt>.*?<\/dl>/s")
        ->toMatch('/<h3>Penelitian<\/h3>.*?<p class="cat-docs-label">Persyaratan pengajuan<\/p>.*?<span class="cat-doc-name">Abstrak Penelitian<\/span>.*?<p class="cat-doc-meta">Diisi melalui kolom teks formulir pengajuan<\/p>/s');
});

test('comprehensive feature seeder memverifikasi target kuota bidang, staff terhapus, arsip period history, nomor harian, variasi profil, dan idempotensi notifikasi', function () {
    $this->freezeTime();

    $this->seed(ComprehensiveFeatureSeeder::class);
    $firstRegistrationCount = Registration::count();
    $firstNotificationCount = ApplicantNotification::count();
    $firstPeriodHistoryCount = PeriodHistory::count();
    $firstSequences = DB::table('registration_sequences')
        ->orderBy('sequence_date')
        ->pluck('last_number', 'sequence_date')
        ->map(fn ($value) => (int) $value)
        ->all();

    // Jalankan seeder kedua kalinya untuk memastikan registrasi, notifikasi, sequence, dan PeriodHistory tetap idempoten
    $this->seed(ComprehensiveFeatureSeeder::class);
    $secondRegistrationCount = Registration::count();
    $secondNotificationCount = ApplicantNotification::count();
    $secondPeriodHistoryCount = PeriodHistory::count();
    $secondSequences = DB::table('registration_sequences')
        ->orderBy('sequence_date')
        ->pluck('last_number', 'sequence_date')
        ->map(fn ($value) => (int) $value)
        ->all();

    expect($firstRegistrationCount)->toBe(30)
        ->and($secondRegistrationCount)->toBe($firstRegistrationCount)
        ->and($firstPeriodHistoryCount)->toBe(1)
        ->and($secondPeriodHistoryCount)->toBe($firstPeriodHistoryCount)
        ->and($secondSequences)->toBe($firstSequences)
        ->and(Registration::where('registration_number', 'like', 'REG-%')->count())->toBe(0);

    foreach (Registration::pluck('registration_number') as $regNumber) {
        expect($regNumber)->toMatch('/^\d{8}-\d{3}$/');
    }

    expect(Department::where('target_quota', '>', 0)->count())->toBe(6);

    expect(User::onlyTrashed()->where('email', 'staff.dihapus@kejaksaan.go.id')->exists())->toBeTrue();

    $activePeriod = Period::where('is_active', true)->firstOrFail();
    $history = PeriodHistory::where('label', 'Siklus Gasal 2025/2026 (Arsip Seeder)')->first();

    expect($history)->not->toBeNull()
        ->and($history->period_id)->toBe($activePeriod->id)
        ->and($history->total_registrations)->toBe(4)
        ->and($history->filled_hukum)->toBe(2)
        ->and($history->filled_non_hukum_sma)->toBe(1)
        ->and($history->registrationsQuery()->count())->toBe(4);

    $activeDemoDateKey = now()->subDays(2)->format('Ymd');
    $archiveDateKey = now()->subMonths(3)->format('Ymd');
    $todayDateKey = now()->format('Ymd');

    $archivedRegIds = $history->registrationsQuery()->pluck('id')->all();
    $activeCycleRegIds = $activePeriod->activeCycleRegistrations()->pluck('id')->all();

    expect($activeCycleRegIds)->not->toBeEmpty()
        ->and(array_intersect($archivedRegIds, $activeCycleRegIds))->toBeEmpty()
        ->and($activePeriod->activeCycleRegistrations()->where('registration_number', 'like', "{$archiveDateKey}-%")->exists())->toBeFalse()
        ->and($activePeriod->activeCycleRegistrations()->where('registration_number', 'like', 'REG-%')->exists())->toBeFalse();

    $expectedActiveDemoNumbers = array_map(
        fn (int $index): string => sprintf('%s-%03d', $activeDemoDateKey, $index),
        range(1, 26)
    );
    $activeDemoRegistrations = Registration::where('registration_number', 'like', "{$activeDemoDateKey}-%")
        ->orderBy('registration_number')
        ->pluck('registration_number')
        ->all();

    expect($activeDemoRegistrations)->toHaveCount(26)
        ->toBe($expectedActiveDemoNumbers);

    $expectedArchiveNumbers = array_map(
        fn (int $index): string => sprintf('%s-%03d', $archiveDateKey, $index),
        range(1, 4)
    );
    $archiveRegistrations = Registration::where('registration_number', 'like', "{$archiveDateKey}-%")
        ->orderBy('registration_number')
        ->pluck('registration_number')
        ->all();

    expect($archiveRegistrations)->toHaveCount(4)
        ->toBe($expectedArchiveNumbers);

    $this->assertDatabaseHas('registration_sequences', [
        'sequence_date' => $activeDemoDateKey,
        'last_number' => 26,
    ]);
    expect((int) DB::table('registration_sequences')->where('sequence_date', $activeDemoDateKey)->value('last_number'))->toBe(26);

    $this->assertDatabaseHas('registration_sequences', [
        'sequence_date' => $archiveDateKey,
        'last_number' => 4,
    ]);
    expect((int) DB::table('registration_sequences')->where('sequence_date', $archiveDateKey)->value('last_number'))->toBe(4);

    expect(Registration::where('registration_number', 'like', "{$todayDateKey}-%")->count())->toBe(0);
    $this->assertDatabaseMissing('registration_sequences', [
        'sequence_date' => $todayDateKey,
    ]);

    $jenjangValues = ApplicantProfile::query()
        ->whereNotNull('jenjang_pendidikan')
        ->distinct()
        ->pluck('jenjang_pendidikan')
        ->all();

    expect($jenjangValues)->toContain('D3', 'D4', 'SMA', 'SMK', 'S1')
        ->and(ApplicantProfile::where('applicant_type', ApplicantProfile::TYPE_UMUM)->exists())->toBeTrue();

    $umumProfile = ApplicantProfile::where('applicant_type', ApplicantProfile::TYPE_UMUM)->firstOrFail();
    expect($umumProfile->jenjang_pendidikan)->toBeNull()
        ->and($umumProfile->institution_name)->toBeNull();

    $d4IndividualReg = Registration::with(['practiceDetail', 'rotations', 'user.applicantProfile'])
        ->where('registration_number', "{$activeDemoDateKey}-023")
        ->firstOrFail();

    expect($d4IndividualReg->user->applicantProfile->jenjang_pendidikan)->toBe('D4')
        ->and($d4IndividualReg->practiceDetail?->jumlah_peserta)->toBe(1)
        ->and(RegistrationPracticeDetail::where('jumlah_peserta', '>', 1)->count())->toBe(0)
        ->and(RegistrationActivityDetail::where('jumlah_peserta', '>', 1)->count())->toBe(0)
        ->and($d4IndividualReg->rotations()->where('status', 'scheduled')->exists())->toBeTrue()
        ->and(PlacementRotation::where('status', 'scheduled')->exists())->toBeTrue();

    expect($firstNotificationCount)->toBeGreaterThan(0)
        ->and($secondNotificationCount)->toBe($firstNotificationCount)
        ->and(ApplicantNotification::whereNotNull('read_at')->exists())->toBeTrue()
        ->and(ApplicantNotification::whereNull('read_at')->exists())->toBeTrue();

    $notifications = ApplicantNotification::with('registration.category')->get();
    foreach ($notifications as $notification) {
        expect((string) $notification->getRawOriginal('message'))->not->toContain('REG-')
            ->and($notification->message)->not->toContain('REG-');
    }
});

test('comprehensive feature seeder membersihkan sisa nomor lama REG-DEMO dan REG-ARSIP saat re-seed', function () {
    $this->freezeTime();

    $this->seed([
        UserSeeder::class,
        CategorySeeder::class,
        PeriodSeeder::class,
    ]);

    $category = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();

    $legacyDemoUser = User::factory()->create([
        'email' => 'peserta01@demo.test',
        'role' => User::ROLE_PEMOHON,
    ]);
    $legacyAlumniUser = User::factory()->create([
        'email' => 'alumni01@alumni.demo.test',
        'role' => User::ROLE_PEMOHON,
    ]);

    Registration::create([
        'user_id' => $legacyDemoUser->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'registration_number' => 'REG-DEMO-999',
        'status' => 'diajukan',
    ]);
    Registration::create([
        'user_id' => $legacyAlumniUser->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'registration_number' => 'REG-ARSIP-999',
        'status' => 'selesai',
    ]);

    $this->seed(ComprehensiveFeatureSeeder::class);

    expect(Registration::where('registration_number', 'like', 'REG-%')->count())->toBe(0)
        ->and(Registration::count())->toBe(30);

    foreach (Registration::pluck('registration_number') as $regNumber) {
        expect($regNumber)->toMatch('/^\d{8}-\d{3}$/');
    }
});
