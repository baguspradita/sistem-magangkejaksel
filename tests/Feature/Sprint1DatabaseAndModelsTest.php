<?php

use App\Http\Controllers\Admin\RegistrationManagementController;
use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\SiteSetting;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\StudyProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('users have role, phone, and helper methods', function () {
    $superAdmin = User::where('email', 'admin@kejaksaan.go.id')->first();
    expect($superAdmin)->not->toBeNull()
        ->and($superAdmin->role)->toBe(User::ROLE_SUPER_ADMIN)
        ->and($superAdmin->isSuperAdmin())->toBeTrue()
        ->and($superAdmin->isAdmin())->toBeTrue()
        ->and($superAdmin->isPemohon())->toBeFalse();

    $adminStaf = User::where('email', 'admin.staf@kejaksaan.go.id')->first();
    expect($adminStaf)->not->toBeNull()
        ->and($adminStaf->role)->toBe(User::ROLE_ADMIN)
        ->and($adminStaf->isSuperAdmin())->toBeFalse()
        ->and($adminStaf->isAdmin())->toBeTrue()
        ->and($adminStaf->isPemohon())->toBeFalse();

    $pemohon = User::where('email', 'pemohon@mahasiswa.ac.id')->first();
    expect($pemohon)->not->toBeNull()
        ->and($pemohon->role)->toBe(User::ROLE_PEMOHON)
        ->and($pemohon->isPemohon())->toBeTrue()
        ->and($pemohon->isAdmin())->toBeFalse()
        ->and($pemohon->isSuperAdmin())->toBeFalse();
});

test('categories and relations are seeded properly', function () {
    expect(SubmissionCategory::count())->toBe(5);

    $magangHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    expect($magangHukum)->not->toBeNull()
        ->and($magangHukum->name)->toBe('Magang Hukum')
        ->and($magangHukum->has_abstract)->toBeFalse()
        ->and($magangHukum->sort_order)->toBe(1)
        ->and($magangHukum->requiresPeriod())->toBeTrue()
        ->and($magangHukum->hasQuotaLimit())->toBeTrue()
        ->and($magangHukum->studyPrograms)->not->toBeEmpty()
        ->and($magangHukum->studyPrograms->pluck('kategori')->unique()->all())->toBe(['HUKUM']);

    $magangNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    expect($magangNonHukum)->not->toBeNull()
        ->and($magangNonHukum->name)->toBe('Magang/PKL Non-Hukum & SMA/SMK')
        ->and($magangNonHukum->has_abstract)->toBeFalse()
        ->and($magangNonHukum->sort_order)->toBe(2)
        ->and($magangNonHukum->requiresPeriod())->toBeTrue()
        ->and($magangNonHukum->hasQuotaLimit())->toBeTrue()
        ->and($magangNonHukum->studyPrograms)->not->toBeEmpty()
        ->and($magangNonHukum->studyPrograms->pluck('kategori')->unique()->sort()->values()->all())->toBe(['NON_HUKUM', 'SMA_SMK']);

    $riset = SubmissionCategory::where('slug', 'penelitian')->first();
    expect($riset)->not->toBeNull()
        ->and($riset->name)->toBe('Penelitian')
        ->and($riset->has_abstract)->toBeTrue()
        ->and($riset->sort_order)->toBe(3)
        ->and($riset->requiresPeriod())->toBeFalse()
        ->and($riset->isUnlimitedQuota())->toBeTrue()
        ->and($riset->documentTypes)->not->toBeEmpty()
        ->and($riset->studyPrograms)->not->toBeEmpty();

    $penkum = SubmissionCategory::where('slug', 'penkum-luhkum')->first();
    expect($penkum)->not->toBeNull()
        ->and($penkum->sort_order)->toBe(4)
        ->and($penkum->requiresPeriod())->toBeFalse()
        ->and($penkum->isUnlimitedQuota())->toBeTrue()
        ->and($penkum->documentTypes)->not->toBeEmpty()
        ->and($penkum->studyPrograms)->not->toBeEmpty();

    $pengadilanSemu = SubmissionCategory::where('slug', 'pengadilan-semu')->first();
    expect($pengadilanSemu)->not->toBeNull()
        ->and($pengadilanSemu->sort_order)->toBe(5)
        ->and($pengadilanSemu->requiresPeriod())->toBeFalse()
        ->and($pengadilanSemu->isUnlimitedQuota())->toBeTrue()
        ->and($pengadilanSemu->documentTypes)->not->toBeEmpty()
        ->and($pengadilanSemu->studyPrograms)->not->toBeEmpty();
});

