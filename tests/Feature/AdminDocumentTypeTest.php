<?php

use App\Models\DocumentType;
use App\Models\Period;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\SubmissionCategory;
use App\Models\User;
use Database\Seeders\DocumentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest is redirected to login when accessing master documents', function () {
    $this->get('/admin/document-types')->assertRedirect('/login');
});

test('pemohon cannot access master documents', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $this->actingAs($pemohon)
        ->get('/admin/document-types')
        ->assertForbidden();
});

test('admin can view master document index with summary cards and action links', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.document-types.index'));

    $response->assertOk()
        ->assertSee('Manajemen Berkas Persyaratan')
        ->assertSee('Tambah Jenis Dokumen')
        ->assertSee('Aturan Persyaratan')
        ->assertSee('Total Jenis Dokumen')
        ->assertSee('Dokumen Aktif')
        ->assertSee('Dokumen Nonaktif')
        ->assertSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('KRS Semester 5');
});

test('admin can view create document type form', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.document-types.create'));

    $response->assertOk()
        ->assertSee('Tambah Berkas Persyaratan')
        ->assertSee('Informasi Utama Dokumen')
        ->assertSee('Ketentuan & Validasi Berkas', false)
        ->assertSee('Batas Ukuran Maksimal (Kilobyte)')
        ->assertSee('Menulis 1 item per baris akan otomatis ditampilkan sebagai daftar (list) di Landing Page.');
});

test('admin can store new document type', function () {
    $admin = User::where('role', 'admin')->first();

    $payload = [
        'name' => 'Surat Bebas Narkoba',
        'slug' => 'surat-bebas-narkoba',
        'description' => 'Surat keterangan bebas narkoba resmi dari BNN atau RS Pemerintah.',
        'allowed_extensions' => 'pdf,jpg',
        'max_size_kb' => 3072,
        'is_active' => '1',
    ];

    $response = $this->actingAs($admin)->post(route('admin.document-types.store'), $payload);

    $response->assertRedirect(route('admin.document-types.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('document_types', [
        'name' => 'Surat Bebas Narkoba',
        'slug' => 'surat-bebas-narkoba',
        'max_size_kb' => 3072,
        'allowed_extensions' => 'pdf,jpg',
        'is_active' => 1,
    ]);
});

test('admin can store new document type using multi-select array payload', function () {
    $admin = User::where('role', 'admin')->first();

    $payload = [
        'name' => 'Portofolio Desain Grafis',
        'allowed_extensions' => ['pdf', 'png', 'jpg'],
        'max_size_kb' => 5120,
        'is_active' => '1',
    ];

    $response = $this->actingAs($admin)->post(route('admin.document-types.store'), $payload);

    $response->assertRedirect(route('admin.document-types.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('document_types', [
        'name' => 'Portofolio Desain Grafis',
        'slug' => 'portofolio-desain-grafis',
        'allowed_extensions' => 'pdf,png,jpg',
        'max_size_kb' => 5120,
    ]);
});

test('document type store requires name and enforces validation rules', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->post(route('admin.document-types.store'), [
        'name' => '',
        'allowed_extensions' => '',
        'max_size_kb' => 50, // Below min 100
    ]);

    $response->assertSessionHasErrors(['name', 'allowed_extensions', 'max_size_kb']);
});

test('admin can view edit document type form', function () {
    $admin = User::where('role', 'admin')->first();
    $doc = DocumentType::first();

    $response = $this->actingAs($admin)->get(route('admin.document-types.edit', $doc));

    $response->assertOk()
        ->assertSee("Edit Berkas: {$doc->name}")
        ->assertSee($doc->allowed_extensions);
});

test('admin can update existing document type', function () {
    $admin = User::where('role', 'admin')->first();
    $doc = DocumentType::first();

    $payload = [
        'name' => 'Surat Rekomendasi Terkini',
        'slug' => $doc->slug,
        'description' => 'Deskripsi terbaru surat rekomendasi.',
        'allowed_extensions' => 'pdf,png',
        'max_size_kb' => 4096,
        'is_active' => '1',
    ];

    $response = $this->actingAs($admin)->put(route('admin.document-types.update', $doc), $payload);

    $response->assertRedirect(route('admin.document-types.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('document_types', [
        'id' => $doc->id,
        'name' => 'Surat Rekomendasi Terkini',
        'max_size_kb' => 4096,
        'allowed_extensions' => 'pdf,png',
    ]);
});

