<?php

use App\Models\ApplicantProfile;
use App\Models\Period;
use App\Models\Registration;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest and pemohon cannot access study program management routes', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $prodi = StudyProgram::first();

    $this->get(route('admin.study-programs.index'))->assertRedirect('/login');
    $this->get(route('admin.study-programs.create'))->assertRedirect('/login');
    $this->post(route('admin.study-programs.store'), [])->assertRedirect('/login');

    $this->actingAs($pemohon)->get(route('admin.study-programs.index'))->assertForbidden();
    $this->actingAs($pemohon)->get(route('admin.study-programs.create'))->assertForbidden();
    $this->actingAs($pemohon)->post(route('admin.study-programs.store'), [])->assertForbidden();
    $this->actingAs($pemohon)->get(route('admin.study-programs.edit', $prodi))->assertForbidden();
    $this->actingAs($pemohon)->put(route('admin.study-programs.update', $prodi), [])->assertForbidden();
    $this->actingAs($pemohon)->delete(route('admin.study-programs.destroy', $prodi))->assertForbidden();
});

test('admin can view study programs index, sidebar link, categories cross-link, and filter by kategori or search', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.study-programs.index'));

    $response->assertOk()
        ->assertSee('Program Studi &amp; Jurusan', false)
        ->assertSee('Tambah Prodi / Jurusan')
        ->assertSee('Ilmu Hukum')
        ->assertSee('Administrasi Publik / Administrasi Negara')
        ->assertSee('Multimedia')
        ->assertViewHas('totalCount', 11)
        ->assertViewHas('hukumCount', 3)
        ->assertViewHas('nonHukumCount', 4)
        ->assertViewHas('smaSmkCount', 4);

    // Cross-link dari halaman Kategori Pengajuan ke Program Studi & Jurusan tersedia
    $this->actingAs($admin)->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee(route('admin.study-programs.index'), false);

    // Filter kategori SMA_SMK hanya menampilkan jurusan SMK
    $this->actingAs($admin)->get(route('admin.study-programs.index', ['kategori' => 'SMA_SMK']))
        ->assertOk()
        ->assertSee('Manajemen Perkantoran dan Layanan Bisnis')
        ->assertDontSee('Ilmu Hukum')
        ->assertDontSee('Arsiparis');

    // Pencarian q berdasar nama atau fakultas
    $this->actingAs($admin)->get(route('admin.study-programs.index', ['q' => 'Kearsipan']))
        ->assertOk()
        ->assertSee('Arsiparis')
        ->assertDontSee('Ilmu Hukum')
        ->assertDontSee('Multimedia');
});

test('admin can create hukum, non-hukum, and sma smk study programs with explicit or default categories', function () {
    $admin = User::where('role', 'admin')->first();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first();

    // 1. Tambah prodi HUKUM dengan pilihan category_ids eksplisit
    $this->actingAs($admin)->get(route('admin.study-programs.create'))
        ->assertOk()
        ->assertSee('Tambah Prodi / Jurusan Baru');

    $this->actingAs($admin)->post(route('admin.study-programs.store'), [
        'name' => 'Hukum Tata Negara',
        'kategori' => 'HUKUM',
        'faculty' => 'Fakultas Hukum',
        'category_ids' => [$catHukum->id],
    ])->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHas('success');

    $hukumCreated = StudyProgram::where('name', 'Hukum Tata Negara')->where('kategori', 'HUKUM')->first();
    expect($hukumCreated)->not->toBeNull()
        ->and($hukumCreated->kategoriLabel())->toBe('Rumpun Hukum (S1)')
        ->and($hukumCreated->categories->pluck('id')->all())->toBe([$catHukum->id]);

    // 2. Tambah prodi NON_HUKUM tanpa category_ids -> auto-attach magang-pkl-non-hukum & penelitian
    $this->actingAs($admin)->post(route('admin.study-programs.store'), [
        'name' => 'Ekonomi Pembangunan',
        'kategori' => 'NON_HUKUM',
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
    ])->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHas('success');

    $nonHukumCreated = StudyProgram::where('name', 'Ekonomi Pembangunan')->where('kategori', 'NON_HUKUM')->first();
    expect($nonHukumCreated)->not->toBeNull()
        ->and($nonHukumCreated->categories->pluck('id')->sort()->values()->all())
        ->toBe(collect([$catNonHukum->id, $catPenelitian->id])->sort()->values()->all());

    // 3. Tambah jurusan SMA_SMK tanpa faculty & tanpa category_ids -> faculty default 'SMA / SMK' & auto-attach magang-pkl-non-hukum
    $this->actingAs($admin)->post(route('admin.study-programs.store'), [
        'name' => 'Desain Komunikasi Visual',
        'kategori' => 'SMA_SMK',
        'faculty' => '',
    ])->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHas('success');

    $smkCreated = StudyProgram::where('name', 'Desain Komunikasi Visual')->where('kategori', 'SMA_SMK')->first();
    expect($smkCreated)->not->toBeNull()
        ->and($smkCreated->faculty)->toBe('SMA / SMK')
        ->and($smkCreated->categories->pluck('id')->all())->toBe([$catNonHukum->id]);
});

