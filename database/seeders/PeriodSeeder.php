<?php

namespace Database\Seeders;

use App\Models\Period;
use App\Models\Quota;
use App\Models\SubmissionCategory;
use Illuminate\Database\Seeder;

class PeriodSeeder extends Seeder
{
    private const DEFAULT_POOL_CAPACITY = 25;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $periods = [
            'gelombang-1-gasal-2026-2027' => [
                'name' => 'Gelombang 1 - Semester Gasal 2026/2027',
                'registration_start_at' => now()->startOfMonth(),
                'registration_end_at' => now()->addMonths(2)->endOfMonth(),
                'internship_start_date' => now()->addMonths(2)->startOfMonth()->toDateString(),
                'internship_end_date' => now()->addMonths(5)->endOfMonth()->toDateString(),
                'is_active' => true,
                'kuota_hukum' => self::DEFAULT_POOL_CAPACITY,
                'kuota_non_hukum_sma' => self::DEFAULT_POOL_CAPACITY,
            ],
            'gelombang-2-genap-2026-2027' => [
                'name' => 'Gelombang 2 - Semester Genap 2026/2027',
                'registration_start_at' => now()->addMonths(6)->startOfMonth(),
                'registration_end_at' => now()->addMonths(8)->endOfMonth(),
                'internship_start_date' => now()->addMonths(9)->startOfMonth()->toDateString(),
                'internship_end_date' => now()->addMonths(12)->endOfMonth()->toDateString(),
                'is_active' => false,
                'kuota_hukum' => self::DEFAULT_POOL_CAPACITY,
                'kuota_non_hukum_sma' => self::DEFAULT_POOL_CAPACITY,
            ],
        ];

        $categories = SubmissionCategory::whereIn('slug', [
            SubmissionCategory::SLUG_MAGANG_HUKUM,
            SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
        ])->get()->keyBy('slug');

        $activitySlugs = SubmissionCategory::allActivitySlugs();

        foreach ($periods as $slug => $attributes) {
            $period = Period::updateOrCreate(
                ['slug' => $slug],
                $attributes
            );

            $quotas = [
                SubmissionCategory::SLUG_MAGANG_HUKUM => $attributes['kuota_hukum'],
                SubmissionCategory::SLUG_MAGANG_NON_HUKUM => $attributes['kuota_non_hukum_sma'],
            ];

            foreach ($quotas as $catSlug => $capacity) {
                $cat = $categories->get($catSlug);
                if (! $cat) {
                    continue;
                }

                Quota::updateOrCreate(
                    [
                        'period_id' => $period->id,
                        'category_id' => $cat->id,
                    ],
                    [
                        'capacity' => $capacity,
                    ]
                );

                Quota::syncFilled($period->id, $cat->id);
            }

            // Hapus alokasi kuota periode untuk kategori non-magang (Penelitian, Penkum, Pengadilan Semu) karena tanpa batasan kuota & periode
            Quota::where('period_id', $period->id)
                ->whereHas('category', fn ($q) => $q->whereIn('slug', $activitySlugs))
                ->delete();
        }
    }
}
