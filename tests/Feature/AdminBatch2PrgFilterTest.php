<?php

use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DocumentSettingController;
use App\Http\Controllers\Admin\DocumentTypeController;
use App\Http\Controllers\Admin\PeriodHistoryController;
use App\Http\Controllers\Admin\StaffUserController;
use App\Http\Controllers\Admin\StudyProgramController;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\Period;
use App\Models\PeriodHistory;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

/*
|--------------------------------------------------------------------------
| 1. DEPARTMENTS PRG
|--------------------------------------------------------------------------
*/

test('departments uses PRG POST filter, clean redirect, clean pagination, and reset', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    Department::create([
        'slug' => 'bidang-sembunyi-xyz',
        'name' => 'Bidang Unik Sembunyi XYZ',
        'abbreviation' => 'BUSX',
        'is_active' => true,
        'sort_order' => 99,
    ]);

    for ($i = 1; $i <= 12; $i++) {
        Department::create([
            'slug' => 'bidang-prg-'.$i,
            'name' => 'Bidang PRG Rahasia '.$i,
            'abbreviation' => 'BPRG'.$i,
            'is_active' => true,
            'sort_order' => 100 + $i,
        ]);
    }

    $page = $this->actingAs($admin)->get(route('admin.departments.index'));
    $page->assertOk();
    expect($page->getContent())->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $this->actingAs($admin)
        ->post(route('admin.departments.filter'), [
            'q' => 'Bidang PRG Rahasia',
            'is_active' => 'active',
        ])
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas(DepartmentController::FILTER_SESSION_KEY, [
            'q' => 'Bidang PRG Rahasia',
            'is_active' => 'active',
        ]);

    $filtered = $this->actingAs($admin)->get(route('admin.departments.index'));
    $filtered->assertOk()
        ->assertSee('Bidang PRG Rahasia 12')
        ->assertDontSee('Bidang Unik Sembunyi XYZ');

    expect($filtered->getContent())->not->toContain('Bidang+PRG+Rahasia')
        ->and($filtered->getContent())->not->toContain('is_active=active');

    $this->actingAs($admin)
        ->post(route('admin.departments.filter.reset'))
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionMissing(DepartmentController::FILTER_SESSION_KEY);
});

/*
|--------------------------------------------------------------------------
| 2. STUDY PROGRAMS & CATEGORIES CROSS-LINK PRG
|--------------------------------------------------------------------------
*/

test('study programs and category cross-link use PRG POST filters without GET query leaks', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $page = $this->actingAs($admin)->get(route('admin.study-programs.index'));
    $page->assertOk();
    expect($page->getContent())->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $categoriesPage = $this->actingAs($admin)->get(route('admin.categories.index'));
    $categoriesPage->assertOk();
    expect($categoriesPage->getContent())
        ->not->toContain(route('admin.study-programs.filter'))
        ->not->toContain('study-programs?category_id=')
        ->not->toMatch('/Lihat\s+\d+\s+Prodi\s+Terhubung/i');

    $this->actingAs($admin)
        ->post(route('admin.study-programs.filter'), [
            'category_id' => (string) $catHukum->id,
            'q' => 'Ilmu',
        ])
        ->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionHas(StudyProgramController::FILTER_SESSION_KEY, [
            'kategori' => '',
            'category_id' => (string) $catHukum->id,
            'q' => 'Ilmu',
        ]);

    $this->actingAs($admin)
        ->post(route('admin.study-programs.filter'), [
            'switch_kategori' => StudyProgram::KATEGORI_HUKUM,
        ])
        ->assertSessionHas(StudyProgramController::FILTER_SESSION_KEY, [
            'kategori' => StudyProgram::KATEGORI_HUKUM,
            'category_id' => (string) $catHukum->id,
            'q' => 'Ilmu',
        ]);

    $this->actingAs($admin)
        ->post(route('admin.study-programs.filter'), [
            'clear_category' => '1',
        ])
        ->assertSessionHas(StudyProgramController::FILTER_SESSION_KEY, [
            'kategori' => StudyProgram::KATEGORI_HUKUM,
            'category_id' => '',
            'q' => 'Ilmu',
        ]);

    $filtered = $this->actingAs($admin)->get(route('admin.study-programs.index'));
    $filtered->assertOk()->assertSee('Ilmu Hukum');

    $this->actingAs($admin)
        ->post(route('admin.study-programs.filter.reset'))
        ->assertRedirect(route('admin.study-programs.index'))
        ->assertSessionMissing(StudyProgramController::FILTER_SESSION_KEY);
});