test('document types have pivot is_required on categories', function () {
    expect(DocumentType::where('is_active', true)->count())->toBe(2);

    $dokumenPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->first();
    expect($dokumenPersyaratan)->not->toBeNull()
        ->and($dokumenPersyaratan->name)->toBe('Dokumen Persyaratan (PDF Gabungan)')
        ->and($dokumenPersyaratan->allowed_extensions)->toBe('pdf')
        ->and($dokumenPersyaratan->max_size_kb)->toBe(10240)
        ->and($dokumenPersyaratan->is_active)->toBeTrue();

    foreach ([
        SubmissionCategory::SLUG_MAGANG_HUKUM,
        SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
        SubmissionCategory::SLUG_PENELITIAN,
        SubmissionCategory::SLUG_PENKUM_LUHKUM,
        SubmissionCategory::SLUG_PENGADILAN_SEMU,
    ] as $slug) {
        $category = SubmissionCategory::where('slug', $slug)->first();
        $pivot = $category->documentTypes()->where('document_types.id', $dokumenPersyaratan->id)->first()?->pivot;
        expect($pivot)->not->toBeNull()
            ->and((bool) $pivot->is_required)->toBeTrue();
    }

    $krsDoc = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->first();
    expect($krsDoc)->not->toBeNull()
        ->and($krsDoc->name)->toBe('KRS Semester 5')
        ->and($krsDoc->allowed_extensions)->toBe('pdf,jpg,jpeg,png')
        ->and($krsDoc->max_size_kb)->toBe(2048)
        ->and($krsDoc->is_active)->toBeTrue();

    $magangHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $magangNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();

    $krsHukumPivot = $magangHukum->documentTypes()->where('document_types.id', $krsDoc->id)->first();
    $krsNonHukumPivot = $magangNonHukum->documentTypes()->where('document_types.id', $krsDoc->id)->first();

    expect($krsHukumPivot)->not->toBeNull()
        ->and((bool) $krsHukumPivot->pivot->is_required)->toBeTrue()
        ->and($krsNonHukumPivot)->toBeNull();

    // DocumentTypeSeeder membersihkan dokumen usang Penkum/Pengadilan Semu jika tersisa di database
    DocumentType::create([
        'name' => 'Materi Paparan',
        'slug' => 'materi-paparan',
        'max_size_kb' => 2048,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);
    DocumentType::create([
        'name' => 'Skenario Sidang',
        'slug' => 'skenario-sidang',
        'max_size_kb' => 2048,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);

    $this->seed(DocumentTypeSeeder::class);

    expect(DocumentType::whereIn('slug', ['materi-paparan', 'skenario-sidang'])->count())->toBe(0);
});

test('jaksa mentors are seeded with valid departments', function () {
    $mentors = JaksaMentor::all();
    expect($mentors->count())->toBe(5);

    $pidum = $mentors->firstWhere('department', 'pidum');
    expect($pidum)->not->toBeNull()
        ->and($pidum->user_id)->toBeNull();
});

test('period and quota are seeded with relations', function () {
    $period = Period::where('slug', 'gelombang-1-gasal-2026-2027')->with('quotas.category')->first();
    expect($period)->not->toBeNull()
        ->and($period->quotas->count())->toBe(2);

    $quotaBySlug = $period->quotas->keyBy(fn ($q) => $q->category->slug);
    expect($quotaBySlug->get('magang-hukum')?->capacity)->toBe(25)
        ->and($quotaBySlug->get('magang-pkl-non-hukum')?->capacity)->toBe(25);

    $magangQuota = $quotaBySlug->get('magang-hukum');
    expect($magangQuota->capacity)->toBeGreaterThan(0)
        ->and($magangQuota->remainingQuota())->toBeGreaterThan(0)
        ->and($magangQuota->isFull())->toBeFalse();
});

test('applicant profile can be created and linked to user', function () {
    $pemohon = User::where('role', 'pemohon')->first();

    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $pemohon->id],
        [
            'applicant_type' => 'mahasiswa',
            'birth_place' => 'Sleman',
            'birth_date' => '2001-05-15',
            'gender' => 'L',
            'address' => 'Jl. Kaliurang KM 9, Sleman',
            'emergency_contact_name' => 'Bapak Pemohon',
            'emergency_contact_phone' => '08122334455',
            'institution_name' => 'Universitas Gadjah Mada',
            'nim_nisn' => '19/123456/HK/12345',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Ilmu Hukum',
            'semester' => 7,
            'gpa' => 3.75,
        ]
    );

    expect(Schema::hasColumn('applicant_profiles', 'nik'))->toBeFalse()
        ->and($pemohon->applicantProfile)->not->toBeNull()
        ->and($profile->user->id)->toBe($pemohon->id);
});

