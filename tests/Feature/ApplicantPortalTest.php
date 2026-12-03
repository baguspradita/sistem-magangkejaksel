<?php

use App\Models\ApplicantNotification;
use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\ApplicantQuotaService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\StudyProgramSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function applicantPortalPeriod(array $attributes = []): Period
{
    return Period::query()->create(array_merge([
        'name' => 'Periode 2026',
        'slug' => 'periode-2026',
        'registration_start_at' => now()->subDay(),
        'registration_end_at' => now()->addMonth(),
        'internship_start_date' => today()->addMonth(),
        'internship_end_date' => today()->addMonths(4),
        'is_active' => true,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ], $attributes));
}

function applicantPortalCategory(array $attributes = []): SubmissionCategory
{
    return SubmissionCategory::query()->create(array_merge([
        'name' => 'Pendampingan Pengadilan Semu',
        'slug' => 'pengadilan-semu',
        'description' => 'Layanan pengadilan semu.',
        'has_abstract' => false,
        'is_active' => true,
        'sort_order' => 1,
    ], $attributes));
}

function applicantPortalProfile(User $user, array $attributes = []): ApplicantProfile
{
    $applicantType = $attributes['applicant_type'] ?? 'mahasiswa';
    $jenjangPendidikan = $attributes['jenjang_pendidikan']
        ?? ($applicantType === 'siswa_smk' ? 'SMK' : 'S1');

    return $user->applicantProfile()->create(array_merge([
        'applicant_type' => $applicantType,
        'jenjang_pendidikan' => $jenjangPendidikan,
        'birth_place' => 'Sleman',
        'birth_date' => '2000-01-01',
        'gender' => 'Perempuan',
        'address' => 'Sleman',
        'emergency_contact_name' => null,
        'emergency_contact_phone' => null,
        'institution_name' => 'Universitas Contoh',
        'nim_nisn' => 'NIM-'.$user->id,
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ], $attributes));
}

test('pemohon melihat periode, kuota, status, dan pengajuan terbaru', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();
    $applicant->registrations()->create([
        'registration_number' => 'REG-20261112-ABC12345',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('assets/logo.png')
        ->assertSee('<link rel="icon" type="image/png" href="'.asset('assets/logo.png').'">', false)
        ->assertSee('Ringkasan Pemohon')
        ->assertSee('portal-user-menu-root', false)
        ->assertSee('portal-user-menu-dropdown', false)
        ->assertSee('Ubah Kata Sandi')
        ->assertSee('Keluar')
        ->assertSee('Riwayat')
        ->assertSee('Semua riwayat')
        ->assertSee('Pengajuan terbaru')
        ->assertSee('REG-20261112-ABC12345')
        ->assertSee('Periode 2026')
        ->assertSee('Periode dan kuota')
        ->assertSee('0 / 25 terisi')
        ->assertSee('Sisa 25 slot')
        ->assertSee('Diajukan')
        ->assertSee('Perlu Perbaikan')
        ->assertSee('Disetujui')
        ->assertSee('Berlangsung')
        ->assertDontSee('data-progress-width=', false);
});

test('pemohon melihat periode yang mulai pada waktu lokal Jakarta', function () {
    $this->travelTo(Carbon::parse('2026-11-12 14:30:00', 'UTC'));

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    applicantPortalCategory();
    $period = applicantPortalPeriod([
        'name' => 'Periode dibuka malam ini',
        'registration_start_at' => '2026-11-12 21:22:00',
        'registration_end_at' => '2026-11-26 21:22:00',
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee($period->name);
});

test('pemohon dapat membuka formulir pengajuan, profil, dan halaman penugasan', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    applicantPortalPeriod();
    applicantPortalCategory();

    $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertDontSee('name="jumlah_peserta"', false)
        ->assertDontSee('name="study_program_id"', false)
        ->assertDontSee('name="kategori_magang"', false)
        ->assertSee('name="jenjang_pendidikan"', false)
        ->assertSee('name="institution_name"', false)
        ->assertSee('name="nim_nisn"', false)
        ->assertSee('name="faculty"', false)
        ->assertSee('name="study_program"', false)
        ->assertSee('name="semester"', false)
        ->assertSee('name="asal_instansi"', false)
        ->assertSee('Pilih jenis layanan, lengkapi rincian kegiatan, dan unggah dokumen persyaratan.')
        ->assertSee('Data Profil Pemohon')
        ->assertSee('Biodata Akademis')
        ->assertSee('Keterangan Tambahan (opsional)')
        ->assertSee('Kembali ke Beranda')
        ->assertSee('id="practice-program-info"', false)
        ->assertSee('data-program-info="magang-hukum"', false)
        ->assertSee('data-program-info="magang-pkl-non-hukum"', false)
        ->assertSee('Magang Non-Hukum');

    $this->get(route('portal.profile'))->assertOk()->assertSee('Profil Pemohon');
    $this->get(route('portal.assignments.index'))->assertOk()->assertSee('Penugasan Magang');
});

test('form menampilkan jenis layanan dan upload dokumen yang terhubung ke layanan terpilih', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();
    $documentType = DocumentType::query()->create([
        'name' => 'Dokumen Persyaratan (PDF Gabungan)',
        'slug' => DocumentType::SLUG_DOKUMEN_PERSYARATAN,
        'max_size_kb' => 10240,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);
    $category->documentTypes()->attach($documentType->id, ['is_required' => true]);

    $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee($category->name)
        ->assertSee('name="documents['.$documentType->id.']"', false)
        ->assertSee('data-category-ids="'.$category->id.'"', false)
        ->assertSee('data-law-capacity="'.$period->kuota_hukum.'"', false)
        ->assertSee('data-category-quota=', false)
        ->assertSee('Pendaftar', false);
});

test('form tidak lagi menampilkan pas foto sebagai dokumen persyaratan', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    applicantPortalPeriod();
    $category = applicantPortalCategory(['name' => 'Magang / PKL', 'slug' => 'magang-pkl']);
    $photo = DocumentType::query()->create([
        'name' => 'Pas Foto Berwarna Terbaru',
        'slug' => 'pas-foto',
        'max_size_kb' => 2048,
        'allowed_extensions' => 'jpg,jpeg,png',
        'is_active' => true,
    ]);
    $category->documentTypes()->attach($photo->id, ['is_required' => true]);

    $this->seed(DocumentTypeSeeder::class);

    $this->assertDatabaseHas('document_types', [
        'id' => $photo->id,
        'is_active' => false,
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertDontSee('Pas Foto')
        ->assertDontSee('name="documents['.$photo->id.']"', false);
});

test('pemohon hanya dapat melihat detail pengajuannya sendiri', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $anotherApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();
    $ownRegistration = $applicant->registrations()->create([
        'registration_number' => 'REG-OWN-00000001',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $otherRegistration = $anotherApplicant->registrations()->create([
        'registration_number' => 'REG-OTHER-000001',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $ownRegistration))
        ->assertOk()
        ->assertSee('REG-OWN-00000001');

    $this->get(route('portal.applications.show', $otherRegistration))->assertNotFound();
});

test('pemohon can submit an activity during an open period', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();

    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $category->id,
            'asal_instansi' => 'Universitas Contoh',
            'judul_kegiatan' => 'Simulasi persidangan',
            'deskripsi_kegiatan' => 'Kegiatan praktik persidangan untuk mahasiswa.',
            'tanggal_pelaksanaan' => today()->addDays(20)->toDateString(),
        ])
        ->assertRedirect();

    $registration = Registration::query()->firstOrFail();
    expect($registration->registration_number)
        ->toMatch('/^\d{8}-\d{3,}$/')
        ->toBe(now()->format('Ymd').'-001');
    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'user_id' => $applicant->id,
        'status' => 'diajukan',
    ]);
    $this->assertDatabaseHas('registration_activity_details', [
        'registration_id' => $registration->id,
        'jenis_kegiatan' => 'PENGADILAN_SEMU',
        'judul_kegiatan' => 'Simulasi persidangan',
        'asal_instansi' => 'Universitas Contoh',
        'jumlah_peserta' => 1,
    ]);
    $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'motivation' => null]);
});

test('pemohon tidak dapat mengajukan layanan di luar periode pendaftaran', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod(['registration_end_at' => now()->subMinute()]);
    $category = applicantPortalCategory();

    $this->actingAs($applicant)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $category->id,
            'judul_kegiatan' => 'Simulasi persidangan',
            'deskripsi_kegiatan' => 'Kegiatan praktik persidangan.',
            'tanggal_pelaksanaan' => today()->addDays(20)->toDateString(),
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors('period_id');

    $this->assertDatabaseCount('registrations', 0);
});

test('pemohon wajib mengunggah dokumen persyaratan dan berkas disimpan privat', function () {
    Storage::fake('local');
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();
    $documentType = DocumentType::query()->create([
        'name' => 'Dokumen Persyaratan (PDF Gabungan)',
        'slug' => DocumentType::SLUG_DOKUMEN_PERSYARATAN,
        'max_size_kb' => 10240,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);
    $category->documentTypes()->attach($documentType->id, ['is_required' => true]);
    $payload = [
        'period_id' => $period->id,
        'category_id' => $category->id,
        'asal_instansi' => 'Universitas Contoh',
        'judul_kegiatan' => 'Simulasi persidangan',
        'deskripsi_kegiatan' => 'Kegiatan praktik persidangan untuk mahasiswa.',
        'tanggal_pelaksanaan' => today()->addDays(20)->toDateString(),
    ];

    $this->actingAs($applicant)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), $payload)
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors("documents.{$documentType->id}");

    $response = $this->post(route('portal.applications.store'), array_merge($payload, [
        'documents' => [
            $documentType->id => UploadedFile::fake()->createWithContent('persyaratan.pdf', "%PDF-1.4\nIsi persyaratan\n%%EOF"),
        ],
    ]));
    $response->assertSessionHasNoErrors();

    $registration = Registration::query()->firstOrFail();
    $document = $registration->documents()->firstOrFail();
    $response->assertRedirect(route('portal.applications.show', $registration));
    expect($document->file_path)->not->toStartWith('http');
    Storage::disk('local')->assertExists($document->file_path);
});

test('pemohon dapat mengunduh dokumen miliknya tetapi tidak milik orang lain', function () {
    Storage::fake('local');
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $anotherApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();
    $ownRegistration = $applicant->registrations()->create([
        'registration_number' => 'REG-OWN-00000002',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $otherRegistration = $anotherApplicant->registrations()->create([
        'registration_number' => 'REG-OTHER-000002',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $documentType = DocumentType::query()->create([
        'name' => 'Dokumen Persyaratan (PDF Gabungan)',
        'slug' => DocumentType::SLUG_DOKUMEN_PERSYARATAN,
        'max_size_kb' => 10240,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);
    $ownDocument = $ownRegistration->documents()->create([
        'document_type_id' => $documentType->id,
        'file_path' => 'registrations/own/surat.pdf',
        'original_name' => 'surat.pdf',
        'file_size_kb' => 1,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);
    $otherDocument = $otherRegistration->documents()->create([
        'document_type_id' => $documentType->id,
        'file_path' => 'registrations/other/surat.pdf',
        'original_name' => 'surat.pdf',
        'file_size_kb' => 1,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);
    Storage::disk('local')->put('registrations/own/surat.pdf', '%PDF-1.4 own');
    Storage::disk('local')->put('registrations/other/surat.pdf', '%PDF-1.4 other');

    $this->actingAs($applicant)
        ->get(route('portal.applications.documents.download', [$ownRegistration, $ownDocument]))
        ->assertOk()
        ->assertDownload('surat.pdf');

    $this->get(route('portal.applications.documents.download', [$otherRegistration, $otherDocument]))
        ->assertNotFound();
});

test('pemohon dapat memperbarui kontak profil dan mengganti kata sandi secara opsional', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);

    $this->actingAs($applicant)
        ->put(route('portal.profile.update'), [
            'name' => 'Nama Pemohon Baru',
            'email' => $applicant->email,
            'phone_number' => '081234567899',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('portal.profile'));

    expect($applicant->fresh()->name)->toBe('Nama Pemohon Baru');
    expect($applicant->fresh()->phone_number)->toBe('081234567899');
});

test('perubahan status menjadi notifikasi yang dapat dibaca pemohon', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();
    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-NOTIF-000001',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $registration->update(['status' => 'perlu_perbaikan']);

    $notification = $applicant->applicantNotifications()->firstOrFail();
    $this->actingAs($applicant)
        ->get(route('portal.notifications.index'))
        ->assertOk()
        ->assertSee('Status pengajuan diperbarui')
        ->assertSee('Perlu Perbaikan');

    $this->post(route('portal.notifications.read', $notification))->assertRedirect();
    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('dokumen yang ditolak dapat diganti dan menunggu verifikasi ulang', function () {
    Storage::fake('local');
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();
    $documentType = DocumentType::query()->create([
        'name' => 'Dokumen Persyaratan (PDF Gabungan)',
        'slug' => DocumentType::SLUG_DOKUMEN_PERSYARATAN,
        'max_size_kb' => 10240,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);
    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-REPLACE-000001',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'perlu_perbaikan',
        'keterangan_admin' => 'Harap perbaiki Dokumen Persyaratan karena tidak terbaca.',
        'submitted_at' => now(),
    ]);
    $document = $registration->documents()->create([
        'document_type_id' => $documentType->id,
        'file_path' => 'registrations/replace/old.pdf',
        'original_name' => 'old.pdf',
        'file_size_kb' => 1,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
        'keterangan' => 'Berkas tidak terbaca.',
    ]);
    Storage::disk('local')->put('registrations/replace/old.pdf', '%PDF-1.4 old');

    $this->actingAs($applicant)
        ->post(route('portal.applications.documents.replace', [$registration, $document]), [
            'document' => UploadedFile::fake()->createWithContent('baru.pdf', "%PDF-1.4\nBerkas baru\n%%EOF"),
        ])
        ->assertRedirect(route('portal.applications.index'))
        ->assertSessionHas('reuploaded_document_name', 'baru.pdf');

    expect($document->fresh()->status)->toBe('pending')
        ->and($document->fresh()->keterangan)->toBeNull();
    expect($registration->fresh()->status)->toBe('diajukan')
        ->and($registration->fresh()->keterangan_admin)->toBeNull();
    Storage::disk('local')->assertMissing('registrations/replace/old.pdf');
    Storage::disk('local')->assertExists($document->fresh()->file_path);
});

test('pemohon tidak dapat membuat pengajuan magang kedua saat pengajuan pertama aktif', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();
    $practiceCategory = applicantPortalCategory(['name' => 'Magang / PKL', 'slug' => 'magang-pkl']);
    $applicant->registrations()->create([
        'registration_number' => 'REG-PRACTICE-ACTIVE',
        'period_id' => $period->id,
        'category_id' => $practiceCategory->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $this->actingAs($applicant)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $practiceCategory->id,
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors('category_id');

    $this->assertDatabaseCount('registrations', 1);
});

test('formulir magang tidak meminta nomor atau tanggal surat pengantar', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory(['name' => 'Magang / PKL', 'slug' => 'magang-pkl']);
    $profile = applicantPortalProfile($applicant, ['faculty' => null]);

    $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertDontSee('Nomor surat pengantar')
        ->assertDontSee('Tanggal surat pengantar')
        ->assertSee('Fakultas')
        ->assertSee('Program Studi');

    $this->post(route('portal.applications.store'), [
        'period_id' => $period->id,
        'category_id' => $category->id,
        'jenjang_pendidikan' => 'S1',
        'institution_name' => $profile->institution_name,
        'nim_nisn' => $profile->nim_nisn,
        'study_program' => $profile->study_program,
        'semester' => $profile->semester,
        'keterangan' => 'Mohon pertimbangkan pengajuan ini.',
        'tujuan' => 'Melaksanakan magang di Kejaksaan Negeri Sleman.',
    ])
        ->assertRedirect();

    $this->assertDatabaseHas('registrations', [
        'user_id' => $applicant->id,
        'category_id' => $category->id,
        'cover_letter_number' => null,
        'cover_letter_date' => null,
        'motivation' => 'Mohon pertimbangkan pengajuan ini.',
    ]);
    $this->assertDatabaseHas('registration_practice_details', [
        'study_program' => $profile->study_program,
        'faculty' => null,
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'semester' => 6,
        'jumlah_peserta' => 1,
        'study_program_id' => null,
    ]);

    expect(app(ApplicantQuotaService::class)->snapshot($period)['law']['filled'])->toBe(1);
});

test('pemohon yang masih magang dapat mengajukan layanan magang dan penelitian', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $activePracticeCategory = applicantPortalCategory(['name' => 'Magang / PKL', 'slug' => 'magang-pkl']);
    $combinedCategory = applicantPortalCategory([
        'name' => 'Magang dan Penelitian',
        'slug' => 'magang-dan-penelitian',
        'has_abstract' => true,
        'sort_order' => 2,
    ]);
    $profile = applicantPortalProfile($applicant, ['faculty' => null]);
    $applicant->registrations()->create([
        'registration_number' => 'REG-PRACTICE-ACTIVE-2',
        'period_id' => $period->id,
        'category_id' => $activePracticeCategory->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('data-slug="magang-dan-penelitian" data-practice="1" data-penelitian="0" data-abstract="1"', false)
        ->assertDontSee('data-slug="magang-dan-penelitian" data-practice="1" data-penelitian="0" data-abstract="1" disabled', false);

    $this->post(route('portal.applications.store'), [
        'period_id' => $period->id,
        'category_id' => $combinedCategory->id,
        'jenjang_pendidikan' => 'S1',
        'institution_name' => $profile->institution_name,
        'nim_nisn' => $profile->nim_nisn,
        'study_program' => $profile->study_program,
        'semester' => $profile->semester,
        'keterangan' => 'Saya ingin menjelaskan rencana pengajuan.',
        'research_abstract' => 'Penelitian mengenai layanan hukum dan tata kelola administrasi.',
        'tujuan' => 'Melaksanakan magang sekaligus penelitian.',
    ])
        ->assertRedirect();

    $this->assertDatabaseHas('registrations', [
        'user_id' => $applicant->id,
        'category_id' => $combinedCategory->id,
        'research_abstract' => 'Penelitian mengenai layanan hukum dan tata kelola administrasi.',
    ]);
    $this->assertDatabaseHas('registration_practice_details', [
        'study_program' => $profile->study_program,
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'tujuan' => 'Melaksanakan magang sekaligus penelitian.',
        'jumlah_peserta' => 1,
    ]);
});

test('pengajuan siswa SMK dicatat sebagai PKL tanpa semester mahasiswa', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory(['name' => 'Magang / PKL', 'slug' => 'magang-pkl']);
    $profile = applicantPortalProfile($applicant, [
        'applicant_type' => 'siswa_smk',
        'faculty' => null,
        'study_program' => 'Rekayasa Perangkat Lunak',
        'semester' => 1,
    ]);

    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $category->id,
            'jenjang_pendidikan' => 'SMK',
            'institution_name' => $profile->institution_name,
            'nim_nisn' => $profile->nim_nisn,
            'study_program' => $profile->study_program,
            'tujuan' => 'Melaksanakan PKL di Kejaksaan Negeri Sleman.',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('registration_practice_details', [
        'study_program' => $profile->study_program,
        'faculty' => null,
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'PKL',
        'semester' => null,
        'jumlah_peserta' => 1,
    ]);
    expect(app(ApplicantQuotaService::class)->snapshot($period)['non_law']['filled'])->toBe(1);
});

test('kuota menggunakan klasifikasi program studi dan fakultas sehingga ekonomi syariah di FEB masuk non hukum', function () {
    $this->seed(StudyProgramSeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory(['name' => 'Magang / PKL', 'slug' => 'magang-pkl']);
    applicantPortalProfile($applicant, [
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
        'study_program' => 'Ekonomi Syariah',
    ]);

    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $category->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'UIN Sunan Kalijaga',
            'nim_nisn' => '2110801001',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Ekonomi Syariah',
            'semester' => 6,
            'tujuan' => 'Melaksanakan magang di Kejaksaan Negeri Sleman.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('registration_practice_details', [
        'study_program' => 'Ekonomi Syariah',
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
        'study_program_category' => 'NON_HUKUM',
    ]);
    $quota = app(ApplicantQuotaService::class)->snapshot($period);
    expect($quota['law']['filled'])->toBe(0)
        ->and($quota['non_law']['filled'])->toBe(1);
});

test('admin cannot access applicant portal pages', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)->get(route('portal.index'))->assertForbidden();
});

test('pemohon non hukum dan smk melihat penempatan bidang tanpa jaksa pendamping di penugasan dan detail', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant, [
        'applicant_type' => 'siswa_smk',
        'faculty' => null,
        'study_program' => 'Multimedia',
        'semester' => 1,
    ]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory([
        'name' => 'Magang/PKL Non-Hukum & SMA/SMK',
        'slug' => SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
    ]);
    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-NONLAW-ASSIGN-01',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    $registration->practiceDetail()->create([
        'study_program' => 'Multimedia',
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'PKL',
        'asal_instansi' => 'SMK Negeri 1 Sleman',
        'jumlah_peserta' => 1,
        'tujuan' => 'PKL Multimedia',
    ]);
    PlacementRotation::query()->create([
        'registration_id' => $registration->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => today(),
        'end_date' => today()->addDays(30),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.assignments.index'))
        ->assertOk()
        ->assertSee('REG-NONLAW-ASSIGN-01')
        ->assertSee('Penempatan Bidang')
        ->assertSee('Aktif')
        ->assertSee(JaksaMentor::DEPARTMENTS['pembinaan'])
        ->assertSee('Penempatan Bidang Kerja · Non-Hukum & SMA/SMK')
        ->assertSee('Penempatan bidang bersifat fleksibel sesuai kebutuhan unit kerja.')
        ->assertSee('Ditempatkan sejak '.today()->copy()->locale('id')->translatedFormat('d M Y'))
        ->assertDontSee('Tanpa Jaksa Pembimbing')
        ->assertDontSee('Putaran 1')
        ->assertDontSee('Pembimbing belum ditentukan');

    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $registration))
        ->assertOk()
        ->assertSee(JaksaMentor::DEPARTMENTS['pembinaan'])
        ->assertSee('Penempatan Bidang Kerja · Non-Hukum & SMA/SMK')
        ->assertDontSee('Tanpa Jaksa Pembimbing')
        ->assertDontSee('Pembimbing belum ditentukan');
});

