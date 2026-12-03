<?php

use App\Models\DocumentType;
use App\Models\Pengaturan;
use App\Models\Period;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\ApplicantQuotaService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\StudyProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function createLandingPeriod(array $attributes = []): Period
{
    return Period::query()->create(array_merge([
        'name' => 'Gelombang Uji 2026',
        'slug' => 'gelombang-uji-2026-'.uniqid(),
        'registration_start_at' => now()->subDays(3),
        'registration_end_at' => now()->addDays(10),
        'internship_start_date' => today()->addMonth(),
        'internship_end_date' => today()->addMonths(3),
        'is_active' => true,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ], $attributes));
}

function createPracticeRegistration(
    Period $period,
    SubmissionCategory $category,
    string $quotaGroup,
    string $status = 'diajukan',
    int $jumlahPeserta = 1
): void {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);

    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-LAND-'.strtoupper(uniqid()),
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => $status,
        'submitted_at' => now(),
    ]);

    $registration->practiceDetail()->create([
        'study_program' => $quotaGroup === 'HUKUM' ? 'Ilmu Hukum' : 'Manajemen',
        'study_program_category' => $quotaGroup,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'jumlah_peserta' => $jumlahPeserta,
        'tujuan' => 'Uji landing real-time',
    ]);
}

test('landing menghitung kuota real-time hanya dari peserta disetujui dan mengabaikan quotas.filled yang stale', function () {
    $this->seed(CategorySeeder::class);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $nonHukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $period = createLandingPeriod([
        'name' => 'Gelombang Real-Time 2026',
        'kuota_hukum' => 10,
        'kuota_non_hukum_sma' => 8,
    ]);

    // Sengaja buat nilai filled = 0 (stale) di tabel quotas
    Quota::query()->create([
        'period_id' => $period->id,
        'category_id' => $hukumCat->id,
        'capacity' => 10,
        'filled' => 0,
    ]);
    Quota::query()->create([
        'period_id' => $period->id,
        'category_id' => $nonHukumCat->id,
        'capacity' => 8,
        'filled' => 0,
    ]);

    // Status disetujui (APPROVED_STATUSES) harus dihitung berdasarkan jumlah_peserta
    createPracticeRegistration($period, $hukumCat, 'HUKUM', 'disetujui', 2);
    createPracticeRegistration($period, $hukumCat, 'HUKUM', 'penempatan', 1);
    createPracticeRegistration($period, $nonHukumCat, 'NON_HUKUM', 'berlangsung', 2);
    createPracticeRegistration($period, $nonHukumCat, 'NON_HUKUM', 'selesai', 1);

    // Status belum disetujui / ditolak tidak boleh dihitung pada landing page
    foreach (['draft', 'diajukan', 'perlu_perbaikan', 'terverifikasi', 'ditolak'] as $nonApprovedStatus) {
        createPracticeRegistration($period, $hukumCat, 'HUKUM', $nonApprovedStatus, 2);
        createPracticeRegistration($period, $nonHukumCat, 'NON_HUKUM', $nonApprovedStatus, 2);
    }

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    $response->assertSee('Gelombang Real-Time 2026')
        ->assertSee('33%')
        ->assertSee('3/10')
        ->assertSee('Sisa 7')
        ->assertSee('3/8')
        ->assertSee('Sisa 5');

    expect($html)
        ->not->toContain('<dt><i></i>Pendaftar</dt>')
        ->not->toContain('<dt>Terdaftar</dt>')
        ->toMatch('/<div class="pp-ring"[^>]*>\s*<div><strong>33%<\/strong><span>disetujui<\/span><\/div>\s*<\/div>/')
        ->toMatch('/<dl class="pp-legend">.*?Kuota<\/dt><dd>18<\/dd>.*?Disetujui<\/dt><dd>6<\/dd>.*?Sisa kuota<\/dt><dd>12<\/dd>.*?<\/dl>/s')
        ->toMatch('/Magang Hukum.*?3\/10.*?Sisa 7/s')
        ->toMatch('/Non-Hukum &amp; SMA\/SMK.*?3\/8.*?Sisa 5/s')
        ->toMatch('/<h3>Magang Hukum<\/h3>.*?<dl class="cat-stats">.*?10<\/dd><dt>Kuota<\/dt>.*?3<\/dd><dt>Disetujui<\/dt>.*?7<\/dd><dt>Sisa<\/dt>.*?<\/dl>/s')
        ->toMatch('/<h3>Magang\/PKL Non-Hukum &amp; SMA\/SMK<\/h3>.*?<dl class="cat-stats">.*?8<\/dd><dt>Kuota<\/dt>.*?3<\/dd><dt>Disetujui<\/dt>.*?5<\/dd><dt>Sisa<\/dt>.*?<\/dl>/s');
});

test('landing mengabaikan seluruh status non-disetujui pada card Hukum dan Non-Hukum tanpa mengganggu reservasi snapshot default', function () {
    $this->seed(CategorySeeder::class);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $nonHukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $period = createLandingPeriod([
        'name' => 'Gelombang Hanya Non-Disetujui',
        'kuota_hukum' => 5,
        'kuota_non_hukum_sma' => 5,
    ]);

    foreach (['draft', 'diajukan', 'perlu_perbaikan', 'terverifikasi', 'ditolak'] as $status) {
        createPracticeRegistration($period, $hukumCat, 'HUKUM', $status, 2);
        createPracticeRegistration($period, $nonHukumCat, 'NON_HUKUM', $status, 2);
    }

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    $response->assertSee('Gelombang Hanya Non-Disetujui')
        ->assertSee('Pendaftaran dibuka')
        ->assertSee('Daftar Sekarang')
        ->assertSee('0/5')
        ->assertSee('Sisa 5');

    expect($html)
        ->toMatch('/<div class="pp-ring"[^>]*>\s*<div><strong>0%<\/strong><span>disetujui<\/span><\/div>\s*<\/div>/')
        ->toMatch('/<dl class="pp-legend">.*?Kuota<\/dt><dd>10<\/dd>.*?Disetujui<\/dt><dd>0<\/dd>.*?Sisa kuota<\/dt><dd>10<\/dd>.*?<\/dl>/s')
        ->toMatch('/<h3>Magang Hukum<\/h3>.*?<dl class="cat-stats">.*?5<\/dd><dt>Kuota<\/dt>.*?0<\/dd><dt>Disetujui<\/dt>.*?5<\/dd><dt>Sisa<\/dt>.*?<\/dl>/s')
        ->toMatch('/<h3>Magang\/PKL Non-Hukum &amp; SMA\/SMK<\/h3>.*?<dl class="cat-stats">.*?5<\/dd><dt>Kuota<\/dt>.*?0<\/dd><dt>Disetujui<\/dt>.*?5<\/dd><dt>Sisa<\/dt>.*?<\/dl>/s');

    $quotaService = app(ApplicantQuotaService::class);
    $occupyingSnapshot = $quotaService->snapshot($period);
    $approvedSnapshot = $quotaService->snapshot($period, approvedOnly: true);

    expect($occupyingSnapshot['law']['filled'])->toBe(6)
        ->and($occupyingSnapshot['non_law']['filled'])->toBe(6)
        ->and($approvedSnapshot['law']['filled'])->toBe(0)
        ->and($approvedSnapshot['non_law']['filled'])->toBe(0)
        ->and(Registration::APPROVED_STATUSES)->toBe(['disetujui', 'penempatan', 'berlangsung', 'selesai']);
});

