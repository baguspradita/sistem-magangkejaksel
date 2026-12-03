<?php

use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\Period;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\RegistrationNumberService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

afterEach(function () {
    Carbon::setTestNow();
});

function createApplicantForNumberTest(array $profileOverrides = []): User
{
    $user = User::factory()->create([
        'role' => 'pemohon',
        'is_active' => true,
    ]);

    $applicantType = $profileOverrides['applicant_type'] ?? 'mahasiswa';
    $jenjang = $profileOverrides['jenjang_pendidikan']
        ?? ($applicantType === 'siswa_smk' ? 'SMK' : 'S1');

    ApplicantProfile::create(array_merge([
        'user_id' => $user->id,
        'applicant_type' => $applicantType,
        'jenjang_pendidikan' => $jenjang,
        'birth_place' => 'Sleman',
        'birth_date' => '2002-04-15',
        'gender' => 'Laki-laki',
        'address' => 'Sleman, DIY',
        'institution_name' => 'Universitas Gadjah Mada',
        'nim_nisn' => 'NIM-TEST-'.$user->id,
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ], $profileOverrides));

    return $user;
}

test('service generates sequential YYYYMMDD-001 numbers and persists daily sequence state', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-25 09:00:00', 'Asia/Jakarta'));

    $service = app(RegistrationNumberService::class);

    expect($service->generate())->toBe('20261125-001')
        ->and($service->generate())->toBe('20261125-002')
        ->and($service->generate())->toBe('20261125-003');

    $this->assertDatabaseHas('registration_sequences', [
        'sequence_date' => '20261125',
        'last_number' => 3,
    ]);
});

test('service resets sequence to -001 on a different date and keeps dates independent', function () {
    $service = app(RegistrationNumberService::class);

    Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));
    expect($service->generate())->toBe('20261125-001')
        ->and($service->generate())->toBe('20261125-002');

    Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Asia/Jakarta'));
    expect($service->generate())->toBe('20261126-001')
        ->and($service->generate())->toBe('20261126-002');

    // Tanggal lama tetap melanjutkan urutan tanggal tersebut bila dipanggil eksplisit
    expect($service->generate(Carbon::parse('2026-11-25 23:59:00', 'Asia/Jakarta')))->toBe('20261125-003');
});