test('pemohon magang hukum tetap melihat putaran, jaksa pembimbing, bidang, rentang tanggal, dan badge status konsisten di penugasan', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ]);
    $period = applicantPortalPeriod();
    $hukumCat = applicantPortalCategory([
        'name' => 'Magang Hukum',
        'slug' => SubmissionCategory::SLUG_MAGANG_HUKUM,
        'sort_order' => 1,
    ]);
    $nonHukumCat = applicantPortalCategory([
        'name' => 'Magang/PKL Non-Hukum & SMA/SMK',
        'slug' => SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
        'sort_order' => 2,
    ]);

    $jaksaPidum = JaksaMentor::query()->create([
        'nip' => '198701012015011001',
        'name' => 'Jaksa Budi Santoso, S.H.',
        'department' => 'pidum',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    $hukumReg = $applicant->registrations()->create([
        'registration_number' => 'REG-LAW-ASSIGN-01',
        'period_id' => $period->id,
        'category_id' => $hukumCat->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    $hukumReg->practiceDetail()->create([
        'study_program' => 'Ilmu Hukum',
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Gadjah Mada',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang hukum pidum',
    ]);

    $startDate = Carbon::parse('2026-08-03');
    $endDate = Carbon::parse('2026-09-02');
    PlacementRotation::query()->create([
        'registration_id' => $hukumReg->id,
        'jaksa_id' => $jaksaPidum->id,
        'department' => 'pidum',
        'rotation_round' => 1,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    // Simulasikan penempatan Non-Hukum berstatus selesai untuk memverifikasi badge Selesai & label bidang
    $completedNonHukumReg = $applicant->registrations()->create([
        'registration_number' => 'REG-NONLAW-DONE-01',
        'period_id' => $period->id,
        'category_id' => $nonHukumCat->id,
        'status' => 'selesai',
        'submitted_at' => now()->subDays(10),
    ]);
    $completedNonHukumReg->practiceDetail()->create([
        'study_program' => 'Akuntansi',
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Negeri Yogyakarta',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang pembinaan',
    ]);
    $completedStartDate = Carbon::parse('2026-07-01');
    PlacementRotation::query()->create([
        'registration_id' => $completedNonHukumReg->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => $completedStartDate,
        'end_date' => Carbon::parse('2026-07-31'),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);

    $expectedDateRange = $startDate->copy()->locale('id')->translatedFormat('d M Y')
        .' – '
        .$endDate->copy()->locale('id')->translatedFormat('d M Y');
    $expectedCompletedSince = 'Ditempatkan sejak '.$completedStartDate->copy()->locale('id')->translatedFormat('d M Y');

    Model::preventLazyLoading(true);
    try {
        $response = $this->actingAs($applicant)
            ->get(route('portal.assignments.index'))
            ->assertOk()
            ->assertSee('REG-LAW-ASSIGN-01')
            ->assertSee('Putaran 1')
            ->assertSee('Jaksa Budi Santoso, S.H.')
            ->assertSee(JaksaMentor::DEPARTMENTS['pidum'])
            ->assertSee($expectedDateRange)
            ->assertSee('Aktif')
            ->assertSee('REG-NONLAW-DONE-01')
            ->assertSee('Penempatan Bidang')
            ->assertSee(JaksaMentor::DEPARTMENTS['pembinaan'])
            ->assertSee('Selesai')
            ->assertSee($expectedCompletedSince);

        expect($response->getContent())
            ->toMatch('/<span[^>]*border-slate-200 bg-slate-50 text-emerald-800[^>]*>\s*Aktif\s*<\/span>/')
            ->toMatch('/<span[^>]*border-slate-200 bg-slate-100 text-slate-700[^>]*>\s*Selesai\s*<\/span>/');
    } finally {
        Model::preventLazyLoading(false);
    }

    // Verifikasi fallback saat start_date null pada Non-Hukum & fallback cabang tanpa jaksa/bidang
    $nullDateRotation = new PlacementRotation([
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => null,
        'status' => 'active',
    ]);
    $undeterminedRotation = new PlacementRotation([
        'department' => null,
        'rotation_round' => 1,
        'start_date' => null,
        'status' => 'scheduled',
    ]);
    $fallbackReg = $completedNonHukumReg->replicate();
    $fallbackReg->setRelation('period', $period);
    $fallbackReg->setRelation('category', $nonHukumCat);
    $fallbackReg->setRelation('rotations', collect([$nullDateRotation, $undeterminedRotation]));

    $fallbackHtml = view('portal.assignments.index', [
        'registrations' => collect([$fallbackReg]),
    ])->render();

    expect($fallbackHtml)
        ->toContain('Tanggal penempatan belum ditentukan')
        ->toContain('Penempatan belum ditentukan');
});

test('ajukan layanan portal menegakkan kesesuaian prodi, jenjang d3/d4 pkl, sinkronisasi kuota, dan batas maksimal 25', function () {
    $period = applicantPortalPeriod([
        'kuota_hukum' => 40,
        'kuota_non_hukum_sma' => 40,
    ]);
    $hukumCat = applicantPortalCategory([
        'name' => 'Magang Hukum',
        'slug' => SubmissionCategory::SLUG_MAGANG_HUKUM,
        'sort_order' => 1,
    ]);
    $nonHukumCat = applicantPortalCategory([
        'name' => 'Magang/PKL Non-Hukum & SMA/SMK',
        'slug' => SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
        'sort_order' => 2,
    ]);
    $hukumQuota = Quota::query()->create(['period_id' => $period->id, 'category_id' => $hukumCat->id, 'capacity' => 25, 'filled' => 0]);
    $nonHukumQuota = Quota::query()->create(['period_id' => $period->id, 'category_id' => $nonHukumCat->id, 'capacity' => 25, 'filled' => 0]);

    $prodiHukum = StudyProgram::query()->create(['name' => 'Ilmu Hukum', 'kategori' => StudyProgram::KATEGORI_HUKUM]);
    $prodiManajemen = StudyProgram::query()->create(['name' => 'Manajemen', 'kategori' => StudyProgram::KATEGORI_NON_HUKUM]);
    $hukumCat->studyPrograms()->sync([$prodiHukum->id]);
    $nonHukumCat->studyPrograms()->sync([$prodiManajemen->id]);

    $snapshot = app(ApplicantQuotaService::class)->snapshot($period);
    expect($snapshot['law']['capacity'])->toBe(25)
        ->and($snapshot['non_law']['capacity'])->toBe(25);

    $nonHukumUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($nonHukumUser, [
        'applicant_type' => 'mahasiswa',
        'faculty' => 'Fakultas Ekonomi',
        'study_program' => 'Manajemen',
    ]);

    $this->actingAs($nonHukumUser)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $hukumCat->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-NH-1',
            'study_program' => 'Manajemen',
            'semester' => 6,
            'tujuan' => 'Mencoba mendaftar ke Magang Hukum.',
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors('category_id');

    $diplomaUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($diplomaUser, [
        'applicant_type' => 'mahasiswa',
        'faculty' => 'Sekolah Vokasi',
        'study_program' => 'D3 Manajemen',
    ]);

    $this->actingAs($diplomaUser)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $nonHukumCat->id,
            'jenjang_pendidikan' => 'D3',
            'institution_name' => 'Sekolah Vokasi',
            'nim_nisn' => 'NIM-D3-1',
            'study_program' => 'D3 Manajemen',
            'semester' => 4,
            'tujuan' => 'Melaksanakan PKL Diploma.',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('registration_practice_details', [
        'study_program' => 'D3 Manajemen',
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'PKL',
    ]);
    expect($nonHukumQuota->fresh()->filled)->toBe(1)
        ->and($hukumQuota->fresh()->filled)->toBe(0);
});

test('pemohon tidak dapat mengunggah ulang dokumen jika pengajuan sudah berstatus ditolak', function () {
    Storage::fake('local');
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory(['name' => 'Penelitian', 'slug' => 'penelitian', 'has_abstract' => true]);
    $documentType = DocumentType::query()->create([
        'name' => 'Proposal',
        'slug' => 'proposal',
        'max_size_kb' => 2048,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);
    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-REJECTED-001',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'ditolak',
        'submitted_at' => now(),
    ]);
    $document = $registration->documents()->create([
        'document_type_id' => $documentType->id,
        'file_path' => 'registrations/rejected/old.pdf',
        'original_name' => 'old.pdf',
        'file_size_kb' => 1,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
    ]);

    $this->actingAs($applicant)
        ->post(route('portal.applications.documents.replace', [$registration, $document]), [
            'document' => UploadedFile::fake()->createWithContent('baru.pdf', "%PDF-1.4\nBaru\n%%EOF"),
        ])
        ->assertRedirect(route('portal.applications.show', $registration))
        ->assertSessionHas('error');

    expect($registration->fresh()->status)->toBe('ditolak');
});

test('pemohon dapat menandai semua notifikasi sudah dibaca sekaligus', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $otherApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);

    $applicant->applicantNotifications()->createMany([
        ['title' => 'Notif 1', 'message' => 'Pesan 1'],
        ['title' => 'Notif 2', 'message' => 'Pesan 2'],
    ]);
    $otherNotif = $otherApplicant->applicantNotifications()->create([
        'title' => 'Notif Lain',
        'message' => 'Pesan lain',
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.notifications.index'))
        ->assertOk()
        ->assertSee('Tandai Semua Dibaca');

    $this->actingAs($applicant)
        ->post(route('portal.notifications.read-all'))
        ->assertRedirect(route('portal.notifications.index'))
        ->assertSessionHas('success');

    expect($applicant->applicantNotifications()->whereNull('read_at')->count())->toBe(0)
        ->and($otherNotif->fresh()->read_at)->toBeNull();
});

test('profil pemohon menampilkan informasi akademik dan ganti password mengarahkan ke portal', function () {
    $applicant = User::factory()->create([
        'role' => 'pemohon',
        'is_active' => true,
        'password' => Hash::make('OldPass123!'),
    ]);
    $profile = applicantPortalProfile($applicant, [
        'institution_name' => 'Universitas Gadjah Mada',
        'study_program' => 'Ilmu Hukum',
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.profile'))
        ->assertOk()
        ->assertSee('Informasi Pendaftar & Akademik')
        ->assertDontSee('name="nik"', false)
        ->assertDontSee('Nomor Induk Kependudukan')
        ->assertSee('Universitas Gadjah Mada')
        ->assertSee('Ilmu Hukum');

    $this->actingAs($applicant)
        ->post(route('password.update'), [
            'current_password' => 'OldPass123!',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])
        ->assertRedirect(route('portal.index'));
});

test('halaman profil pemohon merender toggle visibilitas kata sandi yang aksesibel', function () {
    $applicant = User::factory()->create([
        'role' => 'pemohon',
        'is_active' => true,
    ]);
    applicantPortalProfile($applicant);

    $response = $this->actingAs($applicant)->get(route('portal.profile'));

    $response->assertOk();
    $response->assertSee('initPasswordToggles', false);
    $response->assertSee('passwordToggleBound', false);

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($response->getContent());
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $expectedToggles = [
        'current_password' => 'Tampilkan kata sandi saat ini',
        'password' => 'Tampilkan kata sandi baru',
        'password_confirmation' => 'Tampilkan konfirmasi kata sandi',
    ];

    $passwordInputs = $xpath->query("//input[@type='password']");
    expect($passwordInputs?->length)->toBe(count($expectedToggles));

    foreach ($expectedToggles as $fieldId => $expectedLabel) {
        $inputs = $xpath->query("//input[@id='{$fieldId}']");
        expect($inputs)->not->toBeFalse()
            ->and($inputs->length)->toBe(1);

        $input = $inputs->item(0);
        expect($input->getAttribute('type'))->toBe('password')
            ->and($input->getAttribute('class'))->toMatch('/\bpr-10\b/')
            ->and($input->parentNode?->getAttribute('class') ?? '')->toMatch('/\brelative\b/');

        $buttons = $xpath->query("//button[@data-password-toggle='{$fieldId}']");
        expect($buttons)->not->toBeFalse()
            ->and($buttons->length)->toBe(1);

        $button = $buttons->item(0);
        expect($button->getAttribute('type'))->toBe('button')
            ->and($button->getAttribute('aria-controls'))->toBe($fieldId)
            ->and($button->getAttribute('aria-pressed'))->toBe('false')
            ->and($button->getAttribute('aria-label'))->toBe($expectedLabel)
            ->and($button->getAttribute('title'))->toBe($expectedLabel);

        $eyeIcons = $xpath->query(".//*[@data-password-icon='eye']", $button);
        $eyeOffIcons = $xpath->query(".//*[@data-password-icon='eye-off']", $button);

        expect($eyeIcons?->length)->toBe(1)
            ->and($eyeIcons->item(0)->getAttribute('class'))->not->toMatch('/\bhidden\b/')
            ->and($eyeOffIcons?->length)->toBe(1)
            ->and($eyeOffIcons->item(0)->getAttribute('class'))->toMatch('/\bhidden\b/')
            ->and($xpath->query('.//path', $eyeOffIcons->item(0))?->length)->toBe(3)
            ->and($xpath->query('.//line', $eyeOffIcons->item(0))?->length)->toBe(1);
    }

    // Non-password fields on profile page must not render toggle buttons
    expect($xpath->query("//button[@data-password-toggle='name']")?->length)->toBe(0)
        ->and($xpath->query("//button[@data-password-toggle='email']")?->length)->toBe(0)
        ->and($xpath->query("//button[@data-password-toggle='phone_number']")?->length)->toBe(0);
});

test('pemohon dapat melakukan logout dari portal pemohon', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('portal-logout-form', false)
        ->assertSee(route('logout'), false);

    $this->actingAs($applicant)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('pemohon dapat mengajukan penelitian, penkum, dan pengadilan semu tanpa gelombang periode dan tanpa batas kuota', function () {
    Storage::fake('local');
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant, [
        'study_program' => 'Ilmu Hukum',
        'faculty' => 'Fakultas Hukum',
    ]);

    // Pastikan tidak ada periode aktif sama sekali
    Period::query()->update(['is_active' => false]);

    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first();
    $penkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->first();
    $pengadilanSemu = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->first();

    expect($penelitian->requiresPeriod())->toBeFalse()
        ->and($penelitian->isUnlimitedQuota())->toBeTrue()
        ->and($penkum->requiresPeriod())->toBeFalse()
        ->and($penkum->isUnlimitedQuota())->toBeTrue()
        ->and($pengadilanSemu->requiresPeriod())->toBeFalse()
        ->and($pengadilanSemu->isUnlimitedQuota())->toBeTrue();

    // 1. Pengajuan Penelitian (hanya 1 file Dokumen Persyaratan PDF Gabungan)
    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();

    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'category_id' => $penelitian->id,
            'period_id' => null,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-RISET-1',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'research_abstract' => 'Abstrak riset tindak pidana korupsi...',
            'judul_kegiatan' => 'Analisis Yuridis Penanganan Tipikor',
            'deskripsi_kegiatan' => 'Penelitian untuk skripsi di Kejaksaan Negeri Sleman.',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(24)->toDateString(),
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-penelitian.pdf', 200, 'application/pdf'),
            ],
        ])
        ->assertRedirect();

    $regPenelitian = Registration::where('category_id', $penelitian->id)->where('user_id', $applicant->id)->first();
    expect($regPenelitian)->not->toBeNull()
        ->and($regPenelitian->period_id)->toBeNull()
        ->and($regPenelitian->activityDetail)->not->toBeNull()
        ->and($regPenelitian->activityDetail->jenis_kegiatan)->toBe('PENELITIAN')
        ->and($regPenelitian->activityDetail->tanggal_mulai?->toDateString())->toBe(now()->addDays(10)->toDateString())
        ->and($regPenelitian->activityDetail->tanggal_selesai?->toDateString())->toBe(now()->addDays(24)->toDateString())
        ->and($regPenelitian->documents()->count())->toBe(1);

    // 2. Pengajuan Penkum / Luhkum (hanya 1 file Dokumen Persyaratan PDF Gabungan + asal_instansi)
    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'category_id' => $penkum->id,
            'period_id' => null,
            'asal_instansi' => 'SMA Negeri 1 Sleman',
            'judul_kegiatan' => 'Penyuluhan Hukum Kesadaran UU ITE',
            'deskripsi_kegiatan' => 'Program penerangan hukum bagi komunitas pemuda.',
            'tanggal_pelaksanaan' => now()->addDays(14)->toDateString(),
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-penkum.pdf', 200, 'application/pdf'),
            ],
        ])
        ->assertRedirect();

    $regPenkum = Registration::where('category_id', $penkum->id)->where('user_id', $applicant->id)->first();
    expect($regPenkum)->not->toBeNull()
        ->and($regPenkum->period_id)->toBeNull()
        ->and($regPenkum->activityDetail)->not->toBeNull()
        ->and($regPenkum->activityDetail->jenis_kegiatan)->toBe('PENKUM_LUHKUM')
        ->and($regPenkum->activityDetail->asal_instansi)->toBe('SMA Negeri 1 Sleman')
        ->and($regPenkum->documents()->count())->toBe(1);

    // 3. Pengajuan Pengadilan Semu (hanya 1 file Dokumen Persyaratan PDF Gabungan + asal_instansi)
    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'category_id' => $pengadilanSemu->id,
            'period_id' => null,
            'asal_instansi' => 'Fakultas Hukum UGM',
            'judul_kegiatan' => 'Simulasi Sidang Semu Perkara Pidana',
            'deskripsi_kegiatan' => 'Bimbingan teknis jaksa penuntut umum untuk moot court fakultas hukum.',
            'tanggal_pelaksanaan' => now()->addDays(20)->toDateString(),
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-mootcourt.pdf', 200, 'application/pdf'),
            ],
        ])
        ->assertRedirect();

    $regPengadilan = Registration::where('category_id', $pengadilanSemu->id)->where('user_id', $applicant->id)->first();
    expect($regPengadilan)->not->toBeNull()
        ->and($regPengadilan->period_id)->toBeNull()
        ->and($regPengadilan->activityDetail)->not->toBeNull()
        ->and($regPengadilan->activityDetail->jenis_kegiatan)->toBe('PENGADILAN_SEMU')
        ->and($regPengadilan->documents()->count())->toBe(1)
        ->and($regPenelitian->registration_number)->toBe(now()->format('Ymd').'-001')
        ->and($regPenkum->registration_number)->toBe(now()->format('Ymd').'-002')
        ->and($regPengadilan->registration_number)->toBe(now()->format('Ymd').'-003');

    // 4. Pastikan detail pengajuan di portal tampil tanpa error meski period_id null
    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $regPenelitian))
        ->assertOk()
        ->assertSee('Sepanjang Tahun (Tanpa Batasan Periode)')
        ->assertSee('Analisis Yuridis Penanganan Tipikor');

    $this->actingAs($applicant)
        ->get(route('portal.applications.index'))
        ->assertOk()
        ->assertSee('Sepanjang Tahun (Tanpa Periode)');

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee($regPenelitian->registration_number)
        ->assertSee($regPenkum->registration_number)
        ->assertSee($regPengadilan->registration_number)
        ->assertSee($penelitian->name);
});

