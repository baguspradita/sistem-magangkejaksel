<?php

use App\Http\Controllers\Admin\RegistrationManagementController;
use App\Models\ApplicantNotification;
use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Database\Seeders\SampleMockupRegistrationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->seed();
    $this->seed(SampleMockupRegistrationsSeeder::class);
});

function createEditableRegistrationForAdminTest(array $overrides = []): Registration
{
    $user = User::factory()->create([
        'name' => $overrides['name'] ?? 'Peserta Uji Admin',
        'role' => 'pemohon',
        'is_active' => true,
        'email' => $overrides['email'] ?? ('applicant.'.uniqid().'@example.test'),
    ]);

    ApplicantProfile::create([
        'user_id' => $user->id,
        'applicant_type' => $overrides['applicant_type'] ?? ApplicantProfile::TYPE_MAHASISWA,
        'birth_place' => $overrides['birth_place'] ?? 'Sleman',
        'birth_date' => $overrides['birth_date'] ?? '2003-01-01',
        'gender' => $overrides['gender'] ?? 'L',
        'address' => $overrides['address'] ?? 'Sleman, D.I. Yogyakarta',
        'institution_name' => $overrides['institution_name'] ?? 'Universitas Sleman',
        'study_program' => $overrides['study_program'] ?? 'Ilmu Hukum',
        'faculty' => $overrides['faculty'] ?? null,
        'semester' => $overrides['semester'] ?? 6,
    ]);

    return Registration::create([
        'registration_number' => $overrides['registration_number'] ?? ('REG-ADMIN-'.uniqid()),
        'user_id' => $user->id,
        'period_id' => $overrides['period_id'] ?? null,
        'category_id' => $overrides['category_id'],
        'status' => $overrides['status'] ?? 'draft',
        'submitted_at' => ($overrides['status'] ?? 'draft') === 'draft' ? null : now(),
    ]);
}

test('RBAC: unauthenticated guest is redirected to login', function () {
    $registration = Registration::firstOrFail();

    $this->get(route('admin.registrations.index'))
        ->assertRedirect('/login');

    $this->get(route('admin.registrations.show', $registration))
        ->assertRedirect('/login');

    $this->get(route('admin.registrations.edit', $registration))
        ->assertRedirect('/login');
});

test('RBAC: pemohon and jaksa receive 403 forbidden on registration management', function () {
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $registration = Registration::firstOrFail();

    $this->actingAs($pemohon)
        ->get(route('admin.registrations.index'))
        ->assertForbidden();

    $this->actingAs($pemohon)
        ->get(route('admin.registrations.show', $registration))
        ->assertForbidden();

    $this->actingAs($pemohon)
        ->get(route('admin.registrations.edit', $registration))
        ->assertForbidden();
});

test('RBAC: admin can access registration management', function () {
    $admin = User::where('role', 'admin')->first();
    $this->actingAs($admin)
        ->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('Kelola Pendaftar & Peserta Magang', false);
});

test('sidebar displays Pendaftar & Peserta link pointing to admin.registrations.index', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Pendaftar & Peserta', false)
        ->assertSee(route('admin.registrations.index'));
});

test('index renders 4 bento summary metrics and filters work properly', function () {
    $admin = User::where('role', 'admin')->first();

    $response = $this->actingAs($admin)->get(route('admin.registrations.index'));

    $response->assertOk()
        ->assertSee('Total Pendaftaran')
        ->assertSee('Pendaftar Proses')
        ->assertSee('Peserta Aktif')
        ->assertSee('Selesai & Ditolak', false)
        ->assertDontSee('+ Tambah Pendaftar / Peserta')
        ->assertDontSee('Tambah Pendaftar')
        ->assertDontSee('Tambah Peserta');

    // Test tab pendaftar
    $resPendaftar = $this->actingAs($admin)->get(route('admin.registrations.index', ['tab' => 'pendaftar']));
    $resPendaftar->assertOk();

    // Test tab peserta
    $resPeserta = $this->actingAs($admin)->get(route('admin.registrations.index', ['tab' => 'peserta']));
    $resPeserta->assertOk();

    // Test search by registration number
    $firstReg = Registration::first();
    expect($firstReg)->not->toBeNull();

    $resSearch = $this->actingAs($admin)->get(route('admin.registrations.index', ['search' => $firstReg->registration_number]));
    $resSearch->assertOk()
        ->assertSee($firstReg->registration_number);

    // Test filter by category
    $resCategory = $this->actingAs($admin)->get(route('admin.registrations.index', ['category_id' => $firstReg->category_id]));
    $resCategory->assertOk();

    // Test filter by period
    $resPeriod = $this->actingAs($admin)->get(route('admin.registrations.index', ['period_id' => $firstReg->period_id]));
    $resPeriod->assertOk();

    // Test filter by status
    $resStatus = $this->actingAs($admin)->get(route('admin.registrations.index', ['status' => $firstReg->status]));
    $resStatus->assertOk();
});

test('admin registration create and store routes and UI button are removed', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    expect(Route::has('admin.registrations.create'))->toBeFalse()
        ->and(Route::has('admin.registrations.store'))->toBeFalse();

    $this->actingAs($admin)
        ->get('/admin/registrations/create')
        ->assertNotFound();

    $this->actingAs($admin)
        ->post('/admin/registrations', [
            'name' => 'Pemohon Ditolak',
            'email' => 'ditolak@example.test',
        ])
        ->assertMethodNotAllowed();

    $this->actingAs($admin)
        ->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertDontSee('Tambah Pendaftar')
        ->assertDontSee('Tambah Peserta')
        ->assertDontSee('/admin/registrations/create', false);
});

test('show renders 360-degree details including profile, documents, and rotation history', function () {
    $admin = User::where('role', 'admin')->first();
    $registration = Registration::with(['user', 'applicantProfile', 'documents', 'rotations'])->first();
    expect($registration)->not->toBeNull();

    $response = $this->actingAs($admin)->get(route('admin.registrations.show', $registration));

    $response->assertOk()
        ->assertSee($registration->registration_number)
        ->assertSee($registration->user->name)
        ->assertSee('Identitas & Kontak Pemohon', false)
        ->assertSee('Data Pendidikan & Asal Institusi', false)
        ->assertSee('Detail Gelombang & Administrasi', false)
        ->assertSee('Berkas Persyaratan Dokumen')
        ->assertSee('Riwayat Penempatan & Rotasi Jaksa', false)
        ->assertDontSee('Ubah Status')
        ->assertDontSee('dialog-update-status')
        ->assertSee('Edit Lengkap')
        ->assertDontSee('Tandai Selesai Magang')
        ->assertDontSee('finish-internship-')
        ->assertDontSee('Aksi Lainnya')
        ->assertDontSee('registration-actions-menu')
        ->assertDontSee('Kelola Penempatan &amp; Rotasi', false)
        ->assertDontSee('Kelola Penempatan')
        ->assertDontSee('Hapus Pendaftaran')
        ->assertDontSee('delete-reg-')
        ->assertSee('Kelola Verifikasi Berkas')
        ->assertDontSee('NIK (KTP)')
        ->assertDontSee('Nomor Induk Kependudukan')
        ->assertDontSee('Kontak Darurat')
        ->assertDontSee('No. HP Darurat')
        ->assertDontSee('Indeks Prestasi Kumulatif (IPK)')
        ->assertDontSee('IPK')
        ->assertDontSee('No. Surat Pengantar')
        ->assertDontSee('Tanggal Surat Pengantar');

    $xpath = parseAdminRegistrationIndexXPath($response->getContent());
    $verificationUrl = route('admin.verifications.show', $registration);
    $actionBar = $xpath->query("//*[@id='registration-action-bar']");

    expect($actionBar->length)->toBe(1)
        ->and($xpath->query("//*[@id='registration-action-bar']//a")->length)->toBe(1)
        ->and($xpath->query("//*[@id='registration-action-bar']//a[contains(., 'Edit Lengkap')]")->length)->toBe(1)
        ->and($xpath->query("//*[@id='registration-action-bar']//button")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-action-bar']//button[contains(., 'Ubah Status')]")->length)->toBe(0)
        ->and($xpath->query("//*[@id='dialog-update-status']")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-actions-dropdown']")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-actions-trigger']")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-actions-menu']")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-action-bar']//*[contains(., 'Kelola Penempatan')]")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-action-bar']//*[contains(., 'Hapus Pendaftaran')]")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-action-bar']//a[@href='{$verificationUrl}']")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-action-bar']//*[contains(., 'Verifikasi Berkas')]")->length)->toBe(0)
        ->and($xpath->query("//a[@href='{$verificationUrl}' and contains(., 'Kelola Verifikasi Berkas')]")->length)->toBe(1)
        ->and($xpath->query("//form[@id='finish-internship-{$registration->id}']")->length)->toBe(0)
        ->and($xpath->query("//form[@id='delete-reg-{$registration->id}']")->length)->toBe(0);

    $profile = $registration->applicantProfile;
    if ($profile?->emergency_contact_name) {
        $response->assertDontSee($profile->emergency_contact_name);
    }
    if ($profile?->emergency_contact_phone) {
        $response->assertDontSee($profile->emergency_contact_phone);
    }
    if ($registration->cover_letter_number) {
        $response->assertDontSee($registration->cover_letter_number);
    }
});