test('service safely syncs from existing registrations when sequence row is missing or lower', function () {
    $this->seed();
    Carbon::setTestNow(Carbon::parse('2026-11-25 11:00:00', 'Asia/Jakarta'));

    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $period = Period::firstOrFail();
    $category = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    foreach (['20261125-002', '20261125-005'] as $existingNumber) {
        Registration::create([
            'registration_number' => $existingNumber,
            'user_id' => $pemohon->id,
            'period_id' => $period->id,
            'category_id' => $category->id,
            'status' => 'diajukan',
            'submitted_at' => now(),
        ]);
    }

    // Legacy REG-* di hari yang sama tidak boleh mengganggu seed angka YYYYMMDD-XXX
    Registration::create([
        'registration_number' => 'REG-20261125-LEGACY99',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $service = app(RegistrationNumberService::class);

    expect($service->generate())->toBe('20261125-006')
        ->and($service->generate())->toBe('20261125-007');

    // Jika tabel registrations punya nomor lebih tinggi dari registration_sequences, tetap aman tanpa bentrok
    Registration::create([
        'registration_number' => '20261125-010',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    expect($service->generate())->toBe('20261125-011');
});

test('service handles sequence numbers above 999 cleanly using numeric max', function () {
    $this->seed();
    Carbon::setTestNow(Carbon::parse('2026-11-25 14:00:00', 'Asia/Jakarta'));

    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $period = Period::firstOrFail();
    $category = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    Registration::create([
        'registration_number' => '20261125-999',
        'user_id' => $pemohon->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $service = app(RegistrationNumberService::class);

    expect($service->generate())->toBe('20261125-1000')
        ->and($service->generate())->toBe('20261125-1001');

    // Pastikan jika row sequence dihapus lalu terdapat 999 dan 1000, max numerik memilih 1000 bukan '999'
    DB::table('registration_sequences')->where('sequence_date', '20261125')->delete();
    Registration::create([
        'registration_number' => '20261125-1000',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    expect($service->generate())->toBe('20261125-1001');
});

test('service participates in outer transaction and rolls back on failure', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-25 15:00:00', 'Asia/Jakarta'));
    $service = app(RegistrationNumberService::class);

    expect($service->generate())->toBe('20261125-001');

    try {
        DB::transaction(function () use ($service): void {
            expect($service->generate())->toBe('20261125-002');
            throw new RuntimeException('Simulasi gagal simpan transaksi');
        });
    } catch (RuntimeException) {
        // Expected rollback
    }

    expect($service->generate())->toBe('20261125-002');

    $committed = DB::transaction(fn (): string => $service->generate());
    expect($committed)->toBe('20261125-003');
});

test('portal registration flow generates sequential YYYYMMDD-001 numbering across all categories and resets next day', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-11-25 09:30:00', 'Asia/Jakarta'));
    $this->seed();

    $period = Period::where('is_active', true)->firstOrFail();
    $period->update([
        'registration_start_at' => now()->subDay(),
        'registration_end_at' => now()->addMonth(),
    ]);

    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $catPenkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();
    $catPengadilan = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->firstOrFail();

    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)
        ->whereNotNull('faculty')
        ->firstOrFail();

    // 1. Portal - Magang Hukum -> 20261125-001
    $applicantHukum = createApplicantForNumberTest([
        'study_program' => 'Ilmu Hukum',
        'faculty' => 'Fakultas Hukum',
    ]);
    $this->actingAs($applicantHukum)->post(route('portal.applications.store'), [
        'category_id' => $catHukum->id,
        'period_id' => $period->id,
        'jenjang_pendidikan' => 'S1',
        'institution_name' => 'Universitas Gadjah Mada',
        'nim_nisn' => 'NIM-TEST-'.$applicantHukum->id,
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
        'tujuan' => 'Magang Hukum pidana dan perdata.',
        'documents' => [
            $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-hukum.pdf', 100, 'application/pdf'),
            $docKrs->id => UploadedFile::fake()->create('krs-hukum.pdf', 100, 'application/pdf'),
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $reg1 = Registration::where('user_id', $applicantHukum->id)->firstOrFail();
    expect($reg1->registration_number)->toBe('20261125-001');

    // 2. Portal - Magang Non-Hukum -> 20261125-002
    $applicantNonHukum = createApplicantForNumberTest([
        'study_program' => $prodiNonHukum->name,
        'faculty' => $prodiNonHukum->faculty,
    ]);
    $this->actingAs($applicantNonHukum)->post(route('portal.applications.store'), [
        'category_id' => $catNonHukum->id,
        'period_id' => $period->id,
        'jenjang_pendidikan' => 'S1',
        'institution_name' => 'UPN Veteran Yogyakarta',
        'nim_nisn' => 'NIM-TEST-'.$applicantNonHukum->id,
        'faculty' => $prodiNonHukum->faculty,
        'study_program' => $prodiNonHukum->name,
        'semester' => 6,
        'tujuan' => 'Magang bidang pembinaan.',
        'documents' => [
            $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-nonhukum.pdf', 100, 'application/pdf'),
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $reg2 = Registration::where('user_id', $applicantNonHukum->id)->firstOrFail();
    expect($reg2->registration_number)->toBe('20261125-002');

    // 3. Portal - Penelitian (tanpa periode) -> 20261125-003
    $applicantPenelitian = createApplicantForNumberTest();
    $this->actingAs($applicantPenelitian)->post(route('portal.applications.store'), [
        'category_id' => $catPenelitian->id,
        'jenjang_pendidikan' => 'S1',
        'institution_name' => 'Universitas Gadjah Mada',
        'nim_nisn' => 'NIM-TEST-'.$applicantPenelitian->id,
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
        'research_abstract' => 'Abstrak riset manajemen perkara pidana.',
        'judul_kegiatan' => 'Riset Efektivitas Restorative Justice',
        'deskripsi_kegiatan' => 'Penelitian skripsi hukum pidana.',
        'tanggal_mulai' => now()->addDays(10)->toDateString(),
        'tanggal_selesai' => now()->addDays(20)->toDateString(),
        'documents' => [
            $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-riset.pdf', 100, 'application/pdf'),
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $reg3 = Registration::where('user_id', $applicantPenelitian->id)->firstOrFail();
    expect($reg3->registration_number)->toBe('20261125-003');

    // 4. Portal - Penkum / Luhkum -> 20261125-004
    $applicantPenkum = createApplicantForNumberTest();
    $this->actingAs($applicantPenkum)->post(route('portal.applications.store'), [
        'category_id' => $catPenkum->id,
        'asal_instansi' => 'SMA Negeri 1 Sleman',
        'judul_kegiatan' => 'Penyuluhan Anti Korupsi',
        'deskripsi_kegiatan' => 'Penyuluhan hukum untuk pelajar.',
        'tanggal_pelaksanaan' => now()->addDays(12)->toDateString(),
        'documents' => [
            $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-penkum.pdf', 100, 'application/pdf'),
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $reg4 = Registration::where('user_id', $applicantPenkum->id)->firstOrFail();
    expect($reg4->registration_number)->toBe('20261125-004');

    // 5. Portal - Pengadilan Semu -> 20261125-005
    $applicantMoot = createApplicantForNumberTest();
    $this->actingAs($applicantMoot)->post(route('portal.applications.store'), [
        'category_id' => $catPengadilan->id,
        'asal_instansi' => 'Universitas Islam Indonesia',
        'judul_kegiatan' => 'Simulasi Persidangan Semu Nasional',
        'deskripsi_kegiatan' => 'Pendampingan praktik persidangan.',
        'tanggal_pelaksanaan' => now()->addDays(14)->toDateString(),
        'documents' => [
            $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-moot.pdf', 100, 'application/pdf'),
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $reg5 = Registration::where('user_id', $applicantMoot->id)->firstOrFail();
    expect($reg5->registration_number)->toBe('20261125-005');

    // 6. Hari berikutnya -> reset ke 20261126-001 dan 20261126-002 via Portal
    Carbon::setTestNow(Carbon::parse('2026-11-26 08:15:00', 'Asia/Jakarta'));

    $applicantNextDay = createApplicantForNumberTest();
    $this->actingAs($applicantNextDay)->post(route('portal.applications.store'), [
        'category_id' => $catPengadilan->id,
        'asal_instansi' => 'Fakultas Hukum UGM',
        'judul_kegiatan' => 'Moot Court Hari Berikutnya',
        'deskripsi_kegiatan' => 'Pendampingan teknis sidang semu.',
        'tanggal_pelaksanaan' => now()->addDays(15)->toDateString(),
        'documents' => [
            $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-moot.pdf', 100, 'application/pdf'),
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $regNextDay1 = Registration::where('user_id', $applicantNextDay->id)->firstOrFail();
    expect($regNextDay1->registration_number)->toBe('20261126-001');

    $applicantNextDay2 = createApplicantForNumberTest([
        'study_program' => $prodiNonHukum->name,
        'faculty' => $prodiNonHukum->faculty,
    ]);
    $this->actingAs($applicantNextDay2)->post(route('portal.applications.store'), [
        'category_id' => $catNonHukum->id,
        'period_id' => $period->id,
        'jenjang_pendidikan' => 'S1',
        'institution_name' => 'UPN Veteran Yogyakarta',
        'nim_nisn' => 'NIM-TEST-'.$applicantNextDay2->id,
        'faculty' => $prodiNonHukum->faculty,
        'study_program' => $prodiNonHukum->name,
        'semester' => 5,
        'tujuan' => 'Magang Non-Hukum hari berikutnya.',
        'documents' => [
            $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-nextday.pdf', 100, 'application/pdf'),
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $regNextDay2 = Registration::where('user_id', $applicantNextDay2->id)->firstOrFail();
    expect($regNextDay2->registration_number)->toBe('20261126-002');
});
