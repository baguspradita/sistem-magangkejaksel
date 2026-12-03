<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            DocumentTypeSeeder::class,
            StudyProgramSeeder::class,
            DepartmentSeeder::class,
            JaksaMentorSeeder::class,
            SiteSettingSeeder::class,
            PeriodSeeder::class,
        ]);

        if (! app()->runningUnitTests() && app()->environment('local')) {
            $this->call(ComprehensiveFeatureSeeder::class);
        }
    }
}
