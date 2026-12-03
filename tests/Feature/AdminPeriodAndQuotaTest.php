<?php

use App\Models\ApplicantProfile;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PeriodHistory;
use App\Models\PlacementRotation;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\ApplicantQuotaService;
use Database\Seeders\PeriodSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest is redirected to login when accessing period pages', function () {
    $period = Period::first();

    $this->get('/admin/periods')->assertRedirect('/login');
    $this->get("/admin/periods/{$period->id}/edit")->assertRedirect('/login');
});

test('pemohon cannot access period management', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $this->actingAs($pemohon)
        ->get('/admin/periods')
        ->assertForbidden();
});

test('admin can view periods index with summary metrics and quotas without create or delete buttons', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.periods.index'));

    $response->assertOk()
        ->assertSee('Master Periode & Kuota FCFS')
        ->assertSee('Total Periode')
        ->assertSee('Total Kapasitas')
        ->assertSee('Gelombang 1 - Semester Gasal 2026/2027')
        ->assertSee('Gelombang 2 - Semester Genap 2026/2027')
        ->assertSee('Edit Periode & Kuota', false)
        ->assertSee('Kapasitas:')
        ->assertSee('Tanpa Batas Kuota')
        ->assertSee('Terbuka Sepanjang Tahun')
        ->assertSee('Tidak dibatasi kuota gelombang')
        ->assertDontSee('Kapasitas: 0')
        ->assertDontSee('Sisa 0')
        ->assertDontSee('Tambah Periode Baru')
        ->assertDontSee('Tambah Periode Sekarang')
        ->assertDontSee('admin/periods/create', false)
        ->assertDontSee('Hapus Gelombang')
        ->assertDontSee('Hapus Periode & Kuota')
        ->assertDontSee('Hapus Periode & Kuota', false)
        ->assertDontSee('delete-period-', false)
        ->assertDontSee('confirmAction', false);
});

test('periods index excludes leftover unlimited category quota records from summary totals and displays static card', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    Quota::create([
        'period_id' => $period->id,
        'category_id' => $penelitian->id,
        'capacity' => 99,
        'filled' => 12,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.periods.index'));

    $response->assertOk()
        ->assertDontSee('Kapasitas: 99')
        ->assertSee('Tanpa Batas Kuota')
        ->assertSee('Terbuka Sepanjang Tahun');

    expect($response->viewData('totalCapacity'))->toBe(100)
        ->and($response->viewData('totalFilled'))->toBe(0);
});

test('periods index orders active periods before inactive periods even when inactive period starts later', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $wave1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $wave2 = Period::where('slug', 'gelombang-2-genap-2026-2027')->firstOrFail();

    expect($wave1->is_active)->toBeTrue()
        ->and($wave2->is_active)->toBeFalse()
        ->and($wave2->registration_start_at->gt($wave1->registration_start_at))->toBeTrue();

    $initialResponse = $this->actingAs($admin)->get(route('admin.periods.index'));

    $initialResponse->assertOk()
        ->assertSeeInOrder([
            $wave1->name,
            $wave2->name,
        ]);

    expect($initialResponse->viewData('periods')->pluck('slug')->all())
        ->toBe([$wave1->slug, $wave2->slug]);

    $wave1->update(['is_active' => false]);
    $wave2->update(['is_active' => true]);

    $reversedResponse = $this->actingAs($admin)->get(route('admin.periods.index'));

    $reversedResponse->assertOk()
        ->assertSeeInOrder([
            $wave2->name,
            $wave1->name,
        ]);

    expect($reversedResponse->viewData('periods')->pluck('slug')->all())
        ->toBe([$wave2->slug, $wave1->slug]);
});