test('halaman penugasan menampilkan pengajuan magang disetujui yang menunggu penempatan dan mengecualikan layanan non magang', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();

    $magangHukum = applicantPortalCategory([
        'name' => 'Magang Hukum',
        'slug' => SubmissionCategory::SLUG_MAGANG_HUKUM,
        'sort_order' => 1,
    ]);
    $magangNonHukum = applicantPortalCategory([
        'name' => 'Magang/PKL Non-Hukum & SMA/SMK',
        'slug' => SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
        'sort_order' => 2,
    ]);
    $penelitian = applicantPortalCategory([
        'name' => 'Penelitian',
        'slug' => SubmissionCategory::SLUG_PENELITIAN,
        'has_abstract' => true,
        'sort_order' => 3,
    ]);

    $approvedHukum = $applicant->registrations()->create([
        'registration_number' => 'REG-WAIT-HUKUM-01',
        'period_id' => $period->id,
        'category_id' => $magangHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now()->subDays(2),
    ]);
    $approvedHukum->practiceDetail()->create([
        'study_program' => 'Ilmu Hukum',
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang hukum',
    ]);

    $approvedNonHukum = $applicant->registrations()->create([
        'registration_number' => 'REG-WAIT-NONHUKUM-01',
        'period_id' => $period->id,
        'category_id' => $magangNonHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now()->subDay(),
    ]);
    $approvedNonHukum->practiceDetail()->create([
        'study_program' => 'Manajemen',
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang non-hukum',
    ]);

    $approvedPenelitian = $applicant->registrations()->create([
        'registration_number' => 'REG-NONMAGANG-APP-01',
        'period_id' => null,
        'category_id' => $penelitian->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    $approvedPenelitian->activityDetail()->create([
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Riset Hukum Pidana',
        'deskripsi_kegiatan' => 'Riset akademik',
        'tanggal_pelaksanaan' => today()->addWeeks(2),
        'jumlah_peserta' => 1,
        'asal_instansi' => 'Universitas Contoh',
    ]);

    $pendingHukum = $applicant->registrations()->create([
        'registration_number' => 'REG-PENDING-HUKUM-01',
        'period_id' => $period->id,
        'category_id' => $magangHukum->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.assignments.index'))
        ->assertOk()
        ->assertSee('REG-WAIT-HUKUM-01')
        ->assertSee('REG-WAIT-NONHUKUM-01')
        ->assertSee('Menunggu penempatan')
        ->assertSee('Penugasan penempatan belum tersedia.')
        ->assertDontSee('REG-NONMAGANG-APP-01')
        ->assertDontSee('REG-PENDING-HUKUM-01');
});

test('detail pengajuan dan beranda menampilkan jadwal pelaksanaan magang berformat indonesia dan aman terhadap nilai null', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    $period = applicantPortalPeriod([
        'name' => 'Periode Gelombang II 2026',
        'slug' => 'periode-gelombang-ii-2026',
        'registration_start_at' => Carbon::parse('2026-07-01 08:00:00'),
        'registration_end_at' => Carbon::parse('2026-07-31 17:00:00'),
        'internship_start_date' => '2026-08-03',
        'internship_end_date' => '2026-10-30',
    ]);

    $magangHukum = applicantPortalCategory([
        'name' => 'Magang Hukum',
        'slug' => SubmissionCategory::SLUG_MAGANG_HUKUM,
        'sort_order' => 1,
    ]);
    $penelitian = applicantPortalCategory([
        'name' => 'Penelitian',
        'slug' => SubmissionCategory::SLUG_PENELITIAN,
        'has_abstract' => true,
        'sort_order' => 2,
    ]);

    $practiceReg = $applicant->registrations()->create([
        'registration_number' => 'REG-JADWAL-01',
        'period_id' => $period->id,
        'category_id' => $magangHukum->id,
        'status' => 'disetujui',
        'submitted_at' => Carbon::parse('2026-07-10 10:15:00'),
    ]);
    $practiceReg->practiceDetail()->create([
        'study_program' => 'Ilmu Hukum',
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang hukum',
    ]);

    $practiceWithoutPeriod = $applicant->registrations()->create([
        'registration_number' => 'REG-JADWAL-NULL-01',
        'period_id' => null,
        'category_id' => $magangHukum->id,
        'status' => 'diajukan',
        'submitted_at' => Carbon::parse('2026-07-11 09:00:00'),
    ]);
    $practiceWithoutPeriod->practiceDetail()->create([
        'study_program' => 'Ilmu Hukum',
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang tanpa periode',
    ]);

    $activityWithoutPeriod = $applicant->registrations()->create([
        'registration_number' => 'REG-RISET-NULL-01',
        'period_id' => null,
        'category_id' => $penelitian->id,
        'status' => 'diajukan',
        'submitted_at' => Carbon::parse('2026-07-12 09:00:00'),
    ]);
    $activityWithoutPeriod->activityDetail()->create([
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Riset Tanpa Periode',
        'deskripsi_kegiatan' => 'Deskripsi',
        'tanggal_pelaksanaan' => Carbon::parse('2026-08-17'),
        'jumlah_peserta' => 1,
        'asal_instansi' => 'Universitas Contoh',
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $practiceReg))
        ->assertOk()
        ->assertSee('Jadwal pelaksanaan program')
        ->assertSee('03 Agustus 2026 s.d. 30 Oktober 2026')
        ->assertSee('10 Juli 2026, 10:15');

    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $practiceWithoutPeriod))
        ->assertOk()
        ->assertSee('Jadwal pelaksanaan program')
        ->assertSee('Jadwal pelaksanaan belum ditentukan');

    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $activityWithoutPeriod))
        ->assertOk()
        ->assertSee('17 Agustus 2026')
        ->assertSee('Sepanjang Tahun (Tanpa Batasan Periode)');

    $applicant->registrations()->create([
        'registration_number' => 'REG-SUBMITTED-NULL-01',
        'period_id' => null,
        'category_id' => $penelitian->id,
        'status' => 'diajukan',
        'submitted_at' => null,
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('03 Agt 2026 s.d. 30 Okt 2026')
        ->assertSee('REG-SUBMITTED-NULL-01');

    $this->actingAs($applicant)
        ->get(route('portal.assignments.index'))
        ->assertOk()
        ->assertSee('03 Agt 2026 s.d. 30 Okt 2026');

    $emptyDatesPeriod = new Period(['name' => 'Periode Kosong']);
    $startOnlyPeriod = new Period(['name' => 'Periode Awal', 'internship_start_date' => '2026-08-03']);
    $endOnlyPeriod = new Period(['name' => 'Periode Akhir', 'internship_end_date' => '2026-10-30']);

    expect($emptyDatesPeriod->formattedInternshipSchedule())->toBeNull()
        ->and($startOnlyPeriod->formattedInternshipSchedule())->toBe('Mulai 03 Agustus 2026')
        ->and($endOnlyPeriod->formattedInternshipSchedule())->toBe('s.d. 30 Oktober 2026');

    $nullDateHtml = view('portal.index', [
        'user' => $applicant,
        'recentRegistrations' => collect(),
        'periodSnapshots' => collect([[
            'period' => $emptyDatesPeriod,
            'quota' => [
                'law' => ['capacity' => 25, 'filled' => 0, 'remaining' => 25],
                'non_law' => ['capacity' => 25, 'filled' => 0, 'remaining' => 25],
                'categories' => [],
            ],
            'is_open' => false,
            'is_full' => false,
        ]]),
        'otherCategories' => collect(),
        'statusCounts' => collect([
            'diajukan' => 0,
            'perlu_perbaikan' => 0,
            'disetujui' => 0,
            'berlangsung' => 0,
        ]),
        'internshipState' => null,
        'isProfileComplete' => true,
    ])->render();

    expect($nullDateHtml)
        ->toContain('Periode Kosong')
        ->toContain('Pendaftaran Belum ditentukan');
});