/*
|--------------------------------------------------------------------------
| 3. DOCUMENT TYPES PRG
|--------------------------------------------------------------------------
*/

test('document types uses PRG POST filter, status tab switching, clean pagination, and reset', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    for ($i = 1; $i <= 12; $i++) {
        DocumentType::create([
            'name' => 'Dokumen Rahasia Arsip '.$i,
            'slug' => 'dokumen-rahasia-arsip-'.$i,
            'allowed_extensions' => 'pdf',
            'max_size_kb' => 1024,
            'is_active' => false,
        ]);
    }

    $page = $this->actingAs($admin)->get(route('admin.document-types.index'));
    $page->assertOk();
    expect($page->getContent())->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $this->actingAs($admin)
        ->post(route('admin.document-types.filter'), [
            'status' => 'inactive',
            'q' => 'Dokumen Rahasia Arsip',
        ])
        ->assertRedirect(route('admin.document-types.index'))
        ->assertSessionHas(DocumentTypeController::FILTER_SESSION_KEY, [
            'status' => 'inactive',
            'q' => 'Dokumen Rahasia Arsip',
        ]);

    $filtered = $this->actingAs($admin)->get(route('admin.document-types.index'));
    $filtered->assertOk()
        ->assertSee('Dokumen Rahasia Arsip 1')
        ->assertDontSee('Dokumen Persyaratan (PDF Gabungan)');

    expect($filtered->getContent())->not->toContain('Dokumen+Rahasia+Arsip')
        ->and($filtered->getContent())->not->toContain('status=inactive');

    $this->actingAs($admin)
        ->post(route('admin.document-types.filter'), [
            'switch_status' => 'all',
        ])
        ->assertSessionHas(DocumentTypeController::FILTER_SESSION_KEY, [
            'status' => 'all',
            'q' => 'Dokumen Rahasia Arsip',
        ]);

    $this->actingAs($admin)
        ->post(route('admin.document-types.filter.reset'))
        ->assertRedirect(route('admin.document-types.index'))
        ->assertSessionMissing(DocumentTypeController::FILTER_SESSION_KEY);
});

/*
|--------------------------------------------------------------------------
| 4. PERIOD HISTORIES PRG
|--------------------------------------------------------------------------
*/

test('period histories uses PRG POST filter, clean pagination, and reset', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();

    for ($i = 1; $i <= 14; $i++) {
        PeriodHistory::create([
            'period_id' => $period->id,
            'label' => 'Siklus PRG Rahasia '.$i,
            'name' => $period->name,
            'slug' => $period->slug,
            'registration_start_at' => $period->registration_start_at,
            'registration_end_at' => $period->registration_end_at,
            'internship_start_date' => $period->internship_start_date,
            'internship_end_date' => $period->internship_end_date,
            'kuota_hukum' => 25,
            'kuota_non_hukum_sma' => 25,
            'filled_hukum' => 1,
            'filled_non_hukum_sma' => 1,
            'total_registrations' => 2,
            'started_at' => now()->subMonths(6),
            'reset_at' => now()->subDays($i),
            'reset_by' => $admin->id,
        ]);
    }

    $page = $this->actingAs($admin)->get(route('admin.period-histories.index'));
    $page->assertOk();
    expect($page->getContent())->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $this->actingAs($admin)
        ->post(route('admin.period-histories.filter'), [
            'period_id' => (string) $period->id,
            'q' => 'Siklus PRG Rahasia',
        ])
        ->assertRedirect(route('admin.period-histories.index'))
        ->assertSessionHas(PeriodHistoryController::FILTER_SESSION_KEY, [
            'period_id' => (string) $period->id,
            'q' => 'Siklus PRG Rahasia',
        ]);

    $filtered = $this->actingAs($admin)->get(route('admin.period-histories.index'));
    $filtered->assertOk()->assertSee('Siklus PRG Rahasia 1');

    expect($filtered->getContent())->not->toContain('Siklus+PRG+Rahasia')
        ->and($filtered->getContent())->not->toContain('period_id='.$period->id);

    $this->actingAs($admin)
        ->post(route('admin.period-histories.filter.reset'))
        ->assertRedirect(route('admin.period-histories.index'))
        ->assertSessionMissing(PeriodHistoryController::FILTER_SESSION_KEY);
});

