<?php

use App\Http\Controllers\Admin\ReportController;
use App\Models\Department;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest and non-admin pemohon are forbidden from accessing department management routes', function () {
    $department = Department::first();

    // Guest redirected to login
    $this->get(route('admin.departments.index'))->assertRedirect('/login');
    $this->post(route('admin.departments.store'), [])->assertRedirect('/login');
    $this->put(route('admin.departments.update', $department), [])->assertRedirect('/login');
    $this->patch(route('admin.departments.toggle-status', $department))->assertRedirect('/login');
    $this->delete(route('admin.departments.destroy', $department))->assertRedirect('/login');

    // Pemohon receives 403 Forbidden
    $pemohon = User::where('role', 'pemohon')->first();
    $this->actingAs($pemohon)->get(route('admin.departments.index'))->assertForbidden();
    $this->actingAs($pemohon)->post(route('admin.departments.store'), ['name' => 'Bidang Baru', 'abbreviation' => 'BRU'])->assertForbidden();
    $this->actingAs($pemohon)->put(route('admin.departments.update', $department), ['name' => 'Ubah', 'abbreviation' => 'UBH'])->assertForbidden();
    $this->actingAs($pemohon)->patch(route('admin.departments.toggle-status', $department))->assertForbidden();
    $this->actingAs($pemohon)->delete(route('admin.departments.destroy', $department))->assertForbidden();
});

test('department seeder seeds all 6 official kejaksaan departments idempotently and model helpers work', function () {
    $this->seed(DepartmentSeeder::class);

    expect(Department::count())->toBe(6);

    $expected = [
        'pidum' => ['Tindak Pidana Umum', 'PIDUM', 1],
        'pidsus' => ['Tindak Pidana Khusus', 'PIDSUS', 2],
        'datun' => ['Perdata dan Tata Usaha Negara', 'DATUN', 3],
        'intel' => ['Intelijen', 'INTEL', 4],
        'barang-bukti' => ['Pengelolaan Barang Bukti & Barang Rampasan', 'PB3R', 5],
        'pembinaan' => ['Sub Bagian Pembinaan', 'PEMBINAAN', 6],
    ];

    foreach ($expected as $slug => [$name, $abbr, $order]) {
        $dept = Department::where('slug', $slug)->first();
        expect($dept)->not->toBeNull()
            ->and($dept->slug)->toBe($slug)
            ->and($dept->code)->toBe($slug)
            ->and($dept->name)->toBe($name)
            ->and($dept->abbreviation)->toBe($abbr)
            ->and($dept->sort_order)->toBe($order)
            ->and($dept->is_active)->toBeTrue()
            ->and($dept->display_name)->toBe("{$name} ({$abbr})");
    }

    expect(Department::activeOptionsWithFallback())->toHaveKey('barang-bukti', 'Pengelolaan Barang Bukti & Barang Rampasan');

    $noAbbr = Department::create([
        'slug' => 'tanpa-singkatan',
        'name' => 'Bidang Khusus',
        'abbreviation' => null,
        'is_active' => false,
        'sort_order' => 99,
    ]);

    expect($noAbbr->display_name)->toBe('Bidang Khusus');
    expect(Department::active()->pluck('slug')->all())->not->toContain('tanpa-singkatan');

    $noAbbr->code = 'alias-code';
    expect($noAbbr->slug)->toBe('alias-code')
        ->and($noAbbr->code)->toBe('alias-code');
});

