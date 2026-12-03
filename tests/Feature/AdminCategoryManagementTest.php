<?php

use App\Models\Period;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest is redirected to login when accessing category pages', function () {
    $this->get('/admin/categories')->assertRedirect('/login');
    $this->get('/admin/categories/create')->assertRedirect('/login');
});

test('pemohon cannot access category management', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $this->actingAs($pemohon)
        ->get('/admin/categories')
        ->assertForbidden();
});

test('admin can view categories index list with stats and prodi badges', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.categories.index'));

    $response->assertOk()
        ->assertSee('Kategori Pengajuan')
        ->assertSee('Magang Hukum')
        ->assertSee('Magang/PKL Non-Hukum & SMA/SMK')
        ->assertSee('Penelitian')
        ->assertSee('Penerangan & Penyuluhan Hukum (Penkum / Luhkum)')
        ->assertSee('Pendampingan Pengadilan Semu')
        ->assertSee('Wajib Abstrak')
        ->assertSee('Tidak Wajib')
        ->assertSee('Tambah Kategori');
});

test('admin can view create category page with master study programs', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.categories.create'));

    $response->assertOk()
        ->assertSee('Tambah Kategori Baru')
        ->assertSee('Ilmu Hukum')
        ->assertSee('Manajemen')
        ->assertSee('Simpan Kategori');
});

test('admin can store new category with auto-generated slug and sync whitelist prodi', function () {
    $admin = User::where('role', 'admin')->first();
    $prodiA = StudyProgram::where('name', 'Ilmu Hukum')->first();
    $prodiB = StudyProgram::where('kategori', 'NON_HUKUM')->where('name', 'Manajemen')->first();

    $response = $this->actingAs($admin)->post(route('admin.categories.store'), [
        'name' => 'Magang Mandiri Kampus Merdeka',
        'slug' => '', // should auto-generate
        'description' => 'Program khusus mahasiswa kemitraan mandiri',
        'has_abstract' => '1',
        'is_active' => '1',
        'sort_order' => 5,
        'study_program_ids' => [$prodiA->id, $prodiB->id],
    ]);

    $response->assertRedirect(route('admin.categories.index'));
    $response->assertSessionHas('success');

    $category = SubmissionCategory::where('slug', 'magang-mandiri-kampus-merdeka')->first();
    expect($category)->not->toBeNull()
        ->and($category->name)->toBe('Magang Mandiri Kampus Merdeka')
        ->and($category->has_abstract)->toBeTrue()
        ->and($category->is_active)->toBeTrue()
        ->and($category->sort_order)->toBe(5)
        ->and($category->studyPrograms)->toHaveCount(2)
        ->and($category->studyPrograms->pluck('id'))->toContain($prodiA->id, $prodiB->id);
});

test('admin stores category and slug is automatically generated from name', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->post(route('admin.categories.store'), [
        'name' => 'Riset Khusus Pascasarjana',
        'slug' => 'riset-pascasarjana-s2',
        'description' => 'Penelitian tesis S2',
        'has_abstract' => '1',
        'is_active' => '1',
        'sort_order' => 6,
    ]);

    $response->assertRedirect(route('admin.categories.index'));

    $this->assertDatabaseHas('submission_categories', [
        'name' => 'Riset Khusus Pascasarjana',
        'slug' => 'riset-khusus-pascasarjana',
        'has_abstract' => true,
    ]);
});

test('admin can view edit category page with current values and prodis', function () {
    $admin = User::where('role', 'admin')->first();
    $category = SubmissionCategory::where('slug', 'penelitian')->first();

    $response = $this->actingAs($admin)->get(route('admin.categories.edit', $category));

    $response->assertOk()
        ->assertSee('Edit Kategori: '.$category->name)
        ->assertSee($category->description)
        ->assertDontSee('name="slug"', false)
        ->assertSee('Wajibkan Abstrak');
});