/*
|--------------------------------------------------------------------------
| 5. DOCUMENTS MATRIX PRG
|--------------------------------------------------------------------------
*/

test('documents matrix toggles inactive documents via POST PRG without GET query string', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $inactiveDoc = DocumentType::create([
        'name' => 'Dokumen Matrix Nonaktif PRG',
        'slug' => 'dokumen-matrix-nonaktif-prg',
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 1024,
        'is_active' => false,
    ]);

    $defaultPage = $this->actingAs($admin)->get(route('admin.documents.index'));
    $defaultPage->assertOk()
        ->assertDontSee($inactiveDoc->name)
        ->assertSee(route('admin.documents.filter'), false);
    expect($defaultPage->getContent())
        ->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i')
        ->not->toContain('documents?show_inactive=1');

    $this->actingAs($admin)
        ->post(route('admin.documents.filter'), ['show_inactive' => '1'])
        ->assertRedirect(route('admin.documents.index'))
        ->assertSessionHas(DocumentSettingController::FILTER_SESSION_KEY, [
            'show_inactive' => true,
        ]);

    $this->actingAs($admin)->get(route('admin.documents.index'))
        ->assertOk()
        ->assertSee($inactiveDoc->name)
        ->assertSee('Sembunyikan Dokumen Nonaktif');

    $this->actingAs($admin)
        ->post(route('admin.documents.filter'), ['show_inactive' => '0'])
        ->assertRedirect(route('admin.documents.index'))
        ->assertSessionHas(DocumentSettingController::FILTER_SESSION_KEY, [
            'show_inactive' => false,
        ]);
});

/*
|--------------------------------------------------------------------------
| 6. STAFF PRG & RBAC
|--------------------------------------------------------------------------
*/

test('staff filter stores search in session with clean redirect, pagination, and enforces super_admin RBAC', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->firstOrFail();
    $regularAdmin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $pemohon = User::where('role', User::ROLE_PEMOHON)->firstOrFail();

    for ($i = 1; $i <= 14; $i++) {
        User::factory()->create([
            'name' => 'Staf PRG '.$i,
            'email' => 'staf.prg.'.$i.'@kejaksaan.go.id',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    $this->actingAs($regularAdmin)
        ->post(route('admin.staff.filter'), ['search' => 'Staf PRG'])
        ->assertForbidden();

    $this->actingAs($pemohon)
        ->post(route('admin.departments.filter'), ['q' => 'x'])
        ->assertForbidden();

    $this->actingAs($superAdmin)
        ->post(route('admin.staff.filter'), ['search' => '  Staf PRG  '])
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas(StaffUserController::FILTER_SESSION_KEY, ['search' => 'Staf PRG']);

    $filtered = $this->actingAs($superAdmin)->get(route('admin.staff.index'));
    $filtered->assertOk()->assertSee('Staf PRG 14');
    expect($filtered->getContent())->not->toContain('search=Staf');

    $this->actingAs($superAdmin)
        ->post(route('admin.staff.filter.reset'))
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionMissing(StaffUserController::FILTER_SESSION_KEY);
});
