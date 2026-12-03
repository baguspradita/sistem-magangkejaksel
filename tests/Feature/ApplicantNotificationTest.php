<?php

use App\Models\ApplicantNotification;
use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\RotationPickerService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function createNotificationTestRegistration(
    User $pemohon,
    string $status = 'diajukan',
    ?string $categorySlug = null,
    ?string $regNumber = null,
): Registration {
    $period = Period::first();
    $category = $categorySlug
        ? SubmissionCategory::where('slug', $categorySlug)->firstOrFail()
        : SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    ApplicantProfile::firstOrCreate(
        ['user_id' => $pemohon->id],
        [
            'applicant_type' => 'mahasiswa',
            'birth_place' => 'Sleman',
            'birth_date' => '2001-01-01',
            'gender' => 'L',
            'address' => 'Sleman',
            'emergency_contact_name' => 'Kontak Darurat',
            'emergency_contact_phone' => '081234567890',
            'institution_name' => 'Universitas Gadjah Mada',
            'nim_nisn' => '21/000001/HK/00001',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'gpa' => 3.75,
        ]
    );

    return Registration::create([
        'registration_number' => $regNumber ?? 'REG-NOTIF-TEST-'.uniqid(),
        'user_id' => $pemohon->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => $status,
        'submitted_at' => now(),
    ]);
}

test('tahap 1: notifikasi penolakan memuat alasan admin saat ditolak melalui VerificationController', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $registration = createNotificationTestRegistration($pemohon, 'diajukan', null, 'REG-T1-REJECT-01');

    // Validasi gagal saat alasan kosong: status tetap dan tidak ada notifikasi dibuat
    $this->actingAs($admin)
        ->from(route('admin.verifications.show', $registration))
        ->post(route('admin.verifications.reject', $registration), ['keterangan_admin' => ''])
        ->assertSessionHasErrors('keterangan_admin');

    expect($registration->fresh()->status)->toBe('diajukan')
        ->and(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(0);

    // Penolakan dengan alasan valid menyimpan alasan dan menyertakannya pada notifikasi pemohon
    $reason = 'Surat pengantar belum ditandatangani dekan dan masa berlaku KTM habis.';
    $this->actingAs($admin)
        ->post(route('admin.verifications.reject', $registration), [
            'keterangan_admin' => $reason,
        ])
        ->assertRedirect(route('admin.verifications.show', $registration));

    $notification = ApplicantNotification::where('registration_id', $registration->id)->latest('id')->first();

    expect($notification)->not->toBeNull()
        ->and($notification->message)->toContain('Magang Hukum')
        ->and($notification->message)->toContain('ditolak')
        ->and($notification->message)->toContain($reason)
        ->and($notification->message)->not->toContain('REG-T1-REJECT-01');

    $this->actingAs($pemohon)
        ->get(route('portal.notifications.index'))
        ->assertOk()
        ->assertSee($reason)
        ->assertSee('Lihat pengajuan Magang Hukum')
        ->assertDontSee('REG-T1-REJECT-01');
});

test('tahap 1: notifikasi perlu perbaikan memuat catatan admin dari requestRevision dan fallback otomatis berkas ditolak', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $docType = DocumentType::firstOrFail();

    // Kasus 1: Admin mengisi keterangan_admin secara eksplisit
    $regExplicit = createNotificationTestRegistration($pemohon, 'diajukan', null, 'REG-T1-REV-01');
    RegistrationDocument::create([
        'registration_id' => $regExplicit->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/rev1.pdf',
        'original_name' => 'rev1.pdf',
        'status' => 'ditolak',
        'keterangan' => 'Scan miring.',
    ]);

    $explicitNotes = 'Mohon unggah ulang scan surat pengantar yang jelas dan tegak.';
    $this->actingAs($admin)
        ->post(route('admin.verifications.request-revision', $regExplicit), [
            'keterangan_admin' => $explicitNotes,
        ])
        ->assertRedirect(route('admin.verifications.show', $regExplicit));

    $notifExplicit = ApplicantNotification::where('registration_id', $regExplicit->id)->latest('id')->first();
    expect($notifExplicit)->not->toBeNull()
        ->and($notifExplicit->message)->toContain('Perlu Perbaikan')
        ->and($notifExplicit->message)->toContain($explicitNotes);

    // Kasus 2: Admin tidak mengisi keterangan_admin (spasi/kosong) -> fallback otomatis dari daftar berkas ditolak
    $regAuto = createNotificationTestRegistration($pemohon, 'diajukan', null, 'REG-T1-REV-02');
    RegistrationDocument::create([
        'registration_id' => $regAuto->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/rev2.pdf',
        'original_name' => 'rev2.pdf',
        'status' => 'ditolak',
        'keterangan' => 'File terpotong pada bagian tanda tangan.',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.verifications.request-revision', $regAuto), [
            'keterangan_admin' => '   ',
        ])
        ->assertRedirect(route('admin.verifications.show', $regAuto));

    $notifAuto = ApplicantNotification::where('registration_id', $regAuto->id)->latest('id')->first();
    expect($notifAuto)->not->toBeNull()
        ->and($notifAuto->message)->toContain('Perlu Perbaikan')
        ->and($notifAuto->message)->toContain('File terpotong pada bagian tanda tangan.');
});