test('admin can update category and modify has_abstract and whitelist prodi', function () {
    $admin = User::where('role', 'admin')->first();
    $category = SubmissionCategory::where('slug', 'penelitian')->first();
    $hukumProdi = StudyProgram::where('name', 'Ilmu Hukum')->first();

    $response = $this->actingAs($admin)->put(route('admin.categories.update', $category), [
        'name' => 'Penelitian & Publikasi Ilmiah',
        'slug' => 'penelitian',
        'description' => 'Deskripsi yang diperbarui oleh admin',
        'has_abstract' => '0', // toggled to false
        'is_active' => '1',
        'sort_order' => 2,
        'study_program_ids' => [$hukumProdi->id],
    ]);

    $response->assertRedirect(route('admin.categories.index'));
    $response->assertSessionHas('success');

    $category->refresh();
    expect($category->name)->toBe('Penelitian & Publikasi Ilmiah')
        ->and($category->has_abstract)->toBeFalse()
        ->and($category->description)->toBe('Deskripsi yang diperbarui oleh admin')
        ->and($category->studyPrograms)->toHaveCount(1)
        ->and($category->studyPrograms->first()->id)->toBe($hukumProdi->id);
});

test('admin can toggle category active status via post', function () {
    $admin = User::where('role', 'admin')->first();
    $category = SubmissionCategory::where('slug', 'penelitian')->first();
    expect($category->is_active)->toBeTrue();

    // Toggle off
    $response = $this->actingAs($admin)->post(route('admin.categories.toggle-status', $category));
    $response->assertRedirect();
    $response->assertSessionHas('success');

    $category->refresh();
    expect($category->is_active)->toBeFalse();

    // Toggle back on
    $response = $this->actingAs($admin)->post(route('admin.categories.toggle-status', $category));
    $response->assertRedirect();

    $category->refresh();
    expect($category->is_active)->toBeTrue();
});

test('admin cannot delete category if registration exists', function () {
    $admin = User::where('role', 'admin')->first();
    $category = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();

    // Buat data registration yang terkait dengan kategori ini
    Registration::create([
        'registration_number' => 'REG-DELETE-TEST-001',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'draft',
        'motivation' => 'Uji pencegahan hapus kategori dengan data',
    ]);

    $response = $this->actingAs($admin)->delete(route('admin.categories.destroy', $category));

    $response->assertRedirect(route('admin.categories.index'));
    $response->assertSessionHas('error');

    $this->assertDatabaseHas('submission_categories', [
        'id' => $category->id,
        'slug' => 'magang-hukum',
    ]);
});

test('admin can delete category if no registration exists', function () {
    $admin = User::where('role', 'admin')->first();

    $category = SubmissionCategory::create([
        'name' => 'Kategori Sementara Untuk Dihapus',
        'slug' => 'kategori-sementara',
        'description' => 'Akan segera dihapus',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 99,
    ]);

    $prodi = StudyProgram::first();
    $category->studyPrograms()->attach($prodi->id);

    $response = $this->actingAs($admin)->delete(route('admin.categories.destroy', $category));

    $response->assertRedirect(route('admin.categories.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('submission_categories', [
        'id' => $category->id,
    ]);
    $this->assertDatabaseMissing('category_study_programs', [
        'category_id' => $category->id,
    ]);
});

test('category request validation enforces required name and valid prodi', function () {
    $admin = User::where('role', 'admin')->first();

    // 1. Missing name
    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => '',
        ])
        ->assertSessionHasErrors(['name']);

    // 2. Invalid study program id
    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Kategori Valid',
            'study_program_ids' => [999999],
        ])
        ->assertSessionHasErrors(['study_program_ids.0']);
});

test('category index renders clickable prodi links and edit form groups prodis by kategori cleanly', function () {
    $admin = User::where('role', 'admin')->first();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->first();

    $categoriesResponse = $this->actingAs($admin)->get(route('admin.categories.index'))
        ->assertOk()
        ->assertDontSee(route('admin.study-programs.filter'), false)
        ->assertDontSee('name="category_id" value="'.$catHukum->id.'"', false)
        ->assertSee(route('admin.study-programs.edit', $prodiHukum), false);

    expect($categoriesResponse->getContent())
        ->not->toMatch('/Lihat\s+\d+\s+Prodi\s+Terhubung/i');

    $this->actingAs($admin)->get(route('admin.categories.edit', $catHukum))
        ->assertOk()
        ->assertSee('Rumpun Hukum (S1)')
        ->assertSee('Non-Hukum (D3 - S1)')
        ->assertSee('Jurusan SMA / SMK')
        ->assertSee('Pilih Sesuai Rekomendasi')
        ->assertSee('Pilih Semua Kelompok');

    // Update dengan mengosongkan semua checkbox pada form edit -> seluruh prodi ter-detach
    $this->actingAs($admin)->put(route('admin.categories.update', $catHukum), [
        'name' => $catHukum->name,
        'description' => $catHukum->description,
        'has_abstract' => '0',
        'is_active' => '1',
        'sort_order' => $catHukum->sort_order,
        'has_study_program_selector' => '1',
    ])->assertRedirect(route('admin.categories.index'));

    expect($catHukum->fresh()->studyPrograms)->toHaveCount(0);
    expect($prodiHukum->fresh()->categories()->where('submission_categories.id', $catHukum->id)->exists())->toBeFalse();
});