test('composite uniqueness allows identical name across different kategori and blocks duplicate within same kategori', function () {
    $admin = User::where('role', 'admin')->first();

    // Nama sama dengan Administrasi Perkantoran yang sudah ada di NON_HUKUM & SMA_SMK -> ditolak pada kategori yang sama
    $this->actingAs($admin)->post(route('admin.study-programs.store'), [
        'name' => 'Administrasi Perkantoran',
        'kategori' => 'NON_HUKUM',
        'faculty' => 'Fakultas Vokasi',
    ])->assertSessionHasErrors('name');

    // Nama baru bisa dibuat di NON_HUKUM sekaligus di SMA_SMK dengan nama sama
    $this->actingAs($admin)->post(route('admin.study-programs.store'), [
        'name' => 'Akuntansi Terapan',
        'kategori' => 'NON_HUKUM',
        'faculty' => 'Fakultas Ekonomi',
    ])->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.study-programs.store'), [
        'name' => 'Akuntansi Terapan',
        'kategori' => 'SMA_SMK',
        'faculty' => 'SMA / SMK',
    ])->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHasNoErrors();

    expect(StudyProgram::where('name', 'Akuntansi Terapan')->count())->toBe(2);
});

test('admin can edit study program and sync categories cleanly', function () {
    $admin = User::where('role', 'admin')->first();
    $prodi = StudyProgram::where('name', 'Arsiparis')->where('kategori', 'NON_HUKUM')->first();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first();

    $this->actingAs($admin)->get(route('admin.study-programs.edit', $prodi))
        ->assertOk()
        ->assertSee('Edit Prodi / Jurusan: Arsiparis');

    // Update dengan nama tetap sama (self ignored) & kategori pengajuan baru
    $this->actingAs($admin)->put(route('admin.study-programs.update', $prodi), [
        'name' => 'Arsiparis Digital',
        'kategori' => 'NON_HUKUM',
        'faculty' => 'Fakultas Vokasi Kearsipan',
        'has_category_selector' => '1',
        'category_ids' => [$catPenelitian->id],
    ])->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHas('success');

    $prodi->refresh();
    expect($prodi->name)->toBe('Arsiparis Digital')
        ->and($prodi->faculty)->toBe('Fakultas Vokasi Kearsipan')
        ->and($prodi->categories->pluck('id')->all())->toBe([$catPenelitian->id]);

    // Update dari HTML form dengan seluruh checkbox kategori dikosongkan -> pivot menjadi kosong
    $this->actingAs($admin)->put(route('admin.study-programs.update', $prodi), [
        'name' => 'Arsiparis Digital',
        'kategori' => 'NON_HUKUM',
        'faculty' => 'Fakultas Vokasi Kearsipan',
        'has_category_selector' => '1',
    ])->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHasNoErrors();

    expect($prodi->fresh()->categories)->toHaveCount(0);
});

