<?php

use App\Models\DocumentType;
use App\Models\Period;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest is redirected to login when accessing admin dashboard', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/login');
});

test('pemohon cannot access admin dashboard', function () {
    $pemohon = User::factory()->create([
        'role' => 'pemohon',
        'is_active' => true,
    ]);

    $this->actingAs($pemohon)
        ->get('/admin')
        ->assertForbidden();
});

test('inactive admin user is forbidden from accessing admin dashboard', function () {
    $inactiveAdmin = User::factory()->create([
        'role' => 'admin',
        'is_active' => false,
    ]);

    $this->actingAs($inactiveAdmin)
        ->get('/admin')
        ->assertForbidden();
});

test('admin can access admin dashboard with 200 ok', function () {
    $admin = User::where('role', 'admin')->first();
    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Dashboard Utama')
        ->assertSee('Kejaksaan Negeri')
        ->assertSee('Kabupaten Sleman')
        ->assertSee('Verifikasi Berkas')
        ->assertSee('Penempatan Jaksa')
        ->assertSee('Periode & Kuota', false);
});

test('admin sidebar does not contain landing assets link and landing-assets route returns 404', function () {
    $admin = User::where('role', 'admin')->first();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertDontSee('Aset Landing Page');

    $this->actingAs($admin)
        ->get('/admin/landing-assets')
        ->assertNotFound();
});

test('button component renders variants and sizes properly', function () {
    $defaultBtn = Blade::render('<x-ui.button variant="default">Simpan</x-ui.button>');
    expect($defaultBtn)
        ->toContain('bg-[#0F3E2C]')
        ->toContain('Simpan');

    $destructiveBtn = Blade::render('<x-ui.button variant="destructive" size="sm">Hapus</x-ui.button>');
    expect($destructiveBtn)
        ->toContain('bg-rose-600')
        ->toContain('h-8')
        ->toContain('Hapus');

    $linkBtn = Blade::render('<x-ui.button as="a" href="/admin" variant="outline">Kembali</x-ui.button>');
    expect($linkBtn)
        ->toContain('<a href="/admin"')
        ->toContain('border-slate-200');
});

test('badge component renders all variants properly', function () {
    $successBadge = Blade::render('<x-ui.badge variant="success">Sah</x-ui.badge>');
    expect($successBadge)
        ->toContain('bg-slate-50')
        ->toContain('text-emerald-800')
        ->toContain('Sah');

    $warningBadge = Blade::render('<x-ui.badge variant="warning">Perlu Perbaikan</x-ui.badge>');
    expect($warningBadge)
        ->toContain('bg-slate-50')
        ->toContain('text-amber-800');

    $destructiveBadge = Blade::render('<x-ui.badge variant="destructive">Ditolak</x-ui.badge>');
    expect($destructiveBadge)
        ->toContain('bg-slate-50')
        ->toContain('text-rose-800');

    $infoBadge = Blade::render('<x-ui.badge variant="info">Aktif</x-ui.badge>');
    expect($infoBadge)
        ->toContain('bg-slate-50')
        ->toContain('text-slate-700');
});

test('card family components render clean shadcn container and typography', function () {
    $cardHtml = Blade::render(
        '<x-ui.card>'.
            '<x-ui.card-header>'.
                '<x-ui.card-title>Statistik Magang</x-ui.card-title>'.
                '<x-ui.card-description>Ringkasan kuota berjalan</x-ui.card-description>'.
            '</x-ui.card-header>'.
            '<x-ui.card-content>Konten Utama</x-ui.card-content>'.
            '<x-ui.card-footer>Footer Kartu</x-ui.card-footer>'.
        '</x-ui.card>'
    );

    expect($cardHtml)
        ->toContain('border-slate-200/90')
        ->toContain('Statistik Magang')
        ->toContain('Ringkasan kuota berjalan')
        ->toContain('Konten Utama')
        ->toContain('Footer Kartu');
});