test('period seeder is idempotent and seeds two waves with 25/25 dual-pool quotas', function () {
    $nonMagangCategory = SubmissionCategory::whereIn('slug', SubmissionCategory::allActivitySlugs())->first();
    $firstPeriod = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();

    Quota::create([
        'period_id' => $firstPeriod->id,
        'category_id' => $nonMagangCategory->id,
        'capacity' => 99,
        'filled' => 0,
    ]);

    $this->seed(PeriodSeeder::class);
    $this->seed(PeriodSeeder::class);

    expect(Period::count())->toBe(2);

    $expectedWaves = [
        'gelombang-1-gasal-2026-2027' => [
            'name' => 'Gelombang 1 - Semester Gasal 2026/2027',
            'is_active' => true,
        ],
        'gelombang-2-genap-2026-2027' => [
            'name' => 'Gelombang 2 - Semester Genap 2026/2027',
            'is_active' => false,
        ],
    ];

    foreach ($expectedWaves as $slug => $expected) {
        $period = Period::where('slug', $slug)->with('quotas.category')->first();

        expect($period)->not->toBeNull()
            ->and($period->name)->toBe($expected['name'])
            ->and($period->is_active)->toBe($expected['is_active'])
            ->and($period->kuota_hukum)->toBe(25)
            ->and($period->kuota_non_hukum_sma)->toBe(25)
            ->and($period->quotas)->toHaveCount(2);

        $quotasBySlug = $period->quotas->keyBy(fn ($quota) => $quota->category->slug);

        expect($quotasBySlug->get(SubmissionCategory::SLUG_MAGANG_HUKUM)?->capacity)->toBe(25)
            ->and($quotasBySlug->get(SubmissionCategory::SLUG_MAGANG_NON_HUKUM)?->capacity)->toBe(25);
    }
});

test('periods index empty state does not show create cta button', function () {
    $admin = User::where('role', 'admin')->first();
    Quota::query()->delete();
    Period::query()->delete();

    $response = $this->actingAs($admin)->get(route('admin.periods.index'));

    $response->assertOk()
        ->assertSee('Belum ada data gelombang periode magang yang tersedia.')
        ->assertDontSee('Tambah Periode Baru')
        ->assertDontSee('Tambah Periode Sekarang')
        ->assertDontSee('admin/periods/create', false);
});

test('period creation and deletion routes and endpoints are disabled', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::firstOrFail();

    expect(Route::has('admin.periods.create'))->toBeFalse()
        ->and(Route::has('admin.periods.store'))->toBeFalse()
        ->and(Route::has('admin.periods.show'))->toBeFalse()
        ->and(Route::has('admin.periods.destroy'))->toBeFalse()
        ->and(Route::has('admin.periods.index'))->toBeTrue()
        ->and(Route::has('admin.periods.edit'))->toBeTrue()
        ->and(Route::has('admin.periods.update'))->toBeTrue()
        ->and(Route::has('admin.periods.toggle-status'))->toBeTrue();

    $this->actingAs($admin)
        ->get('/admin/periods/create')
        ->assertNotFound();

    $this->actingAs($admin)
        ->post('/admin/periods', [
            'name' => 'Gelombang Baru Tidak Diizinkan',
        ])
        ->assertMethodNotAllowed();

    $quotaIds = $period->quotas()->pluck('id');
    expect($quotaIds)->not->toBeEmpty();

    $this->actingAs($admin)
        ->delete("/admin/periods/{$period->id}")
        ->assertMethodNotAllowed();

    $this->assertDatabaseHas('periods', ['id' => $period->id]);
    foreach ($quotaIds as $quotaId) {
        $this->assertDatabaseHas('quotas', [
            'id' => $quotaId,
            'period_id' => $period->id,
        ]);
    }
});

test('period validation rejects invalid dates sequence and negative quotas on update', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $category = SubmissionCategory::first();

    $payload = [
        'name' => 'Periode Invalid',
        'registration_start_at' => now()->addMonths(2)->format('Y-m-d H:i:s'),
        'registration_end_at' => now()->addMonths(1)->format('Y-m-d H:i:s'), // Earlier than start
        'internship_start_date' => now()->toDateString(), // Earlier than reg end
        'internship_end_date' => now()->subDay()->toDateString(), // Earlier than intern start
        'quotas' => [
            $category->id => -5,
        ],
    ];

    $response = $this->actingAs($admin)->put(route('admin.periods.update', $period), $payload);

    $response->assertSessionHasErrors([
        'registration_end_at',
        'internship_start_date',
        'internship_end_date',
        "quotas.{$category->id}",
    ]);
});

test('period auto-generates slug if omitted on model creation', function () {
    $period = Period::create([
        'name' => 'Gelombang Otomatis Slug',
        'registration_start_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'registration_end_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
        'internship_start_date' => now()->addDays(15)->toDateString(),
        'internship_end_date' => now()->addDays(45)->toDateString(),
        'is_active' => true,
    ]);

    expect($period->slug)->toBe('gelombang-otomatis-slug');
});