test('edit and update modifies applicant info and registration cleanly', function () {
    $admin = User::where('role', 'admin')->first();
    $registration = Registration::with(['user', 'applicantProfile', 'period', 'category'])->first();
    expect($registration)->not->toBeNull();

    $originalEmergencyName = $registration->applicantProfile?->emergency_contact_name;
    $originalEmergencyPhone = $registration->applicantProfile?->emergency_contact_phone;
    $originalGpa = $registration->applicantProfile?->gpa;
    $originalCoverLetterNumber = $registration->cover_letter_number;
    $originalCoverLetterDate = $registration->cover_letter_date?->toDateString();
    $originalStatus = $registration->status;

    $responseEdit = $this->actingAs($admin)->get(route('admin.registrations.edit', $registration));
    $responseEdit->assertOk()
        ->assertSee('Edit Pendaftaran: '.$registration->registration_number)
        ->assertSee('Simpan Perubahan Data')
        ->assertSee('Status dikelola otomatis oleh sistem')
        ->assertDontSee('name="status"', false)
        ->assertSee('PENELITIAN')
        ->assertSee('PENKUM_LUHKUM')
        ->assertSee('PENGADILAN_SEMU')
        ->assertDontSee('name="emergency_contact_name"', false)
        ->assertDontSee('name="emergency_contact_phone"', false)
        ->assertDontSee('name="gpa"', false)
        ->assertDontSee('name="nik"', false)
        ->assertDontSee('name="cover_letter_number"', false)
        ->assertDontSee('name="cover_letter_date"', false)
        ->assertDontSee('Nomor Induk Kependudukan')
        ->assertDontSee('Nama Kontak Darurat')
        ->assertDontSee('No. HP Kontak Darurat')
        ->assertDontSee('Kontak Darurat')
        ->assertDontSee('Indeks Prestasi Kumulatif (IPK)')
        ->assertDontSee('IPK')
        ->assertDontSee('Nomor Induk Kependudukan (NIK)')
        ->assertDontSee('NIK (KTP)')
        ->assertDontSee('Nomor Surat Pengantar')
        ->assertDontSee('No. Surat Pengantar')
        ->assertDontSee('Tanggal Surat Pengantar');

    if ($originalCoverLetterNumber) {
        $responseEdit->assertDontSee($originalCoverLetterNumber);
    }

    $html = $responseEdit->getContent();
    expect($html)->toMatch('/<select[^>]*id="faculty"[^>]*name="faculty"/')
        ->and($html)->toMatch('/<input[^>]*id="study_program"[^>]*name="study_program"/')
        ->and($html)->toContain('value="umum"');

    $newEmail = 'updated.'.uniqid().'@mail.test';

    $updatePayload = [
        'name' => 'Nama Terupdate Sukses',
        'email' => $newEmail,
        'phone_number' => '089988776655',
        'is_active' => '1',
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'Universitas Terbuka Sleman',
        'nim_nisn' => '99887766',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 8,
        'gender' => 'L',
        'address' => 'Sleman Timur',
        'period_id' => $registration->period_id,
        'category_id' => $registration->category_id,
        'status' => $originalStatus === 'disetujui' ? 'ditolak' : 'disetujui',
        'motivation' => 'Motivasi terupdate oleh admin.',
        'keterangan_admin' => 'Catatan biodata terupdate.',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ];

    $responseUpdate = $this->actingAs($admin)->put(route('admin.registrations.update', $registration), $updatePayload);

    $responseUpdate->assertRedirect(route('admin.registrations.show', $registration))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'id' => $registration->user_id,
        'name' => 'Nama Terupdate Sukses',
        'email' => $newEmail,
    ]);

    $this->assertDatabaseHas('applicant_profiles', [
        'user_id' => $registration->user_id,
        'institution_name' => 'Universitas Terbuka Sleman',
        'nim_nisn' => '99887766',
    ]);

    $updatedProfile = $registration->applicantProfile()->first();
    expect($updatedProfile)->not->toBeNull()
        ->and($updatedProfile->emergency_contact_name)->toBe($originalEmergencyName)
        ->and($updatedProfile->emergency_contact_phone)->toBe($originalEmergencyPhone)
        ->and($updatedProfile->gpa)->toBe($originalGpa);

    $updatedRegistration = $registration->fresh();
    expect($updatedRegistration)->not->toBeNull()
        ->and($updatedRegistration->status)->toBe($originalStatus)
        ->and($updatedRegistration->cover_letter_number)->toBe($originalCoverLetterNumber)
        ->and($updatedRegistration->cover_letter_date?->toDateString())->toBe($originalCoverLetterDate);

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'status' => $originalStatus,
        'motivation' => 'Motivasi terupdate oleh admin.',
    ]);
});

test('update ignores unexpected emergency contact and gpa payloads', function () {
    $admin = User::where('role', 'admin')->first();

    $existingRegistration = Registration::with('applicantProfile')
        ->whereHas('applicantProfile', fn ($q) => $q->whereNotNull('emergency_contact_name')->whereNotNull('gpa'))
        ->first();
    expect($existingRegistration)->not->toBeNull();

    $historicalEmergencyName = $existingRegistration->applicantProfile->emergency_contact_name;
    $historicalEmergencyPhone = $existingRegistration->applicantProfile->emergency_contact_phone;
    $historicalGpa = $existingRegistration->applicantProfile->gpa;

    $updateResponse = $this->actingAs($admin)->put(route('admin.registrations.update', $existingRegistration), [
        'name' => $existingRegistration->user->name,
        'email' => $existingRegistration->user->email,
        'phone_number' => $existingRegistration->user->phone_number,
        'applicant_type' => $existingRegistration->applicantProfile->applicant_type,
        'institution_name' => 'Universitas Diperbarui',
        'study_program' => $existingRegistration->applicantProfile->study_program,
        'semester' => $existingRegistration->applicantProfile->semester,
        'period_id' => $existingRegistration->period_id,
        'category_id' => $existingRegistration->category_id,
        'status' => $existingRegistration->status,
        'jenis_program' => $existingRegistration->practiceDetail?->jenis_program ?? 'MAGANG',
        'jumlah_peserta' => $existingRegistration->practiceDetail?->jumlah_peserta ?? 1,
        'emergency_contact_name' => 'Timpa Kontak',
        'emergency_contact_phone' => '089900001111',
        'gpa' => 9.99,
    ]);

    $updateResponse->assertRedirect(route('admin.registrations.show', $existingRegistration))
        ->assertSessionDoesntHaveErrors(['emergency_contact_name', 'emergency_contact_phone', 'gpa']);

    $refreshedProfile = $existingRegistration->applicantProfile()->first();
    expect($refreshedProfile->institution_name)->toBe('Universitas Diperbarui')
        ->and($refreshedProfile->emergency_contact_name)->toBe($historicalEmergencyName)
        ->and($refreshedProfile->emergency_contact_phone)->toBe($historicalEmergencyPhone)
        ->and($refreshedProfile->gpa)->toBe($historicalGpa);
});

test('update ignores unexpected nik and cover letter payloads', function () {
    $admin = User::where('role', 'admin')->first();

    $existingRegistration = Registration::with(['user', 'applicantProfile', 'practiceDetail'])
        ->whereNotNull('cover_letter_number')
        ->whereNotNull('cover_letter_date')
        ->whereHas('practiceDetail')
        ->whereHas('applicantProfile')
        ->first();
    expect($existingRegistration)->not->toBeNull();

    $historicalCoverLetterNumber = $existingRegistration->cover_letter_number;
    $historicalCoverLetterDate = $existingRegistration->cover_letter_date?->toDateString();

    $updateResponse = $this->actingAs($admin)->put(route('admin.registrations.update', $existingRegistration), [
        'name' => $existingRegistration->user->name,
        'email' => $existingRegistration->user->email,
        'phone_number' => $existingRegistration->user->phone_number,
        'applicant_type' => $existingRegistration->applicantProfile->applicant_type,
        'institution_name' => 'Universitas Tetap Terjaga',
        'faculty' => $existingRegistration->applicantProfile->faculty,
        'study_program' => $existingRegistration->applicantProfile->study_program,
        'study_program_id' => $existingRegistration->practiceDetail?->study_program_id,
        'semester' => $existingRegistration->applicantProfile->semester,
        'period_id' => $existingRegistration->period_id,
        'category_id' => $existingRegistration->category_id,
        'status' => $existingRegistration->status,
        'jenis_program' => $existingRegistration->practiceDetail?->jenis_program ?? 'MAGANG',
        'jumlah_peserta' => $existingRegistration->practiceDetail?->jumlah_peserta ?? 1,
        'nik' => 'bukan-nik-16-digit',
        'cover_letter_number' => '999/TIMPA/SURAT/2026',
        'cover_letter_date' => now()->addDays(7)->toDateString(),
    ]);

    $updateResponse->assertRedirect(route('admin.registrations.show', $existingRegistration))
        ->assertSessionDoesntHaveErrors(['nik', 'cover_letter_number', 'cover_letter_date'])
        ->assertSessionHasNoErrors();

    $refreshedProfile = $existingRegistration->applicantProfile()->first();
    $refreshedRegistration = $existingRegistration->fresh();

    expect($refreshedProfile->institution_name)->toBe('Universitas Tetap Terjaga')
        ->and(Schema::hasColumn('applicant_profiles', 'nik'))->toBeFalse()
        ->and($refreshedRegistration->cover_letter_number)->toBe($historicalCoverLetterNumber)
        ->and($refreshedRegistration->cover_letter_date?->toDateString())->toBe($historicalCoverLetterDate);
});

test('manual update-status endpoint is removed and official finish-internship completes active rotation', function () {
    $admin = User::where('role', 'admin')->first();
    $jaksa = JaksaMentor::first();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();
    $registration = createEditableRegistrationForAdminTest([
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'berlangsung',
    ]);
    expect($jaksa)->not->toBeNull();

    // Create an active rotation for this registration
    $rotation = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksa->id,
        'rotation_round' => 1,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(9)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
        'notes' => 'Rotasi aktif pengujian.',
        'assigned_by' => $admin->id,
    ]);

    expect(Route::has('admin.registrations.update-status'))->toBeFalse()
        ->and($registration->rotations()->where('status', 'active')->count())->toBe(1);

    // Endpoint PATCH /admin/registrations/{uuid}/status sudah dihapus -> harus 404 dan status tetap
    $this->actingAs($admin)
        ->patch("/admin/registrations/{$registration->uuid}/status", [
            'status' => 'selesai',
            'keterangan_admin' => 'Percobaan ubah status manual.',
        ])
        ->assertNotFound();

    expect($registration->fresh()->status)->toBe('berlangsung')
        ->and($rotation->fresh()->status)->toBe('active');

    // Jalur resmi penyelesaian magang menutup rotasi aktif dan menandai status selesai
    $response = $this->actingAs($admin)
        ->from(route('admin.registrations.show', $registration))
        ->post(route('admin.placements.finish-internship', $registration));

    $response->assertRedirect(route('admin.registrations.show', $registration))
        ->assertSessionHas('success');

    $registration->refresh();
    expect($registration->status)->toBe('selesai');

    $rotation->refresh();
    expect($rotation->status)->toBe('completed');
    expect($registration->rotations()->where('status', 'active')->count())->toBe(0);
});

test('destroy blocks deletion when an active rotation exists', function () {
    $admin = User::where('role', 'admin')->first();
    $jaksa = JaksaMentor::first();
    $registration = Registration::first();
    expect($registration)->not->toBeNull();
    expect($jaksa)->not->toBeNull();

    // Ensure active rotation exists
    PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksa->id,
        'rotation_round' => 1,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $response = $this->actingAs($admin)
        ->from(route('admin.registrations.show', $registration))
        ->delete(route('admin.registrations.destroy', $registration));

    $response->assertRedirect(route('admin.registrations.show', $registration))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
    ]);
});

test('destroy deletes registration cleanly when no active rotation exists', function () {
    $admin = User::where('role', 'admin')->first();
    $registration = Registration::first();
    expect($registration)->not->toBeNull();

    // Complete any active rotations
    $registration->rotations()->update(['status' => 'completed']);

    $response = $this->actingAs($admin)
        ->delete(route('admin.registrations.destroy', $registration));

    $response->assertRedirect(route('admin.registrations.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('registrations', [
        'id' => $registration->id,
    ]);
});