test('form controls render properly with focus rings and error states', function () {
    $inputHtml = Blade::render('<x-ui.input id="test-nip" name="nip" placeholder="NIP Jaksa" />');
    expect($inputHtml)
        ->toContain('name="nip"')
        ->toContain('placeholder="NIP Jaksa"')
        ->toContain('focus-visible:ring-2');

    $labelHtml = Blade::render('<x-ui.label for="test-nip" :required="true">NIP Jaksa</x-ui.label>');
    expect($labelHtml)
        ->toContain('NIP Jaksa')
        ->toContain('text-rose-500');

    $selectHtml = Blade::render('<x-ui.select name="role"><option value="admin">Admin</option></x-ui.select>');
    expect($selectHtml)
        ->toContain('name="role"')
        ->toContain('Admin');

    $textareaHtml = Blade::render('<x-ui.textarea name="catatan">Catatan resmi</x-ui.textarea>');
    expect($textareaHtml)
        ->toContain('name="catatan"')
        ->toContain('Catatan resmi');
});

test('table family components render data grid', function () {
    $tableHtml = Blade::render(
        '<x-ui.table>'.
            '<x-ui.table-header>'.
                '<x-ui.table-row>'.
                    '<x-ui.table-head>Nama</x-ui.table-head>'.
                '</x-ui.table-row>'.
            '</x-ui.table-header>'.
            '<x-ui.table-body>'.
                '<x-ui.table-row>'.
                    '<x-ui.table-cell>Jaksa A</x-ui.table-cell>'.
                '</x-ui.table-row>'.
            '</x-ui.table-body>'.
        '</x-ui.table>'
    );

    expect($tableHtml)
        ->toContain('<table')
        ->toContain('Nama')
        ->toContain('Jaksa A');
});

test('dialog and modal components render accessible modal markup', function () {
    $dialogHtml = Blade::render(
        '<x-ui.dialog id="modal-test" title="Modal Judul" description="Deskripsi modal">'.
            '<p>Isi Modal</p>'.
        '</x-ui.dialog>'
    );

    expect($dialogHtml)
        ->toContain('id="modal-test"')
        ->toContain('Modal Judul')
        ->toContain('Deskripsi modal')
        ->toContain('Isi Modal')
        ->toContain('dialog-backdrop');
});

test('icon component renders lucide svg icons', function () {
    $shieldIcon = Blade::render('<x-ui.icon name="shield" class="h-5 w-5" />');
    expect($shieldIcon)
        ->toContain('<svg')
        ->toContain('h-5 w-5');

    $dashboardIcon = Blade::render('<x-ui.icon name="dashboard" />');
    expect($dashboardIcon)
        ->toContain('<svg')
        ->toContain('rect width="7"');
});

test('navbar does not render global search filter', function () {
    $admin = User::where('role', 'admin')->first();

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertDontSee('id="navbar-search-input"', false);
});