test('admin can view edit period form', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $unlimitedCategories = SubmissionCategory::whereIn('slug', SubmissionCategory::ACTIVITY_SLUGS)->get();

    $response = $this->actingAs($admin)->get(route('admin.periods.edit', $period));

    $response->assertOk()
        ->assertSee('Edit Periode')
        ->assertSee($period->name)
        ->assertSee("name=\"quotas[{$magangHukum->id}]\"", false)
        ->assertSee("data-category-slug=\"{$magangHukum->slug}\"", false)
        ->assertSee("name=\"quotas[{$magangNonHukum->id}]\"", false)
        ->assertSee("data-category-slug=\"{$magangNonHukum->slug}\"", false)
        ->assertSee('Maks 25')
        ->assertSee('Tanpa Batas Kuota')
        ->assertSee('Terbuka Sepanjang Tahun')
        ->assertSee('Tidak dibatasi kuota gelombang; dapat diajukan kapan saja.')
        ->assertDontSee('>Riset<', false);

    foreach ($unlimitedCategories as $category) {
        $response->assertDontSee("name=\"quotas[{$category->id}]\"", false)
            ->assertDontSee("data-category-slug=\"{$category->slug}\"", false);
    }
});

test('admin can update period details and quotas', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $penkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();
    $pengadilanSemu = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->firstOrFail();

    Quota::create([
        'period_id' => $period->id,
        'category_id' => $penelitian->id,
        'capacity' => 50,
        'filled' => 5,
    ]);

    $payload = [
        'name' => 'Gelombang 1 - Revisi Nama',
        'slug' => $period->slug,
        'registration_start_at' => now()->format('Y-m-d H:i:s'),
        'registration_end_at' => now()->addMonth()->format('Y-m-d H:i:s'),
        'internship_start_date' => now()->addMonths(2)->toDateString(),
        'internship_end_date' => now()->addMonths(5)->toDateString(),
        'is_active' => '1',
        'quotas' => [
            $magangHukum->id => 20,
            $magangNonHukum->id => 15,
            $penelitian->id => 99,
        ],
    ];

    $response = $this->actingAs($admin)->put(route('admin.periods.update', $period), $payload);

    $response->assertRedirect(route('admin.periods.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('periods', [
        'id' => $period->id,
        'name' => 'Gelombang 1 - Revisi Nama',
        'kuota_hukum' => 20,
        'kuota_non_hukum_sma' => 15,
    ]);

    $this->assertDatabaseHas('quotas', [
        'period_id' => $period->id,
        'category_id' => $magangHukum->id,
        'capacity' => 20,
    ]);

    $this->assertDatabaseHas('quotas', [
        'period_id' => $period->id,
        'category_id' => $magangNonHukum->id,
        'capacity' => 15,
    ]);

    $this->assertDatabaseMissing('quotas', [
        'period_id' => $period->id,
        'category_id' => $penelitian->id,
    ]);

    $this->assertDatabaseMissing('quotas', [
        'period_id' => $period->id,
        'category_id' => $penkum->id,
    ]);

    $this->assertDatabaseMissing('quotas', [
        'period_id' => $period->id,
        'category_id' => $pengadilanSemu->id,
    ]);
});

test('period validation rejects magang quotas exceeding maximum 25 participants on update', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $magangHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $magangNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();

    $payload = [
        'name' => 'Gelombang Melebihi Batas',
        'registration_start_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'registration_end_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
        'internship_start_date' => now()->addDays(15)->toDateString(),
        'internship_end_date' => now()->addDays(45)->toDateString(),
        'is_active' => '1',
        'kuota_hukum' => 26,
        'kuota_non_hukum_sma' => 30,
        'quotas' => [
            $magangHukum->id => 26,
            $magangNonHukum->id => 30,
        ],
    ];

    $this->actingAs($admin)
        ->put(route('admin.periods.update', $period), $payload)
        ->assertSessionHasErrors([
            'kuota_hukum',
            'kuota_non_hukum_sma',
            "quotas.{$magangHukum->id}",
            "quotas.{$magangNonHukum->id}",
        ]);
});

test('admin can toggle period active status', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $initialStatus = $period->is_active;

    $response = $this->actingAs($admin)->post(route('admin.periods.toggle-status', $period));

    $response->assertRedirect();
    expect($period->fresh()->is_active)->toBe(! $initialStatus);

    // Toggle back
    $this->actingAs($admin)->post(route('admin.periods.toggle-status', $period));
    expect($period->fresh()->is_active)->toBe($initialStatus);
});

