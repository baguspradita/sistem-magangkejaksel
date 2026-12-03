<?php

use App\Models\Period;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('super admin sidebar displays the 4 semantic group headings', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

    $response = $this->actingAs($superAdmin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Utama')
        ->assertSee('Operasional Magang')
        ->assertSee('Master Data')
        ->assertSee('Sistem');
});

test('super admin sidebar displays all standardized menu labels and routes', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

    $response = $this->actingAs($superAdmin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Pendaftar & Peserta', false)
        ->assertSee('Verifikasi Berkas')
        ->assertSee('Penempatan & Rotasi', false)
        ->assertSee('Periode & Kuota', false)
        ->assertSee('Kategori Pengajuan')
        ->assertSee('Jenis Dokumen')
        ->assertSee('Aturan Persyaratan')
        ->assertSee('Jaksa Pembimbing')
        ->assertSee('Manajemen Bidang')
        ->assertSee('Pengguna Staf')
        ->assertSee(route('admin.dashboard'))
        ->assertSee(route('admin.registrations.index'))
        ->assertSee(route('admin.verifications.index'))
        ->assertSee(route('admin.placements.index'))
        ->assertSee(route('admin.periods.index'))
        ->assertSee(route('admin.categories.index'))
        ->assertSee(route('admin.document-types.index'))
        ->assertSee(route('admin.documents.index'))
        ->assertSee(route('admin.jaksa-mentors.index'))
        ->assertSee(route('admin.departments.index'))
        ->assertSee(route('admin.staff.index'))
        ->assertDontSee('<span>Laporan</span>', false)
        ->assertDontSee(route('admin.reports.index'));
});

test('regular admin sidebar hides Pengguna Staf and Sistem group while keeping operational and master data menus', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->first();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Utama')
        ->assertSee('Operasional Magang')
        ->assertSee('Master Data')
        ->assertSee('Dashboard')
        ->assertSee('Pendaftar & Peserta', false)
        ->assertSee('Verifikasi Berkas')
        ->assertSee('Penempatan & Rotasi', false)
        ->assertSee('Periode & Kuota', false)
        ->assertSee('Kategori Pengajuan')
        ->assertSee('Jenis Dokumen')
        ->assertSee('Aturan Persyaratan')
        ->assertSee('Jaksa Pembimbing')
        ->assertSee('Manajemen Bidang')
        ->assertDontSee('<span>Laporan</span>', false)
        ->assertDontSee(route('admin.reports.index'))
        ->assertDontSee('Pengguna Staf')
        ->assertDontSee(route('admin.staff.index'))
        ->assertDontSee('>Sistem</p>', false);
});

test('admin sidebar no longer displays orphan or ambiguous labels', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $content = $response->getContent();

    // The old section headings should be completely absent
    expect($content)->not->toContain('Pengaturan &amp; Konten');
    expect($content)->not->toContain('Pengaturan & Konten');
    expect($content)->not->toContain('Manajemen Pendaftaran');

    // Inside the sidebar navigation links, old labels shouldn't be visible menu items
    expect($content)->not->toContain('<span>Manajemen Berkas</span>');
    expect($content)->not->toContain('<span>Manajemen Staf</span>');
    expect($content)->not->toContain('<span>Penempatan Mahasiswa</span>');
});

test('admin sidebar displays pending verification badge and placement badge', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $category = SubmissionCategory::first();
    $period = Period::first();

    Registration::create([
        'user_id' => $pemohon->id,
        'category_id' => $category->id,
        'period_id' => $period->id,
        'registration_number' => 'REG-TEST-VERIF',
        'full_name' => 'Peserta Verifikasi',
        'institution_name' => 'Universitas Gadjah Mada',
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    Registration::create([
        'user_id' => $pemohon->id,
        'category_id' => $category->id,
        'period_id' => $period->id,
        'registration_number' => 'REG-TEST-PLACE',
        'full_name' => 'Peserta Siap Penempatan',
        'institution_name' => 'Universitas Indonesia',
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSee('Verifikasi Berkas');
    $response->assertSee('Penempatan & Rotasi', false);
});

test('admin sidebar applies active styling to currently active route', function () {
    $admin = User::where('role', 'admin')->first();

    $dashboardResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
    $dashboardResponse->assertOk()
        ->assertSee('bg-[#0F3E2C] text-white shadow-xs font-semibold', false);

    $docTypesResponse = $this->actingAs($admin)->get(route('admin.document-types.index'));
    $docTypesResponse->assertOk()
        ->assertSee('bg-[#0F3E2C] text-white shadow-xs font-semibold', false);
});

test('admin sidebar placement badge excludes approved non-magang registrations', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $period = Period::firstOrFail();

    Registration::create([
        'user_id' => $pemohon->id,
        'category_id' => $penelitian->id,
        'period_id' => null,
        'registration_number' => 'REG-SIDEBAR-RISET-01',
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);

    $placementsUrl = route('admin.placements.index');
    $extractPlacementNavText = static function (string $html) use ($placementsUrl): string {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);
        $links = $xpath->query("//aside[@id='admin-sidebar']//a[@href='{$placementsUrl}']");
        expect($links)->not->toBeFalse()->and($links->length)->toBe(1);

        return preg_replace('/\s+/', ' ', trim((string) $links->item(0)->textContent)) ?? '';
    };

    $onlyNonMagangResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
    $onlyNonMagangResponse->assertOk();
    expect($extractPlacementNavText($onlyNonMagangResponse->getContent()))
        ->toBe('Penempatan & Rotasi Penempatan Jaksa');

    Registration::create([
        'user_id' => $pemohon->id,
        'category_id' => $magangHukum->id,
        'period_id' => $period->id,
        'registration_number' => 'REG-SIDEBAR-MAGANG-01',
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);

    $withMagangResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
    $withMagangResponse->assertOk();
    expect($extractPlacementNavText($withMagangResponse->getContent()))
        ->toBe('Penempatan & Rotasi Penempatan Jaksa 1');
});