test('update validates study program and applicant type alignment with magang-hukum and magang-pkl-non-hukum', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();

    $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->first();
    $prodiNonHukum = StudyProgram::where('kategori', 'NON_HUKUM')->first();
    $prodiSmk = StudyProgram::where('kategori', 'SMA_SMK')->first();

    $registration = createEditableRegistrationForAdminTest([
        'email' => 'alignment.test@example.test',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'draft',
    ]);

    $basePayload = [
        'name' => 'Peserta Uji Validasi',
        'email' => $registration->user->email,
        'phone_number' => '081234567800',
        'institution_name' => 'Universitas Sleman',
        'semester' => 6,
        'period_id' => $period->id,
        'status' => 'diajukan',
        'jumlah_peserta' => 1,
    ];

    // 1. Non-Hukum prodi di kategori Magang Hukum -> ditolak
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), array_merge($basePayload, [
        'applicant_type' => 'mahasiswa',
        'study_program' => $prodiNonHukum->name,
        'study_program_id' => $prodiNonHukum->id,
        'category_id' => $catHukum->id,
        'jenis_program' => 'MAGANG',
    ]))->assertSessionHasErrors('study_program_id');

    // 2. Siswa SMK di kategori Magang Hukum -> ditolak
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), array_merge($basePayload, [
        'applicant_type' => 'siswa_smk',
        'study_program' => $prodiSmk->name,
        'study_program_id' => $prodiSmk->id,
        'category_id' => $catHukum->id,
        'jenis_program' => 'PKL',
    ]))->assertSessionHasErrors('applicant_type');

    // 3. Hukum prodi di kategori Magang/PKL Non-Hukum & SMA/SMK -> ditolak
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), array_merge($basePayload, [
        'applicant_type' => 'mahasiswa',
        'study_program' => $prodiHukum->name,
        'study_program_id' => $prodiHukum->id,
        'category_id' => $catNonHukum->id,
        'jenis_program' => 'MAGANG',
    ]))->assertSessionHasErrors('study_program_id');

    // 4. Siswa SMK valid di kategori Magang/PKL Non-Hukum & SMA/SMK -> berhasil
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), array_merge($basePayload, [
        'applicant_type' => 'siswa_smk',
        'study_program' => $prodiSmk->name,
        'study_program_id' => $prodiSmk->id,
        'category_id' => $catNonHukum->id,
        'jenis_program' => 'PKL',
    ]))->assertRedirect();

    expect($registration->fresh()->category_id)->toBe($catNonHukum->id);

    // 5. Update kategori ke Magang Hukum dengan data SMK -> ditolak
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), array_merge($basePayload, [
        'applicant_type' => 'siswa_smk',
        'study_program' => $prodiSmk->name,
        'study_program_id' => $prodiSmk->id,
        'category_id' => $catHukum->id,
        'jenis_program' => 'MAGANG',
    ]))->assertSessionHasErrors('applicant_type');
});

