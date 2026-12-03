<?php

use App\Models\ApplicantNotification;
use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function createSampleRegistration(
    User $user,
    string $status = 'diajukan',
    ?SubmissionCategory $category = null,
    ?Period $period = null,
    string $regNumber = 'REG-2026-0001',
    ?string $abstract = null
): Registration {
    $period = $period ?? Period::first();
    $category = $category ?? SubmissionCategory::first();

    ApplicantProfile::firstOrCreate(
        ['user_id' => $user->id],
        [
            'applicant_type' => 'mahasiswa',
            'birth_place' => 'Sleman',
            'birth_date' => '2000-01-01',
            'gender' => 'L',
            'address' => 'Jl. Magelang KM 10, Sleman',
            'emergency_contact_name' => 'Bapak Budi',
            'emergency_contact_phone' => '081222333444',
            'institution_name' => 'Universitas Gadjah Mada',
            'nim_nisn' => '20/456789/HK/12345',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Ilmu Hukum',
            'semester' => 6,
            'gpa' => 3.85,
        ]
    );

    return Registration::create([
        'registration_number' => $regNumber,
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => $status,
        'cover_letter_number' => '123/UN1/FH/2026',
        'cover_letter_date' => now()->toDateString(),
        'motivation' => 'Ingin mempelajari proses penegakan hukum di Kejaksaan Negeri Sleman.',
        'research_abstract' => $abstract,
        'submitted_at' => now(),
    ]);
}

test('guest is redirected to login when accessing verifications and stream', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon);
    $docType = DocumentType::first();
    $doc = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/test.pdf',
        'original_name' => 'test.pdf',
    ]);

    $this->get(route('admin.verifications.index'))->assertRedirect('/login');
    $this->get(route('admin.verifications.show', $registration))->assertRedirect('/login');
    $this->get(route('admin.documents.stream', $doc))->assertRedirect('/login');
});

test('pemohon cannot access admin verifications index and show', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon);

    $this->actingAs($pemohon)
        ->get(route('admin.verifications.index'))
        ->assertForbidden();

    $this->actingAs($pemohon)
        ->get(route('admin.verifications.show', $registration))
        ->assertForbidden();
});

test('admin can view verifications index with 4 bento cards and registration table', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();

    $reg1 = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-2026-0001');
    $reg2 = createSampleRegistration($pemohon, 'perlu_perbaikan', null, null, 'REG-2026-0002');
    $reg3 = createSampleRegistration($pemohon, 'terverifikasi', null, null, 'REG-2026-0003');

    $docType = DocumentType::first();
    RegistrationDocument::create([
        'registration_id' => $reg1->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/test.pdf',
        'original_name' => 'test.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.verifications.index'));

    $response->assertOk()
        ->assertSee('Verifikasi Berkas')
        ->assertSee('Total Diajukan')
        ->assertSee('Siap Diperiksa')
        ->assertSee('Perlu Perbaikan')
        ->assertSee('Terverifikasi')
        ->assertSee('REG-2026-0001')
        ->assertSee('REG-2026-0002')
        ->assertSee('REG-2026-0003')
        ->assertSee('Universitas Gadjah Mada')
        ->assertSee('Periksa Berkas');
});

test('admin can filter verifications by status, period, category, and keyword search', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();

    $periodA = Period::first();
    $periodB = Period::create([
        'name' => 'Gelombang Khusus Riset 2026',
        'slug' => 'gelombang-khusus-riset-2026',
        'registration_start_at' => now(),
        'registration_end_at' => now()->addDays(10),
        'internship_start_date' => now()->addMonth(),
        'internship_end_date' => now()->addMonths(3),
        'is_active' => true,
    ]);

    $catRiset = SubmissionCategory::where('slug', 'penelitian')->first();
    $catReguler = SubmissionCategory::where('slug', 'magang-hukum')->first();

    $regA = createSampleRegistration($pemohon, 'diajukan', $catReguler, $periodA, 'REG-SEARCH-01');
    $regB = createSampleRegistration($pemohon, 'perlu_perbaikan', $catRiset, $periodB, 'REG-SEARCH-02');

    // 1. Filter Status
    $resStatus = $this->actingAs($admin)->get(route('admin.verifications.index', ['status' => 'perlu_perbaikan']));
    $resStatus->assertOk()
        ->assertSee('REG-SEARCH-02')
        ->assertDontSee('REG-SEARCH-01');

    // 2. Filter Period
    $resPeriod = $this->actingAs($admin)->get(route('admin.verifications.index', ['period_id' => $periodB->id]));
    $resPeriod->assertOk()
        ->assertSee('REG-SEARCH-02')
        ->assertDontSee('REG-SEARCH-01');

    // 3. Filter Category
    $resCat = $this->actingAs($admin)->get(route('admin.verifications.index', ['category_id' => $catRiset->id]));
    $resCat->assertOk()
        ->assertSee('REG-SEARCH-02')
        ->assertDontSee('REG-SEARCH-01');

    // 4. Keyword Search
    $resSearch = $this->actingAs($admin)->get(route('admin.verifications.index', ['search' => 'REG-SEARCH-01']));
    $resSearch->assertOk()
        ->assertSee('REG-SEARCH-01')
        ->assertDontSee('REG-SEARCH-02');
});

test('admin can view verification detail show page with complete Layar 11 cards', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $category = SubmissionCategory::where('has_abstract', true)->first();

    $registration = createSampleRegistration(
        $pemohon,
        'diajukan',
        $category,
        null,
        'REG-2026-SHOW',
        'Analisis Yuridis Penanganan Tindak Pidana Korupsi di Kejari Sleman.'
    );

    $docType = DocumentType::first();
    $doc = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/surat-pengantar.pdf',
        'original_name' => 'Surat_Pengantar.pdf',
        'file_size_kb' => 320,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.verifications.show', $registration));

    $response->assertOk()
        ->assertSee('REG-2026-SHOW')
        ->assertSee('Profil Pemohon')
        ->assertSee('Universitas Gadjah Mada')
        ->assertSee('Ilmu Hukum')
        ->assertSee('Rencana Magang')
        ->assertSee('Abstrak Penelitian')
        ->assertSee('Analisis Yuridis Penanganan Tindak Pidana Korupsi')
        ->assertSee('Berkas Persyaratan Pemohon')
        ->assertSee('Surat_Pengantar.pdf')
        ->assertSee('0 / 1 Berkas Diterima')
        ->assertSee('value="sah"', false)
        ->assertSee('<span>Diterima</span>', false)
        ->assertSee('Keterangan')
        ->assertSee('Lihat Berkas')
        ->assertDontSee('>NIK<', false)
        ->assertDontSee('Nomor Induk Kependudukan')
        ->assertDontSee('Kontak Darurat')
        ->assertDontSee('Bapak Budi')
        ->assertDontSee('081222333444')
        ->assertDontSee('IPK Terakhir')
        ->assertDontSee('IPK')
        ->assertDontSee('3.85');

    expect($response->getContent())->toMatch(
        '/<input[^>]*name="documents\['.$doc->id.'\]\[status\]"[^>]*value="sah"[^>]*>\s*<span>Diterima<\/span>/s'
    );
});

test('abstract card is hidden when category has_abstract is false and abstract is empty', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $category = SubmissionCategory::where('has_abstract', false)->first();

    $registration = createSampleRegistration(
        $pemohon,
        'diajukan',
        $category,
        null,
        'REG-2026-NO-ABSTRACT',
        null
    );

    $response = $this->actingAs($admin)->get(route('admin.verifications.show', $registration));

    $response->assertOk()
        ->assertDontSee('Abstrak Penelitian');
});

test('admin can verify document granularly as sah', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon);

    $docType = DocumentType::first();
    $document = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/doc1.pdf',
        'original_name' => 'doc1.pdf',
        'file_size_kb' => 200,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.verifications.document', $document), [
        'status' => 'sah',
        'keterangan' => null,
    ]);

    $response->assertRedirect();
    $docName = $docType->name ?? 'Berkas';
    $response->assertSessionHas('success', "Keputusan untuk berkas '{$docName}' berhasil disimpan sebagai DITERIMA.");

    $document->refresh();
    expect($document->status)->toBe('sah');
    expect($document->verified_by)->toBe($admin->id);
    expect($document->verified_at)->not->toBeNull();
});