test('tahap 1: menolak satu berkas via verifyDocument mengubah status ke perlu_perbaikan dengan tepat satu notifikasi berisi catatan admin', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $docTypes = DocumentType::take(2)->get();

    $registration = createNotificationTestRegistration($pemohon, 'diajukan', null, 'REG-T1-DOC-REJECT-01');
    $doc1 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[0]->id,
        'file_path' => 'documents/verify_reject_1.pdf',
        'original_name' => 'verify_reject_1.pdf',
        'status' => 'pending',
    ]);
    $doc2 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[1]->id,
        'file_path' => 'documents/verify_reject_2.pdf',
        'original_name' => 'verify_reject_2.pdf',
        'status' => 'pending',
    ]);

    $reason1 = 'Scan berkas tidak terbaca dan bagian tanda tangan terpotong.';
    $this->actingAs($admin)
        ->post(route('admin.verifications.document', $doc1), [
            'status' => 'ditolak',
            'keterangan' => $reason1,
        ])
        ->assertRedirect();

    $registration->refresh();
    $doc1Name = $docTypes[0]->name;
    $notifications = ApplicantNotification::where('registration_id', $registration->id)->get();

    expect($registration->status)->toBe('perlu_perbaikan')
        ->and($registration->keterangan_admin)->toBe("{$doc1Name} ditolak: {$reason1}")
        ->and($notifications)->toHaveCount(1)
        ->and($notifications->first()->message)
        ->toContain('Perlu Perbaikan')
        ->toContain($reason1);

    // Menolak berkas kedua saat registrasi sudah perlu_perbaikan tidak boleh menggandakan notifikasi
    $reason2 = 'Dokumen kedua belum dilegalisir.';
    $this->actingAs($admin)
        ->post(route('admin.verifications.document', $doc2), [
            'status' => 'ditolak',
            'keterangan' => $reason2,
        ])
        ->assertRedirect();

    $registration->refresh();
    expect(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1)
        ->and($registration->keterangan_admin)
        ->toContain("{$doc1Name} ditolak: {$reason1}")
        ->toContain("{$docTypes[1]->name} ditolak: {$reason2}");
});

test('tahap 1: penolakan dan permintaan revisi via VerificationController menyertakan alasan baru serta fallback wajar tanpa membocorkan catatan lama', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $docType = DocumentType::firstOrFail();

    // 1. Awalnya punya catatan revisi lama -> Admin menolak via jalur resmi VerificationController::reject
    $registration = createNotificationTestRegistration($pemohon, 'perlu_perbaikan', null, 'REG-T1-UPD-01');
    $registration->update(['keterangan_admin' => 'Catatan revisi lama']);

    $rejectReason = 'Kuota unit tujuan sudah penuh pada gelombang ini.';
    $this->actingAs($admin)
        ->post(route('admin.verifications.reject', $registration), [
            'keterangan_admin' => $rejectReason,
        ])
        ->assertRedirect(route('admin.verifications.show', $registration));

    $notifReject = ApplicantNotification::where('registration_id', $registration->id)->latest('id')->first();
    expect($registration->fresh()->status)->toBe('ditolak')
        ->and($registration->fresh()->keterangan_admin)->toBe($rejectReason)
        ->and($notifReject)->not->toBeNull()
        ->and($notifReject->message)->toContain('Magang Hukum')
        ->and($notifReject->message)->toContain('ditolak')
        ->and($notifReject->message)->toContain($rejectReason)
        ->and($notifReject->message)->not->toContain('REG-T1-UPD-01')
        ->and($notifReject->message)->not->toContain('Catatan revisi lama');

    // 2. Jalur resmi VerificationController::requestRevision dengan alasan kosong -> fallback catatan berkas ditolak
    $regRevision = createNotificationTestRegistration($pemohon, 'diajukan', null, 'REG-T1-REV-REQ-01');
    RegistrationDocument::create([
        'registration_id' => $regRevision->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/rev_fallback.pdf',
        'original_name' => 'rev_fallback.pdf',
        'status' => 'ditolak',
        'keterangan' => 'Lampiran surat belum terbaca.',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.verifications.request-revision', $regRevision), [
            'keterangan_admin' => '',
        ])
        ->assertRedirect(route('admin.verifications.show', $regRevision));

    $notifRev = ApplicantNotification::where('registration_id', $regRevision->id)->latest('id')->first();
    expect($regRevision->fresh()->status)->toBe('perlu_perbaikan')
        ->and($notifRev)->not->toBeNull()
        ->and($notifRev->message)->toContain('Perlu Perbaikan')
        ->and($notifRev->message)->toContain('Lampiran surat belum terbaca.');

    // 3. Fallback model saat status ditolak atau perlu_perbaikan tanpa alasan -> aman dan tidak membocorkan catatan lama
    $regFallbackReject = createNotificationTestRegistration($pemohon, 'perlu_perbaikan', null, 'REG-T1-UPD-FALLBACK');
    $regFallbackReject->update(['keterangan_admin' => 'Catatan revisi lama']);
    $regFallbackReject->update([
        'status' => 'ditolak',
        'keterangan_admin' => null,
    ]);

    $notifFallback = ApplicantNotification::where('registration_id', $regFallbackReject->id)->latest('id')->first();
    expect($notifFallback)->not->toBeNull()
        ->and($notifFallback->message)->toContain('Magang Hukum')
        ->and($notifFallback->message)->toContain('ditolak')
        ->and($notifFallback->message)->not->toContain('Catatan revisi lama')
        ->and($notifFallback->message)->toContain('admin');

    $regDirect = createNotificationTestRegistration($pemohon, 'diajukan', null, 'REG-T1-UPD-02');
    $regDirect->update(['status' => 'perlu_perbaikan']);

    $notifDirect = ApplicantNotification::where('registration_id', $regDirect->id)->latest('id')->first();
    expect($notifDirect)->not->toBeNull()
        ->and($notifDirect->message)->toContain('Perlu Perbaikan')
        ->and($notifDirect->message)->toContain('unggah ulang');

    // Pembaruan non-status tidak membuat notifikasi ganda
    $countBefore = ApplicantNotification::where('registration_id', $regDirect->id)->count();
    $regDirect->update(['motivation' => 'Motivasi diperbarui']);
    expect(ApplicantNotification::where('registration_id', $regDirect->id)->count())->toBe($countBefore);
});