test('admin can view department management page with bento stats, sidebar menu, and filters', function () {
    $admin = User::where('role', 'admin')->first();

    Department::create([
        'slug' => 'pengawasan',
        'name' => 'Bidang Pengawasan Internal',
        'abbreviation' => 'WAS',
        'description' => 'Audit dan pengawasan internal.',
        'is_active' => false,
        'sort_order' => 7,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.departments.index'));

    $response->assertOk()
        ->assertSee('Manajemen Bidang')
        ->assertSee('Total Bidang')
        ->assertSee('Bidang Aktif')
        ->assertSee('Bidang Nonaktif')
        ->assertSee('Peserta Sedang Magang')
        ->assertSee('Sedang aktif magang saat ini')
        ->assertSee('0 Peserta')
        ->assertDontSee('Total Penempatan / Rotasi')
        ->assertDontSee('Penempatan Peserta')
        ->assertDontSee('Total Jaksa')
        ->assertDontSee('Jumlah Jaksa')
        ->assertDontSee('id="create_sort_order"', false)
        ->assertDontSee('id="edit_sort_order"', false)
        ->assertDontSee('name="sort_order"', false)
        ->assertDontSee('data-sort-order', false)
        ->assertDontSee('Urutan tampil:')
        ->assertDontSee('id="create_code"', false)
        ->assertDontSee('id="edit_code"', false)
        ->assertDontSee('name="code"', false)
        ->assertDontSee('id="create_slug"', false)
        ->assertDontSee('id="edit_slug"', false)
        ->assertDontSee('name="slug"', false)
        ->assertDontSee('initDepartmentCodeAutoSlug')
        ->assertDontSee('>Slug<', false)
        ->assertDontSee('Slug teknis sistem')
        ->assertDontSee('barang-bukti')
        ->assertDontSee('data-slug=', false)
        ->assertSee('Cari berdasarkan nama bidang atau singkatan...')
        ->assertSeeInOrder(['create_name', 'create_abbreviation', 'create_description'], false)
        ->assertSeeInOrder(['edit_name', 'edit_abbreviation', 'edit_description'], false)
        ->assertSee('Tindak Pidana Umum')
        ->assertSee('PIDUM')
        ->assertSee('Bidang Pengawasan Internal')
        ->assertSeeInOrder([
            'Bidang Pengawasan Internal',
            'Sub Bagian Pembinaan',
            'Tindak Pidana Umum',
        ])
        ->assertSee('Singkatan Bidang')
        ->assertSee(route('admin.departments.index'));

    expect($response->getContent())
        ->toMatch('/<label[^>]*for="create_abbreviation"[^>]*>.*?Singkatan Bidang.*?\*.*?<\/label>/s')
        ->toMatch('/<input(?=[^>]*id="create_abbreviation")(?=[^>]*\brequired\b)[^>]*>/')
        ->toMatch('/<label[^>]*for="edit_abbreviation"[^>]*>.*?Singkatan Bidang.*?\*.*?<\/label>/s')
        ->toMatch('/<input(?=[^>]*id="edit_abbreviation")(?=[^>]*\brequired\b)[^>]*>/');

    expect($response->viewData('departments')->pluck('slug')->first())->toBe('pengawasan');

    $viewStats = $response->viewData('stats');
    expect($viewStats['total'])->toBe(7)
        ->and($viewStats['active'])->toBe(6)
        ->and($viewStats['inactive'])->toBe(1)
        ->and($viewStats['active_interns'])->toBe(PlacementRotation::where('status', 'active')->count())
        ->and($viewStats)->not->toHaveKey('total_rotations')
        ->and($viewStats)->not->toHaveKey('total_jaksa');

    // Search filter q by abbreviation & slug
    $searchResponse = $this->actingAs($admin)
        ->get(route('admin.departments.index', ['q' => 'PB3R']))
        ->assertOk()
        ->assertSee('Pengelolaan Barang Bukti')
        ->assertDontSee('Bidang Pengawasan Internal');
    expect($searchResponse->viewData('departments')->pluck('slug')->all())->toBe(['barang-bukti']);

    $searchBySlugResponse = $this->actingAs($admin)
        ->get(route('admin.departments.index', ['q' => 'barang-bukti']))
        ->assertOk()
        ->assertSee('Pengelolaan Barang Bukti');
    expect($searchBySlugResponse->viewData('departments')->pluck('slug')->all())->toBe(['barang-bukti']);

    // Status filter inactive
    $inactiveResponse = $this->actingAs($admin)
        ->get(route('admin.departments.index', ['is_active' => 'inactive']))
        ->assertOk()
        ->assertSee('Bidang Pengawasan Internal')
        ->assertDontSee('data-name="Tindak Pidana Umum"', false)
        ->assertDontSee('data-abbreviation="PIDUM"', false)
        ->assertDontSee('Tindak Pidana Khusus');
    expect($inactiveResponse->viewData('departments')->pluck('slug')->all())->toBe(['pengawasan']);

    // Status filter active
    $activeResponse = $this->actingAs($admin)
        ->get(route('admin.departments.index', ['is_active' => 'active']))
        ->assertOk()
        ->assertSee('data-name="Tindak Pidana Umum"', false)
        ->assertSee('data-abbreviation="PIDUM"', false)
        ->assertSee('Tindak Pidana Khusus')
        ->assertDontSee('Bidang Pengawasan Internal');
    expect($activeResponse->viewData('departments')->pluck('slug')->all())->not->toContain('pengawasan');

    // Empty table state uses colspan="7" without Slug column
    $this->actingAs($admin)
        ->get(route('admin.departments.index', ['q' => 'bidang-tidak-ditemukan-xyz']))
        ->assertOk()
        ->assertSee('Tidak ada data bidang ditemukan.')
        ->assertSee('colspan="7"', false)
        ->assertDontSee('colspan="8"', false);
});

test('department management index counts only active interns and excludes completed placement history', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $category = SubmissionCategory::first();

    $completedRegistration = Registration::create([
        'registration_number' => 'REG-DEPT-COMPLETED-001',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'selesai',
        'submitted_at' => now()->subDays(30),
    ]);

    $activeRegistration = Registration::create([
        'registration_number' => 'REG-DEPT-ACTIVE-002',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'berlangsung',
        'submitted_at' => now()->subDays(7),
    ]);

    PlacementRotation::create([
        'registration_id' => $completedRegistration->id,
        'jaksa_id' => null,
        'department' => 'pidum',
        'rotation_round' => 1,
        'start_date' => now()->subDays(21)->toDateString(),
        'end_date' => now()->subDays(7)->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);

    PlacementRotation::create([
        'registration_id' => $activeRegistration->id,
        'jaksa_id' => null,
        'department' => 'pidum',
        'rotation_round' => 1,
        'start_date' => now()->subDays(3)->toDateString(),
        'end_date' => now()->addDays(11)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $pidum = Department::where('slug', 'pidum')->first();
    expect($pidum->placementRotations()->count())->toBe(2)
        ->and($pidum->activePlacementRotations()->count())->toBe(1);

    $response = $this->actingAs($admin)->get(route('admin.departments.index'));

    $response->assertOk()
        ->assertSee('Peserta Sedang Magang')
        ->assertSee('1 Peserta Aktif')
        ->assertDontSee('2 Peserta Aktif')
        ->assertSee('0 Peserta');

    $viewStats = $response->viewData('stats');
    expect($viewStats['active_interns'])->toBe(1);

    $departments = $response->viewData('departments');
    $pidumRow = $departments->firstWhere('slug', 'pidum');
    $pidsusRow = $departments->firstWhere('slug', 'pidsus');

    expect($pidumRow)->not->toBeNull()
        ->and($pidumRow->active_placement_rotations_count)->toBe(1)
        ->and($pidsusRow)->not->toBeNull()
        ->and($pidsusRow->active_placement_rotations_count)->toBe(0);
});

test('admin can create a new department without slug or sort_order and newest department appears first', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->post(route('admin.departments.store'), [
        'name' => 'Seksi Pemulihan Aset',
        'abbreviation' => 'PAPBB',
        'description' => 'Mengelola pemulihan aset tindak pidana.',
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('departments', [
        'slug' => 'papbb',
        'name' => 'Seksi Pemulihan Aset',
        'abbreviation' => 'PAPBB',
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->post(route('admin.departments.store'), [
        'name' => 'Seksi Layanan Hukum',
        'abbreviation' => 'YANHK',
        'description' => 'Layanan informasi dan konsultasi hukum.',
        'is_active' => '1',
    ])->assertRedirect(route('admin.departments.index'));

    $indexResponse = $this->actingAs($admin)
        ->get(route('admin.departments.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'Seksi Layanan Hukum',
            'Seksi Pemulihan Aset',
            'Sub Bagian Pembinaan',
            'Tindak Pidana Umum',
        ]);

    expect($indexResponse->viewData('departments')->pluck('slug')->take(2)->all())
        ->toBe(['yanhk', 'papbb']);

    expect(Department::active()->pluck('slug')->take(2)->all())
        ->toBe(['yanhk', 'papbb']);
});

test('admin department store auto-generates and normalizes hyphenated slug from abbreviation', function () {
    $admin = User::where('role', 'admin')->first();

    // 1. Without slug, uppercase abbreviation -> lowercase slug
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Tindak Pidana Militer',
            'abbreviation' => 'PIDMIL',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('departments', [
        'slug' => 'pidmil',
        'name' => 'Tindak Pidana Militer',
        'abbreviation' => 'PIDMIL',
    ]);

    // 2. Without slug, abbreviation with spaces & mixed case -> hyphenated slug
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Seksi Pengawasan Eksternal',
            'abbreviation' => 'Seksi Pengawasan Eksternal',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('departments', [
        'slug' => 'seksi-pengawasan-eksternal',
        'name' => 'Seksi Pengawasan Eksternal',
        'abbreviation' => 'Seksi Pengawasan Eksternal',
    ]);
});

test('validation prevents duplicate abbreviation slug collision, invalid slug format, and missing required fields', function () {
    $admin = User::where('role', 'admin')->first();

    // Duplicate abbreviation generating an existing slug
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Duplikat Pidum',
            'abbreviation' => 'PIDUM',
        ])
        ->assertSessionHasErrors([
            'slug' => 'Singkatan atau slug bidang ini sudah digunakan oleh bidang lain.',
        ]);

    // Case-insensitive / slugified collision against existing slug
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Duplikat Pidum Beda Kasus',
            'abbreviation' => 'pidum',
        ])
        ->assertSessionHasErrors([
            'slug' => 'Singkatan atau slug bidang ini sudah digunakan oleh bidang lain.',
        ]);

    // Explicit invalid slug format with spaces/uppercase (defensive backend validation)
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'slug' => 'Bidang Baru',
            'name' => 'Nama Valid',
            'abbreviation' => 'BBR',
        ])
        ->assertSessionHasErrors([
            'slug' => 'Slug bidang hanya boleh berisi huruf kecil, angka, atau tanda hubung (-).',
        ]);

    // Explicit invalid slug format with underscore (must use hyphen only)
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'slug' => 'bidang_baru',
            'name' => 'Nama Valid Underscore',
            'abbreviation' => 'BVU',
        ])
        ->assertSessionHasErrors([
            'slug' => 'Slug bidang hanya boleh berisi huruf kecil, angka, atau tanda hubung (-).',
        ]);

    // Missing required fields without slug input
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => '',
            'abbreviation' => '',
        ])
        ->assertSessionHasErrors(['slug', 'name', 'abbreviation']);
});