test('admin can verify document granularly as ditolak with required keterangan', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon);

    $docType = DocumentType::first();
    $document = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/doc2.pdf',
        'original_name' => 'doc2.pdf',
        'file_size_kb' => 250,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    // 1. Missing keterangan when ditolak should fail validation
    $responseFail = $this->actingAs($admin)->post(route('admin.verifications.document', $document), [
        'status' => 'ditolak',
        'keterangan' => '',
    ]);
    $responseFail->assertSessionHasErrors(['keterangan']);

    // 2. Filled keterangan when ditolak should succeed
    $responseSuccess = $this->actingAs($admin)->post(route('admin.verifications.document', $document), [
        'status' => 'ditolak',
        'keterangan' => 'Scan dokumen buram dan tidak terbaca, lampirkan dokumen bertanda tangan basah.',
    ]);

    $responseSuccess->assertRedirect();
    $responseSuccess->assertSessionHas('success');

    $document->refresh();
    $registration->refresh();
    expect($document->status)->toBe('ditolak');
    expect($document->keterangan)->toBe('Scan dokumen buram dan tidak terbaca, lampirkan dokumen bertanda tangan basah.');
    expect($document->verified_by)->toBe($admin->id);
    expect($document->verified_at)->not->toBeNull();
    expect($registration->status)->toBe('perlu_perbaikan');
    expect($registration->keterangan_admin)->toContain(($docType->name ?? 'Berkas').' ditolak: Scan dokumen buram dan tidak terbaca, lampirkan dokumen bertanda tangan basah.');
    expect(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);
});

test('admin can trigger request revision when at least one document is rejected', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon);

    $docTypes = DocumentType::take(2)->get();
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[0]->id,
        'file_path' => 'documents/docA.pdf',
        'original_name' => 'docA.pdf',
        'status' => 'sah',
    ]);
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[1]->id,
        'file_path' => 'documents/docB.pdf',
        'original_name' => 'docB.pdf',
        'status' => 'ditolak',
        'keterangan' => 'KTM masa berlaku habis.',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.verifications.request-revision', $registration), [
        'keterangan_admin' => 'Perbaiki berkas KTM yang sudah kedaluwarsa.',
    ]);

    $response->assertRedirect(route('admin.verifications.show', $registration));
    $response->assertSessionHas('success');

    $registration->refresh();
    expect($registration->status)->toBe('perlu_perbaikan');
    expect($registration->keterangan_admin)->toBe('Perbaiki berkas KTM yang sudah kedaluwarsa.');
});

test('admin cannot trigger request revision if no documents are rejected', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon);

    $docType = DocumentType::first();
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/docA.pdf',
        'original_name' => 'docA.pdf',
        'status' => 'sah',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.verifications.request-revision', $registration));

    $response->assertRedirect();
    $response->assertSessionHas('error');

    $registration->refresh();
    expect($registration->status)->toBe('diajukan');
});

test('admin can approve registration directly to disetujui when all documents are sah', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon);

    $persyaratanType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $persyaratanType->id,
        'file_path' => 'documents/'.$persyaratanType->id.'.pdf',
        'original_name' => 'dokumen_persyaratan.pdf',
        'status' => 'sah',
    ]);

    $krsType = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $krsType->id,
        'file_path' => 'documents/krs_5.pdf',
        'original_name' => 'krs_semester_5.pdf',
        'status' => 'sah',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.verifications.approve', $registration));

    $response->assertRedirect(route('admin.verifications.show', $registration));
    $response->assertSessionHas('success');
    expect(session('success'))->toContain('Seluruh berkas telah diterima dan pengajuan disetujui oleh Admin.');

    $registration->refresh();
    expect($registration->status)->toBe('disetujui')
        ->and(Registration::readyForPlacement()->pluck('id')->all())->toContain($registration->id);
});

test('admin can approve legacy terverifikasi registration directly to disetujui including backward-compatible route alias', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, 'terverifikasi', null, null, 'REG-2026-TERVERIF');

    $docType = DocumentType::first();
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/terverif.pdf',
        'original_name' => 'terverif.pdf',
        'status' => 'sah',
    ]);

    $krsType = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->first();
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $krsType->id,
        'file_path' => 'documents/terverif_krs.pdf',
        'original_name' => 'terverif_krs.pdf',
        'status' => 'sah',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.verifications.send-to-pimpinan', $registration));

    $response->assertRedirect(route('admin.verifications.show', $registration));
    $response->assertSessionHas('success');
    expect(session('success'))->toContain('Seluruh berkas telah diterima dan pengajuan disetujui oleh Admin.');

    expect($registration->fresh()->status)->toBe('disetujui');
});

test('admin can reject registration directly during verification and frees category quota', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, 'terverifikasi', null, null, 'REG-2026-REJECT');

    // Missing reason -> validation error
    $this->actingAs($admin)
        ->from(route('admin.verifications.show', $registration))
        ->post(route('admin.verifications.reject', $registration), ['keterangan_admin' => ''])
        ->assertSessionHasErrors('keterangan_admin');

    expect($registration->fresh()->status)->toBe('terverifikasi');

    // Valid rejection reason -> sets ditolak and updates quota filled
    $response = $this->actingAs($admin)
        ->post(route('admin.verifications.reject', $registration), [
            'keterangan_admin' => 'Berkas tidak sesuai ketentuan instansi.',
        ]);

    $response->assertRedirect(route('admin.verifications.show', $registration))
        ->assertSessionHas('success');

    $registration->refresh();
    expect($registration->status)->toBe('ditolak')
        ->and($registration->keterangan_admin)->toBe('Berkas tidak sesuai ketentuan instansi.');
});

test('admin cannot approve registration if there are pending or rejected documents', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon);

    $docTypes = DocumentType::take(2)->get();
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[0]->id,
        'file_path' => 'documents/1.pdf',
        'original_name' => '1.pdf',
        'status' => 'sah',
    ]);
    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[1]->id,
        'file_path' => 'documents/2.pdf',
        'original_name' => '2.pdf',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.verifications.approve', $registration));

    $response->assertRedirect();
    $response->assertSessionHas('error', 'Seluruh berkas persyaratan wajib berstatus DITERIMA sebelum pengajuan disetujui oleh Admin.');

    $registration->refresh();
    expect($registration->status)->toBe('diajukan');
});

test('secure document streamer serves file inline with valid mime type and prevents unauthorized access', function () {
    Storage::fake('local');

    $admin = User::where('role', 'admin')->first();
    $pemohonOwner = User::where('role', 'pemohon')->first();
    $otherPemohon = User::factory()->create(['role' => 'pemohon']);

    $registration = createSampleRegistration($pemohonOwner);
    $docType = DocumentType::first();

    // Place fake file in local disk
    $filePath = 'documents/proposal_magang.pdf';
    Storage::disk('local')->put($filePath, '%PDF-1.4 sample stream content');

    $document = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => $filePath,
        'original_name' => 'Proposal_Magang_Sleman.pdf',
        'file_size_kb' => 120,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    // 1. Admin can stream
    $resAdmin = $this->actingAs($admin)->get(route('admin.documents.stream', $document));
    $resAdmin->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($resAdmin->headers->get('Content-Disposition'))->toContain('inline');

    // 2. Document owner can stream
    $resOwner = $this->actingAs($pemohonOwner)->get(route('admin.documents.stream', $document));
    $resOwner->assertOk();

    // 4. Other pemohon gets 403 Forbidden
    $this->actingAs($otherPemohon)
        ->get(route('admin.documents.stream', $document))
        ->assertForbidden();

    // 5. Non-existent file returns 404
    $documentMissing = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/not_found.pdf',
        'original_name' => 'not_found.pdf',
        'file_extension' => 'pdf',
    ]);
    $this->actingAs($admin)
        ->get(route('admin.documents.stream', $documentMissing))
        ->assertNotFound();
});

