<?php

use App\Models\ApplicantProfile;
use App\Models\Period;
use App\Models\PeriodHistory;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function createArchiveCandidateRegistration(Period $period, SubmissionCategory $category, string $status, string $regNumber): Registration
{
    static $seq = 1;
    $seq++;

    $user = User::factory()->create([
        'name' => "Peserta Arsip {$seq}",
        'email' => "peserta.arsip.{$seq}@example.com",
        'role' => User::ROLE_PEMOHON,
    ]);

    ApplicantProfile::create([
        'user_id' => $user->id,
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'birth_place' => 'Sleman',
        'birth_date' => '2002-05-15',
        'gender' => 'L',
        'address' => 'Jl. Kaliurang KM 10, Sleman',
        'emergency_contact_name' => 'Orang Tua Peserta',
        'emergency_contact_phone' => '081234567899',
        'nim_nisn' => '220010'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
        'institution_name' => 'Universitas Gadjah Mada',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
    ]);

    return Registration::create([
        'registration_number' => $regNumber,
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => $status,
        'submitted_at' => now()->subDays(2),
    ]);
}

test('guest and pemohon cannot access period histories page', function () {
    $pemohon = User::where('role', User::ROLE_PEMOHON)->firstOrFail();

    $this->get(route('admin.period-histories.index'))
        ->assertRedirect('/login');

    $this->actingAs($pemohon)
        ->get(route('admin.period-histories.index'))
        ->assertForbidden();
});

test('admin can view period histories page with filters and export actions', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $period2 = Period::where('slug', 'gelombang-2-genap-2026-2027')->firstOrFail();

    $history1 = PeriodHistory::create([
        'period_id' => $period1->id,
        'label' => 'Tahun 2025',
        'name' => 'Gelombang 1 - Gasal 2025/2026',
        'slug' => $period1->slug,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
        'filled_hukum' => 12,
        'filled_non_hukum_sma' => 8,
        'total_registrations' => 20,
        'reset_at' => now()->subMonths(6),
        'reset_by' => $admin->id,
    ]);

    $history2 = PeriodHistory::create([
        'period_id' => $period2->id,
        'label' => 'Tahun 2025 Genap',
        'name' => 'Gelombang 2 - Genap 2025/2026',
        'slug' => $period2->slug,
        'kuota_hukum' => 20,
        'kuota_non_hukum_sma' => 20,
        'filled_hukum' => 5,
        'filled_non_hukum_sma' => 4,
        'total_registrations' => 9,
        'reset_at' => now()->subMonths(2),
        'reset_by' => null,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.period-histories.index'));

    $response->assertOk()
        ->assertSee('Histori Periode')
        ->assertSee('Tahun 2025')
        ->assertSee('Tahun 2025 Genap')
        ->assertSee('Arsip Otomatis Sistem')
        ->assertDontSee('Download CSV')
        ->assertDontSee('format=csv', false)
        ->assertSee(route('admin.periods.export', ['period' => $period1->id, 'format' => 'pdf', 'history_id' => $history1->id]));

    $filtered = $this->actingAs($admin)->get(route('admin.period-histories.index', [
        'period_id' => $period1->id,
    ]));

    $filtered->assertOk()
        ->assertSee('Gelombang 1 - Gasal 2025/2026')
        ->assertDontSee('Gelombang 2 - Genap 2025/2026');
});

test('expired completed period is automatically archived into period_histories and reset to zero', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $hukumCategory = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $period1->update([
        'internship_start_date' => now()->subMonths(2)->toDateString(),
        'internship_end_date' => now()->subDay()->toDateString(),
    ]);

    $reg = createArchiveCandidateRegistration($period1, $hukumCategory, 'selesai', 'REG-AUTO-2026-01');
    $reg->forceFill(['created_at' => now()->subDays(10)])->save();
    Quota::syncFilled($period1->id, $hukumCategory->id);

    expect(Quota::calculateFilled($period1->id, $hukumCategory->id, $hukumCategory))->toBe(1);

    $response = $this->actingAs($admin)->get(route('admin.period-histories.index'));

    $response->assertOk()
        ->assertSee('Arsip Otomatis Sistem')
        ->assertSee($period1->name);

    $period1->refresh();
    expect($period1->quota_reset_at)->not->toBeNull()
        ->and(Quota::calculateFilled($period1->id, $hukumCategory->id, $hukumCategory))->toBe(0)
        ->and(PeriodHistory::where('period_id', $period1->id)->count())->toBe(1);

    $history = PeriodHistory::where('period_id', $period1->id)->firstOrFail();
    expect($history->filled_hukum)->toBe(1)
        ->and($history->total_registrations)->toBe(1)
        ->and($history->reset_by)->toBeNull();

    // Idempoten saat dibuka ulang
    $this->actingAs($admin)->get(route('admin.periods.index'))->assertOk();
    expect(PeriodHistory::where('period_id', $period1->id)->count())->toBe(1);
});

test('expired period with active ongoing registration is not auto-archived until completed', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period1 = Period::where('slug', 'gelombang-1-gasal-2026-2027')->firstOrFail();
    $hukumCategory = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $period1->update([
        'internship_start_date' => now()->subMonths(2)->toDateString(),
        'internship_end_date' => now()->subDay()->toDateString(),
    ]);

    $reg = createArchiveCandidateRegistration($period1, $hukumCategory, 'berlangsung', 'REG-ACTIVE-2026-01');
    $reg->forceFill(['created_at' => now()->subDays(10)])->save();
    Quota::syncFilled($period1->id, $hukumCategory->id);

    $this->actingAs($admin)->get(route('admin.period-histories.index'))->assertOk();

    expect($period1->fresh()->quota_reset_at)->toBeNull()
        ->and(PeriodHistory::where('period_id', $period1->id)->count())->toBe(0)
        ->and(Quota::calculateFilled($period1->id, $hukumCategory->id, $hukumCategory))->toBe(1);
});