test('validation requires abbreviation when creating or updating a department', function () {
    $admin = User::where('role', 'admin')->first();

    // Create with empty abbreviation string (without slug)
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Bidang Tanpa Singkatan',
            'abbreviation' => '',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'abbreviation' => 'Singkatan bidang wajib diisi.',
        ]);

    // Create without abbreviation key (without slug)
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Seksi Tanpa Singkatan',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'abbreviation' => 'Singkatan bidang wajib diisi.',
        ]);

    $this->assertDatabaseMissing('departments', [
        'slug' => 'bidang-tanpa-singkatan',
    ]);
    $this->assertDatabaseMissing('departments', [
        'slug' => 'seksi-tanpa-singkatan',
    ]);

    // Update with empty abbreviation, omitted abbreviation, or empty name + abbreviation (without slug)
    $department = Department::where('slug', 'pidum')->first();
    $originalAbbreviation = $department->abbreviation;

    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => 'Tindak Pidana Umum Diubah',
            'abbreviation' => '',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'abbreviation' => 'Singkatan bidang wajib diisi.',
        ]);

    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => 'Tindak Pidana Umum Diubah',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'abbreviation' => 'Singkatan bidang wajib diisi.',
        ]);

    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => '',
            'abbreviation' => '',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'name' => 'Nama lengkap bidang wajib diisi.',
            'abbreviation' => 'Singkatan bidang wajib diisi.',
        ])
        ->assertSessionDoesntHaveErrors(['slug']);

    expect($department->fresh())
        ->name->toBe('Tindak Pidana Umum')
        ->abbreviation->toBe($originalAbbreviation);
});

