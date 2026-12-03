<?php

use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\RotationPickerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('RotationPickerService filters hukum students using practiceDetail studyProgram kategori', function () {
    $service = new RotationPickerService;

    // Pastikan seksi resmi Kejaksaan memuat 5 seksi
    expect($service->getOfficialDepartments())->toBe([
        'pidum',
        'pidsus',
        'datun',
        'intel',
        'barang_bukti',
    ]);

    $period = Period::first();
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $prodiHukum = StudyProgram::firstOrCreate(
        ['name' => 'Ilmu Hukum'],
        ['faculty' => 'Fakultas Hukum', 'kategori' => 'HUKUM']
    );
    $prodiNonHukum = StudyProgram::firstOrCreate(
        ['name' => 'Manajemen', 'kategori' => 'NON_HUKUM'],
        ['faculty' => 'Fakultas Ekonomi dan Bisnis']
    );

    $userHukum = User::factory()->create(['role' => 'pemohon', 'name' => 'Peserta Hukum']);
    $regHukum = Registration::create([
        'registration_number' => 'REG-HUKUM-001',
        'user_id' => $userHukum->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'disetujui',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regHukum->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $userNonHukum = User::factory()->create(['role' => 'pemohon', 'name' => 'Peserta Non Hukum']);
    $regNonHukum = Registration::create([
        'registration_number' => 'REG-NONHUKUM-001',
        'user_id' => $userNonHukum->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'disetujui',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNonHukum->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UNY',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    // Uji helper isHukumRegistration
    expect($service->isHukumRegistration($regHukum))->toBeTrue();
    expect($service->isHukumRegistration($regNonHukum))->toBeFalse();

    // Uji filterHukumRegistrations
    $filtered = $service->filterHukumRegistrations(collect([$regHukum, $regNonHukum]));
    expect($filtered->count())->toBe(1);
    expect($filtered->first()->id)->toBe($regHukum->id);

    // Uji assignRotations dengan filterHukumOnly = true
    $result = $service->assignRotations(collect([$regHukum, $regNonHukum]), filterHukumOnly: true);
    expect($result['assigned'])->toBe(1);
    expect($result['unassigned'])->toBe(0);
    expect($result['details'][0]['registration_id'])->toBe($regHukum->id);
    expect($result['details'][0]['student_name'])->toBe('Peserta Hukum');
});

test('RotationPickerService supports assigning Jaksa from barang_bukti (PB3R)', function () {
    $service = new RotationPickerService;

    // Hapus mentor lain, sisakan/buat hanya Jaksa Barang Bukti (PB3R)
    JaksaMentor::query()->delete();
    $jaksaPb3r = JaksaMentor::create([
        'nip' => '198911252012012005',
        'name' => 'Dewi Lestari, S.H., M.Kn.',
        'department' => 'barang_bukti',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    $user = User::factory()->create(['role' => 'pemohon']);
    $period = Period::first();
    $cat = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->first();
    $reg = Registration::create([
        'registration_number' => 'REG-PB3R-TEST',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $cat->id,
        'status' => 'disetujui',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $reg->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
    ]);

    $result = $service->assignRotations(collect([$reg]));
    expect($result['assigned'])->toBe(1);
    expect($result['details'][0]['jaksa_id'])->toBe($jaksaPb3r->id);
    expect($result['details'][0]['department'])->toBe('barang_bukti');

    // Uji manualAssign juga untuk barang_bukti
    $rotation = $service->manualAssign(
        $reg,
        $jaksaPb3r,
        now(),
        now()->addDays(14),
        'Penugasan Barang Bukti Manual'
    );

    expect($rotation->jaksa_id)->toBe($jaksaPb3r->id);
    expect($rotation->jaksa->department)->toBe('barang_bukti');
});

test('executive_dashboard_displays_Dual_Pool_monitoring_cards_and_5_official_Kejaksaan_sections', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Monitoring Kuota Dual-Pool Resmi Kejaksaan')
        ->assertSee('Kuota Magang Hukum')
        ->assertSee('Kuota Non-Hukum & SMA/SMK', false)
        ->assertSee('PIDUM')
        ->assertSee('PIDSUS')
        ->assertSee('DATUN')
        ->assertSee('INTEL')
        ->assertSee('BARANG BUKTI (PB3R)');
});

test('verification show eager loads practiceDetail studyProgram and displays detail praktik with jumlah peserta', function () {
    $admin = User::where('role', 'admin')->first();
    $user = User::factory()->create(['role' => 'pemohon']);
    $period = Period::first();
    $cat = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $prodi = StudyProgram::firstOrCreate(
        ['name' => 'Ilmu Hukum'],
        ['faculty' => 'Fakultas Hukum', 'kategori' => 'HUKUM']
    );

    $reg = Registration::create([
        'registration_number' => 'REG-PRAKTIK-EAGER',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $cat->id,
        'status' => 'diajukan',
    ]);

    RegistrationPracticeDetail::create([
        'registration_id' => $reg->id,
        'study_program_id' => $prodi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Indonesia',
        'semester' => '7',
        'jumlah_peserta' => 3,
        'tujuan' => 'Riset dan pendampingan sidang perdata',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.verifications.show', $reg));

    $response->assertOk()
        ->assertSee('Detail Praktik Magang/PKL')
        ->assertSee('Universitas Indonesia')
        ->assertSee('Ilmu Hukum')
        ->assertSee('Semester 7')
        ->assertSee('3 Orang')
        ->assertSee('Riset dan pendampingan sidang perdata');
});

test('verification show displays detail kegiatan with jumlah peserta for activity registrations', function () {
    $admin = User::where('role', 'admin')->first();
    $user = User::factory()->create(['role' => 'pemohon']);
    $period = Period::first();
    $cat = SubmissionCategory::where('slug', 'penelitian')->first();

    $reg = Registration::create([
        'registration_number' => 'REG-KEGIATAN-TEST',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $cat->id,
        'status' => 'diajukan',
    ]);

    RegistrationActivityDetail::create([
        'registration_id' => $reg->id,
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Analisis Kebijakan Restorative Justice Kejari Sleman',
        'deskripsi_kegiatan' => 'Studi komparasi penanganan perkara pidana ringan',
        'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
        'jumlah_peserta' => 4,
        'asal_instansi' => 'Fakultas Hukum UGM',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.verifications.show', $reg));

    $response->assertOk()
        ->assertSee('Detail Kegiatan')
        ->assertSee('Analisis Kebijakan Restorative Justice Kejari Sleman')
        ->assertSee('Studi komparasi penanganan perkara pidana ringan')
        ->assertSee('Fakultas Hukum UGM')
        ->assertSee('4 Orang');
});

test('verification show has streaming combined PDF button and endpoint streams file', function () {
    Storage::fake('local');
    $admin = User::where('role', 'admin')->first();
    $user = User::factory()->create(['role' => 'pemohon']);
    $period = Period::first();
    $cat = SubmissionCategory::first();
    $docType = DocumentType::first();

    $reg = Registration::create([
        'registration_number' => 'REG-STREAM-PDF',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $cat->id,
        'status' => 'diajukan',
    ]);

    $fakePdfPath = 'documents/gabungan-test.pdf';
    Storage::disk('local')->put($fakePdfPath, '%PDF-1.4 dummy pdf content');

    $doc = RegistrationDocument::create([
        'registration_id' => $reg->id,
        'document_type_id' => $docType->id,
        'file_path' => $fakePdfPath,
        'original_name' => 'Dokumen_Gabungan_Pemohon.pdf',
        'file_extension' => 'pdf',
        'file_size_kb' => 120,
        'status' => 'pending',
    ]);

    $showResponse = $this->actingAs($admin)->get(route('admin.verifications.show', $reg));
    $showResponse->assertOk()
        ->assertSee('Streaming Dokumen PDF Gabungan');

    // Uji endpoint stream-pdf
    $streamResponse = $this->actingAs($admin)->get(route('admin.verifications.stream-pdf', $reg));
    $streamResponse->assertOk();
    expect($streamResponse->headers->get('content-type'))->toBe('application/pdf');
});

test('period quota form and controller update kuota_hukum and kuota_non_hukum_sma and index displays them', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->firstOrFail();

    // 1. Tampilkan form edit dan pastikan form kuota terkonsolidasi tampil tanpa duplikat dual-pool
    $editView = $this->actingAs($admin)->get(route('admin.periods.edit', $period));
    $editView->assertOk()
        ->assertSee('Alokasi Kuota Kapasitas First-Come, First-Served')
        ->assertSee('Magang Hukum')
        ->assertSee('Magang/PKL Non-Hukum & SMA/SMK')
        ->assertSee("name=\"quotas[{$catHukum->id}]\"", false)
        ->assertSee("name=\"quotas[{$catNonHukum->id}]\"", false)
        ->assertDontSee('Alokasi Kuota Dual-Pool Resmi Kejaksaan Sleman');

    // 2. Tampilkan index gelombang, pastikan kuota dual-pool tampil
    $indexView = $this->actingAs($admin)->get(route('admin.periods.index'));
    $indexView->assertOk()
        ->assertSee('Alokasi Kuota Dual-Pool Kejaksaan')
        ->assertSee('Kuota Magang Hukum')
        ->assertSee('Kuota Non-Hukum & SMA/SMK')
        ->assertSee('25 Orang');

    // 3. Update periode (nilai valid <= 25 dan sinkron ke kuota kategori)
    $baseUpdateData = [
        'name' => 'Gelombang 1 - Updated Quota',
        'registration_start_at' => now()->format('Y-m-d\TH:i'),
        'registration_end_at' => now()->addMonth()->format('Y-m-d\TH:i'),
        'internship_start_date' => now()->addMonth()->addDays(2)->toDateString(),
        'internship_end_date' => now()->addMonths(4)->toDateString(),
        'is_active' => true,
        'kuota_hukum' => 20,
        'kuota_non_hukum_sma' => 18,
    ];

    $updateResponse = $this->actingAs($admin)->put(route('admin.periods.update', $period), $baseUpdateData);
    $updateResponse->assertRedirect(route('admin.periods.index'));

    $period->refresh();
    expect($period->kuota_hukum)->toBe(20)
        ->and($period->kuota_non_hukum_sma)->toBe(18);

    // Pastikan kuota kategori magang-hukum dan magang-pkl-non-hukum ikut tersinkron
    $this->assertDatabaseHas('quotas', [
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'capacity' => 20,
    ]);
    $this->assertDatabaseHas('quotas', [
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'capacity' => 18,
    ]);

    // 4. Validasi menolak kuota > 25 untuk kedua pool
    $invalidData = array_merge($baseUpdateData, [
        'kuota_hukum' => 26,
        'kuota_non_hukum_sma' => 26,
    ]);
    $this->actingAs($admin)
        ->put(route('admin.periods.update', $period), $invalidData)
        ->assertSessionHasErrors(['kuota_hukum', 'kuota_non_hukum_sma']);
});

test('admin dashboard dual pool quota strictly excludes non-magang activities draft and ditolak registrations', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();

    $catMagang = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $catMagangNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $catPenelitian = SubmissionCategory::where('slug', 'penelitian')->first();

    $prodiHukum = StudyProgram::firstOrCreate(
        ['name' => 'Ilmu Hukum Test'],
        ['faculty' => 'Fakultas Hukum', 'kategori' => 'HUKUM']
    );
    $prodiNonHukum = StudyProgram::firstOrCreate(
        ['name' => 'Teknik Informatika Test'],
        ['faculty' => 'Fakultas Sains & Teknologi', 'kategori' => 'NON_HUKUM']
    );

    // 1. Magang Hukum valid (disetujui) -> harus dihitung (2 peserta)
    $userHukum = User::factory()->create(['role' => 'pemohon']);
    $regMagangHukum = Registration::create([
        'registration_number' => 'REG-TEST-DUAL-HUKUM',
        'user_id' => $userHukum->id,
        'period_id' => $period->id,
        'category_id' => $catMagang->id,
        'status' => 'disetujui',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regMagangHukum->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 2,
    ]);

    // 1b. Magang Non-Hukum valid (diajukan) -> harus dihitung di non_hukum_filled (3 peserta)
    $userNonHukum = User::factory()->create(['role' => 'pemohon']);
    $regMagangNonHukum = Registration::create([
        'registration_number' => 'REG-TEST-DUAL-NONHUKUM',
        'user_id' => $userNonHukum->id,
        'period_id' => $period->id,
        'category_id' => $catMagangNonHukum->id,
        'status' => 'diajukan',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regMagangNonHukum->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
        'jumlah_peserta' => 3,
    ]);

    // 2. Non-Magang Kegiatan (Penelitian) dengan 30 peserta fakultas hukum -> TIDAK boleh dihitung di dual pool magang
    $userPenelitian = User::factory()->create(['role' => 'pemohon']);
    $regPenelitian = Registration::create([
        'registration_number' => 'REG-TEST-DUAL-PENELITIAN',
        'user_id' => $userPenelitian->id,
        'period_id' => $period->id,
        'category_id' => $catPenelitian->id,
        'status' => 'disetujui',
    ]);
    RegistrationActivityDetail::create([
        'registration_id' => $regPenelitian->id,
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Penelitian Hukum Serentak',
        'jumlah_peserta' => 30,
        'asal_instansi' => 'Fakultas Hukum UGM',
    ]);

    // 3. Draft Magang -> TIDAK boleh dihitung
    $userDraft = User::factory()->create(['role' => 'pemohon']);
    $regDraft = Registration::create([
        'registration_number' => 'REG-TEST-DUAL-DRAFT',
        'user_id' => $userDraft->id,
        'period_id' => $period->id,
        'category_id' => $catMagang->id,
        'status' => 'draft',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regDraft->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 5,
    ]);

    // 4. Ditolak Magang -> TIDAK boleh dihitung
    $userDitolak = User::factory()->create(['role' => 'pemohon']);
    $regDitolak = Registration::create([
        'registration_number' => 'REG-TEST-DUAL-DITOLAK',
        'user_id' => $userDitolak->id,
        'period_id' => $period->id,
        'category_id' => $catMagang->id,
        'status' => 'ditolak',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regDitolak->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 3,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));
    $response->assertOk();

    $dualPool = $response->viewData('dualPool');
    expect($dualPool)->not->toBeNull();

    $expectedHukumCount = Registration::where('period_id', $period->id)
        ->magangPlacementEligible()
        ->whereNotIn('status', ['draft', 'ditolak'])
        ->get()
        ->filter(fn ($r) => $r->isHukumMagang())
        ->sum(fn ($r) => (int) ($r->practiceDetail?->jumlah_peserta ?? 1));

    expect($dualPool['hukum_filled'])->toBe($expectedHukumCount);
    // Pastikan tidak menyertakan 30 penkum + 5 draft + 3 ditolak = 38 peserta
    expect($dualPool['hukum_filled'])->not->toBe($expectedHukumCount + 38);
    expect($dualPool['non_hukum_filled'])->toBe(3);

    $categoryQuotas = $response->viewData('categoryQuotas')->keyBy(fn ($q) => $q->category->slug);
    expect($categoryQuotas->get('magang-hukum')?->filled)->toBe($expectedHukumCount)
        ->and($categoryQuotas->get('magang-hukum')?->capacity)->toBe(25)
        ->and($categoryQuotas->get('magang-pkl-non-hukum')?->filled)->toBe(3)
        ->and($categoryQuotas->get('magang-pkl-non-hukum')?->capacity)->toBe(25);
});
