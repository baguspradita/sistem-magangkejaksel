<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Seed 6 bidang resmi Kejaksaan Negeri Sleman.
     */
    public function run(): void
    {
        $departments = [
            [
                'slug' => 'pidum',
                'name' => 'Tindak Pidana Umum',
                'abbreviation' => 'PIDUM',
                'description' => 'Penanganan perkara tindak pidana umum, prapenuntutan, penuntutan, dan pelaksanaan putusan pengadilan pidana umum.',
                'target_quota' => 2,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'pidsus',
                'name' => 'Tindak Pidana Khusus',
                'abbreviation' => 'PIDSUS',
                'description' => 'Penyelidikan, penyidikan, prapenuntutan, dan penuntutan perkara tindak pidana khusus seperti korupsi dan tindak pidana tertentu.',
                'target_quota' => 3,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'datun',
                'name' => 'Perdata dan Tata Usaha Negara',
                'abbreviation' => 'DATUN',
                'description' => 'Penegakan hukum, bantuan hukum, pertimbangan hukum, dan tindakan hukum lain di bidang perdata dan tata usaha negara.',
                'target_quota' => 2,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'intel',
                'name' => 'Intelijen',
                'abbreviation' => 'INTEL',
                'description' => 'Penyelenggaraan fungsi intelijen yustisial, pengamanan pembangunan strategis, pengawasan aliran kepercayaan, dan penerangan hukum.',
                'target_quota' => 2,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'slug' => 'barang-bukti',
                'name' => 'Pengelolaan Barang Bukti & Barang Rampasan',
                'abbreviation' => 'PB3R',
                'description' => 'Pengelolaan barang bukti, barang sitaan, dan barang rampasan negara serta pemusnahan atau lelang eksekusi.',
                'target_quota' => 1,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'slug' => 'pembinaan',
                'name' => 'Sub Bagian Pembinaan',
                'abbreviation' => 'PEMBINAAN',
                'description' => 'Pengelolaan administrasi kepegawaian, keuangan, perlengkapan, persuratan, dan tata usaha kejaksaan.',
                'target_quota' => 4,
                'is_active' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(
                ['slug' => $department['slug']],
                $department
            );
        }
    }
}
