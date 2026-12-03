<?php

namespace Database\Seeders;

use App\Models\Period;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\SubmissionCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Magang Hukum',
                'slug' => SubmissionCategory::SLUG_MAGANG_HUKUM,
                'description' => 'Program Magang khusus Mahasiswa S1 rumpun Ilmu Hukum (didampingi Jaksa Pembimbing).',
                'required_document_items' => [
                    'Surat Pengantar dari Kampus',
                    'Daftar Riwayat Hidup (CV)',
                    'Kartu Identitas (KTP / KTM)',
                    'Transkrip Nilai Sementara',
                ],
                'has_abstract' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Magang/PKL Non-Hukum & SMA/SMK',
                'slug' => SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
                'description' => 'Program Magang (Mahasiswa S1 Non-Hukum) serta PKL (Mahasiswa D3/D4 dan Siswa SMA/SMK) dengan penempatan/rotasi manual antar bidang tanpa Jaksa Pembimbing.',
                'required_document_items' => [
                    'Surat Pengantar dari Kampus / Sekolah',
                    'Daftar Riwayat Hidup (CV)',
                    'Kartu Identitas (KTP / KTM / Kartu Pelajar)',
                    'Transkrip Nilai / Rapor Sementara',
                ],
                'has_abstract' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Penelitian',
                'slug' => SubmissionCategory::SLUG_PENELITIAN,
                'description' => 'Layanan penelitian akademik, pengambilan data perkara, wawancara narasumber Jaksa, dan riset ilmiah hukum di lingkungan Kejaksaan Negeri Sleman.',
                'required_document_items' => [
                    'Surat Pengantar / Izin Penelitian dari Kampus',
                    'Daftar Riwayat Hidup (CV)',
                    'Kartu Identitas (KTP / KTM)',
                    'Proposal Penelitian',
                ],
                'has_abstract' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Penerangan & Penyuluhan Hukum (Penkum / Luhkum)',
                'slug' => SubmissionCategory::SLUG_PENKUM_LUHKUM,
                'description' => 'Layanan kegiatan penerangan hukum dan penyuluhan hukum (Jaksa Masuk Sekolah, Jaksa Menyapa, pembinaan masyarakat taat hukum).',
                'required_document_items' => [
                    'Surat/proposal kegiatan',
                    'Daftar peserta dan/atau susunan acara kegiatan sesuai tema yang diangkat',
                ],
                'has_abstract' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Pendampingan Pengadilan Semu',
                'slug' => SubmissionCategory::SLUG_PENGADILAN_SEMU,
                'description' => 'Layanan bimbingan teknis dan simulasi persidangan semu (moot court) bagi mahasiswa Fakultas Hukum.',
                'required_document_items' => [
                    'Surat Permohonan Resmi dari Kampus / Sekolah',
                    'Daftar Peserta & Jadwal Kegiatan',
                ],
                'has_abstract' => false,
                'is_active' => true,
                'sort_order' => 5,
            ],
        ];

        DB::transaction(function () use ($categories) {
            $seeded = [];
            foreach ($categories as $cat) {
                $defaultRequiredItems = $cat['required_document_items'];
                unset($cat['required_document_items']);

                $category = SubmissionCategory::updateOrCreate(
                    ['slug' => $cat['slug']],
                    $cat
                );

                // Hanya isi default bila kategori baru atau kolom masih null agar editan Admin tidak tertimpa
                if ($category->wasRecentlyCreated || $category->required_document_items === null) {
                    $category->update(['required_document_items' => $defaultRequiredItems]);
                }

                $seeded[$cat['slug']] = $category;
            }

            $magangHukum = $seeded[SubmissionCategory::SLUG_MAGANG_HUKUM];
            $magangNonHukum = $seeded[SubmissionCategory::SLUG_MAGANG_NON_HUKUM];
            $penelitian = $seeded[SubmissionCategory::SLUG_PENELITIAN];

            // Migrasikan pkl-smk -> magang-pkl-non-hukum
            if ($oldPklSmk = SubmissionCategory::where('slug', 'pkl-smk')->first()) {
                $this->migrateCategoryDirectly($oldPklSmk, $magangNonHukum, true);
            }

            // Migrasikan magang-pkl dan magang-reguler -> pisahkan ke magang-hukum / magang-pkl-non-hukum
            $legacyMagangSlugs = ['magang-pkl', 'magang-reguler'];
            foreach ($legacyMagangSlugs as $legacySlug) {
                if (! $oldMagang = SubmissionCategory::where('slug', $legacySlug)->first()) {
                    continue;
                }

                $registrations = Registration::with([
                    'category',
                    'practiceDetail.studyProgram',
                    'activityDetail',
                    'applicantProfile',
                ])->where('category_id', $oldMagang->id)->get();

                foreach ($registrations as $registration) {
                    $targetCategoryId = $registration->isHukumMagang()
                        ? $magangHukum->id
                        : $magangNonHukum->id;

                    Registration::whereKey($registration->id)->update([
                        'category_id' => $targetCategoryId,
                    ]);
                }

                $oldQuotas = Quota::where('category_id', $oldMagang->id)->get();
                foreach ($oldQuotas as $oldQuota) {
                    $period = Period::find($oldQuota->period_id);
                    $hukumCapacity = min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) ($period?->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA)));
                    $nonHukumCapacity = min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) ($period?->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA)));

                    Quota::firstOrCreate(
                        ['period_id' => $oldQuota->period_id, 'category_id' => $magangHukum->id],
                        ['capacity' => $hukumCapacity, 'filled' => 0]
                    );
                    Quota::firstOrCreate(
                        ['period_id' => $oldQuota->period_id, 'category_id' => $magangNonHukum->id],
                        ['capacity' => $nonHukumCapacity, 'filled' => 0]
                    );

                    Quota::syncFilled($oldQuota->period_id, $magangHukum->id);
                    Quota::syncFilled($oldQuota->period_id, $magangNonHukum->id);

                    $oldQuota->delete();
                }

                $this->copyDocumentRequirements($oldMagang, $magangHukum);
                $this->copyDocumentRequirements($oldMagang, $magangNonHukum);
            }

            // Migrasikan seluruh kategori aktivitas lama yang sudah tidak dipakai (penelitian-riset, studi-lapangan) ke Penelitian
            $legacyActivitySlugs = ['penelitian-riset', 'studi-lapangan'];
            foreach ($legacyActivitySlugs as $legacyActivitySlug) {
                if ($oldActivity = SubmissionCategory::where('slug', $legacyActivitySlug)->first()) {
                    $migratedRegIds = Registration::where('category_id', $oldActivity->id)->pluck('id');
                    if ($migratedRegIds->isNotEmpty()) {
                        RegistrationActivityDetail::whereIn('registration_id', $migratedRegIds)
                            ->where('jenis_kegiatan', '!=', 'PENELITIAN')
                            ->update(['jenis_kegiatan' => 'PENELITIAN']);
                    }
                    $this->migrateCategoryDirectly($oldActivity, $penelitian, false);
                }
            }

            // Pastikan hanya kategori baku Kejaksaan yang ada
            SubmissionCategory::whereNotIn('slug', array_column($categories, 'slug'))->delete();
        });
    }

    private function migrateCategoryDirectly(SubmissionCategory $source, SubmissionCategory $target, bool $capToMaxMagang): void
    {
        Registration::where('category_id', $source->id)->update(['category_id' => $target->id]);

        $oldQuotas = Quota::where('category_id', $source->id)->get();
        foreach ($oldQuotas as $oldQuota) {
            $capacity = $capToMaxMagang
                ? min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) $oldQuota->capacity))
                : max(0, (int) $oldQuota->capacity);

            Quota::firstOrCreate(
                ['period_id' => $oldQuota->period_id, 'category_id' => $target->id],
                ['capacity' => $capacity, 'filled' => 0]
            );
            Quota::syncFilled($oldQuota->period_id, $target->id);
            $oldQuota->delete();
        }

        $this->copyDocumentRequirements($source, $target);
    }

    private function copyDocumentRequirements(SubmissionCategory $source, SubmissionCategory $target): void
    {
        $docPivots = $source->documentTypes()->get()->mapWithKeys(function ($doc) {
            return [$doc->id => ['is_required' => (bool) $doc->pivot->is_required]];
        })->all();

        if (! empty($docPivots)) {
            $target->documentTypes()->syncWithoutDetaching($docPivots);
        }
    }
}
