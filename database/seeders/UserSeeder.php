<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        // 1. Super Admin
        User::updateOrCreate(
            ['email' => 'admin@kejaksaan.go.id'],
            [
                'name' => 'Super Admin Kejari Sleman',
                'password' => Hash::make('password'),
                'phone_number' => '081234567890',
                'role' => User::ROLE_SUPER_ADMIN,
                'must_change_password' => false,
                'is_active' => true,
            ]
        );

        // 2. Admin Staf (akses operasional & master data tanpa manajemen pengguna staf)
        User::updateOrCreate(
            ['email' => 'admin.staf@kejaksaan.go.id'],
            [
                'name' => 'Admin Staf Kejari Sleman',
                'password' => Hash::make('password'),
                'phone_number' => '081234567891',
                'role' => User::ROLE_ADMIN,
                'must_change_password' => false,
                'is_active' => true,
            ]
        );

        // 3. Sample Pemohon
        User::updateOrCreate(
            ['email' => 'pemohon@mahasiswa.ac.id'],
            [
                'name' => 'Rian Pratama',
                'password' => Hash::make('password'),
                'phone_number' => '081987654321',
                'role' => User::ROLE_PEMOHON,
                'must_change_password' => false,
                'is_active' => true,
            ]
        );
    }
}
