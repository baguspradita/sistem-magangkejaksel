<?php

use App\Models\Period;
use App\Models\PeriodHistory;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function makeTestPeriod(array $overrides = []): Period
{
    return Period::create(array_merge([
        'name' => 'Gelombang 1 - Semester Gasal 2026/2027',
        'slug' => 'gelombang-1-gasal-2026-2027-'.uniqid(),
        'registration_start_at' => '2026-01-01 08:00:00',
        'registration_end_at' => '2026-01-31 16:00:00',
        'internship_start_date' => '2026-02-01',
        'internship_end_date' => '2026-04-30',
        'is_active' => true,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ], $overrides));
}

function makeTestRegistration(Period $period, User $user, SubmissionCategory $category, CarbonImmutable|Carbon|string $createdAt): Registration
{
    $registration = Registration::create([
        'registration_number' => 'REG-TEST-'.uniqid(),
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
    ]);

    $timestamp = Carbon::parse($createdAt);
    $registration->forceFill([
        'created_at' => $timestamp,
        'updated_at' => $timestamp,
    ])->saveQuietly();

    return $registration->fresh();
}

test('migration adds quota_reset_at to periods, creates period_histories with expected schema and index, and rolls back cleanly', function () {
    expect(Schema::hasColumn('periods', 'quota_reset_at'))->toBeTrue()
        ->and(Schema::hasTable('period_histories'))->toBeTrue()
        ->and(Schema::hasColumns('period_histories', [
            'id',
            'period_id',
            'label',
            'name',
            'slug',
            'registration_start_at',
            'registration_end_at',
            'internship_start_date',
            'internship_end_date',
            'kuota_hukum',
            'kuota_non_hukum_sma',
            'filled_hukum',
            'filled_non_hukum_sma',
            'total_registrations',
            'started_at',
            'reset_at',
            'reset_by',
            'created_at',
            'updated_at',
        ]))->toBeTrue();

    $indexes = collect(Schema::getIndexes('period_histories'));
    $hasCompositeIndex = $indexes->contains(
        fn (array $index): bool => ($index['columns'] ?? []) === ['period_id', 'reset_at'],
    );
    expect($hasCompositeIndex)->toBeTrue();

    Artisan::call('migrate:rollback', [
        '--path' => 'database/migrations/2026_11_26_000001_add_quota_reset_at_and_create_period_histories_table.php',
    ]);

    expect(Schema::hasTable('period_histories'))->toBeFalse()
        ->and(Schema::hasColumn('periods', 'quota_reset_at'))->toBeFalse();

    Artisan::call('migrate');

    expect(Schema::hasTable('period_histories'))->toBeTrue()
        ->and(Schema::hasColumn('periods', 'quota_reset_at'))->toBeTrue();
});

test('period history casts attributes, applies defaults, resolves relations including soft deleted resetter, and formats internship schedule', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $period = makeTestPeriod();

    $history = PeriodHistory::create([
        'period_id' => $period->id,
        'label' => 'Tahun 2026',
        'name' => $period->name,
        'slug' => $period->slug,
        'registration_start_at' => '2026-01-01 08:00:00',
        'registration_end_at' => '2026-01-31 16:00:00',
        'internship_start_date' => '2026-02-01',
        'internship_end_date' => '2026-04-30',
        'started_at' => '2026-01-01 00:00:00',
        'reset_at' => '2026-06-01 10:00:00',
        'reset_by' => $admin->id,
    ])->fresh();

    expect($history->period())->toBeInstanceOf(BelongsTo::class)
        ->and($history->resetBy())->toBeInstanceOf(BelongsTo::class)
        ->and($history->period->is($period))->toBeTrue()
        ->and($history->resetBy->is($admin))->toBeTrue()
        ->and($history->period_id)->toBeInt()
        ->and($history->reset_by)->toBeInt()
        ->and($history->registration_start_at)->toBeInstanceOf(Carbon::class)
        ->and($history->registration_end_at)->toBeInstanceOf(Carbon::class)
        ->and($history->internship_start_date)->toBeInstanceOf(Carbon::class)
        ->and($history->internship_end_date)->toBeInstanceOf(Carbon::class)
        ->and($history->started_at)->toBeInstanceOf(Carbon::class)
        ->and($history->reset_at)->toBeInstanceOf(Carbon::class)
        ->and($history->kuota_hukum)->toBe(25)
        ->and($history->kuota_non_hukum_sma)->toBe(25)
        ->and($history->filled_hukum)->toBe(0)
        ->and($history->filled_non_hukum_sma)->toBe(0)
        ->and($history->total_registrations)->toBe(0)
        ->and($history->formattedInternshipSchedule())->toBe($period->formattedInternshipSchedule());

    $admin->delete();
    expect($history->fresh()->resetBy)->not->toBeNull()
        ->and($history->fresh()->resetBy->id)->toBe($admin->id);

    $admin->forceDelete();
    expect($history->fresh()->reset_by)->toBeNull()
        ->and($history->fresh()->resetBy)->toBeNull();

    $startOnly = new PeriodHistory(['internship_start_date' => '2026-02-01', 'internship_end_date' => null]);
    $endOnly = new PeriodHistory(['internship_start_date' => null, 'internship_end_date' => '2026-04-30']);
    $emptySchedule = new PeriodHistory(['internship_start_date' => null, 'internship_end_date' => null]);

    expect($startOnly->formattedInternshipSchedule('d M Y'))->toStartWith('Mulai ')
        ->and($endOnly->formattedInternshipSchedule('d M Y'))->toStartWith('s.d. ')
        ->and($emptySchedule->formattedInternshipSchedule())->toBeNull();
});