test('landing menampilkan status open dengan sisa hari dan tombol Daftar Sekarang', function () {
    $this->travelTo(Carbon::parse('2026-11-20 10:00:00', 'Asia/Jakarta'));
    $this->seed(CategorySeeder::class);

    createLandingPeriod([
        'name' => 'Gelombang Dibuka',
        'registration_start_at' => now()->subDay(),
        'registration_end_at' => now()->addDays(5),
        'kuota_hukum' => 10,
        'kuota_non_hukum_sma' => 10,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Gelombang Dibuka')
        ->assertSee('Pendaftaran dibuka')
        ->assertSee('Sisa 5 hari')
        ->assertSee('Daftar Sekarang');
});

test('landing menampilkan status upcoming tanpa sisa hari dan tanpa tombol Daftar Sekarang', function () {
    $this->seed(CategorySeeder::class);

    createLandingPeriod([
        'name' => 'Gelombang Mendatang',
        'registration_start_at' => now()->addDays(5),
        'registration_end_at' => now()->addDays(20),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Gelombang Mendatang')
        ->assertSee('Belum dibuka')
        ->assertDontSee('Daftar Sekarang')
        ->assertDontSee('Hari terakhir')
        ->assertDontSee('pp-days', false);
});

test('landing menampilkan status full hanya ketika total peserta disetujui mencapai kapasitas kedua pool', function () {
    $this->seed(CategorySeeder::class);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $nonHukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $period = createLandingPeriod([
        'name' => 'Gelombang Penuh',
        'kuota_hukum' => 2,
        'kuota_non_hukum_sma' => 2,
    ]);

    // Pendaftar belum disetujui di pool Hukum tidak boleh memicu status full
    createPracticeRegistration($period, $hukumCat, 'HUKUM', 'diajukan', 2);
    createPracticeRegistration($period, $hukumCat, 'HUKUM', 'terverifikasi', 1);
    createPracticeRegistration($period, $nonHukumCat, 'NON_HUKUM', 'disetujui', 2);

    $this->get('/')
        ->assertOk()
        ->assertSee('Gelombang Penuh')
        ->assertSee('Pendaftaran dibuka')
        ->assertSee('Daftar Sekarang')
        ->assertSee('0/2')
        ->assertSee('2/2');

    // Setelah pool Hukum juga terpenuhi oleh peserta disetujui, periode menjadi full
    createPracticeRegistration($period, $hukumCat, 'HUKUM', 'penempatan', 2);

    $this->get('/')
        ->assertOk()
        ->assertSee('Gelombang Penuh')
        ->assertSee('Kuota penuh')
        ->assertSee('Kuota magang/PKL sudah penuh.')
        ->assertSee('100%')
        ->assertDontSee('Daftar Sekarang')
        ->assertDontSee('pp-days', false);
});

test('landing menampilkan status closed ketika periode sudah berakhir tanpa tombol Daftar Sekarang', function () {
    $this->seed(CategorySeeder::class);

    createLandingPeriod([
        'name' => 'Gelombang Berakhir',
        'registration_start_at' => now()->subMonths(2),
        'registration_end_at' => now()->subDay(),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Gelombang Berakhir')
        ->assertSee('Pendaftaran ditutup')
        ->assertSee('Pendaftaran magang/PKL sedang ditutup.')
        ->assertDontSee('Daftar Sekarang')
        ->assertDontSee('pp-days', false);
});

test('landing menampilkan rincian 2 pool saat salah satu pool penuh dan pool lainnya masih tersedia', function () {
    $this->seed(CategorySeeder::class);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $nonHukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $period = createLandingPeriod([
        'name' => 'Gelombang Parsial Penuh',
        'kuota_hukum' => 2,
        'kuota_non_hukum_sma' => 5,
    ]);

    createPracticeRegistration($period, $hukumCat, 'HUKUM', 'disetujui', 2);
    createPracticeRegistration($period, $nonHukumCat, 'NON_HUKUM', 'berlangsung', 1);
    createPracticeRegistration($period, $nonHukumCat, 'NON_HUKUM', 'diajukan', 2);

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    $response->assertSee('Pendaftaran dibuka')
        ->assertSee('Daftar Sekarang')
        ->assertSee('Magang Hukum')
        ->assertSee('Non-Hukum & SMA/SMK')
        ->assertSee('Magang/PKL Non-Hukum & SMA/SMK')
        ->assertSee('2/2')
        ->assertSee('1/5');

    expect($html)
        ->toMatch('/Magang Hukum.*?Penuh.*?2\/2.*?Sisa 0/s')
        ->toMatch('/Non-Hukum &amp; SMA\/SMK.*?Tersedia.*?1\/5.*?Sisa 4/s')
        ->toMatch('/Magang Hukum.*?Kuota penuh/s')
        ->toMatch('/Magang\/PKL Non-Hukum &amp; SMA\/SMK.*?Pilih/s');
});

test('landing menampilkan beberapa periode aktif sesuai urutan prioritas dan empty state saat tidak ada periode aktif', function () {
    $this->seed(CategorySeeder::class);

    // Tidak ada periode aktif sama sekali (hanya ada periode nonaktif)
    createLandingPeriod([
        'name' => 'Gelombang Nonaktif Tersembunyi',
        'is_active' => false,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Periode belum tersedia')
        ->assertSee('Jadwal penerimaan akan diumumkan di sini.')
        ->assertDontSee('Gelombang Nonaktif Tersembunyi')
        ->assertDontSee('Daftar Sekarang');

    // Tambahkan beberapa periode aktif dengan status berbeda
    createLandingPeriod([
        'name' => 'Gelombang Tutup Lama',
        'registration_start_at' => now()->subMonths(2),
        'registration_end_at' => now()->subWeek(),
        'is_active' => true,
    ]);
    createLandingPeriod([
        'name' => 'Gelombang Akan Datang',
        'registration_start_at' => now()->addWeeks(2),
        'registration_end_at' => now()->addMonths(2),
        'is_active' => true,
    ]);
    createLandingPeriod([
        'name' => 'Gelombang Sedang Buka',
        'registration_start_at' => now()->subDays(2),
        'registration_end_at' => now()->addDays(12),
        'is_active' => true,
    ]);

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    $response->assertSee('Gelombang Sedang Buka')
        ->assertSee('Gelombang Akan Datang')
        ->assertSee('Gelombang Tutup Lama')
        ->assertDontSee('Gelombang Nonaktif Tersembunyi')
        ->assertDontSee('Periode belum tersedia');

    expect(substr_count($html, 'class="pp-cta"'))->toBe(1)
        ->and(strpos($html, 'Gelombang Sedang Buka'))->toBeLessThan(strpos($html, 'Gelombang Akan Datang'))
        ->and(strpos($html, 'Gelombang Akan Datang'))->toBeLessThan(strpos($html, 'Gelombang Tutup Lama'));
});

test('landing alert menampilkan layanan tanpa kuota secara dinamis dari submission_categories', function () {
    $this->seed(CategorySeeder::class);

    // Nonaktifkan Penkum/Luhkum dan tambahkan layanan tanpa kuota baru
    SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)
        ->update(['is_active' => false]);

    SubmissionCategory::query()->create([
        'name' => 'Konsultasi Hukum Gratis',
        'slug' => 'konsultasi-hukum-gratis',
        'description' => 'Layanan konsultasi tanpa kuota.',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 6,
    ]);

    createLandingPeriod([
        'name' => 'Gelombang Tutup Uji Alert',
        'registration_start_at' => now()->subMonths(2),
        'registration_end_at' => now()->subDay(),
    ]);

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    expect($html)
        ->toMatch('/<p class="panel-alert">.*?Penelitian, Pendampingan Pengadilan Semu, dan Konsultasi Hukum Gratis tetap dapat diajukan\.<\/p>/s')
        ->not->toContain('Penerangan &amp; Penyuluhan Hukum')
        ->not->toContain('Penkum/Luhkum');
});

test('landing menghitung kategori berkuota lain via hasQuotaLimit dan Quota calculateFilled hanya untuk status disetujui', function () {
    $this->seed(CategorySeeder::class);

    $customCat = SubmissionCategory::query()->create([
        'name' => 'Magang Reguler Khusus',
        'slug' => 'magang-reguler',
        'description' => 'Program magang khusus dengan kuota tersendiri.',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 6,
    ]);

    $period = createLandingPeriod([
        'name' => 'Gelombang Custom Kategori',
    ]);

    Quota::query()->create([
        'period_id' => $period->id,
        'category_id' => $customCat->id,
        'capacity' => 10,
        'filled' => 0, // stale
    ]);

    foreach (['draft', 'diajukan', 'perlu_perbaikan', 'terverifikasi', 'ditolak'] as $nonApprovedStatus) {
        createPracticeRegistration($period, $customCat, 'NON_HUKUM', $nonApprovedStatus, 2);
    }

    createPracticeRegistration($period, $customCat, 'NON_HUKUM', 'disetujui', 2);
    createPracticeRegistration($period, $customCat, 'NON_HUKUM', 'penempatan', 1);
    createPracticeRegistration($period, $customCat, 'NON_HUKUM', 'berlangsung', 2);
    createPracticeRegistration($period, $customCat, 'NON_HUKUM', 'selesai', 1);

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    expect($html)
        ->toMatch('/<h3>Magang Reguler Khusus<\/h3>.*?<dl class="cat-stats">.*?10<\/dd><dt>Kuota<\/dt>.*?6<\/dd><dt>Disetujui<\/dt>.*?4<\/dd><dt>Sisa<\/dt>.*?<\/dl>/s')
        ->and(Quota::calculateFilled($period->id, $customCat->id, $customCat, approvedOnly: true))->toBe(6)
        ->and(Quota::calculateFilled($period->id, $customCat->id, $customCat))->toBe(12);
});

function extractStudyTableHtml(string $html): string
{
    $matched = preg_match(
        '/<h2>Program Studi dan Jurusan<\/h2>.*?<div class="study-table">(.*?)<\/div>\s*<\/div>\s*<\/div>\s*<\/section>/s',
        $html,
        $matches
    );

    expect($matched)->toBe(1);

    return $matches[1];
}

test('judul card Program Studi dan Jurusan mengikuti submission_categories.name secara dinamis dan tidak memuat teks statis lama', function () {
    $this->seed([CategorySeeder::class, StudyProgramSeeder::class]);

    $html = $this->get('/')->assertOk()->getContent();
    $studyTable = extractStudyTableHtml($html);

    expect($html)
        ->not->toContain('Semua program studi hukum')
        ->not->toContain('Non-Hukum (D3 - S1)');

    expect($studyTable)
        ->toMatch('/<h3>Magang Hukum<\/h3><p>Magang<\/p><\/div>\s*<span class="study-count">3 prodi<\/span>/s')
        ->toMatch('/<h3>Magang\/PKL Non-Hukum &amp; SMA\/SMK<\/h3><p>Magang \/ PKL<\/p><\/div>\s*<span class="study-count">7 prodi &amp; jurusan<\/span>/s')
        ->not->toContain('<h3>Penelitian</h3>')
        ->not->toContain('Pendampingan Pengadilan Semu');

    SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)
        ->update(['name' => 'Magang Bidang Hukum Terbaru']);
    SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)
        ->update(['name' => 'Magang & PKL Lintas Jurusan']);

    $updatedHtml = $this->get('/')->assertOk()->getContent();
    $updatedStudyTable = extractStudyTableHtml($updatedHtml);

    expect($updatedStudyTable)
        ->toContain('<h3>Magang Bidang Hukum Terbaru</h3>')
        ->toContain('<h3>Magang &amp; PKL Lintas Jurusan</h3>')
        ->not->toContain('<h3>Magang Hukum</h3>')
        ->not->toContain('<h3>Magang/PKL Non-Hukum &amp; SMA/SMK</h3>');
});

test('daftar prodi dan jurusan tampil di bawah kategori masing-masing sesuai pivot dengan deduplikasi nama dan urut abjad', function () {
    $this->seed(CategorySeeder::class);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $nonHukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $ilmuHukum = StudyProgram::create(['name' => 'Ilmu Hukum', 'faculty' => 'FH', 'kategori' => 'HUKUM']);
    $hukumBisnis = StudyProgram::create(['name' => 'Hukum Bisnis', 'faculty' => 'FH', 'kategori' => 'HUKUM']);
    $hukumPidana = StudyProgram::create(['name' => 'Hukum Pidana Islam', 'faculty' => 'FSH', 'kategori' => 'HUKUM']);

    $hukumCat->studyPrograms()->sync([$ilmuHukum->id, $hukumPidana->id, $hukumBisnis->id]);

    $teknikKomputer = StudyProgram::create(['name' => 'Teknik Komputer', 'faculty' => 'SMK', 'kategori' => 'SMA_SMK']);
    $admNonHukum = StudyProgram::create(['name' => 'Administrasi Perkantoran', 'faculty' => 'FEB', 'kategori' => 'NON_HUKUM']);
    $admSmaSmk = StudyProgram::create(['name' => 'Administrasi Perkantoran', 'faculty' => 'SMK', 'kategori' => 'SMA_SMK']);
    $akuntansi = StudyProgram::create(['name' => 'Akuntansi', 'faculty' => 'FEB', 'kategori' => 'NON_HUKUM']);

    $nonHukumCat->studyPrograms()->sync([
        $teknikKomputer->id,
        $admNonHukum->id,
        $admSmaSmk->id,
        $akuntansi->id,
    ]);

    $smkOnlyCat = SubmissionCategory::create([
        'name' => 'PKL Khusus Kejuruan',
        'slug' => 'pkl-kejuruan',
        'description' => 'Khusus siswa SMK.',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 3,
    ]);
    $multimedia = StudyProgram::create(['name' => 'Multimedia', 'faculty' => 'SMK', 'kategori' => 'SMA_SMK']);
    $broadcasting = StudyProgram::create(['name' => 'Broadcasting', 'faculty' => 'SMK', 'kategori' => 'SMA_SMK']);
    $smkOnlyCat->studyPrograms()->sync([$multimedia->id, $broadcasting->id]);

    SubmissionCategory::create([
        'name' => 'Magang Kosong',
        'slug' => 'magang-kosong',
        'description' => 'Belum punya daftar prodi.',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 4,
    ]);

    $html = $this->get('/')->assertOk()->getContent();
    $studyTable = extractStudyTableHtml($html);

    preg_match_all('/<div class="study-row">(.*?)<\/ul>\s*<\/div>/s', $studyTable, $rowMatches);
    expect($rowMatches[0])->toHaveCount(4);

    [$rowHukum, $rowNonHukum, $rowSmk, $rowKosong] = $rowMatches[0];

    expect($rowHukum)
        ->toContain('<h3>Magang Hukum</h3>')
        ->toContain('3 prodi')
        ->not->toContain('Akuntansi')
        ->not->toContain('Multimedia')
        ->and(strpos($rowHukum, '<li>Hukum Bisnis</li>'))->toBeLessThan(strpos($rowHukum, '<li>Hukum Pidana Islam</li>'))
        ->and(strpos($rowHukum, '<li>Hukum Pidana Islam</li>'))->toBeLessThan(strpos($rowHukum, '<li>Ilmu Hukum</li>'));

    expect($rowNonHukum)
        ->toContain('<h3>Magang/PKL Non-Hukum &amp; SMA/SMK</h3>')
        ->toContain('3 prodi &amp; jurusan')
        ->not->toContain('Ilmu Hukum')
        ->and(substr_count($rowNonHukum, '<li>Administrasi Perkantoran</li>'))->toBe(1)
        ->and(strpos($rowNonHukum, '<li>Administrasi Perkantoran</li>'))->toBeLessThan(strpos($rowNonHukum, '<li>Akuntansi</li>'))
        ->and(strpos($rowNonHukum, '<li>Akuntansi</li>'))->toBeLessThan(strpos($rowNonHukum, '<li>Teknik Komputer</li>'));

    expect($rowSmk)
        ->toContain('<h3>PKL Khusus Kejuruan</h3>')
        ->toContain('<p>Program Praktik</p>')
        ->toContain('2 jurusan')
        ->and(strpos($rowSmk, '<li>Broadcasting</li>'))->toBeLessThan(strpos($rowSmk, '<li>Multimedia</li>'));

    expect($rowKosong)
        ->toContain('<h3>Magang Kosong</h3>')
        ->toContain('<p>Program Praktik</p>')
        ->toContain('0 prodi')
        ->toContain('<li class="study-empty">Belum ada program studi terdaftar</li>');
});

test('kategori magang yang nonaktif tidak ditampilkan di section Program Studi dan Jurusan serta menampilkan empty state saat semua nonaktif', function () {
    $this->seed([CategorySeeder::class, StudyProgramSeeder::class]);

    SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)
        ->update(['is_active' => false]);

    $partialHtml = $this->get('/')->assertOk()->getContent();
    $partialStudyTable = extractStudyTableHtml($partialHtml);

    expect($partialStudyTable)
        ->not->toContain('Magang Hukum')
        ->not->toContain('Ilmu Hukum')
        ->toContain('Magang/PKL Non-Hukum &amp; SMA/SMK');

    SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)
        ->update(['is_active' => false]);

    $emptyHtml = $this->get('/')->assertOk()->getContent();
    $emptyStudyTable = extractStudyTableHtml($emptyHtml);

    expect($emptyStudyTable)
        ->not->toContain('Magang/PKL Non-Hukum &amp; SMA/SMK')
        ->toContain('Belum ada kategori magang aktif.');
});

function extractKategoriSectionHtml(string $html): string
{
    $matched = preg_match(
        '/<section id="kategori"[^>]*>(.*?)<\/section>/s',
        $html,
        $matches
    );

    expect($matched)->toBe(1);

    return $matches[1];
}

function extractCategoryCardHtml(string $html, string $categoryHeading): string
{
    $kategoriSection = extractKategoriSectionHtml($html);
    preg_match_all('/<article class="cat-card[^"]*">.*?<\/article>/s', $kategoriSection, $cardMatches);

    $targetHeading = '<h3>'.e($categoryHeading).'</h3>';
    $matchedCard = collect($cardMatches[0])->first(
        fn (string $card): bool => str_contains($card, $targetHeading)
    );

    expect($matchedCard)->not->toBeNull();

    return $matchedCard;
}

function extractSyaratSectionHtml(string $html): string
{
    $matched = preg_match(
        '/<section id="syarat"[^>]*>(.*?)<\/section>/s',
        $html,
        $matches
    );

    expect($matched)->toBe(1);

    return $matches[1];
}

function extractDocumentFaqHtml(string $html): string
{
    $matched = preg_match(
        '/<summary>Dokumen apa yang perlu disiapkan\?<\/summary>(.*?)<\/details>/s',
        $html,
        $matches
    );

    expect($matched)->toBe(1);

    return $matches[1];
}

test('landing menampilkan dokumen sesuai pemetaan kategori pada kartu kategori dan faq serta menghapus blok terpisah di syarat', function () {
    $this->seed([CategorySeeder::class, DocumentTypeSeeder::class]);

    $html = $this->get('/')->assertOk()->getContent();
    $syaratSection = extractSyaratSectionHtml($html);
    $faqDocs = extractDocumentFaqHtml($html);

    $cardHukum = extractCategoryCardHtml($html, 'Magang Hukum');
    $cardNonHukum = extractCategoryCardHtml($html, 'Magang/PKL Non-Hukum & SMA/SMK');
    $cardPenelitian = extractCategoryCardHtml($html, 'Penelitian');
    $cardPenkum = extractCategoryCardHtml($html, 'Penerangan & Penyuluhan Hukum (Penkum / Luhkum)');
    $cardPengadilanSemu = extractCategoryCardHtml($html, 'Pendampingan Pengadilan Semu');

    expect($html)
        ->not->toContain('Kategori lainnya tidak memiliki dokumen wajib khusus.');

    expect($syaratSection)
        ->not->toContain('Dokumen yang Perlu Diunggah')
        ->not->toContain('doc-req-section')
        ->not->toContain('doc-req-list');

    expect($cardHukum)
        ->toContain('<p class="cat-docs-label">Dokumen yang diunggah</p>')
        ->toContain('Dokumen Persyaratan (PDF Gabungan)')
        ->toContain('<span class="cat-doc-badge is-required">Wajib</span>')
        ->toContain('PDF &middot; Maks. 10.0 MB')
        ->toContain('<details class="cat-doc-details">')
        ->toContain('<summary>Lihat rincian berkas</summary>')
        ->toContain('<ul class="cat-doc-points">')
        ->toContain('<li>Surat Pengantar dari Kampus</li>')
        ->toContain('<li>Daftar Riwayat Hidup (CV)</li>')
        ->toContain('<li>Kartu Identitas (KTP / KTM)</li>')
        ->toContain('<li>Transkrip Nilai Sementara</li>')
        ->not->toContain('Proposal Penelitian')
        ->not->toContain('Gabungkan seluruh berkas persyaratan')
        ->toContain('KRS Semester 5')
        ->toContain('PDF, JPG, JPEG, PNG &middot; Maks. 2.0 MB')
        ->toContain('<summary>Lihat keterangan</summary>')
        ->toContain('<p class="cat-doc-desc">Kartu Rencana Studi (KRS) Semester 5 aktif (wajib khusus mahasiswa S1 Magang Hukum).</p>');

    expect($cardNonHukum)
        ->toContain('<p class="cat-docs-label">Dokumen yang diunggah</p>')
        ->not->toContain('<p class="cat-docs-label">Persyaratan pengajuan</p>')
        ->toContain('Dokumen Persyaratan (PDF Gabungan)')
        ->toContain('<ul class="cat-doc-points">')
        ->toContain('<li>Surat Pengantar dari Kampus / Sekolah</li>')
        ->toContain('<li>Kartu Identitas (KTP / KTM / Kartu Pelajar)</li>')
        ->toContain('<li>Transkrip Nilai / Rapor Sementara</li>')
        ->not->toContain('Proposal Penelitian')
        ->not->toContain('KRS Semester 5');

    expect($cardPenkum)
        ->toContain('<p class="cat-docs-label">Dokumen yang diunggah</p>')
        ->not->toContain('<p class="cat-docs-label">Persyaratan pengajuan</p>')
        ->toContain('Dokumen Persyaratan (PDF Gabungan)')
        ->toContain('<ul class="cat-doc-points">')
        ->toContain('<li>Surat/proposal kegiatan</li>')
        ->toContain('<li>Daftar peserta dan/atau susunan acara kegiatan sesuai tema yang diangkat</li>')
        ->not->toContain('Transkrip Nilai')
        ->not->toContain('Proposal Penelitian')
        ->not->toContain('KRS Semester 5');

    expect($cardPengadilanSemu)
        ->toContain('<p class="cat-docs-label">Dokumen yang diunggah</p>')
        ->not->toContain('<p class="cat-docs-label">Persyaratan pengajuan</p>')
        ->toContain('Dokumen Persyaratan (PDF Gabungan)')
        ->toContain('<ul class="cat-doc-points">')
        ->toContain('<li>Surat Permohonan Resmi dari Kampus / Sekolah</li>')
        ->toContain('<li>Daftar Peserta &amp; Jadwal Kegiatan</li>')
        ->not->toContain('Proposal Penelitian')
        ->not->toContain('KRS Semester 5');

    expect($cardPenelitian)
        ->toContain('<p class="cat-docs-label">Persyaratan pengajuan</p>')
        ->not->toContain('<p class="cat-docs-label">Dokumen yang diunggah</p>')
        ->toContain('Dokumen Persyaratan (PDF Gabungan)')
        ->toContain('<ul class="cat-doc-points">')
        ->toContain('<li>Surat Pengantar / Izin Penelitian dari Kampus</li>')
        ->toContain('<li>Daftar Riwayat Hidup (CV)</li>')
        ->toContain('<li>Kartu Identitas (KTP / KTM)</li>')
        ->toContain('<li>Proposal Penelitian</li>')
        ->not->toContain('Transkrip Nilai')
        ->not->toContain('KRS Semester 5')
        ->toContain('<span class="cat-doc-name">Abstrak Penelitian</span>')
        ->toContain('Diisi melalui kolom teks formulir pengajuan')
        ->not->toContain('Wajib melampirkan abstrak pada formulir pengajuan')
        ->not->toContain('cat-chip');

    foreach ([$cardHukum, $cardNonHukum, $cardPenkum, $cardPengadilanSemu] as $nonAbstractCard) {
        expect($nonAbstractCard)->not->toContain('Abstrak Penelitian');
    }

    expect($faqDocs)
        ->toContain('Dokumen Persyaratan (PDF Gabungan)')
        ->toContain('Berlaku untuk: Semua kategori')
        ->toContain('Format: PDF')
        ->toContain('Maks. 10.0 MB')
        ->toContain('Surat Pengantar dari Kampus / Sekolah, Daftar Riwayat Hidup (CV), Kartu Identitas (KTP / KTM / Kartu Pelajar), Transkrip Nilai Sementara (khusus Magang / PKL), Proposal Penelitian (khusus Penelitian)')
        ->toContain('KRS Semester 5')
        ->toContain('Khusus: Magang Hukum')
        ->toContain('Format: PDF, JPG, JPEG, PNG')
        ->toContain('Maks. 2.0 MB')
        ->toContain('Kartu Rencana Studi (KRS) Semester 5 aktif (wajib khusus mahasiswa S1 Magang Hukum).')
        ->toContain('(Wajib)');
});

test('perubahan deskripsi ekstensi batas ukuran dan penambahan jenis dokumen baru di DB langsung tercermin di kartu kategori dan faq', function () {
    $this->seed([CategorySeeder::class, DocumentTypeSeeder::class]);

    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docPersyaratan->update([
        'description' => 'Unggah berkas gabungan resmi bermeterai dan bertanda tangan dekan.',
        'allowed_extensions' => 'pdf,docx',
        'max_size_kb' => 5120,
    ]);

    $penelitianCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $suratIzinRiset = DocumentType::create([
        'name' => 'Surat Izin Riset Bakesbangpol',
        'slug' => 'surat-izin-riset-bakesbangpol',
        'description' => 'Surat rekomendasi penelitian dari Bakesbangpol Kabupaten Sleman.',
        'allowed_extensions' => 'pdf,jpg',
        'max_size_kb' => 750,
        'is_active' => true,
    ]);
    $penelitianCat->documentTypes()->attach($suratIzinRiset->id, ['is_required' => false]);

    $html = $this->get('/')->assertOk()->getContent();
    $cardHukum = extractCategoryCardHtml($html, 'Magang Hukum');
    $cardPenelitian = extractCategoryCardHtml($html, 'Penelitian');
    $faqDocs = extractDocumentFaqHtml($html);

    expect($cardPenelitian)
        ->toContain('<li>Proposal Penelitian</li>')
        ->toContain('PDF, DOCX &middot; Maks. 5.0 MB')
        ->not->toContain('Maks. 10.0 MB')
        ->toContain('Surat Izin Riset Bakesbangpol')
        ->toContain('<span class="cat-doc-badge is-optional">Opsional</span>')
        ->toContain('PDF, JPG &middot; Maks. 750 KB')
        ->toContain('<p class="cat-doc-desc">Surat rekomendasi penelitian dari Bakesbangpol Kabupaten Sleman.</p>');

    // Saat required_document_items kategori dikosongkan, kartu kategori fallback ke deskripsi DocumentType
    $penelitianCat->update(['required_document_items' => null]);

    $fallbackHtml = $this->get('/')->assertOk()->getContent();
    $fallbackCardPenelitian = extractCategoryCardHtml($fallbackHtml, 'Penelitian');

    expect($fallbackCardPenelitian)
        ->toContain('<p class="cat-doc-desc">Unggah berkas gabungan resmi bermeterai dan bertanda tangan dekan.</p>')
        ->not->toContain('<ul class="cat-doc-points">');

    expect($cardHukum)
        ->not->toContain('Surat Izin Riset Bakesbangpol');

    expect($faqDocs)
        ->toContain('Unggah berkas gabungan resmi bermeterai dan bertanda tangan dekan.')
        ->toContain('Format: PDF, DOCX')
        ->toContain('Maks. 5.0 MB')
        ->toContain('Surat Izin Riset Bakesbangpol')
        ->toContain('(Opsional)')
        ->toContain('Khusus: Penelitian')
        ->toContain('Format: PDF, JPG')
        ->toContain('Maks. 750 KB');
});

test('dokumen dengan is_active false tidak ditampilkan pada kartu kategori maupun faq landing page', function () {
    $this->seed([CategorySeeder::class, DocumentTypeSeeder::class]);

    DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)
        ->update(['is_active' => false]);

    $nonaktifDoc = DocumentType::create([
        'name' => 'Dokumen Arsip Nonaktif',
        'slug' => 'dokumen-arsip-nonaktif',
        'description' => 'Dokumen lama yang sudah tidak dipakai.',
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 1024,
        'is_active' => false,
    ]);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $hukumCat->documentTypes()->attach($nonaktifDoc->id, ['is_required' => true]);

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();
    $cardHukum = extractCategoryCardHtml($html, 'Magang Hukum');
    $faqDocs = extractDocumentFaqHtml($html);

    $response->assertDontSee('KRS Semester 5')
        ->assertDontSee('Dokumen Arsip Nonaktif');

    expect($cardHukum)
        ->toContain('Dokumen Persyaratan (PDF Gabungan)')
        ->not->toContain('KRS Semester 5')
        ->not->toContain('Dokumen Arsip Nonaktif');

    expect($faqDocs)
        ->toContain('Dokumen Persyaratan (PDF Gabungan)')
        ->not->toContain('KRS Semester 5')
        ->not->toContain('Dokumen Arsip Nonaktif');
});

test('landing memfilter kategori nonaktif dan menampilkan status wajib opsional sesuai pemetaan kategori serta campuran di faq', function () {
    $this->seed([CategorySeeder::class, DocumentTypeSeeder::class]);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $penelitianCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $penkumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();
    $penkumCat->update(['is_active' => false]);

    $suratAktif = DocumentType::create([
        'name' => 'Surat Keterangan Mahasiswa Aktif',
        'slug' => 'surat-keterangan-mahasiswa-aktif',
        'description' => 'Surat keterangan aktif kuliah dari bagian akademik kampus.',
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 2048,
        'is_active' => true,
    ]);

    $hukumCat->documentTypes()->attach($suratAktif->id, ['is_required' => true]);
    $penelitianCat->documentTypes()->attach($suratAktif->id, ['is_required' => false]);
    $penkumCat->documentTypes()->attach($suratAktif->id, ['is_required' => true]);

    $html = $this->get('/')->assertOk()->getContent();
    $kategoriSection = extractKategoriSectionHtml($html);
    $cardHukum = extractCategoryCardHtml($html, 'Magang Hukum');
    $cardPenelitian = extractCategoryCardHtml($html, 'Penelitian');
    $cardNonHukum = extractCategoryCardHtml($html, 'Magang/PKL Non-Hukum & SMA/SMK');
    $faqDocs = extractDocumentFaqHtml($html);

    expect($kategoriSection)
        ->not->toContain('Penerangan &amp; Penyuluhan Hukum');

    expect($cardHukum)
        ->toMatch('/Surat Keterangan Mahasiswa Aktif<\/span>\s*<span class="cat-doc-badge is-required">Wajib<\/span>/s');

    expect($cardPenelitian)
        ->toMatch('/Surat Keterangan Mahasiswa Aktif<\/span>\s*<span class="cat-doc-badge is-optional">Opsional<\/span>/s');

    expect($cardNonHukum)
        ->not->toContain('Surat Keterangan Mahasiswa Aktif');

    expect($faqDocs)
        ->toContain('Surat Keterangan Mahasiswa Aktif')
        ->toContain('(Wajib / Opsional)')
        ->toContain('Khusus: Magang Hukum dan Penelitian')
        ->toContain('Wajib untuk Magang Hukum; opsional untuk Penelitian.')
        ->not->toContain('Penerangan &amp; Penyuluhan Hukum');
});

test('perubahan daftar multi-baris oleh admin via master jenis dokumen langsung tampil sebagai details lipat di kartu kategori dan faq landing page', function () {
    $this->seed([CategorySeeder::class, DocumentTypeSeeder::class]);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();

    // Kosongkan required_document_items agar fallback ke master DocumentType::descriptionItems() aktif
    SubmissionCategory::whereIn('slug', [
        SubmissionCategory::SLUG_MAGANG_HUKUM,
        SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
    ])->update(['required_document_items' => null]);

    $this->actingAs($admin)
        ->put(route('admin.document-types.update', $docPersyaratan), [
            'name' => $docPersyaratan->name,
            'description' => implode("\r\n", [
                '- Surat Permohonan Resmi',
                '',
                '* Daftar Riwayat Hidup Terbaru',
                '• Kartu Tanda Mahasiswa Aktif',
                '1. Transkrip Nilai Terakhir',
                '2) 1.0 MB minimal per scan berkas',
                '  -  ',
            ]),
            'allowed_extensions' => ['pdf'],
            'max_size_kb' => $docPersyaratan->max_size_kb,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.document-types.index'));

    $initialHtml = $this->get('/')->assertOk()->getContent();
    $initialCardHukum = extractCategoryCardHtml($initialHtml, 'Magang Hukum');
    $initialCardNonHukum = extractCategoryCardHtml($initialHtml, 'Magang/PKL Non-Hukum & SMA/SMK');
    $initialFaq = extractDocumentFaqHtml($initialHtml);

    $expectedInitialPointsPattern = '/<details class="cat-doc-details">\s*<summary>Lihat rincian berkas<\/summary>\s*<ul class="cat-doc-points">\s*<li>Surat Permohonan Resmi<\/li>\s*<li>Daftar Riwayat Hidup Terbaru<\/li>\s*<li>Kartu Tanda Mahasiswa Aktif<\/li>\s*<li>Transkrip Nilai Terakhir<\/li>\s*<li>1\.0 MB minimal per scan berkas<\/li>\s*<\/ul>\s*<\/details>/s';

    expect($initialCardHukum)
        ->toMatch($expectedInitialPointsPattern)
        ->toContain('<p class="cat-doc-desc">Kartu Rencana Studi (KRS) Semester 5 aktif (wajib khusus mahasiswa S1 Magang Hukum).</p>');

    expect($initialCardNonHukum)
        ->toMatch($expectedInitialPointsPattern)
        ->not->toContain('KRS Semester 5');

    expect($initialFaq)
        ->toContain('Surat Permohonan Resmi, Daftar Riwayat Hidup Terbaru, Kartu Tanda Mahasiswa Aktif, Transkrip Nilai Terakhir, 1.0 MB minimal per scan berkas');

    // Admin memperbarui isi daftar kembali dan perubahan langsung tercermin di kartu kategori & FAQ
    $this->actingAs($admin)
        ->put(route('admin.document-types.update', $docPersyaratan), [
            'name' => $docPersyaratan->name,
            'description' => "Surat Pengantar Dekan\nPortofolio Singkat",
            'allowed_extensions' => ['pdf'],
            'max_size_kb' => $docPersyaratan->max_size_kb,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.document-types.index'));

    $updatedHtml = $this->get('/')->assertOk()->getContent();
    $updatedCardHukum = extractCategoryCardHtml($updatedHtml, 'Magang Hukum');
    $updatedFaq = extractDocumentFaqHtml($updatedHtml);

    expect($updatedCardHukum)
        ->toMatch('/<details class="cat-doc-details">\s*<summary>Lihat rincian berkas<\/summary>\s*<ul class="cat-doc-points">\s*<li>Surat Pengantar Dekan<\/li>\s*<li>Portofolio Singkat<\/li>\s*<\/ul>\s*<\/details>/s')
        ->not->toContain('Surat Permohonan Resmi');

    expect($updatedFaq)
        ->toContain('Surat Pengantar Dekan, Portofolio Singkat')
        ->not->toContain('Surat Permohonan Resmi');
});

test('kartu kategori tanpa dokumen dan dokumen tanpa deskripsi tidak merender markup kosong', function () {
    $this->seed(CategorySeeder::class);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $tanpaDeskripsi = DocumentType::create([
        'name' => 'Pakta Integritas',
        'slug' => 'pakta-integritas',
        'description' => null,
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 1024,
        'is_active' => true,
    ]);
    $hukumCat->documentTypes()->attach($tanpaDeskripsi->id, ['is_required' => true]);

    $html = $this->get('/')->assertOk()->getContent();
    $cardHukum = extractCategoryCardHtml($html, 'Magang Hukum');
    $cardNonHukum = extractCategoryCardHtml($html, 'Magang/PKL Non-Hukum & SMA/SMK');

    expect($cardHukum)
        ->toContain('Pakta Integritas')
        ->toContain('PDF &middot; Maks. 1.0 MB')
        ->not->toContain('<details class="cat-doc-details">');

    expect($cardNonHukum)
        ->not->toContain('<div class="cat-docs">')
        ->not->toContain('Dokumen yang diunggah');
});

test('perubahan required_document_items oleh admin via kategori langsung tampil di kartu kategori landing page dan fallback bekerja saat kosong', function () {
    $this->seed([CategorySeeder::class, DocumentTypeSeeder::class]);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
    $penkumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();

    // Admin memperbarui rincian berkas khusus Penkum/Luhkum (multi-item)
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $penkumCat), [
            'name' => $penkumCat->name,
            'description' => $penkumCat->description,
            'required_document_items' => [
                '  Surat Undangan Resmi Kepala Sekolah  ',
                '',
                'Rundown Acara Jaksa Masuk Sekolah',
                'Daftar Hadir Siswa Peserta',
            ],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'));

    $updatedHtml = $this->get('/')->assertOk()->getContent();
    $updatedPenkumCard = extractCategoryCardHtml($updatedHtml, 'Penerangan & Penyuluhan Hukum (Penkum / Luhkum)');
    $hukumCard = extractCategoryCardHtml($updatedHtml, 'Magang Hukum');

    expect($updatedPenkumCard)
        ->toContain('<li>Surat Undangan Resmi Kepala Sekolah</li>')
        ->toContain('<li>Rundown Acara Jaksa Masuk Sekolah</li>')
        ->toContain('<li>Daftar Hadir Siswa Peserta</li>')
        ->not->toContain('Proposal Penelitian');

    expect($hukumCard)
        ->toContain('<li>Surat Pengantar dari Kampus</li>')
        ->not->toContain('Surat Undangan Resmi Kepala Sekolah');

    // Admin menyisakan 1 item -> tampil sebagai keterangan singkat (1 baris)
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $penkumCat), [
            'name' => $penkumCat->name,
            'description' => $penkumCat->description,
            'required_document_items' => ['Surat Permohonan Tunggal'],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'));

    $singleItemHtml = $this->get('/')->assertOk()->getContent();
    $singleItemPenkumCard = extractCategoryCardHtml($singleItemHtml, 'Penerangan & Penyuluhan Hukum (Penkum / Luhkum)');

    expect($singleItemPenkumCard)
        ->toContain('<p class="cat-doc-desc">Surat Permohonan Tunggal</p>')
        ->not->toContain('<ul class="cat-doc-points">');

    // Admin mengosongkan semua item -> fallback ke DocumentType::descriptionItems()
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $penkumCat), [
            'name' => $penkumCat->name,
            'description' => $penkumCat->description,
            'required_document_items' => ['', '   '],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'));

    $fallbackHtml = $this->get('/')->assertOk()->getContent();
    $fallbackPenkumCard = extractCategoryCardHtml($fallbackHtml, 'Penerangan & Penyuluhan Hukum (Penkum / Luhkum)');

    expect($fallbackPenkumCard)
        ->toContain('<li>Surat Pengantar dari Kampus / Sekolah</li>')
        ->toContain('<li>Proposal Penelitian (khusus Penelitian)</li>');
});

test('landing memprioritaskan gambar_hero dari tabel pengaturans sebagai slide hero pertama yang aktif', function () {
    $this->seed(CategorySeeder::class);

    Pengaturan::create([
        'kunci' => 'gambar_hero',
        'nilai' => 'hero/custom-kejari-banner.jpg',
    ]);

    $html = $this->get('/')->assertOk()->getContent();
    $expectedCustomUrl = asset('storage/hero/custom-kejari-banner.jpg');

    expect($html)
        ->toMatch('/<div class="hero-slide is-active"[^>]*'.preg_quote($expectedCustomUrl, '/').'/')
        ->toContain('data-bg="'.asset('images/hero/slide-1.jpg').'"')
        ->toContain('data-bg="'.asset('images/hero/slide-2.jpg').'"')
        ->toContain('data-bg="'.asset('images/hero/slide-3.jpg').'"');
});

test('landing menyertakan favicon logo kejaksaan di head', function () {
    $this->seed(CategorySeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('<link rel="icon" type="image/png" href="'.asset('assets/logo.png').'">', false);
});