test('admin cannot delete study program used by registrations and can delete unused study program', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();

    $usedProdi = StudyProgram::where('name', 'Manajemen')->where('kategori', 'NON_HUKUM')->first();
    $unusedProdi = StudyProgram::create([
        'name' => 'Jurusan Sementara Dihapus',
        'kategori' => 'SMA_SMK',
        'faculty' => 'SMA / SMK',
    ]);
    $unusedProdi->categories()->attach($catNonHukum->id);

    $reg = Registration::create([
        'registration_number' => 'REG-PRODI-DEL-01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $reg->id,
        'study_program_id' => $usedProdi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
    ]);

    // 1. Dipakai registrasi -> ditolak dengan pesan error spesifik
    $this->actingAs($admin)->delete(route('admin.study-programs.destroy', $usedProdi))
        ->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHas('error', 'Program studi / jurusan tidak dapat dihapus karena sedang digunakan pada data pendaftaran.');

    $this->assertDatabaseHas('study_programs', ['id' => $usedProdi->id]);

    // 2. Tidak dipakai -> pivot ter-detach dan record terhapus
    $this->actingAs($admin)->delete(route('admin.study-programs.destroy', $unusedProdi))
        ->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('study_programs', ['id' => $unusedProdi->id]);
    $this->assertDatabaseMissing('category_study_programs', ['study_program_id' => $unusedProdi->id]);
});

test('admin can filter study programs index by category_id and view two-way category links', function () {
    $admin = User::where('role', 'admin')->first();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $catInactive = SubmissionCategory::create([
        'name' => 'Kategori Nonaktif Uji',
        'slug' => 'kategori-nonaktif-uji',
        'description' => 'Tidak aktif sementara',
        'has_abstract' => false,
        'is_active' => false,
        'sort_order' => 99,
    ]);

    $this->actingAs($admin)->get(route('admin.study-programs.index', ['category_id' => $catHukum->id]))
        ->assertOk()
        ->assertSee('Ilmu Hukum')
        ->assertDontSee('Arsiparis')
        ->assertDontSee('Multimedia')
        ->assertSee(route('admin.categories.index', ['highlight' => $catHukum->id]), false)
        ->assertSee(route('admin.categories.edit', $catHukum), false);

    // Kombinasi category_id + kategori tab + search
    $this->actingAs($admin)->get(route('admin.study-programs.index', [
        'category_id' => $catNonHukum->id,
        'kategori' => 'SMA_SMK',
        'q' => 'Multimedia',
    ]))
        ->assertOk()
        ->assertSee('Multimedia')
        ->assertDontSee('Arsiparis')
        ->assertDontSee('Ilmu Hukum');

    // Form create hanya menampilkan kategori aktif beserta counter terhubung & link ke Kategori Pengajuan
    $this->actingAs($admin)->get(route('admin.study-programs.create'))
        ->assertOk()
        ->assertSee($catHukum->name)
        ->assertSee('prodi terhubung')
        ->assertSee(route('admin.categories.index'), false)
        ->assertDontSee($catInactive->name);
});