test('pool quota max 25 participants is enforced on update and official approval and syncs Quota filled', function () {
    $admin = User::where('role', 'admin')->first();
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->first();
    $prodiNonHukum = StudyProgram::where('kategori', 'NON_HUKUM')->first();
    $docTypePersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docTypeKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    // Buat periode baru dengan kuota_hukum > 25 di DB untuk membuktikan batas keras 25 peserta tetap berlaku
    $period = Period::create([
        'name' => 'Gelombang Uji Kuota Ketat',
        'slug' => 'gelombang-uji-kuota-ketat',
        'registration_start_at' => now()->subDay(),
        'registration_end_at' => now()->addMonth(),
        'internship_start_date' => now()->addMonth()->toDateString(),
        'internship_end_date' => now()->addMonths(4)->toDateString(),
        'is_active' => true,
        'kuota_hukum' => 30, // sengaja > 25 di DB untuk memastikan cap 25 ditegakkan
        'kuota_non_hukum_sma' => 25,
    ]);

    $otherPeriod = Period::create([
        'name' => 'Gelombang Cadangan Kuota',
        'slug' => 'gelombang-cadangan-kuota',
        'registration_start_at' => now()->subDay(),
        'registration_end_at' => now()->addMonth(),
        'internship_start_date' => now()->addMonths(2)->toDateString(),
        'internship_end_date' => now()->addMonths(5)->toDateString(),
        'is_active' => true,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ]);

    Quota::create([
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'capacity' => 25,
        'filled' => 0,
    ]);
    Quota::create([
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'capacity' => 25,
        'filled' => 0,
    ]);

    // Isi 24 peserta aktif pada pool Magang Hukum
    for ($i = 1; $i <= 24; $i++) {
        $u = User::factory()->create(['role' => 'pemohon']);
        $r = Registration::create([
            'registration_number' => sprintf('REG-POOL-HK-%02d', $i),
            'user_id' => $u->id,
            'period_id' => $period->id,
            'category_id' => $catHukum->id,
            'status' => 'diajukan',
        ]);
        RegistrationPracticeDetail::create([
            'registration_id' => $r->id,
            'study_program_id' => $prodiHukum->id,
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'UGM',
            'semester' => '6',
            'jumlah_peserta' => 1,
        ]);
    }

    $candidate1 = createEditableRegistrationForAdminTest([
        'email' => 'candidate1.hukum@example.test',
        'period_id' => $otherPeriod->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
    ]);

    // 1. Pengubahan menjadi peserta kelompok (jumlah_peserta > 1) ditolak oleh validasi individu
    $this->actingAs($admin)->put(route('admin.registrations.update', $candidate1), [
        'name' => 'Upaya Kelompok',
        'email' => $candidate1->user->email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UGM',
        'study_program' => 'Ilmu Hukum',
        'study_program_id' => $prodiHukum->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 2,
    ])->assertSessionHasErrors('jumlah_peserta');

    // 2. Pindahkan 1 peserta aktif ke periode target (24 + 1 = 25) -> berhasil dan Quota.filled ter-update menjadi 25
    $this->actingAs($admin)->put(route('admin.registrations.update', $candidate1), [
        'name' => 'Peserta Pas 25',
        'email' => $candidate1->user->email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UGM',
        'study_program' => 'Ilmu Hukum',
        'study_program_id' => $prodiHukum->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertRedirect();

    $quotaHukum = Quota::where('period_id', $period->id)->where('category_id', $catHukum->id)->first();
    expect($quotaHukum->filled)->toBe(25)
        ->and($candidate1->fresh()->status)->toBe('diajukan');

    $overCandidate = createEditableRegistrationForAdminTest([
        'email' => 'over.hukum@example.test',
        'period_id' => $otherPeriod->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
    ]);

    // 3. Pindahkan 1 peserta aktif lagi ke pool Magang Hukum yang sudah 25/25 -> ditolak
    $this->actingAs($admin)->put(route('admin.registrations.update', $overCandidate), [
        'name' => 'Peserta Ke-26',
        'email' => $overCandidate->user->email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UGM',
        'study_program' => 'Ilmu Hukum',
        'study_program_id' => $prodiHukum->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('category_id');

    $draftReg = createEditableRegistrationForAdminTest([
        'email' => 'draft.hukum@example.test',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'draft',
    ]);

    // 4. Draft di pool yang penuh masih diperbolehkan diedit dan tidak menambah filled
    $this->actingAs($admin)->put(route('admin.registrations.update', $draftReg), [
        'name' => 'Draft Saat Penuh',
        'email' => $draftReg->user->email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UGM',
        'study_program' => 'Ilmu Hukum',
        'study_program_id' => $prodiHukum->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'disetujui',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertRedirect();

    expect($quotaHukum->fresh()->filled)->toBe(25)
        ->and($draftReg->fresh()->status)->toBe('draft');

    // 5. Endpoint update-status sudah dihapus (404) dan approve resmi saat pool penuh menolak peserta ke-26
    $this->actingAs($admin)->patch("/admin/registrations/{$draftReg->uuid}/status", [
        'status' => 'diajukan',
    ])->assertNotFound();
    expect($draftReg->fresh()->status)->toBe('draft');

    $legacyOverflowReg = createEditableRegistrationForAdminTest([
        'email' => 'overflow.approve@example.test',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
    ]);
    RegistrationDocument::create([
        'registration_id' => $legacyOverflowReg->id,
        'document_type_id' => $docTypePersyaratan->id,
        'file_path' => 'documents/overflow_req.pdf',
        'original_name' => 'overflow_req.pdf',
        'status' => 'sah',
    ]);
    RegistrationDocument::create([
        'registration_id' => $legacyOverflowReg->id,
        'document_type_id' => $docTypeKrs->id,
        'file_path' => 'documents/overflow_krs.pdf',
        'original_name' => 'overflow_krs.pdf',
        'status' => 'sah',
    ]);
    $this->actingAs($admin)
        ->from(route('admin.verifications.show', $legacyOverflowReg))
        ->post(route('admin.verifications.approve', $legacyOverflowReg))
        ->assertSessionHas('error');
    expect($legacyOverflowReg->fresh()->status)->toBe('diajukan');

    $legacyOverflowReg->delete();
    Quota::syncFilled($period->id, $catHukum->id);
    expect($quotaHukum->fresh()->filled)->toBe(25);

    // 6. Pool Non-Hukum & SMA/SMK terpisah tetap punya kuota sendiri (25 peserta individu)
    for ($i = 1; $i <= 24; $i++) {
        $u = User::factory()->create(['role' => 'pemohon']);
        $r = Registration::create([
            'registration_number' => sprintf('REG-POOL-NH-%02d', $i),
            'user_id' => $u->id,
            'period_id' => $period->id,
            'category_id' => $catNonHukum->id,
            'status' => 'diajukan',
        ]);
        RegistrationPracticeDetail::create([
            'registration_id' => $r->id,
            'study_program_id' => $prodiNonHukum->id,
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'UPN',
            'semester' => '6',
            'jumlah_peserta' => 1,
        ]);
    }

    $nonHukumReg = createEditableRegistrationForAdminTest([
        'email' => 'nonhukum.pool@example.test',
        'period_id' => $otherPeriod->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'study_program' => 'Manajemen',
    ]);
    $this->actingAs($admin)->put(route('admin.registrations.update', $nonHukumReg), [
        'name' => 'Peserta Non-Hukum Pool Terpisah',
        'email' => $nonHukumReg->user->email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UPN',
        'study_program' => 'Manajemen',
        'study_program_id' => $prodiNonHukum->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertRedirect();

    $quotaNonHukum = Quota::where('period_id', $period->id)->where('category_id', $catNonHukum->id)->first();
    expect($quotaNonHukum->filled)->toBe(25);

    // Tambah 1 lagi ke Non-Hukum saat 25/25 -> ditolak
    $nonHukumOver = createEditableRegistrationForAdminTest([
        'email' => 'nonhukum.over26@example.test',
        'applicant_type' => 'siswa_smk',
        'institution_name' => 'SMK N 1',
        'study_program' => 'Multimedia',
        'semester' => null,
        'period_id' => $otherPeriod->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
    ]);
    $this->actingAs($admin)->put(route('admin.registrations.update', $nonHukumOver), [
        'name' => 'Non-Hukum Ke-26',
        'email' => $nonHukumOver->user->email,
        'applicant_type' => 'siswa_smk',
        'institution_name' => 'SMK N 1',
        'study_program' => 'Multimedia',
        'semester' => 4,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'jenis_program' => 'PKL',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('category_id');

    // 7. Menghapus 1 registrasi aktif Non-Hukum menurunkan Quota.filled dari 25 menjadi 24
    $this->actingAs($admin)->delete(route('admin.registrations.destroy', $nonHukumReg))->assertRedirect();
    expect($quotaNonHukum->fresh()->filled)->toBe(24);
});

test('s1 vs d3 d4 pkl and sma smk alignment rules are enforced on admin registration update', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();

    $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->first();
    $prodiAdmPerkantoranMhsw = StudyProgram::where('kategori', 'NON_HUKUM')
        ->where('name', 'Administrasi Perkantoran')
        ->first();
    $prodiManajemen = StudyProgram::where('kategori', 'NON_HUKUM')
        ->where('name', 'Manajemen')
        ->first();
    $prodiArsiparis = StudyProgram::where('kategori', 'NON_HUKUM')
        ->where('name', 'Arsiparis')
        ->first();
    $prodiAdmPerkantoranSmk = StudyProgram::where('kategori', 'SMA_SMK')
        ->where('name', 'Administrasi Perkantoran')
        ->first();
    $prodiMultimediaSmk = StudyProgram::where('kategori', 'SMA_SMK')
        ->where('name', 'Multimedia')
        ->first();

    expect($prodiAdmPerkantoranMhsw)->not->toBeNull()
        ->and($prodiManajemen)->not->toBeNull()
        ->and($prodiArsiparis)->not->toBeNull()
        ->and($prodiAdmPerkantoranSmk)->not->toBeNull()
        ->and($prodiMultimediaSmk)->not->toBeNull()
        ->and($prodiAdmPerkantoranMhsw->id)->not->toBe($prodiAdmPerkantoranSmk->id);

    $registration = createEditableRegistrationForAdminTest([
        'email' => 's1d3smk.alignment@example.test',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'draft',
    ]);
    $email = $registration->user->email;

    // 1. S1 Hukum + MAGANG pada Magang Hukum -> berhasil
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'S1 Hukum Valid',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UGM',
        'study_program' => $prodiHukum->name,
        'study_program_id' => $prodiHukum->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertRedirect()
        ->assertSessionHasNoErrors();

    // 2. S1 Non-Hukum (Manajemen) + MAGANG pada Magang/PKL Non-Hukum & SMA/SMK -> berhasil
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'S1 Non-Hukum Valid',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UPN Veteran',
        'study_program' => $prodiManajemen->name,
        'study_program_id' => $prodiManajemen->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($registration->practiceDetail()->first()->jenis_program)->toBe('MAGANG');

    // 3. Mahasiswa D3/D4 dengan prodi bersama Non-Hukum (Administrasi Perkantoran) + PKL -> berhasil tersimpan PKL
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'D3 Administrasi PKL Valid',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'Politeknik Negeri',
        'study_program' => $prodiAdmPerkantoranMhsw->name,
        'study_program_id' => $prodiAdmPerkantoranMhsw->id,
        'semester' => 5,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'PKL',
        'jumlah_peserta' => 1,
    ])->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($registration->practiceDetail()->first()->jenis_program)->toBe('PKL');

    // 4. Mahasiswa mengetik D4 Arsiparis tanpa jenis_program eksplisit -> tersimpan otomatis sebagai PKL
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'D4 Default PKL',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'SV UGM',
        'study_program' => 'D4 Arsiparis',
        'study_program_id' => $prodiArsiparis->id,
        'semester' => 7,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jumlah_peserta' => 1,
    ])->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($registration->practiceDetail()->first()->jenis_program)->toBe('PKL');

    // 5. Siswa SMA/SMK + Administrasi Perkantoran (SMA_SMK) + PKL -> berhasil
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'Siswa SMK PKL Valid',
        'email' => $email,
        'applicant_type' => 'siswa_smk',
        'institution_name' => 'SMK N 1 Sleman',
        'study_program' => $prodiAdmPerkantoranSmk->name,
        'study_program_id' => $prodiAdmPerkantoranSmk->id,
        'semester' => 4,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'PKL',
        'jumlah_peserta' => 1,
    ])->assertRedirect()
        ->assertSessionHasNoErrors();

    // 6. Prodi D3/D4 eksplisit ditolak masuk ke Magang Hukum
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'D3 Salah Masuk Hukum',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'Politeknik',
        'study_program' => 'D3 Administrasi Perkantoran',
        'study_program_id' => $prodiAdmPerkantoranMhsw->id,
        'semester' => 5,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'PKL',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('study_program_id');

    // 7. Mahasiswa yang teks prodinya eksplisit D4 memilih MAGANG pada Non-Hukum -> ditolak (harus PKL)
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'D4 Salah Pilih MAGANG',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'SV UGM',
        'study_program' => 'D4 Arsiparis',
        'study_program_id' => $prodiArsiparis->id,
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('jenis_program');

    // 8. Siswa SMA/SMK memilih MAGANG -> ditolak (harus PKL)
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'SMK Salah Pilih MAGANG',
        'email' => $email,
        'applicant_type' => 'siswa_smk',
        'institution_name' => 'SMK N 1 Sleman',
        'study_program' => $prodiMultimediaSmk->name,
        'study_program_id' => $prodiMultimediaSmk->id,
        'semester' => 4,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('jenis_program');

    // 9. Siswa SMA/SMK memilih prodi NON_HUKUM perguruan tinggi -> ditolak
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'SMK Salah Prodi NON_HUKUM',
        'email' => $email,
        'applicant_type' => 'siswa_smk',
        'institution_name' => 'SMK N 1 Sleman',
        'study_program' => $prodiManajemen->name,
        'study_program_id' => $prodiManajemen->id,
        'semester' => 4,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'PKL',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('study_program_id');

    // 10. Mahasiswa memilih prodi SMA_SMK -> ditolak
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'Mahasiswa Salah Prodi SMK',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UGM',
        'study_program' => $prodiAdmPerkantoranSmk->name,
        'study_program_id' => $prodiAdmPerkantoranSmk->id,
        'semester' => 5,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'PKL',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('study_program_id');
});

test('registration show omits Tandai Selesai Magang button for active magang statuses while finish-internship endpoint still completes internship cleanly', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first() ?? Period::first();
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->first();
    $jaksa = JaksaMentor::where('is_active', true)->first();

    $pemohon = User::factory()->create(['name' => 'Peserta Show Selesai', 'role' => 'pemohon']);
    $registration = Registration::create([
        'registration_number' => 'REG-SHOW-FINISH-01',
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'berlangsung',
        'submitted_at' => now()->subDays(10),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $registration->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);
    $rotation = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksa->id,
        'department' => $jaksa->department,
        'rotation_round' => 1,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(9)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    // Tombol Tandai Selesai Magang tidak ditampilkan di action bar saat status berlangsung
    $activeShowResponse = $this->actingAs($admin)
        ->get(route('admin.registrations.show', $registration))
        ->assertOk()
        ->assertSee('Edit Lengkap')
        ->assertDontSee('Tandai Selesai Magang')
        ->assertDontSee('finish-internship-')
        ->assertDontSee('Aksi Lainnya')
        ->assertDontSee('registration-actions-menu')
        ->assertDontSee('Kelola Penempatan &amp; Rotasi', false)
        ->assertDontSee('Kelola Penempatan')
        ->assertDontSee('Hapus Pendaftaran')
        ->assertDontSee('delete-reg-')
        ->assertDontSee('window.confirmAction(this)', false)
        ->assertDontSee(route('admin.placements.finish-internship', $registration));

    $activeXpath = parseAdminRegistrationIndexXPath($activeShowResponse->getContent());
    $verificationUrl = route('admin.verifications.show', $registration);

    expect($activeXpath->query("//*[@id='registration-action-bar']//a")->length)->toBe(1)
        ->and($activeXpath->query("//*[@id='registration-action-bar']//a[contains(., 'Edit Lengkap')]")->length)->toBe(1)
        ->and($activeXpath->query("//*[@id='registration-action-bar']//button")->length)->toBe(0)
        ->and($activeXpath->query("//*[@id='dialog-update-status']")->length)->toBe(0)
        ->and($activeXpath->query("//*[@id='registration-actions-dropdown']")->length)->toBe(0)
        ->and($activeXpath->query("//*[@id='registration-actions-trigger']")->length)->toBe(0)
        ->and($activeXpath->query("//*[@id='registration-actions-menu']")->length)->toBe(0)
        ->and($activeXpath->query("//*[@id='registration-action-bar']//*[contains(., 'Kelola Penempatan')]")->length)->toBe(0)
        ->and($activeXpath->query("//*[@id='registration-action-bar']//*[contains(., 'Hapus Pendaftaran')]")->length)->toBe(0)
        ->and($activeXpath->query("//form[@id='finish-internship-{$registration->id}']")->length)->toBe(0)
        ->and($activeXpath->query("//form[@id='delete-reg-{$registration->id}']")->length)->toBe(0)
        ->and($activeXpath->query("//*[@id='registration-action-bar']//*[contains(., 'Verifikasi Berkas')]")->length)->toBe(0)
        ->and($activeXpath->query("//a[@href='{$verificationUrl}' and contains(., 'Kelola Verifikasi Berkas')]")->length)->toBe(1);

    // Endpoint finish-internship tetap menutup rotasi aktif & menandai status selesai
    $this->actingAs($admin)
        ->from(route('admin.registrations.show', $registration))
        ->post(route('admin.placements.finish-internship', $registration))
        ->assertRedirect(route('admin.registrations.show', $registration))
        ->assertSessionHas('success');

    expect($registration->fresh()->status)->toBe('selesai')
        ->and($rotation->fresh()->status)->toBe('completed');

    $notif = ApplicantNotification::where('registration_id', $registration->id)->latest('id')->first();
    expect($notif)->not->toBeNull()
        ->and($notif->message)->toContain('Selesai');

    // Setelah berstatus selesai, action bar tetap hanya menampilkan Edit Lengkap
    $completedResponse = $this->actingAs($admin)
        ->get(route('admin.registrations.show', $registration))
        ->assertOk()
        ->assertSee('Edit Lengkap')
        ->assertDontSee('Tandai Selesai Magang')
        ->assertDontSee('finish-internship-')
        ->assertDontSee('Aksi Lainnya')
        ->assertDontSee('registration-actions-menu')
        ->assertDontSee('Kelola Penempatan')
        ->assertDontSee('Hapus Pendaftaran')
        ->assertDontSee('delete-reg-');

    $completedXpath = parseAdminRegistrationIndexXPath($completedResponse->getContent());
    expect($completedXpath->query("//*[@id='registration-action-bar']//a")->length)->toBe(1)
        ->and($completedXpath->query("//*[@id='registration-action-bar']//a[contains(., 'Edit Lengkap')]")->length)->toBe(1)
        ->and($completedXpath->query("//*[@id='registration-action-bar']//button")->length)->toBe(0)
        ->and($completedXpath->query("//form[@id='finish-internship-{$registration->id}']")->length)->toBe(0)
        ->and($completedXpath->query("//form[@id='delete-reg-{$registration->id}']")->length)->toBe(0);
});

test('registration show renders only Edit Lengkap in action bar for non-magang categories', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    $registration = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-SHOW-NONMAGANG-01',
        'period_id' => null,
        'category_id' => $catPenelitian->id,
        'status' => 'disetujui',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.registrations.show', $registration))
        ->assertOk()
        ->assertSee('Edit Lengkap')
        ->assertDontSee('Tandai Selesai Magang')
        ->assertDontSee('finish-internship-')
        ->assertDontSee('Aksi Lainnya')
        ->assertDontSee('registration-actions-menu')
        ->assertDontSee('Kelola Penempatan &amp; Rotasi', false)
        ->assertDontSee('Kelola Penempatan')
        ->assertDontSee('Hapus Pendaftaran')
        ->assertDontSee('delete-reg-');

    $xpath = parseAdminRegistrationIndexXPath($response->getContent());
    expect($xpath->query("//*[@id='registration-action-bar']//a")->length)->toBe(1)
        ->and($xpath->query("//*[@id='registration-action-bar']//a[contains(., 'Edit Lengkap')]")->length)->toBe(1)
        ->and($xpath->query("//*[@id='registration-action-bar']//button")->length)->toBe(0)
        ->and($xpath->query("//*[@id='registration-actions-menu']")->length)->toBe(0)
        ->and($xpath->query("//form[@id='finish-internship-{$registration->id}']")->length)->toBe(0)
        ->and($xpath->query("//form[@id='delete-reg-{$registration->id}']")->length)->toBe(0);
});

test('admin registration update supports freetext study_program, faculty dropdown validation, and applicant_type umum', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first() ?? Period::first();
    $catHukum = SubmissionCategory::where('slug', 'magang-hukum')->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->firstOrFail();
    $catPenkum = SubmissionCategory::where('slug', 'penkum-luhkum')->firstOrFail();

    $registration = createEditableRegistrationForAdminTest([
        'email' => 'rizky.eksyar@example.test',
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'draft',
    ]);
    $email = $registration->user->email;

    // 1. Fakultas tidak terdaftar di study_programs untuk mahasiswa ditolak
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'Tes Fakultas Tidak Ada',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UIN Sunan Kalijaga',
        'faculty' => 'Fakultas Fiktif',
        'study_program' => 'Ekonomi Syariah',
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('faculty');

    // 2. Ekonomi Syariah di Fakultas Ekonomi dan Bisnis ditolak di Magang Hukum
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'Tes Ekonomi Syariah Hukum',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UIN Sunan Kalijaga',
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
        'study_program' => 'Ekonomi Syariah',
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertSessionHasErrors('study_program');

    // 3. Ekonomi Syariah di Fakultas Ekonomi dan Bisnis berhasil di Magang/PKL Non-Hukum
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'Rizky Ekonomi Syariah',
        'email' => $email,
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'UIN Sunan Kalijaga',
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
        'study_program' => 'Ekonomi Syariah',
        'semester' => 6,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
        'tujuan' => 'Magang Non-Hukum.',
    ])->assertRedirect()
        ->assertSessionHasNoErrors();

    $registration->refresh();
    expect($registration->applicantProfile->study_program)->toBe('Ekonomi Syariah')
        ->and($registration->applicantProfile->faculty)->toBe('Fakultas Ekonomi dan Bisnis')
        ->and($registration->practiceDetail->study_program_category)->toBe('NON_HUKUM');

    // 4. Guru / pemohon umum (applicant_type = 'umum') untuk Penkum/Luhkum tanpa prodi maupun semester
    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => 'Ibu Guru Penkum',
        'email' => $email,
        'applicant_type' => 'umum',
        'institution_name' => 'SMP Negeri 3 Sleman',
        'category_id' => $catPenkum->id,
        'status' => 'diajukan',
        'jenis_kegiatan' => 'PENKUM_LUHKUM',
        'judul_kegiatan' => 'Jaksa Masuk Sekolah SMPN 3 Sleman',
        'deskripsi_kegiatan' => 'Penyuluhan hukum.',
        'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
        'jumlah_peserta' => 1,
    ])->assertRedirect()
        ->assertSessionHasNoErrors();

    $registration->refresh();
    expect($registration->applicantProfile->applicant_type)->toBe('umum')
        ->and($registration->applicantProfile->study_program)->toBeNull()
        ->and($registration->applicantProfile->semester)->toBeNull()
        ->and($registration->activityDetail->asal_instansi)->toBe('SMP Negeri 3 Sleman')
        ->and($registration->practiceDetail)->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.registrations.edit', $registration))
        ->assertOk()
        ->assertSee('value="umum"', false);
});