test('period with existing registrations cannot be deleted via disabled destroy endpoint', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::firstOrFail();
    $category = SubmissionCategory::firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();

    Registration::create([
        'registration_number' => 'REG-2026-TEST-DEL',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'draft',
    ]);

    $response = $this->actingAs($admin)->delete("/admin/periods/{$period->id}");

    $response->assertMethodNotAllowed();

    $this->assertDatabaseHas('periods', ['id' => $period->id]);
    $this->assertDatabaseHas('registrations', ['registration_number' => 'REG-2026-TEST-DEL']);
});

test('period without registrations cannot be deleted along with its quotas via disabled destroy endpoint', function () {
    $admin = User::where('role', 'admin')->first();

    $newPeriod = Period::create([
        'name' => 'Periode Baru Kosong',
        'slug' => 'periode-baru-kosong',
        'registration_start_at' => now(),
        'registration_end_at' => now()->addDays(5),
        'internship_start_date' => now()->addDays(6)->toDateString(),
        'internship_end_date' => now()->addDays(30)->toDateString(),
        'is_active' => true,
    ]);

    $quota = Quota::create([
        'period_id' => $newPeriod->id,
        'category_id' => SubmissionCategory::firstOrFail()->id,
        'capacity' => 10,
        'filled' => 0,
    ]);

    $response = $this->actingAs($admin)->delete("/admin/periods/{$newPeriod->id}");

    $response->assertMethodNotAllowed();

    $this->assertDatabaseHas('periods', ['id' => $newPeriod->id]);
    $this->assertDatabaseHas('quotas', [
        'id' => $quota->id,
        'period_id' => $newPeriod->id,
    ]);
});

/**
 * Buat data pendaftar lengkap beserta profil dan registrasi untuk pengujian ekspor gelombang.
 *
 * @param  array<string, mixed>  $overrides
 */
function createPeriodExportRegistration(Period $period, SubmissionCategory $category, array $overrides = []): Registration
{
    static $sequenceNumber = 0;
    $sequenceNumber++;
    $sequence = str_pad((string) $sequenceNumber, 3, '0', STR_PAD_LEFT);

    $user = User::factory()->create([
        'name' => $overrides['name'] ?? "Peserta Export {$sequence}",
        'email' => $overrides['email'] ?? "peserta.export.{$sequence}@example.ac.id",
        'phone_number' => $overrides['phone_number'] ?? "08123456{$sequence}0",
        'role' => User::ROLE_PEMOHON,
        'is_active' => true,
    ]);

    ApplicantProfile::create([
        'user_id' => $user->id,
        'applicant_type' => $overrides['applicant_type'] ?? ApplicantProfile::TYPE_MAHASISWA,
        'jenjang_pendidikan' => $overrides['jenjang_pendidikan'] ?? 'S1',
        'birth_place' => $overrides['birth_place'] ?? 'Sleman',
        'birth_date' => $overrides['birth_date'] ?? '2002-05-15',
        'gender' => $overrides['gender'] ?? 'L',
        'address' => $overrides['address'] ?? 'Jl. Kaliurang KM 7, Sleman',
        'emergency_contact_name' => $overrides['emergency_contact_name'] ?? 'Orang Tua',
        'emergency_contact_phone' => $overrides['emergency_contact_phone'] ?? '081299887766',
        'institution_name' => $overrides['institution_name'] ?? 'Universitas Gadjah Mada',
        'nim_nisn' => $overrides['nim_nisn'] ?? "22/495{$sequence}/HK/23101",
        'faculty' => $overrides['faculty'] ?? 'Fakultas Hukum',
        'study_program' => $overrides['study_program'] ?? 'Ilmu Hukum',
        'semester' => $overrides['semester'] ?? 6,
        'gpa' => $overrides['gpa'] ?? 3.75,
    ]);

    return Registration::create([
        'registration_number' => $overrides['registration_number'] ?? "REG-2026-EXP-{$sequence}",
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => $overrides['status'] ?? 'diajukan',
        'submitted_at' => $overrides['submitted_at'] ?? now(),
    ]);
}

test('admin period export defaults to pdf and renders empty state when period has no registrations', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period2 = Period::where('slug', 'gelombang-2-genap-2026-2027')->firstOrFail();

    expect($period2->registrations()->count())->toBe(0);

    $response = $this->actingAs($admin)->get(route('admin.periods.export', $period2));

    $response->assertOk()
        ->assertViewIs('admin.periods.print')
        ->assertViewHas('period', fn (Period $viewPeriod) => $viewPeriod->id === $period2->id)
        ->assertSee($period2->name)
        ->assertSee('Belum ada pendaftar pada gelombang ini');

    expect((string) $response->headers->get('Content-Type'))->not->toContain('text/csv');
});