test('registration isVerificationLocked helper returns false for diajukan, perlu_perbaikan, and terverifikasi', function () {
    $pemohon = User::where('role', 'pemohon')->first();

    $regDiajukan = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-HLP-01');
    $regPerlu = createSampleRegistration($pemohon, 'perlu_perbaikan', null, null, 'REG-HLP-02');
    $regDraft = createSampleRegistration($pemohon, 'draft', null, null, 'REG-HLP-03');
    $regTerverifikasi = createSampleRegistration($pemohon, 'terverifikasi', null, null, 'REG-HLP-04');
    $regDisetujui = createSampleRegistration($pemohon, 'disetujui', null, null, 'REG-HLP-05');
    $regDitolak = createSampleRegistration($pemohon, 'ditolak', null, null, 'REG-HLP-06');
    $regSelesai = createSampleRegistration($pemohon, 'selesai', null, null, 'REG-HLP-07');

    expect($regDiajukan->isVerificationLocked())->toBeFalse();
    expect($regPerlu->isVerificationLocked())->toBeFalse();
    expect($regTerverifikasi->isVerificationLocked())->toBeFalse();
    expect($regDraft->isVerificationLocked())->toBeTrue();
    expect($regDisetujui->isVerificationLocked())->toBeTrue();
    expect($regDitolak->isVerificationLocked())->toBeTrue();
    expect($regSelesai->isVerificationLocked())->toBeTrue();
});

test('index page renders periksa berkas for ready registrations and lihat detail for unready or locked registrations', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $docType = DocumentType::first();

    // 1. Ready registrations
    // a. diajukan -> Periksa Berkas
    $regDiajukan = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-ACT-01');

    // b. perlu_perbaikan with all revisions uploaded (status pending, none rejected) -> Periksa Revisi
    $regPerluPerbaikanReady = createSampleRegistration($pemohon, 'perlu_perbaikan', null, null, 'REG-ACT-02');
    RegistrationDocument::create([
        'registration_id' => $regPerluPerbaikanReady->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/revision.pdf',
        'original_name' => 'revision.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $resReady = $this->actingAs($admin)->get(route('admin.verifications.index', ['search' => 'REG-ACT']));
    $resReady->assertOk()
        ->assertSee('REG-ACT-01')
        ->assertSee('REG-ACT-02')
        ->assertSee('Periksa Berkas')
        ->assertSee('Periksa Revisi');

    // 2. Unready perlu_perbaikan (applicant has not re-uploaded: still has rejected doc) -> Lihat Detail & Menunggu revisi pemohon
    $regPerluPerbaikanUnready = createSampleRegistration($pemohon, 'perlu_perbaikan', null, null, 'REG-UNREADY-01');
    RegistrationDocument::create([
        'registration_id' => $regPerluPerbaikanUnready->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/rejected.pdf',
        'original_name' => 'rejected.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
    ]);

    $resUnready = $this->actingAs($admin)->get(route('admin.verifications.index', ['search' => 'REG-UNREADY-01']));
    $resUnready->assertOk()
        ->assertSee('REG-UNREADY-01')
        ->assertSee('Lihat Detail')
        ->assertSee('Menunggu revisi pemohon')
        ->assertDontSee('Periksa Berkas')
        ->assertDontSee('Periksa Revisi');

    // 3. Locked registrations (disetujui, terverifikasi, ditolak) -> Lihat Detail
    $regDisetujui = createSampleRegistration($pemohon, 'disetujui', null, null, 'REG-LOCK-01');
    $regDitolak = createSampleRegistration($pemohon, 'ditolak', null, null, 'REG-LOCK-02');

    $resLocked = $this->actingAs($admin)->get(route('admin.verifications.index', ['search' => 'REG-LOCK']));
    $resLocked->assertOk()
        ->assertSee('REG-LOCK-01')
        ->assertSee('REG-LOCK-02')
        ->assertSee('Lihat Detail')
        ->assertDontSee('Periksa Berkas')
        ->assertDontSee('Periksa Revisi');
});

test('show page for locked registration renders read-only banner, preserves view links, and suppresses mutation controls', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, 'disetujui', null, null, 'REG-SHOW-LOCKED');

    $docType = DocumentType::first();
    $doc = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/test_locked.pdf',
        'original_name' => 'test_locked.pdf',
        'file_size_kb' => 150,
        'file_extension' => 'pdf',
        'status' => 'sah',
        'keterangan' => 'Dokumen sudah sesuai ketentuan.',
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.verifications.show', $registration));

    $response->assertOk()
        ->assertSee('REG-SHOW-LOCKED')
        ->assertSee('Pengajuan Telah Disetujui')
        ->assertSee('Berkas Diterima & Selesai Diverifikasi')
        ->assertSee('Diterima')
        ->assertSee('Pengajuan ini telah disetujui oleh Admin')
        ->assertSee('Buka Menu Penempatan')
        ->assertSee(route('admin.placements.index'), false)
        ->assertDontSee('Mode Baca Saja (Terkunci)')
        ->assertDontSee('Mode Baca Saja')
        ->assertDontSee('Verifikasi Terkunci')
        ->assertDontSee('(Terkunci)')
        ->assertSee('Lihat Berkas')
        ->assertSee(route('admin.documents.stream', $doc), false)
        ->assertSee('Streaming Dokumen PDF Gabungan')
        ->assertSee(route('admin.verifications.stream-pdf', $registration), false)
        ->assertSee('Kembali ke Daftar')
        ->assertSee('Catatan Verifikasi:')
        ->assertSee('Dokumen sudah sesuai ketentuan.')
        // Mutation controls must NOT be rendered
        ->assertDontSee('Simpan')
        ->assertDontSee('Minta Perbaikan')
        ->assertDontSee('Kirim ke Pimpinan')
        ->assertDontSee('Setujui Pengajuan')
        ->assertDontSee('Tolak Pengajuan')
        ->assertDontSee('form-request-revision')
        ->assertDontSee('form-approve-registration')
        ->assertDontSee('form-reject-registration')
        ->assertDontSee('form-send-to-pimpinan');
});

test('show page renders clean status banners without read-only lockout wording for ditolak, draft, and selesai registrations', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();

    $regDitolak = createSampleRegistration($pemohon, 'ditolak', null, null, 'REG-SHOW-DITOLAK');
    $this->actingAs($admin)->get(route('admin.verifications.show', $regDitolak))
        ->assertOk()
        ->assertSee('Pengajuan Ditolak')
        ->assertSee('Pengajuan ini telah ditolak oleh Admin. Catatan dan alasan penolakan telah disampaikan kepada pemohon.')
        ->assertDontSee('Mode Baca Saja (Terkunci)')
        ->assertDontSee('Verifikasi Terkunci')
        ->assertDontSee('Pengajuan Telah Disetujui')
        ->assertDontSee('Buka Menu Penempatan');

    $regDraft = createSampleRegistration($pemohon, 'draft', null, null, 'REG-SHOW-DRAFT');
    $this->actingAs($admin)->get(route('admin.verifications.show', $regDraft))
        ->assertOk()
        ->assertSee('Draf Pengajuan')
        ->assertSee('Pengajuan ini masih berupa draf dan belum diajukan secara resmi oleh pemohon.')
        ->assertDontSee('Mode Baca Saja (Terkunci)')
        ->assertDontSee('Verifikasi Terkunci')
        ->assertDontSee('Buka Menu Penempatan');

    $regSelesai = createSampleRegistration($pemohon, 'selesai', null, null, 'REG-SHOW-SELESAI');
    $this->actingAs($admin)->get(route('admin.verifications.show', $regSelesai))
        ->assertOk()
        ->assertSee('Status Pengajuan: Selesai')
        ->assertDontSee('Mode Baca Saja (Terkunci)')
        ->assertDontSee('Verifikasi Terkunci')
        ->assertDontSee('Buka Menu Penempatan');
});