test('create and edit category forms do not display sort_order input', function () {
    $admin = User::where('role', 'admin')->first();
    $category = SubmissionCategory::first();

    $this->actingAs($admin)
        ->get(route('admin.categories.create'))
        ->assertOk()
        ->assertDontSee('id="sort_order"', false)
        ->assertDontSee('name="sort_order"', false)
        ->assertDontSee('Urutan Tampil')
        ->assertSee('Tentukan nama kategori dan deskripsi singkat.')
        ->assertDontSee('Tentukan nama kategori, urutan tampil, dan deskripsi singkat.');

    $this->actingAs($admin)
        ->get(route('admin.categories.edit', $category))
        ->assertOk()
        ->assertDontSee('id="sort_order"', false)
        ->assertDontSee('name="sort_order"', false)
        ->assertDontSee('Urutan Tampil')
        ->assertSee('Tentukan nama kategori dan deskripsi singkat.')
        ->assertDontSee('Tentukan nama kategori, urutan tampil, dan deskripsi singkat.');
});

test('admin can store category without sort_order and index displays newest categories first', function () {
    $admin = User::where('role', 'admin')->first();

    $firstResponse = $this->actingAs($admin)->post(route('admin.categories.store'), [
        'name' => 'Magang Khusus Kejaksaan',
        'description' => 'Kategori baru tanpa input urutan tampil',
        'has_abstract' => '0',
        'is_active' => '1',
    ]);

    $firstResponse->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('submission_categories', [
        'name' => 'Magang Khusus Kejaksaan',
        'slug' => 'magang-khusus-kejaksaan',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 0,
    ]);

    $secondResponse = $this->actingAs($admin)->post(route('admin.categories.store'), [
        'name' => 'Riset Kriminalitas Siber',
        'description' => 'Program riset terbaru bidang teknologi informasi',
        'has_abstract' => '1',
        'is_active' => '1',
    ]);

    $secondResponse->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('submission_categories', [
        'name' => 'Riset Kriminalitas Siber',
        'slug' => 'riset-kriminalitas-siber',
        'has_abstract' => true,
        'is_active' => true,
        'sort_order' => 0,
    ]);

    $indexResponse = $this->actingAs($admin)->get(route('admin.categories.index'));

    $indexResponse->assertOk()
        ->assertSeeInOrder([
            'Riset Kriminalitas Siber',
            'Magang Khusus Kejaksaan',
            'Pendampingan Pengadilan Semu',
            'Magang Hukum',
        ]);

    expect($indexResponse->getContent())
        ->toMatch('/<th[^>]*>\s*No\s*<\/th>/')
        ->not->toMatch('/<th[^>]*>\s*Urutan\s*<\/th>/')
        ->toMatch('/<td[^>]*>\s*1\s*<\/td>.*?Riset Kriminalitas Siber.*?<td[^>]*>\s*2\s*<\/td>.*?Magang Khusus Kejaksaan/s');

    expect($indexResponse->viewData('categories')->pluck('slug')->take(2)->all())
        ->toBe(['riset-kriminalitas-siber', 'magang-khusus-kejaksaan']);
});