test('admin can toggle document type active status', function () {
    $admin = User::where('role', 'admin')->first();
    $doc = DocumentType::first();
    $initial = $doc->is_active;

    $response = $this->actingAs($admin)->post(route('admin.document-types.toggle-status', $doc));

    $response->assertRedirect();
    expect($doc->fresh()->is_active)->toBe(! $initial);
});

test('document type with uploaded registrations cannot be deleted', function () {
    $admin = User::where('role', 'admin')->first();
    $doc = DocumentType::first();
    $reg = Registration::create([
        'registration_number' => 'REG-DOC-TEST',
        'user_id' => User::where('role', 'pemohon')->first()->id,
        'period_id' => Period::first()->id,
        'category_id' => SubmissionCategory::first()->id,
        'status' => 'draft',
    ]);

    RegistrationDocument::create([
        'registration_id' => $reg->id,
        'document_type_id' => $doc->id,
        'file_path' => 'documents/test.pdf',
        'original_name' => 'test.pdf',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->delete(route('admin.document-types.destroy', $doc));

    $response->assertRedirect(route('admin.document-types.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('document_types', ['id' => $doc->id]);
});

test('document type without registrations can be deleted', function () {
    $admin = User::where('role', 'admin')->first();

    $newDoc = DocumentType::create([
        'name' => 'Dokumen Sementara Bebas',
        'slug' => 'dokumen-sementara-bebas',
        'max_size_kb' => 2048,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)->delete(route('admin.document-types.destroy', $newDoc));

    $response->assertRedirect(route('admin.document-types.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('document_types', ['id' => $newDoc->id]);
});

test('admin can filter document types by search query', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.document-types.index', ['q' => 'Gabungan']));

    $response->assertOk()
        ->assertSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertDontSee('KRS Semester 5');
});

test('document types index defaults to active only and supports inactive and all status filters with accurate counts', function () {
    $admin = User::where('role', 'admin')->first();

    DocumentType::create([
        'name' => 'Dokumen Arsip Lama Nonaktif',
        'slug' => 'dokumen-arsip-lama-nonaktif',
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 2048,
        'is_active' => false,
    ]);

    // Default (tanpa parameter status) hanya menampilkan dokumen aktif
    $defaultResponse = $this->actingAs($admin)->get(route('admin.document-types.index'));
    $defaultResponse->assertOk()
        ->assertSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('KRS Semester 5')
        ->assertDontSee('Dokumen Arsip Lama Nonaktif')
        ->assertSee('Nonaktif (Arsip)')
        ->assertViewHas('status', 'active')
        ->assertViewHas('totalTypes', 3)
        ->assertViewHas('activeTypes', 2)
        ->assertViewHas('inactiveTypes', 1);

    // Parameter status kosong atau tidak dikenal tetap fallback ke active
    $this->actingAs($admin)->get(route('admin.document-types.index', ['status' => '']))
        ->assertOk()
        ->assertSee('KRS Semester 5')
        ->assertDontSee('Dokumen Arsip Lama Nonaktif')
        ->assertViewHas('status', 'active');

    $this->actingAs($admin)->get(route('admin.document-types.index', ['status' => 'invalid-status']))
        ->assertOk()
        ->assertSee('KRS Semester 5')
        ->assertDontSee('Dokumen Arsip Lama Nonaktif')
        ->assertViewHas('status', 'active');

    // Pencarian default tidak memunculkan dokumen nonaktif
    $this->actingAs($admin)->get(route('admin.document-types.index', ['q' => 'Arsip Lama']))
        ->assertOk()
        ->assertDontSee('Dokumen Arsip Lama Nonaktif');

    // ?status=inactive hanya menampilkan dokumen nonaktif (arsip)
    $inactiveResponse = $this->actingAs($admin)->get(route('admin.document-types.index', ['status' => 'inactive']));
    $inactiveResponse->assertOk()
        ->assertSee('Dokumen Arsip Lama Nonaktif')
        ->assertDontSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertDontSee('KRS Semester 5')
        ->assertViewHas('status', 'inactive');

    // Pencarian tetap bekerja di tab nonaktif
    $this->actingAs($admin)->get(route('admin.document-types.index', ['status' => 'inactive', 'q' => 'Arsip Lama']))
        ->assertOk()
        ->assertSee('Dokumen Arsip Lama Nonaktif');

    // ?status=all menampilkan dokumen aktif maupun nonaktif
    $allResponse = $this->actingAs($admin)->get(route('admin.document-types.index', ['status' => 'all']));
    $allResponse->assertOk()
        ->assertSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('KRS Semester 5')
        ->assertSee('Dokumen Arsip Lama Nonaktif')
        ->assertViewHas('status', 'all');
});

test('document type enforces max 2000 characters on description and parses descriptionItems cleanly', function () {
    $admin = User::where('role', 'admin')->first();
    $doc = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.document-types.update', $doc), [
            'name' => $doc->name,
            'description' => str_repeat('a', 2001),
            'allowed_extensions' => ['pdf'],
            'max_size_kb' => $doc->max_size_kb,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('description');

    $multiLineDoc = DocumentType::create([
        'name' => 'Dokumen Uji Multi Baris',
        'slug' => 'dokumen-uji-multi-baris',
        'description' => "- Baris Pertama\r\n* Baris Kedua\n• Baris Ketiga\n1. Baris Keempat\n2) 1.5 MB minimal\n   \n-\t\n",
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 2048,
        'is_active' => true,
    ]);

    expect($multiLineDoc->descriptionItems())->toBe([
        'Baris Pertama',
        'Baris Kedua',
        'Baris Ketiga',
        'Baris Keempat',
        '1.5 MB minimal',
    ]);
});

test('admin can save multi-line description via master document types and see list rendered on landing page', function () {
    $admin = User::where('role', 'admin')->first();
    $penelitianCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.document-types.store'), [
            'name' => 'Berkas Tambahan Khusus',
            'description' => "Surat Rekomendasi Pembimbing\nBukti Kepesertaan BPJS\nPakta Integritas Bermeterai",
            'allowed_extensions' => ['pdf'],
            'max_size_kb' => 2048,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.document-types.index'));

    $createdDoc = DocumentType::where('slug', 'berkas-tambahan-khusus')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.documents.requirements.update'), [
            'matrix' => [
                $createdDoc->id => [
                    $penelitianCat->id => 'optional',
                ],
            ],
        ])
        ->assertRedirect(route('admin.documents.index'));

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('Berkas Tambahan Khusus')
        ->toMatch('/<details class="cat-doc-details">\s*<summary>Lihat rincian berkas<\/summary>\s*<ul class="cat-doc-points">\s*<li>Surat Rekomendasi Pembimbing<\/li>\s*<li>Bukti Kepesertaan BPJS<\/li>\s*<li>Pakta Integritas Bermeterai<\/li>\s*<\/ul>\s*<\/details>/s');
});

test('document type seeder updates legacy paragraph description without overwriting custom admin text', function () {
    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docPersyaratan->update([
        'description' => 'Gabungkan seluruh berkas persyaratan (seperti surat pengantar kampus/sekolah, CV) menjadi 1 file PDF.',
    ]);

    $this->seed(DocumentTypeSeeder::class);

    expect($docPersyaratan->fresh()->descriptionItems())->toBe([
        'Surat Pengantar dari Kampus / Sekolah',
        'Daftar Riwayat Hidup (CV)',
        'Kartu Identitas (KTP / KTM / Kartu Pelajar)',
        'Transkrip Nilai Sementara (khusus Magang / PKL)',
        'Proposal Penelitian (khusus Penelitian)',
    ]);

    $docPersyaratan->update([
        'description' => "Custom Item 1\nCustom Item 2",
    ]);

    $this->seed(DocumentTypeSeeder::class);

    expect($docPersyaratan->fresh()->descriptionItems())->toBe([
        'Custom Item 1',
        'Custom Item 2',
    ]);
});

test('document type validation rejects non-integer max_size_kb instead of casting to zero and renders form guards', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.document-types.store'), [
            'name' => 'Dokumen Non Integer',
            'allowed_extensions' => ['pdf'],
            'max_size_kb' => 'abc',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'max_size_kb' => 'Ukuran maksimal berkas harus berupa angka KB.',
        ]);

    $this->actingAs($admin)
        ->post(route('admin.document-types.store'), [
            'name' => 'Dokumen Desimal',
            'allowed_extensions' => ['pdf'],
            'max_size_kb' => '1024.5',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('max_size_kb');

    $this->actingAs($admin)
        ->post(route('admin.document-types.store'), [
            'name' => 'Dokumen Fallback Ukuran Default',
            'allowed_extensions' => ['pdf'],
            'max_size_kb' => '',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.document-types.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('document_types', [
        'slug' => 'dokumen-fallback-ukuran-default',
        'max_size_kb' => 2048,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.document-types.create'))
        ->assertOk()
        ->assertSee('maxlength="255"', false)
        ->assertSee('maxlength="2000"', false)
        ->assertSee('data-input-guard="integer"', false)
        ->assertSee('step="1"', false)
        ->assertSee('inputmode="numeric"', false)
        ->assertSee('id="ext-validation-error"', false);
});
