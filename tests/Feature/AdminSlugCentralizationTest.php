<?php

use App\Models\DocumentType;
use App\Models\Period;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->first();
});

test('create and edit forms for categories, periods, and document types do not contain name="slug"', function () {
    $category = SubmissionCategory::first();
    $period = Period::first();
    $docType = DocumentType::first();

    // 1. Categories
    $this->actingAs($this->admin)
        ->get(route('admin.categories.create'))
        ->assertOk()
        ->assertDontSee('name="slug"', false);

    $this->actingAs($this->admin)
        ->get(route('admin.categories.edit', $category))
        ->assertOk()
        ->assertDontSee('name="slug"', false);

    // 2. Periods (hanya form edit yang tersedia)
    $this->actingAs($this->admin)
        ->get(route('admin.periods.edit', $period))
        ->assertOk()
        ->assertDontSee('name="slug"', false);

    // 3. Document Types
    $this->actingAs($this->admin)
        ->get(route('admin.document-types.create'))
        ->assertOk()
        ->assertDontSee('name="slug"', false);

    $this->actingAs($this->admin)
        ->get(route('admin.document-types.edit', $docType))
        ->assertOk()
        ->assertDontSee('name="slug"', false);
});

test('storing categories auto-generates unique slugs and handles duplicate names with suffix', function () {
    // 1. First record
    $response1 = $this->actingAs($this->admin)->post(route('admin.categories.store'), [
        'name' => 'Program Merdeka Belajar',
        'description' => 'Batch 1',
    ]);
    $response1->assertRedirect(route('admin.categories.index'));

    $cat1 = SubmissionCategory::where('name', 'Program Merdeka Belajar')->first();
    expect($cat1->slug)->toBe('program-merdeka-belajar');

    // 2. Duplicate name -> suffix -1
    $response2 = $this->actingAs($this->admin)->post(route('admin.categories.store'), [
        'name' => 'Program Merdeka Belajar',
        'description' => 'Batch 2 duplicate name',
    ]);
    $response2->assertRedirect(route('admin.categories.index'));

    $cat2 = SubmissionCategory::where('slug', 'program-merdeka-belajar-1')->first();
    expect($cat2)->not->toBeNull()
        ->and($cat2->name)->toBe('Program Merdeka Belajar');

    // 3. Duplicate name again -> suffix -2 (even if client attempts to send a slug)
    $response3 = $this->actingAs($this->admin)->post(route('admin.categories.store'), [
        'name' => 'Program Merdeka Belajar',
        'slug' => 'manual-slug-injection',
        'description' => 'Batch 3 duplicate name with ignored slug',
    ]);
    $response3->assertRedirect(route('admin.categories.index'));

    $cat3 = SubmissionCategory::where('slug', 'program-merdeka-belajar-2')->first();
    expect($cat3)->not->toBeNull()
        ->and($cat3->name)->toBe('Program Merdeka Belajar');
});

test('storing document types auto-generates unique slugs and handles duplicate names with suffix', function () {
    // 1. First doc type
    $response1 = $this->actingAs($this->admin)->post(route('admin.document-types.store'), [
        'name' => 'Surat Pengalaman Organisasi',
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 2048,
        'is_active' => '1',
    ]);
    $response1->assertRedirect(route('admin.document-types.index'));

    $doc1 = DocumentType::where('name', 'Surat Pengalaman Organisasi')->first();
    expect($doc1->slug)->toBe('surat-pengalaman-organisasi');

    // 2. Duplicate name -> suffix -1
    $response2 = $this->actingAs($this->admin)->post(route('admin.document-types.store'), [
        'name' => 'Surat Pengalaman Organisasi',
        'allowed_extensions' => 'pdf,jpg',
        'max_size_kb' => 2048,
        'is_active' => '1',
    ]);
    $response2->assertRedirect(route('admin.document-types.index'));

    $doc2 = DocumentType::where('slug', 'surat-pengalaman-organisasi-1')->first();
    expect($doc2)->not->toBeNull();

    // 3. Duplicate name again -> suffix -2
    $response3 = $this->actingAs($this->admin)->post(route('admin.document-types.store'), [
        'name' => 'Surat Pengalaman Organisasi',
        'allowed_extensions' => 'pdf,png',
        'max_size_kb' => 2048,
        'is_active' => '1',
    ]);
    $response3->assertRedirect(route('admin.document-types.index'));

    $doc3 = DocumentType::where('slug', 'surat-pengalaman-organisasi-2')->first();
    expect($doc3)->not->toBeNull();
});

test('Period::generateUniqueSlug auto-generates unique slugs and handles duplicate names with suffix', function () {
    $now = now();
    $baseAttributes = [
        'registration_start_at' => $now->copy()->addDays(1)->format('Y-m-d H:i:s'),
        'registration_end_at' => $now->copy()->addDays(10)->format('Y-m-d H:i:s'),
        'internship_start_date' => $now->copy()->addDays(15)->toDateString(),
        'internship_end_date' => $now->copy()->addDays(45)->toDateString(),
        'is_active' => true,
    ];

    // 1. First record
    expect(Period::generateUniqueSlug('Gelombang Magang Sentral'))->toBe('gelombang-magang-sentral');

    $p1 = Period::create(array_merge($baseAttributes, [
        'name' => 'Gelombang Magang Sentral',
    ]));
    expect($p1->slug)->toBe('gelombang-magang-sentral');

    // 2. Duplicate name -> suffix -1
    expect(Period::generateUniqueSlug('Gelombang Magang Sentral'))->toBe('gelombang-magang-sentral-1');

    $p2 = Period::create(array_merge($baseAttributes, [
        'name' => 'Gelombang Magang Sentral',
    ]));
    expect($p2->slug)->toBe('gelombang-magang-sentral-1');

    // 3. Duplicate name again -> suffix -2
    expect(Period::generateUniqueSlug('Gelombang Magang Sentral'))->toBe('gelombang-magang-sentral-2');

    $p3 = Period::create(array_merge($baseAttributes, [
        'name' => 'Gelombang Magang Sentral',
    ]));
    expect($p3->slug)->toBe('gelombang-magang-sentral-2');

    // 4. Ignore self id preserves original slug
    expect(Period::generateUniqueSlug('Gelombang Magang Sentral', $p1->id))->toBe('gelombang-magang-sentral');
});