test('admin can export period registrations as printable pdf view isolated per wave', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $period2 = Period::where('slug', 'gelombang-2-genap-2026-2027')->firstOrFail();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    createPeriodExportRegistration($period1, $magangHukum, [
        'name' => 'Siti Rahmawati',
        'nim_nisn' => '22/495003/HK/23103',
        'institution_name' => 'Universitas Islam Indonesia',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'registration_number' => 'REG-2026-PDF-001',
        'status' => 'terverifikasi',
    ]);

    createPeriodExportRegistration($period2, $magangNonHukum, [
        'name' => 'Ahmad Fauzan',
        'nim_nisn' => '22502241004',
        'institution_name' => 'Universitas Atma Jaya Yogyakarta',
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
        'study_program' => 'Akuntansi',
        'registration_number' => 'REG-2026-PDF-002',
        'status' => 'diajukan',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.periods.export', [
        'period' => $period1,
        'format' => 'pdf',
    ]));

    $response->assertOk()
        ->assertViewIs('admin.periods.print')
        ->assertViewHas('period', fn (Period $viewPeriod) => $viewPeriod->id === $period1->id)
        ->assertViewHas('quotaSummary', fn (array $summary) => $summary['hukum']['capacity'] === 25
            && $summary['hukum']['filled'] === 1
            && $summary['hukum']['remaining'] === 24
            && $summary['non_hukum']['capacity'] === 25
            && $summary['non_hukum']['filled'] === 0
            && $summary['non_hukum']['remaining'] === 25)
        ->assertSee('assets/logo.png')
        ->assertSee($period1->name)
        ->assertSee('Ringkasan Alokasi Kuota Dual-Pool')
        ->assertSee('Magang Hukum')
        ->assertSee('Magang/PKL Non-Hukum & SMA/SMK')
        ->assertSee('REG-2026-PDF-001')
        ->assertSee('Siti Rahmawati')
        ->assertSee('NIM/NISN: 22/495003/HK/23103')
        ->assertSee('Universitas Islam Indonesia')
        ->assertDontSee('REG-2026-PDF-002')
        ->assertDontSee('Ahmad Fauzan')
        ->assertDontSee('22502241004')
        ->assertDontSee('NIK:')
        ->assertDontSee('Status Gelombang');
});

test('period export validation rejects invalid format including csv', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();

    foreach (['xlsx', 'csv'] as $invalidFormat) {
        $this->actingAs($admin)
            ->get(route('admin.periods.export', ['period' => $period1, 'format' => $invalidFormat]))
            ->assertStatus(302)
            ->assertSessionHasErrors('format');

        $this->actingAs($admin)
            ->getJson(route('admin.periods.export', ['period' => $period1, 'format' => $invalidFormat]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('format');
    }
});

test('guest and pemohon cannot access period export endpoint', function () {
    $period = Period::firstOrFail();
    $pemohon = User::where('role', User::ROLE_PEMOHON)->firstOrFail();

    $this->get(route('admin.periods.export', $period))
        ->assertRedirect('/login');

    $this->get(route('admin.periods.export', ['period' => $period, 'format' => 'pdf']))
        ->assertRedirect('/login');

    $this->actingAs($pemohon)
        ->get(route('admin.periods.export', $period))
        ->assertForbidden();

    $this->actingAs($pemohon)
        ->get(route('admin.periods.export', ['period' => $period, 'format' => 'pdf']))
        ->assertForbidden();
});

test('periods index displays pdf export links without csv links for each period', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $period2 = Period::where('slug', 'gelombang-2-genap-2026-2027')->firstOrFail();

    $response = $this->actingAs($admin)->get(route('admin.periods.index'));

    $response->assertOk()
        ->assertSee('Cetak / Simpan PDF')
        ->assertDontSee('Export Excel (CSV)')
        ->assertDontSee('format=csv', false)
        ->assertSee(route('admin.periods.export', ['period' => $period1, 'format' => 'pdf']), false)
        ->assertSee(route('admin.periods.export', ['period' => $period2, 'format' => 'pdf']), false);
});