test('admin can update department data without slug field, sync placement rotations, and enforce unique slug except self', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $category = SubmissionCategory::first();

    $department = Department::create([
        'slug' => 'humas',
        'name' => 'Hubungan Masyarakat',
        'abbreviation' => 'HUMAS',
        'description' => 'Deskripsi awal',
        'sort_order' => 10,
        'is_active' => true,
    ]);

    $registration = Registration::create([
        'registration_number' => 'REG-DEPT-SYNC-001',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);

    $rotation = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => null,
        'department' => 'humas',
        'rotation_round' => 1,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $jaksaMentor = JaksaMentor::create([
        'nip' => '199001012020011099',
        'name' => 'Jaksa Humas, S.H.',
        'department' => 'humas',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    // Cannot update abbreviation to one whose slug collides with another department's slug
    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => 'Hubungan Masyarakat',
            'abbreviation' => 'PIDUM',
        ])
        ->assertSessionHasErrors([
            'slug' => 'Singkatan atau slug bidang ini sudah digunakan oleh bidang lain.',
        ]);

    // Can update without slug field -> slug generated automatically from abbreviation & syncs placement_rotations and jaksa_mentors
    $response = $this->actingAs($admin)->put(route('admin.departments.update', $department), [
        'name' => 'Hubungan Masyarakat & Protokol',
        'abbreviation' => 'HUMPRO',
        'description' => 'Deskripsi terbaru bidang humas.',
        'is_active' => '0',
    ]);

    $response->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    $department->refresh();
    expect($department->slug)->toBe('humpro')
        ->and($department->code)->toBe('humpro')
        ->and($department->name)->toBe('Hubungan Masyarakat & Protokol')
        ->and($department->abbreviation)->toBe('HUMPRO')
        ->and($department->description)->toBe('Deskripsi terbaru bidang humas.')
        ->and($department->sort_order)->toBe(0)
        ->and($department->is_active)->toBeFalse()
        ->and($rotation->fresh()->department)->toBe('humpro')
        ->and($jaksaMentor->fresh()->department)->toBe('humpro');

    // Can update keeping own abbreviation without triggering duplicate error
    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => 'Hubungan Masyarakat & Protokol Updated',
            'abbreviation' => 'HUMPRO',
            'description' => 'Deskripsi kedua.',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    expect($department->fresh())
        ->slug->toBe('humpro')
        ->name->toBe('Hubungan Masyarakat & Protokol Updated')
        ->is_active->toBeTrue();
});