test('navbar notifications dropdown is not rendered while json endpoint returns waiting registrations', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first() ?? User::factory()->create(['role' => 'pemohon']);
    $period = Period::first();
    $category = SubmissionCategory::first();
    $docTypes = DocumentType::take(2)->get();
    $docType1 = $docTypes[0];
    $docType2 = $docTypes->count() > 1 ? $docTypes[1] : $docTypes[0];

    Registration::query()->delete();

    // Saat kosong, navbar tidak me-render dropdown/badge notifikasi dan endpoint mengembalikan 0 item
    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertDontSee('notification-menu-root')
        ->assertDontSee('id="notification-badge"', false);

    $this->actingAs($admin)->getJson(route('admin.notifications.index'))
        ->assertOk()
        ->assertJson([
            'count' => 0,
            'items' => [],
        ]);

    // 1. Berkas diajukan: HARUS memicu notifikasi dengan status_label 'Diajukan'
    $regDiajukan = Registration::create([
        'registration_number' => 'REG-NOTIF-01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    // 2. Berkas perlu_perbaikan tapi pemohon BELUM upload ulang (dokumen masih ditolak): TIDAK boleh memicu notifikasi
    $regBelumReupload = Registration::create([
        'registration_number' => 'REG-NOTIF-02',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'perlu_perbaikan',
        'submitted_at' => now()->subMinute(),
    ]);
    RegistrationDocument::create([
        'registration_id' => $regBelumReupload->id,
        'document_type_id' => $docType1->id,
        'file_path' => 'documents/rejected.pdf',
        'original_name' => 'rejected.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
    ]);

    // Berkas perlu_perbaikan dengan dokumen baru sebagian diupload (masih ada 1 ditolak): TIDAK boleh memicu notifikasi
    $regParsialReupload = Registration::create([
        'registration_number' => 'REG-NOTIF-02B',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'perlu_perbaikan',
        'submitted_at' => now()->subMinutes(2),
    ]);
    RegistrationDocument::create([
        'registration_id' => $regParsialReupload->id,
        'document_type_id' => $docType1->id,
        'file_path' => 'documents/pending_part.pdf',
        'original_name' => 'pending_part.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);
    RegistrationDocument::create([
        'registration_id' => $regParsialReupload->id,
        'document_type_id' => $docType2->id,
        'file_path' => 'documents/still_rejected.pdf',
        'original_name' => 'still_rejected.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
    ]);

    // Pada tahap ini, hanya 1 berkas (REG-NOTIF-01) yang memicu notifikasi
    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertDontSee('notification-menu-root')
        ->assertDontSee('id="notification-badge"', false);

    $this->actingAs($admin)->getJson(route('admin.notifications.index'))
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonFragment([
            'registration_number' => 'REG-NOTIF-01',
            'status' => 'diajukan',
            'status_label' => 'Diajukan',
            'url' => route('admin.verifications.show', $regDiajukan),
        ])
        ->assertJsonMissing(['registration_number' => 'REG-NOTIF-02'])
        ->assertJsonMissing(['registration_number' => 'REG-NOTIF-02B']);

    // 3. Berkas perlu_perbaikan dan pemohon SUDAH upload ulang seluruh dokumen revisi
    // (punya dokumen status 'pending' dan tidak ada lagi dokumen 'ditolak'): HARUS memicu notifikasi dengan status_label 'Upload Ulang'
    $regSudahReupload = Registration::create([
        'registration_number' => 'REG-NOTIF-03',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'perlu_perbaikan',
        'submitted_at' => now()->subMinutes(3),
    ]);
    RegistrationDocument::create([
        'registration_id' => $regSudahReupload->id,
        'document_type_id' => $docType1->id,
        'file_path' => 'documents/reuploaded.pdf',
        'original_name' => 'reuploaded.pdf',
        'file_size_kb' => 120,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);
    RegistrationDocument::create([
        'registration_id' => $regSudahReupload->id,
        'document_type_id' => $docType2->id,
        'file_path' => 'documents/approved_earlier.pdf',
        'original_name' => 'approved_earlier.pdf',
        'file_size_kb' => 80,
        'file_extension' => 'pdf',
        'status' => 'sah',
    ]);

    // Sekarang total notifikasi menjadi 2 (REG-NOTIF-01 dan REG-NOTIF-03)
    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertDontSee('notification-menu-root')
        ->assertDontSee('id="notification-badge"', false);

    $this->actingAs($admin)->getJson(route('admin.notifications.index'))
        ->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonFragment([
            'registration_number' => 'REG-NOTIF-01',
            'status' => 'diajukan',
            'status_label' => 'Diajukan',
            'url' => route('admin.verifications.show', $regDiajukan),
        ])
        ->assertJsonFragment([
            'registration_number' => 'REG-NOTIF-03',
            'status' => 'perlu_perbaikan',
            'status_label' => 'Upload Ulang',
            'url' => route('admin.verifications.show', $regSudahReupload),
        ])
        ->assertJsonMissing(['registration_number' => 'REG-NOTIF-02'])
        ->assertJsonMissing(['registration_number' => 'REG-NOTIF-02B']);
});

test('sidebar and navbar badge counts are unified with Registration::needsAdminNotification count', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $category = SubmissionCategory::first();
    $docType = DocumentType::first();

    // 1. diajukan (included in notification and pending queue)
    $regDiajukan = Registration::create([
        'registration_number' => 'REG-SYNC-01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    // 2. perlu_perbaikan with pending re-upload (included in notification and pending queue)
    $regReupload = Registration::create([
        'registration_number' => 'REG-SYNC-02',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'perlu_perbaikan',
        'submitted_at' => now()->subMinute(),
    ]);
    RegistrationDocument::create([
        'registration_id' => $regReupload->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/reupload.pdf',
        'original_name' => 'reupload.pdf',
        'status' => 'pending',
    ]);

    // 3. perlu_perbaikan with rejected document not yet re-uploaded (EXCLUDED from notification and queue)
    $regNotYetReupload = Registration::create([
        'registration_number' => 'REG-SYNC-03',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'perlu_perbaikan',
        'submitted_at' => now()->subMinutes(2),
    ]);
    RegistrationDocument::create([
        'registration_id' => $regNotYetReupload->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/rejected.pdf',
        'original_name' => 'rejected.pdf',
        'status' => 'ditolak',
    ]);

    $expectedPendingCount = Registration::needsAdminNotification()->count();
    expect($expectedPendingCount)->toBe(2);

    $response = $this->actingAs($admin)->get('/admin');
    $response->assertOk();

    // Admin navbar does NOT render notification dropdown or notification badge
    $response->assertDontSee('notification-menu-root');
    $response->assertDontSee('id="notification-badge"', false);

    // Sidebar badge renders unified count
    $response->assertSee('Verifikasi Berkas');
    expect($response->getContent())->toContain((string) $expectedPendingCount);

    // View composers provide expected behavior
    $sidebarHtml = view('admin.layouts.sidebar')->render();
    $navbarHtml = view('admin.layouts.navbar')->render();
    expect($sidebarHtml)->toContain((string) $expectedPendingCount);
    expect($navbarHtml)->not->toContain('notification-menu-root');
    expect($navbarHtml)->not->toContain('id="notification-badge"');
});

test('admin layout and print views include kejaksaan favicon', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::firstOrFail();
    $faviconTag = '<link rel="icon" type="image/png" href="'.asset('assets/logo.png').'">';

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee($faviconTag, false);

    $this->actingAs($admin)
        ->get(route('admin.periods.export', $period))
        ->assertOk()
        ->assertSee($faviconTag, false);

    $this->actingAs($admin)
        ->get(route('admin.reports.print'))
        ->assertOk()
        ->assertSee($faviconTag, false);
});

test('admin layout includes accessible skip-link, sidebar drawer controls, and localized footer without dead script overrides', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $response = $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('href="#main-content"', false)
        ->assertSee('id="main-content"', false)
        ->assertSee('flex-1 min-w-0 flex flex-col lg:pl-64', false)
        ->assertSee('aria-controls="admin-sidebar"', false)
        ->assertSee('aria-label="Tutup menu"', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee('Hak cipta dilindungi.')
        ->assertDontSee('All rights reserved.')
        ->assertDontSee('toggleNotificationMenu')
        ->assertDontSee('window.openDialog')
        ->assertDontSee('window.closeDialog');

    $content = $response->getContent();
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($content);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);
    $backdrop = $xpath->query("//*[@id='sidebar-backdrop']")->item(0);

    expect($backdrop)->not->toBeNull()
        ->and($backdrop?->hasAttribute('onclick'))->toBeFalse();
});