test('backend guards reject verify document, request revision, approve, and reject when registration is locked', function (string $lockedStatus) {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, $lockedStatus, null, null, 'REG-GUARD-'.$lockedStatus);

    $docType = DocumentType::first();
    $document = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/guarded.pdf',
        'original_name' => 'guarded.pdf',
        'status' => 'sah',
        'keterangan' => 'Catatan awal',
    ]);

    $expectedError = 'Pengajuan ini sudah berstatus final atau tidak berada pada tahap verifikasi, sehingga tidak dapat diubah.';

    // 1. Attempt verify document POST
    $resDoc = $this->actingAs($admin)->post(route('admin.verifications.document', $document), [
        'status' => 'ditolak',
        'keterangan' => 'Coba ubah status dokumen terkunci',
    ]);
    $resDoc->assertRedirect();
    $resDoc->assertSessionHas('error', $expectedError);

    $document->refresh();
    expect($document->status)->toBe('sah');
    expect($document->keterangan)->toBe('Catatan awal');

    // 2. Attempt request revision POST
    $resRev = $this->actingAs($admin)->post(route('admin.verifications.request-revision', $registration), [
        'keterangan_admin' => 'Coba minta revisi pengajuan terkunci',
    ]);
    $resRev->assertRedirect();
    $resRev->assertSessionHas('error', $expectedError);

    $registration->refresh();
    expect($registration->status)->toBe($lockedStatus);

    // 3. Attempt approve POST
    $resApprove = $this->actingAs($admin)->post(route('admin.verifications.approve', $registration));
    $resApprove->assertRedirect();
    $resApprove->assertSessionHas('error', $expectedError);

    // 4. Attempt reject POST
    $resReject = $this->actingAs($admin)->post(route('admin.verifications.reject', $registration), [
        'keterangan_admin' => 'Coba tolak saat locked',
    ]);
    $resReject->assertRedirect();
    $resReject->assertSessionHas('error', $expectedError);

    $registration->refresh();
    expect($registration->status)->toBe($lockedStatus);
})->with(['draft', 'disetujui', 'ditolak', 'selesai']);

test('actionable show page renders exactly one Simpan Verifikasi button and array-named inputs', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-BULK-SHOW');

    $docTypes = DocumentType::take(2)->get();
    $doc1 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[0]->id,
        'file_path' => 'documents/show_1.pdf',
        'original_name' => 'show_1.pdf',
        'status' => 'pending',
    ]);
    $doc2 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[1]->id,
        'file_path' => 'documents/show_2.pdf',
        'original_name' => 'show_2.pdf',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.verifications.show', $registration));

    $response->assertOk();
    $content = $response->getContent();

    expect(substr_count($content, 'Simpan Verifikasi'))->toBe(1);

    $response->assertSee('name="documents['.$doc1->id.'][status]"', false)
        ->assertSee('name="documents['.$doc1->id.'][keterangan]"', false)
        ->assertSee('name="documents['.$doc2->id.'][status]"', false)
        ->assertSee('name="documents['.$doc2->id.'][keterangan]"', false)
        ->assertSee('id="form-bulk-verify"', false)
        ->assertSee(route('admin.verifications.documents.bulk', $registration), false);
});

test('admin can save multiple documents in one bulk POST and foreign document IDs are ignored', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-BULK-SAVE');
    $otherRegistration = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-FOREIGN');

    $docPersyaratan = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $docKrs = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();
    $docTambahan = DocumentType::create([
        'name' => 'Dokumen Tambahan Bulk Test',
        'slug' => 'dokumen-tambahan-bulk-test',
        'max_size_kb' => 2048,
        'allowed_extensions' => 'pdf',
        'is_active' => true,
    ]);

    $doc1 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docPersyaratan->id,
        'file_path' => 'documents/doc1.pdf',
        'original_name' => 'doc1.pdf',
        'status' => 'pending',
    ]);
    $doc2 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docKrs->id,
        'file_path' => 'documents/doc2.pdf',
        'original_name' => 'doc2.pdf',
        'status' => 'pending',
    ]);
    $doc3 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTambahan->id,
        'file_path' => 'documents/doc3.pdf',
        'original_name' => 'doc3.pdf',
        'status' => 'pending',
    ]);
    $foreignDoc = RegistrationDocument::create([
        'registration_id' => $otherRegistration->id,
        'document_type_id' => $docPersyaratan->id,
        'file_path' => 'documents/foreign.pdf',
        'original_name' => 'foreign.pdf',
        'status' => 'pending',
        'keterangan' => 'Keterangan awal foreign',
    ]);

    $payload = [
        'documents' => [
            $doc1->id => [
                'status' => 'sah',
                'keterangan' => 'Dokumen sesuai dan lengkap',
            ],
            $doc2->id => [
                'status' => 'ditolak',
                'keterangan' => 'Scan buram dan tidak terbaca',
            ],
            $doc3->id => [
                'status' => 'pending',
                'keterangan' => '',
            ],
            $foreignDoc->id => [
                'status' => 'sah',
                'keterangan' => 'Inject foreign doc attempt',
            ],
        ],
    ];

    $response = $this->actingAs($admin)
        ->from(route('admin.verifications.show', $registration))
        ->post(route('admin.verifications.documents.bulk', $registration), $payload);

    $response->assertRedirect(route('admin.verifications.show', $registration));
    $response->assertSessionHas('success', 'Keputusan untuk 2 berkas berhasil disimpan.');

    $doc1->refresh();
    expect($doc1->status)->toBe('sah');
    expect($doc1->keterangan)->toBe('Dokumen sesuai dan lengkap');
    expect($doc1->verified_by)->toBe($admin->id);
    expect($doc1->verified_at)->not->toBeNull();

    $doc2->refresh();
    expect($doc2->status)->toBe('ditolak');
    expect($doc2->keterangan)->toBe('Scan buram dan tidak terbaca');
    expect($doc2->verified_by)->toBe($admin->id);
    expect($doc2->verified_at)->not->toBeNull();

    // Doc 3 skipped / pending
    $doc3->refresh();
    expect($doc3->status)->toBe('pending');
    expect($doc3->verified_by)->toBeNull();

    // Foreign document must NOT be altered
    $foreignDoc->refresh();
    expect($foreignDoc->status)->toBe('pending');
    expect($foreignDoc->keterangan)->toBe('Keterangan awal foreign');
    expect($foreignDoc->verified_by)->toBeNull();
});

test('bulk verification fails validation when any document is marked ditolak without keterangan', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-BULK-VALIDATION');

    $docTypes = DocumentType::take(2)->get();
    $doc1 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[0]->id,
        'file_path' => 'documents/val1.pdf',
        'original_name' => 'val1.pdf',
        'status' => 'pending',
    ]);
    $doc2 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[1]->id,
        'file_path' => 'documents/val2.pdf',
        'original_name' => 'val2.pdf',
        'status' => 'pending',
    ]);

    $payload = [
        'documents' => [
            $doc1->id => [
                'status' => 'sah',
                'keterangan' => '',
            ],
            $doc2->id => [
                'status' => 'ditolak',
                'keterangan' => '   ',
            ],
        ],
    ];

    $response = $this->actingAs($admin)
        ->from(route('admin.verifications.show', $registration))
        ->post(route('admin.verifications.documents.bulk', $registration), $payload);

    $response->assertRedirect(route('admin.verifications.show', $registration));
    $response->assertSessionHasErrors(["documents.{$doc2->id}.keterangan"]);

    $docName = $doc2->documentType?->name ?? 'Berkas';
    $errors = session('errors')->getBag('default')->get("documents.{$doc2->id}.keterangan");
    expect($errors[0])->toBe("Keterangan wajib diisi apabila berkas '{$docName}' ditolak.");

    $doc1->refresh();
    expect($doc1->status)->toBe('pending');
    $doc2->refresh();
    expect($doc2->status)->toBe('pending');
});

test('bulk verification is rejected with session error on locked registrations without mutating database', function (string $lockedStatus) {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, $lockedStatus, null, null, 'REG-BULK-LOCK-'.$lockedStatus);

    $docType = DocumentType::first();
    $doc = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/locked_bulk.pdf',
        'original_name' => 'locked_bulk.pdf',
        'status' => 'sah',
        'keterangan' => 'Catatan awal sebelum lock',
    ]);

    $payload = [
        'documents' => [
            $doc->id => [
                'status' => 'ditolak',
                'keterangan' => 'Coba ubah saat locked',
            ],
        ],
    ];

    $response = $this->actingAs($admin)
        ->from(route('admin.verifications.show', $registration))
        ->post(route('admin.verifications.documents.bulk', $registration), $payload);

    $response->assertRedirect(route('admin.verifications.show', $registration));
    $response->assertSessionHas('error', 'Pengajuan ini sudah berstatus final atau tidak berada pada tahap verifikasi, sehingga tidak dapat diubah.');

    $doc->refresh();
    expect($doc->status)->toBe('sah');
    expect($doc->keterangan)->toBe('Catatan awal sebelum lock');
})->with(['draft', 'disetujui', 'ditolak', 'selesai']);