test('tahap 2: notifikasi disetujui menyatakan menunggu penempatan hanya untuk magang yang belum ditempatkan', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $persyaratanType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $krsType = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    // 1. Magang Hukum disetujui tanpa penempatan -> menyebut menunggu penempatan
    $regMagang = createNotificationTestRegistration($pemohon, 'diajukan', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T2-APPR-MAGANG');
    foreach ([$persyaratanType, $krsType] as $docType) {
        RegistrationDocument::create([
            'registration_id' => $regMagang->id,
            'document_type_id' => $docType->id,
            'file_path' => 'documents/'.$docType->slug.'.pdf',
            'original_name' => $docType->slug.'.pdf',
            'status' => 'sah',
        ]);
    }

    $this->actingAs($admin)
        ->post(route('admin.verifications.approve', $regMagang))
        ->assertRedirect(route('admin.verifications.show', $regMagang));

    $notifMagang = ApplicantNotification::where('registration_id', $regMagang->id)->latest('id')->first();
    expect($notifMagang)->not->toBeNull()
        ->and($notifMagang->message)->toContain('Magang Hukum')
        ->and($notifMagang->message)->toContain('telah disetujui')
        ->and(strtolower($notifMagang->message))->toContain('menunggu penempatan')
        ->and($notifMagang->message)->not->toContain('REG-T2-APPR-MAGANG');

    // 2. Layanan non-magang (Penelitian) disetujui -> tidak menyebut menunggu penempatan
    $pemohonRiset = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regRiset = createNotificationTestRegistration($pemohonRiset, 'diajukan', SubmissionCategory::SLUG_PENELITIAN, 'REG-T2-APPR-RISET');
    RegistrationActivityDetail::create([
        'registration_id' => $regRiset->id,
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Studi Pidana',
        'deskripsi_kegiatan' => 'Studi riset hukum.',
        'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
        'jumlah_peserta' => 1,
        'asal_instansi' => 'UGM',
    ]);
    RegistrationDocument::create([
        'registration_id' => $regRiset->id,
        'document_type_id' => $persyaratanType->id,
        'file_path' => 'documents/riset_dokumen_persyaratan.pdf',
        'original_name' => 'riset_dokumen_persyaratan.pdf',
        'status' => 'sah',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.verifications.approve', $regRiset))
        ->assertRedirect(route('admin.verifications.show', $regRiset));

    $notifRiset = ApplicantNotification::where('registration_id', $regRiset->id)->latest('id')->first();
    expect($notifRiset)->not->toBeNull()
        ->and($notifRiset->message)->toContain('Penelitian')
        ->and($notifRiset->message)->toContain('telah disetujui')
        ->and(strtolower($notifRiset->message))->not->toContain('penempatan')
        ->and($notifRiset->message)->not->toContain('REG-T2-APPR-RISET');
});

test('tahap 2: notifikasi penempatan pertama magang hukum memuat nama jaksa, bidang, dan periode rotasi tanpa duplikasi', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $jaksa = JaksaMentor::where('is_active', true)->firstOrFail();

    $registration = createNotificationTestRegistration($pemohon, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T2-HK-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $registration->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $startDate = Carbon::parse('2026-05-04');
    $endDate = Carbon::parse('2026-05-18');

    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $registration), [
            'jaksa_id' => $jaksa->id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ])
        ->assertRedirect(route('admin.placements.index'));

    $notifications = ApplicantNotification::where('registration_id', $registration->id)->get();
    $rotation = PlacementRotation::where('registration_id', $registration->id)->firstOrFail();

    expect($notifications)->toHaveCount(1);

    $message = $notifications->first()->message;
    $expectedStart = $startDate->copy()->locale('id')->translatedFormat('d M Y');
    $expectedEnd = $endDate->copy()->locale('id')->translatedFormat('d M Y');

    expect($message)
        ->toContain('Magang Hukum')
        ->toContain('mendapat penempatan')
        ->toContain($jaksa->name)
        ->toContain($rotation->departmentLabel())
        ->toContain($expectedStart)
        ->toContain($expectedEnd)
        ->not->toContain('REG-T2-HK-01');

    // Bersihkan flash toast dari sesi admin sebelum memeriksa halaman notifikasi pemohon
    $this->flushSession();

    $this->actingAs($pemohon)
        ->get(route('portal.notifications.index'))
        ->assertOk()
        ->assertSee($jaksa->name)
        ->assertSee($rotation->departmentLabel())
        ->assertSee($expectedStart)
        ->assertSee('Lihat pengajuan Magang Hukum')
        ->assertDontSee('REG-T2-HK-01');
});