test('updating category name preserves existing slug', function () {
    $category = SubmissionCategory::where('slug', 'magang-hukum')->first();
    expect($category)->not->toBeNull();
    $originalSlug = $category->slug;

    $response = $this->actingAs($this->admin)->put(route('admin.categories.update', $category), [
        'name' => 'Magang & PKL Kejaksaan Sleman Diperbarui',
        'description' => 'Deskripsi baru',
        'has_abstract' => '0',
        'is_active' => '1',
        'sort_order' => 1,
    ]);

    $response->assertRedirect(route('admin.categories.index'));

    $category->refresh();
    expect($category->name)->toBe('Magang & PKL Kejaksaan Sleman Diperbarui')
        ->and($category->slug)->toBe($originalSlug);
});

test('updating document type name preserves existing slug', function () {
    $docType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->first();
    expect($docType)->not->toBeNull();
    $originalSlug = $docType->slug;

    $response = $this->actingAs($this->admin)->put(route('admin.document-types.update', $docType), [
        'name' => 'Dokumen Persyaratan (PDF Gabungan) Diperbarui',
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 10240,
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('admin.document-types.index'));

    $docType->refresh();
    expect($docType->name)->toBe('Dokumen Persyaratan (PDF Gabungan) Diperbarui')
        ->and($docType->slug)->toBe($originalSlug);
});

test('updating period name preserves existing slug', function () {
    $period = Period::first();
    $originalSlug = $period->slug;

    $response = $this->actingAs($this->admin)->put(route('admin.periods.update', $period), [
        'name' => 'Gelombang 1 - Semester Gasal Sleman Updated',
        'registration_start_at' => '2026-11-01 00:00:00',
        'registration_end_at' => '2026-11-30 23:59:59',
        'internship_start_date' => '2026-12-01',
        'internship_end_date' => '2027-04-30',
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('admin.periods.index'));

    $period->refresh();
    expect($period->name)->toBe('Gelombang 1 - Semester Gasal Sleman Updated')
        ->and($period->slug)->toBe($originalSlug);
});

test('GeneratesUniqueSlug trait falls back to item and handles collisions when source is non-alphanumeric', function () {
    $cat1 = SubmissionCategory::create([
        'name' => '###',
    ]);
    expect($cat1->slug)->toBe('item');

    $cat2 = SubmissionCategory::create([
        'name' => '???',
    ]);
    expect($cat2->slug)->toBe('item-1');

    $cat3 = SubmissionCategory::create([
        'name' => '',
    ]);
    expect($cat3->slug)->toBe('item-2');
});

test('admin web UI views hide all visible slug displays while preserving data-slug attributes for JS', function () {
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $period = Period::first();
    $docType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->first();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->first();

    expect($docType)->not->toBeNull()
        ->and($docKrs)->not->toBeNull();

    // 1. Kategori Pengajuan index
    $this->actingAs($this->admin)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('Nama Kategori')
        ->assertSee($catHukum->name)
        ->assertDontSee('Nama Kategori & Slug')
        ->assertDontSee($catHukum->slug)
        ->assertDontSee($catNonHukum->slug);

    // 2. Periode & Kuota index
    $this->actingAs($this->admin)
        ->get(route('admin.periods.index'))
        ->assertOk()
        ->assertSee($period->name)
        ->assertDontSee($period->slug);

    // 3. Matriks Dokumen Persyaratan
    $this->actingAs($this->admin)
        ->get(route('admin.documents.index'))
        ->assertOk()
        ->assertSee($catHukum->name)
        ->assertDontSee('('.$catHukum->slug.')')
        ->assertDontSee('('.$catNonHukum->slug.')');

    // 4. Master Jenis Dokumen index & form
    $this->actingAs($this->admin)
        ->get(route('admin.document-types.index'))
        ->assertOk()
        ->assertSee('Nama Dokumen')
        ->assertSee($docType->name)
        ->assertSee($docKrs->name)
        ->assertDontSee('Nama Dokumen & Slug')
        ->assertDontSee($docType->slug)
        ->assertDontSee($docKrs->slug);

    $this->actingAs($this->admin)
        ->get(route('admin.document-types.create'))
        ->assertOk()
        ->assertDontSee('slug/identifier');

    // 5. Program Studi & Jurusan form
    $this->actingAs($this->admin)
        ->get(route('admin.study-programs.create'))
        ->assertOk()
        ->assertSee('prodi terhubung')
        ->assertDontSee($catHukum->slug)
        ->assertDontSee($catNonHukum->slug);

    // 6. Data attributes untuk JS di Periods form dan Registrations form tetap terjaga
    $this->actingAs($this->admin)
        ->get(route('admin.periods.edit', Period::first()))
        ->assertOk()
        ->assertSee('data-category-slug="'.$catHukum->slug.'"', false);

    $pemohon = User::where('role', 'pemohon')->first();
    $registration = Registration::create([
        'registration_number' => 'REG-SLUG-TEST-01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.registrations.edit', $registration))
        ->assertOk()
        ->assertSee('data-slug="'.$catHukum->slug.'"', false)
        ->assertSee('data-category-slugs="', false);
});