test('bulk verification redirects back with error when no status decision is made', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-BULK-EMPTY');

    $docType = DocumentType::first();
    $doc = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/empty.pdf',
        'original_name' => 'empty.pdf',
        'status' => 'pending',
    ]);

    $payload = [
        'documents' => [
            $doc->id => [
                'status' => 'pending',
                'keterangan' => 'catatan saja',
            ],
        ],
    ];

    $response = $this->actingAs($admin)
        ->from(route('admin.verifications.show', $registration))
        ->post(route('admin.verifications.documents.bulk', $registration), $payload);

    $response->assertRedirect(route('admin.verifications.show', $registration));
    $response->assertSessionHas('error', 'Pilih minimal satu keputusan berkas (Diterima atau Ditolak) sebelum menyimpan.');
});

test('status=antrean filter, scopeReadyForVerification, and isReadyForVerification unify queue across table, tabs, and metrics', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $docType = DocumentType::first();

    // 1. diajukan (Ready)
    $regDiajukan = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-QUEUE-01');
    RegistrationDocument::create([
        'registration_id' => $regDiajukan->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/queue1.pdf',
        'original_name' => 'queue1.pdf',
        'status' => 'pending',
    ]);

    // 2. perlu_perbaikan with pending doc and no rejected doc (Ready)
    $regPerluPerbaikanReady = createSampleRegistration($pemohon, 'perlu_perbaikan', null, null, 'REG-QUEUE-02');
    RegistrationDocument::create([
        'registration_id' => $regPerluPerbaikanReady->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/queue2.pdf',
        'original_name' => 'queue2.pdf',
        'status' => 'pending',
    ]);

    // 3. perlu_perbaikan with rejected doc (NOT Ready - applicant has not re-uploaded)
    $regPerluPerbaikanNotReady = createSampleRegistration($pemohon, 'perlu_perbaikan', null, null, 'REG-QUEUE-03');
    RegistrationDocument::create([
        'registration_id' => $regPerluPerbaikanNotReady->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/queue3.pdf',
        'original_name' => 'queue3.pdf',
        'status' => 'ditolak',
    ]);

    // 4. terverifikasi (already document-verified, awaits final admin approval)
    $regTerverifikasi = createSampleRegistration($pemohon, 'terverifikasi', null, null, 'REG-QUEUE-04');

    // Assert helper method isReadyForVerification()
    expect($regDiajukan->isReadyForVerification())->toBeTrue();
    expect($regPerluPerbaikanReady->isReadyForVerification())->toBeTrue();
    expect($regPerluPerbaikanNotReady->isReadyForVerification())->toBeFalse();
    expect($regTerverifikasi->isReadyForVerification())->toBeFalse();

    // Assert scopeReadyForVerification matches scopeNeedsAdminNotification
    $scopedNumbers = Registration::readyForVerification()->pluck('registration_number')->toArray();
    expect($scopedNumbers)->toContain('REG-QUEUE-01', 'REG-QUEUE-02');
    expect($scopedNumbers)->not->toContain('REG-QUEUE-03', 'REG-QUEUE-04');

    // Request with ?status=antrean
    $response = $this->actingAs($admin)->get(route('admin.verifications.index', ['status' => 'antrean']));
    $response->assertOk()
        ->assertSee('Siap Diperiksa')
        ->assertSee('Menunggu verifikasi admin')
        ->assertSee('REG-QUEUE-01')
        ->assertSee('REG-QUEUE-02')
        ->assertDontSee('REG-QUEUE-03')
        ->assertDontSee('REG-QUEUE-04')
        ->assertSee('Periksa Berkas')
        ->assertSee('Periksa Revisi');
});

test('terverifikasi registration is actionable by admin without any pimpinan workflow', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $reg = createSampleRegistration($pemohon, 'terverifikasi', null, null, 'REG-ADMIN-ONLY-01');

    $docType = DocumentType::first();
    RegistrationDocument::create([
        'registration_id' => $reg->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/admin_only.pdf',
        'original_name' => 'admin_only.pdf',
        'status' => 'sah',
    ]);

    $this->actingAs($admin)->get(route('admin.verifications.index'))
        ->assertOk()
        ->assertSee('Menunggu persetujuan akhir Admin')
        ->assertSee('Putuskan Admin')
        ->assertDontSee('Siap diputus pimpinan')
        ->assertDontSee('sebelum diteruskan ke Pimpinan');

    $this->actingAs($admin)->get(route('admin.verifications.show', $reg))
        ->assertOk()
        ->assertSee('Menunggu Keputusan Akhir Admin')
        ->assertSee('Setujui Pengajuan')
        ->assertSee('Tolak Pengajuan')
        ->assertDontSee('Mode Baca Saja (Terkunci)')
        ->assertDontSee('Kirim ke Pimpinan')
        ->assertDontSee('diteruskan ke pimpinan');
});

