<?php

use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\SampleMockupRegistrationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('periods table supports kuota_hukum and kuota_non_hukum_sma with default 25', function () {
    $period = Period::where('slug', 'gelombang-1-gasal-2026-2027')->first();

    expect($period)->not->toBeNull()
        ->and($period->kuota_hukum)->toBe(25)
        ->and($period->kuota_non_hukum_sma)->toBe(25);

    $customPeriod = Period::create([
        'name' => 'Gelombang Uji Coba',
        'slug' => 'gelombang-uji-coba',
        'registration_start_at' => now(),
        'registration_end_at' => now()->addMonth(),
        'internship_start_date' => now()->addMonth()->toDateString(),
        'internship_end_date' => now()->addMonths(3)->toDateString(),
        'is_active' => true,
        'kuota_hukum' => 30,
        'kuota_non_hukum_sma' => 20,
    ]);

    expect($customPeriod->kuota_hukum)->toBe(30)
        ->and($customPeriod->kuota_non_hukum_sma)->toBe(20);
});

test('jaksa mentors table and model support official 5 kejaksaan departments', function () {
    expect(JaksaMentor::DEPARTMENTS)->toHaveKeys(['pidum', 'pidsus', 'datun', 'intel', 'barang_bukti']);
    expect(JaksaMentor::DEPARTMENTS['barang_bukti'])->toContain('PB3R');

    $mentors = JaksaMentor::all();
    expect($mentors->count())->toBe(5);

    $deptList = $mentors->pluck('department')->all();
    expect($deptList)->toContain('pidum')
        ->and($deptList)->toContain('pidsus')
        ->and($deptList)->toContain('datun')
        ->and($deptList)->toContain('intel')
        ->and($deptList)->toContain('barang_bukti');

    $pb3rMentor = $mentors->firstWhere('department', 'barang_bukti');
    expect($pb3rMentor->department_label)->toContain('PB3R');
});

test('registration practice detail model and relations work properly', function () {
    $user = User::factory()->create(['role' => 'pemohon']);
    $period = Period::first();
    $cat = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $prodi = StudyProgram::where('name', 'Ilmu Hukum')->first();

    $reg = Registration::create([
        'registration_number' => 'REG-PRACTICE-TEST',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $cat->id,
        'status' => 'diajukan',
    ]);

    $detail = RegistrationPracticeDetail::create([
        'registration_id' => $reg->id,
        'study_program_id' => $prodi?->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Gadjah Mada',
        'semester' => '6',
        'jumlah_peserta' => 1,
        'tujuan' => 'Praktek peradilan pidana',
    ]);

    $reg->refresh();

    expect($reg->practiceDetail)->not->toBeNull()
        ->and($reg->practiceDetail->jenis_program)->toBe('MAGANG')
        ->and($reg->practiceDetail->asal_instansi)->toBe('Universitas Gadjah Mada')
        ->and($reg->practiceDetail->studyProgram?->id)->toBe($prodi?->id)
        ->and($reg->isPractice())->toBeTrue()
        ->and($reg->isActivity())->toBeFalse()
        ->and($detail->registration->id)->toBe($reg->id);
});

test('registration activity detail model and relations work properly', function () {
    $user = User::factory()->create(['role' => 'pemohon']);
    $period = Period::first();
    $cat = SubmissionCategory::where('slug', 'penelitian')->first();

    $reg = Registration::create([
        'registration_number' => 'REG-ACTIVITY-TEST',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $cat->id,
        'status' => 'diajukan',
    ]);

    $detail = RegistrationActivityDetail::create([
        'registration_id' => $reg->id,
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Analisis Kebijakan RJ di Kejari Sleman',
        'deskripsi_kegiatan' => 'Penelitian empiris tindak pidana restoratif',
        'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
        'jumlah_peserta' => 2,
        'asal_instansi' => 'Universitas Islam Indonesia',
    ]);

    $reg->refresh();

    expect($reg->activityDetail)->not->toBeNull()
        ->and($reg->activityDetail->jenis_kegiatan)->toBe('PENELITIAN')
        ->and($reg->activityDetail->judul_kegiatan)->toBe('Analisis Kebijakan RJ di Kejari Sleman')
        ->and($reg->activityDetail->jumlah_peserta)->toBe(2)
        ->and($reg->isActivity())->toBeTrue()
        ->and($reg->isPractice())->toBeFalse()
        ->and($detail->registration->id)->toBe($reg->id);
});