test('two-way dynamic sync connects study program management and category management cleanly', function () {
    $admin = User::where('role', 'admin')->first();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first();

    // 1. Tambah prodi baru di Menu Program Studi & Jurusan -> langsung muncul pada checkbox terkelompok di Menu Kategori Pengajuan
    $this->actingAs($admin)->post(route('admin.study-programs.store'), [
        'name' => 'Ilmu Pemerintahan',
        'kategori' => 'NON_HUKUM',
        'faculty' => 'Fakultas Ilmu Sosial',
        'has_category_selector' => '1',
        'category_ids' => [$catPenelitian->id],
    ])->assertRedirect(route('admin.study-programs.index'));

    $ilmuPemerintahan = StudyProgram::where('name', 'Ilmu Pemerintahan')->first();
    expect($ilmuPemerintahan)->not->toBeNull();

    $this->actingAs($admin)->get(route('admin.categories.edit', $catPenelitian))
        ->assertOk()
        ->assertSee('Rumpun Hukum (S1)')
        ->assertSee('Non-Hukum (D3 - S1)')
        ->assertSee('Jurusan SMA / SMK')
        ->assertSee('Pilih Sesuai Rekomendasi')
        ->assertSee('Pilih Semua Kelompok')
        ->assertSee('Ilmu Pemerintahan');

    // Refleksi di index Kategori Pengajuan (badge link edit prodi tanpa tombol filter prodi terhubung)
    $categoriesIndexResponse = $this->actingAs($admin)->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee(route('admin.study-programs.edit', $ilmuPemerintahan), false)
        ->assertDontSee(route('admin.study-programs.filter'), false)
        ->assertDontSee('name="category_id" value="'.$catPenelitian->id.'"', false);

    expect($categoriesIndexResponse->getContent())
        ->not->toMatch('/Lihat\s+\d+\s+Prodi\s+Terhubung/i');

    // 2. Ubah relasi kategori dari sisi Menu Program Studi & Jurusan -> Magang/PKL Non-Hukum & SMA/SMK langsung menampilkan prodi tsb di Menu Kategori Pengajuan
    $this->actingAs($admin)->put(route('admin.study-programs.update', $ilmuPemerintahan), [
        'name' => 'Ilmu Pemerintahan',
        'kategori' => 'NON_HUKUM',
        'faculty' => 'Fakultas Ilmu Sosial',
        'has_category_selector' => '1',
        'category_ids' => [$catNonHukum->id],
    ])->assertRedirect(route('admin.study-programs.index'));

    expect($catNonHukum->fresh()->studyPrograms->pluck('id')->all())->toContain($ilmuPemerintahan->id)
        ->and($catPenelitian->fresh()->studyPrograms->pluck('id')->all())->not->toContain($ilmuPemerintahan->id);

    // 3. Ubah whitelist dari sisi Menu Kategori Pengajuan (hapus prodi tsb dari Non-Hukum, pindahkan ke Hukum/Penelitian) -> langsung tercermin di Menu Program Studi
    $existingNonHukumIds = $catNonHukum->fresh()->studyPrograms()
        ->where('study_programs.id', '!=', $ilmuPemerintahan->id)
        ->pluck('study_programs.id')
        ->all();

    $this->actingAs($admin)->put(route('admin.categories.update', $catNonHukum), [
        'name' => $catNonHukum->name,
        'description' => $catNonHukum->description,
        'has_abstract' => '0',
        'is_active' => '1',
        'sort_order' => $catNonHukum->sort_order,
        'has_study_program_selector' => '1',
        'study_program_ids' => $existingNonHukumIds,
    ])->assertRedirect(route('admin.categories.index'));

    expect($ilmuPemerintahan->fresh()->categories)->toHaveCount(0);

    // 4. Filter by category_id pada index Prodi tidak lagi menampilkan Ilmu Pemerintahan di Non-Hukum
    $this->actingAs($admin)->get(route('admin.study-programs.index', ['category_id' => $catNonHukum->id]))
        ->assertOk()
        ->assertDontSee('Ilmu Pemerintahan');

    // Edit form Prodi menampilkan status Belum Terhubung di index & tidak tercentang di edit
    $this->actingAs($admin)->get(route('admin.study-programs.index', ['q' => 'Ilmu Pemerintahan']))
        ->assertOk()
        ->assertSee('Belum Terhubung')
        ->assertSee('Hubungkan Kategori');

    // Edit kategori dengan mengosongkan semua checkbox -> pivot bersih
    $this->actingAs($admin)->put(route('admin.categories.update', $catHukum), [
        'name' => $catHukum->name,
        'description' => $catHukum->description,
        'has_abstract' => '0',
        'is_active' => '1',
        'sort_order' => $catHukum->sort_order,
        'has_study_program_selector' => '1',
    ])->assertRedirect(route('admin.categories.index'));

    expect($catHukum->fresh()->studyPrograms)->toHaveCount(0);
    $this->actingAs($admin)->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('Semua Prodi (Terbuka)');
});