test('period histories relation orders newest reset_at then id and cascades on period deletion', function () {
    $period = makeTestPeriod();

    $oldest = PeriodHistory::create([
        'period_id' => $period->id,
        'label' => 'Siklus 1',
        'name' => $period->name,
        'reset_at' => '2026-03-01 00:00:00',
    ]);

    $sameTimestampFirst = PeriodHistory::create([
        'period_id' => $period->id,
        'label' => 'Siklus 2',
        'name' => $period->name,
        'reset_at' => '2026-06-01 00:00:00',
    ]);

    $sameTimestampSecond = PeriodHistory::create([
        'period_id' => $period->id,
        'label' => 'Siklus 3',
        'name' => $period->name,
        'reset_at' => '2026-06-01 00:00:00',
    ]);

    expect($period->histories())->toBeInstanceOf(HasMany::class)
        ->and($period->histories->pluck('id')->all())->toBe([
            $sameTimestampSecond->id,
            $sameTimestampFirst->id,
            $oldest->id,
        ]);

    $periodId = $period->id;
    $period->delete();

    expect(PeriodHistory::where('period_id', $periodId)->count())->toBe(0);
});

test('period activeCycleRegistrations and period history registrationsQuery partition registrations accurately across cycles', function () {
    $user = User::factory()->create(['role' => User::ROLE_PEMOHON]);
    $category = SubmissionCategory::create([
        'name' => 'Magang Hukum',
        'slug' => 'magang-hukum-test-'.uniqid(),
    ]);

    $period = makeTestPeriod(['quota_reset_at' => null]);
    $otherPeriod = makeTestPeriod(['name' => 'Gelombang Lain', 'quota_reset_at' => null]);

    $t0 = CarbonImmutable::parse('2026-01-10 10:00:00');
    $t1 = CarbonImmutable::parse('2026-04-01 00:00:00');
    $t1After = CarbonImmutable::parse('2026-04-15 12:00:00');
    $t2 = CarbonImmutable::parse('2026-08-01 00:00:00');
    $t2After = CarbonImmutable::parse('2026-08-05 09:30:00');

    $regCycle1 = makeTestRegistration($period, $user, $category, $t0);
    $regAtReset1 = makeTestRegistration($period, $user, $category, $t1);
    $regCycle2 = makeTestRegistration($period, $user, $category, $t1After);
    $regAtReset2 = makeTestRegistration($period, $user, $category, $t2);
    $regCycle3 = makeTestRegistration($period, $user, $category, $t2After);
    makeTestRegistration($otherPeriod, $user, $category, $t2After);

    expect($period->activeCycleRegistrations())->toBeInstanceOf(HasMany::class)
        ->and($period->activeCycleRegistrations()->pluck('id')->all())->toEqualCanonicalizing([
            $regCycle1->id,
            $regAtReset1->id,
            $regCycle2->id,
            $regAtReset2->id,
            $regCycle3->id,
        ]);

    $history1 = PeriodHistory::create([
        'period_id' => $period->id,
        'label' => 'Siklus Awal',
        'name' => $period->name,
        'started_at' => null,
        'reset_at' => $t1,
    ]);

    $history2 = PeriodHistory::create([
        'period_id' => $period->id,
        'label' => 'Siklus Kedua',
        'name' => $period->name,
        'started_at' => $t1,
        'reset_at' => $t2,
    ]);

    $period->update(['quota_reset_at' => $t2]);
    $period->refresh();

    expect($period->quota_reset_at)->toBeInstanceOf(Carbon::class)
        ->and($history1->registrationsQuery())->toBeInstanceOf(HasMany::class)
        ->and($history1->registrationsQuery()->pluck('id')->all())->toBe([$regCycle1->id])
        ->and($history2->registrationsQuery()->pluck('id')->all())->toEqualCanonicalizing([
            $regAtReset1->id,
            $regCycle2->id,
        ])
        ->and($period->activeCycleRegistrations()->pluck('id')->all())->toEqualCanonicalizing([
            $regAtReset2->id,
            $regCycle3->id,
        ]);
});

test('period history registrationsQuery returns HasMany without lazy loading period and safely handles null reset_at', function () {
    $user = User::factory()->create(['role' => User::ROLE_PEMOHON]);
    $category = SubmissionCategory::create([
        'name' => 'Magang Hukum',
        'slug' => 'magang-hukum-lazy-'.uniqid(),
    ]);

    $period = makeTestPeriod(['quota_reset_at' => null]);
    $t0 = CarbonImmutable::parse('2026-01-10 10:00:00');
    $t1 = CarbonImmutable::parse('2026-04-01 00:00:00');
    $t2 = CarbonImmutable::parse('2026-05-01 00:00:00');

    $regBefore = makeTestRegistration($period, $user, $category, $t0);
    $regAfter = makeTestRegistration($period, $user, $category, $t2);

    $historyWithReset = PeriodHistory::create([
        'period_id' => $period->id,
        'label' => 'Siklus Terbatas',
        'name' => $period->name,
        'started_at' => null,
        'reset_at' => $t1,
    ])->fresh();

    $historyNullReset = new PeriodHistory([
        'period_id' => $period->id,
        'label' => 'Siklus Tanpa Batas Reset',
        'name' => $period->name,
        'started_at' => $t1,
        'reset_at' => null,
    ]);

    Model::preventLazyLoading(true);
    try {
        expect($historyWithReset->registrationsQuery())->toBeInstanceOf(HasMany::class)
            ->and($historyWithReset->registrationsQuery()->pluck('id')->all())->toBe([$regBefore->id])
            ->and($historyNullReset->registrationsQuery()->pluck('id')->all())->toBe([$regAfter->id]);
    } finally {
        Model::preventLazyLoading(false);
    }
});