test('sample mockup registrations seeder links practice and activity details', function () {
    Storage::fake('local');
    $this->seed(SampleMockupRegistrationsSeeder::class);

    // 1. Aulia (Magang / PKL)
    $aulia = Registration::where('registration_number', 'REG-2026-0001')->with('practiceDetail')->first();
    expect($aulia)->not->toBeNull()
        ->and($aulia->isPractice())->toBeTrue()
        ->and($aulia->practiceDetail)->not->toBeNull()
        ->and($aulia->practiceDetail->jenis_program)->toBe('MAGANG')
        ->and($aulia->practiceDetail->asal_instansi)->toBe('Universitas Gadjah Mada');

    // 2. Bima (PKL SMK)
    $bima = Registration::where('registration_number', 'REG-2026-0002')->with('practiceDetail')->first();
    expect($bima)->not->toBeNull()
        ->and($bima->isPractice())->toBeTrue()
        ->and($bima->practiceDetail)->not->toBeNull()
        ->and($bima->practiceDetail->jenis_program)->toBe('PKL')
        ->and($bima->practiceDetail->asal_instansi)->toBe('SMK Negeri 1 Sleman');

    // 3. Citra (Penelitian)
    $citra = Registration::where('registration_number', 'REG-2026-0003')->with('activityDetail')->first();
    expect($citra)->not->toBeNull()
        ->and($citra->isActivity())->toBeTrue()
        ->and($citra->activityDetail)->not->toBeNull()
        ->and($citra->activityDetail->jenis_kegiatan)->toBe('PENELITIAN')
        ->and($citra->activityDetail->asal_instansi)->toBe('Universitas Islam Indonesia');

    // 4. Fajar (Penelitian)
    $fajar = Registration::where('registration_number', 'REG-2026-0006')->with(['category', 'activityDetail'])->first();
    if ($fajar) {
        expect($fajar->isActivity())->toBeTrue()
            ->and($fajar->category?->slug)->toBe('penelitian')
            ->and($fajar->activityDetail)->not->toBeNull()
            ->and($fajar->activityDetail->jenis_kegiatan)->toBe('PENELITIAN');
    }
});

test('registration helpers and scopes classify magang-hukum, magang-pkl-non-hukum, legacy slugs, and non-magang accurately', function () {
    $period = Period::first();
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $catPenelitian = SubmissionCategory::where('slug', 'penelitian')->first();

    $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->first();
    $prodiNonHukum = StudyProgram::where('kategori', 'NON_HUKUM')->first();

    $u1 = User::factory()->create(['role' => 'pemohon']);
    $regExplicitHukum = Registration::create([
        'registration_number' => 'REG-EXP-HUKUM',
        'user_id' => $u1->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
    ]);

    $u2 = User::factory()->create(['role' => 'pemohon']);
    $regExplicitNonHukum = Registration::create([
        'registration_number' => 'REG-EXP-NONHUKUM',
        'user_id' => $u2->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
    ]);

    // Legacy category fallback test
    $legacyCat = SubmissionCategory::create([
        'name' => 'Legacy Magang PKL',
        'slug' => 'magang-pkl',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 99,
    ]);

    $u3 = User::factory()->create(['role' => 'pemohon']);
    $regLegacyHukum = Registration::create([
        'registration_number' => 'REG-LEG-HUKUM',
        'user_id' => $u3->id,
        'period_id' => $period->id,
        'category_id' => $legacyCat->id,
        'status' => 'diajukan',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regLegacyHukum->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
    ]);

    $u4 = User::factory()->create(['role' => 'pemohon']);
    $regLegacyNonHukum = Registration::create([
        'registration_number' => 'REG-LEG-NONHUKUM',
        'user_id' => $u4->id,
        'period_id' => $period->id,
        'category_id' => $legacyCat->id,
        'status' => 'diajukan',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regLegacyNonHukum->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
    ]);

    $u5 = User::factory()->create(['role' => 'pemohon']);
    $regPenelitian = Registration::create([
        'registration_number' => 'REG-NON-MAGANG',
        'user_id' => $u5->id,
        'period_id' => $period->id,
        'category_id' => $catPenelitian->id,
        'status' => 'diajukan',
    ]);

    expect($regExplicitHukum->isPractice())->toBeTrue()
        ->and($regExplicitHukum->isHukumMagang())->toBeTrue()
        ->and($regExplicitHukum->isMagangPlacementEligible())->toBeTrue();

    expect($regExplicitNonHukum->isPractice())->toBeTrue()
        ->and($regExplicitNonHukum->isHukumMagang())->toBeFalse()
        ->and($regExplicitNonHukum->isMagangPlacementEligible())->toBeTrue();

    expect($regLegacyHukum->isPractice())->toBeTrue()
        ->and($regLegacyHukum->isHukumMagang())->toBeTrue()
        ->and($regLegacyHukum->isMagangPlacementEligible())->toBeTrue();

    expect($regLegacyNonHukum->isPractice())->toBeTrue()
        ->and($regLegacyNonHukum->isHukumMagang())->toBeFalse()
        ->and($regLegacyNonHukum->isMagangPlacementEligible())->toBeTrue();

    expect($regPenelitian->isPractice())->toBeFalse()
        ->and($regPenelitian->isHukumMagang())->toBeFalse()
        ->and($regPenelitian->isMagangPlacementEligible())->toBeFalse();

    $scopedHukumIds = Registration::hukumMagang()->pluck('id')->all();
    expect($scopedHukumIds)->toContain($regExplicitHukum->id, $regLegacyHukum->id)
        ->not->toContain($regExplicitNonHukum->id, $regLegacyNonHukum->id, $regPenelitian->id);

    $scopedEligibleIds = Registration::magangPlacementEligible()->pluck('id')->all();
    expect($scopedEligibleIds)->toContain($regExplicitHukum->id, $regExplicitNonHukum->id, $regLegacyHukum->id, $regLegacyNonHukum->id)
        ->not->toContain($regPenelitian->id);
});