test('tahap 2: notifikasi penempatan pertama non-hukum dan smk memuat bidang dan periode tanpa nama jaksa', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $smkUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $prodiSmk = StudyProgram::where('kategori', StudyProgram::KATEGORI_SMA_SMK)->firstOrFail();

    ApplicantProfile::create([
        'user_id' => $smkUser->id,
        'applicant_type' => 'siswa_smk',
        'birth_place' => 'Sleman',
        'birth_date' => '2007-05-05',
        'gender' => 'P',
        'address' => 'Sleman',
        'emergency_contact_name' => 'Orang Tua',
        'emergency_contact_phone' => '081234567891',
        'institution_name' => 'SMK Negeri 1 Sleman',
        'nim_nisn' => '0071234567',
        'faculty' => null,
        'study_program' => $prodiSmk->name,
        'semester' => 4,
    ]);

    $period = Period::firstOrFail();
    $nonHukumCat = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $registration = Registration::create([
        'registration_number' => 'REG-T2-SMK-01',
        'user_id' => $smkUser->id,
        'period_id' => $period->id,
        'category_id' => $nonHukumCat->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $registration->id,
        'study_program_id' => $prodiSmk->id,
        'jenis_program' => 'PKL',
        'asal_instansi' => 'SMK Negeri 1 Sleman',
        'semester' => '4',
        'jumlah_peserta' => 1,
    ]);

    $startDate = Carbon::parse('2026-08-03');
    $endDate = Carbon::parse('2026-08-31');

    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $registration), [
            'department' => 'pidsus',
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ])
        ->assertRedirect(route('admin.placements.index'));

    $notifications = ApplicantNotification::where('registration_id', $registration->id)->get();
    $rotation = PlacementRotation::where('registration_id', $registration->id)->firstOrFail();

    expect($notifications)->toHaveCount(1);

    $message = $notifications->first()->message;
    $expectedStart = $startDate->copy()->locale('id')->translatedFormat('d M Y');
    $expectedEnd = $endDate->copy()->locale('id')->translatedFormat('d M Y');

    expect($message)
        ->toContain('Magang/PKL Non-Hukum & SMA/SMK')
        ->toContain('mendapat penempatan')
        ->toContain($rotation->departmentLabel())
        ->toContain($expectedStart)
        ->toContain($expectedEnd)
        ->not->toContain('REG-T2-SMK-01')
        ->and(strtolower($message))->not->toContain('jaksa');
});

