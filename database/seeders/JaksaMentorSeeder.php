<?php

namespace Database\Seeders;

use App\Models\JaksaMentor;
use Illuminate\Database\Seeder;

class JaksaMentorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $mentors = [
            [
                'nip' => '198001012005011001',
                'name' => 'Budi Santoso, S.H., M.H.',
                'department' => 'pidum',
                'max_mentee_capacity' => 1,
            ],
            [
                'nip' => '198203152006042002',
                'name' => 'Siti Rahmawati, S.H., M.H.',
                'department' => 'pidsus',
                'max_mentee_capacity' => 1,
            ],
            [
                'nip' => '198505202008011003',
                'name' => 'Ahmad Fauzi, S.H.',
                'department' => 'datun',
                'max_mentee_capacity' => 1,
            ],
            [
                'nip' => '198707122010011004',
                'name' => 'Hendra Kusuma, S.H.',
                'department' => 'intel',
                'max_mentee_capacity' => 1,
            ],
            [
                'nip' => '198911252012012005',
                'name' => 'Dewi Lestari, S.H., M.Kn.',
                'department' => 'barang_bukti',
                'max_mentee_capacity' => 1,
            ],
        ];

        foreach ($mentors as $mentor) {
            JaksaMentor::updateOrCreate(
                ['nip' => $mentor['nip']],
                [
                    'user_id' => null,
                    'name' => $mentor['name'],
                    'department' => $mentor['department'],
                    'max_mentee_capacity' => $mentor['max_mentee_capacity'],
                    'is_active' => true,
                ]
            );
        }
    }
}