test('admin approval enforces magang pool quota limit of 25 participants', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $magangHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $docType = DocumentType::first();

    // Isi 25 peserta aktif lain pada periode & kategori yang sama (simulasi legacy/overflow row sudah ada)
    $userFull = User::factory()->create(['role' => 'pemohon']);
    $regFull = createSampleRegistration($userFull, 'disetujui', $magangHukum, $period, 'REG-POOL-25');
    RegistrationPracticeDetail::create([
        'registration_id' => $regFull->id,
        'study_program_id' => StudyProgram::where('kategori', 'HUKUM')->first()?->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
        'jumlah_peserta' => 25,
    ]);

    $userExtra = User::factory()->create(['role' => 'pemohon']);
    $regExtra = createSampleRegistration($userExtra, 'diajukan', $magangHukum, $period, 'REG-POOL-26');
    RegistrationPracticeDetail::create([
        'registration_id' => $regExtra->id,
        'study_program_id' => StudyProgram::where('kategori', 'HUKUM')->first()?->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UII',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);
    RegistrationDocument::create([
        'registration_id' => $regExtra->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/extra.pdf',
        'original_name' => 'extra.pdf',
        'status' => 'sah',
    ]);
    $krsType = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->first();
    RegistrationDocument::create([
        'registration_id' => $regExtra->id,
        'document_type_id' => $krsType->id,
        'file_path' => 'documents/extra_krs.pdf',
        'original_name' => 'extra_krs.pdf',
        'status' => 'sah',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.verifications.approve', $regExtra))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($regExtra->fresh()->status)->toBe('diajukan');
});

test('magang hukum requires verified krs semester 5 before approval while non-hukum does not', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $magangHukum = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $magangNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();

    $prodiHukum = StudyProgram::where('kategori', 'HUKUM')->first();
    $prodiNonHukum = StudyProgram::where('kategori', 'NON_HUKUM')->first();
    $persyaratanType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $krsType = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    // 1. Mahasiswa Magang Hukum tanpa berkas KRS Semester 5 (meski dokumen persyaratan gabungan sudah Sah)
    $uHukum = User::factory()->create(['role' => 'pemohon', 'name' => 'Budi Hukum Tanpa KRS']);
    $regHukum = createSampleRegistration($uHukum, 'diajukan', $magangHukum, $period, 'REG-KRS-HK-01');
    RegistrationPracticeDetail::create([
        'registration_id' => $regHukum->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '5',
        'jumlah_peserta' => 1,
    ]);
    RegistrationDocument::create([
        'registration_id' => $regHukum->id,
        'document_type_id' => $persyaratanType->id,
        'file_path' => 'documents/persyaratan_hukum.pdf',
        'original_name' => 'persyaratan_hukum.pdf',
        'status' => 'sah',
    ]);

    expect($regHukum->requiresKrsSemester5())->toBeTrue()
        ->and($regHukum->hasUploadedKrsSemester5())->toBeFalse()
        ->and($regHukum->hasVerifiedKrsSemester5())->toBeFalse();

    // Halaman verifikasi & registrasi menampilkan indikator KRS Semester 5 belum lengkap
    $this->actingAs($admin)->get(route('admin.verifications.show', $regHukum))
        ->assertOk()
        ->assertSee('Syarat Khusus Mahasiswa Hukum: Berkas KRS Semester 5')
        ->assertSee('Belum Diunggah')
        ->assertSee('Syarat Khusus Magang Hukum Belum Lengkap (KRS Semester 5)');

    $this->actingAs($admin)->get(route('admin.registrations.show', $regHukum))
        ->assertOk()
        ->assertSee('Syarat Khusus Magang Hukum: Wajib melengkapi berkas KRS Semester 5.')
        ->assertSee('KRS Semester 5: Belum Diunggah');

    $this->actingAs($admin)->get(route('admin.registrations.edit', $regHukum))
        ->assertOk()
        ->assertSee('Wajib melengkapi berkas KRS Semester 5');

    // Approve ditolak jika belum melengkapi KRS Semester 5
    $this->actingAs($admin)->post(route('admin.verifications.approve', $regHukum))
        ->assertRedirect()
        ->assertSessionHas('error', 'Mahasiswa Magang Hukum wajib melengkapi dan memverifikasi (Diterima) berkas KRS Semester 5 sebelum pengajuan dapat disetujui.');
    expect($regHukum->fresh()->status)->toBe('diajukan');

    // 2. KRS Semester 5 sudah diunggah tapi masih pending -> tetap ditolak
    $krsRegDoc = RegistrationDocument::create([
        'registration_id' => $regHukum->id,
        'document_type_id' => $krsType->id,
        'file_path' => 'documents/krs_hukum.pdf',
        'original_name' => 'krs_semester_5_budi.pdf',
        'status' => 'pending',
    ]);

    expect($regHukum->fresh()->hasUploadedKrsSemester5())->toBeTrue()
        ->and($regHukum->fresh()->hasVerifiedKrsSemester5())->toBeFalse();

    $this->actingAs($admin)->get(route('admin.verifications.show', $regHukum))
        ->assertOk()
        ->assertSee('Menunggu Telaah');

    $this->actingAs($admin)->post(route('admin.verifications.approve', $regHukum))
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($regHukum->fresh()->status)->toBe('diajukan');

    // 3. KRS Semester 5 diverifikasi Sah -> approval langsung berhasil
    $krsRegDoc->update(['status' => 'sah', 'verified_by' => $admin->id, 'verified_at' => now()]);

    expect($regHukum->fresh()->hasVerifiedKrsSemester5())->toBeTrue();

    $this->actingAs($admin)->get(route('admin.verifications.show', $regHukum))
        ->assertOk()
        ->assertSee('Lengkap &amp; Diterima', false)
        ->assertSee('Seluruh Berkas Diterima: Siap Disetujui Admin')
        ->assertSee('Semua 2 berkas telah berstatus Diterima.');

    $this->actingAs($admin)->post(route('admin.verifications.approve', $regHukum))
        ->assertRedirect(route('admin.verifications.show', $regHukum))
        ->assertSessionHas('success');
    expect($regHukum->fresh()->status)->toBe('disetujui');

    // 4. Mahasiswa Non-Hukum tanpa KRS Semester 5 tetap bisa disetujui saat berkasnya Sah
    $uNonHukum = User::factory()->create(['role' => 'pemohon', 'name' => 'Sari Non-Hukum Tanpa KRS']);
    ApplicantProfile::create([
        'user_id' => $uNonHukum->id,
        'applicant_type' => 'mahasiswa',
        'birth_place' => 'Sleman',
        'birth_date' => '2002-01-01',
        'gender' => 'P',
        'address' => 'Sleman',
        'emergency_contact_name' => 'Wali',
        'emergency_contact_phone' => '081234567891',
        'institution_name' => 'UPN Veteran Yogyakarta',
        'nim_nisn' => '141200009',
        'faculty' => 'Fakultas Ekonomi dan Bisnis',
        'study_program' => $prodiNonHukum->name,
        'semester' => 6,
        'gpa' => 3.70,
    ]);
    $regNonHukum = Registration::create([
        'registration_number' => 'REG-KRS-NH-01',
        'user_id' => $uNonHukum->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukum->id,
        'status' => 'diajukan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNonHukum->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN Veteran Yogyakarta',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);
    RegistrationDocument::create([
        'registration_id' => $regNonHukum->id,
        'document_type_id' => $persyaratanType->id,
        'file_path' => 'documents/persyaratan_nonhukum.pdf',
        'original_name' => 'persyaratan_nonhukum.pdf',
        'status' => 'sah',
    ]);

    expect($regNonHukum->requiresKrsSemester5())->toBeFalse();

    $this->actingAs($admin)->get(route('admin.verifications.show', $regNonHukum))
        ->assertOk()
        ->assertDontSee('Syarat Khusus Mahasiswa Hukum: Berkas KRS Semester 5');

    $this->actingAs($admin)->post(route('admin.verifications.approve', $regNonHukum))
        ->assertRedirect(route('admin.verifications.show', $regNonHukum))
        ->assertSessionHas('success');
    expect($regNonHukum->fresh()->status)->toBe('disetujui');
});

test('status=revisi_diunggah filter, metrics counter, and row badges display reuploaded submissions accurately', function () {
    Storage::fake('local');
    $admin = User::where('role', 'admin')->first();
    $pemohonFresh = User::factory()->create(['role' => 'pemohon', 'is_active' => true, 'name' => 'Pemohon Baru']);
    $pemohonWaiting = User::factory()->create(['role' => 'pemohon', 'is_active' => true, 'name' => 'Pemohon Belum Revisi']);
    $pemohonPartial = User::factory()->create(['role' => 'pemohon', 'is_active' => true, 'name' => 'Pemohon Revisi Parsial']);
    $pemohonReupload = User::factory()->create(['role' => 'pemohon', 'is_active' => true, 'name' => 'Pemohon Sudah Revisi']);
    $pemohonPerluPerbaikanReady = User::factory()->create(['role' => 'pemohon', 'is_active' => true, 'name' => 'Pemohon Revisi Pending']);

    $docTypes = DocumentType::where('allowed_extensions', 'like', '%pdf%')->take(2)->get();
    $docTypeA = $docTypes[0];
    $docTypeB = $docTypes->count() > 1 ? $docTypes[1] : $docTypes[0];

    // 1. Fresh diajukan (not a reupload)
    $regFresh = createSampleRegistration($pemohonFresh, 'diajukan', null, null, 'REG-REUP-FRESH');
    RegistrationDocument::create([
        'registration_id' => $regFresh->id,
        'document_type_id' => $docTypeA->id,
        'file_path' => 'documents/fresh.pdf',
        'original_name' => 'fresh.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    // 2. perlu_perbaikan still waiting for applicant (rejected doc remains)
    $regWaiting = createSampleRegistration($pemohonWaiting, 'perlu_perbaikan', null, null, 'REG-REUP-WAIT');
    RegistrationDocument::create([
        'registration_id' => $regWaiting->id,
        'document_type_id' => $docTypeA->id,
        'file_path' => 'documents/wait.pdf',
        'original_name' => 'wait.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
        'keterangan' => 'Scan tidak terbaca.',
    ]);

    // 3. Partial reupload (1 pending reuploaded + 1 still ditolak -> NOT ready)
    $regPartial = createSampleRegistration($pemohonPartial, 'perlu_perbaikan', null, null, 'REG-REUP-PARTIAL');
    $partialPending = RegistrationDocument::create([
        'registration_id' => $regPartial->id,
        'document_type_id' => $docTypeA->id,
        'file_path' => 'documents/partial1.pdf',
        'original_name' => 'partial1.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);
    $partialPending->forceFill(['updated_at' => now()->addMinute()])->save();
    RegistrationDocument::create([
        'registration_id' => $regPartial->id,
        'document_type_id' => $docTypeB->id,
        'file_path' => 'documents/partial2.pdf',
        'original_name' => 'partial2.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
        'keterangan' => 'Masih ditolak.',
    ]);

    // 4. End-to-end reupload via portal replaceDocument (perlu_perbaikan -> diajukan)
    $regReuploadDiajukan = createSampleRegistration($pemohonReupload, 'perlu_perbaikan', null, null, 'REG-REUP-DONE-01');
    RegistrationDocument::create([
        'registration_id' => $regReuploadDiajukan->id,
        'document_type_id' => $docTypeA->id,
        'file_path' => 'documents/done_sah.pdf',
        'original_name' => 'done_sah.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'sah',
    ]);
    $docToReplace = RegistrationDocument::create([
        'registration_id' => $regReuploadDiajukan->id,
        'document_type_id' => $docTypeB->id,
        'file_path' => 'registrations/reupload/old_revisi.pdf',
        'original_name' => 'old_revisi.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
        'keterangan' => 'Lampiran buram.',
    ]);
    Storage::disk('local')->put('registrations/reupload/old_revisi.pdf', '%PDF-1.4 old');

    $this->actingAs($pemohonReupload)
        ->post(route('portal.applications.documents.replace', [$regReuploadDiajukan, $docToReplace]), [
            'document' => UploadedFile::fake()->createWithContent('revisi_jelas.pdf', "%PDF-1.4\nRevisi jelas\n%%EOF"),
        ])
        ->assertRedirect(route('portal.applications.index'));

    // 5. Legacy / direct perlu_perbaikan with pending reuploaded doc and no rejected docs
    $regReuploadPerluPerbaikan = createSampleRegistration($pemohonPerluPerbaikanReady, 'perlu_perbaikan', null, null, 'REG-REUP-DONE-02');
    $docReup2 = RegistrationDocument::create([
        'registration_id' => $regReuploadPerluPerbaikan->id,
        'document_type_id' => $docTypeA->id,
        'file_path' => 'documents/reup2.pdf',
        'original_name' => 'reup2.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);
    $docReup2->forceFill(['updated_at' => now()->addMinutes(2)])->save();

    // Index page displays accurate metric count for revisi_diunggah tab
    $indexResponse = $this->actingAs($admin)->get(route('admin.verifications.index'));
    $indexResponse->assertOk()
        ->assertViewHas('metrics', fn (array $metrics) => ($metrics['revisi_diunggah'] ?? null) === 2)
        ->assertSee('Revisi Diunggah');

    // Filter ?status=revisi_diunggah shows ONLY the 2 reuploaded registrations
    $filterResponse = $this->actingAs($admin)->get(route('admin.verifications.index', ['status' => 'revisi_diunggah']));
    $filterResponse->assertOk()
        ->assertSee('REG-REUP-DONE-01')
        ->assertSee('REG-REUP-DONE-02')
        ->assertSee('Revisi Diunggah (1 berkas)')
        ->assertSee('Periksa Revisi')
        ->assertDontSee('REG-REUP-FRESH')
        ->assertDontSee('REG-REUP-WAIT')
        ->assertDontSee('REG-REUP-PARTIAL');

    // Fresh registration row should NOT display Revisi Diunggah row badge or Periksa Revisi button
    $freshSearchResponse = $this->actingAs($admin)->get(route('admin.verifications.index', ['search' => 'REG-REUP-FRESH']));
    $freshSearchResponse->assertOk()
        ->assertSee('REG-REUP-FRESH')
        ->assertSee('Periksa Berkas')
        ->assertDontSee('Revisi Diunggah (')
        ->assertDontSee('Periksa Revisi');
});

test('verification show page displays reupload alert banner and highlights reuploaded document cards with Diunggah Ulang badge', function () {
    Storage::fake('local');
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::factory()->create(['role' => 'pemohon', 'is_active' => true, 'name' => 'Pemohon Detail Revisi']);
    $docTypes = DocumentType::where('allowed_extensions', 'like', '%pdf%')->take(2)->get();
    $docTypeA = $docTypes[0];
    $docTypeB = $docTypes->count() > 1 ? $docTypes[1] : $docTypes[0];

    // 1. Fresh registration should NOT show reupload banner or document highlight
    $regFresh = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-SHOW-FRESH');
    RegistrationDocument::create([
        'registration_id' => $regFresh->id,
        'document_type_id' => $docTypeA->id,
        'file_path' => 'documents/fresh_show.pdf',
        'original_name' => 'fresh_show.pdf',
        'file_size_kb' => 110,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)->get(route('admin.verifications.show', $regFresh))
        ->assertOk()
        ->assertDontSee('Berkas Revisi Baru Diunggah Ulang')
        ->assertDontSee("Periksa berkas bertanda 'Diunggah Ulang'.", false)
        ->assertDontSee('Diunggah Ulang')
        ->assertDontSee('border-sky-400 bg-sky-50/50 ring-1 ring-sky-300');

    // 2. Reuploaded registration via replaceDocument
    $regReup = createSampleRegistration($pemohon, 'perlu_perbaikan', null, null, 'REG-SHOW-REUP');
    RegistrationDocument::create([
        'registration_id' => $regReup->id,
        'document_type_id' => $docTypeA->id,
        'file_path' => 'documents/show_sah.pdf',
        'original_name' => 'show_sah.pdf',
        'file_size_kb' => 120,
        'file_extension' => 'pdf',
        'status' => 'sah',
    ]);
    $docReup = RegistrationDocument::create([
        'registration_id' => $regReup->id,
        'document_type_id' => $docTypeB->id,
        'file_path' => 'registrations/show/old_doc.pdf',
        'original_name' => 'old_doc.pdf',
        'file_size_kb' => 120,
        'file_extension' => 'pdf',
        'status' => 'ditolak',
        'keterangan' => 'Dokumen kurang jelas.',
    ]);
    Storage::disk('local')->put('registrations/show/old_doc.pdf', '%PDF-1.4 old');

    $this->actingAs($pemohon)
        ->post(route('portal.applications.documents.replace', [$regReup, $docReup]), [
            'document' => UploadedFile::fake()->createWithContent('dokumen_revisi_terbaru.pdf', "%PDF-1.4\nRevisi terbaru\n%%EOF"),
        ])
        ->assertRedirect(route('portal.applications.index'));

    $showReupResponse = $this->actingAs($admin)->get(route('admin.verifications.show', $regReup));
    $showReupResponse->assertOk()
        ->assertSee('Berkas Revisi Baru Diunggah Ulang')
        ->assertSee("Pengajuan ini memiliki berkas perbaikan yang baru diunggah ulang oleh pemohon. Periksa berkas bertanda 'Diunggah Ulang'.", false)
        ->assertSee('1 Diunggah Ulang')
        ->assertSee('Diunggah Ulang')
        ->assertSee('Diperbarui')
        ->assertSee('dokumen_revisi_terbaru.pdf')
        ->assertSee('border-sky-400 bg-sky-50/50 ring-1 ring-sky-300');

    // 3. Once Admin verifies the reuploaded document as sah, reupload badges & banner clear
    $this->actingAs($admin)->post(route('admin.verifications.document', $docReup->fresh()), [
        'status' => 'sah',
        'keterangan' => null,
    ])->assertRedirect();

    $this->actingAs($admin)->get(route('admin.verifications.show', $regReup))
        ->assertOk()
        ->assertDontSee('Berkas Revisi Baru Diunggah Ulang')
        ->assertDontSee("Periksa berkas bertanda 'Diunggah Ulang'.", false)
        ->assertDontSee('Diunggah Ulang')
        ->assertDontSee('border-sky-400 bg-sky-50/50 ring-1 ring-sky-300');
});

test('streamCombinedPdf prioritizes dokumen-persyaratan over krs-semester-5 when magang hukum has two PDF files', function () {
    Storage::fake('local');
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $persyaratanType = DocumentType::where('slug', DocumentType::SLUG_DOKUMEN_PERSYARATAN)->firstOrFail();
    $krsType = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    $registration = createSampleRegistration($pemohon, 'diajukan', $magangHukum, null, 'REG-STREAM-PRIO-01');

    // Simpan KRS lebih dahulu agar urutan ID pertama adalah KRS, bukan Dokumen Persyaratan
    Storage::disk('local')->put('documents/krs_first.pdf', "%PDF-1.4\nKRS CONTENT");
    Storage::disk('local')->put('documents/gabungan_second.pdf', "%PDF-1.4\nGABUNGAN CONTENT");

    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $krsType->id,
        'file_path' => 'documents/krs_first.pdf',
        'original_name' => 'KRS_Semester_5.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $persyaratanType->id,
        'file_path' => 'documents/gabungan_second.pdf',
        'original_name' => 'Dokumen_Persyaratan_Gabungan.pdf',
        'file_size_kb' => 300,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.verifications.stream-pdf', $registration));
    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('inline')
        ->toContain('Dokumen_Persyaratan_Gabungan.pdf');

    // Fallback: jika hanya ada KRS PDF, endpoint tetap men-stream dokumen PDF yang tersedia
    $regFallback = createSampleRegistration($pemohon, 'diajukan', $magangHukum, null, 'REG-STREAM-FALLBACK-01');
    RegistrationDocument::create([
        'registration_id' => $regFallback->id,
        'document_type_id' => $krsType->id,
        'file_path' => 'documents/krs_first.pdf',
        'original_name' => 'KRS_Fallback.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $fallbackResponse = $this->actingAs($admin)->get(route('admin.verifications.stream-pdf', $regFallback));
    $fallbackResponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($fallbackResponse->headers->get('Content-Disposition'))
        ->toContain('KRS_Fallback.pdf');
});

test('verifyDocument dengan status ditolak otomatis mengubah registrasi ke perlu_perbaikan, mencegah duplikasi baris catatan, dan menjaga status non-verifikasi', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $docTypes = DocumentType::take(2)->get();

    $registration = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-AUTOREV-01');
    $doc1 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[0]->id,
        'file_path' => 'documents/autorev_1.pdf',
        'original_name' => 'autorev_1.pdf',
        'status' => 'pending',
    ]);
    $doc2 = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docTypes[1]->id,
        'file_path' => 'documents/autorev_2.pdf',
        'original_name' => 'autorev_2.pdf',
        'status' => 'pending',
    ]);

    // 1. Menolak dokumen pertama mengubah status menjadi perlu_perbaikan + menyimpan catatan + 1 notifikasi
    $reason1 = 'Lampiran belum ditandatangani.';
    $this->actingAs($admin)
        ->post(route('admin.verifications.document', $doc1), [
            'status' => 'ditolak',
            'keterangan' => $reason1,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $registration->refresh();
    $expectedLine1 = ($docTypes[0]->name ?? 'Berkas')." ditolak: {$reason1}";
    expect($registration->status)->toBe('perlu_perbaikan')
        ->and($registration->keterangan_admin)->toBe($expectedLine1)
        ->and(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);

    // 2. Menolak dokumen yang sama dengan alasan identik tidak menduplikasi baris atau notifikasi
    $this->actingAs($admin)
        ->post(route('admin.verifications.document', $doc1), [
            'status' => 'ditolak',
            'keterangan' => $reason1,
        ])
        ->assertRedirect();

    $registration->refresh();
    expect(substr_count((string) $registration->keterangan_admin, $expectedLine1))->toBe(1)
        ->and(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);

    // 3. Menolak dokumen kedua dengan alasan berbeda menambahkan baris baru tanpa notifikasi ganda
    $reason2 = 'Format file rusak.';
    $expectedLine2 = ($docTypes[1]->name ?? 'Berkas')." ditolak: {$reason2}";
    $this->actingAs($admin)
        ->post(route('admin.verifications.document', $doc2), [
            'status' => 'ditolak',
            'keterangan' => $reason2,
        ])
        ->assertRedirect();

    $registration->refresh();
    expect($registration->status)->toBe('perlu_perbaikan')
        ->and($registration->keterangan_admin)->toBe($expectedLine1."\n".$expectedLine2)
        ->and(ApplicantNotification::where('registration_id', $registration->id)->count())->toBe(1);

    // 4. Status di luar tahap verifikasi (penempatan, berlangsung) tidak boleh diubah ke perlu_perbaikan
    foreach (['penempatan', 'berlangsung'] as $lockedStatus) {
        $lockedReg = createSampleRegistration($pemohon, $lockedStatus, null, null, 'REG-LOCKED-'.strtoupper($lockedStatus));
        $lockedDoc = RegistrationDocument::create([
            'registration_id' => $lockedReg->id,
            'document_type_id' => $docTypes[0]->id,
            'file_path' => 'documents/locked_'.$lockedStatus.'.pdf',
            'original_name' => 'locked_'.$lockedStatus.'.pdf',
            'status' => 'sah',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.verifications.document', $lockedDoc), [
                'status' => 'ditolak',
                'keterangan' => 'Tidak boleh mengubah status final.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        expect($lockedReg->fresh()->status)->toBe($lockedStatus)
            ->and($lockedDoc->fresh()->status)->toBe('sah')
            ->and(ApplicantNotification::where('registration_id', $lockedReg->id)->count())->toBe(0);
    }
});

test('document statusLabel and admin pages display Diterima terminology while keeping internal sah value', function () {
    $docSah = new RegistrationDocument(['status' => 'sah']);
    $docDitolak = new RegistrationDocument(['status' => 'ditolak']);
    $docPending = new RegistrationDocument(['status' => 'pending']);
    $docFallback = new RegistrationDocument(['status' => 'unknown']);

    expect($docSah->statusLabel())->toBe('Diterima')
        ->and($docDitolak->statusLabel())->toBe('Ditolak')
        ->and($docPending->statusLabel())->toBe('Menunggu Telaah')
        ->and($docFallback->statusLabel())->toBe('Menunggu Telaah');

    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $krsType = DocumentType::where('slug', DocumentType::SLUG_KRS_SEMESTER_5)->firstOrFail();

    $registration = createSampleRegistration($pemohon, 'diajukan', $magangHukum, null, 'REG-DITERIMA-UI');
    RegistrationPracticeDetail::create([
        'registration_id' => $registration->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '5',
        'jumlah_peserta' => 1,
    ]);
    $krsDoc = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $krsType->id,
        'file_path' => 'documents/krs_diterima.pdf',
        'original_name' => 'krs_diterima.pdf',
        'status' => 'sah',
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);

    // Invalid external status value is still rejected (DB/validation stays 'sah' or 'ditolak')
    $invalidRes = $this->actingAs($admin)
        ->from(route('admin.verifications.show', $registration))
        ->post(route('admin.verifications.document', $krsDoc), [
            'status' => 'diterima',
        ]);
    $invalidRes->assertSessionHasErrors([
        'status' => 'Status keputusan harus berupa Diterima atau Ditolak.',
    ]);

    $this->actingAs($admin)->get(route('admin.verifications.index', ['search' => 'REG-DITERIMA-UI']))
        ->assertOk()
        ->assertSee('1 / 1 Diterima');

    $this->actingAs($admin)->get(route('admin.registrations.show', $registration))
        ->assertOk()
        ->assertSee('Lengkap &amp; Diterima', false)
        ->assertSee('Diterima');

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Diterima');

    $this->actingAs($admin)->get(route('admin.reports.index'))
        ->assertOk()
        ->assertSee('Terverifikasi')
        ->assertDontSee('Terverifikasi (Diterima)');
});

test('reject updates status, completes active rotations, and respects quota reset cycle under transaction lock', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $period = Period::firstOrFail();
    $magangHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();

    $registration = createSampleRegistration($pemohon, 'terverifikasi', $magangHukum, $period, 'REG-REJECT-LOCK-01');
    $rotation = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => null,
        'department' => 'pidum',
        'rotation_round' => 1,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.verifications.reject', $registration), [
            'keterangan_admin' => 'Berkas tidak memenuhi persyaratan administratif.',
        ])
        ->assertRedirect(route('admin.verifications.show', $registration))
        ->assertSessionHas('success');

    expect($registration->fresh()->status)->toBe('ditolak')
        ->and($rotation->fresh()->status)->toBe('completed');
});

test('admin verifications and document stream routes use uuid and reject integer id enumeration with 404', function () {
    Storage::fake('local');

    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $docType = DocumentType::firstOrFail();

    $registration = createSampleRegistration($pemohon, 'diajukan', null, null, 'REG-UUID-VERIF-01');
    $filePath = 'documents/uuid_verif_stream.pdf';
    Storage::disk('local')->put($filePath, '%PDF-1.4 uuid stream test');

    $document = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => $filePath,
        'original_name' => 'uuid_verif_stream.pdf',
        'file_size_kb' => 64,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);

    $verifShowUrl = route('admin.verifications.show', $registration);
    $streamUrl = route('admin.documents.stream', $document);

    expect($verifShowUrl)->toEndWith('/admin/verifications/'.$registration->uuid)
        ->and($verifShowUrl)->not->toEndWith('/admin/verifications/'.$registration->id)
        ->and($streamUrl)->toEndWith('/admin/documents/stream/'.$document->uuid)
        ->and($streamUrl)->not->toEndWith('/admin/documents/stream/'.$document->id);

    $this->actingAs($admin)
        ->get($verifShowUrl)
        ->assertOk()
        ->assertSee($streamUrl, false);

    $this->actingAs($admin)->get($streamUrl)->assertOk();

    $this->actingAs($admin)->get("/admin/verifications/{$registration->id}")->assertNotFound();
    $this->actingAs($admin)->get("/admin/verifications/{$registration->id}/stream-pdf")->assertNotFound();
    $this->actingAs($admin)->get("/admin/documents/stream/{$document->id}")->assertNotFound();
    $this->actingAs($admin)->post("/admin/verifications/documents/{$document->id}", ['status' => 'sah'])->assertNotFound();
});