test('tahap 2: fallback status penempatan tanpa rotasi aktif tetap aman', function () {
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $registration = createNotificationTestRegistration($pemohon, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T2-FALLBACK-01');

    $registration->update(['status' => 'penempatan']);

    $notification = ApplicantNotification::where('registration_id', $registration->id)->latest('id')->first();

    expect($notification)->not->toBeNull()
        ->and($notification->message)->toBe('Pengajuan Magang Hukum Anda mendapat penempatan.');
});

test('tahap 3: auto-rotate ronde 2+ membuat tepat 1 notifikasi eksplisit tanpa duplikasi dari penempatan pertama', function () {
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();

    $period = Period::firstOrFail();
    $period->update(['internship_end_date' => now()->addDays(60)->toDateString()]);

    $jaksas = JaksaMentor::where('is_active', true)->take(2)->get();
    $jaksaA = $jaksas[0];
    $jaksaB = $jaksas[1];
    JaksaMentor::whereNotIn('id', [$jaksaA->id, $jaksaB->id])->update(['is_active' => false]);

    $registration = createNotificationTestRegistration($pemohon, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T3-AUTO-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $registration->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $service = app(RotationPickerService::class);
    $round1Start = now()->subDays(16)->startOfDay();
    $service->manualAssign($registration, $jaksaA, $round1Start, $round1Start->copy()->addDays(14));

    // Penempatan pertama harus menghasilkan tepat 1 notifikasi
    expect(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);

    // Jalankan auto-rotate untuk ronde 2 saat status registrasi tetap 'penempatan'
    $this->artisan('placements:auto-rotate')->assertExitCode(0);

    $notifications = ApplicantNotification::where('registration_id', $registration->id)->orderBy('id')->get();
    $rotation2 = PlacementRotation::where('registration_id', $registration->id)->where('rotation_round', 2)->firstOrFail();

    expect($notifications)->toHaveCount(2)
        ->and($rotation2->jaksa_id)->toBe($jaksaB->id);

    $round2Message = $notifications->last()->message;
    $expectedStart = $rotation2->start_date->copy()->locale('id')->translatedFormat('d M Y');
    $expectedEnd = $rotation2->end_date->copy()->locale('id')->translatedFormat('d M Y');

    expect($round2Message)
        ->toContain('Ronde 2')
        ->toContain($jaksaB->name)
        ->toContain($rotation2->departmentLabel())
        ->toContain($expectedStart)
        ->toContain($expectedEnd);
});

test('tahap 3: penggantian jaksa manual dan semi-automatic random picker saat status penempatan membuat notifikasi ronde baru tanpa duplikasi', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $jaksas = JaksaMentor::where('is_active', true)->take(3)->get();
    $jaksa1 = $jaksas[0];
    $jaksa2 = $jaksas[1];
    $jaksa3 = $jaksas[2];
    JaksaMentor::whereNotIn('id', [$jaksa1->id, $jaksa2->id, $jaksa3->id])->update(['is_active' => false]);

    // 1. Penggantian manual (Ganti / Rotasi Jaksa) pada registrasi yang sudah berstatus 'penempatan'
    $userManual = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regManual = createNotificationTestRegistration($userManual, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T3-MAN-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regManual->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $this->actingAs($admin)->post(route('admin.placements.manual', $regManual), [
        'jaksa_id' => $jaksa1->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-06-15',
    ])->assertRedirect(route('admin.placements.index'));

    expect(ApplicantNotification::where('registration_id', $regManual->id)->count())->toBe(1);

    // Ganti ke jaksa2 secara manual -> status tetap 'penempatan', harus tambah 1 notifikasi Ronde 2
    $this->actingAs($admin)->post(route('admin.placements.manual', $regManual), [
        'jaksa_id' => $jaksa2->id,
        'start_date' => '2026-06-16',
        'end_date' => '2026-06-30',
        'notes' => 'Penggantian jaksa pembimbing',
    ])->assertRedirect(route('admin.placements.index'));

    $manualNotifs = ApplicantNotification::where('registration_id', $regManual->id)->orderBy('id')->get();
    $rotManual2 = PlacementRotation::where('registration_id', $regManual->id)->where('rotation_round', 2)->firstOrFail();

    expect($manualNotifs)->toHaveCount(2)
        ->and($manualNotifs->last()->message)
        ->toContain('Ronde 2')
        ->toContain($jaksa2->name)
        ->toContain($rotManual2->departmentLabel())
        ->toContain('16 Jun 2026')
        ->toContain('30 Jun 2026');

    // 2. Semi-automatic random picker untuk Ronde 2 (setelah ronde 1 diselesaikan) + peserta baru Ronde 1 sekaligus
    $rotManual2->update(['status' => 'completed']);
    $countAfterComplete = ApplicantNotification::where('registration_id', $regManual->id)->count();
    expect($countAfterComplete)->toBe(2); // Menyelesaikan rotasi tidak boleh membuat notifikasi penempatan

    $userFirst = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regFirst = createNotificationTestRegistration($userFirst, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T3-SEMI-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regFirst->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UII',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $this->actingAs($admin)->post(route('admin.placements.random-picker'), [
        'start_date' => '2026-07-01',
        'duration_days' => 14,
        'selected_registrations' => [$regManual->id, $regFirst->id],
        'assignments' => [
            $regManual->id => $jaksa3->id,
            $regFirst->id => '',
        ],
    ])->assertRedirect(route('admin.placements.index'));

    $regManualNotifs = ApplicantNotification::where('registration_id', $regManual->id)->orderBy('id')->get();
    $rotManual3 = PlacementRotation::where('registration_id', $regManual->id)->where('rotation_round', 3)->firstOrFail();
    expect($regManualNotifs)->toHaveCount(3)
        ->and($regManualNotifs->last()->message)
        ->toContain('Ronde 3')
        ->toContain($jaksa3->name)
        ->toContain($rotManual3->departmentLabel())
        ->toContain('01 Jul 2026')
        ->toContain('15 Jul 2026');

    // Peserta pertama kali ditempatkan via semi-auto hanya mendapat 1 notifikasi (tidak ganda)
    $regFirstNotifs = ApplicantNotification::where('registration_id', $regFirst->id)->get();
    expect($regFirstNotifs)->toHaveCount(1);
});

test('tahap 3: pemindahan bidang manual non-hukum dan smk membuat notifikasi ronde 2+ tanpa jaksa', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->firstOrFail();

    ApplicantProfile::create([
        'user_id' => $pemohon->id,
        'applicant_type' => 'mahasiswa',
        'birth_place' => 'Sleman',
        'birth_date' => '2003-03-03',
        'gender' => 'L',
        'address' => 'Sleman',
        'emergency_contact_name' => 'Wali',
        'emergency_contact_phone' => '081234567892',
        'institution_name' => 'UPN Veteran Yogyakarta',
        'nim_nisn' => '141220077',
        'faculty' => 'FEB',
        'study_program' => $prodiNonHukum->name,
        'semester' => 6,
    ]);

    $reg = createNotificationTestRegistration($pemohon, 'disetujui', SubmissionCategory::SLUG_MAGANG_NON_HUKUM, 'REG-T3-NH-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $reg->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN Veteran Yogyakarta',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    // Ronde 1 ke Pembinaan
    $this->actingAs($admin)->post(route('admin.placements.manual', $reg), [
        'department' => 'pembinaan',
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-15',
    ])->assertRedirect(route('admin.placements.index'));

    expect(ApplicantNotification::where('registration_id', $reg->id)->count())->toBe(1);

    // Ronde 2 dipindah ke Pidsus
    $this->actingAs($admin)->post(route('admin.placements.manual', $reg), [
        'department' => 'pidsus',
        'start_date' => '2026-09-16',
        'end_date' => '2026-09-30',
        'notes' => 'Rolling bidang bulan kedua',
    ])->assertRedirect(route('admin.placements.index'));

    $notifs = ApplicantNotification::where('registration_id', $reg->id)->orderBy('id')->get();
    expect($notifs)->toHaveCount(2);

    $round2Message = $notifs->last()->message;
    expect($round2Message)
        ->toContain('Ronde 2')
        ->toContain(JaksaMentor::DEPARTMENTS['pidsus'])
        ->toContain('16 Sep 2026')
        ->toContain('30 Sep 2026')
        ->and(strtolower($round2Message))->not->toContain('jaksa');
});

test('tahap 3: perubahan langsung pada PlacementRotation aktif membuat notifikasi sementara perubahan notes atau completed tidak', function () {
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $jaksas = JaksaMentor::where('is_active', true)->take(2)->get();
    $jaksaA = $jaksas[0];
    $jaksaB = $jaksas[1];

    $registration = createNotificationTestRegistration($pemohon, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T3-EDIT-01');
    $rotation = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksaA->id,
        'department' => $jaksaA->department,
        'rotation_round' => 1,
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-15',
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);
    $registration->update(['status' => 'penempatan']);

    expect(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);

    // Ubah notes saja -> tidak membuat notifikasi baru
    $rotation->update(['notes' => 'Catatan internal admin']);
    expect(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);

    // Akses relasi jaksa terlebih dahulu untuk memastikan tidak memakai relasi cache lama saat diubah
    expect($rotation->jaksa->id)->toBe($jaksaA->id);

    // Ubah jaksa & periode langsung pada rotasi aktif -> membuat 1 notifikasi baru dengan detail terbaru
    $rotation->update([
        'jaksa_id' => $jaksaB->id,
        'department' => $jaksaB->department,
        'start_date' => '2026-10-02',
        'end_date' => '2026-10-18',
    ]);

    $notifs = ApplicantNotification::where('registration_id', $registration->id)->orderBy('id')->get();
    expect($notifs)->toHaveCount(2)
        ->and($notifs->last()->message)
        ->toContain('Ronde 1')
        ->toContain($jaksaB->name)
        ->toContain($rotation->fresh()->departmentLabel())
        ->toContain('02 Okt 2026')
        ->toContain('18 Okt 2026');

    // Menyelesaikan rotasi (status -> completed) tidak membuat notifikasi tambahan
    $rotation->update(['status' => 'completed']);
    expect(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(2);
});

test('tahap 3: runRandomPicker penuh untuk ronde 2 membuat notifikasi ronde 2 tanpa duplikasi', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $jaksas = JaksaMentor::where('is_active', true)->take(2)->get();
    $jaksaA = $jaksas[0];
    $jaksaB = $jaksas[1];
    JaksaMentor::whereNotIn('id', [$jaksaA->id, $jaksaB->id])->update(['is_active' => false]);

    $registration = createNotificationTestRegistration($pemohon, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T3-FULLRP-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $registration->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    // Ronde 1 via Random Picker
    $this->actingAs($admin)->post(route('admin.placements.random-picker'), [
        'start_date' => '2026-11-01',
        'duration_days' => 14,
    ])->assertRedirect(route('admin.placements.index'));

    expect(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);
    $rot1 = PlacementRotation::where('registration_id', $registration->id)->where('rotation_round', 1)->firstOrFail();

    // Selesaikan Ronde 1 lalu jalankan Random Picker penuh lagi untuk Ronde 2
    $this->actingAs($admin)->post(route('admin.placements.complete', $rot1))->assertRedirect();
    expect(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);

    $this->actingAs($admin)->post(route('admin.placements.random-picker'), [
        'start_date' => '2026-11-16',
        'duration_days' => 14,
    ])->assertRedirect(route('admin.placements.index'));

    $notifs = ApplicantNotification::where('registration_id', $registration->id)->orderBy('id')->get();
    $rot2 = PlacementRotation::where('registration_id', $registration->id)->where('rotation_round', 2)->firstOrFail();
    $expectedJaksa = $rot1->jaksa_id === $jaksaA->id ? $jaksaB : $jaksaA;

    expect($notifs)->toHaveCount(2)
        ->and($rot2->jaksa_id)->toBe($expectedJaksa->id)
        ->and($notifs->last()->message)
        ->toContain('Ronde 2')
        ->toContain($expectedJaksa->name)
        ->toContain($rot2->departmentLabel())
        ->toContain('16 Nov 2026')
        ->toContain('30 Nov 2026');
});

test('tahap 4: notifikasi mendukung nomor registrasi format baru YYYYMMDD-001 dan format legacy REG-*', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohonBaru = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $pemohonLegacy = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $jaksa = JaksaMentor::where('is_active', true)->firstOrFail();

    $regBaru = createNotificationTestRegistration($pemohonBaru, 'diajukan', SubmissionCategory::SLUG_MAGANG_HUKUM, '20261125-001');
    RegistrationPracticeDetail::create([
        'registration_id' => $regBaru->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    // Status perlu perbaikan + disetujui + penempatan dengan nomor 20261125-001
    $regBaru->update([
        'status' => 'perlu_perbaikan',
        'keterangan_admin' => 'Mohon perjelas scan KRS.',
    ]);
    $regBaru->update([
        'status' => 'disetujui',
        'keterangan_admin' => null,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $regBaru), [
            'jaksa_id' => $jaksa->id,
            'start_date' => '2026-11-26',
            'end_date' => '2026-12-10',
        ])
        ->assertRedirect(route('admin.placements.index'));

    $newMessages = ApplicantNotification::where('registration_id', $regBaru->id)
        ->orderBy('id')
        ->pluck('message')
        ->all();

    expect($newMessages)->toHaveCount(3)
        ->and($newMessages[0])
        ->toContain('Magang Hukum')
        ->toContain('Perlu Perbaikan')
        ->toContain('Mohon perjelas scan KRS.')
        ->not->toContain('20261125-001')
        ->and($newMessages[1])
        ->toContain('Magang Hukum')
        ->toContain('telah disetujui')
        ->toContain('menunggu penempatan')
        ->not->toContain('20261125-001')
        ->and($newMessages[2])
        ->toContain('Magang Hukum')
        ->toContain('mendapat penempatan')
        ->toContain($jaksa->name)
        ->not->toContain('20261125-001');

    // Bersihkan flash toast dari sesi admin sebelum memeriksa halaman notifikasi pemohon
    $this->flushSession();

    $this->actingAs($pemohonBaru)
        ->get(route('portal.notifications.index'))
        ->assertOk()
        ->assertSee('Lihat pengajuan Magang Hukum')
        ->assertSee('Mohon perjelas scan KRS.')
        ->assertSee($jaksa->name)
        ->assertDontSee('20261125-001');

    // Data legacy REG-* tetap berjalan normal dengan format pesan berbasis nama layanan
    $regLegacy = createNotificationTestRegistration($pemohonLegacy, 'diajukan', SubmissionCategory::SLUG_PENELITIAN, 'REG-LEGACY-2026-0009');
    $regLegacy->update(['status' => 'disetujui']);

    $legacyNotif = ApplicantNotification::where('registration_id', $regLegacy->id)->latest('id')->firstOrFail();
    expect($legacyNotif->message)
        ->toBe('Pengajuan Penelitian Anda telah disetujui.')
        ->not->toContain('REG-LEGACY-2026-0009');

    // Data notifikasi legacy tersimpan di DB yang masih memuat kode REG-* dibersihkan otomatis oleh accessor
    $storedLegacyStatus = ApplicantNotification::create([
        'user_id' => $pemohonLegacy->id,
        'registration_id' => $regLegacy->id,
        'title' => 'Status pengajuan diperbarui',
        'message' => 'Status pengajuan REG-LEGACY-2026-0009 berubah menjadi Disetujui.',
    ]);
    $storedLegacyAssignment = ApplicantNotification::create([
        'user_id' => $pemohonLegacy->id,
        'registration_id' => $regLegacy->id,
        'title' => 'Penugasan penempatan diperbarui',
        'message' => 'Penugasan pengajuan REG-LEGACY-2026-0009 (Ronde 1) diperbarui.',
    ]);
    $storedLegacyPlacement = ApplicantNotification::create([
        'user_id' => $pemohonLegacy->id,
        'registration_id' => $regLegacy->id,
        'title' => 'Rotasi penempatan Ronde 2',
        'message' => 'Penempatan pengajuan REG-LEGACY-2026-0009 berlanjut ke Ronde 2.',
    ]);
    $storedLegacyOrphan = ApplicantNotification::create([
        'user_id' => $pemohonLegacy->id,
        'registration_id' => null,
        'title' => 'Info layanan',
        'message' => 'Berkas REG-DEMO-0001 perlu dicek.',
    ]);

    expect($storedLegacyStatus->fresh()->message)
        ->not->toContain('REG-LEGACY-2026-0009')
        ->toContain('Penelitian')
        ->toContain('Disetujui')
        ->and($storedLegacyAssignment->fresh()->message)
        ->toBe('Penugasan Penelitian (Ronde 1) diperbarui.')
        ->and($storedLegacyPlacement->fresh()->message)
        ->toBe('Penempatan Penelitian berlanjut ke Ronde 2.')
        ->and($storedLegacyOrphan->fresh()->message)
        ->toBe('Berkas layanan perlu dicek.');

    $this->actingAs($pemohonLegacy)
        ->get(route('portal.notifications.index'))
        ->assertOk()
        ->assertSee('Lihat pengajuan Penelitian')
        ->assertDontSee('REG-LEGACY-2026-0009')
        ->assertDontSee('REG-DEMO-0001');
});

test('tahap 5: rotasi dan pembaruan penempatan saat status berlangsung mengirim tepat 1 notifikasi tanpa duplikasi', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $service = app(RotationPickerService::class);

    // 1. Non-Hukum berstatus 'berlangsung' di-rolling via assignDepartmentPlacement -> tetap 'berlangsung', tepat 1 notifikasi
    $nonHukumUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regNonHukum = createNotificationTestRegistration($nonHukumUser, 'berlangsung', SubmissionCategory::SLUG_MAGANG_NON_HUKUM, 'REG-T5-NH-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regNonHukum->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN Veteran Yogyakarta',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);
    PlacementRotation::createQuietly([
        'registration_id' => $regNonHukum->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => '2026-08-01',
        'end_date' => '2026-08-15',
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $rotNonHukum2 = $service->assignDepartmentPlacement(
        $regNonHukum,
        'pidsus',
        Carbon::parse('2026-08-16'),
        Carbon::parse('2026-08-31'),
        $admin->id
    );

    expect($regNonHukum->fresh()->status)->toBe('berlangsung')
        ->and(ApplicantNotification::where('registration_id', $regNonHukum->id)->count())->toBe(1)
        ->and(ApplicantNotification::where('registration_id', $regNonHukum->id)->firstOrFail()->message)
        ->toContain('Ronde 2')
        ->toContain(JaksaMentor::DEPARTMENTS['pidsus']);

    // 2. Edit in-place PlacementRotation aktif saat status 'berlangsung' -> tepat 1 notifikasi tambahan
    $rotNonHukum2->update([
        'department' => 'datun',
    ]);
    expect(ApplicantNotification::where('registration_id', $regNonHukum->id)->count())->toBe(2)
        ->and(ApplicantNotification::where('registration_id', $regNonHukum->id)->latest('id')->firstOrFail()->message)
        ->toContain(JaksaMentor::DEPARTMENTS['datun']);

    // 3. manualAssign pada Magang Hukum berstatus 'berlangsung' -> transisi ke 'penempatan' dengan tepat 1 notifikasi (tidak ganda)
    $jaksas = JaksaMentor::where('is_active', true)->take(3)->get();
    $jaksa1 = $jaksas[0];
    $jaksa2 = $jaksas[1];
    $jaksa3 = $jaksas[2];
    JaksaMentor::whereNotIn('id', [$jaksa1->id, $jaksa2->id, $jaksa3->id])->update(['is_active' => false]);

    $hukumManualUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regManual = createNotificationTestRegistration($hukumManualUser, 'berlangsung', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T5-HK-MAN-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regManual->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);
    PlacementRotation::createQuietly([
        'registration_id' => $regManual->id,
        'jaksa_id' => $jaksa1->id,
        'department' => $jaksa1->department,
        'rotation_round' => 1,
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-14',
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);

    $service->manualAssign(
        $regManual,
        $jaksa2,
        Carbon::parse('2026-09-15'),
        Carbon::parse('2026-09-29')
    );

    expect($regManual->fresh()->status)->toBe('berlangsung')
        ->and(ApplicantNotification::where('registration_id', $regManual->id)->count())->toBe(1)
        ->and(ApplicantNotification::where('registration_id', $regManual->id)->firstOrFail()->message)
        ->toContain('Ronde 2')
        ->toContain($jaksa2->name);

    // 4. assignSemiAutomaticRotations (jalur manual & jalur otomatis) saat status 'berlangsung' -> masing-masing tepat 1 notifikasi
    $semiManualUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regSemiManual = createNotificationTestRegistration($semiManualUser, 'berlangsung', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T5-HK-SM-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regSemiManual->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $semiAutoUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regSemiAuto = createNotificationTestRegistration($semiAutoUser, 'berlangsung', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T5-HK-SA-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regSemiAuto->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UII',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $service->assignSemiAutomaticRotations(
        collect([$regSemiManual, $regSemiAuto]),
        [$regSemiManual->id => $jaksa3->id],
        Carbon::parse('2026-10-01'),
        14,
        true
    );

    expect($regSemiManual->fresh()->status)->toBe('berlangsung')
        ->and($regSemiAuto->fresh()->status)->toBe('berlangsung')
        ->and(ApplicantNotification::where('registration_id', $regSemiManual->id)->count())->toBe(1)
        ->and(ApplicantNotification::where('registration_id', $regSemiAuto->id)->count())->toBe(1);
});

test('tahap 6: transisi otomatis penempatan ke berlangsung menjaga tepat 1 notifikasi dan memuat ringkasan lengkap saat mulai hari ini', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->firstOrFail();
    $period = Period::firstOrFail();
    $period->update(['internship_end_date' => now()->addDays(60)->toDateString()]);

    $jaksas = JaksaMentor::where('is_active', true)->take(2)->get();
    $jaksaA = $jaksas[0];
    $jaksaB = $jaksas[1];
    $service = app(RotationPickerService::class);

    // 1. start_date > today -> status 'penempatan' (1 notifikasi), lalu saat tanggal tiba & processAutomaticRotations() -> 'berlangsung' tanpa duplikasi
    $futureUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regFuture = createNotificationTestRegistration($futureUser, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T6-FUTURE-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regFuture->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $futureStart = now()->addDays(3)->startOfDay();
    $service->manualAssign($regFuture, $jaksaA, $futureStart, $futureStart->copy()->addDays(14));

    expect($regFuture->fresh()->status)->toBe('penempatan')
        ->and(ApplicantNotification::where('registration_id', $regFuture->id)->count())->toBe(1);

    $service->processAutomaticRotations($futureStart);

    expect($regFuture->fresh()->status)->toBe('berlangsung')
        ->and(ApplicantNotification::where('registration_id', $regFuture->id)->count())->toBe(1);

    // 2. start_date <= today (Magang Hukum & Non-Hukum) -> langsung 'berlangsung' dengan 1 notifikasi berisi detail Jaksa/Bidang & Periode
    $todayHukumUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regTodayHukum = createNotificationTestRegistration($todayHukumUser, 'disetujui', SubmissionCategory::SLUG_MAGANG_HUKUM, 'REG-T6-NOW-HK-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regTodayHukum->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $service->manualAssign($regTodayHukum, $jaksaB, now()->startOfDay(), now()->addDays(14)->startOfDay());

    $hukumNotifs = ApplicantNotification::where('registration_id', $regTodayHukum->id)->get();
    $hukumRot = $regTodayHukum->activeRotation()->firstOrFail();
    expect($regTodayHukum->fresh()->status)->toBe('berlangsung')
        ->and($hukumNotifs)->toHaveCount(1)
        ->and($hukumNotifs->first()->message)
        ->toContain('mendapat penempatan dan sedang berlangsung')
        ->toContain($jaksaB->name)
        ->toContain($hukumRot->departmentLabel())
        ->toContain($hukumRot->formattedPeriod());

    $todayNonHukumUser = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $regTodayNonHukum = createNotificationTestRegistration($todayNonHukumUser, 'disetujui', SubmissionCategory::SLUG_MAGANG_NON_HUKUM, 'REG-T6-NOW-NH-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regTodayNonHukum->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN Veteran Yogyakarta',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $nonHukumRot = $service->assignDepartmentPlacement($regTodayNonHukum, 'intel', now()->startOfDay(), now()->addDays(21)->startOfDay(), $admin->id);

    $nonHukumNotifs = ApplicantNotification::where('registration_id', $regTodayNonHukum->id)->get();
    expect($regTodayNonHukum->fresh()->status)->toBe('berlangsung')
        ->and($nonHukumNotifs)->toHaveCount(1)
        ->and($nonHukumNotifs->first()->message)
        ->toContain('mendapat penempatan dan sedang berlangsung')
        ->toContain($nonHukumRot->departmentLabel())
        ->toContain($nonHukumRot->formattedPeriod())
        ->and(strtolower($nonHukumNotifs->first()->message))->not->toContain('jaksa');
});