test('admin registration form and validation enforce dynamic category-study program connection', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first();

    // Tambah prodi baru yang sementara HANYA dihubungkan ke Penelitian (belum dihubungkan ke Magang/PKL Non-Hukum)
    $this->actingAs($admin)->post(route('admin.study-programs.store'), [
        'name' => 'Teknologi Pangan',
        'kategori' => 'NON_HUKUM',
        'faculty' => 'Fakultas Teknologi Pertanian',
        'has_category_selector' => '1',
        'category_ids' => [$catPenelitian->id],
    ])->assertRedirect(route('admin.study-programs.index'));

    $tekPangan = StudyProgram::where('name', 'Teknologi Pangan')->first();
    expect($tekPangan)->not->toBeNull();

    $applicant = User::factory()->create([
        'name' => 'Peserta Teknologi Pangan',
        'email' => 'tekpangan.applicant@example.test',
        'role' => 'pemohon',
    ]);
    ApplicantProfile::create([
        'user_id' => $applicant->id,
        'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
        'birth_place' => 'Sleman',
        'birth_date' => '2003-01-01',
        'gender' => 'L',
        'address' => 'Sleman, D.I. Yogyakarta',
        'institution_name' => 'UGM',
        'study_program' => $tekPangan->name,
        'semester' => 6,
    ]);
    $registration = Registration::create([
        'registration_number' => 'REG-PRODI-TEST-01',
        'user_id' => $applicant->id,
        'period_id' => $period->id,
        'category_id' => $catPenelitian->id,
        'status' => 'diajukan',
    ]);

    // Form edit pendaftaran memuat atribut data-category-ids & data-has-whitelist
    $this->actingAs($admin)->get(route('admin.registrations.edit', $registration))
        ->assertOk()
        ->assertSee('data-has-whitelist=', false)
        ->assertSee('data-category-ids="'.$catPenelitian->id.'"', false);

    // Mengubah pendaftaran ke Teknologi Pangan pada Magang/PKL Non-Hukum ditolak karena belum terhubung di pivot
    $payload = [
        'name' => 'Peserta Teknologi Pangan',
        'email' => $applicant->email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UGM',
        'study_program' => $tekPangan->name,
        'study_program_id' => $tekPangan->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ];

    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), $payload)
        ->assertSessionHasErrors('study_program_id');

    // Sekarang hubungkan Teknologi Pangan ke Magang/PKL Non-Hukum lewat update kategori -> pembaruan berhasil!
    $allowedIds = array_merge($catNonHukum->studyPrograms()->pluck('study_programs.id')->all(), [$tekPangan->id]);
    $this->actingAs($admin)->put(route('admin.categories.update', $catNonHukum), [
        'name' => $catNonHukum->name,
        'description' => $catNonHukum->description,
        'has_abstract' => '0',
        'is_active' => '1',
        'sort_order' => $catNonHukum->sort_order,
        'has_study_program_selector' => '1',
        'study_program_ids' => $allowedIds,
    ])->assertRedirect(route('admin.categories.index'));

    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), $payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $registration->refresh();
    expect($registration->practiceDetail?->study_program_id)->toBe($tekPangan->id);

    // Form edit pendaftaran juga memuat data-category-ids terbaru yang mencakup kedua kategori
    $expectedCategoryIds = collect([$catNonHukum->id, $catPenelitian->id])->sort()->implode(',');
    $this->actingAs($admin)->get(route('admin.registrations.edit', $registration))
        ->assertOk()
        ->assertSee('Teknologi Pangan')
        ->assertSee('data-category-ids="'.$expectedCategoryIds.'"', false);

    // Kategori khusus dengan whitelist hanya memperbolehkan prodi terhubung
    $customCat = SubmissionCategory::create([
        'name' => 'Magang Riset Khusus',
        'slug' => 'magang-riset-khusus',
        'description' => 'Uji whitelist kategori kustom',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 10,
    ]);
    $customCat->studyPrograms()->sync([$tekPangan->id]);
    $manajemen = StudyProgram::where('name', 'Manajemen')->where('kategori', 'NON_HUKUM')->first();

    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), array_merge($payload, [
        'category_id' => $customCat->id,
        'study_program' => $manajemen->name,
        'study_program_id' => $manajemen->id,
    ]))->assertSessionHasErrors('study_program_id');
});
