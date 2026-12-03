<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'key' => 'site_title',
                'label' => 'Judul Situs Portal Magang',
                'value' => 'Sistem Informasi Pendaftaran Magang Kejaksaan Negeri Sleman',
                'asset_path' => null,
                'group' => 'general',
            ],
            [
                'key' => 'hero_headline',
                'label' => 'Judul Hero Landing Page',
                'value' => 'Wujudkan Pengalaman Praktik Hukum Profesional Bersama Kejaksaan Negeri Sleman',
                'asset_path' => null,
                'group' => 'hero',
            ],
            [
                'key' => 'hero_subheadline',
                'label' => 'Subjudul Hero Landing Page',
                'value' => 'Platform pendaftaran daring terpadu untuk Magang MBKM, Riset Skripsi, dan PKL di lingkungan Kejari Sleman dengan prinsip transparan dan akuntabel.',
                'asset_path' => null,
                'group' => 'hero',
            ],
            [
                'key' => 'announcement_banner',
                'label' => 'Pengumuman Berjalan',
                'value' => 'Pendaftaran Magang Periode Semester Gasal 2026/2027 telah dibuka! Kuota berbasis First-Come First-Served.',
                'asset_path' => null,
                'group' => 'announcement',
            ],
            [
                'key' => 'contact_email',
                'label' => 'Email Kontak Resmi',
                'value' => 'kejari.sleman@kejaksaan.go.id',
                'asset_path' => null,
                'group' => 'general',
            ],
            [
                'key' => 'contact_phone',
                'label' => 'Telepon / WhatsApp',
                'value' => '(0274) 868-456',
                'asset_path' => null,
                'group' => 'general',
            ],
            [
                'key' => 'contact_address',
                'label' => 'Alamat Kantor',
                'value' => 'Jl. Parasamya No. 6, Beran, Tridadi, Kec. Sleman, Kabupaten Sleman, D.I. Yogyakarta 55511',
                'asset_path' => null,
                'group' => 'general',
            ],
        ];

        foreach ($settings as $setting) {
            SiteSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