test('admin can toggle department active status via patch and post', function () {
    $admin = User::where('role', 'admin')->first();
    $department = Department::where('slug', 'pidum')->first();

    expect($department->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.departments.toggle-status', $department))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($department->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->post(route('admin.departments.toggle-status', $department))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($department->fresh()->is_active)->toBeTrue();
});

test('admin cannot delete department that still has placement rotation relations', function () {
    $admin = User::where('role', 'admin')->first();

    $customDept = Department::create([
        'slug' => 'rotasi-saja',
        'name' => 'Bidang Dengan Rotasi',
        'abbreviation' => 'RTS',
        'is_active' => true,
        'sort_order' => 20,
    ]);

    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $category = SubmissionCategory::first();

    $registration = Registration::create([
        'registration_number' => 'REG-DEPT-ROT-001',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);

    PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => null,
        'department' => 'rotasi-saja',
        'rotation_round' => 1,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    expect($customDept->placementRotations()->exists())->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.departments.destroy', $customDept))
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('error', 'Bidang tidak dapat dihapus karena masih memiliki riwayat penempatan peserta terkait. Silakan nonaktifkan bidang jika tidak ingin digunakan lagi.');

    $this->assertDatabaseHas('departments', ['id' => $customDept->id]);
});

test('admin can delete department without placement rotation relations regardless of jaksa mentor data', function () {
    $admin = User::where('role', 'admin')->first();

    expect(method_exists(Department::class, 'jaksas'))->toBeFalse();

    $department = Department::create([
        'slug' => 'bidang-kosong',
        'name' => 'Bidang Kosong Sementara',
        'abbreviation' => 'BKS',
        'is_active' => true,
        'sort_order' => 50,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.departments.destroy', $department))
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success', 'Bidang berhasil dihapus.');

    $this->assertDatabaseMissing('departments', ['id' => $department->id]);

    $pidum = Department::where('slug', 'pidum')->first();
    expect(JaksaMentor::where('department', 'pidum')->exists())->toBeTrue()
        ->and($pidum->placementRotations()->exists())->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.departments.destroy', $pidum))
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success', 'Bidang berhasil dihapus.');

    $this->assertDatabaseMissing('departments', ['id' => $pidum->id]);
});

test('jaksa mentor integration uses active departments with JaksaMentor DEPARTMENTS fallback', function () {
    $admin = User::where('role', 'admin')->first();

    // Custom active department can be selected and stored in JaksaMentorController
    $customDept = Department::create([
        'slug' => 'tata-usaha',
        'name' => 'Subbagian Tata Usaha',
        'abbreviation' => 'TU',
        'is_active' => true,
        'sort_order' => 7,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.jaksa-mentors.index'))
        ->assertOk()
        ->assertSee('Subbagian Tata Usaha');

    $this->actingAs($admin)
        ->post(route('admin.jaksa-mentors.store'), [
            'nip' => '199001012018011055',
            'name' => 'Rizky Pratama, S.H.',
            'department' => 'tata-usaha',
            'max_mentee_capacity' => 1,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.jaksa-mentors.index'))
        ->assertSessionHas('success');

    $mentor = JaksaMentor::where('nip', '199001012018011055')->first();
    expect($mentor)->not->toBeNull()
        ->and($mentor->department)->toBe('tata-usaha')
        ->and($mentor->department_label)->toBe('Subbagian Tata Usaha (TU)');

    // Fallback when departments table is empty
    Department::query()->delete();
    expect(Department::activeOptionsWithFallback())->toBe(JaksaMentor::DEPARTMENTS);
});

test('jaksa mentor and placement rotation support both barang-bukti and barang_bukti department labels', function () {
    $jaksaUnderscore = new JaksaMentor(['department' => 'barang_bukti']);
    $jaksaHyphen = new JaksaMentor(['department' => 'barang-bukti']);

    expect($jaksaUnderscore->department_label)->toBe('Seksi Pengelolaan Barang Bukti & Barang Rampasan (PB3R)')
        ->and($jaksaHyphen->department_label)->toBe('Seksi Pengelolaan Barang Bukti & Barang Rampasan (PB3R)');

    $rotationUnderscore = new PlacementRotation(['department' => 'barang_bukti']);
    $rotationHyphen = new PlacementRotation(['department' => 'barang-bukti']);

    expect($rotationUnderscore->departmentLabel())->toBe(JaksaMentor::DEPARTMENTS['barang_bukti'])
        ->and($rotationHyphen->departmentLabel())->toBe(JaksaMentor::DEPARTMENTS['barang_bukti'])
        ->and(Department::resolveLabel('barang-bukti', JaksaMentor::DEPARTMENTS))->toBe(JaksaMentor::DEPARTMENTS['barang_bukti'])
        ->and(Department::resolveLabel('intelijen', JaksaMentor::DEPARTMENTS))->toBe(JaksaMentor::DEPARTMENTS['intel'])
        ->and(Department::resolveLabel('datun', ReportController::DEPARTMENTS))->toBe(ReportController::DEPARTMENTS['datun'])
        ->and(Department::resolveLabel('barang-bukti'))->toBe('Pengelolaan Barang Bukti & Barang Rampasan (PB3R)')
        ->and(Department::resolveLabel(null))->toBeNull();
});

test('admin can store, update, validate target_quota and view filled vs target ratio in department table', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $period = Period::first();
    $category = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first() ?? SubmissionCategory::first();

    // 1. Validasi menolak target_quota negatif atau melebihi 100
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Bidang Kuota Negatif',
            'abbreviation' => 'BKN',
            'target_quota' => -1,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('target_quota');

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Bidang Kuota Berlebih',
            'abbreviation' => 'BKB',
            'target_quota' => 101,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('target_quota');

    // 2. Simpan bidang baru dengan target_quota = 5
    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Bidang Layanan Data',
            'abbreviation' => 'DAT',
            'description' => 'Pengelolaan data dan informasi.',
            'target_quota' => 5,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    $createdDept = Department::where('slug', 'dat')->first();
    expect($createdDept)->not->toBeNull()
        ->and($createdDept->target_quota)->toBe(5);

    // Tambahkan 2 rotasi aktif pada bidang dat -> rasio 2 / 5 (Butuh 3)
    for ($i = 1; $i <= 2; $i++) {
        $reg = Registration::create([
            'registration_number' => "REG-TARGET-DAT-{$i}",
            'user_id' => $pemohon->id,
            'period_id' => $period->id,
            'category_id' => $category->id,
            'status' => 'penempatan',
            'submitted_at' => now(),
        ]);

        PlacementRotation::create([
            'registration_id' => $reg->id,
            'jaksa_id' => null,
            'department' => 'dat',
            'rotation_round' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'status' => 'active',
            'assignment_type' => 'manual',
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.departments.index'))
        ->assertOk()
        ->assertSee('Terisi / Kebutuhan')
        ->assertSee('2 / 5')
        ->assertSee('Butuh 3')
        ->assertSee('create_target_quota', false)
        ->assertSee('edit_target_quota', false)
        ->assertSee('data-target-quota="5"', false);

    // 3. Edit target_quota menjadi 2 -> rasio 2 / 2 (Terpenuhi)
    $this->actingAs($admin)
        ->put(route('admin.departments.update', $createdDept), [
            'name' => 'Bidang Layanan Data',
            'abbreviation' => 'DAT',
            'description' => 'Pengelolaan data dan informasi.',
            'target_quota' => 2,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    expect($createdDept->fresh()->target_quota)->toBe(2);

    $this->actingAs($admin)
        ->get(route('admin.departments.index'))
        ->assertOk()
        ->assertSee('2 / 2')
        ->assertSee('Terpenuhi');

    // 4. Edit target_quota kosong -> default 0 (2 aktif / Fleksibel)
    $this->actingAs($admin)
        ->put(route('admin.departments.update', $createdDept), [
            'name' => 'Bidang Layanan Data',
            'abbreviation' => 'DAT',
            'target_quota' => '',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    expect($createdDept->fresh()->target_quota)->toBe(0);

    $this->actingAs($admin)
        ->get(route('admin.departments.index'))
        ->assertOk()
        ->assertSee('2 aktif')
        ->assertSee('Fleksibel');
});

test('department validation rejects symbol-only abbreviation on abbreviation field and enforces description max length and form guards', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $department = Department::where('slug', 'pidum')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Bidang Simbol',
            'abbreviation' => '---',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('abbreviation')
        ->assertSessionDoesntHaveErrors('slug');

    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => 'Tindak Pidana Umum',
            'abbreviation' => '---',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('abbreviation')
        ->assertSessionDoesntHaveErrors('slug');

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Bidang Deskripsi Panjang',
            'abbreviation' => 'BDP',
            'description' => str_repeat('a', 2001),
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('description');

    $this->actingAs($admin)
        ->get(route('admin.departments.index'))
        ->assertOk()
        ->assertSee('maxlength="100"', false)
        ->assertSee('maxlength="2000"', false)
        ->assertSee('data-input-guard="integer"', false)
        ->assertSee('step="1"', false)
        ->assertSee('inputmode="numeric"', false);
});