/**
 * Parse admin registration index HTML into a DOMXPath instance for scoped assertions.
 */
function parseAdminRegistrationIndexXPath(string $html): DOMXPath
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();

    return new DOMXPath($dom);
}

/**
 * Extract non-empty status option values from <select id="status" name="status">.
 *
 * @return array<int, string>
 */
function extractAdminRegistrationStatusOptions(string $html): array
{
    $xpath = parseAdminRegistrationIndexXPath($html);
    $selects = $xpath->query("//select[@id='status' and @name='status']");
    expect($selects)->not->toBeFalse()
        ->and($selects->length)->toBe(1);

    $options = $xpath->query('./option', $selects->item(0));
    expect($options)->not->toBeFalse();

    $values = [];
    foreach ($options as $option) {
        $values[] = (string) $option->getAttribute('value');
    }

    // Ensure the default "Semua Status" placeholder option stays first.
    expect($values[0] ?? null)->toBe('');

    return array_values(array_filter(
        $values,
        fn (string $value): bool => $value !== ''
    ));
}

/**
 * Assert that a tab button is rendered as a POST form without query string links.
 */
function assertAdminRegistrationTabPostForm(string $html, string $buttonText, string $expectedTab, string $expectedAction): void
{
    $xpath = parseAdminRegistrationIndexXPath($html);

    $legacyLinks = $xpath->query("//a[normalize-space()='{$buttonText}']");
    expect($legacyLinks)->not->toBeFalse()
        ->and($legacyLinks->length)->toBe(0);

    $forms = $xpath->query(
        "//form[translate(@method, 'getpost', 'GETPOST')='POST' and @action='{$expectedAction}' and .//input[@type='hidden' and @name='switch_tab' and @value='{$expectedTab}'] and .//button[@type='submit' and normalize-space()='{$buttonText}']]"
    );
    expect($forms)->not->toBeFalse()
        ->and($forms->length)->toBe(1);

    $csrfInputs = $xpath->query(".//input[@type='hidden' and @name='_token']", $forms->item(0));
    expect($csrfInputs)->not->toBeFalse()
        ->and($csrfInputs->length)->toBe(1);
}

/**
 * Extract the rendered status badge text for a registration row in the index table.
 */
function extractAdminRegistrationBadgeText(string $html, string $registrationNumber): string
{
    $xpath = parseAdminRegistrationIndexXPath($html);
    $badges = $xpath->query(
        "//tbody/tr[.//a[normalize-space()='{$registrationNumber}']]//span[contains(@class, 'rounded-full')]"
    );
    expect($badges)->not->toBeFalse()
        ->and($badges->length)->toBe(1);

    return trim((string) $badges->item(0)->textContent);
}

test('index status dropdown on default all tab shows exactly 8 active statuses including belum_mengajukan and berlangsung without legacy options', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    foreach ([null, 'all'] as $tabParam) {
        $params = $tabParam === null ? [] : ['tab' => $tabParam];
        $response = $this->actingAs($admin)->get(route('admin.registrations.index', $params));

        $response->assertOk()
            ->assertDontSee('value="draft"', false)
            ->assertDontSee('value="terverifikasi"', false)
            ->assertSee('value="berlangsung"', false);

        $optionValues = extractAdminRegistrationStatusOptions($response->getContent());

        expect($optionValues)->toHaveCount(8)
            ->and($optionValues)->toBe([
                'belum_mengajukan',
                'diajukan',
                'perlu_perbaikan',
                'disetujui',
                'penempatan',
                'berlangsung',
                'selesai',
                'ditolak',
            ])
            ->and($optionValues)->not->toContain('draft')
            ->and($optionValues)->not->toContain('terverifikasi');
    }
});

test('index status dropdown on pendaftar tab shows only belum_mengajukan and in-process selection statuses', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $response = $this->actingAs($admin)
        ->get(route('admin.registrations.index', ['tab' => 'pendaftar']));

    $response->assertOk();

    $optionValues = extractAdminRegistrationStatusOptions($response->getContent());

    expect($optionValues)->toHaveCount(3)
        ->and($optionValues)->toBe([
            'belum_mengajukan',
            'diajukan',
            'perlu_perbaikan',
        ]);
});

test('index status dropdown on peserta tab shows 4 participant statuses including berlangsung and filters ongoing participants', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $ongoingReg = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-PESERTA-ONGOING-01',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'berlangsung',
    ]);
    $approvedReg = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-PESERTA-APPROVED-01',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'disetujui',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.registrations.index', ['tab' => 'peserta']));

    $response->assertOk();

    $optionValues = extractAdminRegistrationStatusOptions($response->getContent());

    expect($optionValues)->toHaveCount(4)
        ->and($optionValues)->toBe([
            'disetujui',
            'penempatan',
            'berlangsung',
            'selesai',
        ]);

    $this->actingAs($admin)
        ->post(route('admin.registrations.filter'), [
            'tab' => 'peserta',
            'status' => 'berlangsung',
        ])
        ->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)
        ->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee($ongoingReg->registration_number)
        ->assertDontSee($approvedReg->registration_number);
});

test('index uses POST PRG forms for tabs, filters, and reset without GET forms or tab query links', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $response = $this->actingAs($admin)->get(route('admin.registrations.index'));
    $response->assertOk()
        ->assertDontSee('?tab=', false);

    $html = $response->getContent();
    expect($html)->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $filterAction = route('admin.registrations.filter');
    $resetAction = route('admin.registrations.filter.reset');

    foreach ([
        'all' => 'Semua Data',
        'pendaftar' => 'Pendaftar (Tahap Seleksi)',
        'peserta' => 'Peserta Magang',
    ] as $tabKey => $tabLabel) {
        assertAdminRegistrationTabPostForm($html, $tabLabel, $tabKey, $filterAction);
    }

    $xpath = parseAdminRegistrationIndexXPath($html);

    $filterForms = $xpath->query(
        "//form[@id='registration-filter-form' and translate(@method, 'getpost', 'GETPOST')='POST' and @action='{$filterAction}']"
    );
    expect($filterForms)->not->toBeFalse()
        ->and($filterForms->length)->toBe(1);

    $filterCsrf = $xpath->query(".//input[@type='hidden' and @name='_token']", $filterForms->item(0));
    expect($filterCsrf)->not->toBeFalse()
        ->and($filterCsrf->length)->toBe(1);

    $resetForms = $xpath->query(
        "//form[translate(@method, 'getpost', 'GETPOST')='POST' and @action='{$resetAction}' and .//button[@type='submit' and normalize-space()='Reset Filter']]"
    );
    expect($resetForms)->not->toBeFalse()
        ->and($resetForms->length)->toBe(1);

    $resetCsrf = $xpath->query(".//input[@type='hidden' and @name='_token']", $resetForms->item(0));
    expect($resetCsrf)->not->toBeFalse()
        ->and($resetCsrf->length)->toBe(1);
});

