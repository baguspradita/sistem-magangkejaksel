<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use App\Models\SubmissionCategory;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultPersyaratanDescription = implode("\n", [
            'Surat Pengantar dari Kampus / Sekolah',
            'Daftar Riwayat Hidup (CV)',
            'Kartu Identitas (KTP / KTM / Kartu Pelajar)',
            'Transkrip Nilai Sementara (khusus Magang / PKL)',
            'Proposal Penelitian (khusus Penelitian)',
        ]);

        $dokumenPersyaratan = DocumentType::firstOrCreate(
            ['slug' => DocumentType::SLUG_DOKUMEN_PERSYARATAN],
            [
                'name' => 'Dokumen Persyaratan (PDF Gabungan)',
                'description' => $defaultPersyaratanDescription,
                'max_size_kb' => 10240,
                'allowed_extensions' => 'pdf',
                'is_active' => true,
            ]
        );

        // Perbarui teks paragraf bawaan lama ke daftar multi-baris tanpa menimpa perubahan admin
        if (
            ! $dokumenPersyaratan->wasRecentlyCreated
            && str_starts_with(trim((string) $dokumenPersyaratan->description), 'Gabungkan seluruh berkas persyaratan')
        ) {
            $dokumenPersyaratan->update(['description' => $defaultPersyaratanDescription]);
        }

        $krsSemester5 = DocumentType::firstOrCreate(
            ['slug' => DocumentType::SLUG_KRS_SEMESTER_5],
            [
                'name' => 'KRS Semester 5',
                'description' => 'Kartu Rencana Studi (KRS) Semester 5 aktif (wajib khusus mahasiswa S1 Magang Hukum).',
                'max_size_kb' => 2048,
                'allowed_extensions' => 'pdf,jpg,jpeg,png',
                'is_active' => true,
            ]
        );

        // Nonaktifkan & lepas relasi tipe dokumen lama tanpa menghapus record agar histori registration_documents tetap aman
        $legacyDocs = DocumentType::whereIn('slug', [
            'surat-pengantar',
            'cv',
            'kartu-identitas',
            'transkrip-nilai',
            'proposal-penelitian',
            'pas-foto',
        ])->get();

        foreach ($legacyDocs as $legacyDoc) {
            if ($legacyDoc->is_active) {
                $legacyDoc->update(['is_active' => false]);
            }
            $legacyDoc->categories()->detach();
        }

        // Relasikan dokumen ke kategori (category_documents) menggunakan sync()
        $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
        if ($magangHukum) {
            $magangHukum->documentTypes()->sync([
                $dokumenPersyaratan->id => ['is_required' => true],
                $krsSemester5->id => ['is_required' => true],
            ]);
        }

        SubmissionCategory::whereIn('slug', [
            SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
            SubmissionCategory::SLUG_PENELITIAN,
            'penelitian-riset',
            SubmissionCategory::SLUG_PENKUM_LUHKUM,
            SubmissionCategory::SLUG_PENGADILAN_SEMU,
        ])->get()->each(function (SubmissionCategory $category) use ($dokumenPersyaratan): void {
            $category->documentTypes()->sync([
                $dokumenPersyaratan->id => ['is_required' => true],
            ]);
        });

        // Bersihkan tipe dokumen usang khusus Penkum/Luhkum & Pengadilan Semu jika tersisa di DB
        $obsoleteDocTypes = DocumentType::whereIn('slug', ['materi-paparan', 'skenario-sidang'])->get();
        foreach ($obsoleteDocTypes as $obsoleteDoc) {
            $obsoleteDoc->categories()->detach();
            $obsoleteDoc->registrationDocuments()->delete();
            $obsoleteDoc->delete();
        }
    }
}