test('admin can reset period quota to zero while preserving historical snapshot in period_histories', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $hukumCategory = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $oldRegistration = createPeriodExportRegistration($period1, $hukumCategory, [
        'registration_number' => 'REG-2026-0001',
        'name' => 'Peserta Tahun 2026',
        'status' => 'selesai',
    ]);
    $oldRegistration->forceFill(['created_at' => now()->subDays(5)])->save();
    Quota::syncFilled($period1->id, $hukumCategory->id);

    expect(Quota::calculateFilled($period1->id, $hukumCategory->id, $hukumCategory))->toBe(1);

    $response = $this->actingAs($admin)->post(route('admin.periods.reset-quota', $period1), [
        'cycle_label' => 'Tahun 2026',
    ]);

    $response->assertRedirect(route('admin.periods.index'))
        ->assertSessionHas('success');

    $period1->refresh();
    expect($period1->quota_reset_at)->not->toBeNull();

    $history = PeriodHistory::where('period_id', $period1->id)->firstOrFail();
    expect($history->label)->toBe('Tahun 2026')
        ->and($history->name)->toBe($period1->name)
        ->and($history->kuota_hukum)->toBe((int) $period1->kuota_hukum)
        ->and($history->filled_hukum)->toBe(1)
        ->and($history->total_registrations)->toBe(1)
        ->and($history->reset_by)->toBe($admin->id);

    expect(Quota::calculateFilled($period1->id, $hukumCategory->id, $hukumCategory))->toBe(0)
        ->and(app(ApplicantQuotaService::class)->snapshot($period1->load('quotas.category'))['law']['filled'])->toBe(0);

    $this->assertDatabaseHas('registrations', [
        'id' => $oldRegistration->id,
        'registration_number' => 'REG-2026-0001',
    ]);
});

test('admin can export archived history cycle as pdf even after period is edited for a new year', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $hukumCategory = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $oldRegistration = createPeriodExportRegistration($period1, $hukumCategory, [
        'registration_number' => 'REG-2026-ARSIP',
        'name' => 'Alumni Magang 2026',
        'status' => 'selesai',
    ]);
    $oldRegistration->forceFill(['created_at' => now()->subDays(10)])->save();
    Quota::syncFilled($period1->id, $hukumCategory->id);

    $this->actingAs($admin)
        ->post(route('admin.periods.reset-quota', $period1), ['cycle_label' => 'Tahun 2026'])
        ->assertRedirect(route('admin.periods.index'));

    $history = PeriodHistory::where('period_id', $period1->id)->firstOrFail();

    $period1->update([
        'name' => 'Gelombang 1 - Semester Gasal 2027/2028',
        'kuota_hukum' => 15,
    ]);

    $newRegistration = createPeriodExportRegistration($period1, $hukumCategory, [
        'registration_number' => 'REG-2027-AKTIF',
        'name' => 'Pendaftar Baru 2027',
    ]);
    $newRegistration->forceFill(['created_at' => now()->addSecond()])->save();

    $activePdfResponse = $this->actingAs($admin)
        ->get(route('admin.periods.export', ['period' => $period1, 'format' => 'pdf']));

    $activePdfResponse->assertOk()
        ->assertViewIs('admin.periods.print')
        ->assertSee('Gelombang 1 - Semester Gasal 2027/2028')
        ->assertSee('REG-2027-AKTIF')
        ->assertSee('Pendaftar Baru 2027')
        ->assertDontSee('Arsip (Tahun 2026)')
        ->assertDontSee('REG-2026-ARSIP')
        ->assertDontSee('Alumni Magang 2026');

    $archivePdfResponse = $this->actingAs($admin)
        ->get(route('admin.periods.export', ['period' => $period1, 'format' => 'pdf', 'history_id' => $history->id]));

    $archivePdfResponse->assertOk()
        ->assertViewIs('admin.periods.print')
        ->assertViewHas('quotaSummary', fn (array $summary) => $summary['hukum']['capacity'] === 25
            && $summary['hukum']['filled'] === 1
            && $summary['hukum']['remaining'] === 24)
        ->assertSee('Arsip (Tahun 2026)')
        ->assertSee('REG-2026-ARSIP')
        ->assertSee('Alumni Magang 2026')
        ->assertDontSee('REG-2027-AKTIF')
        ->assertDontSee('Pendaftar Baru 2027');
});

test('period export rejects history_id belonging to another period', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $period2 = Period::where('slug', 'gelombang-2-genap-2026-2027')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.periods.reset-quota', $period1), ['cycle_label' => 'Tahun 2026'])
        ->assertRedirect(route('admin.periods.index'));

    $history1 = PeriodHistory::where('period_id', $period1->id)->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.periods.export', ['period' => $period2, 'format' => 'pdf', 'history_id' => $history1->id]))
        ->assertNotFound();
});