test('POST filter stores session filters, redirects cleanly, and tab switch resets status while preserving search, category_id, and period_id', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $category = SubmissionCategory::firstOrFail();
    $period = Period::firstOrFail();

    $matchingPendaftar = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-PRG-MATCH-01',
        'institution_name' => 'Universitas Sleman PRG',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
    ]);
    $matchingPeserta = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-PRG-PESERTA-01',
        'institution_name' => 'Universitas Sleman PRG',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'disetujui',
    ]);
    $nonMatching = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-PRG-OTHER-01',
        'institution_name' => 'Kampus Lain Bantul',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
    ]);

    // 1. Submit filter form via POST -> stored in session, redirected to clean URL without query string.
    $filterResponse = $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'pendaftar',
        'search' => '  Sleman PRG  ',
        'status' => 'diajukan',
        'category_id' => $category->id,
        'period_id' => $period->id,
    ]);

    $cleanIndexUrl = route('admin.registrations.index');
    $filterResponse->assertRedirect($cleanIndexUrl);
    expect($filterResponse->headers->get('Location'))->toBe($cleanIndexUrl)
        ->and($filterResponse->headers->get('Location'))->not->toContain('?')
        ->and(session(RegistrationManagementController::FILTER_SESSION_KEY))->toBe([
            'tab' => 'pendaftar',
            'search' => 'Sleman PRG',
            'status' => 'diajukan',
            'category_id' => (string) $category->id,
            'period_id' => (string) $period->id,
        ]);

    $indexResponse = $this->actingAs($admin)->get($cleanIndexUrl);
    $indexResponse->assertOk()
        ->assertSee($matchingPendaftar->registration_number)
        ->assertDontSee($matchingPeserta->registration_number)
        ->assertDontSee($nonMatching->registration_number);

    $xpath = parseAdminRegistrationIndexXPath($indexResponse->getContent());
    expect($xpath->query("//input[@id='search']/@value")->item(0)?->nodeValue)->toBe('Sleman PRG')
        ->and($xpath->query("//select[@id='status']/option[@selected]/@value")->item(0)?->nodeValue)->toBe('diajukan')
        ->and($xpath->query("//select[@id='category_id']/option[@selected]/@value")->item(0)?->nodeValue)->toBe((string) $category->id)
        ->and($xpath->query("//select[@id='period_id']/option[@selected]/@value")->item(0)?->nodeValue)->toBe((string) $period->id);

    // 2. Switch tab via POST switch_tab=peserta -> resets status while keeping search, category_id, and period_id.
    $switchResponse = $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'switch_tab' => 'peserta',
    ]);

    $switchResponse->assertRedirect($cleanIndexUrl);
    expect($switchResponse->headers->get('Location'))->toBe($cleanIndexUrl)
        ->and($switchResponse->headers->get('Location'))->not->toContain('?')
        ->and(session(RegistrationManagementController::FILTER_SESSION_KEY))->toBe([
            'tab' => 'peserta',
            'search' => 'Sleman PRG',
            'status' => '',
            'category_id' => (string) $category->id,
            'period_id' => (string) $period->id,
        ]);

    $pesertaIndexResponse = $this->actingAs($admin)->get($cleanIndexUrl);
    $pesertaIndexResponse->assertOk()
        ->assertSee($matchingPeserta->registration_number)
        ->assertDontSee($matchingPendaftar->registration_number)
        ->assertDontSee($nonMatching->registration_number);

    $pesertaHtml = $pesertaIndexResponse->getContent();
    $pesertaXpath = parseAdminRegistrationIndexXPath($pesertaHtml);
    expect(extractAdminRegistrationStatusOptions($pesertaHtml))->toBe([
        'disetujui',
        'penempatan',
        'berlangsung',
        'selesai',
    ])
        ->and($pesertaXpath->query("//input[@id='search']/@value")->item(0)?->nodeValue)->toBe('Sleman PRG')
        ->and($pesertaXpath->query("//select[@id='status']/option[@selected]")->length)->toBe(0)
        ->and($pesertaXpath->query("//select[@id='category_id']/option[@selected]/@value")->item(0)?->nodeValue)->toBe((string) $category->id)
        ->and($pesertaXpath->query("//select[@id='period_id']/option[@selected]/@value")->item(0)?->nodeValue)->toBe((string) $period->id);
});

test('POST filter reset clears session filters and redirects to clean index URL', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $category = SubmissionCategory::firstOrFail();
    $period = Period::firstOrFail();

    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'pendaftar',
        'search' => 'Sleman',
        'status' => 'diajukan',
        'category_id' => $category->id,
        'period_id' => $period->id,
    ])->assertRedirect(route('admin.registrations.index'));

    expect(session()->has(RegistrationManagementController::FILTER_SESSION_KEY))->toBeTrue();

    $resetResponse = $this->actingAs($admin)->post(route('admin.registrations.filter.reset'));

    $cleanIndexUrl = route('admin.registrations.index');
    $resetResponse->assertRedirect($cleanIndexUrl);
    expect($resetResponse->headers->get('Location'))->toBe($cleanIndexUrl)
        ->and($resetResponse->headers->get('Location'))->not->toContain('?')
        ->and(session()->has(RegistrationManagementController::FILTER_SESSION_KEY))->toBeFalse();

    $indexResponse = $this->actingAs($admin)->get($cleanIndexUrl);
    $indexResponse->assertOk();

    $html = $indexResponse->getContent();
    $xpath = parseAdminRegistrationIndexXPath($html);
    expect($xpath->query("//input[@id='search']/@value")->item(0)?->nodeValue)->toBe('')
        ->and(extractAdminRegistrationStatusOptions($html))->toBe([
            'belum_mengajukan',
            'diajukan',
            'perlu_perbaikan',
            'disetujui',
            'penempatan',
            'berlangsung',
            'selesai',
            'ditolak',
        ]);
});

test('pagination links omit search and filter parameters while preserving session filters across pages', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $category = SubmissionCategory::firstOrFail();
    $period = Period::firstOrFail();

    $oldestMatching = null;
    for ($i = 1; $i <= 16; $i++) {
        $reg = createEditableRegistrationForAdminTest([
            'registration_number' => sprintf('REG-PAGE-%02d', $i),
            'institution_name' => 'Institut Paginasi Sleman',
            'period_id' => $period->id,
            'category_id' => $category->id,
            'status' => 'disetujui',
        ]);
        if ($i === 1) {
            $oldestMatching = $reg;
        }
    }

    $unrelated = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-PAGE-UNRELATED',
        'institution_name' => 'Kampus Non Match',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
    ]);

    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'peserta',
        'search' => 'Paginasi Sleman',
        'status' => 'disetujui',
        'category_id' => $category->id,
        'period_id' => $period->id,
    ])->assertRedirect(route('admin.registrations.index'));

    $page1Response = $this->actingAs($admin)->get(route('admin.registrations.index'));
    $page1Response->assertOk()
        ->assertSee('REG-PAGE-16')
        ->assertDontSee($oldestMatching->registration_number)
        ->assertDontSee($unrelated->registration_number);

    $xpath = parseAdminRegistrationIndexXPath($page1Response->getContent());
    $pageLinks = $xpath->query("//a[contains(@href, 'page=')]");
    expect($pageLinks)->not->toBeFalse()
        ->and($pageLinks->length)->toBeGreaterThan(0);

    $foundPage2 = false;
    foreach ($pageLinks as $link) {
        $href = (string) $link->getAttribute('href');
        $queryString = (string) (parse_url($href, PHP_URL_QUERY) ?? '');
        parse_str($queryString, $queryParams);

        expect($queryParams)->toHaveKey('page')
            ->and($queryParams)->not->toHaveKey('search')
            ->and($queryParams)->not->toHaveKey('status')
            ->and($queryParams)->not->toHaveKey('tab')
            ->and($queryParams)->not->toHaveKey('category_id')
            ->and($queryParams)->not->toHaveKey('period_id')
            ->and($href)->not->toContain('Paginasi');

        if (($queryParams['page'] ?? null) === '2') {
            $foundPage2 = true;
        }
    }
    expect($foundPage2)->toBeTrue();

    $page2Response = $this->actingAs($admin)->get(route('admin.registrations.index', ['page' => 2]));
    $page2Response->assertOk()
        ->assertSee($oldestMatching->registration_number)
        ->assertDontSee($unrelated->registration_number);

    $page2Xpath = parseAdminRegistrationIndexXPath($page2Response->getContent());
    expect($page2Xpath->query("//input[@id='search']/@value")->item(0)?->nodeValue)->toBe('Paginasi Sleman');
});

test('PRG filter routes enforce admin RBAC and sanitize invalid tab or status inputs', function () {
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $admin = User::where('role', 'admin')->firstOrFail();

    $this->post(route('admin.registrations.filter'), ['search' => 'Sleman'])
        ->assertRedirect('/login');
    $this->post(route('admin.registrations.filter.reset'))
        ->assertRedirect('/login');

    $this->actingAs($pemohon)
        ->post(route('admin.registrations.filter'), ['search' => 'Sleman'])
        ->assertForbidden();
    $this->actingAs($pemohon)
        ->post(route('admin.registrations.filter.reset'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.registrations.filter'), [
            'tab' => 'invalid_tab',
            'status' => 'bogus_status',
            'search' => '  Sleman  ',
        ])
        ->assertRedirect(route('admin.registrations.index'));

    expect(session(RegistrationManagementController::FILTER_SESSION_KEY))->toBe([
        'tab' => 'all',
        'search' => 'Sleman',
        'status' => '',
        'category_id' => '',
        'period_id' => '',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.registrations.filter'), [
            'switch_tab' => 'invalid_tab',
        ])
        ->assertRedirect(route('admin.registrations.index'));

    expect(session(RegistrationManagementController::FILTER_SESSION_KEY)['tab'] ?? null)->toBe('all');
});

test('index renders legacy draft, terverifikasi, and berlangsung badges and remains compatible with direct status=draft URL filter', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::firstOrFail();
    $category = SubmissionCategory::firstOrFail();

    $legacyCases = [
        'draft' => ['number' => 'REG-LEGACY-DRAFT-01', 'label' => 'Draft'],
        'terverifikasi' => ['number' => 'REG-LEGACY-VERIF-01', 'label' => 'Terverifikasi'],
        'berlangsung' => ['number' => 'REG-LEGACY-AKTIF-01', 'label' => 'Berlangsung'],
    ];

    foreach ($legacyCases as $status => $case) {
        createEditableRegistrationForAdminTest([
            'registration_number' => $case['number'],
            'period_id' => $period->id,
            'category_id' => $category->id,
            'status' => $status,
        ]);
    }

    // 1. Default index displays all three legacy rows with their exact badge labels.
    $indexResponse = $this->actingAs($admin)->get(route('admin.registrations.index'));
    $indexResponse->assertOk();
    $indexHtml = $indexResponse->getContent();

    foreach ($legacyCases as $case) {
        expect(extractAdminRegistrationBadgeText($indexHtml, $case['number']))->toBe($case['label']);
    }

    // 2. Direct URL filtering (?status=draft, ?status=terverifikasi, ?status=berlangsung)
    // remains backward-compatible; legacy draft & terverifikasi stay out of dropdown while berlangsung stays visible.
    foreach ($legacyCases as $filteredStatus => $expectedCase) {
        $filterResponse = $this->actingAs($admin)
            ->get(route('admin.registrations.index', ['status' => $filteredStatus]));

        $filterResponse->assertOk()
            ->assertSee($expectedCase['number']);

        foreach ($legacyCases as $otherStatus => $otherCase) {
            if ($otherStatus !== $filteredStatus) {
                $filterResponse->assertDontSee($otherCase['number']);
            }
        }

        $filterHtml = $filterResponse->getContent();
        expect(extractAdminRegistrationBadgeText($filterHtml, $expectedCase['number']))
            ->toBe($expectedCase['label']);

        if ($filteredStatus === 'berlangsung') {
            expect(extractAdminRegistrationStatusOptions($filterHtml))
                ->toContain('berlangsung');
        } else {
            expect(extractAdminRegistrationStatusOptions($filterHtml))
                ->not->toContain($filteredStatus);
        }
    }
});