test('category create and edit forms render required document items repeater and seeded items', function () {
    $admin = User::where('role', 'admin')->first();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.categories.create'))
        ->assertOk()
        ->assertSee('Rincian Isi Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('name="required_document_items[]"', false)
        ->assertSee('+ Tambah Berkas');

    $this->actingAs($admin)
        ->get(route('admin.categories.edit', $magangHukum))
        ->assertOk()
        ->assertSee('Rincian Isi Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('+ Tambah Berkas')
        ->assertSee('Surat Pengantar dari Kampus')
        ->assertSee('Transkrip Nilai Sementara');
});

test('admin can store and update required_document_items with sanitization and max 255 validation', function () {
    $admin = User::where('role', 'admin')->first();

    // Store dengan spasi berlebih & baris kosong -> tersanitasi bersih
    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Studi Banding Hukum',
            'description' => 'Kategori studi banding.',
            'required_document_items' => [
                '  Surat Permohonan Resmi  ',
                '',
                '   ',
                "\tDaftar Delegasi Peserta\n",
            ],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    $created = SubmissionCategory::where('slug', 'studi-banding-hukum')->firstOrFail();
    expect($created->required_document_items)->toBe([
        'Surat Permohonan Resmi',
        'Daftar Delegasi Peserta',
    ])->and($created->requiredDocumentItems())->toBe([
        'Surat Permohonan Resmi',
        'Daftar Delegasi Peserta',
    ]);

    // Validasi max:255 menolak item > 255 karakter
    $this->actingAs($admin)
        ->from(route('admin.categories.edit', $created))
        ->put(route('admin.categories.update', $created), [
            'name' => $created->name,
            'description' => $created->description,
            'required_document_items' => [str_repeat('a', 256)],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.edit', $created))
        ->assertSessionHasErrors('required_document_items.0');

    // Update dengan 255 karakter persis berhasil & tersanitasi
    $exact255 = str_repeat('x', 255);
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $created), [
            'name' => $created->name,
            'description' => $created->description,
            'required_document_items' => ['  ', $exact255, '  Surat Tugas  '],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    expect($created->fresh()->required_document_items)->toBe([
        $exact255,
        'Surat Tugas',
    ]);

    // Update dengan semua baris kosong -> tersimpan null
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $created), [
            'name' => $created->name,
            'description' => $created->description,
            'required_document_items' => ['', '   '],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'));

    expect($created->fresh()->required_document_items)->toBeNull()
        ->and($created->fresh()->requiredDocumentItems())->toBe([]);
});

test('category seeder populates default required_document_items only when null and preserves admin edits', function () {
    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    expect($penelitian->requiredDocumentItems())->toBe([
        'Surat Pengantar / Izin Penelitian dari Kampus',
        'Daftar Riwayat Hidup (CV)',
        'Kartu Identitas (KTP / KTM)',
        'Proposal Penelitian',
    ]);

    $penelitian->update(['required_document_items' => ['Surat Izin Khusus Bakesbangpol']]);
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangHukum->update(['required_document_items' => null]);

    $this->seed(CategorySeeder::class);

    expect($penelitian->fresh()->required_document_items)->toBe(['Surat Izin Khusus Bakesbangpol'])
        ->and($magangHukum->fresh()->required_document_items)->toBe([
            'Surat Pengantar dari Kampus',
            'Daftar Riwayat Hidup (CV)',
            'Kartu Identitas (KTP / KTM)',
            'Transkrip Nilai Sementara',
        ]);
});

test('category validation rejects non-integer sort_order and update preserves existing sort_order and is_active when omitted', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Kategori Sort Tidak Valid',
            'sort_order' => 'abc',
        ])
        ->assertSessionHasErrors([
            'sort_order' => 'Urutan tampil harus berupa angka.',
        ]);

    $category = SubmissionCategory::create([
        'name' => 'Kategori Urutan Khusus',
        'slug' => 'kategori-urutan-khusus',
        'description' => 'Deskripsi awal',
        'has_abstract' => false,
        'is_active' => false,
        'sort_order' => 7,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.categories.update', $category), [
            'name' => 'Kategori Urutan Khusus',
            'description' => 'Deskripsi baru',
            'sort_order' => '12.5',
        ])
        ->assertSessionHasErrors([
            'sort_order' => 'Urutan tampil harus berupa angka.',
        ]);

    // Update tanpa mengirim sort_order dan is_active tidak boleh menimpa nilai DB ke 0 / true
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $category), [
            'name' => 'Kategori Urutan Diperbarui',
            'description' => 'Deskripsi diperbarui tanpa mengubah urutan maupun status aktif',
            'has_abstract' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHasNoErrors();

    $category->refresh();
    expect($category->name)->toBe('Kategori Urutan Diperbarui')
        ->and($category->has_abstract)->toBeTrue()
        ->and($category->is_active)->toBeFalse()
        ->and($category->sort_order)->toBe(7);
});
