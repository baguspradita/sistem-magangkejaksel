<?php

namespace App\Http\Controllers;

use App\Models\DocumentType;
use App\Models\Pengaturan;
use App\Models\Period;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Services\ApplicantQuotaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(ApplicantQuotaService $quotaService): View
    {
        $set = Pengaturan::pluck('nilai', 'kunci');

        // Isi pengaturan; kalau kosong atau masih tulisan contoh (diawali "Isi "), pakai nilai bawaan
        $ambil = fn ($kunci, $bawaan) => (! empty($set[$kunci]) && ! str_starts_with($set[$kunci], 'Isi ')) ? $set[$kunci] : $bawaan;

        // Gambar disimpan di storage/app/public; path-nya ada di tabel pengaturans
        $gambar = function ($kunci) use ($set): ?string {
            $rawPath = trim((string) ($set[$kunci] ?? ''));
            if ($rawPath === '') {
                return null;
            }

            if (preg_match('#^(https?://|//)#i', $rawPath) === 1) {
                return $rawPath;
            }

            $normalized = ltrim($rawPath, '/');
            if (str_starts_with($normalized, 'storage/') || str_starts_with($normalized, 'images/') || str_starts_with($normalized, 'assets/')) {
                return asset($normalized);
            }

            return asset('storage/'.$normalized);
        };

        // Teks statis (bawaan di bawah). Kalau admin mengisi kuncinya di tabel pengaturans, teks bawaan diganti.
        // Format daftar: satu baris = satu butir. Untuk langkah: "Judul | Keterangan".
        $baris = fn ($kunci) => ! empty($set[$kunci])
            ? array_values(array_filter(array_map('trim', preg_split('/\R/', $set[$kunci]))))
            : [];

        $activeCategories = SubmissionCategory::where('is_active', true)
            ->with([
                'studyPrograms',
                'documentTypes' => fn ($query) => $query
                    ->where('document_types.is_active', true)
                    ->orderBy('document_types.id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $activeDocumentTypes = DocumentType::where('is_active', true)
            ->orderBy('id')
            ->get();

        $categoriesByDocumentId = $this->groupActiveCategoriesByDocumentId($activeCategories);
        $activeCategoriesCount = $activeCategories->count();

        $dokumenPersyaratan = $activeDocumentTypes
            ->map(fn (DocumentType $documentType): object => $this->buildDocumentRequirement(
                $documentType,
                $categoriesByDocumentId->get($documentType->id, collect()),
                $activeCategoriesCount,
            ))
            ->values();

        $layananTanpaKuota = $activeCategories
            ->filter(fn (SubmissionCategory $kategori): bool => $kategori->isUnlimitedQuota())
            ->pluck('name')
            ->values();
        $layananTanpaKuotaTeks = $this->formatIndonesianList($layananTanpaKuota->all());

        $persyaratanLayanan = $layananTanpaKuotaTeks !== ''
            ? "{$layananTanpaKuotaTeks}: Tanpa kuota dan periode, dapat diajukan kapan saja."
            : 'Layanan non-magang: Tanpa kuota dan periode, dapat diajukan kapan saja.';

        $krsSemester5Aktif = $activeDocumentTypes->firstWhere('slug', DocumentType::SLUG_KRS_SEMESTER_5);
        $persyaratanHukum = $krsSemester5Aktif !== null
            ? "Magang Hukum: Mahasiswa S1 Hukum yang sudah semester 5 dan mengunggah {$krsSemester5Aktif->name}."
            : 'Magang Hukum: Mahasiswa S1 Hukum yang sudah menempuh semester 5.';

        $persyaratan = $baris('persyaratan_umum') ?: [
            'Semua kategori: Mahasiswa aktif atau siswa SMA/SMK dari program studi atau jurusan yang tersedia.',
            $persyaratanHukum,
            'Magang/PKL Non-Hukum & SMA/SMK: Semester berapa pun, selama program studi atau jurusannya tersedia.',
            $persyaratanLayanan,
        ];

        $langkahBawaan = [
            'Buat akun | Daftar dengan data diri Anda.',
            'Login | Masuk untuk membuka formulir pengajuan.',
            'Pilih kategori | Formulir menyesuaikan kategori yang dipilih.',
            'Isi formulir | Lengkapi data dan unggah dokumen yang diminta.',
            'Pemeriksaan | Admin memeriksa pengajuan Anda.',
            'Cek status | Pantau hasilnya di akun Anda.',
        ];
        $langkah = array_map(function ($teks) {
            [$judul, $ket] = array_pad(array_map('trim', explode('|', $teks, 2)), 2, '');

            return ['judul' => $judul, 'ket' => $ket];
        }, $baris('petunjuk_langkah') ?: $langkahBawaan);

        // Semua periode aktif dihitung real-time via ApplicantQuotaService dan diurutkan:
        // open -> upcoming -> full -> closed. Kosongkan jika tidak ada periode aktif.
        $now = now();
        $activePeriods = Period::with('quotas.category')
            ->where('is_active', true)
            ->get();
        $snapshots = $quotaService->snapshotsForPeriods($activePeriods, approvedOnly: true);

        $periodCards = $activePeriods
            ->map(fn (Period $period): array => $this->buildPeriodCard($period, $snapshots[$period->id], $now))
            ->sort(fn (array $a, array $b): int => $this->comparePeriodCards($a, $b))
            ->values();

        $primaryCard = $periodCards->first();
        $primaryPeriod = $primaryCard !== null
            ? $activePeriods->firstWhere('id', $primaryCard['id'])
            : null;

        // Semua kategori aktif ditampilkan; kategori berkuota memakai angka real-time periode utama.
        $kategoris = $activeCategories->map(function (SubmissionCategory $kategori) use ($primaryCard, $primaryPeriod) {
            $berkuota = $kategori->hasQuotaLimit();
            $kapasitas = 0;
            $terisi = 0;
            $sisa = 0;

            if ($berkuota && $primaryCard !== null && $primaryPeriod !== null) {
                if ($kategori->isMagangHukum()) {
                    $pool = $primaryCard['pools']['law'];
                    $kapasitas = $pool['capacity'];
                    $terisi = $pool['filled'];
                    $sisa = $pool['remaining'];
                } elseif ($kategori->isMagangNonHukum()) {
                    $pool = $primaryCard['pools']['non_law'];
                    $kapasitas = $pool['capacity'];
                    $terisi = $pool['filled'];
                    $sisa = $pool['remaining'];
                } else {
                    $quota = $primaryPeriod->quotas->firstWhere('category_id', $kategori->id);
                    $kapasitas = max(0, (int) ($quota?->capacity ?? 0));
                    $terisi = (int) ($primaryCard['category_filled'][$kategori->id] ?? 0);
                    $sisa = max(0, $kapasitas - $terisi);
                }
            }

            // Objek sederhana dengan nama properti yang dipakai tampilan landing
            return (object) [
                'kode' => strtoupper(str_replace('-', '_', $kategori->slug)),
                'berkuota' => $berkuota,
                // Label kartu: Magang Hukum (S1) cukup "Magang"; "PKL" hanya untuk kategori yang mencakup D3/D4 dan SMA/SMK
                'label' => match ($kategori->slug) {
                    SubmissionCategory::SLUG_MAGANG_HUKUM => 'Magang',
                    SubmissionCategory::SLUG_MAGANG_NON_HUKUM => 'Magang / PKL',
                    default => 'Layanan',
                },
                'abstrak' => (bool) $kategori->has_abstract,
                'nama' => $kategori->name,
                'deskripsi' => $kategori->description,
                'kuota' => $kapasitas,
                'terisi' => $terisi,
                'sisa' => $sisa,
                'dokumen' => $kategori->documentTypes
                    ->map(fn (DocumentType $doc): object => $this->buildCategoryDocument($kategori, $doc))
                    ->values(),
            ];
        });

        // Ringkasan periode utama untuk bagian lain di landing (mis. FAQ jadwal) secara null-safe
        $p = $primaryCard !== null ? (object) [
            'status' => $primaryCard['status'],
            'status_periode' => $primaryCard['can_register'] ? 'DIBUKA' : 'DITUTUP',
            'periode_mulai' => $primaryCard['registration_start'],
            'periode_selesai' => $primaryCard['registration_end'],
            'jadwal_mulai' => $primaryCard['internship_start'],
            'jadwal_selesai' => $primaryCard['internship_end'],
            'kuota_hukum' => $primaryCard['pools']['law']['capacity'],
            'kuota_non_hukum_sma' => $primaryCard['pools']['non_law']['capacity'],
        ] : null;

        // Kelompokkan program studi/jurusan berdasarkan kategori magang/praktik aktif dari dashboard admin.
        $prodiPerKategori = $activeCategories
            ->filter(fn (SubmissionCategory $kategori): bool => $kategori->hasQuotaLimit())
            ->values()
            ->map(fn (SubmissionCategory $kategori): object => $this->buildStudyProgramGroup($kategori));

        return view('landing', [
            'periodCards' => $periodCards,
            'primaryCard' => $primaryCard,
            'primaryPeriod' => $primaryPeriod,
            'p' => $p,
            'kategoris' => $kategoris,
            'layananTanpaKuota' => $layananTanpaKuota,
            'layananTanpaKuotaTeks' => $layananTanpaKuotaTeks,
            'prodiPerKategori' => $prodiPerKategori,
            'nama' => $set['nama_sistem'] ?? 'SIMAGANG',
            'deskripsi' => $set['deskripsi_sistem'] ?? 'Layanan pendaftaran magang, PKL, dan penelitian secara online.',
            'instansi' => $set['nama_instansi'] ?? 'Kejaksaan Negeri Sleman',
            'alamat' => $ambil('alamat', 'Jl. Parasamya, Beran, Tridadi, Sleman'),
            'telepon' => $ambil('telepon', '0274 868535'),
            'email' => $ambil('email', 'kejarisleman.info@gmail.com'),
            // Logo bisa diganti admin lewat pengaturan gambar_logo; kalau kosong pakai logo bawaan
            'heroJudul' => $ambil('hero_judul', 'Selamat Datang di Pendaftaran Magang dan PKL'),
            'heroDeskripsi' => $ambil('hero_deskripsi', null),
            'persyaratan' => $persyaratan,
            'dokumenPersyaratan' => $dokumenPersyaratan,
            'langkah' => $langkah,
            'logo' => $gambar('gambar_logo') ?? asset('images/logo-kejaksaan.jpeg'),
            'gambarHero' => $gambar('gambar_hero'),
            'gambarTentang' => $gambar('gambar_tentang'),
        ]);
    }

    /**
     * Bentuk struktur data kartu periode dengan kuota real-time dan status pendaftaran null-safe.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function buildPeriodCard(Period $period, array $snapshot, Carbon $now): array
    {
        $lawPool = $this->buildQuotaPool('Magang Hukum', $snapshot['law']);
        $nonLawPool = $this->buildQuotaPool('Non-Hukum & SMA/SMK', $snapshot['non_law']);

        $totalCapacity = $lawPool['capacity'] + $nonLawPool['capacity'];
        $totalFilled = $lawPool['filled'] + $nonLawPool['filled'];
        $totalRemaining = $lawPool['remaining'] + $nonLawPool['remaining'];
        $totalPercent = $totalCapacity > 0
            ? min(100, (int) round(($totalFilled / $totalCapacity) * 100))
            : 0;

        $startAt = $period->registration_start_at;
        $endAt = $period->registration_end_at;
        $isUpcoming = $startAt !== null && $startAt->gt($now);
        $isWithinWindow = $period->is_active
            && $startAt !== null
            && $endAt !== null
            && $startAt->lte($now)
            && $endAt->gte($now);
        $allPoolsFull = $lawPool['is_full'] && $nonLawPool['is_full'];

        if ($isUpcoming) {
            $status = 'upcoming';
        } elseif ($isWithinWindow) {
            $status = $allPoolsFull ? 'full' : 'open';
        } else {
            $status = 'closed';
        }

        $statusLabel = match ($status) {
            'open' => 'Pendaftaran dibuka',
            'full' => 'Kuota penuh',
            'upcoming' => 'Belum dibuka',
            'closed' => 'Pendaftaran ditutup',
        };

        $daysRemaining = ($status === 'open' && $endAt !== null)
            ? max(0, (int) $now->copy()->startOfDay()->diffInDays($endAt->copy()->startOfDay(), false))
            : null;

        return [
            'id' => $period->id,
            'name' => $period->name,
            'status' => $status,
            'status_label' => $statusLabel,
            'can_register' => $status === 'open',
            'days_remaining' => $daysRemaining,
            'registration_start' => $startAt,
            'registration_end' => $endAt,
            'internship_start' => $period->internship_start_date,
            'internship_end' => $period->internship_end_date,
            'registration_start_formatted' => $this->formatIndonesianDate($startAt),
            'registration_end_formatted' => $this->formatIndonesianDate($endAt),
            'internship_start_formatted' => $this->formatIndonesianDate($period->internship_start_date),
            'internship_end_formatted' => $this->formatIndonesianDate($period->internship_end_date),
            'pools' => [
                'law' => $lawPool,
                'non_law' => $nonLawPool,
            ],
            'category_filled' => $snapshot['category_filled'] ?? [],
            'total' => [
                'capacity' => $totalCapacity,
                'filled' => $totalFilled,
                'remaining' => $totalRemaining,
                'percent' => $totalPercent,
            ],
        ];
    }

    /**
     * @param  array{capacity?: int, filled?: int, remaining?: int}  $stats
     * @return array{label: string, capacity: int, filled: int, remaining: int, percent: int, is_full: bool}
     */
    private function buildQuotaPool(string $label, array $stats): array
    {
        $capacity = max(0, (int) ($stats['capacity'] ?? 0));
        $filled = max(0, (int) ($stats['filled'] ?? 0));
        $remaining = max(0, (int) ($stats['remaining'] ?? 0));
        $percent = $capacity > 0
            ? min(100, (int) round(($filled / $capacity) * 100))
            : 0;

        return [
            'label' => $label,
            'capacity' => $capacity,
            'filled' => $filled,
            'remaining' => $remaining,
            'percent' => $percent,
            'is_full' => $remaining <= 0,
        ];
    }

    /**
     * Urutkan kartu periode: open -> upcoming -> full -> closed.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function comparePeriodCards(array $a, array $b): int
    {
        $priorityOrder = [
            'open' => 1,
            'upcoming' => 2,
            'full' => 3,
            'closed' => 4,
        ];

        $priorityA = $priorityOrder[$a['status']] ?? 5;
        $priorityB = $priorityOrder[$b['status']] ?? 5;

        if ($priorityA !== $priorityB) {
            return $priorityA <=> $priorityB;
        }

        if ($a['status'] === 'closed') {
            $endA = $a['registration_end']?->getTimestamp() ?? $a['registration_start']?->getTimestamp() ?? 0;
            $endB = $b['registration_end']?->getTimestamp() ?? $b['registration_start']?->getTimestamp() ?? 0;

            return $endB <=> $endA ?: ($b['id'] <=> $a['id']);
        }

        $startA = $a['registration_start']?->getTimestamp() ?? PHP_INT_MAX;
        $startB = $b['registration_start']?->getTimestamp() ?? PHP_INT_MAX;

        return $startA <=> $startB ?: ($a['id'] <=> $b['id']);
    }

    private function formatIndonesianDate(?Carbon $date): string
    {
        return $date ? $date->copy()->locale('id')->translatedFormat('j F Y') : '-';
    }

    /**
     * @param  array<int, string>  $items
     */
    private function formatIndonesianList(array $items): string
    {
        $clean = array_values(array_filter(array_map('trim', $items)));
        $count = count($clean);

        if ($count === 0) {
            return '';
        }

        if ($count === 1) {
            return $clean[0];
        }

        if ($count === 2) {
            return $clean[0].' dan '.$clean[1];
        }

        $last = array_pop($clean);

        return implode(', ', $clean).', dan '.$last;
    }

    /**
     * Bentuk objek grup program studi/jurusan untuk satu kategori magang/praktik aktif.
     */
    private function buildStudyProgramGroup(SubmissionCategory $kategori): object
    {
        $prodis = $kategori->studyPrograms
            ->unique('name')
            ->sortBy('name')
            ->values();

        $hasSmaSmk = $prodis->contains(
            fn (StudyProgram $program): bool => $program->kategori === StudyProgram::KATEGORI_SMA_SMK
        );
        $hasNonSmaSmk = $prodis->contains(
            fn (StudyProgram $program): bool => $program->kategori !== StudyProgram::KATEGORI_SMA_SMK
        );

        $satuan = match (true) {
            $hasSmaSmk && $hasNonSmaSmk => 'prodi & jurusan',
            $hasSmaSmk => 'jurusan',
            default => 'prodi',
        };

        $subjudul = match (true) {
            $kategori->isMagangHukum() => 'Magang',
            $kategori->isMagangNonHukum() => 'Magang / PKL',
            default => 'Program Praktik',
        };

        $ikon = match (true) {
            $kategori->isMagangHukum() => 'book',
            $kategori->isMagangNonHukum() => 'cap',
            default => 'file',
        };

        return (object) [
            'nama' => $kategori->name,
            'slug' => $kategori->slug,
            'subjudul' => $subjudul,
            'ikon' => $ikon,
            'prodis' => $prodis,
            'satuan' => $satuan,
        ];
    }

    /**
     * Bentuk ringkasan dokumen aktif yang terhubung ke satu kategori pengajuan.
     */
    private function buildCategoryDocument(SubmissionCategory $kategori, DocumentType $doc): object
    {
        $wajib = (bool) ($doc->pivot?->is_required ?? true);
        $customItems = $doc->slug === DocumentType::SLUG_DOKUMEN_PERSYARATAN
            ? $kategori->requiredDocumentItems()
            : [];
        $deskripsiItems = $customItems !== [] ? $customItems : $doc->descriptionItems();
        $deskripsi = $customItems !== []
            ? (count($customItems) === 1 ? $customItems[0] : implode("\n", $customItems))
            : (filled($doc->description) ? trim((string) $doc->description) : null);

        return (object) [
            'nama' => $doc->name,
            'slug' => $doc->slug,
            'wajib' => $wajib,
            'status' => $wajib ? 'Wajib' : 'Opsional',
            'ekstensi' => $doc->formattedAllowedExtensions(),
            'ukuran' => $doc->formattedMaxSize(),
            'deskripsi' => $deskripsi,
            'deskripsi_items' => $deskripsiItems,
        ];
    }

    /**
     * Turunkan pemetaan balik document_type_id -> daftar kategori aktif beserta status wajibnya
     * dari relasi documentTypes yang sudah di-eager-load pada $activeCategories.
     *
     * @param  Collection<int, SubmissionCategory>  $activeCategories
     * @return Collection<int, Collection<int, array{category: SubmissionCategory, is_required: bool}>>
     */
    private function groupActiveCategoriesByDocumentId(Collection $activeCategories): Collection
    {
        $grouped = [];

        foreach ($activeCategories as $kategori) {
            foreach ($kategori->documentTypes as $doc) {
                $grouped[$doc->id][$kategori->id] = [
                    'category' => $kategori,
                    'is_required' => (bool) $doc->pivot?->is_required,
                ];
            }
        }

        return collect($grouped)->map(
            fn (array $entries): Collection => collect($entries)
                ->sortBy(fn (array $entry): array => [(int) $entry['category']->sort_order, (int) $entry['category']->id])
                ->values()
        );
    }

    /**
     * Susun ringkasan dokumen aktif beserta format, ukuran maksimal, dan cakupan kategorinya.
     *
     * @param  Collection<int, array{category: SubmissionCategory, is_required: bool}>  $linkedEntries
     */
    private function buildDocumentRequirement(
        DocumentType $documentType,
        Collection $linkedEntries,
        int $activeCategoriesCount,
    ): object {
        $linkedNames = $linkedEntries
            ->map(fn (array $entry): string => $entry['category']->name)
            ->all();
        $requiredNames = $linkedEntries
            ->filter(fn (array $entry): bool => $entry['is_required'])
            ->map(fn (array $entry): string => $entry['category']->name)
            ->values()
            ->all();
        $optionalNames = $linkedEntries
            ->filter(fn (array $entry): bool => ! $entry['is_required'])
            ->map(fn (array $entry): string => $entry['category']->name)
            ->values()
            ->all();

        $appliesToAllActiveCategories = $activeCategoriesCount > 0
            && $linkedEntries->count() === $activeCategoriesCount;

        [$cakupan, $cakupanTeks] = $this->resolveDocumentScopeLabels($appliesToAllActiveCategories, $linkedNames);
        [$status, $statusVarian, $rincianKewajiban] = $this->resolveDocumentRequirementStatus($requiredNames, $optionalNames);

        return (object) [
            'id' => $documentType->id,
            'nama' => $documentType->name,
            'slug' => $documentType->slug,
            'deskripsi' => $documentType->description,
            'deskripsi_items' => $documentType->descriptionItems(),
            'ekstensi' => $documentType->formattedAllowedExtensions(),
            'ukuran' => $documentType->formattedMaxSize(),
            'semua_kategori' => $appliesToAllActiveCategories,
            'cakupan' => $cakupan,
            'cakupan_teks' => $cakupanTeks,
            'status' => $status,
            'status_varian' => $statusVarian,
            'kategori_wajib' => $requiredNames,
            'kategori_opsional' => $optionalNames,
            'rincian_kewajiban' => $rincianKewajiban,
        ];
    }

    /**
     * @param  array<int, string>  $linkedNames
     * @return array{0: string, 1: string}
     */
    private function resolveDocumentScopeLabels(bool $appliesToAllActiveCategories, array $linkedNames): array
    {
        if ($appliesToAllActiveCategories) {
            return ['Semua kategori', 'Berlaku untuk: Semua kategori'];
        }

        if ($linkedNames !== []) {
            $daftarKategori = $this->formatIndonesianList($linkedNames);

            return ['Khusus: '.$daftarKategori, 'Khusus: '.$daftarKategori];
        }

        return ['Belum dikaitkan kategori', 'Belum dikaitkan ke kategori aktif'];
    }

    /**
     * @param  array<int, string>  $requiredNames
     * @param  array<int, string>  $optionalNames
     * @return array{0: ?string, 1: string, 2: ?string}
     */
    private function resolveDocumentRequirementStatus(array $requiredNames, array $optionalNames): array
    {
        if ($requiredNames !== [] && $optionalNames === []) {
            return ['Wajib', 'required', null];
        }

        if ($optionalNames !== [] && $requiredNames === []) {
            return ['Opsional', 'optional', null];
        }

        if ($requiredNames !== [] && $optionalNames !== []) {
            $rincian = 'Wajib untuk '.$this->formatIndonesianList($requiredNames)
                .'; opsional untuk '.$this->formatIndonesianList($optionalNames).'.';

            return ['Wajib / Opsional', 'mixed', $rincian];
        }

        return [null, 'unassigned', null];
    }
}