test('registration and document lifecycle relation works', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $category = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $docType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->first();
    $admin = User::where('role', 'admin')->first();

    expect($docType)->not->toBeNull();

    $registration = Registration::create([
        'registration_number' => 'REG-2026-TEST01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'draft',
        'motivation' => 'Ingin belajar praktik peradilan di Kejari Sleman',
    ]);

    $doc = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'private/documents/dokumen_persyaratan.pdf',
        'original_name' => 'Dokumen_Persyaratan_UGM.pdf',
        'file_size_kb' => 512,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    expect($registration->documents)->toHaveCount(1)
        ->and($doc->registration->id)->toBe($registration->id);

    // Test verification relation
    $doc->update([
        'status' => 'sah',
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);

    expect($doc->verifiedBy->id)->toBe($admin->id)
        ->and($admin->verifiedDocuments)->not->toBeEmpty();

    // Clean up test registration
    $registration->delete();
});

test('placement rotation relation works', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $category = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $jaksa = JaksaMentor::first();
    $admin = User::where('role', 'admin')->first();

    $registration = Registration::create([
        'registration_number' => 'REG-2026-ROT01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'penempatan',
    ]);

    $rotation = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksa->id,
        'rotation_round' => 1,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'status' => 'scheduled',
        'assignment_type' => 'random',
        'assigned_by' => $admin->id,
    ]);

    expect($registration->rotations)->toHaveCount(1)
        ->and($jaksa->rotations)->toHaveCount(1)
        ->and($rotation->assignedBy->id)->toBe($admin->id);

    // Clean up
    $registration->delete();
});

test('site settings get helper works', function () {
    $title = SiteSetting::get('site_title');
    expect($title)->toContain('Kejaksaan Negeri Sleman');

    $fallback = SiteSetting::get('non_existing_key', 'DefaultValue');
    expect($fallback)->toBe('DefaultValue');
});

test('study program seeder maintains canonical hukum, non-hukum d3-s1, and sma-smk lists and remaps obsolete records safely', function () {
    $hukumNames = StudyProgram::where('kategori', 'HUKUM')->orderBy('name')->pluck('name')->all();
    $nonHukumNames = StudyProgram::where('kategori', 'NON_HUKUM')->orderBy('name')->pluck('name')->all();
    $smaSmkNames = StudyProgram::where('kategori', 'SMA_SMK')->orderBy('name')->pluck('name')->all();

    expect($hukumNames)->toBe([
        'Hukum Bisnis',
        'Hukum Pidana Islam',
        'Ilmu Hukum',
    ]);

    expect($nonHukumNames)->toBe([
        'Administrasi Perkantoran',
        'Administrasi Publik / Administrasi Negara',
        'Arsiparis',
        'Manajemen',
    ]);

    expect($smaSmkNames)->toBe([
        'Administrasi Perkantoran',
        'Manajemen Perkantoran dan Layanan Bisnis',
        'Multimedia',
        'Otomatisasi dan Tata Kelola Perkantoran',
    ]);

    $magangNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    expect($magangNonHukum->studyPrograms)->toHaveCount(8);

    // Simulasikan program studi lama yang masih direferensikan oleh registration_practice_details
    $obsoleteNonHukum = StudyProgram::create([
        'name' => 'Teknik Informatika',
        'faculty' => 'Fakultas Sains & Teknologi',
        'kategori' => 'NON_HUKUM',
    ]);
    $obsoleteSmk = StudyProgram::create([
        'name' => 'Rekayasa Perangkat Lunak',
        'faculty' => 'SMK',
        'kategori' => 'SMA_SMK',
    ]);

    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $regOldNh = Registration::create([
        'registration_number' => 'REG-LEGACY-NH-01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukum->id,
        'status' => 'diajukan',
    ]);
    $detailNh = RegistrationPracticeDetail::create([
        'registration_id' => $regOldNh->id,
        'study_program_id' => $obsoleteNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
    ]);

    $regOldSmk = Registration::create([
        'registration_number' => 'REG-LEGACY-SMK-01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukum->id,
        'status' => 'diajukan',
    ]);
    $detailSmk = RegistrationPracticeDetail::create([
        'registration_id' => $regOldSmk->id,
        'study_program_id' => $obsoleteSmk->id,
        'jenis_program' => 'PKL',
        'asal_instansi' => 'SMK N 1',
        'semester' => '4',
    ]);

    $this->seed(StudyProgramSeeder::class);

    $canonicalManajemen = StudyProgram::where('kategori', 'NON_HUKUM')->where('name', 'Manajemen')->first();
    $canonicalMultimedia = StudyProgram::where('kategori', 'SMA_SMK')->where('name', 'Multimedia')->first();

    expect(StudyProgram::find($obsoleteNonHukum->id))->toBeNull()
        ->and(StudyProgram::find($obsoleteSmk->id))->toBeNull()
        ->and($detailNh->fresh()->study_program_id)->toBe($canonicalManajemen->id)
        ->and($detailSmk->fresh()->study_program_id)->toBe($canonicalMultimedia->id)
        ->and(StudyProgram::where('kategori', 'NON_HUKUM')->count())->toBe(4)
        ->and(StudyProgram::where('kategori', 'SMA_SMK')->count())->toBe(4);
});