test('newly registered pemohon without registration appears in all and pendaftar tabs, while rejected is excluded from pendaftar and peserta only shows accepted', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $category = SubmissionCategory::firstOrFail();
    $period = Period::firstOrFail();

    // 1. Akun pemohon baru register (belum mengajukan layanan)
    $unregisteredUser = User::factory()->create([
        'name' => 'Bagus Pradita Unreg',
        'email' => 'bagus.unreg@example.test',
        'phone_number' => '081234567801',
        'role' => User::ROLE_PEMOHON,
        'is_active' => true,
    ]);
    ApplicantProfile::create([
        'user_id' => $unregisteredUser->id,
        'applicant_type' => ApplicantProfile::TYPE_UMUM,
        'birth_place' => 'Sleman',
        'birth_date' => '2003-04-12',
        'gender' => 'Laki-laki',
        'address' => 'Jl. Kaliurang KM 10 Sleman',
    ]);

    // Akun pemohon yang di-soft-delete tidak boleh muncul
    $deletedUser = User::factory()->create([
        'name' => 'Pemohon Terhapus Unreg',
        'email' => 'deleted.unreg@example.test',
        'role' => User::ROLE_PEMOHON,
        'is_active' => false,
    ]);
    $deletedUser->delete();

    $inProcessReg = createEditableRegistrationForAdminTest([
        'name' => 'Pendaftar Proses Aktif',
        'email' => 'proses.aktif@example.test',
        'registration_number' => 'REG-UNIFIED-PROSES',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
    ]);
    $rejectedReg = createEditableRegistrationForAdminTest([
        'name' => 'Pendaftar Ditolak Final',
        'email' => 'ditolak.final@example.test',
        'registration_number' => 'REG-UNIFIED-TOLAK',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'ditolak',
    ]);
    $acceptedReg = createEditableRegistrationForAdminTest([
        'name' => 'Peserta Diterima Sah',
        'email' => 'peserta.diterima@example.test',
        'registration_number' => 'REG-UNIFIED-TERIMA',
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'disetujui',
    ]);

    // A. Tab 'all' menampilkan seluruh data kecuali soft-deleted user
    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'all',
        'search' => '',
    ])->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('Bagus Pradita Unreg')
        ->assertSee('Belum Mengajukan')
        ->assertSee($inProcessReg->registration_number)
        ->assertSee($rejectedReg->registration_number)
        ->assertSee($acceptedReg->registration_number)
        ->assertDontSee('Pemohon Terhapus Unreg');

    // B. Tab 'pendaftar' menampilkan baru register + masih proses, tanpa ditolak & tanpa peserta diterima
    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'switch_tab' => 'pendaftar',
    ])->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('Bagus Pradita Unreg')
        ->assertSee('Belum Mengajukan')
        ->assertSee($inProcessReg->registration_number)
        ->assertDontSee($rejectedReg->registration_number)
        ->assertDontSee($acceptedReg->registration_number);

    // C. Pencarian nama 'Bagus Pradita Unreg' di tab pendaftar menemukan akun baru register via PRG POST
    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'pendaftar',
        'search' => 'Bagus Pradita Unreg',
    ])->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('Bagus Pradita Unreg')
        ->assertSee('bagus.unreg@example.test')
        ->assertDontSee($inProcessReg->registration_number);

    // D. Tab 'peserta' hanya menampilkan yang diterima, tanpa baru register & tanpa masih proses/ditolak
    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'peserta',
        'search' => '',
    ])->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee($acceptedReg->registration_number)
        ->assertDontSee('Bagus Pradita Unreg')
        ->assertDontSee($inProcessReg->registration_number)
        ->assertDontSee($rejectedReg->registration_number);

    // E. Filter status=belum_mengajukan menampilkan akun belum ajukan; jika filter category_id dipilih -> kosong
    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'pendaftar',
        'status' => RegistrationManagementController::STATUS_UNREGISTERED,
    ])->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('Bagus Pradita Unreg')
        ->assertDontSee($inProcessReg->registration_number);

    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'pendaftar',
        'category_id' => (string) $category->id,
    ])->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertDontSee('Bagus Pradita Unreg')
        ->assertSee($inProcessReg->registration_number);

    // F. Setelah akun baru register mengirim pengajuan, otomatis pindah menjadi baris Registration (tidak dobel)
    Registration::create([
        'registration_number' => '20261130-001',
        'user_id' => $unregisteredUser->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'pendaftar',
        'search' => 'Bagus Pradita Unreg',
    ])->assertRedirect(route('admin.registrations.index'));

    $afterSubmitHtml = $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('20261130-001')
        ->assertSee('Bagus Pradita Unreg')
        ->getContent();

    expect(substr_count($afterSubmitHtml, 'bagus.unreg@example.test'))->toBe(1);
});

test('activeRotation resolves active round 1 even when scheduled round 2 exists and non-practice approved omits Belum Ditempatkan', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    $raka = createEditableRegistrationForAdminTest([
        'name' => 'Raka Multi Ronde',
        'registration_number' => 'REG-MULTI-RONDE-01',
        'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
        'study_program' => 'Manajemen',
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'berlangsung',
    ]);

    PlacementRotation::create([
        'registration_id' => $raka->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(9)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);
    PlacementRotation::create([
        'registration_id' => $raka->id,
        'jaksa_id' => null,
        'department' => 'datun',
        'rotation_round' => 2,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(24)->toDateString(),
        'status' => 'scheduled',
        'assignment_type' => 'manual',
    ]);

    $riset = createEditableRegistrationForAdminTest([
        'name' => 'Peserta Riset Disetujui',
        'registration_number' => 'REG-RISET-SETUJU-01',
        'period_id' => null,
        'category_id' => $catPenelitian->id,
        'status' => 'disetujui',
    ]);

    expect($raka->fresh()->activeRotation)->not->toBeNull()
        ->and($raka->fresh()->activeRotation->department)->toBe('pembinaan')
        ->and($raka->fresh()->activeRotation->rotation_round)->toBe(1);

    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'peserta',
        'search' => 'Raka Multi Ronde',
    ])->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('REG-MULTI-RONDE-01')
        ->assertSee('Tanpa Jaksa Pembimbing')
        ->assertSee('Pembinaan')
        ->assertDontSee('Belum Ditempatkan');

    $this->actingAs($admin)->post(route('admin.registrations.filter'), [
        'tab' => 'peserta',
        'search' => 'Peserta Riset Disetujui',
    ])->assertRedirect(route('admin.registrations.index'));

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('REG-RISET-SETUJU-01')
        ->assertDontSee('Belum Ditempatkan');
});

test('admin edit form omits group jumlah_peserta input and rejects group submissions for both practice and activity', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::firstOrFail();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();

    $reg = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-INDIVIDU-ONLY-01',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.registrations.edit', $reg))
        ->assertOk()
        ->assertSee('Individu (1 Peserta)')
        ->assertDontSee('name="jumlah_peserta"', false);

    $this->actingAs($admin)
        ->put(route('admin.registrations.update', $reg), [
            'name' => 'Uji Rombongan',
            'email' => $reg->user->email,
            'applicant_type' => 'mahasiswa',
            'institution_name' => 'UGM',
            'study_program' => 'Ilmu Hukum',
            'study_program_id' => $prodiHukum->id,
            'semester' => 6,
            'period_id' => $period->id,
            'category_id' => $catPenelitian->id,
            'status' => 'diajukan',
            'jumlah_peserta' => 3,
        ])
        ->assertSessionHasErrors('jumlah_peserta');
});

test('update rejects invalid phone_number, invalid nim_nisn, and out-of-range birth_date', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();

    $registration = createEditableRegistrationForAdminTest([
        'email' => 'guard.validation@example.test',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'draft',
    ]);

    $basePayload = [
        'name' => 'Peserta Validasi Ketat',
        'email' => $registration->user->email,
        'phone_number' => '081234567890',
        'applicant_type' => 'mahasiswa',
        'institution_name' => 'Universitas Gadjah Mada',
        'nim_nisn' => '21/478921/HK/22819',
        'faculty' => 'Fakultas Hukum',
        'study_program' => $prodiHukum->name,
        'study_program_id' => $prodiHukum->id,
        'semester' => 6,
        'birth_date' => '2002-05-10',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ];

    // 1. phone_number berupa string non-nomor, birth_date masa depan, nim_nisn tidak valid
    $this->actingAs($admin)
        ->from(route('admin.registrations.edit', $registration))
        ->put(route('admin.registrations.update', $registration), array_merge($basePayload, [
            'phone_number' => 'bukan-nomor',
            'nim_nisn' => 'NIM INVALID!@#',
            'birth_date' => now()->addDay()->toDateString(),
        ]))
        ->assertRedirect(route('admin.registrations.edit', $registration))
        ->assertSessionHasErrors([
            'phone_number' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'nim_nisn' => 'NIM / NISN hanya boleh berisi huruf, angka, garis miring (/), tanda hubung (-), atau titik.',
            'birth_date' => 'Tanggal lahir harus sebelum hari ini.',
        ]);

    // 2. birth_date sebelum 1900 juga ditolak
    $this->actingAs($admin)
        ->put(route('admin.registrations.update', $registration), array_merge($basePayload, [
            'birth_date' => '1899-12-31',
        ]))
        ->assertSessionHasErrors(['birth_date']);

    // 3. Payload valid diterima penuh
    $this->actingAs($admin)
        ->put(route('admin.registrations.update', $registration), $basePayload)
        ->assertRedirect(route('admin.registrations.show', $registration))
        ->assertSessionHasNoErrors();
});