test('guest and pemohon cannot reset period quota', function () {
    $period = Period::firstOrFail();
    $pemohon = User::where('role', User::ROLE_PEMOHON)->firstOrFail();

    $this->post(route('admin.periods.reset-quota', $period))
        ->assertRedirect('/login');

    $this->actingAs($pemohon)
        ->post(route('admin.periods.reset-quota', $period))
        ->assertForbidden();
});

test('reset quota is blocked and button is disabled when active unfinished registrations exist', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $hukumCategory = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    createPeriodExportRegistration($period1, $hukumCategory, [
        'registration_number' => 'REG-2026-AKTIF',
        'name' => 'Peserta Sedang Magang',
        'status' => 'berlangsung',
    ]);

    $indexResponse = $this->actingAs($admin)->get(route('admin.periods.index'));
    $indexResponse->assertOk()
        ->assertSee('Reset terkunci: masih terdapat 1 berkas/peserta aktif yang belum selesai');

    $resetResponse = $this->actingAs($admin)->post(route('admin.periods.reset-quota', $period1), [
        'cycle_label' => 'Tahun 2026',
    ]);

    $resetResponse->assertRedirect(route('admin.periods.index'))
        ->assertSessionHas('error');

    expect($period1->fresh()->quota_reset_at)->toBeNull()
        ->and(PeriodHistory::where('period_id', $period1->id)->count())->toBe(0);
});

test('period validation rejects non-integer quota strings instead of casting to zero and renders input guards', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::firstOrFail();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $basePayload = [
        'name' => 'Gelombang Uji Non Integer',
        'registration_start_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'registration_end_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
        'internship_start_date' => now()->addDays(15)->toDateString(),
        'internship_end_date' => now()->addDays(45)->toDateString(),
        'is_active' => '1',
    ];

    $this->actingAs($admin)
        ->put(route('admin.periods.update', $period), array_merge($basePayload, [
            'kuota_hukum' => 'abc',
            'kuota_non_hukum_sma' => '12.5',
            'quotas' => [
                $magangHukum->id => 'abc',
                $magangNonHukum->id => '12.5',
            ],
        ]))
        ->assertSessionHasErrors([
            'kuota_hukum' => 'Kuota Magang Hukum harus berupa angka.',
            'kuota_non_hukum_sma' => 'Kuota Non-Hukum & SMA/SMK harus berupa angka.',
            "quotas.{$magangHukum->id}",
            "quotas.{$magangNonHukum->id}",
        ]);

    $editResponse = $this->actingAs($admin)->get(route('admin.periods.edit', $period));
    $editResponse->assertOk()
        ->assertSee('maxlength="255"', false)
        ->assertSee('data-input-guard="integer"', false)
        ->assertSee('step="1"', false)
        ->assertSee('inputmode="numeric"', false)
        ->assertSee('data-date-min-from="#registration_start_at"', false)
        ->assertSee('data-date-min-from="#registration_end_at"', false)
        ->assertSee('data-date-min-from="#internship_start_date"', false);
});