test('beranda menampilkan ringkasan period snapshots beserta kuota, terisi, sisa, jadwal, dan status buka tutup untuk magang hukum dan non hukum', function () {
    $this->seed(CategorySeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $nonHukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $openPeriod = applicantPortalPeriod([
        'name' => 'Gelombang Aktif Q4 2026',
        'slug' => 'gelombang-aktif-q4-2026',
        'registration_start_at' => now()->subDays(5),
        'registration_end_at' => now()->addDays(15),
        'internship_start_date' => '2026-12-01',
        'internship_end_date' => '2027-02-28',
        'is_active' => true,
        'kuota_hukum' => 10,
        'kuota_non_hukum_sma' => 2,
    ]);

    $outsideWindowPeriod = applicantPortalPeriod([
        'name' => 'Gelombang Tutup Q2 2026',
        'slug' => 'gelombang-tutup-q2-2026',
        'registration_start_at' => now()->subMonths(5),
        'registration_end_at' => now()->subMonths(4),
        'internship_start_date' => '2026-05-01',
        'internship_end_date' => '2026-07-31',
        'is_active' => true,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ]);

    $inactivePeriod = applicantPortalPeriod([
        'name' => 'Gelombang Nonaktif Q3 2026',
        'slug' => 'gelombang-nonaktif-q3-2026',
        'registration_start_at' => now()->subMonths(3),
        'registration_end_at' => now()->subMonths(2),
        'internship_start_date' => '2026-09-01',
        'internship_end_date' => '2026-11-30',
        'is_active' => false,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ]);

    // 3 pendaftar Magang Hukum pada openPeriod -> terisi 3, sisa 7 (Buka)
    foreach (range(1, 3) as $index) {
        $peer = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
        applicantPortalProfile($peer);
        $reg = $peer->registrations()->create([
            'registration_number' => "REG-SNAP-HUKUM-0{$index}",
            'period_id' => $openPeriod->id,
            'category_id' => $hukumCat->id,
            'status' => 'diajukan',
            'submitted_at' => now(),
        ]);
        $reg->practiceDetail()->create([
            'study_program' => 'Ilmu Hukum',
            'study_program_category' => 'HUKUM',
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'Universitas Contoh',
            'jumlah_peserta' => 1,
            'tujuan' => 'Magang hukum',
        ]);
    }

    // 2 pendaftar Non-Hukum pada openPeriod -> terisi 2, sisa 0 (Tutup / Penuh)
    foreach (range(1, 2) as $index) {
        $peer = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
        applicantPortalProfile($peer, [
            'faculty' => 'Fakultas Ekonomi',
            'study_program' => 'Manajemen',
        ]);
        $reg = $peer->registrations()->create([
            'registration_number' => "REG-SNAP-NONHUKUM-0{$index}",
            'period_id' => $openPeriod->id,
            'category_id' => $nonHukumCat->id,
            'status' => 'disetujui',
            'submitted_at' => now(),
        ]);
        $reg->practiceDetail()->create([
            'study_program' => 'Manajemen',
            'study_program_category' => 'NON_HUKUM',
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'Universitas Contoh',
            'jumlah_peserta' => 1,
            'tujuan' => 'Magang non hukum',
        ]);
    }

    $response = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Periode dan kuota')
        ->assertSee('Gelombang Aktif Q4 2026')
        ->assertSee('01 Des 2026 s.d. 28 Feb 2027')
        ->assertSee('Gelombang Tutup Q2 2026')
        ->assertSee('Magang Hukum')
        ->assertSee('Magang/PKL Non-Hukum & SMA/SMK')
        ->assertSee('Dibuka')
        ->assertSee('Belum / Tidak dalam masa pendaftaran')
        ->assertDontSee('Gelombang Nonaktif Q3 2026')
        ->assertDontSee('01 Sep 2026 s.d. 30 Nov 2026')
        ->assertDontSee('Tidak aktif')
        ->assertSee('Ajukan pada periode ini')
        ->assertSee('href="'.route('portal.applications.create', ['period_id' => $openPeriod->id]).'"', false)
        ->assertDontSee('href="'.route('portal.applications.create', ['period_id' => $outsideWindowPeriod->id]).'"', false);

    // Pastikan angka kuota, terisi, sisa untuk kedua pool tampil di halaman
    $html = $response->getContent();
    expect($html)->toContain('terisi')
        ->toContain('slot')
        ->toMatch('/Magang Hukum.*?3 \/ 10 terisi.*?Sisa 7 slot/s')
        ->toMatch('/Magang\/PKL Non-Hukum &amp; SMA\/SMK.*?2 \/ 2 terisi.*?Sisa 0 slot/s');
});

test('beranda hanya menampilkan periode aktif dan menampilkan empty state jika hanya ada periode nonaktif', function () {
    $this->seed(CategorySeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    applicantPortalPeriod([
        'name' => 'Gelombang Nonaktif Tersembunyi 2026',
        'slug' => 'gelombang-nonaktif-tersembunyi-2026',
        'is_active' => false,
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertDontSee('Gelombang Nonaktif Tersembunyi 2026')
        ->assertDontSee('Tidak aktif')
        ->assertSee('Belum Ada Gelombang Dibuka')
        ->assertSee('Saat ini belum ada periode pendaftaran magang yang sedang dibuka.');

    applicantPortalPeriod([
        'name' => 'Gelombang Aktif Tampil 2026',
        'slug' => 'gelombang-aktif-tampil-2026',
        'is_active' => true,
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Gelombang Aktif Tampil 2026')
        ->assertDontSee('Gelombang Nonaktif Tersembunyi 2026')
        ->assertDontSee('Belum Ada Gelombang Dibuka');
});

test('beranda menandai periode penuh saat kuota hukum dan non hukum habis meski layanan non magang aktif serta menangani kondisi tanpa periode', function () {
    $this->seed(CategorySeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Belum Ada Gelombang Dibuka')
        ->assertSee('Saat ini belum ada periode pendaftaran magang yang sedang dibuka.')
        ->assertSee('Belum ada pengajuan')
        ->assertSee('Pilih layanan yang tersedia untuk memulai pengajuan.');

    $hukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $nonHukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $fullPeriod = applicantPortalPeriod([
        'name' => 'Gelombang Penuh 2026',
        'slug' => 'gelombang-penuh-2026',
        'registration_start_at' => now()->subDays(2),
        'registration_end_at' => now()->addDays(10),
        'is_active' => true,
        'kuota_hukum' => 1,
        'kuota_non_hukum_sma' => 1,
    ]);

    $peerHukum = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regHukum = $peerHukum->registrations()->create([
        'registration_number' => 'REG-FULL-H-01',
        'period_id' => $fullPeriod->id,
        'category_id' => $hukumCat->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $regHukum->practiceDetail()->create([
        'study_program' => 'Ilmu Hukum',
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang hukum',
    ]);

    $peerNonHukum = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regNonHukum = $peerNonHukum->registrations()->create([
        'registration_number' => 'REG-FULL-NH-01',
        'period_id' => $fullPeriod->id,
        'category_id' => $nonHukumCat->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $regNonHukum->practiceDetail()->create([
        'study_program' => 'Manajemen',
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang non hukum',
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Gelombang Penuh 2026')
        ->assertSee('Kuota Penuh')
        ->assertDontSee('Ajukan pada periode ini');
});

test('kategori non magang hukum hanya meminta 1 file dokumen persyaratan sedangkan magang hukum meminta 2 file termasuk krs semester 5', function () {
    Storage::fake('local');
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);

    $period = applicantPortalPeriod();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $penkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();
    $pengadilanSemu = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->firstOrFail();

    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    // Verifikasi matriks DB hasil DocumentTypeSeeder
    expect($magangHukum->documentTypes()->pluck('document_types.slug')->sort()->values()->all())
        ->toBe([DocumentType::SLUG_DOKUMEN_PERSYARATAN, DocumentType::SLUG_KRS_SEMESTER_5]);

    foreach ([$magangNonHukum, $penelitian, $penkum, $pengadilanSemu] as $otherCategory) {
        expect($otherCategory->documentTypes()->pluck('document_types.slug')->all())
            ->toBe([DocumentType::SLUG_DOKUMEN_PERSYARATAN]);
    }

    // 1. Mahasiswa Hukum: form menampilkan 2 slot wajib, submit tanpa KRS ditolak, submit 2 file berhasil
    $lawApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($lawApplicant, [
        'applicant_type' => 'mahasiswa',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
    ]);

    $this->actingAs($lawApplicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('name="documents['.$docPersyaratan->id.']"', false)
        ->assertSee('name="documents['.$docKrs->id.']"', false)
        ->assertSee('data-category-ids="'.$magangHukum->id.'"', false);

    $this->actingAs($lawApplicant)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-LAW-1',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'tujuan' => 'Magang hukum di Kejaksaan Negeri Sleman.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan.pdf', 300, 'application/pdf'),
            ],
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors("documents.{$docKrs->id}");

    $this->actingAs($lawApplicant)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-LAW-1',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'tujuan' => 'Magang hukum di Kejaksaan Negeri Sleman.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan.pdf', 300, 'application/pdf'),
                $docKrs->id => UploadedFile::fake()->image('krs-semester-5.jpg'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $lawRegistration = Registration::where('user_id', $lawApplicant->id)->firstOrFail();
    expect($lawRegistration->documents()->count())->toBe(2);

    // 2. Mahasiswa Non-Hukum: hanya diminta 1 file Dokumen Persyaratan, cukup 1 file untuk submit
    $nonLawApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($nonLawApplicant, [
        'applicant_type' => 'mahasiswa',
        'faculty' => 'Fakultas Ekonomi',
        'study_program' => 'Manajemen',
    ]);

    $this->actingAs($nonLawApplicant)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangNonHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-NONLAW-1',
            'study_program' => 'Manajemen',
            'semester' => 6,
            'tujuan' => 'Magang non-hukum di Kejaksaan Negeri Sleman.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-nonhukum.pdf', 300, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $nonLawRegistration = Registration::where('user_id', $nonLawApplicant->id)->firstOrFail();
    expect($nonLawRegistration->documents()->count())->toBe(1)
        ->and($nonLawRegistration->documents->first()->documentType->slug)->toBe(DocumentType::SLUG_DOKUMEN_PERSYARATAN);
});

test('perubahan allowed extensions dan max size kb oleh admin langsung berlaku pada validasi upload dan form portal pemohon', function () {
    Storage::fake('local');
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant, [
        'applicant_type' => 'mahasiswa',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
    ]);
    $period = applicantPortalPeriod();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    // Admin mengubah setting KRS menjadi hanya 'pdf' dan batas ukuran 500 KB,
    // serta mengubah Dokumen Persyaratan menjadi maks 4096 KB (4 MB) dan ekstensi 'pdf,zip'
    $this->actingAs($admin)
        ->put(route('admin.document-types.update', $docKrs), [
            'name' => $docKrs->name,
            'description' => $docKrs->description,
            'allowed_extensions' => ['pdf'],
            'max_size_kb' => 500,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.document-types.index'));

    $this->actingAs($admin)
        ->put(route('admin.document-types.update', $docPersyaratan), [
            'name' => $docPersyaratan->name,
            'description' => $docPersyaratan->description,
            'allowed_extensions' => ['pdf', 'zip'],
            'max_size_kb' => 4096,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.document-types.index'));

    // Form create di portal langsung merefleksikan accept & label ukuran dari DB
    $createHtml = $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('Maksimal 500 KB · PDF')
        ->assertSee('Maksimal 4.0 MB · PDF, ZIP')
        ->getContent();

    expect($createHtml)
        ->toMatch('/id="document-'.$docKrs->id.'"[^>]*accept="\.pdf"/')
        ->toMatch('/id="document-'.$docPersyaratan->id.'"[^>]*accept="\.pdf,\.zip"/');

    // Upload KRS berformat JPG (ekstensi lama) harus ditolak
    $this->actingAs($applicant)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-UPLOAD-1',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'tujuan' => 'Magang hukum.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan.pdf', 500, 'application/pdf'),
                $docKrs->id => UploadedFile::fake()->image('krs.jpg'),
            ],
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors("documents.{$docKrs->id}");

    // Upload melebihi max_size_kb baru (KRS > 500 KB, Dokumen Persyaratan > 4096 KB) harus ditolak
    $this->actingAs($applicant)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-UPLOAD-1',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'tujuan' => 'Magang hukum.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-besar.pdf', 5000, 'application/pdf'),
                $docKrs->id => UploadedFile::fake()->create('krs-besar.pdf', 600, 'application/pdf'),
            ],
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors(["documents.{$docPersyaratan->id}", "documents.{$docKrs->id}"]);

    // Upload sesuai aturan baru Admin harus berhasil
    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-UPLOAD-1',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'tujuan' => 'Magang hukum.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-ok.pdf', 1000, 'application/pdf'),
                $docKrs->id => UploadedFile::fake()->create('krs-ok.pdf', 300, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $registration = Registration::where('user_id', $applicant->id)->firstOrFail();
    $krsDocument = $registration->documents()->where('document_type_id', $docKrs->id)->firstOrFail();

    // Saat dokumen KRS ditolak dan diunggah ulang, show & replaceDocument juga wajib mematuhi setting terbaru Admin
    $krsDocument->update(['status' => 'ditolak', 'keterangan' => 'Upload ulang dengan PDF maks 500 KB.']);
    $registration->update(['status' => 'perlu_perbaikan']);

    $showHtml = $this->actingAs($applicant)
        ->get(route('portal.applications.show', $registration))
        ->assertOk()
        ->assertSee('Maksimal 500 KB · PDF')
        ->getContent();
    expect($showHtml)->toMatch('/id="replace-document-'.$krsDocument->id.'"[^>]*accept="\.pdf"/');

    $this->actingAs($applicant)
        ->from(route('portal.applications.show', $registration))
        ->post(route('portal.applications.documents.replace', [$registration, $krsDocument]), [
            'document' => UploadedFile::fake()->image('revisi-krs.jpg'),
        ])
        ->assertRedirect(route('portal.applications.show', $registration))
        ->assertSessionHasErrors('document');

    $this->actingAs($applicant)
        ->from(route('portal.applications.show', $registration))
        ->post(route('portal.applications.documents.replace', [$registration, $krsDocument]), [
            'document' => UploadedFile::fake()->create('revisi-krs-besar.pdf', 600, 'application/pdf'),
        ])
        ->assertRedirect(route('portal.applications.show', $registration))
        ->assertSessionHasErrors('document');

    $this->actingAs($applicant)
        ->post(route('portal.applications.documents.replace', [$registration, $krsDocument]), [
            'document' => UploadedFile::fake()->create('revisi-krs-ok.pdf', 250, 'application/pdf'),
        ])
        ->assertRedirect(route('portal.applications.index'))
        ->assertSessionHasNoErrors();

    expect($krsDocument->fresh()->status)->toBe('pending');
});

test('formulir pengajuan portal menampilkan rincian berkas spesifik per kategori dari required_document_items dan fallback saat kosong', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant, [
        'applicant_type' => 'mahasiswa',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
    ]);
    applicantPortalPeriod();

    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $penkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();
    $pengadilanSemu = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->firstOrFail();

    $html = $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->getContent();

    $extractCategoryDetailBlock = static function (string $content, int $categoryId): string {
        $matched = preg_match(
            '/<div data-document-category-detail="'.$categoryId.'"[^>]*>(.*?)<\/div>/s',
            $content,
            $matches
        );

        expect($matched)->toBe(1);

        return $matches[1];
    };

    $hukumBlock = $extractCategoryDetailBlock($html, $magangHukum->id);
    expect($hukumBlock)
        ->toContain('<li>Surat Pengantar dari Kampus</li>')
        ->toContain('<li>Daftar Riwayat Hidup (CV)</li>')
        ->toContain('<li>Kartu Identitas (KTP / KTM)</li>')
        ->toContain('<li>Transkrip Nilai Sementara</li>')
        ->not->toContain('Proposal Penelitian');

    $nonHukumBlock = $extractCategoryDetailBlock($html, $magangNonHukum->id);
    expect($nonHukumBlock)
        ->toContain('<li>Surat Pengantar dari Kampus / Sekolah</li>')
        ->toContain('<li>Kartu Identitas (KTP / KTM / Kartu Pelajar)</li>')
        ->toContain('<li>Transkrip Nilai / Rapor Sementara</li>')
        ->not->toContain('Proposal Penelitian');

    $penelitianBlock = $extractCategoryDetailBlock($html, $penelitian->id);
    expect($penelitianBlock)
        ->toContain('<li>Surat Pengantar / Izin Penelitian dari Kampus</li>')
        ->toContain('<li>Proposal Penelitian</li>')
        ->not->toContain('Transkrip Nilai');

    $penkumBlock = $extractCategoryDetailBlock($html, $penkum->id);
    expect($penkumBlock)
        ->toContain('<li>Surat/proposal kegiatan</li>')
        ->toContain('<li>Daftar peserta dan/atau susunan acara kegiatan sesuai tema yang diangkat</li>')
        ->not->toContain('Proposal Penelitian');

    $pengadilanSemuBlock = $extractCategoryDetailBlock($html, $pengadilanSemu->id);
    expect($pengadilanSemuBlock)
        ->toContain('<li>Surat Permohonan Resmi dari Kampus / Sekolah</li>')
        ->toContain('<li>Daftar Peserta &amp; Jadwal Kegiatan</li>');

    // KRS Semester 5 (1 item deskripsi pada DocumentType) tampil sebagai paragraf singkat
    expect($html)->toContain('<p data-document-category-detail="'.$magangHukum->id.'" class="mb-2 hidden text-xs text-slate-500">Kartu Rencana Studi (KRS) Semester 5 aktif (wajib khusus mahasiswa S1 Magang Hukum).</p>');

    // Admin mengubah rincian Penkum menjadi 1 item -> portal tampilkan sebagai paragraf singkat
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $penkum), [
            'name' => $penkum->name,
            'description' => $penkum->description,
            'required_document_items' => ['Surat Permohonan Kegiatan Penkum'],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'));

    $singleItemHtml = $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->getContent();

    expect($singleItemHtml)
        ->toContain('<p data-document-category-detail="'.$penkum->id.'" class="mb-2 hidden text-xs text-slate-500">Surat Permohonan Kegiatan Penkum</p>')
        ->not->toContain('<div data-document-category-detail="'.$penkum->id.'"');

    // Admin mengosongkan rincian Penkum -> fallback ke DocumentType::descriptionItems()
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $penkum), [
            'name' => $penkum->name,
            'description' => $penkum->description,
            'required_document_items' => [],
            'has_abstract' => '0',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'));

    $fallbackHtml = $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->getContent();

    $fallbackPenkumBlock = $extractCategoryDetailBlock($fallbackHtml, $penkum->id);
    expect($fallbackPenkumBlock)
        ->toContain('<li>Surat Pengantar dari Kampus / Sekolah</li>')
        ->toContain('<li>Proposal Penelitian (khusus Penelitian)</li>');
});

test('isProfileComplete lulus tanpa kontak darurat dan IPK serta gagal bila biodata akademis atau identitas belum lengkap', function () {
    $tanpaProfil = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    expect($tanpaProfil->isProfileComplete())->toBeFalse();

    $lengkapTanpaDarurat = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $profileLengkap = applicantPortalProfile($lengkapTanpaDarurat, [
        'jenjang_pendidikan' => 'S1',
        'emergency_contact_name' => null,
        'emergency_contact_phone' => null,
        'gpa' => null,
        'semester' => 6,
    ]);
    expect($profileLengkap->isAcademicComplete())->toBeTrue()
        ->and($profileLengkap->isComplete())->toBeTrue()
        ->and($lengkapTanpaDarurat->fresh()->isProfileComplete())->toBeTrue();

    // Tipe umum (belum ada biodata akademis) -> gagal isAcademicComplete & isComplete
    $umumProfile = applicantPortalProfile(
        User::factory()->create(['role' => 'pemohon', 'is_active' => true]),
        [
            'applicant_type' => ApplicantProfile::TYPE_UMUM,
            'jenjang_pendidikan' => null,
            'institution_name' => null,
            'nim_nisn' => null,
            'faculty' => null,
            'study_program' => null,
            'semester' => null,
        ]
    );
    expect($umumProfile->jenjang_pendidikan)->toBeNull()
        ->and(Schema::hasColumn('applicant_profiles', 'nik'))->toBeFalse()
        ->and($umumProfile->isAcademicComplete())->toBeFalse()
        ->and($umumProfile->isComplete())->toBeFalse();

    // Identitas wajib (birth_place) kosong meski akademik lengkap -> isAcademicComplete true, isComplete false
    $identitasKosong = applicantPortalProfile(
        User::factory()->create(['role' => 'pemohon', 'is_active' => true]),
        ['birth_place' => '']
    );
    expect($identitasKosong->isAcademicComplete())->toBeTrue()
        ->and($identitasKosong->isComplete())->toBeFalse();

    // study_program kosong -> gagal
    $profileProdiKosong = applicantPortalProfile(
        User::factory()->create(['role' => 'pemohon', 'is_active' => true]),
        ['study_program' => '']
    );
    expect($profileProdiKosong->isAcademicComplete())->toBeFalse()
        ->and($profileProdiKosong->isComplete())->toBeFalse();

    // Mahasiswa S1 / D3 / D4 tanpa semester -> gagal
    foreach (['S1', 'D3', 'D4'] as $jenjangMahasiswa) {
        $mhsUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
        $mhsProfile = applicantPortalProfile($mhsUser, [
            'applicant_type' => 'mahasiswa',
            'jenjang_pendidikan' => $jenjangMahasiswa,
            'semester' => null,
        ]);

        expect($mhsProfile->isAcademicComplete())->toBeFalse()
            ->and($mhsProfile->isComplete())->toBeFalse()
            ->and($mhsUser->fresh()->isProfileComplete())->toBeFalse();
    }

    // Siswa SMA / SMK tanpa semester -> tetap lulus
    foreach (['SMA', 'SMK'] as $jenjangSiswa) {
        $siswaUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
        $siswaProfile = applicantPortalProfile($siswaUser, [
            'applicant_type' => 'siswa_smk',
            'jenjang_pendidikan' => $jenjangSiswa,
            'faculty' => null,
            'semester' => null,
        ]);

        expect($siswaProfile->isAcademicComplete())->toBeTrue()
            ->and($siswaProfile->isComplete())->toBeTrue()
            ->and($siswaUser->fresh()->isProfileComplete())->toBeTrue();
    }

    // Accessor fallback saat jenjang_pendidikan null di DB
    $fallbackSmk = applicantPortalProfile(
        User::factory()->create(['role' => 'pemohon', 'is_active' => true]),
        ['applicant_type' => 'siswa_smk', 'jenjang_pendidikan' => null, 'faculty' => null, 'semester' => null]
    );
    $fallbackS1 = applicantPortalProfile(
        User::factory()->create(['role' => 'pemohon', 'is_active' => true]),
        ['applicant_type' => 'mahasiswa', 'jenjang_pendidikan' => null, 'semester' => 5]
    );

    expect($fallbackSmk->jenjang_pendidikan)->toBe('SMK')
        ->and($fallbackS1->jenjang_pendidikan)->toBe('S1');
});

test('pemohon umum tanpa biodata akademis langsung dapat membuka ajukan layanan, mengajukan penkum dan pengadilan semu, serta mengisi biodata inline untuk magang atau penelitian', function () {
    Storage::fake('local');
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);
    $this->seed(StudyProgramSeeder::class);

    $period = applicantPortalPeriod();
    $penkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();
    $pengadilanSemu = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    // 1. Guru / pemohon umum hasil register generik (tanpa pendidikan) langsung bisa akses create() tanpa redirect ke /portal/profile
    $guru = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($guru, [
        'applicant_type' => ApplicantProfile::TYPE_UMUM,
        'jenjang_pendidikan' => null,
        'institution_name' => null,
        'nim_nisn' => null,
        'faculty' => null,
        'study_program' => null,
        'semester' => null,
    ]);

    $this->actingAs($guru)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('Asal Instansi / Sekolah / Universitas / Lembaga')
        ->assertSee('Biodata Akademis');

    // 2. Guru dapat mengajukan Penkum/Luhkum hanya dengan asal_instansi (tanpa prodi/NIM/semester/jenjang dan tidak diblokir whitelist)
    $this->actingAs($guru)
        ->post(route('portal.applications.store'), [
            'category_id' => $penkum->id,
            'asal_instansi' => 'SMP Negeri 2 Sleman',
            'judul_kegiatan' => 'Jaksa Masuk Sekolah SMPN 2 Sleman',
            'deskripsi_kegiatan' => 'Penyuluhan hukum anti perundungan bagi siswa.',
            'tanggal_pelaksanaan' => today()->addDays(14)->toDateString(),
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('penkum-smpn2.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $guruProfile = $guru->fresh()->applicantProfile;
    expect($guruProfile->institution_name)->toBe('SMP Negeri 2 Sleman')
        ->and($guruProfile->applicant_type)->toBe(ApplicantProfile::TYPE_UMUM)
        ->and($guruProfile->study_program)->toBeNull();

    $this->assertDatabaseHas('registration_activity_details', [
        'jenis_kegiatan' => 'PENKUM_LUHKUM',
        'asal_instansi' => 'SMP Negeri 2 Sleman',
    ]);

    // 3. Pemohon bebas juga dapat mengajukan Pengadilan Semu tanpa batasan prodi/whitelist category_study_programs
    $this->actingAs($guru)
        ->post(route('portal.applications.store'), [
            'category_id' => $pengadilanSemu->id,
            'asal_instansi' => 'Komunitas Sadar Hukum Sleman',
            'judul_kegiatan' => 'Simulasi Persidangan Masyarakat',
            'deskripsi_kegiatan' => 'Simulasi alur persidangan.',
            'tanggal_pelaksanaan' => today()->addDays(20)->toDateString(),
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('pengadilan-semu.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    // 4. Mengajukan Magang tanpa biodata akademis inline ditolak oleh validasi form (tidak redirect ke profil)
    $mhsBaru = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($mhsBaru, [
        'applicant_type' => ApplicantProfile::TYPE_UMUM,
        'jenjang_pendidikan' => null,
        'institution_name' => null,
        'nim_nisn' => null,
        'faculty' => null,
        'study_program' => null,
        'semester' => null,
    ]);

    $this->actingAs($mhsBaru)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangNonHukum->id,
            'tujuan' => 'Magang tanpa mengisi biodata akademis.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('magang.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors(['jenjang_pendidikan', 'institution_name', 'nim_nisn', 'study_program']);

    // 5. Ekonomi Syariah di Fakultas Ekonomi dan Bisnis ditolak masuk ke Magang Hukum, dan diterima di Magang Non-Hukum
    $this->actingAs($mhsBaru)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'UIN Sunan Kalijaga',
            'nim_nisn' => '21108010099',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Ekonomi Syariah',
            'semester' => 6,
            'tujuan' => 'Mencoba Magang Hukum.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan.pdf', 150, 'application/pdf'),
                $docKrs->id => UploadedFile::fake()->create('krs.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors('category_id');

    $this->actingAs($mhsBaru)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangNonHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'UIN Sunan Kalijaga',
            'nim_nisn' => '21108010099',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Ekonomi Syariah',
            'semester' => 6,
            'tujuan' => 'Magang Non-Hukum Ekonomi Syariah.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $updatedProfile = $mhsBaru->fresh()->applicantProfile;
    expect($updatedProfile->applicant_type)->toBe(ApplicantProfile::TYPE_MAHASISWA)
        ->and($updatedProfile->jenjang_pendidikan)->toBe('S1')
        ->and($updatedProfile->institution_name)->toBe('UIN Sunan Kalijaga')
        ->and($updatedProfile->nim_nisn)->toBe('21108010099')
        ->and($updatedProfile->faculty)->toBe('Fakultas Ekonomi dan Bisnis')
        ->and($updatedProfile->study_program)->toBe('Ekonomi Syariah')
        ->and($updatedProfile->semester)->toBe(6);

    $this->assertDatabaseHas('registration_practice_details', [
        'study_program' => 'Ekonomi Syariah',
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'MAGANG',
    ]);

    // 6. Pengajuan Penelitian dengan biodata akademis inline menyimpan profil & tidak dibatasi whitelist prodi
    $peneliti = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($peneliti, [
        'applicant_type' => ApplicantProfile::TYPE_UMUM,
        'jenjang_pendidikan' => null,
        'institution_name' => null,
        'nim_nisn' => null,
        'faculty' => null,
        'study_program' => null,
        'semester' => null,
    ]);

    $this->actingAs($peneliti)
        ->post(route('portal.applications.store'), [
            'category_id' => $penelitian->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Negeri Yogyakarta',
            'nim_nisn' => '21401241001',
            'faculty' => 'Fakultas Ilmu Sosial dan Ilmu Politik',
            'study_program' => 'Sosiologi Hukum Kustom',
            'semester' => 7,
            'research_abstract' => 'Abstrak penelitian kustom.',
            'judul_kegiatan' => 'Studi Sosiologi Penegakan Hukum',
            'deskripsi_kegiatan' => 'Wawancara dan data sekunder.',
            'tanggal_mulai' => today()->addDays(15)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('riset.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($peneliti->fresh()->applicantProfile->study_program)->toBe('Sosiologi Hukum Kustom')
        ->and($peneliti->fresh()->applicantProfile->applicant_type)->toBe(ApplicantProfile::TYPE_MAHASISWA);
});

test('pemohon dapat mengedit data akademik dan jenjang pendidikan di profil termasuk validasi study_programs dan dampak jenis_program', function () {
    Storage::fake('local');
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);
    $this->seed(StudyProgramSeeder::class);

    $period = applicantPortalPeriod();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ]);

    // 1. Halaman profil menampilkan dropdown study_programs & jenjang, toggle password tetap ada, tanpa kontak darurat / IPK
    $profileHtml = $this->actingAs($applicant)
        ->get(route('portal.profile'))
        ->assertOk()
        ->assertSee('Profil Lengkap')
        ->assertSee('name="jenjang_pendidikan"', false)
        ->assertSee('name="faculty"', false)
        ->assertSee('name="study_program"', false)
        ->assertSee('data-password-toggle="password"', false)
        ->assertSee('initPasswordToggles', false)
        ->assertDontSee('<datalist', false)
        ->assertDontSee('name="nik"', false)
        ->assertDontSee('Nomor Induk Kependudukan')
        ->assertDontSee('name="emergency_contact_name"', false)
        ->assertDontSee('name="emergency_contact_phone"', false)
        ->assertDontSee('name="gpa"', false)
        ->assertDontSee('Kontak Darurat')
        ->assertDontSee('IPK')
        ->getContent();

    expect($profileHtml)
        ->toMatch('/<select[^>]*id="faculty"[^>]*name="faculty"/')
        ->toMatch('/<input[^>]*id="study_program"[^>]*name="study_program"/');

    // 2. Validasi menerima study_program teks bebas, menolak faculty tidak terdaftar / SMA_SMK untuk mahasiswa, dan semester kosong
    $basePayload = [
        'name' => $applicant->name,
        'email' => $applicant->email,
        'phone_number' => '081234567890',
        'birth_place' => 'Sleman',
        'birth_date' => '2002-05-10',
        'gender' => 'Laki-laki',
        'address' => 'Jl. Kaliurang KM 8, Sleman',
        'institution_name' => 'Universitas Gadjah Mada',
        'nim_nisn' => '21/470001/EK/11111',
    ];

    // Prodi teks bebas di luar tabel study_programs diterima
    $this->actingAs($applicant)
        ->from(route('portal.profile'))
        ->put(route('portal.profile.update'), array_merge($basePayload, [
            'jenjang_pendidikan' => 'S1',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Ekonomi Syariah',
            'semester' => 6,
        ]))
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasNoErrors();

    expect($applicant->fresh()->applicantProfile->study_program)->toBe('Ekonomi Syariah');

    // Fakultas tidak terdaftar untuk mahasiswa ditolak
    $this->actingAs($applicant)
        ->put(route('portal.profile.update'), array_merge($basePayload, [
            'jenjang_pendidikan' => 'D3',
            'faculty' => 'Fakultas Fiktif',
            'study_program' => 'Manajemen',
            'semester' => 4,
        ]))
        ->assertSessionHasErrors('faculty');

    // Mahasiswa memilih fakultas SMA / SMK ditolak
    $this->actingAs($applicant)
        ->put(route('portal.profile.update'), array_merge($basePayload, [
            'jenjang_pendidikan' => 'S1',
            'faculty' => 'SMA / SMK',
            'study_program' => 'Multimedia',
            'semester' => 4,
        ]))
        ->assertSessionHasErrors('faculty');

    // Pemohon umum (tanpa jenjang) dapat memperbarui data pribadi tanpa dipaksa isi prodi/semester
    $this->actingAs($applicant)
        ->put(route('portal.profile.update'), [
            'name' => $applicant->name,
            'email' => $applicant->email,
            'phone_number' => '081234567890',
            'birth_place' => 'Sleman',
            'birth_date' => '2002-05-10',
            'gender' => 'Laki-laki',
            'address' => 'Jl. Kaliurang KM 9, Sleman',
            'jenjang_pendidikan' => '',
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasNoErrors();

    expect($applicant->fresh()->applicantProfile->applicant_type)->toBe(ApplicantProfile::TYPE_UMUM)
        ->and(Schema::hasColumn('applicant_profiles', 'nik'))->toBeFalse();

    $this->actingAs($applicant)
        ->put(route('portal.profile.update'), array_merge($basePayload, [
            'jenjang_pendidikan' => 'D4',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => '',
        ]))
        ->assertSessionHasErrors('semester');

    // 3. Edit ke D3 Manajemen -> jenis_program menjadi PKL
    $this->actingAs($applicant)
        ->put(route('portal.profile.update'), array_merge($basePayload, [
            'jenjang_pendidikan' => 'D3',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 4,
        ]))
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHas('success');

    $profile = $applicant->fresh()->applicantProfile;
    expect($profile->applicant_type)->toBe('mahasiswa')
        ->and($profile->jenjang_pendidikan)->toBe('D3')
        ->and($profile->faculty)->toBe('Fakultas Ekonomi dan Bisnis')
        ->and($profile->study_program)->toBe('Manajemen')
        ->and($profile->semester)->toBe(4)
        ->and($profile->emergency_contact_name)->toBeNull()
        ->and($profile->gpa)->toBeNull();

    $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('value="D3" selected', false)
        ->assertSee('id="practice-program-info"', false)
        ->assertSee('Program PKL (Praktik Kerja Lapangan)')
        ->assertSee('Magang/PKL Non-Hukum & SMA/SMK')
        ->assertDontSee('name="kategori_magang"', false);

    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangNonHukum->id,
            'jenjang_pendidikan' => 'D3',
            'institution_name' => 'Universitas Gadjah Mada',
            'nim_nisn' => '21/470001/EK/11111',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 4,
            'tujuan' => 'Melaksanakan PKL D3 Manajemen.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-d3.pdf', 250, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('registration_practice_details', [
        'study_program' => 'Manajemen',
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'PKL',
        'semester' => '4',
    ]);

    // 4. Pemohon D4 juga menghasilkan jenis_program = PKL dan mengabaikan payload nik tak terduga
    $d4Applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $this->actingAs($d4Applicant)
        ->put(route('portal.profile.update'), [
            'name' => $d4Applicant->name,
            'email' => $d4Applicant->email,
            'phone_number' => '081234567891',
            'nik' => '3404011203980111',
            'birth_place' => 'Sleman',
            'birth_date' => '2002-05-10',
            'gender' => 'Perempuan',
            'address' => 'Sleman',
            'institution_name' => 'Politeknik Negeri',
            'nim_nisn' => 'D4-001',
            'jenjang_pendidikan' => 'D4',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 5,
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasNoErrors();

    $this->actingAs($d4Applicant)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangNonHukum->id,
            'jenjang_pendidikan' => 'D4',
            'institution_name' => 'Politeknik Negeri',
            'nim_nisn' => 'D4-001',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 5,
            'tujuan' => 'Melaksanakan PKL D4 Manajemen.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-d4.pdf', 250, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $d4Reg = Registration::where('user_id', $d4Applicant->id)->firstOrFail();
    expect($d4Reg->practiceDetail->jenis_program)->toBe('PKL');

    // 5. Pemohon S1 Non-Hukum dan S1 Hukum menghasilkan jenis_program = MAGANG
    $s1NonHukum = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($s1NonHukum, [
        'applicant_type' => 'siswa_smk',
        'jenjang_pendidikan' => 'SMK',
        'faculty' => null,
        'study_program' => 'Multimedia',
        'semester' => null,
    ]);

    $this->actingAs($s1NonHukum)
        ->put(route('portal.profile.update'), [
            'name' => $s1NonHukum->name,
            'email' => $s1NonHukum->email,
            'phone_number' => '081234567892',
            'birth_place' => 'Sleman',
            'birth_date' => '2002-05-10',
            'gender' => 'Laki-laki',
            'address' => 'Sleman',
            'institution_name' => 'Universitas Negeri Yogyakarta',
            'nim_nisn' => 'S1-001',
            'jenjang_pendidikan' => 'S1',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 6,
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasNoErrors();

    $this->actingAs($s1NonHukum)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangNonHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Negeri Yogyakarta',
            'nim_nisn' => 'S1-001',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 6,
            'tujuan' => 'Melaksanakan Magang S1 Manajemen.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-s1.pdf', 250, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $s1Reg = Registration::where('user_id', $s1NonHukum->id)->firstOrFail();
    expect($s1Reg->practiceDetail->jenis_program)->toBe('MAGANG');

    // 6. Edit ke SMA mengosongkan faculty dan semester menjadi null, dan pengajuan tercatat PKL
    $smaUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($smaUser, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ]);

    $this->actingAs($smaUser)
        ->put(route('portal.profile.update'), [
            'name' => $smaUser->name,
            'email' => $smaUser->email,
            'phone_number' => '081234567893',
            'birth_place' => 'Sleman',
            'birth_date' => '2007-05-10',
            'gender' => 'Perempuan',
            'address' => 'Sleman',
            'institution_name' => 'SMAN 1 Sleman',
            'nim_nisn' => '0071234500',
            'jenjang_pendidikan' => 'SMA',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Multimedia',
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasNoErrors();

    $smaProfile = $smaUser->fresh()->applicantProfile;
    expect($smaProfile->applicant_type)->toBe('siswa_smk')
        ->and($smaProfile->jenjang_pendidikan)->toBe('SMA')
        ->and($smaProfile->faculty)->toBeNull()
        ->and($smaProfile->semester)->toBeNull();

    // Pastikan S1 Hukum tetap menghasilkan MAGANG dengan 2 berkas
    $s1Hukum = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($s1Hukum, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ]);

    $this->actingAs($s1Hukum)
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM-HK-1',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'tujuan' => 'Melaksanakan Magang Hukum S1.',
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan-hukum.pdf', 250, 'application/pdf'),
                $docKrs->id => UploadedFile::fake()->create('krs-hukum.pdf', 200, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $s1HukumReg = Registration::where('user_id', $s1Hukum->id)->firstOrFail();
    expect($s1HukumReg->practiceDetail->jenis_program)->toBe('MAGANG');
});

test('beranda portal tetap menampilkan unread notifications count, period snapshots, dan banner internshipState serta kelengkapan profil', function () {
    $this->seed(CategorySeeder::class);

    $period = applicantPortalPeriod([
        'name' => 'Gelombang Aktif Portal 2026',
        'slug' => 'gelombang-aktif-portal-2026',
        'registration_start_at' => now()->subDays(2),
        'registration_end_at' => now()->addDays(15),
    ]);
    $practiceCategory = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    // 1. Pemohon profil belum lengkap + 2 notifikasi belum dibaca
    $incompleteUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $incompleteUser->applicantNotifications()->createMany([
        ['title' => 'Notif A', 'message' => 'Pesan A'],
        ['title' => 'Notif B', 'message' => 'Pesan B'],
    ]);

    $this->actingAs($incompleteUser)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Ajukan Layanan')
        ->assertSee('Ajukan pada periode ini')
        ->assertDontSee('NIK')
        ->assertDontSee('Lengkapi Profil Dulu')
        ->assertDontSee('Lengkapi Profil Sekarang')
        ->assertDontSee('Lengkapi Profil untuk Mengajukan')
        ->assertSee('Gelombang Aktif Portal 2026')
        ->assertSee('2 notifikasi belum dibaca')
        ->assertSee('aria-label="Lihat Notifikasi"', false);

    // 2. Pemohon dengan magang aktif dalam proses (diajukan) + 1 notifikasi belum dibaca
    $inProcessUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($inProcessUser);
    $inProcessUser->registrations()->create([
        'registration_number' => 'REG-STATE-PROCESS-01',
        'period_id' => $period->id,
        'category_id' => $practiceCategory->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $inProcessUser->applicantNotifications()->create([
        'title' => 'Status Diproses',
        'message' => 'Sedang diverifikasi',
    ]);

    $this->actingAs($inProcessUser)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Anda sudah membuat satu pengajuan magang yang saat ini sedang diproses verifikasi.')
        ->assertSee('Pengajuan Sedang Diproses')
        ->assertSee('disabled')
        ->assertSee('Gelombang Aktif Portal 2026')
        ->assertSee('1 notifikasi belum dibaca');

    $this->actingAs($inProcessUser)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('Data Profil Pemohon')
        ->assertSee('Biodata Akademis')
        ->assertSee('Anda masih memiliki pengajuan magang aktif yang sedang diproses verifikasi.');

    // 3. Pemohon yang sudah diterima magang (disetujui)
    $acceptedUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($acceptedUser);
    $acceptedUser->registrations()->create([
        'registration_number' => 'REG-STATE-ACCEPTED-01',
        'period_id' => $period->id,
        'category_id' => $practiceCategory->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);

    $this->actingAs($acceptedUser)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Anda sudah diterima pada program magang.')
        ->assertSee('Sudah Diterima Magang')
        ->assertSee('disabled')
        ->assertSee('Gelombang Aktif Portal 2026');

    $this->actingAs($acceptedUser)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('Anda sudah diterima pada program magang / PKL aktif.');
});

test('lonceng notifikasi portal menampilkan badge angka merah untuk 1 hingga 9 dan 9+ tanpa link notifikasi di sidebar', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    $parseXpath = static function (string $html): DOMXPath {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    };

    $extractBellBadgeText = static function (DOMXPath $xpath): ?string {
        $badges = $xpath->query("//header//a[@aria-label='Lihat Notifikasi']//span[contains(@class, 'bg-rose-600') and contains(@class, 'text-white')]");
        if (! $badges || $badges->length === 0) {
            return null;
        }

        return trim($badges->item(0)->textContent);
    };

    // 0 unread: no sidebar notification link, header bell present without red badge
    $zeroHtml = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertDontSee('<span>Notifikasi</span>', false)
        ->assertDontSee('notifikasi belum dibaca')
        ->getContent();

    $zeroXpath = $parseXpath($zeroHtml);
    expect($zeroXpath->query("//aside[@id='portal-sidebar']//a[contains(@href, '/portal/notifications') or contains(., 'Notifikasi')]")->length)->toBe(0);

    $bellLinks = $zeroXpath->query("//header//a[@aria-label='Lihat Notifikasi']");
    expect($bellLinks->length)->toBe(1)
        ->and($bellLinks->item(0)->getAttribute('href'))->toBe(route('portal.notifications.index'))
        ->and($extractBellBadgeText($zeroXpath))->toBeNull();

    // 1 unread: red round badge displays "1"
    $applicant->applicantNotifications()->create([
        'title' => 'Notif 1',
        'message' => 'Pesan notifikasi ke-1',
    ]);

    $oneHtml = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertDontSee('<span>Notifikasi</span>', false)
        ->assertSee('1 notifikasi belum dibaca')
        ->getContent();
    expect($extractBellBadgeText($parseXpath($oneHtml)))->toBe('1');

    // 5 unread: red round badge displays "5"
    foreach (range(2, 5) as $index) {
        $applicant->applicantNotifications()->create([
            'title' => "Notif {$index}",
            'message' => "Pesan notifikasi ke-{$index}",
        ]);
    }

    $fiveHtml = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertDontSee('<span>Notifikasi</span>', false)
        ->assertSee('5 notifikasi belum dibaca')
        ->getContent();
    expect($extractBellBadgeText($parseXpath($fiveHtml)))->toBe('5');

    // 9 unread: red round badge displays "9"
    foreach (range(6, 9) as $index) {
        $applicant->applicantNotifications()->create([
            'title' => "Notif {$index}",
            'message' => "Pesan notifikasi ke-{$index}",
        ]);
    }

    $nineHtml = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertDontSee('<span>Notifikasi</span>', false)
        ->assertSee('9 notifikasi belum dibaca')
        ->getContent();
    expect($extractBellBadgeText($parseXpath($nineHtml)))->toBe('9');

    // 10 unread: red round badge caps display at "9+"
    $applicant->applicantNotifications()->create([
        'title' => 'Notif 10',
        'message' => 'Pesan notifikasi ke-10',
    ]);

    $tenHtml = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertDontSee('<span>Notifikasi</span>', false)
        ->assertSee('10 notifikasi belum dibaca')
        ->getContent();
    expect($extractBellBadgeText($parseXpath($tenHtml)))->toBe('9+');

    // Route /portal/notifications tetap dapat diakses lewat tombol lonceng header
    $notificationsHtml = $this->actingAs($applicant)
        ->get(route('portal.notifications.index'))
        ->assertOk()
        ->assertDontSee('<span>Notifikasi</span>', false)
        ->assertSee('Notif 10')
        ->getContent();
    expect($extractBellBadgeText($parseXpath($notificationsHtml)))->toBe('9+');
});

test('beranda dan riwayat pengajuan menampilkan indikator perlu unggah ulang berkas, catatan admin, empty state gelombang, dan layanan non magang tanpa periode', function () {
    $this->seed(CategorySeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    // 1. Empty state gelombang saat belum ada periode di DB
    $emptyPortalResponse = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Belum Ada Gelombang Dibuka')
        ->assertSee('Saat ini belum ada periode pendaftaran magang yang sedang dibuka.');

    expect($emptyPortalResponse->getContent())->toContain('<rect width="18" height="18" x="3" y="4" rx="2"/>');

    $period = applicantPortalPeriod([
        'name' => 'Gelombang Uji Revisi 2026',
        'slug' => 'gelombang-uji-revisi-2026',
        'is_active' => false,
    ]);
    $magangCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $penelitianCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    $longAdminNote = 'Dokumen Persyaratan (PDF Gabungan) ditolak: Scan surat pengantar tidak terbaca dengan jelas karena resolusi terlalu rendah dan terpotong di bagian tanda tangan pejabat.';
    $expectedSnippet = Str::limit($longAdminNote, 90);

    $applicant->registrations()->create([
        'registration_number' => 'REG-REVISI-PORTAL-01',
        'period_id' => $period->id,
        'category_id' => $magangCat->id,
        'status' => 'perlu_perbaikan',
        'keterangan_admin' => $longAdminNote,
        'submitted_at' => now(),
    ]);

    $applicant->registrations()->create([
        'registration_number' => 'REG-NONMAGANG-NULL-01',
        'period_id' => null,
        'category_id' => $penelitianCat->id,
        'status' => 'diajukan',
        'submitted_at' => now()->subHour(),
    ]);

    // 2. Beranda menampilkan indikator Perlu Unggah Ulang Berkas tanpa animasi ping, catatan admin terpotong 90 karakter pada daftar pengajuan terbaru, banner revisi penuh, dan layanan non-magang tanpa periode
    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Perlu Unggah Ulang Berkas')
        ->assertDontSee('animate-ping', false)
        ->assertSee('Catatan Admin: '.$expectedSnippet)
        ->assertDontSee('Catatan Admin: '.$longAdminNote)
        ->assertSee('Perhatian: Berkas Pengajuan Perlu Perbaikan')
        ->assertSee('Catatan Admin:')
        ->assertSee($longAdminNote)
        ->assertSee('Unggah Ulang Berkas Sekarang')
        ->assertSee('REG-NONMAGANG-NULL-01')
        ->assertSee($penelitianCat->name)
        ->assertDontSee('Gelombang Uji Revisi 2026')
        ->assertSee('Belum Ada Gelombang Dibuka');

    // 3. Halaman riwayat pengajuan merender badge Perlu Unggah Ulang Berkas tanpa animate-ping, catatan admin, dan layanan non-magang tanpa periode
    $this->actingAs($applicant)
        ->get(route('portal.applications.index'))
        ->assertOk()
        ->assertSee('REG-REVISI-PORTAL-01')
        ->assertSee('Perlu Unggah Ulang Berkas')
        ->assertDontSee('animate-ping', false)
        ->assertSee('Catatan Admin: '.$expectedSnippet)
        ->assertDontSee($longAdminNote)
        ->assertSee('REG-NONMAGANG-NULL-01')
        ->assertSee('Sepanjang Tahun (Tanpa Periode)');
});

test('detail pengajuan menyoroti status perlu perbaikan, dokumen ditolak, dan menyembunyikan form unggah ulang saat status final', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory(['name' => 'Magang Hukum', 'slug' => 'magang-hukum']);

    $docPersyaratan = DocumentType::query()->create([
        'name' => 'Dokumen Persyaratan (PDF Gabungan)',
        'slug' => DocumentType::SLUG_DOKUMEN_PERSYARATAN,
        'max_size_kb' => 2048,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);
    $docKrs = DocumentType::query()->create([
        'name' => 'KRS Semester 5',
        'slug' => DocumentType::SLUG_KRS_SEMESTER_5,
        'max_size_kb' => 500,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);

    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-DETAIL-REVISI-01',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'perlu_perbaikan',
        'keterangan_admin' => "Baris 1 catatan admin.\nBaris 2 catatan admin.",
        'submitted_at' => now(),
    ]);

    $rejectedDoc = $registration->documents()->create([
        'document_type_id' => $docPersyaratan->id,
        'file_path' => 'registrations/detail/persyaratan.pdf',
        'original_name' => 'persyaratan-lama.pdf',
        'file_size_kb' => 120,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
        'keterangan' => "Scan buram.\nMohon unggah ulang.",
    ]);
    $registration->documents()->create([
        'document_type_id' => $docKrs->id,
        'file_path' => 'registrations/detail/krs.pdf',
        'original_name' => 'krs-valid.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'sah',
        'keterangan' => null,
    ]);

    $showHtml = $this->actingAs($applicant)
        ->get(route('portal.applications.show', $registration))
        ->assertOk()
        ->assertSee('Perlu Perbaikan (Unggah Ulang Berkas)')
        ->assertSee('Perhatian: Berkas Pengajuan Memerlukan Perbaikan')
        ->assertSee('Catatan Admin:')
        ->assertSee("Baris 1 catatan admin.\nBaris 2 catatan admin.")
        ->assertSee('whitespace-pre-line', false)
        ->assertSee('Alasan penolakan / Catatan perbaikan:')
        ->assertSee("Scan buram.\nMohon unggah ulang.")
        ->assertSee('Unduh berkas lama')
        ->assertSee('Unggah Berkas Perbaikan')
        ->assertSee('Maksimal 2.0 MB · PDF')
        ->assertSee('krs-valid.pdf · Diterima')
        ->getContent();

    expect($showHtml)->toMatch('/id="replace-document-'.$rejectedDoc->id.'"[^>]*accept="\.pdf"/');

    // Saat pengajuan sudah ditolak final, highlight alasan tetap tampil namun form unggah ulang tidak ditampilkan
    $registration->update(['status' => 'ditolak']);

    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $registration))
        ->assertOk()
        ->assertDontSee('Perhatian: Berkas Pengajuan Memerlukan Perbaikan')
        ->assertDontSee('Unggah Berkas Perbaikan')
        ->assertSee('Alasan penolakan / Catatan perbaikan:')
        ->assertSee('Unduh berkas lama');
});

test('beranda portal menampilkan banner revisi berkas hanya saat ada pengajuan perlu perbaikan dan tetap terdeteksi meski lebih dari 5 pengajuan', function () {
    $this->seed(CategorySeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $penelitianCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    // 1. Tanpa pengajuan perlu_perbaikan (misalnya status diajukan): banner revisi tersembunyi
    $submittedReg = $applicant->registrations()->create([
        'registration_number' => 'REG-BANNER-NONE-01',
        'period_id' => null,
        'category_id' => $penelitianCat->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertDontSee('Perhatian: Berkas Pengajuan Perlu Perbaikan')
        ->assertDontSee('Catatan Admin:')
        ->assertDontSee('Unggah Ulang Berkas Sekarang');

    // 2. Ubah ke perlu_perbaikan tanpa keterangan_admin -> banner tampil, kotak Catatan Admin disembunyikan
    $submittedReg->update([
        'status' => 'perlu_perbaikan',
        'keterangan_admin' => null,
    ]);

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Perhatian: Berkas Pengajuan Perlu Perbaikan')
        ->assertSee('REG-BANNER-NONE-01')
        ->assertSee($penelitianCat->name)
        ->assertDontSee('Catatan Admin:')
        ->assertSee('Unggah Ulang Berkas Sekarang')
        ->assertSee(route('portal.applications.show', $submittedReg), false);

    // 3. Tambah 6 pengajuan lebih baru (diajukan) sehingga pengajuan revisi terlempar dari 5 pengajuan terbaru,
    // namun revisi lama tetap terdeteksi beserta catatan admin multi-baris
    $submittedReg->update([
        'keterangan_admin' => "Baris catatan pertama.\nBaris catatan kedua.",
    ]);

    foreach (range(1, 6) as $index) {
        $applicant->registrations()->create([
            'registration_number' => "REG-BANNER-EXTRA-0{$index}",
            'period_id' => null,
            'category_id' => $penelitianCat->id,
            'status' => 'diajukan',
            'submitted_at' => now()->addMinutes($index),
        ]);
    }

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Perhatian: Berkas Pengajuan Perlu Perbaikan')
        ->assertSee('REG-BANNER-NONE-01')
        ->assertSee('Catatan Admin:')
        ->assertSee("Baris catatan pertama.\nBaris catatan kedua.")
        ->assertSee('whitespace-pre-line', false)
        ->assertSee('Unggah Ulang Berkas Sekarang')
        ->assertSee(route('portal.applications.show', $submittedReg), false);
});

test('beranda pemohon hanya menampilkan informasi kuota pada layanan magang', function () {
    $this->seed(CategorySeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    $period = applicantPortalPeriod([
        'name' => 'Gelombang Grid Layanan 2026',
        'slug' => 'gelombang-grid-layanan-2026',
        'registration_start_at' => now()->subDays(3),
        'registration_end_at' => now()->addDays(14),
        'is_active' => true,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ]);

    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $penkum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();
    $pengadilanSemu = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->firstOrFail();

    $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee($period->name)
        ->assertSee('sm:grid-cols-2', false)
        ->assertSee('Magang Hukum')
        ->assertSee('Magang/PKL Non-Hukum & SMA/SMK')
        ->assertDontSee('Berkuota')
        ->assertDontSee($penelitian->name)
        ->assertDontSee($penkum->name)
        ->assertDontSee($pengadilanSemu->name);
});

test('halaman ajukan layanan menampilkan copy ramah, placeholder, info program pkl non-s1, dan tanggal periode null-safe bahasa indonesia', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);

    $this->travelTo(Carbon::parse('2026-08-01 10:00:00', 'Asia/Jakarta'));

    $period = applicantPortalPeriod([
        'name' => 'Gelombang Agustus 2026',
        'slug' => 'gelombang-agustus-2026',
        'registration_start_at' => Carbon::parse('2026-08-01 00:00:00', 'Asia/Jakarta'),
        'registration_end_at' => Carbon::parse('2026-08-25 23:59:59', 'Asia/Jakarta'),
    ]);

    $smkApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($smkApplicant, [
        'applicant_type' => 'siswa_smk',
        'jenjang_pendidikan' => 'SMK',
        'faculty' => null,
        'study_program' => 'Multimedia',
        'semester' => null,
    ]);

    $this->actingAs($smkApplicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('Data Profil Pemohon')
        ->assertSee('Biodata Akademis')
        ->assertSee('value="SMK" selected', false)
        ->assertSee('value="Multimedia"', false)
        ->assertSee('id="practice-program-info"', false)
        ->assertSee('Program PKL (Praktik Kerja Lapangan)')
        ->assertSee('<strong data-jenjang-label>SMK</strong>', false)
        ->assertSee('Magang/PKL Non-Hukum & SMA/SMK')
        ->assertSee('Tujuan Magang / PKL')
        ->assertSee('placeholder="Jelaskan tujuan atau kompetensi yang ingin dicapai selama kegiatan magang"', false)
        ->assertSee('Judul Kegiatan')
        ->assertSee('placeholder="Contoh: Pengambilan Data Perkara Tindak Pidana Korupsi"', false)
        ->assertSee('Deskripsi Kegiatan')
        ->assertSee('placeholder="Rincian latar belakang, kebutuhan data, dan pihak yang ingin ditemui"', false)
        ->assertSee('Tanggal Pelaksanaan')
        ->assertSee('Abstrak Penelitian')
        ->assertSee('placeholder="Ringkasan abstrak rencana penelitian skripsi/tesis"', false)
        ->assertSee('Keterangan Tambahan (opsional)')
        ->assertSee('placeholder="Informasi pendukung lain"', false)
        ->assertSee('Kembali ke Beranda')
        ->assertSee('Gelombang Agustus 2026 (pendaftaran s.d. 25 Agt 2026)')
        ->assertDontSee('name="kategori_magang"', false);

    $nullPeriod = new Period([
        'name' => 'Periode Tanpa Batas Tanggal',
        'slug' => 'periode-tanpa-batas-tanggal',
        'registration_end_at' => null,
    ]);
    $nullPeriod->id = 9999;

    $categories = SubmissionCategory::query()->where('is_active', true)->with('documentTypes')->get();

    $renderedNullDateView = view('portal.applications.create', [
        'categories' => $categories,
        'periods' => collect([$nullPeriod]),
        'periodQuotas' => [
            $nullPeriod->id => [
                'law_capacity' => 25,
                'law_filled' => 0,
                'law_remaining' => 25,
                'non_law_capacity' => 25,
                'non_law_filled' => 0,
                'non_law_remaining' => 25,
                'categories' => [],
            ],
        ],
        'user' => $smkApplicant->load('applicantProfile'),
        'hasActiveInternship' => false,
        'internshipState' => null,
        'jenjangPendidikan' => 'SMK',
        'studyProgramCategory' => 'NON_HUKUM',
    ])->render();

    expect($renderedNullDateView)
        ->toContain('Periode Tanpa Batas Tanggal')
        ->not->toContain('pendaftaran s.d.');
});

test('StudyProgram categoryFromName mengklasifikasikan fakultas hukum vs non-hukum serta mencegah false positive syariah', function () {
    expect(StudyProgram::categoryFromName('Ilmu Hukum', 'Fakultas Hukum'))->toBe('HUKUM')
        ->and(StudyProgram::categoryFromName('Hukum Tata Negara', 'Fakultas Hukum'))->toBe('HUKUM')
        ->and(StudyProgram::categoryFromName('Kriminologi', 'Fakultas Hukum'))->toBe('HUKUM')
        ->and(StudyProgram::categoryFromName('Ahwal Al-Syakhshiyyah', 'Fakultas Syariah & Hukum'))->toBe('HUKUM')
        ->and(StudyProgram::categoryFromName('Jinayah Siyasah', 'Fakultas Syariah'))->toBe('HUKUM')
        ->and(StudyProgram::categoryFromName('Hukum Ekonomi Syariah', 'Fakultas Syariah'))->toBe('HUKUM')
        ->and(StudyProgram::categoryFromName('Syariah Islam', null))->toBe('HUKUM')
        ->and(StudyProgram::categoryFromName('Ekonomi Syariah', 'Fakultas Ekonomi dan Bisnis'))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Ekonomi Syariah', null))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Perbankan Syariah', null))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Akuntansi Syariah', null))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Manajemen Syariah', null))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Bisnis Syariah', null))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Asuransi Syariah', null))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Keuangan Syariah', null))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Pariwisata Syariah', null))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Ekonomi Syariah', 'Fakultas Syariah'))->toBe('NON_HUKUM')
        ->and(StudyProgram::categoryFromName('Manajemen', 'Fakultas Ekonomi dan Bisnis'))->toBe('NON_HUKUM');
});

test('portal applications store menolak manipulasi jumlah_peserta lebih dari 1 dan hanya menerima pengajuan individu', function () {
    $this->seed();
    Storage::fake('local');

    $period = Period::where('is_active', true)->firstOrFail();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    $user = User::factory()->create([
        'role' => User::ROLE_PEMOHON,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->post(route('portal.applications.store'), [
            'category_id' => $catHukum->id,
            'period_id' => $period->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Gadjah Mada',
            'nim_nisn' => '22/111222/HK/12345',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'tujuan' => 'Pengajuan kelompok ditolak',
            'jumlah_peserta' => 4,
            'documents' => [
                $docPersyaratan->id => UploadedFile::fake()->create('persyaratan.pdf', 150, 'application/pdf'),
                $docKrs->id => UploadedFile::fake()->create('krs.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertSessionHasErrors('jumlah_peserta');

    expect(Registration::where('user_id', $user->id)->count())->toBe(0);
});

test('pilihan jenis layanan magang dihilangkan dari dropdown jika kuota periode telah penuh', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);
    $this->seed(StudyProgramSeeder::class);

    $period = applicantPortalPeriod([
        'kuota_hukum' => 1,
        'kuota_non_hukum_sma' => 1,
    ]);

    $lawApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($lawApplicant, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ]);

    $categoryLaw = SubmissionCategory::query()->where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $categoryNonLaw = SubmissionCategory::query()->where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    // Pada kondisi awal (kuota masih ada), kedua layanan magang muncul di opsi dropdown
    $response = $this->actingAs($lawApplicant)->get(route('portal.applications.create'));
    $response->assertOk();
    $content = $response->getContent();
    expect($content)->toContain($categoryLaw->name)
        ->toContain(e($categoryNonLaw->name));

    // Buat 1 pendaftaran hukum yang memenuhi kuota hukum
    $studyProgram = StudyProgram::query()->where('name', 'Ilmu Hukum')->first();
    $existingReg = $lawApplicant->registrations()->create([
        'registration_number' => 'REG-LAW-FULL-01',
        'period_id' => $period->id,
        'category_id' => $categoryLaw->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $existingReg->practiceDetail()->create([
        'study_program' => 'Ilmu Hukum',
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'study_program_id' => $studyProgram?->id,
        'jumlah_peserta' => 1,
        'tujuan' => 'Tujuan magang hukum',
    ]);

    // Pemohon lain membuka form create: Opsi Magang Hukum harus ditiadakan dari dropdown
    $otherApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($otherApplicant, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Ekonomi',
        'study_program' => 'Manajemen',
        'semester' => 6,
    ]);

    $responseAfterLawFull = $this->actingAs($otherApplicant)->get(route('portal.applications.create'));
    $responseAfterLawFull->assertOk();
    $htmlAfterLawFull = $responseAfterLawFull->getContent();

    // Pastikan option Magang Hukum tidak ada di dalam dropdown category_id
    expect($htmlAfterLawFull)->not->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_HUKUM.'"')
        ->toContain(e($categoryNonLaw->name))
        ->toContain('Penelitian');

    // Sekarang penuhi juga kuota non hukum
    $nonLawReg = $otherApplicant->registrations()->create([
        'registration_number' => 'REG-NONLAW-FULL-01',
        'period_id' => $period->id,
        'category_id' => $categoryNonLaw->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $nonLawReg->practiceDetail()->create([
        'study_program' => 'Manajemen',
        'study_program_category' => 'NON_HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Contoh',
        'study_program_id' => null,
        'jumlah_peserta' => 1,
        'tujuan' => 'Tujuan magang non hukum',
    ]);

    // Pemohon ketiga: Baik Magang Hukum maupun Magang Non-Hukum harus ditiadakan dari dropdown
    $thirdApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($thirdApplicant, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ]);

    $responseAfterBothFull = $this->actingAs($thirdApplicant)->get(route('portal.applications.create'));
    $responseAfterBothFull->assertOk();
    $htmlAfterBothFull = $responseAfterBothFull->getContent();

    expect($htmlAfterBothFull)->not->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_HUKUM.'"')
        ->not->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_NON_HUKUM.'"')
        ->toContain('Penelitian')
        ->toContain('quota-full-warning');
});

test('pemohon yang sudah mengajukan magang otomatis kehilangan opsi magang dari dropdown tapi tetap dapat memilih penelitian hingga masa layanan berakhir', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);
    $this->seed(StudyProgramSeeder::class);

    $period = applicantPortalPeriod();
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $profile = applicantPortalProfile($applicant, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ]);

    $categoryMagangHukum = SubmissionCategory::query()->where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $categoryMagangNonHukum = SubmissionCategory::query()->where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $categoryPenelitian = SubmissionCategory::query()->where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $categoryPenkum = SubmissionCategory::query()->where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM)->firstOrFail();
    $categoryPengadilanSemu = SubmissionCategory::query()->where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU)->firstOrFail();

    // 1. Sebelum mengajukan, Magang Hukum muncul di dropdown
    $responseBefore = $this->actingAs($applicant)->get(route('portal.applications.create'));
    $responseBefore->assertOk();
    $htmlBefore = $responseBefore->getContent();
    expect($htmlBefore)->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_HUKUM.'"')
        ->toContain('data-slug="'.SubmissionCategory::SLUG_PENELITIAN.'"');

    // 2. Pemohon mengajukan Magang Hukum
    $magangReg = $applicant->registrations()->create([
        'registration_number' => 'REG-ACTIVE-MAGANG-99',
        'period_id' => $period->id,
        'category_id' => $categoryMagangHukum->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $magangReg->practiceDetail()->create([
        'study_program' => 'Ilmu Hukum',
        'study_program_category' => 'HUKUM',
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Gadjah Mada',
        'jumlah_peserta' => 1,
        'tujuan' => 'Mempelajari administrasi peradilan pidana',
    ]);

    // 3. Setelah mengajukan Magang: Opsi Magang Hukum dan Magang Non-Hukum HILANG dari dropdown
    //    Sementara Penelitian, Penkum/Luhkum, dan Pengadilan Semu TETAP ADA
    $responseAfterMagang = $this->actingAs($applicant)->get(route('portal.applications.create'));
    $responseAfterMagang->assertOk();
    $htmlAfterMagang = $responseAfterMagang->getContent();

    expect($htmlAfterMagang)->not->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_HUKUM.'"')
        ->not->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_NON_HUKUM.'"')
        ->toContain('active-internship-warning')
        ->toContain('data-slug="'.SubmissionCategory::SLUG_PENELITIAN.'"')
        ->toContain('data-slug="'.SubmissionCategory::SLUG_PENKUM_LUHKUM.'"')
        ->toContain('data-slug="'.SubmissionCategory::SLUG_PENGADILAN_SEMU.'"');

    // 4. Pemohon juga mengajukan Penelitian (Magang + Penelitian diperbolehkan)
    $penelitianReg = $applicant->registrations()->create([
        'registration_number' => 'REG-ACTIVE-RESEARCH-99',
        'period_id' => null,
        'category_id' => $categoryPenelitian->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $penelitianReg->activityDetail()->create([
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Analisis Yuridis Penuntutan',
        'deskripsi_kegiatan' => 'Pengambilan data skripsi',
        'tanggal_pelaksanaan' => today()->addDays(14),
        'jumlah_peserta' => 1,
        'asal_instansi' => 'Universitas Gadjah Mada',
    ]);

    // 5. Setelah mengajukan Penelitian: Opsi Penelitian juga HILANG dari dropdown sampai masanya habis
    $responseAfterResearch = $this->actingAs($applicant)->get(route('portal.applications.create'));
    $responseAfterResearch->assertOk();
    $htmlAfterResearch = $responseAfterResearch->getContent();

    expect($htmlAfterResearch)->not->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_HUKUM.'"')
        ->not->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_NON_HUKUM.'"')
        ->not->toContain('data-slug="'.SubmissionCategory::SLUG_PENELITIAN.'"')
        ->toContain('active-activity-warning')
        ->toContain('data-slug="'.SubmissionCategory::SLUG_PENKUM_LUHKUM.'"')
        ->toContain('data-slug="'.SubmissionCategory::SLUG_PENGADILAN_SEMU.'"');

    // 6. Percobaan submit ulang Penelitian saat masih aktif akan ditolak dengan validasi error
    $this->actingAs($applicant)->post(route('portal.applications.store'), [
        'category_id' => $categoryPenelitian->id,
        'judul_kegiatan' => 'Penelitian Baru Lagi',
        'deskripsi_kegiatan' => 'Deskripsi kegiatan baru',
        'tanggal_pelaksanaan' => today()->addDays(20)->toDateString(),
        'research_abstract' => 'Abstrak riset baru',
    ])->assertSessionHasErrors(['category_id']);

    // 7. Jika masa pelaksanaan Penelitian telah selesai (status 'selesai')
    $penelitianReg->update(['status' => 'selesai']);

    $responseAfterFinished = $this->actingAs($applicant)->get(route('portal.applications.create'));
    $responseAfterFinished->assertOk();
    $htmlAfterFinished = $responseAfterFinished->getContent();

    // Sekarang opsi Penelitian kembali muncul di dropdown
    expect($htmlAfterFinished)->toContain('data-slug="'.SubmissionCategory::SLUG_PENELITIAN.'"')
        ->not->toContain('data-slug="'.SubmissionCategory::SLUG_MAGANG_HUKUM.'"');
});

test('nim_nisn ber-simbol ilegal ditolak pada pengajuan dan pembaruan profil sedangkan format valid diterima', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);
    $this->seed(StudyProgramSeeder::class);

    $period = applicantPortalPeriod();
    $magangNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
        'study_program' => 'Manajemen',
        'semester' => 6,
    ]);

    $this->actingAs($applicant)
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [
            'period_id' => $period->id,
            'category_id' => $magangNonHukum->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => 'NIM@2026!#',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 6,
            'tujuan' => 'Tujuan magang.',
        ])
        ->assertRedirect(route('portal.applications.create'))
        ->assertSessionHasErrors([
            'nim_nisn' => 'NIM / NISN hanya boleh berisi huruf, angka, garis miring (/), tanda hubung (-), atau titik.',
        ]);

    $this->actingAs($applicant)
        ->from(route('portal.profile'))
        ->put(route('portal.profile.update'), [
            'name' => $applicant->name,
            'email' => $applicant->email,
            'phone_number' => '081234567890',
            'birth_place' => 'Sleman',
            'birth_date' => '2002-05-10',
            'gender' => 'Laki-laki',
            'address' => 'Sleman',
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => '22 111222*HK',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 6,
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasErrors([
            'nim_nisn' => 'NIM / NISN hanya boleh berisi huruf, angka, garis miring (/), tanda hubung (-), atau titik.',
        ]);

    $this->actingAs($applicant)
        ->put(route('portal.profile.update'), [
            'name' => $applicant->name,
            'email' => $applicant->email,
            'phone_number' => '081234567890',
            'birth_place' => 'Sleman',
            'birth_date' => '2002-05-10',
            'gender' => 'Laki-laki',
            'address' => 'Sleman',
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Contoh',
            'nim_nisn' => '22/111222/HK-1.0',
            'faculty' => 'Fakultas Ekonomi dan Bisnis',
            'study_program' => 'Manajemen',
            'semester' => 6,
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasNoErrors();

    expect($applicant->fresh()->applicantProfile->nim_nisn)->toBe('22/111222/HK-1.0');
});

test('birth_date tahun 1850 ditolak pada registrasi dan pembaruan profil', function () {
    $this->from(route('register'))
        ->post(route('register'), [
            'name' => 'Pemohon Uji',
            'email' => 'uji.1850@example.com',
            'phone_number' => '081234567890',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'birth_place' => 'Sleman',
            'birth_date' => '1850-05-15',
            'gender' => 'Laki-laki',
            'address' => 'Sleman',
        ])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'birth_date' => 'Tanggal lahir tidak valid.',
        ]);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    $this->actingAs($applicant)
        ->from(route('portal.profile'))
        ->put(route('portal.profile.update'), [
            'name' => $applicant->name,
            'email' => $applicant->email,
            'phone_number' => '081234567890',
            'birth_place' => 'Sleman',
            'birth_date' => '1850-05-15',
            'gender' => 'Perempuan',
            'address' => 'Sleman',
            'jenjang_pendidikan' => '',
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasErrors([
            'birth_date' => 'Tanggal lahir tidak valid.',
        ]);

    $this->actingAs($applicant)
        ->put(route('portal.profile.update'), [
            'name' => $applicant->name,
            'email' => $applicant->email,
            'phone_number' => '081234567890',
            'birth_place' => 'Sleman',
            'birth_date' => '1900-01-01',
            'gender' => 'Perempuan',
            'address' => 'Sleman',
            'jenjang_pendidikan' => '',
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHasNoErrors();
});

test('halaman auth dan portal merender atribut input guard, batas HTML, dan metadata unggah berkas', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);

    $parseXpath = static function (string $html): DOMXPath {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    };

    $loginXpath = $parseXpath($this->get(route('login'))->assertOk()->getContent());
    expect($loginXpath->query("//input[@id='email']")->item(0)?->getAttribute('maxlength'))->toBe('255');

    $registerXpath = $parseXpath($this->get(route('register'))->assertOk()->getContent());
    $regPhone = $registerXpath->query("//input[@id='phone_number']")->item(0);
    expect($regPhone?->getAttribute('data-input-guard'))->toBe('phone')
        ->and($regPhone?->getAttribute('maxlength'))->toBe('15')
        ->and($regPhone?->getAttribute('pattern'))->toBe('^(\+62|62|0)8[0-9]{7,12}$')
        ->and($regPhone?->getAttribute('type'))->toBe('tel')
        ->and($regPhone?->getAttribute('inputmode'))->toBe('tel')
        ->and($registerXpath->query("//input[@id='birth_date']")->item(0)?->getAttribute('min'))->toBe('1900-01-01')
        ->and($registerXpath->query("//input[@id='name']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($registerXpath->query("//input[@id='password']")->item(0)?->getAttribute('minlength'))->toBe('8')
        ->and($registerXpath->query("//textarea[@id='address']")->item(0)?->getAttribute('maxlength'))->toBe('1000');

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();

    $changePwXpath = $parseXpath($this->actingAs($applicant)->get(route('password.change'))->assertOk()->getContent());
    expect($changePwXpath->query("//input[@id='password']")->item(0)?->getAttribute('minlength'))->toBe('8')
        ->and($changePwXpath->query("//input[@id='password']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($changePwXpath->query("//input[@id='password_confirmation']")->item(0)?->getAttribute('minlength'))->toBe('8')
        ->and($changePwXpath->query("//input[@id='password_confirmation']")->item(0)?->getAttribute('maxlength'))->toBe('255');

    $profileXpath = $parseXpath($this->actingAs($applicant)->get(route('portal.profile'))->assertOk()->getContent());
    expect($profileXpath->query("//input[@id='phone_number']")->item(0)?->getAttribute('data-input-guard'))->toBe('phone')
        ->and($profileXpath->query("//input[@id='nik' or @name='nik']")->length)->toBe(0)
        ->and($profileXpath->query("//input[@id='nim_nisn']")->item(0)?->getAttribute('data-input-guard'))->toBe('nim-nisn')
        ->and($profileXpath->query("//input[@id='nim_nisn']")->item(0)?->getAttribute('maxlength'))->toBe('50')
        ->and($profileXpath->query("//input[@id='nim_nisn']")->item(0)?->getAttribute('pattern'))->toBe('[A-Za-z0-9/.-]+')
        ->and($profileXpath->query("//input[@id='semester']")->item(0)?->getAttribute('data-input-guard'))->toBe('integer')
        ->and($profileXpath->query("//input[@id='semester']")->item(0)?->getAttribute('step'))->toBe('1')
        ->and($profileXpath->query("//input[@id='semester']")->item(0)?->getAttribute('inputmode'))->toBe('numeric')
        ->and($profileXpath->query("//input[@id='birth_date']")->item(0)?->getAttribute('min'))->toBe('1900-01-01');

    $createHtml = $this->actingAs($applicant)->get(route('portal.applications.create'))->assertOk()->getContent();
    $createXpath = $parseXpath($createHtml);
    expect($createXpath->query("//input[@id='nim_nisn']")->item(0)?->getAttribute('data-input-guard'))->toBe('nim-nisn')
        ->and($createXpath->query("//input[@id='semester']")->item(0)?->getAttribute('data-input-guard'))->toBe('integer')
        ->and($createXpath->query("//input[@id='tanggal_pelaksanaan']")->item(0)?->getAttribute('min'))->toBe(now()->toDateString())
        ->and($createXpath->query("//input[@id='tanggal_mulai']")->item(0)?->getAttribute('min'))->toBe(now()->toDateString())
        ->and($createXpath->query("//input[@id='tanggal_selesai']")->item(0)?->getAttribute('min'))->toBe(now()->toDateString())
        ->and($createXpath->query("//input[@id='tanggal_selesai']")->item(0)?->getAttribute('data-date-min-from'))->toBe('#tanggal_mulai')
        ->and($createXpath->query("//input[@id='document-{$docPersyaratan->id}']")->item(0)?->getAttribute('data-max-kb'))->toBe((string) $docPersyaratan->max_size_kb)
        ->and($createXpath->query("//input[@id='document-{$docPersyaratan->id}']")->item(0)?->getAttribute('data-allowed-extensions'))->toBe(implode(',', $docPersyaratan->normalizedAllowedExtensions()))
        ->and($createXpath->query("//input[@id='document-{$docPersyaratan->id}']")->item(0)?->getAttribute('data-file-label-target'))->toBe(".file-label-{$docPersyaratan->id}")
        ->and($createHtml)->toContain("semesterInput.min = slug === 'magang-hukum' ? '5' : '1';")
        ->and($createHtml)->toContain('period.disabled = true;')
        ->and($createHtml)->toContain("period.value = '';");

    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-GUARD-SHOW-01',
        'period_id' => $period->id,
        'category_id' => $magangHukum->id,
        'status' => 'perlu_perbaikan',
        'submitted_at' => now(),
    ]);
    $rejectedDoc = $registration->documents()->create([
        'document_type_id' => $docPersyaratan->id,
        'file_path' => 'registrations/guard/old.pdf',
        'original_name' => 'old.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
    ]);

    $showXpath = $parseXpath($this->actingAs($applicant)->get(route('portal.applications.show', $registration))->assertOk()->getContent());
    $replaceInput = $showXpath->query("//input[@id='replace-document-{$rejectedDoc->id}']")->item(0);
    expect($replaceInput?->getAttribute('data-max-kb'))->toBe((string) $docPersyaratan->max_size_kb)
        ->and($replaceInput?->getAttribute('data-allowed-extensions'))->toBe(implode(',', $docPersyaratan->normalizedAllowedExtensions()))
        ->and($replaceInput?->getAttribute('data-file-label-target'))->toBe("#replace-label-{$rejectedDoc->id}")
        ->and($replaceInput?->getAttribute('data-file-error-target'))->toBe("#replace-error-{$rejectedDoc->id}");
});

test('portal detail pengajuan bebas lazy loading saat merender notifikasi status berisi nomor registrasi', function () {
    $this->seed([CategorySeeder::class, DocumentTypeSeeder::class]);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-PORTAL-EAGER-01',
        'period_id' => $period->id,
        'category_id' => $magangHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);

    ApplicantNotification::create([
        'user_id' => $applicant->id,
        'registration_id' => $registration->id,
        'title' => 'Status pengajuan diperbarui',
        'message' => 'Status pengajuan REG-PORTAL-EAGER-01 berubah menjadi Disetujui.',
    ]);

    Model::preventLazyLoading(true);
    try {
        $this->actingAs($applicant)
            ->get(route('portal.applications.show', $registration))
            ->assertOk()
            ->assertSee('Pengajuan Magang Hukum berubah menjadi Disetujui.');
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('pengajuan penelitian wajib mengisi tanggal mulai dan tanggal selesai serta detail upload ulang menampilkan berkas terbaru', function () {
    Storage::fake('local');
    $this->seed([CategorySeeder::class, DocumentTypeSeeder::class, StudyProgramSeeder::class]);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant, [
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
    ]);

    $penelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $docType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();

    // Tanggal selesai sebelum tanggal mulai ditolak
    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'category_id' => $penelitian->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Gadjah Mada',
            'nim_nisn' => '21/478900/HK/001',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'judul_kegiatan' => 'Penelitian Hukum Acara',
            'deskripsi_kegiatan' => 'Penelitian skripsi di Kejari Sleman.',
            'research_abstract' => 'Abstrak penelitian hukum acara.',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(5)->toDateString(),
            'documents' => [
                $docType->id => UploadedFile::fake()->create('penelitian.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertSessionHasErrors('tanggal_selesai');

    // Tanggal mulai dan tanggal selesai valid berhasil disimpan
    $mulai = now()->addDays(10)->toDateString();
    $selesai = now()->addDays(25)->toDateString();
    $this->actingAs($applicant)
        ->post(route('portal.applications.store'), [
            'category_id' => $penelitian->id,
            'jenjang_pendidikan' => 'S1',
            'institution_name' => 'Universitas Gadjah Mada',
            'nim_nisn' => '21/478900/HK/001',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'judul_kegiatan' => 'Penelitian Hukum Acara',
            'deskripsi_kegiatan' => 'Penelitian skripsi di Kejari Sleman.',
            'research_abstract' => 'Abstrak penelitian hukum acara.',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'documents' => [
                $docType->id => UploadedFile::fake()->create('penelitian.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $registration = Registration::where('user_id', $applicant->id)->where('category_id', $penelitian->id)->firstOrFail();
    expect($registration->activityDetail->tanggal_mulai?->toDateString())->toBe($mulai)
        ->and($registration->activityDetail->tanggal_selesai?->toDateString())->toBe($selesai);

    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $registration))
        ->assertOk()
        ->assertSee('Tanggal mulai')
        ->assertSee('Tanggal selesai');

    // Penelitian disetujui dengan tanggal_mulai lampau tapi tanggal_selesai masih aktif tetap menonaktifkan kategori penelitian
    $registration->update(['status' => 'disetujui']);
    $registration->activityDetail->update([
        'tanggal_pelaksanaan' => now()->subDays(5)->toDateString(),
        'tanggal_mulai' => now()->subDays(5)->toDateString(),
        'tanggal_selesai' => now()->addDays(5)->toDateString(),
    ]);
    expect($this->actingAs($applicant)->get(route('portal.applications.create'))->assertOk()->getContent())
        ->not->toContain('value="'.$penelitian->id.'"');

    // Simulasikan berkas ditolak lalu diunggah ulang (termasuk progress bar markup)
    $document = $registration->documents()->firstOrFail();
    $document->update([
        'status' => 'ditolak',
        'keterangan' => 'Masih buram',
    ]);
    $registration->update(['status' => 'perlu_perbaikan']);

    $this->actingAs($applicant)
        ->get(route('portal.applications.show', $registration))
        ->assertOk()
        ->assertSee('replace-progress-box-'.$document->id, false)
        ->assertSee('data-replace-upload-form="'.$document->id.'"', false)
        ->assertDontSee('Siap diunggah')
        ->assertDontSee('Berkas siap dikirim')
        ->assertDontSee('Ukuran:')
        ->assertDontSee('Klik tombol "Unggah Berkas Perbaikan"', false);

    $replaceResponse = $this->actingAs($applicant)
        ->followingRedirects()
        ->post(route('portal.applications.documents.replace', [$registration, $document]), [
            'document' => UploadedFile::fake()->create('berkas_revisi_jelas.pdf', 200, 'application/pdf'),
        ]);

    $replaceResponse->assertOk()
        ->assertSee('Berhasil')
        ->assertSee('berkas_revisi_jelas.pdf')
        ->assertSee('Riwayat Pengajuan');

    // Mode AJAX/JSON (progress bar) mengembalikan redirect URL ke riwayat pengajuan
    $document->refresh();
    $registration->refresh();
    $document->update(['status' => 'ditolak', 'keterangan' => 'Unggah ulang JSON']);
    $registration->update(['status' => 'perlu_perbaikan']);

    $this->actingAs($applicant)
        ->postJson(route('portal.applications.documents.replace', [$registration, $document]), [
            'document' => UploadedFile::fake()->create('berkas_revisi_ajax.pdf', 200, 'application/pdf'),
        ])
        ->assertOk()
        ->assertJson([
            'redirect' => route('portal.applications.index'),
        ]);
});

test('portal applications and document download routes use uuid and reject integer id enumeration with 404', function () {
    Storage::fake('local');

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $otherApplicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory();
    $docType = DocumentType::query()->create([
        'name' => 'Dokumen Persyaratan (PDF Gabungan)',
        'slug' => DocumentType::SLUG_DOKUMEN_PERSYARATAN,
        'max_size_kb' => 10240,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);

    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-UUID-PORTAL-01',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $otherRegistration = $otherApplicant->registrations()->create([
        'registration_number' => 'REG-UUID-PORTAL-02',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $ownDocument = $registration->documents()->create([
        'document_type_id' => $docType->id,
        'file_path' => 'registrations/uuid-own/surat.pdf',
        'original_name' => 'surat.pdf',
        'file_size_kb' => 10,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);
    $otherDocument = $otherRegistration->documents()->create([
        'document_type_id' => $docType->id,
        'file_path' => 'registrations/uuid-other/surat.pdf',
        'original_name' => 'surat.pdf',
        'file_size_kb' => 10,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    Storage::disk('local')->put('registrations/uuid-own/surat.pdf', '%PDF-1.4 own uuid');
    Storage::disk('local')->put('registrations/uuid-other/surat.pdf', '%PDF-1.4 other uuid');

    $showUrl = route('portal.applications.show', $registration);
    $downloadUrl = route('portal.applications.documents.download', [$registration, $ownDocument]);

    expect($showUrl)->toEndWith('/portal/applications/'.$registration->uuid)
        ->and($showUrl)->not->toEndWith('/portal/applications/'.$registration->id)
        ->and($downloadUrl)->toEndWith('/portal/applications/'.$registration->uuid.'/documents/'.$ownDocument->uuid)
        ->and($downloadUrl)->not->toEndWith('/documents/'.$ownDocument->id);

    $this->actingAs($applicant)
        ->get($showUrl)
        ->assertOk()
        ->assertSee($downloadUrl, false);

    $this->actingAs($applicant)->get($downloadUrl)->assertOk();

    $this->actingAs($applicant)->get("/portal/applications/{$registration->id}")->assertNotFound();
    $this->actingAs($applicant)->get("/portal/applications/{$registration->uuid}/documents/{$ownDocument->id}")->assertNotFound();
    $this->actingAs($applicant)->get("/portal/applications/{$registration->id}/documents/{$ownDocument->uuid}")->assertNotFound();
    $this->actingAs($applicant)->get("/portal/applications/{$registration->uuid}/documents/{$otherDocument->uuid}")->assertNotFound();
});

test('layout portal memenuhi aksesibilitas skip-link, drawer mobile, aria-current, copywriting bahasa indonesia, dan tidak menduplikasi dialog helper', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    $html = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Langsung ke konten utama')
        ->assertSee('href="#main-content"', false)
        ->assertSee('id="main-content"', false)
        ->assertSee('aria-controls="portal-sidebar"', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('id="portal-sidebar-close-button"', false)
        ->assertSee('aria-label="Tutup menu"', false)
        ->assertSee('Hak cipta dilindungi.')
        ->assertDontSee('All rights reserved.')
        ->assertDontSee('window.openDialog =', false)
        ->assertDontSee('window.closeDialog =', false)
        ->getContent();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $activeLinks = $xpath->query("//aside[@id='portal-sidebar']//a[@aria-current='page']");
    expect($activeLinks)->not->toBeFalse()
        ->and($activeLinks->length)->toBe(1)
        ->and(trim($activeLinks->item(0)->textContent))->toBe('Beranda');

    $menuBtnText = $xpath->query("//button[@id='portal-sidebar-open-button']//span[normalize-space(.)='Menu']");
    expect($menuBtnText)->not->toBeFalse()
        ->and($menuBtnText->length)->toBe(1);
});

test('kartu metrik perlu perbaikan di beranda hanya mendapat aksen amber dan tautan riwayat saat jumlahnya lebih dari nol', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $category = applicantPortalCategory();

    // Saat perlu_perbaikan = 0: tidak ada kartu tautan amber menuju riwayat
    $zeroHtml = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->getContent();

    $domZero = new DOMDocument;
    libxml_use_internal_errors(true);
    $domZero->loadHTML($zeroHtml);
    libxml_clear_errors();
    $xpathZero = new DOMXPath($domZero);
    $amberCardsZero = $xpathZero->query("//section[@aria-label='Ringkasan status pengajuan']//a[contains(@class, 'border-amber-300')]");
    expect($amberCardsZero->length)->toBe(0);

    // Saat perlu_perbaikan > 0: kartu Perlu Perbaikan memakai aksen amber tenang dan menaut ke riwayat
    $applicant->registrations()->create([
        'registration_number' => 'REG-KPI-AMBER-01',
        'period_id' => null,
        'category_id' => $category->id,
        'status' => 'perlu_perbaikan',
        'submitted_at' => now(),
    ]);

    $nonZeroHtml = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk()
        ->getContent();

    $domNonZero = new DOMDocument;
    libxml_use_internal_errors(true);
    $domNonZero->loadHTML($nonZeroHtml);
    libxml_clear_errors();
    $xpathNonZero = new DOMXPath($domNonZero);
    $amberCards = $xpathNonZero->query("//section[@aria-label='Ringkasan status pengajuan']//a[contains(@class, 'border-amber-300') and @href='".route('portal.applications.index')."']");
    expect($amberCards->length)->toBe(1)
        ->and($amberCards->item(0)->textContent)->toContain('Perlu Perbaikan');
});

test('halaman profil menampilkan error inline kata sandi serta atribut aria-invalid dan aria-describedby saat validasi gagal', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);

    // Kondisi bersih: tidak ada aria-invalid="true"
    $this->actingAs($applicant)
        ->get(route('portal.profile'))
        ->assertOk()
        ->assertDontSee('aria-invalid="true"', false);

    // Kasus gagal validasi: sandi terlalu pendek & konfirmasi tidak cocok
    $response = $this->actingAs($applicant)
        ->followingRedirects()
        ->from(route('portal.profile'))
        ->put(route('portal.profile.update'), [
            'name' => '',
            'email' => $applicant->email,
            'phone_number' => $applicant->phone_number,
            'gender' => 'Laki-laki',
            'birth_place' => 'Sleman',
            'birth_date' => '2002-01-01',
            'address' => 'Jl. Magelang KM 10',
            'current_password' => 'salah-sandi',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

    $response->assertOk()
        ->assertSee('id="name-error"', false)
        ->assertSee('id="password-error"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="name-error"', false)
        ->assertSee('aria-describedby="password-error"', false);
});

test('formulir ajukan layanan merender ringkasan error, label tunggal per input file, live region, dan bebas em-dash serta emoji', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(DocumentTypeSeeder::class);

    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    applicantPortalPeriod();

    $createHtml = $this->actingAs($applicant)
        ->get(route('portal.applications.create'))
        ->assertOk()
        ->assertSee('Rincian Layanan &amp; Pengajuan', false)
        ->assertSee('role="status" aria-live="polite"', false)
        ->assertDontSee('—')
        ->assertDontSee('⚠️')
        ->assertDontSee('text-slate-400', false)
        ->getContent();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($createHtml);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $fileInputs = $xpath->query("//input[@type='file' and starts-with(@id, 'document-')]");
    expect($fileInputs->length)->toBeGreaterThan(0);

    foreach ($fileInputs as $input) {
        $id = $input->getAttribute('id');
        $labels = $xpath->query("//label[@for='{$id}']");
        expect($labels->length)->toBe(1)
            ->and($input->parentNode?->nodeName)->toBe('label');
    }

    // Kasus gagal validasi: tampilkan banner ringkasan error + aria-invalid
    $failedHtml = $this->actingAs($applicant)
        ->followingRedirects()
        ->from(route('portal.applications.create'))
        ->post(route('portal.applications.store'), [])
        ->assertOk()
        ->assertSee('role="alert"', false)
        ->assertSee('Terdapat beberapa isian yang perlu diperbaiki:')
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="category_id-error"', false)
        ->getContent();

    expect($failedHtml)->not->toContain('—');
});

test('detail pengajuan menampilkan nomor registrasi secara visual, memakai dl responsif, aria-label unduh deskriptif, dan toast tunggal', function () {
    $applicant = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    applicantPortalProfile($applicant);
    $period = applicantPortalPeriod();
    $category = applicantPortalCategory(['name' => 'Magang Hukum', 'slug' => 'magang-hukum']);
    $docType = DocumentType::query()->create([
        'name' => 'KRS Semester 5',
        'slug' => DocumentType::SLUG_KRS_SEMESTER_5,
        'max_size_kb' => 500,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);

    $registration = $applicant->registrations()->create([
        'registration_number' => 'REG-SHOW-VIS-01',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    $document = $registration->documents()->create([
        'document_type_id' => $docType->id,
        'file_path' => 'registrations/show-vis/krs.pdf',
        'original_name' => 'krs-semester-5.pdf',
        'file_size_kb' => 120,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $html = $this->actingAs($applicant)
        ->withSession(['success' => 'Pengajuan berhasil dikirim. Pantau statusnya melalui menu Riwayat Pengajuan.'])
        ->get(route('portal.applications.show', $registration))
        ->assertOk()
        ->assertSee('REG-SHOW-VIS-01')
        ->assertSee('Pengajuan berhasil dikirim.')
        ->assertDontSee('Berhasil Diunggah!')
        ->assertDontSee('—')
        ->assertDontSee('#0c3123', false)
        ->assertSee('aria-label="Unduh KRS Semester 5"', false)
        ->getContent();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    expect($xpath->query('//table')->length)->toBe(0)
        ->and($xpath->query('//dl')->length)->toBeGreaterThan(0)
        ->and($xpath->query("//span[contains(@class, 'sr-only') and contains(., 'REG-SHOW-VIS-01')]")->length)->toBe(0);

    // Empty state halaman penugasan dan notifikasi menyediakan tautan aksi lanjutan
    $this->actingAs($applicant)
        ->get(route('portal.assignments.index'))
        ->assertOk()
        ->assertSee('Belum ada penugasan magang')
        ->assertSee('Lihat Riwayat Pengajuan');

    $this->actingAs($applicant)
        ->get(route('portal.notifications.index'))
        ->assertOk()
        ->assertSee('Belum ada notifikasi')
        ->assertSee('Kembali ke Beranda');
});