test('admin registration pages render global input guards and html length bounds', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $registration = Registration::firstOrFail();

    $indexXpath = parseAdminRegistrationIndexXPath(
        $this->actingAs($admin)->get(route('admin.registrations.index'))->assertOk()->getContent()
    );
    expect($indexXpath->query("//input[@id='search']")->item(0)?->getAttribute('maxlength'))->toBe('150');

    $showXpath = parseAdminRegistrationIndexXPath(
        $this->actingAs($admin)->get(route('admin.registrations.show', $registration))->assertOk()->getContent()
    );
    expect($showXpath->query("//*[@id='dialog-update-status']")->length)->toBe(0)
        ->and($showXpath->query("//textarea[@id='modal_keterangan_admin']")->length)->toBe(0);

    $editXpath = parseAdminRegistrationIndexXPath(
        $this->actingAs($admin)->get(route('admin.registrations.edit', $registration))->assertOk()->getContent()
    );
    expect($editXpath->query("//*[@name='status']")->length)->toBe(0);

    $phoneInput = $editXpath->query("//input[@id='phone_number']")->item(0);
    $nimInput = $editXpath->query("//input[@id='nim_nisn']")->item(0);
    $semesterInput = $editXpath->query("//input[@id='semester']")->item(0);
    $birthDateInput = $editXpath->query("//input[@id='birth_date']")->item(0);

    expect($editXpath->query("//input[@id='nik' or @name='nik']")->length)->toBe(0)
        ->and($editXpath->query("//input[@id='cover_letter_number' or @name='cover_letter_number']")->length)->toBe(0)
        ->and($editXpath->query("//input[@id='cover_letter_date' or @name='cover_letter_date']")->length)->toBe(0)
        ->and($phoneInput?->getAttribute('type'))->toBe('tel')
        ->and($phoneInput?->getAttribute('inputmode'))->toBe('tel')
        ->and($phoneInput?->getAttribute('data-input-guard'))->toBe('phone')
        ->and($phoneInput?->getAttribute('maxlength'))->toBe('15')
        ->and($phoneInput?->getAttribute('pattern'))->toBe('^(\+62|62|0)8[0-9]{7,12}$')
        ->and($nimInput?->getAttribute('data-input-guard'))->toBe('nim-nisn')
        ->and($nimInput?->getAttribute('maxlength'))->toBe('50')
        ->and($nimInput?->getAttribute('pattern'))->toBe('[A-Za-z0-9/.-]+')
        ->and($semesterInput?->getAttribute('data-input-guard'))->toBe('integer')
        ->and($semesterInput?->getAttribute('step'))->toBe('1')
        ->and($semesterInput?->getAttribute('inputmode'))->toBe('numeric')
        ->and($birthDateInput?->getAttribute('min'))->toBe('1900-01-01')
        ->and($birthDateInput?->getAttribute('max'))->toBe(now()->subDay()->toDateString())
        ->and($editXpath->query("//input[@id='name']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($editXpath->query("//input[@id='email']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($editXpath->query("//input[@id='birth_place']")->item(0)?->getAttribute('maxlength'))->toBe('100')
        ->and($editXpath->query("//textarea[@id='address']")->item(0)?->getAttribute('maxlength'))->toBe('1000')
        ->and($editXpath->query("//input[@id='institution_name']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($editXpath->query("//input[@id='study_program']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($editXpath->query("//textarea[@id='motivation']")->item(0)?->getAttribute('maxlength'))->toBe('5000')
        ->and($editXpath->query("//textarea[@id='keterangan_admin']")->item(0)?->getAttribute('maxlength'))->toBe('2000')
        ->and($editXpath->query("//textarea[@id='tujuan']")->item(0)?->getAttribute('maxlength'))->toBe('5000')
        ->and($editXpath->query("//input[@id='judul_kegiatan']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($editXpath->query("//textarea[@id='deskripsi_kegiatan']")->item(0)?->getAttribute('maxlength'))->toBe('10000')
        ->and($editXpath->query("//textarea[@id='research_abstract']")->item(0)?->getAttribute('maxlength'))->toBe('10000');
});

test('edit form selects empty gender placeholder when profile gender is null or blank without silently forcing Laki-laki', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();

    // Kasus 1: Registration tanpa ApplicantProfile ($profile === null)
    $userNoProfile = User::factory()->create(['role' => User::ROLE_PEMOHON, 'is_active' => true]);
    $regNoProfile = Registration::create([
        'registration_number' => 'REG-NULL-PROFILE-01',
        'user_id' => $userNoProfile->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $editNoProfileHtml = $this->actingAs($admin)
        ->get(route('admin.registrations.edit', $regNoProfile))
        ->assertOk()
        ->getContent();

    $xpathNoProfile = parseAdminRegistrationIndexXPath($editNoProfileHtml);
    $emptyNoProfile = $xpathNoProfile->query("//select[@id='gender']/option[@value='']")->item(0);
    $lakiNoProfile = $xpathNoProfile->query("//select[@id='gender']/option[@value='Laki-laki']")->item(0);

    expect($emptyNoProfile)->not->toBeNull()
        ->and($emptyNoProfile->textContent)->toContain('Pilih Jenis Kelamin')
        ->and($emptyNoProfile->hasAttribute('selected'))->toBeTrue()
        ->and($lakiNoProfile?->hasAttribute('selected'))->toBeFalse();

    // Kasus 2: Profile dengan gender kosong ('') -> dropdown tetap memilih placeholder & submit dengan gender kosong tidak menulis 'Laki-laki'
    $userBlankGender = User::factory()->create(['role' => User::ROLE_PEMOHON, 'is_active' => true]);
    ApplicantProfile::create([
        'user_id' => $userBlankGender->id,
        'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
        'birth_place' => 'Sleman',
        'birth_date' => '2003-01-01',
        'address' => 'Sleman, D.I. Yogyakarta',
        'institution_name' => 'UPN Veteran Yogyakarta',
        'study_program' => $prodiNonHukum->name,
        'semester' => 6,
        'gender' => '',
    ]);
    $registration = Registration::create([
        'registration_number' => 'REG-BLANK-GENDER-01',
        'user_id' => $userBlankGender->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);

    $editHtml = $this->actingAs($admin)
        ->get(route('admin.registrations.edit', $registration))
        ->assertOk()
        ->getContent();

    $xpath = parseAdminRegistrationIndexXPath($editHtml);
    $emptyOption = $xpath->query("//select[@id='gender']/option[@value='']")->item(0);
    $lakiOption = $xpath->query("//select[@id='gender']/option[@value='Laki-laki']")->item(0);

    expect($emptyOption)->not->toBeNull()
        ->and($emptyOption->hasAttribute('selected'))->toBeTrue()
        ->and($lakiOption?->hasAttribute('selected'))->toBeFalse();

    $this->actingAs($admin)->put(route('admin.registrations.update', $registration), [
        'name' => $userBlankGender->name,
        'email' => $userBlankGender->email,
        'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
        'institution_name' => 'UPN Veteran Yogyakarta',
        'study_program' => $prodiNonHukum->name,
        'study_program_id' => $prodiNonHukum->id,
        'semester' => 6,
        'gender' => '',
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
        'jenis_program' => 'MAGANG',
        'jumlah_peserta' => 1,
    ])->assertRedirect(route('admin.registrations.show', $registration))
        ->assertSessionHasNoErrors();

    expect($registration->applicantProfile()->first()?->gender)->toBe('');
});

test('registrations index renders dynamic NIM, NISN, and No. Identitas labels based on applicant_type', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period = Period::firstOrFail();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    $regMhs = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-ID-MHS-01',
        'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
        'study_program' => 'Ilmu Hukum',
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'diajukan',
    ]);
    $regMhs->user->applicantProfile->update(['nim_nisn' => '21/480001/HK/22999']);

    $regSmk = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-ID-SMK-01',
        'applicant_type' => ApplicantProfile::TYPE_SISWA_SMK,
        'institution_name' => 'SMK Negeri 1 Sleman',
        'study_program' => 'Multimedia',
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
    ]);
    $regSmk->user->applicantProfile->update(['nim_nisn' => '0059876543']);

    $regUmum = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-ID-UMUM-01',
        'applicant_type' => ApplicantProfile::TYPE_UMUM,
        'institution_name' => 'Lembaga Kajian Hukum Sleman',
        'study_program' => null,
        'period_id' => null,
        'category_id' => $catPenelitian->id,
        'status' => 'diajukan',
    ]);
    $regUmum->user->applicantProfile->update(['nim_nisn' => 'UMUM-2026-007']);

    $this->actingAs($admin)->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('NIM: 21/480001/HK/22999')
        ->assertSee('NISN: 0059876543')
        ->assertSee('No. Identitas: UMUM-2026-007')
        ->assertDontSee('NIM: 0059876543')
        ->assertDontSee('NIM: UMUM-2026-007');
});

test('canonical labels Tujuan Magang / PKL, Keterangan Tambahan, Catatan Admin, and Jaksa Pembimbing are aligned across admin and portal', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $period = Period::firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->firstOrFail();

    $practiceReg = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-CANON-PRAC-01',
        'applicant_type' => ApplicantProfile::TYPE_MAHASISWA,
        'study_program' => 'Manajemen',
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'diajukan',
    ]);
    $practiceReg->update([
        'motivation' => 'Keterangan pendukung peserta praktik.',
        'keterangan_admin' => 'Catatan review berkas admin.',
    ]);
    $practiceReg->practiceDetail()->updateOrCreate(
        ['registration_id' => $practiceReg->id],
        [
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'UPN Veteran Yogyakarta',
            'semester' => '6',
            'jumlah_peserta' => 1,
            'tujuan' => 'Mendalami administrasi pembinaan kejaksaan.',
        ]
    );
    PlacementRotation::create([
        'registration_id' => $practiceReg->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => now()->subDays(10)->toDateString(),
        'end_date' => now()->subDay()->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);

    $this->actingAs($admin)->get(route('admin.registrations.show', $practiceReg))
        ->assertOk()
        ->assertSee('Tujuan Magang / PKL')
        ->assertSee('Keterangan Tambahan')
        ->assertSee('Catatan Admin')
        ->assertSee('Putaran 1')
        ->assertSee('Tanpa Jaksa Pembimbing (Penempatan Bidang)')
        ->assertSee('Selesai')
        ->assertDontSee('Motivasi / Rencana Magang')
        ->assertDontSee('Tujuan Praktik')
        ->assertDontSee('Tanpa Jaksa Pendamping')
        ->assertDontSee('Completed');

    $this->actingAs($admin)->get(route('admin.registrations.edit', $practiceReg))
        ->assertOk()
        ->assertSee('Tujuan Magang / PKL')
        ->assertSee('Keterangan Tambahan')
        ->assertSee('Catatan Admin')
        ->assertSee('Judul Kegiatan')
        ->assertSee('Deskripsi Kegiatan')
        ->assertSee('Tanggal Pelaksanaan')
        ->assertSee('Abstrak Penelitian')
        ->assertDontSee('Motivasi / Ringkasan Pengajuan')
        ->assertDontSee('Tujuan Praktik Lapangan')
        ->assertDontSee('Abstrak / Rencana Penelitian')
        ->assertDontSee('Deskripsi Ringkas Kegiatan Non-Magang');

    $activityReg = createEditableRegistrationForAdminTest([
        'registration_number' => 'REG-CANON-ACT-01',
        'period_id' => null,
        'category_id' => $catPenelitian->id,
        'status' => 'diajukan',
    ]);
    $activityReg->update([
        'motivation' => 'Keterangan tambahan penelitian.',
        'research_abstract' => 'Abstrak riset tindak pidana khusus.',
        'keterangan_admin' => 'Catatan pemeriksaan riset.',
    ]);
    $activityReg->activityDetail()->updateOrCreate(
        ['registration_id' => $activityReg->id],
        [
            'jenis_kegiatan' => 'PENELITIAN',
            'judul_kegiatan' => 'Studi Penanganan Perkara',
            'deskripsi_kegiatan' => 'Wawancara dan pengumpulan data.',
            'tanggal_pelaksanaan' => now()->addDays(7)->toDateString(),
            'jumlah_peserta' => 1,
            'asal_instansi' => 'Universitas Gadjah Mada',
        ]
    );

    $this->actingAs($admin)->get(route('admin.verifications.show', $practiceReg))
        ->assertOk()
        ->assertSee('Tujuan Magang / PKL')
        ->assertSee('Keterangan Tambahan')
        ->assertSee('Catatan Admin')
        ->assertDontSee('Esai Motivasi')
        ->assertDontSee('Tujuan Praktik');

    $this->actingAs($admin)->get(route('admin.verifications.show', $activityReg))
        ->assertOk()
        ->assertSee('Judul Kegiatan')
        ->assertSee('Deskripsi Kegiatan')
        ->assertSee('Tanggal Pelaksanaan')
        ->assertSee('Abstrak Penelitian')
        ->assertDontSee('Tanggal Pelaksanaan Kegiatan')
        ->assertDontSee('Abstrak &amp; Rencana Penelitian', false);

    $this->actingAs($practiceReg->user)->get(route('portal.applications.show', $practiceReg))
        ->assertOk()
        ->assertSee('Diajukan')
        ->assertSee('Tujuan Magang / PKL')
        ->assertSee('Keterangan Tambahan')
        ->assertSee('Catatan Admin')
        ->assertDontSee('Menunggu verifikasi')
        ->assertDontSee('Tujuan magang / PKL')
        ->assertDontSee('Keterangan tambahan');
});

test('admin registrations routes use uuid and reject integer id enumeration with 404', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $registration = Registration::firstOrFail();

    $showUrl = route('admin.registrations.show', $registration);
    $editUrl = route('admin.registrations.edit', $registration);

    expect($showUrl)->toEndWith('/admin/registrations/'.$registration->uuid)
        ->and($showUrl)->not->toEndWith('/admin/registrations/'.$registration->id)
        ->and($editUrl)->toEndWith('/admin/registrations/'.$registration->uuid.'/edit')
        ->and($editUrl)->not->toEndWith('/admin/registrations/'.$registration->id.'/edit');

    $this->actingAs($admin)
        ->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee($showUrl, false)
        ->assertSee($editUrl, false)
        ->assertDontSee(url('/admin/registrations/'.$registration->id).'"', false);

    $this->actingAs($admin)->get($showUrl)->assertOk();
    $this->actingAs($admin)->get($editUrl)->assertOk();

    $this->actingAs($admin)->get("/admin/registrations/{$registration->id}")->assertNotFound();
    $this->actingAs($admin)->get("/admin/registrations/{$registration->id}/edit")->assertNotFound();
    $this->actingAs($admin)->patch("/admin/registrations/{$registration->id}/status", ['status' => 'diajukan'])->assertNotFound();
    $this->actingAs($admin)->delete("/admin/registrations/{$registration->id}")->assertNotFound();
});
