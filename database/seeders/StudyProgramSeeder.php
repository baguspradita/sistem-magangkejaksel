<?php

namespace Database\Seeders;

use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StudyProgramSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->doesntExist()
            || SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->doesntExist()) {
            $this->call(CategorySeeder::class);
        }

        $programs = [
            // Rumpun Ilmu Hukum (S1)
            ['name' => 'Ilmu Hukum', 'faculty' => 'Fakultas Hukum', 'kategori' => 'HUKUM'],
            ['name' => 'Hukum Bisnis', 'faculty' => 'Fakultas Hukum', 'kategori' => 'HUKUM'],
            ['name' => 'Hukum Pidana Islam', 'faculty' => 'Fakultas Syariah & Hukum', 'kategori' => 'HUKUM'],

            // Rumpun Non-Hukum (D3 - S1)
            ['name' => 'Administrasi Perkantoran', 'faculty' => 'Fakultas Ekonomi / Vokasi / Ilmu Sosial', 'kategori' => 'NON_HUKUM'],
            ['name' => 'Administrasi Publik / Administrasi Negara', 'faculty' => 'Fakultas Ilmu Sosial dan Ilmu Politik', 'kategori' => 'NON_HUKUM'],
            ['name' => 'Manajemen', 'faculty' => 'Fakultas Ekonomi dan Bisnis', 'kategori' => 'NON_HUKUM'],
            ['name' => 'Arsiparis', 'faculty' => 'Fakultas Ilmu Budaya / Vokasi / Kearsipan', 'kategori' => 'NON_HUKUM'],

            // Rumpun SMA / SMK
            ['name' => 'Manajemen Perkantoran dan Layanan Bisnis', 'faculty' => 'SMA / SMK', 'kategori' => 'SMA_SMK'],
            ['name' => 'Otomatisasi dan Tata Kelola Perkantoran', 'faculty' => 'SMA / SMK', 'kategori' => 'SMA_SMK'],
            ['name' => 'Multimedia', 'faculty' => 'SMA / SMK', 'kategori' => 'SMA_SMK'],
            ['name' => 'Administrasi Perkantoran', 'faculty' => 'SMA / SMK', 'kategori' => 'SMA_SMK'],
        ];

        DB::transaction(function () use ($programs) {
            $prodiModels = [];

            foreach ($programs as $prog) {
                $prodi = StudyProgram::updateOrCreate(
                    [
                        'name' => $prog['name'],
                        'kategori' => $prog['kategori'],
                    ],
                    [
                        'faculty' => $prog['faculty'],
                    ]
                );

                // Bersihkan duplikat dengan kombinasi (name, kategori) identik jika ada
                $duplicateIds = StudyProgram::where('name', $prog['name'])
                    ->where('kategori', $prog['kategori'])
                    ->where('id', '!=', $prodi->id)
                    ->pluck('id');

                if ($duplicateIds->isNotEmpty()) {
                    RegistrationPracticeDetail::whereIn('study_program_id', $duplicateIds)
                        ->update(['study_program_id' => $prodi->id]);

                    foreach (StudyProgram::whereIn('id', $duplicateIds)->get() as $dup) {
                        $dup->submissionCategories()->detach();
                        $dup->delete();
                    }
                }

                $prodiModels[$prog['kategori'].':'.$prog['name']] = $prodi->id;
            }

            $hukumIds = [
                $prodiModels['HUKUM:Ilmu Hukum'],
                $prodiModels['HUKUM:Hukum Bisnis'],
                $prodiModels['HUKUM:Hukum Pidana Islam'],
            ];

            $nonHukumIds = [
                $prodiModels['NON_HUKUM:Administrasi Perkantoran'],
                $prodiModels['NON_HUKUM:Administrasi Publik / Administrasi Negara'],
                $prodiModels['NON_HUKUM:Manajemen'],
                $prodiModels['NON_HUKUM:Arsiparis'],
            ];

            $smaSmkIds = [
                $prodiModels['SMA_SMK:Manajemen Perkantoran dan Layanan Bisnis'],
                $prodiModels['SMA_SMK:Otomatisasi dan Tata Kelola Perkantoran'],
                $prodiModels['SMA_SMK:Multimedia'],
                $prodiModels['SMA_SMK:Administrasi Perkantoran'],
            ];

            // Remapping & pembersihan program studi NON_HUKUM usang agar relasi lama tetap aman
            $nonHukumRemap = [
                'D3 Administrasi Perkantoran' => $prodiModels['NON_HUKUM:Administrasi Perkantoran'],
                'Administrasi Publik' => $prodiModels['NON_HUKUM:Administrasi Publik / Administrasi Negara'],
                'D3 Manajemen Informatika' => $prodiModels['NON_HUKUM:Manajemen'],
                'Teknik Informatika' => $prodiModels['NON_HUKUM:Manajemen'],
                'Sistem Informasi' => $prodiModels['NON_HUKUM:Manajemen'],
                'Ilmu Komunikasi' => $prodiModels['NON_HUKUM:Administrasi Publik / Administrasi Negara'],
                'Akuntansi' => $prodiModels['NON_HUKUM:Manajemen'],
                'D4 Akuntansi Sektor Publik' => $prodiModels['NON_HUKUM:Manajemen'],
                'D4 Teknologi Rekayasa Perangkat Lunak' => $prodiModels['NON_HUKUM:Manajemen'],
            ];

            $obsoleteNonHukum = StudyProgram::where('kategori', 'NON_HUKUM')
                ->whereNotIn('id', $nonHukumIds)
                ->get();

            foreach ($obsoleteNonHukum as $oldProdi) {
                $targetId = $nonHukumRemap[$oldProdi->name] ?? $prodiModels['NON_HUKUM:Manajemen'];

                RegistrationPracticeDetail::where('study_program_id', $oldProdi->id)
                    ->update(['study_program_id' => $targetId]);

                $oldProdi->submissionCategories()->detach();
                $oldProdi->delete();
            }

            // Remapping & pembersihan program studi SMA_SMK usang agar relasi lama tetap aman
            $smaSmkRemap = [
                'Otomatisasi & Tata Kelola Perkantoran' => $prodiModels['SMA_SMK:Otomatisasi dan Tata Kelola Perkantoran'],
                'SMK Administrasi Perkantoran' => $prodiModels['SMA_SMK:Administrasi Perkantoran'],
                'Akuntansi & Keuangan Lembaga' => $prodiModels['SMA_SMK:Manajemen Perkantoran dan Layanan Bisnis'],
                'SMK Akuntansi dan Keuangan Lembaga' => $prodiModels['SMA_SMK:Manajemen Perkantoran dan Layanan Bisnis'],
                'Rekayasa Perangkat Lunak' => $prodiModels['SMA_SMK:Multimedia'],
                'SMK Rekayasa Perangkat Lunak (RPL)' => $prodiModels['SMA_SMK:Multimedia'],
                'Teknik Komputer & Jaringan' => $prodiModels['SMA_SMK:Multimedia'],
                'SMK Teknik Komputer dan Jaringan (TKJ)' => $prodiModels['SMA_SMK:Multimedia'],
            ];

            $obsoleteSmaSmk = StudyProgram::where('kategori', 'SMA_SMK')
                ->whereNotIn('id', $smaSmkIds)
                ->get();

            foreach ($obsoleteSmaSmk as $oldProdi) {
                $targetId = $smaSmkRemap[$oldProdi->name] ?? $prodiModels['SMA_SMK:Administrasi Perkantoran'];

                RegistrationPracticeDetail::where('study_program_id', $oldProdi->id)
                    ->update(['study_program_id' => $targetId]);

                $oldProdi->submissionCategories()->detach();
                $oldProdi->delete();
            }

            // Relasikan ke kategori baku Kejaksaan
            $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
            if ($magangHukum) {
                $magangHukum->studyPrograms()->sync($hukumIds);
            }

            $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
            if ($magangNonHukum) {
                $magangNonHukum->studyPrograms()->sync(array_merge($nonHukumIds, $smaSmkIds));
            }

            $penelitian = SubmissionCategory::whereIn('slug', ['penelitian', 'penelitian-riset'])->first();
            if ($penelitian) {
                $penelitian->studyPrograms()->syncWithoutDetaching(array_merge($hukumIds, $nonHukumIds));
            }

            $penkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->first();
            if ($penkum) {
                $penkum->studyPrograms()->syncWithoutDetaching(array_merge($hukumIds, $nonHukumIds, $smaSmkIds));
            }

            $pengadilanSemu = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->first();
            if ($pengadilanSemu) {
                $pengadilanSemu->studyPrograms()->syncWithoutDetaching($hukumIds);
            }
        });
    }
}