test('category seeder safely migrates legacy magang-pkl and pkl-smk registrations and quotas into split categories', function () {
    $period = Period::first();
    $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->first();
    $prodiNonHukum = StudyProgram::where('kategori', 'NON_HUKUM')->first();

    // Hapus kuota baru dan simulasikan kategori legacy magang-pkl + pkl-smk
    Quota::whereIn('category_id', SubmissionCategory::whereIn('slug', ['magang-hukum', 'magang-pkl-non-hukum'])->pluck('id'))->delete();

    $legacyMagang = SubmissionCategory::create([
        'name' => 'Magang / PKL',
        'slug' => 'magang-pkl',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 10,
    ]);
    $legacyPkl = SubmissionCategory::create([
        'name' => 'PKL SMK',
        'slug' => 'pkl-smk',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 11,
    ]);

    Quota::create([
        'period_id' => $period->id,
        'category_id' => $legacyMagang->id,
        'capacity' => 40,
        'filled' => 2,
    ]);

    $u1 = User::factory()->create(['role' => 'pemohon']);
    $regHukum = Registration::create([
        'registration_number' => 'REG-MIG-HUKUM',
        'user_id' => $u1->id,
        'period_id' => $period->id,
        'category_id' => $legacyMagang->id,
        'status' => 'diajukan',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regHukum->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 2,
    ]);

    $u2 = User::factory()->create(['role' => 'pemohon']);
    $regNonHukum = Registration::create([
        'registration_number' => 'REG-MIG-NONHUKUM',
        'user_id' => $u2->id,
        'period_id' => $period->id,
        'category_id' => $legacyMagang->id,
        'status' => 'terverifikasi',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNonHukum->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $u3 = User::factory()->create(['role' => 'pemohon']);
    $regSmk = Registration::create([
        'registration_number' => 'REG-MIG-SMK',
        'user_id' => $u3->id,
        'period_id' => $period->id,
        'category_id' => $legacyPkl->id,
        'status' => 'disetujui',
    ]);

    $this->seed(CategorySeeder::class);

    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();

    expect(SubmissionCategory::whereIn('slug', ['magang-pkl', 'pkl-smk'])->count())->toBe(0)
        ->and($regHukum->fresh()->category_id)->toBe($catHukum->id)
        ->and($regNonHukum->fresh()->category_id)->toBe($catNonHukum->id)
        ->and($regSmk->fresh()->category_id)->toBe($catNonHukum->id);

    $quotaHukum = Quota::where('period_id', $period->id)->where('category_id', $catHukum->id)->first();
    $quotaNonHukum = Quota::where('period_id', $period->id)->where('category_id', $catNonHukum->id)->first();

    expect($quotaHukum)->not->toBeNull()
        ->and($quotaHukum->capacity)->toBe(25)
        ->and($quotaHukum->filled)->toBe(2);

    expect($quotaNonHukum)->not->toBeNull()
        ->and($quotaNonHukum->capacity)->toBe(25)
        ->and($quotaNonHukum->filled)->toBe(2);
});

test('category seeder seeds all 5 canonical categories and safely migrates obsolete penelitian-riset into penelitian', function () {
    $period = Period::first();

    $legacyRiset = SubmissionCategory::create([
        'name' => 'Penelitian Riset Lama',
        'slug' => 'penelitian-riset',
        'has_abstract' => true,
        'is_active' => true,
        'sort_order' => 10,
    ]);

    $u1 = User::factory()->create(['role' => 'pemohon']);
    $regRiset = Registration::create([
        'registration_number' => 'REG-MIG-RISET',
        'user_id' => $u1->id,
        'period_id' => $period->id,
        'category_id' => $legacyRiset->id,
        'status' => 'diajukan',
    ]);
    $detailRiset = RegistrationActivityDetail::create([
        'registration_id' => $regRiset->id,
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Riset Data Perkara Lama',
        'jumlah_peserta' => 1,
        'asal_instansi' => 'FH UGM',
    ]);

    $this->seed(CategorySeeder::class);

    $catPenelitian = SubmissionCategory::where('slug', 'penelitian')->first();

    expect(SubmissionCategory::count())->toBe(5)
        ->and(SubmissionCategory::whereIn('slug', ['penkum-luhkum', 'pengadilan-semu'])->count())->toBe(2)
        ->and($regRiset->fresh()->category_id)->toBe($catPenelitian->id)
        ->and(SubmissionCategory::where('slug', 'penelitian-riset')->count())->toBe(0);
});