test('Registration STATUS_LABELS and statusLabel helpers provide single source of truth for status names', function () {
    expect(Registration::STATUS_LABELS)->toBe([
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'terverifikasi' => 'Terverifikasi',
        'disetujui' => 'Disetujui',
        'penempatan' => 'Penempatan',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ])
        ->and(RegistrationManagementController::STATUS_LABELS)->toBe(Registration::STATUS_LABELS);

    foreach (Registration::STATUS_LABELS as $status => $expectedLabel) {
        expect(Registration::statusLabelFor($status))->toBe($expectedLabel)
            ->and((new Registration(['status' => $status]))->statusLabel())->toBe($expectedLabel);
    }

    expect(Registration::statusLabelFor(null))->toBe('-')
        ->and(Registration::statusLabelFor(''))->toBe('-')
        ->and(Registration::statusLabelFor('status_kustom'))->toBe('Status Kustom');
});

test('PlacementRotation STATUS_LABELS and statusLabel translate active and completed statuses to Indonesian', function () {
    expect(PlacementRotation::STATUS_LABELS)->toBe([
        'active' => 'Aktif',
        'completed' => 'Selesai',
    ])
        ->and((new PlacementRotation(['status' => 'active']))->statusLabel())->toBe('Aktif')
        ->and((new PlacementRotation(['status' => 'completed']))->statusLabel())->toBe('Selesai')
        ->and((new PlacementRotation(['status' => null]))->statusLabel())->toBe('-')
        ->and((new PlacementRotation(['status' => 'scheduled']))->statusLabel())->toBe('Scheduled');
});

test('Registration and RegistrationDocument auto-generate valid UUID v4, bind routes by uuid, and block uuid mass assignment', function () {
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $period = Period::firstOrFail();
    $category = SubmissionCategory::where('slug', 'magang-hukum')->firstOrFail();
    $docType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();

    $forcedRegUuid = '11111111-1111-4111-8111-111111111111';
    $forcedDocUuid = '22222222-2222-4222-8222-222222222222';
    $uuidV4Pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';

    $registration = Registration::create([
        'uuid' => $forcedRegUuid,
        'registration_number' => 'REG-UUID-MODEL-01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
    ]);

    $document = RegistrationDocument::create([
        'uuid' => $forcedDocUuid,
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/uuid_test.pdf',
        'original_name' => 'uuid_test.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    expect(Schema::hasColumn('registrations', 'uuid'))->toBeTrue()
        ->and(Schema::hasColumn('registration_documents', 'uuid'))->toBeTrue()
        ->and((new Registration)->getRouteKeyName())->toBe('uuid')
        ->and((new RegistrationDocument)->getRouteKeyName())->toBe('uuid')
        ->and(Str::isUuid($registration->uuid))->toBeTrue()
        ->and($registration->uuid)->toMatch($uuidV4Pattern)
        ->and($registration->uuid)->not->toBe($forcedRegUuid)
        ->and($registration->getRouteKey())->toBe($registration->uuid)
        ->and(Str::isUuid($document->uuid))->toBeTrue()
        ->and($document->uuid)->toMatch($uuidV4Pattern)
        ->and($document->uuid)->not->toBe($forcedDocUuid)
        ->and($document->getRouteKey())->toBe($document->uuid);

    $registration->fill(['uuid' => $forcedRegUuid])->save();
    $document->fill(['uuid' => $forcedDocUuid])->save();

    expect($registration->fresh()->uuid)->not->toBe($forcedRegUuid)
        ->and($document->fresh()->uuid)->not->toBe($forcedDocUuid);
});
