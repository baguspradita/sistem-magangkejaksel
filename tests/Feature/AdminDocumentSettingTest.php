<?php

use App\Models\DocumentType;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest is redirected to login when accessing document settings', function () {
    $this->get('/admin/documents')->assertRedirect('/login');
});

test('pemohon cannot access document settings', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $this->actingAs($pemohon)
        ->get('/admin/documents')
        ->assertForbidden();
});

test('admin can view document settings index with category matrix', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.documents.index'));

    $response->assertOk()
        ->assertSee('Matriks Persyaratan Dokumen per Kategori')
        ->assertSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('KRS Semester 5')
        ->assertSee('Simpan Pengaturan Dokumen')
        ->assertSee('Kelola Manajemen Berkas')
        ->assertDontSee('Tampilkan Dokumen Nonaktif');
});

test('document settings matrix hides inactive documents by default and reveals them via show_inactive toggle while preserving summary counts', function () {
    $admin = User::where('role', 'admin')->first();
    $category = SubmissionCategory::firstOrFail();

    $inactiveDoc = DocumentType::create([
        'name' => 'Surat Pengantar Arsip Nonaktif',
        'slug' => 'surat-pengantar-arsip-nonaktif',
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 2048,
        'is_active' => false,
    ]);

    $inactiveDoc->categories()->attach($category->id, ['is_required' => true]);

    $expectedTotalRequirements = DB::table('category_documents')->count();
    $expectedRequiredCount = DB::table('category_documents')->where('is_required', true)->count();

    // Default: dokumen nonaktif tidak muncul di matriks, tetapi summary card tetap akurat
    $defaultResponse = $this->actingAs($admin)->get(route('admin.documents.index'));
    $defaultResponse->assertOk()
        ->assertSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('KRS Semester 5')
        ->assertDontSee('Surat Pengantar Arsip Nonaktif')
        ->assertSee('Tampilkan Dokumen Nonaktif (1)')
        ->assertViewHas('totalTypes', 3)
        ->assertViewHas('activeTypes', 2)
        ->assertViewHas('inactiveTypes', 1)
        ->assertViewHas('totalRequirements', $expectedTotalRequirements)
        ->assertViewHas('requiredCount', $expectedRequiredCount);

    // ?show_inactive=1 menampilkan dokumen aktif & nonaktif serta tombol sembunyikan
    $archiveResponse = $this->actingAs($admin)->get(route('admin.documents.index', ['show_inactive' => 1]));
    $archiveResponse->assertOk()
        ->assertSee('Dokumen Persyaratan (PDF Gabungan)')
        ->assertSee('KRS Semester 5')
        ->assertSee('Surat Pengantar Arsip Nonaktif')
        ->assertSee('Sembunyikan Dokumen Nonaktif')
        ->assertViewHas('showInactive', true);

    // Menyimpan pengaturan dokumen aktif tidak menghapus relasi historis dokumen nonaktif yang tersembunyi
    $activeDoc = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $this->actingAs($admin)
        ->post(route('admin.documents.requirements.update'), [
            'matrix' => [
                $activeDoc->id => [
                    $category->id => 'optional',
                ],
            ],
        ])
        ->assertRedirect(route('admin.documents.index'));

    $this->assertDatabaseHas('category_documents', [
        'document_type_id' => $inactiveDoc->id,
        'category_id' => $category->id,
        'is_required' => 1,
    ]);

    // Menyimpan saat show_inactive=1 tetap mempertahankan tampilan arsip nonaktif melalui session
    $this->actingAs($admin)
        ->post(route('admin.documents.requirements.update'), [
            'show_inactive' => '1',
            'matrix' => [
                $inactiveDoc->id => [
                    $category->id => 'optional',
                ],
            ],
        ])
        ->assertRedirect(route('admin.documents.index'))
        ->assertSessionHas('admin.documents.filters', ['show_inactive' => true]);

    $this->actingAs($admin)->get(route('admin.documents.index'))
        ->assertOk()
        ->assertSee('Surat Pengantar Arsip Nonaktif')
        ->assertSee('Sembunyikan Dokumen Nonaktif');

    $this->assertDatabaseHas('category_documents', [
        'document_type_id' => $inactiveDoc->id,
        'category_id' => $category->id,
        'is_required' => 0,
    ]);
});

test('admin can update requirements matrix for categories', function () {
    $admin = User::where('role', 'admin')->first();
    $categories = SubmissionCategory::all();
    $doc = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();

    $cat1 = $categories[0];
    $cat2 = $categories[1];
    $cat3 = $categories[2];

    $payload = [
        'matrix' => [
            $doc->id => [
                $cat1->id => 'required', // Wajib
                $cat2->id => 'optional', // Opsional
                $cat3->id => 'none',     // Tidak Dibutuhkan
            ],
        ],
    ];

    $response = $this->actingAs($admin)->post(route('admin.documents.requirements.update'), $payload);

    $response->assertRedirect(route('admin.documents.index'))
        ->assertSessionHas('success');

    // cat1 should have is_required = 1
    $this->assertDatabaseHas('category_documents', [
        'document_type_id' => $doc->id,
        'category_id' => $cat1->id,
        'is_required' => 1,
    ]);

    // cat2 should have is_required = 0
    $this->assertDatabaseHas('category_documents', [
        'document_type_id' => $doc->id,
        'category_id' => $cat2->id,
        'is_required' => 0,
    ]);

    // cat3 should not exist
    $this->assertDatabaseMissing('category_documents', [
        'document_type_id' => $doc->id,
        'category_id' => $cat3->id,
    ]);
});