test('period edit computes filledMap via snapshot without lazy loading and period export displays newest completed rotation', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $reg = createPeriodExportRegistration($period, $hukumCat, [
        'registration_number' => 'REG-LATEST-ROT-01',
        'name' => 'Alumni Rotasi Terbaru',
        'status' => 'selesai',
    ]);

    $jaksaRound1 = JaksaMentor::create([
        'nip' => '198901012015011001',
        'name' => 'Jaksa Ronde Pertama',
        'department' => 'pidum',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);
    $jaksaRound2 = JaksaMentor::create([
        'nip' => '198901012015011002',
        'name' => 'Jaksa Ronde Terakhir',
        'department' => 'pidsus',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    PlacementRotation::create([
        'registration_id' => $reg->id,
        'jaksa_id' => $jaksaRound1->id,
        'department' => 'pidum',
        'rotation_round' => 1,
        'start_date' => now()->subDays(30)->toDateString(),
        'end_date' => now()->subDays(16)->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);
    PlacementRotation::create([
        'registration_id' => $reg->id,
        'jaksa_id' => $jaksaRound2->id,
        'department' => 'pidsus',
        'rotation_round' => 2,
        'start_date' => now()->subDays(15)->toDateString(),
        'end_date' => now()->subDay()->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);

    Model::preventLazyLoading(true);
    try {
        $editRes = $this->actingAs($admin)->get(route('admin.periods.edit', $period));
        $editRes->assertOk()
            ->assertViewHas('filledMap', fn (array $filledMap) => ($filledMap[$hukumCat->id] ?? null) === 1);

        $pdfRes = $this->actingAs($admin)->get(route('admin.periods.export', ['period' => $period, 'format' => 'pdf']));
        $pdfRes->assertOk()
            ->assertSee('Jaksa Ronde Terakhir')
            ->assertDontSee('Jaksa Ronde Pertama');
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('admin period edit form renders only a single consolidated quota section without duplicate dual-pool inputs', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period = Period::firstOrFail();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $response = $this->actingAs($admin)->get(route('admin.periods.edit', $period));
    $html = $response->getContent();

    $response->assertOk()
        ->assertSee('Alokasi Kuota Kapasitas First-Come, First-Served')
        ->assertSee("name=\"quotas[{$magangHukum->id}]\"", false)
        ->assertSee("name=\"quotas[{$magangNonHukum->id}]\"", false)
        ->assertDontSee('Alokasi Kuota Dual-Pool Resmi Kejaksaan Sleman')
        ->assertDontSee('name="kuota_hukum"', false)
        ->assertDontSee('id="kuota_hukum"', false)
        ->assertDontSee('name="kuota_non_hukum_sma"', false)
        ->assertDontSee('id="kuota_non_hukum_sma"', false)
        ->assertDontSee('bindTwoWaySync', false);

    expect(substr_count($html, 'Alokasi Kuota Kapasitas First-Come, First-Served'))->toBe(1)
        ->and(substr_count($html, 'name="quotas['))->toBe(2);
});

test('admin period edit form falls back to period pool columns when quota rows are missing and update syncs quotas without kuota pool fields', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period = Period::firstOrFail();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    Quota::where('period_id', $period->id)->delete();
    $period->update([
        'kuota_hukum' => 18,
        'kuota_non_hukum_sma' => 12,
    ]);

    $editResponse = $this->actingAs($admin)->get(route('admin.periods.edit', $period));
    $editResponse->assertOk()
        ->assertViewHas('quotaMap', fn (array $quotaMap): bool => ($quotaMap[$magangHukum->id] ?? null) === 18
            && ($quotaMap[$magangNonHukum->id] ?? null) === 12)
        ->assertSee('name="quotas['.$magangHukum->id.']"', false)
        ->assertSee('value="18"', false)
        ->assertSee('name="quotas['.$magangNonHukum->id.']"', false)
        ->assertSee('value="12"', false);

    $basePayload = [
        'name' => $period->name,
        'registration_start_at' => now()->format('Y-m-d H:i:s'),
        'registration_end_at' => now()->addMonth()->format('Y-m-d H:i:s'),
        'internship_start_date' => now()->addMonths(2)->toDateString(),
        'internship_end_date' => now()->addMonths(5)->toDateString(),
        'is_active' => '1',
    ];

    $invalidResponse = $this->actingAs($admin)
        ->from(route('admin.periods.edit', $period))
        ->put(route('admin.periods.update', $period), array_merge($basePayload, [
            'quotas' => [
                $magangHukum->id => 'abc',
                $magangNonHukum->id => '12.5',
            ],
        ]));

    $invalidResponse->assertRedirect(route('admin.periods.edit', $period))
        ->assertSessionHasErrors([
            'kuota_hukum' => 'Kuota Magang Hukum harus berupa angka.',
            'kuota_non_hukum_sma' => 'Kuota Non-Hukum & SMA/SMK harus berupa angka.',
            "quotas.{$magangHukum->id}",
            "quotas.{$magangNonHukum->id}",
        ]);

    $this->actingAs($admin)
        ->get(route('admin.periods.edit', $period))
        ->assertOk()
        ->assertSee('value="abc"', false)
        ->assertSee('value="12.5"', false);

    $this->actingAs($admin)
        ->put(route('admin.periods.update', $period), array_merge($basePayload, [
            'quotas' => [
                $magangHukum->id => '0',
                $magangNonHukum->id => '22',
            ],
        ]))
        ->assertRedirect(route('admin.periods.index'));

    $this->assertDatabaseHas('periods', [
        'id' => $period->id,
        'kuota_hukum' => 0,
        'kuota_non_hukum_sma' => 22,
    ]);
    $this->assertDatabaseHas('quotas', [
        'period_id' => $period->id,
        'category_id' => $magangHukum->id,
        'capacity' => 0,
    ]);
    $this->assertDatabaseHas('quotas', [
        'period_id' => $period->id,
        'category_id' => $magangNonHukum->id,
        'capacity' => 22,
    ]);
});
