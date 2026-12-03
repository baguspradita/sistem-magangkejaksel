<?php

use App\Models\ApplicantNotification;
use App\Models\ApplicantProfile;
use App\Models\Department;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\RotationPickerService;
use Database\Seeders\JaksaMentorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function createApprovedRegistration(User $user, string $regNumber = 'REG-2026-9001'): Registration
{
    $period = Period::first();
    $category = SubmissionCategory::first();

    ApplicantProfile::firstOrCreate(
        ['user_id' => $user->id],
        [
            'applicant_type' => 'mahasiswa',
            'birth_place' => 'Sleman',
            'birth_date' => '2001-05-10',
            'gender' => 'L',
            'address' => 'Jl. Kaliurang KM 5, Sleman',
            'emergency_contact_name' => 'Keluarga Mahasiswa',
            'emergency_contact_phone' => '081234567890',
            'institution_name' => 'Universitas Gadjah Mada',
            'nim_nisn' => '21/123456/HK/0001',
            'faculty' => 'Fakultas Hukum',
            'study_program' => 'Ilmu Hukum',
            'current_semester' => 6,
            'gpa' => 3.80,
        ]
    );

    return Registration::create([
        'registration_number' => $regNumber,
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
}

test('guest is redirected to login when accessing placements or jaksa mentors', function () {
    $this->get(route('admin.placements.index'))->assertRedirect('/login');
    $this->get(route('admin.jaksa-mentors.index'))->assertRedirect('/login');
});

test('non-admin role such as pemohon cannot access placements', function () {
    $pemohon = User::where('role', 'pemohon')->first();

    $this->actingAs($pemohon)
        ->get(route('admin.placements.index'))
        ->assertForbidden();

    $this->actingAs($pemohon)
        ->get(route('admin.jaksa-mentors.index'))
        ->assertForbidden();
});

test('admin can access placements index with 200 ok and see components', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createApprovedRegistration($pemohon);

    $this->actingAs($admin)
        ->get(route('admin.placements.index'))
        ->assertOk()
        ->assertSee('Penempatan & Rotasi Jaksa Pembimbing', false)
        ->assertSee('Jalankan Random Picker')
        ->assertSee('Siap Ditempatkan')
        ->assertSee('Rotasi Aktif Saat Ini')
        ->assertSee('Ringkasan Kapasitas Bimbingan Jaksa')
        ->assertDontSee('Rata-rata Beban')
        ->assertDontSee('Tukar Jaksa')
        ->assertDontSee('Tempatkan Manual')
        ->assertSee('Penempatan Manual')
        ->assertSee('dialog-manual-placement', false)
        ->assertSee('data-is-hukum="1"', false)
        ->assertSee($registration->registration_number);
});

test('active rotations table displays Selesai action button but does not render Tukar Jaksa button', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();
    $registration = createApprovedRegistration($pemohon);
    $jaksa = JaksaMentor::where('is_active', true)->first();

    PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksa->id,
        'rotation_round' => 1,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);
    $registration->update(['status' => 'penempatan']);

    $this->actingAs($admin)
        ->get(route('admin.placements.index'))
        ->assertOk()
        ->assertSee('Selesai')
        ->assertDontSee('Tukar Jaksa');
});

test('algorithm respects No-Repeat Rule: student is never assigned to previously assigned jaksa', function () {
    // Sisakan 2 Jaksa aktif dengan kapasitas
    JaksaMentor::query()->delete();

    $jaksaA = JaksaMentor::create([
        'nip' => '198001012005011001',
        'name' => 'Jaksa A, S.H.',
        'department' => 'pidum',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    $jaksaB = JaksaMentor::create([
        'nip' => '198001012005011002',
        'name' => 'Jaksa B, S.H.',
        'department' => 'pidsus',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    $student = User::where('role', 'pemohon')->first();
    $registration = createApprovedRegistration($student, 'REG-2026-TEST-NOREPEAT');

    // Catat rotasi Ronde 1 dengan Jaksa A (telah selesai)
    PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksaA->id,
        'rotation_round' => 1,
        'start_date' => now()->subDays(14)->toDateString(),
        'end_date' => now()->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'random',
    ]);

    $service = new RotationPickerService;
    $result = $service->assignRotations(collect([$registration]));

    expect($result['assigned'])->toBe(1);
    expect($result['unassigned'])->toBe(0);

    // Ambil rotasi aktif terbaru (Ronde 2)
    $activeRotation = PlacementRotation::where('registration_id', $registration->id)
        ->where('status', 'active')
        ->first();

    expect($activeRotation)->not->toBeNull();
    expect($activeRotation->rotation_round)->toBe(2);
    // Aturan no-repeat: Jaksa terpilih HARUS Jaksa B, bukan Jaksa A!
    expect($activeRotation->jaksa_id)->toBe($jaksaB->id);
    expect($activeRotation->jaksa_id)->not->toBe($jaksaA->id);
});

test('algorithm marks student as unassigned if all available jaksas have already mentored the student', function () {
    // Hanya 1 Jaksa di sistem
    JaksaMentor::query()->delete();

    $onlyJaksa = JaksaMentor::create([
        'nip' => '198001012005011099',
        'name' => 'Jaksa Tunggal, S.H.',
        'department' => 'pidum',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    $student = User::where('role', 'pemohon')->first();
    $registration = createApprovedRegistration($student, 'REG-2026-TEST-ALLDONE');

    // Mahasiswa sudah pernah dibimbing oleh Jaksa Tunggal
    PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $onlyJaksa->id,
        'rotation_round' => 1,
        'start_date' => now()->subDays(14)->toDateString(),
        'end_date' => now()->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'random',
    ]);

    $service = new RotationPickerService;
    $result = $service->assignRotations(collect([$registration]));

    expect($result['assigned'])->toBe(0);
    expect($result['unassigned'])->toBe(1);
    expect($result['details'][0]['status'])->toBe('unassigned');
});

test('algorithm respects max_mentee_capacity constraint', function () {
    JaksaMentor::query()->delete();

    // Buat 1 Jaksa dengan kapasitas hanya 1
    $jaksa = JaksaMentor::create([
        'nip' => '198501012010011010',
        'name' => 'Jaksa Kuota Ketat, S.H.',
        'department' => 'datun',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    $user1 = User::create([
        'name' => 'Mahasiswa 1',
        'email' => 'mhs1@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);

    $user2 = User::create([
        'name' => 'Mahasiswa 2',
        'email' => 'mhs2@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);

    $reg1 = createApprovedRegistration($user1, 'REG-2026-CAP-01');
    $reg2 = createApprovedRegistration($user2, 'REG-2026-CAP-02');

    $service = new RotationPickerService;
    $result = $service->assignRotations(collect([$reg1, $reg2]));

    // Karena kapasitas jaksa hanya 1, maka hanya 1 mahasiswa yang assigned, 1 unassigned
    expect($result['assigned'])->toBe(1);
    expect($result['unassigned'])->toBe(1);

    // Pastikan rotasi aktif di database hanya 1 untuk jaksa ini
    $activeCount = PlacementRotation::where('jaksa_id', $jaksa->id)->where('status', 'active')->count();
    expect($activeCount)->toBe(1);
});

test('admin can trigger runRandomPicker controller action', function () {
    $admin = User::where('role', 'admin')->first();
    $student = User::where('role', 'pemohon')->first();
    $reg = createApprovedRegistration($student, 'REG-2026-RPC-01');

    $this->actingAs($admin)
        ->post(route('admin.placements.random-picker'), [
            'start_date' => now()->toDateString(),
            'duration_days' => 14,
        ])
        ->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    $reg->refresh();
    expect($reg->status)->toBe('berlangsung');

    $activeRot = PlacementRotation::where('registration_id', $reg->id)->where('status', 'active')->first();
    expect($activeRot)->not->toBeNull();
    expect($activeRot->assignment_type)->toBe('random');
    expect($activeRot->rotation_round)->toBe(1);
});

test('runRandomPicker returns error message explaining full mentor capacity and does not mention manual placement', function () {
    $admin = User::where('role', 'admin')->first();

    // Penuhkan kapasitas seluruh jaksa aktif dengan memberi masing-masing jaksa rotasi aktif
    $activeJaksas = JaksaMentor::where('is_active', true)->get();
    foreach ($activeJaksas as $index => $jaksa) {
        $busyUser = User::create([
            'name' => "Peserta Sibuk {$index}",
            'email' => "peserta.sibuk{$index}@example.com",
            'password' => bcrypt('password'),
            'role' => 'pemohon',
        ]);
        $busyReg = createApprovedRegistration($busyUser, "REG-BUSY-CAP-{$index}");
        PlacementRotation::create([
            'registration_id' => $busyReg->id,
            'jaksa_id' => $jaksa->id,
            'rotation_round' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'status' => 'active',
            'assignment_type' => 'random',
        ]);
        $busyReg->update(['status' => 'penempatan']);
    }

    // Buat peserta baru yang siap di antrean penempatan
    $queuedUser = User::create([
        'name' => 'Peserta Antrean Penuh',
        'email' => 'peserta.antrean@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $queuedReg = createApprovedRegistration($queuedUser, 'REG-QUEUED-FULL-01');

    $response = $this->actingAs($admin)
        ->post(route('admin.placements.random-picker'), [
            'start_date' => now()->toDateString(),
            'duration_days' => 14,
        ]);

    $response->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('error');

    $errorMessage = session('error');
    expect($errorMessage)
        ->toContain('1 peserta/Jaksa')
        ->toContain('Seluruh (1) peserta belum dapat ditempatkan otomatis')
        ->not->toContain('Silakan lakukan penempatan manual');
});

test('admin can perform manual override placement', function () {
    $admin = User::where('role', 'admin')->first();
    $student = User::where('role', 'pemohon')->first();
    $reg = createApprovedRegistration($student, 'REG-2026-MANUAL-01');
    $targetJaksa = JaksaMentor::where('is_active', true)->first();

    $startDate = now()->toDateString();
    $endDate = now()->addDays(14)->toDateString();

    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $reg), [
            'jaksa_id' => $targetJaksa->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'notes' => 'Instruksi pimpinan untuk kasus khusus',
        ])
        ->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    $reg->refresh();
    expect($reg->status)->toBe('berlangsung');

    $rotation = PlacementRotation::where('registration_id', $reg->id)->where('status', 'active')->first();
    expect($rotation)->not->toBeNull();
    expect($rotation->jaksa_id)->toBe($targetJaksa->id);
    expect($rotation->assignment_type)->toBe('manual');
    expect($rotation->notes)->toBe('Instruksi pimpinan untuk kasus khusus');
    expect($rotation->assigned_by)->toBe($admin->id);
});

test('admin can complete an active rotation', function () {
    $admin = User::where('role', 'admin')->first();
    $student = User::where('role', 'pemohon')->first();
    $reg = createApprovedRegistration($student, 'REG-2026-COMP-01');
    $jaksa = JaksaMentor::where('is_active', true)->first();

    $rotation = PlacementRotation::create([
        'registration_id' => $reg->id,
        'jaksa_id' => $jaksa->id,
        'rotation_round' => 1,
        'start_date' => now()->subDays(14)->toDateString(),
        'end_date' => now()->toDateString(),
        'status' => 'active',
        'assignment_type' => 'random',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.placements.complete', $rotation))
        ->assertRedirect()
        ->assertSessionHas('success');

    $rotation->refresh();
    expect($rotation->status)->toBe('completed');
});

test('admin can perform CRUD operations on jaksa mentors', function () {
    $admin = User::where('role', 'admin')->first();

    // 1. Create Jaksa
    $response = $this->actingAs($admin)
        ->post(route('admin.jaksa-mentors.store'), [
            'nip' => '199512312020011099',
            'name' => 'Jaksa Baru, S.H.',
            'department' => 'pidum',
            'max_mentee_capacity' => 1,
            'is_active' => '1',
        ]);

    $response->assertRedirect(route('admin.jaksa-mentors.index'))
        ->assertSessionHas('success');

    $createdJaksa = JaksaMentor::where('nip', '199512312020011099')->first();
    expect($createdJaksa)->not->toBeNull();
    expect($createdJaksa->name)->toBe('Jaksa Baru, S.H.');
    expect($createdJaksa->max_mentee_capacity)->toBe(1);
    expect($createdJaksa->is_active)->toBeTrue();

    // 2. Update Jaksa
    $updateResponse = $this->actingAs($admin)
        ->put(route('admin.jaksa-mentors.update', $createdJaksa), [
            'nip' => '199512312020011099',
            'name' => 'Jaksa Baru Diperbarui, S.H., M.H.',
            'department' => 'pidsus',
            'max_mentee_capacity' => 1,
            'is_active' => '1',
        ]);

    $updateResponse->assertRedirect(route('admin.jaksa-mentors.index'))
        ->assertSessionHas('success');

    $createdJaksa->refresh();
    expect($createdJaksa->name)->toBe('Jaksa Baru Diperbarui, S.H., M.H.');
    expect($createdJaksa->department)->toBe('pidsus');
    expect($createdJaksa->max_mentee_capacity)->toBe(1);

    // 3. Toggle Status
    $toggleResponse = $this->actingAs($admin)
        ->post(route('admin.jaksa-mentors.toggle-status', $createdJaksa));

    $toggleResponse->assertRedirect()
        ->assertSessionHas('success');

    $createdJaksa->refresh();
    expect($createdJaksa->is_active)->toBeFalse();

    // 4. Delete Jaksa (tanpa bimbingan aktif)
    $deleteResponse = $this->actingAs($admin)
        ->delete(route('admin.jaksa-mentors.destroy', $createdJaksa));

    $deleteResponse->assertRedirect(route('admin.jaksa-mentors.index'))
        ->assertSessionHas('success');

    expect(JaksaMentor::find($createdJaksa->id))->toBeNull();
});

test('jaksa cannot be deleted if having active mentee rotations', function () {
    $admin = User::where('role', 'admin')->first();
    $student = User::where('role', 'pemohon')->first();
    $reg = createApprovedRegistration($student, 'REG-2026-DEL-BLOCKED');
    $jaksa = JaksaMentor::where('is_active', true)->first();

    PlacementRotation::create([
        'registration_id' => $reg->id,
        'jaksa_id' => $jaksa->id,
        'rotation_round' => 1,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.jaksa-mentors.destroy', $jaksa))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(JaksaMentor::find($jaksa->id))->not->toBeNull();
});

test('approved hukum, non-hukum, and sma-smk magang registrations are all included in queue, random picker, and manual placement', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $magangHukumCategory = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $magangNonHukumCategory = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $targetJaksa = JaksaMentor::where('is_active', true)->first();

    $hukumProdi = StudyProgram::where('kategori', 'HUKUM')->first();
    $nonHukumProdi = StudyProgram::where('kategori', 'NON_HUKUM')->first();
    $smaSmkProdi = StudyProgram::where('kategori', 'SMA_SMK')->first();

    // 1. Hukum via PracticeDetail
    $userA = User::create([
        'name' => 'Peserta Hukum Prodi',
        'email' => 'hukum_prodi@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $regA = Registration::create([
        'registration_number' => 'REG-HUKUM-PRODI-01',
        'user_id' => $userA->id,
        'period_id' => $period->id,
        'category_id' => $magangHukumCategory->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regA->id,
        'study_program_id' => $hukumProdi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Fakultas Hukum UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
        'tujuan' => 'Praktik Kemahiran Hukum',
    ]);

    // 2. Non-Hukum via PracticeDetail
    $userB = User::create([
        'name' => 'Peserta Non-Hukum Prodi',
        'email' => 'nonhukum_prodi@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $regB = Registration::create([
        'registration_number' => 'REG-NONHUKUM-PRODI-02',
        'user_id' => $userB->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukumCategory->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regB->id,
        'study_program_id' => $nonHukumProdi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Institut Teknologi',
        'semester' => '6',
        'jumlah_peserta' => 1,
        'tujuan' => 'Pengembangan Sistem',
    ]);

    // 3. SMA/SMK via PracticeDetail
    $userC = User::create([
        'name' => 'Siswa SMK RPL',
        'email' => 'smk_rpl@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $regC = Registration::create([
        'registration_number' => 'REG-SMK-PRODI-03',
        'user_id' => $userC->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukumCategory->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regC->id,
        'study_program_id' => $smaSmkProdi->id,
        'jenis_program' => 'PKL',
        'asal_instansi' => 'SMK Negeri 2',
        'semester' => '4',
        'jumlah_peserta' => 1,
        'tujuan' => 'Praktik Industri',
    ]);

    // Verifikasi 1: Hanya Magang Hukum (regA) yang diproses otomatis ke Jaksa Pembimbing saat membuka index;
    // Non-Hukum (regB) & SMA/SMK (regC) tetap berada di antrean dengan data-is-hukum="0" tanpa Jaksa Pendamping.
    $this->actingAs($admin)
        ->get(route('admin.placements.index'))
        ->assertOk()
        ->assertSee($regA->registration_number)
        ->assertSee($regB->registration_number)
        ->assertSee($regC->registration_number)
        ->assertSee('data-is-hukum="1"', false)
        ->assertSee('data-is-hukum="0"', false)
        ->assertSee('tanpa Jaksa Pembimbing', false)
        ->assertDontSee('Tukar Jaksa');

    expect($regA->refresh()->status)->toBe('berlangsung');
    expect($regB->refresh()->status)->toBe('disetujui');
    expect($regC->refresh()->status)->toBe('disetujui');
    expect(PlacementRotation::where('registration_id', $regA->id)->where('status', 'active')->whereNotNull('jaksa_id')->count())->toBe(1);
    expect(PlacementRotation::where('registration_id', $regB->id)->count())->toBe(0);
    expect(PlacementRotation::where('registration_id', $regC->id)->count())->toBe(0);

    // Verifikasi 2: Penempatan Jaksa ke Non-Hukum & SMA/SMK DITOLAK baik di Controller maupun Service
    $availableJaksa = JaksaMentor::where('is_active', true)->get()->first(fn ($j) => $j->remaining_capacity > 0);
    expect($availableJaksa)->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $regB), [
            'jaksa_id' => $availableJaksa->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'notes' => 'Percobaan ilegal assign Jaksa ke Non-Hukum',
        ])
        ->assertSessionHasErrors(['jaksa_id', 'department']);

    expect(fn () => app(RotationPickerService::class)->manualAssign(
        $regC,
        $availableJaksa,
        now(),
        now()->addDays(14)
    ))->toThrow(InvalidArgumentException::class);

    // Verifikasi 3: Non-Hukum (regB) dan SMA/SMK (regC) ditempatkan langsung ke Bidang/Subbagian (jaksa_id = null)
    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $regB), [
            'department' => 'pidsus',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'notes' => 'Penempatan langsung Bidang Pidsus',
        ])
        ->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    $rotB = PlacementRotation::where('registration_id', $regB->id)->where('status', 'active')->first();
    expect($regB->refresh()->status)->toBe('berlangsung')
        ->and($rotB)->not->toBeNull()
        ->and($rotB->jaksa_id)->toBeNull()
        ->and($rotB->department)->toBe('pidsus')
        ->and($rotB->departmentLabel())->toBe(JaksaMentor::DEPARTMENTS['pidsus']);

    // Uji submit melalui endpoint modal route('admin.placements.manual.store') dengan registration_id
    $this->actingAs($admin)
        ->post(route('admin.placements.manual.store'), [
            'registration_id' => $regC->id,
            'department' => 'barang_bukti',
            'start_date' => now()->toDateString(),
        ])
        ->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    $rotC = PlacementRotation::where('registration_id', $regC->id)->where('status', 'active')->first();
    expect($regC->refresh()->status)->toBe('berlangsung')
        ->and($rotC)->not->toBeNull()
        ->and($rotC->jaksa_id)->toBeNull()
        ->and($rotC->department)->toBe('barang_bukti');

    // Tampilan Matriks & Detail Pendaftar menampilkan "Tanpa Jaksa Pembimbing" & "Penempatan Bidang / Subbagian"
    $this->actingAs($admin)
        ->get(route('admin.placements.index'))
        ->assertOk()
        ->assertSee('Tanpa Jaksa Pembimbing')
        ->assertSee('Penempatan Bidang / Subbagian');

    $this->actingAs($admin)
        ->get(route('admin.registrations.show', $regB))
        ->assertOk()
        ->assertSee('Tanpa Jaksa Pembimbing (Penempatan Bidang)')
        ->assertSee(JaksaMentor::DEPARTMENTS['pidsus']);

    // Verifikasi 4: Peserta Non-Hukum baru di antrean tidak diambil oleh Random Picker (default hukum_only = true)
    $userD = User::create([
        'name' => 'Peserta Baru Non-Hukum',
        'email' => 'peserta_baru@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $regD = Registration::create([
        'registration_number' => 'REG-BARU-04',
        'user_id' => $userD->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukumCategory->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regD->id,
        'study_program_id' => $nonHukumProdi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Institut Baru',
        'semester' => '6',
        'jumlah_peserta' => 1,
        'tujuan' => 'Praktik Lapangan',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.placements.random-picker'), [
            'start_date' => now()->toDateString(),
            'duration_days' => 14,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($regD->refresh()->status)->toBe('disetujui');
    expect(PlacementRotation::where('registration_id', $regD->id)->count())->toBe(0);
});

test('approved non-magang services (penelitian, penkum, pengadilan semu) are excluded from queue, random picker, and rejected by manual placement', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $penelitianCategory = SubmissionCategory::where('slug', 'penelitian')->first();
    $targetJaksa = JaksaMentor::where('is_active', true)->first();

    $user = User::create([
        'name' => 'Peneliti Hukum',
        'email' => 'peneliti_hukum@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);

    // Applicant Profile sengaja Fakultas Hukum
    ApplicantProfile::create([
        'user_id' => $user->id,
        'applicant_type' => 'mahasiswa',
        'birth_place' => 'Sleman',
        'birth_date' => '2000-01-15',
        'gender' => 'P',
        'address' => 'Jl. Magelang KM 7',
        'emergency_contact_name' => 'Wali',
        'emergency_contact_phone' => '081234567888',
        'institution_name' => 'Universitas Gadjah Mada',
        'nim_nisn' => '20/123456/HK/9999',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 8,
        'gpa' => 3.85,
    ]);

    $reg = Registration::create([
        'registration_number' => 'REG-PENELITIAN-HUKUM-01',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $penelitianCategory->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);

    RegistrationActivityDetail::create([
        'registration_id' => $reg->id,
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Kajian Hukum Pidana Kejaksaan',
        'deskripsi_kegiatan' => 'Analisis data penanganan berkas perkara',
        'tanggal_pelaksanaan' => now()->toDateString(),
        'jumlah_peserta' => 1,
        'asal_instansi' => 'UGM',
    ]);

    // 1. Tidak muncul di antrean admin.placements.index
    $this->actingAs($admin)
        ->get(route('admin.placements.index'))
        ->assertOk()
        ->assertDontSee($reg->registration_number);

    // 2. Tidak dialokasikan oleh random picker
    $this->actingAs($admin)
        ->post(route('admin.placements.random-picker'), [
            'start_date' => now()->toDateString(),
            'duration_days' => 14,
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'Tidak ada peserta Magang / PKL di antrean siap penempatan saat ini.');

    expect($reg->refresh()->status)->toBe('disetujui');
    expect(PlacementRotation::where('registration_id', $reg->id)->count())->toBe(0);

    // 3. Ditolak oleh manual placement
    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $reg), [
            'jaksa_id' => $targetJaksa->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'notes' => 'Uji coba penempatan manual penelitian',
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'Penempatan pembimbing & rotasi 2 mingguan hanya diperuntukkan bagi peserta layanan Magang / PKL.');

    expect($reg->refresh()->status)->toBe('disetujui');
    expect(PlacementRotation::where('registration_id', $reg->id)->count())->toBe(0);
});

test('master jaksa pembimbing supports pembinaan department for create, edit, filter, and placement rotation', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $magangCategory = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $hukumProdi = StudyProgram::where('kategori', 'HUKUM')->first();

    // 1. Simpan mentor baru dengan seksi pembinaan
    $createResponse = $this->actingAs($admin)->post(route('admin.jaksa-mentors.store'), [
        'nip' => '198801012015011099',
        'name' => 'Bambang Pamungkas, S.Sos.',
        'department' => 'pembinaan',
        'max_mentee_capacity' => 1,
        'is_active' => 1,
    ]);

    $createResponse->assertRedirect(route('admin.jaksa-mentors.index'))
        ->assertSessionHas('success');

    $pembinaanMentor = JaksaMentor::where('nip', '198801012015011099')->first();
    expect($pembinaanMentor)->not->toBeNull();
    expect($pembinaanMentor->department)->toBe('pembinaan');
    expect($pembinaanMentor->department_label)->toBe('Subbagian Pembinaan');

    // 2. Filter data mentor seksi pembinaan di halaman index
    $this->actingAs($admin)
        ->get(route('admin.jaksa-mentors.index', ['department' => 'pembinaan']))
        ->assertOk()
        ->assertSee('Bambang Pamungkas, S.Sos.')
        ->assertSee('Subbagian Pembinaan');

    // 3. Perbarui (Edit) data mentor seksi pembinaan
    $updateResponse = $this->actingAs($admin)->put(route('admin.jaksa-mentors.update', $pembinaanMentor), [
        'nip' => '198801012015011099',
        'name' => 'Bambang Pamungkas, S.Sos., M.AP.',
        'department' => 'pembinaan',
        'max_mentee_capacity' => 1,
        'is_active' => 1,
    ]);

    $updateResponse->assertRedirect(route('admin.jaksa-mentors.index'))
        ->assertSessionHas('success');

    expect($pembinaanMentor->refresh()->name)->toBe('Bambang Pamungkas, S.Sos., M.AP.');
    expect($pembinaanMentor->max_mentee_capacity)->toBe(1);

    // 4. Pembinaan mentor dapat digunakan pada penempatan & rotasi mahasiswa Magang
    $user = User::create([
        'name' => 'Peserta Magang Pembinaan',
        'email' => 'magang_pembinaan@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $reg = Registration::create([
        'registration_number' => 'REG-MAGANG-PEMBINAAN-01',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $magangCategory->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $reg->id,
        'study_program_id' => $hukumProdi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'Universitas Gadjah Mada',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    $manualResponse = $this->actingAs($admin)->post(route('admin.placements.manual', $reg), [
        'jaksa_id' => $pembinaanMentor->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'notes' => 'Penempatan di Subbagian Pembinaan',
    ]);

    $manualResponse->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    $rotation = PlacementRotation::where('registration_id', $reg->id)->where('status', 'active')->first();
    expect($rotation)->not->toBeNull();
    expect($rotation->jaksa_id)->toBe($pembinaanMentor->id);
    expect($rotation->department)->toBe('pembinaan');
    expect($rotation->jaksa->department)->toBe('pembinaan');
});

test('auto-completes expired rotation and automatically assigns Round 2 respecting no-repeat rule', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();

    $period = Period::first();
    $period->update(['internship_end_date' => now()->addDays(30)->toDateString()]);

    $registration = createApprovedRegistration($pemohon, 'REG-AUTO-ROTATE-01');
    $registration->update([
        'period_id' => $period->id,
        'status' => 'penempatan',
    ]);

    // Ambil 2 jaksa berbeda
    $jaksas = JaksaMentor::where('is_active', true)->take(2)->get();
    $jaksaA = $jaksas[0];

    // Rotasi ronde 1 yang sudah kedaluwarsa (end_date kemarin)
    $rotation1 = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksaA->id,
        'rotation_round' => 1,
        'start_date' => now()->subDays(15)->toDateString(),
        'end_date' => now()->subDay()->toDateString(),
        'status' => 'active',
        'assignment_type' => 'random',
    ]);

    // Jalankan via GET index
    $response = $this->actingAs($admin)->get(route('admin.placements.index'));
    $response->assertOk();

    // Rotasi 1 harus telah selesai
    expect($rotation1->fresh()->status)->toBe('completed');

    // Rotasi ronde 2 aktif harus telah terbuat
    $rotation2 = PlacementRotation::where('registration_id', $registration->id)
        ->where('status', 'active')
        ->first();

    expect($rotation2)->not->toBeNull();
    expect($rotation2->rotation_round)->toBe(2);
    expect($rotation2->assignment_type)->toBe('random');
    expect($rotation2->jaksa_id)->not->toBe($jaksaA->id); // Aturan No-Repeat
    expect($registration->fresh()->status)->toBe('berlangsung');
});

test('auto-finishes internship when period internship_end_date is in the past', function () {
    $pemohon = User::where('role', 'pemohon')->first();

    $period = Period::create([
        'name' => 'Periode Lampau',
        'slug' => 'periode-lampau-auto-finish',
        'registration_start_at' => now()->subMonths(3),
        'registration_end_at' => now()->subMonths(2),
        'internship_start_date' => now()->subMonths(2)->toDateString(),
        'internship_end_date' => now()->subDay()->toDateString(),
        'is_active' => true,
        'kuota_hukum' => 10,
        'kuota_non_hukum_sma' => 10,
    ]);

    $registration = createApprovedRegistration($pemohon, 'REG-AUTO-FINISH-01');
    $registration->update([
        'period_id' => $period->id,
        'status' => 'penempatan',
    ]);

    $jaksa = JaksaMentor::where('is_active', true)->first();

    // Rotasi aktif yang sudah kedaluwarsa bersamaan dengan periode magang
    $rotation = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksa->id,
        'rotation_round' => 1,
        'start_date' => now()->subDays(14)->toDateString(),
        'end_date' => now()->subDay()->toDateString(),
        'status' => 'active',
        'assignment_type' => 'random',
    ]);

    $this->artisan('placements:auto-rotate')->assertExitCode(0);

    // Rotasi harus completed
    expect($rotation->fresh()->status)->toBe('completed');

    // Registrasi harus selesai
    expect($registration->fresh()->status)->toBe('selesai');

    // Tidak boleh ada rotasi aktif baru
    expect(PlacementRotation::where('registration_id', $registration->id)->where('status', 'active')->count())->toBe(0);
});

test('clamps rotation end_date to period internship_end_date when remaining days are less than 14', function () {
    $pemohon = User::where('role', 'pemohon')->first();

    $targetEndDate = now()->addDays(5)->startOfDay();

    $period = Period::create([
        'name' => 'Periode Pendek',
        'slug' => 'periode-pendek-clamp',
        'registration_start_at' => now()->subDays(20),
        'registration_end_at' => now()->subDays(10),
        'internship_start_date' => now()->subDays(10)->toDateString(),
        'internship_end_date' => $targetEndDate->toDateString(),
        'is_active' => true,
        'kuota_hukum' => 10,
        'kuota_non_hukum_sma' => 10,
    ]);

    $registration = createApprovedRegistration($pemohon, 'REG-CLAMP-01');
    $registration->update(['period_id' => $period->id]);

    $service = app(RotationPickerService::class);
    $result = $service->assignRotations(collect([$registration]), now(), 14);

    expect($result['assigned'])->toBe(1);

    $rotation = PlacementRotation::where('registration_id', $registration->id)->where('status', 'active')->first();
    expect($rotation)->not->toBeNull();
    expect($rotation->end_date->toDateString())->toBe($targetEndDate->toDateString());
    expect($rotation->end_date->toDateString())->not->toBe(now()->addDays(14)->toDateString());
});

test('leaves participant in queue when all active mentors are at full capacity, then auto-places once capacity opens', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();

    // Penuhkan seluruh jaksa aktif
    JaksaMentor::query()->update(['max_mentee_capacity' => 0]);

    $registration = createApprovedRegistration($pemohon, 'REG-FULL-CAPACITY-01');

    // Buka index: kuota penuh -> mahasiswa tetap di antrean tanpa error
    $response = $this->actingAs($admin)->get(route('admin.placements.index'));
    $response->assertOk()
        ->assertSee($registration->registration_number);

    expect($registration->fresh()->status)->toBe('disetujui');
    expect(PlacementRotation::where('registration_id', $registration->id)->count())->toBe(0);

    // Buka kapasitas 1 jaksa
    $jaksa = JaksaMentor::where('is_active', true)->first();
    $jaksa->update(['max_mentee_capacity' => 1]);

    // Buka index kembali: otomatis ditempatkan ke jaksa yang memiliki kapasitas
    $response2 = $this->actingAs($admin)->get(route('admin.placements.index'));
    $response2->assertOk();

    expect($registration->fresh()->status)->toBe('berlangsung');
    $rotation = PlacementRotation::where('registration_id', $registration->id)->where('status', 'active')->first();
    expect($rotation)->not->toBeNull();
    expect($rotation->jaksa_id)->toBe($jaksa->id);
});

test('artisan placements:auto-rotate command executes successfully and is registered in schedule', function () {
    $this->artisan('placements:auto-rotate')
        ->expectsOutputToContain('Memulai pemrosesan rotasi dan penempatan otomatis...')
        ->expectsOutputToContain('Rotasi kedaluwarsa diselesaikan:')
        ->expectsOutputToContain('Magang selesai:')
        ->expectsOutputToContain('Peserta ditempatkan/dirotasi otomatis:')
        ->expectsOutputToContain('Menunggu slot (antrean):')
        ->assertExitCode(0);

    $this->artisan('schedule:list')
        ->expectsOutputToContain('placements:auto-rotate')
        ->assertExitCode(0);
});

test('artisan placements:auto-rotate command automatically advances expired rotations to round 2', function () {
    $pemohon = User::where('role', 'pemohon')->first();

    $period = Period::first();
    $period->update(['internship_end_date' => now()->addDays(30)->toDateString()]);

    $registration = createApprovedRegistration($pemohon, 'REG-ARTISAN-ROTATE-01');
    $registration->update([
        'period_id' => $period->id,
        'status' => 'penempatan',
    ]);

    $jaksas = JaksaMentor::where('is_active', true)->take(2)->get();
    $jaksaA = $jaksas[0];

    $rotation1 = PlacementRotation::create([
        'registration_id' => $registration->id,
        'jaksa_id' => $jaksaA->id,
        'rotation_round' => 1,
        'start_date' => now()->subDays(15)->toDateString(),
        'end_date' => now()->subDay()->toDateString(),
        'status' => 'active',
        'assignment_type' => 'random',
    ]);

    $this->artisan('placements:auto-rotate')
        ->expectsOutputToContain('Rotasi kedaluwarsa diselesaikan: 1')
        ->expectsOutputToContain('Peserta ditempatkan/dirotasi otomatis: 1')
        ->assertExitCode(0);

    expect($rotation1->fresh()->status)->toBe('completed');

    $rotation2 = PlacementRotation::where('registration_id', $registration->id)
        ->where('status', 'active')
        ->first();

    expect($rotation2)->not->toBeNull();
    expect($rotation2->rotation_round)->toBe(2);
    expect($rotation2->jaksa_id)->not->toBe($jaksaA->id);
});

test('admin jaksa mentor store and update rejects max_mentee_capacity greater than 1 or less than 1', function () {
    $admin = User::where('role', 'admin')->first();
    $jaksa = JaksaMentor::where('is_active', true)->first();

    // 1. Store with capacity = 2 -> rejected
    $this->actingAs($admin)
        ->post(route('admin.jaksa-mentors.store'), [
            'nip' => '199912312025011999',
            'name' => 'Jaksa Kuota Lebih, S.H.',
            'department' => 'pidum',
            'max_mentee_capacity' => 2,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'max_mentee_capacity' => 'Sesuai aturan, 1 Jaksa maksimal mengampu 1 anak magang.',
        ]);

    // 2. Store with capacity = 0 -> rejected
    $this->actingAs($admin)
        ->post(route('admin.jaksa-mentors.store'), [
            'nip' => '199912312025011999',
            'name' => 'Jaksa Kuota Kurang, S.H.',
            'department' => 'pidum',
            'max_mentee_capacity' => 0,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'max_mentee_capacity' => 'Kapasitas minimal 1 anak magang.',
        ]);

    // 3. Update with capacity = 3 -> rejected
    $this->actingAs($admin)
        ->put(route('admin.jaksa-mentors.update', $jaksa), [
            'nip' => $jaksa->nip,
            'name' => $jaksa->name,
            'department' => $jaksa->department,
            'max_mentee_capacity' => 3,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'max_mentee_capacity' => 'Sesuai aturan, 1 Jaksa maksimal mengampu 1 anak magang.',
        ]);

    // 4. Update with capacity = 0 -> rejected
    $this->actingAs($admin)
        ->put(route('admin.jaksa-mentors.update', $jaksa), [
            'nip' => $jaksa->nip,
            'name' => $jaksa->name,
            'department' => $jaksa->department,
            'max_mentee_capacity' => 0,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors([
            'max_mentee_capacity' => 'Kapasitas minimal 1 anak magang.',
        ]);
});

test('auto-rotation strictly enforces max 1 mentee per jaksa even if db legacy row had max_mentee_capacity greater than 1', function () {
    JaksaMentor::query()->delete();

    // Buat Jaksa dengan nilai max_mentee_capacity > 1 (mensimulasikan data legacy di database)
    $jaksa = JaksaMentor::create([
        'nip' => '198501012010011099',
        'name' => 'Jaksa Legacy Kuota, S.H.',
        'department' => 'pidum',
        'max_mentee_capacity' => 5,
        'is_active' => true,
    ]);

    $student1 = User::create([
        'name' => 'Mahasiswa Auto 1',
        'email' => 'mhs.auto1@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $student2 = User::create([
        'name' => 'Mahasiswa Auto 2',
        'email' => 'mhs.auto2@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);

    $reg1 = createApprovedRegistration($student1, 'REG-AUTO-CAP-01');
    $reg2 = createApprovedRegistration($student2, 'REG-AUTO-CAP-02');

    $service = new RotationPickerService;
    $result = $service->assignRotations(collect([$reg1, $reg2]));

    // Strictly 1 assigned and 1 unassigned because 1 Jaksa max 1 mentee
    expect($result['assigned'])->toBe(1);
    expect($result['unassigned'])->toBe(1);

    $activeRotationsCount = PlacementRotation::where('jaksa_id', $jaksa->id)
        ->where('status', 'active')
        ->count();
    expect($activeRotationsCount)->toBe(1);
});

test('manual placement blocks assigning a second active student to a jaksa who already has an active mentee', function () {
    $admin = User::where('role', 'admin')->first();
    JaksaMentor::query()->delete();

    $jaksa = JaksaMentor::create([
        'nip' => '198501012010011088',
        'name' => 'Jaksa Tunggal Manual, S.H.',
        'department' => 'pidsus',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    $student1 = User::create([
        'name' => 'Peserta Manual 1',
        'email' => 'manual1@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $student2 = User::create([
        'name' => 'Peserta Manual 2',
        'email' => 'manual2@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);

    $reg1 = createApprovedRegistration($student1, 'REG-MANUAL-BLOCK-01');
    $reg2 = createApprovedRegistration($student2, 'REG-MANUAL-BLOCK-02');

    // Mahasiswa 1 ditempatkan ke Jaksa
    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $reg1), [
            'jaksa_id' => $jaksa->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'notes' => 'Penempatan pertama',
        ])
        ->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    expect(PlacementRotation::where('jaksa_id', $jaksa->id)->where('status', 'active')->count())->toBe(1);

    // Mahasiswa 2 mencoba ditempatkan ke Jaksa yang sama -> harus diblokir!
    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $reg2), [
            'jaksa_id' => $jaksa->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'notes' => 'Penempatan kedua yang harusnya gagal',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    // Pastikan tetap hanya 1 rotasi aktif untuk jaksa ini, dan reg2 tidak memiliki rotasi
    expect(PlacementRotation::where('jaksa_id', $jaksa->id)->where('status', 'active')->count())->toBe(1);
    expect(PlacementRotation::where('registration_id', $reg2->id)->count())->toBe(0);
});

test('jaksa mentor seeder seeds all mentors with max_mentee_capacity of 1', function () {
    JaksaMentor::query()->delete();

    $this->seed(JaksaMentorSeeder::class);

    $mentors = JaksaMentor::all();
    expect($mentors)->not->toBeEmpty();

    foreach ($mentors as $mentor) {
        expect($mentor->max_mentee_capacity)->toBe(1);
        expect($mentor->remaining_capacity)->toBeLessThanOrEqual(1);
    }
});

test('auto-rotate rebalances over-capacity legacy active rotations to available jaksa and renders accurate metrics', function () {
    $admin = User::where('role', 'admin')->first();

    // Ambil 2 Jaksa aktif dengan max_mentee_capacity = 1
    $jaksas = JaksaMentor::where('is_active', true)->take(2)->get();
    $jaksaA = $jaksas[0];
    $jaksaB = $jaksas[1];

    $user1 = User::create([
        'name' => 'Mahasiswa Legacy 1',
        'email' => 'legacy1@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);
    $user2 = User::create([
        'name' => 'Mahasiswa Legacy 2',
        'email' => 'legacy2@example.com',
        'password' => bcrypt('password'),
        'role' => 'pemohon',
    ]);

    $reg1 = createApprovedRegistration($user1, 'REG-LEGACY-01');
    $reg2 = createApprovedRegistration($user2, 'REG-LEGACY-02');
    $reg1->update(['status' => 'penempatan']);
    $reg2->update(['status' => 'penempatan']);

    // Simulasikan legacy data: 2 rotasi aktif pada jaksaA (over-capacity 2 / 1)
    $rot1 = PlacementRotation::create([
        'registration_id' => $reg1->id,
        'jaksa_id' => $jaksaA->id,
        'rotation_round' => 1,
        'start_date' => now()->subDays(2)->toDateString(),
        'end_date' => now()->addDays(12)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $rot2 = PlacementRotation::create([
        'registration_id' => $reg2->id,
        'jaksa_id' => $jaksaA->id,
        'rotation_round' => 1,
        'start_date' => now()->subDay()->toDateString(),
        'end_date' => now()->addDays(13)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    // Verifikasi kondisi awal over-capacity pada Jaksa A (2 aktif) dan Jaksa B kosong (0 aktif)
    expect(PlacementRotation::where('jaksa_id', $jaksaA->id)->where('status', 'active')->count())->toBe(2);

    // Jalankan auto-rotate command
    $this->artisan('placements:auto-rotate')
        ->expectsOutputToContain('Rotasi over-capacity disesuaikan: 1')
        ->expectsOutputToContain('Peserta ditempatkan/dirotasi otomatis: 1')
        ->assertExitCode(0);

    // Verifikasi: rot1 (tertua) tetap aktif pada Jaksa A
    expect($rot1->fresh()->status)->toBe('active');
    expect($rot1->fresh()->jaksa_id)->toBe($jaksaA->id);

    // Verifikasi: rot2 surplus ditandai completed
    expect($rot2->fresh()->status)->toBe('completed');

    // Verifikasi: rotasi baru untuk reg2 dibuat dan dialokasikan ke Jaksa lain (bukan Jaksa A)
    $newRot2 = PlacementRotation::where('registration_id', $reg2->id)->where('status', 'active')->first();
    expect($newRot2)->not->toBeNull();
    expect($newRot2->jaksa_id)->not->toBe($jaksaA->id);

    // Verifikasi setiap Jaksa aktif kini mengampu maksimal 1 mentee
    foreach (JaksaMentor::where('is_active', true)->get() as $jaksa) {
        $activeCount = PlacementRotation::where('jaksa_id', $jaksa->id)->where('status', 'active')->count();
        expect($activeCount)->toBeLessThanOrEqual(1);
    }

    // Verifikasi halaman Jaksa Pembimbing menampilkan metrik akurat
    $response = $this->actingAs($admin)->get(route('admin.jaksa-mentors.index'));
    $response->assertOk();

    $expectedTotalMentees = PlacementRotation::where('status', 'active')->count();
    $response->assertViewHas('stats', function ($stats) use ($expectedTotalMentees) {
        return $stats['total_mentees'] === $expectedTotalMentees;
    });

    // Periksa bahwa Terisi: 1 / 1 dirender untuk Jaksa A
    $response->assertSee('1 / 1');
    $response->assertDontSee('2 / 1');
});

test('inactive jaksa mentors are rendered in placements index with non-aktif badge but excluded from available count and random picker', function () {
    $admin = User::where('role', 'admin')->first();

    // Create an inactive Jaksa mentor
    $inactiveMentor = JaksaMentor::create([
        'nip' => '198901012015011001',
        'name' => 'Jaksa Non-Aktif Spesial, S.H.',
        'department' => 'pidum',
        'max_mentee_capacity' => 1,
        'is_active' => false,
    ]);

    // Count active mentors with capacity
    $activeWithCapacityCount = JaksaMentor::where('is_active', true)
        ->get()
        ->filter(fn (JaksaMentor $j) => ($j->active_mentees_count ?? 0) < min(JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $j->max_mentee_capacity)))
        ->count();

    $response = $this->actingAs($admin)->get(route('admin.placements.index'));
    $response->assertOk();

    // Inactive mentor is rendered in the Ringkasan Kapasitas Bimbingan Jaksa cards grid
    $response->assertSee('Jaksa Non-Aktif Spesial, S.H.');
    $response->assertSee('Non-Aktif');
    $response->assertSee('bg-slate-50/80 border-dashed border-slate-300 opacity-85', false);

    // Verify viewMentors are sorted by is_active desc then name
    $viewMentors = $response->viewData('jaksaMentors');
    $firstInactiveIndex = $viewMentors->search(fn ($m) => ! $m->is_active);
    $lastActiveIndex = $viewMentors->keys()->filter(fn ($k) => $viewMentors[$k]->is_active)->last();
    if ($firstInactiveIndex !== false && $lastActiveIndex !== null) {
        expect($firstInactiveIndex)->toBeGreaterThan($lastActiveIndex);
    }

    // Verify available_jaksa_count metric strictly matches active mentors only
    $response->assertViewHas('metrics', function ($metrics) use ($activeWithCapacityCount) {
        return $metrics['available_jaksa_count'] === $activeWithCapacityCount;
    });

    // Verify inactive mentor is NOT in activeJaksas (modal dropdown)
    $response->assertViewHas('activeJaksas', function ($activeJaksas) use ($inactiveMentor) {
        return ! $activeJaksas->contains('id', $inactiveMentor->id);
    });

    // Make sure student ready for placement is assigned to active mentor, never to the inactive mentor
    $student = User::where('role', 'pemohon')->first();
    $reg = createApprovedRegistration($student, 'REG-INACTIVE-TEST-01');

    $this->actingAs($admin)
        ->post(route('admin.placements.random-picker'), [
            'start_date' => now()->toDateString(),
            'duration_days' => 14,
        ])
        ->assertRedirect(route('admin.placements.index'));

    $newRot = PlacementRotation::where('registration_id', $reg->id)->where('status', 'active')->first();
    expect($newRot)->not->toBeNull();
    expect($newRot->jaksa_id)->not->toBe($inactiveMentor->id);
});

test('updating jaksa mentor with is_active 0 deactivates the mentor cleanly', function () {
    $admin = User::where('role', 'admin')->first();

    $jaksa = JaksaMentor::create([
        'nip' => '199001012015011002',
        'name' => 'Jaksa Akan Dinonaktifkan, S.H.',
        'department' => 'pidsus',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    expect($jaksa->is_active)->toBeTrue();

    // Simulating browser form submission where hidden input sends '0' when checkbox is unchecked
    $response = $this->actingAs($admin)
        ->put(route('admin.jaksa-mentors.update', $jaksa), [
            'nip' => $jaksa->nip,
            'name' => $jaksa->name,
            'department' => $jaksa->department,
            'max_mentee_capacity' => 1,
            'is_active' => '0',
        ]);

    $response->assertRedirect(route('admin.jaksa-mentors.index'))
        ->assertSessionHas('success');

    $jaksa->refresh();
    expect($jaksa->is_active)->toBeFalse();
});

test('RBAC: admin is allowed to access placements and mentors while pemohon is forbidden', function () {
    $admin = User::where('role', 'admin')->first();
    $pemohon = User::where('role', 'pemohon')->first();

    $this->actingAs($admin)
        ->get(route('admin.placements.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('admin.jaksa-mentors.index'))
        ->assertOk();

    $this->actingAs($pemohon)
        ->get(route('admin.placements.index'))
        ->assertForbidden();

    $this->actingAs($pemohon)
        ->get(route('admin.jaksa-mentors.index'))
        ->assertForbidden();
});

test('assignDepartmentPlacement enforces Non-Hukum rules, defaults end_date, and handles department re-assignment', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::first();
    $period->update(['internship_end_date' => now()->addDays(45)->toDateString()]);

    $magangHukumCat = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $magangNonHukumCat = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $hukumProdi = StudyProgram::where('kategori', 'HUKUM')->first();
    $smaSmkProdi = StudyProgram::where('kategori', 'SMA_SMK')->first();

    $hukumUser = User::factory()->create(['role' => 'pemohon']);
    $regHukum = Registration::create([
        'registration_number' => 'REG-DEPT-REJ-HUKUM',
        'user_id' => $hukumUser->id,
        'period_id' => $period->id,
        'category_id' => $magangHukumCat->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regHukum->id,
        'study_program_id' => $hukumProdi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
    ]);

    $smkUser = User::factory()->create(['role' => 'pemohon']);
    $regSmk = Registration::create([
        'registration_number' => 'REG-DEPT-SMK-01',
        'user_id' => $smkUser->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukumCat->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regSmk->id,
        'study_program_id' => $smaSmkProdi->id,
        'jenis_program' => 'PKL',
        'asal_instansi' => 'SMK Negeri 1 Sleman',
        'semester' => '4',
    ]);

    $service = app(RotationPickerService::class);

    // 1. Magang Hukum ditolak oleh assignDepartmentPlacement
    expect(fn () => $service->assignDepartmentPlacement($regHukum, 'pidsus', now()))
        ->toThrow(InvalidArgumentException::class);

    // 2. Department tidak valid ditolak
    expect(fn () => $service->assignDepartmentPlacement($regSmk, 'invalid_dept', now()))
        ->toThrow(InvalidArgumentException::class);

    // 3. Penempatan awal Non-Hukum/SMA-SMK dengan default end_date = internship_end_date periode
    $rot1 = $service->assignDepartmentPlacement(
        $regSmk,
        'datun',
        now(),
        null,
        $admin->id,
        'Penempatan awal Datun'
    );

    expect($rot1->jaksa_id)->toBeNull()
        ->and($rot1->department)->toBe('datun')
        ->and($rot1->status)->toBe('active')
        ->and($rot1->assignment_type)->toBe('manual')
        ->and($rot1->end_date->toDateString())->toBe($period->internship_end_date->toDateString())
        ->and($regSmk->fresh()->status)->toBe('berlangsung');

    // 4. Re-assign ke department baru menandai rotasi sebelumnya sebagai completed
    $rot2 = $service->assignDepartmentPlacement(
        $regSmk->fresh(),
        'intel',
        now(),
        now()->addDays(20),
        $admin->id,
        'Pindah ke Seksi Intelijen'
    );

    expect($rot1->fresh()->status)->toBe('completed')
        ->and($rot2->status)->toBe('active')
        ->and($rot2->jaksa_id)->toBeNull()
        ->and($rot2->department)->toBe('intel')
        ->and($rot2->rotation_round)->toBe(2)
        ->and($rot2->departmentLabel())->toBe(JaksaMentor::DEPARTMENTS['intel']);
});

test('dashboard and reports count and display Non-Hukum direct department placements with jaksa_id null', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $magangNonHukumCat = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $nonHukumProdi = StudyProgram::where('kategori', 'NON_HUKUM')->first();

    $user = User::factory()->create(['name' => 'Siti NonHukum Pidsus', 'role' => 'pemohon']);
    $reg = Registration::create([
        'registration_number' => 'REG-NONHUKUM-DASH-01',
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukumCat->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $reg->id,
        'study_program_id' => $nonHukumProdi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN Veteran Yogyakarta',
        'semester' => '6',
    ]);

    app(RotationPickerService::class)->assignDepartmentPlacement(
        $reg,
        'pidsus',
        now(),
        now()->addDays(21),
        $admin->id
    );

    // 1. Dashboard menghitung penempatan langsung department tanpa jaksa_id
    $dashboardResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
    $dashboardResponse->assertOk();
    $deptStats = $dashboardResponse->viewData('departmentStats');
    expect($deptStats['pidsus']['count'])->toBeGreaterThanOrEqual(1);

    // 2. Reports index filter department menemukan peserta Non-Hukum tanpa jaksa_id
    $reportResponse = $this->actingAs($admin)->get(route('admin.reports.index', ['bidang' => 'pidsus']));
    $reportResponse->assertOk()
        ->assertSee('REG-NONHUKUM-DASH-01')
        ->assertSee('Tanpa Jaksa Pembimbing')
        ->assertSee(JaksaMentor::DEPARTMENTS['pidsus']);

    // 3. Reports print view menampilkan penempatan bidang Non-Hukum
    $printResponse = $this->actingAs($admin)->get(route('admin.reports.print', ['department' => 'pidsus']));
    $printResponse->assertOk()
        ->assertSee('REG-NONHUKUM-DASH-01')
        ->assertSee('Tanpa Jaksa Pembimbing');

    // 4. JaksaMentorController::index tidak menghitung penempatan jaksa_id = null dalam total_mentees Jaksa
    $expectedJaksaMentees = PlacementRotation::whereNotNull('jaksa_id')->where('status', 'active')->count();
    $jaksaIndexResponse = $this->actingAs($admin)->get(route('admin.jaksa-mentors.index'));
    $jaksaIndexResponse->assertOk()
        ->assertViewHas('stats', fn ($stats) => $stats['total_mentees'] === $expectedJaksaMentees);
});

test('PlacementRotation department accessor falls back to jaksa department and preserves history on jaksa nullOnDelete', function () {
    $pemohon = User::where('role', 'pemohon')->first();
    $reg = createApprovedRegistration($pemohon, 'REG-FALLBACK-DEPT-01');

    $jaksa = JaksaMentor::create([
        'nip' => '199201012020011077',
        'name' => 'Jaksa Sementara, S.H.',
        'department' => 'intel',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    // Simulasikan row dengan department null namun jaksa_id terisi -> fallback ke jaksa->department
    $rotation = PlacementRotation::create([
        'registration_id' => $reg->id,
        'jaksa_id' => $jaksa->id,
        'department' => null,
        'rotation_round' => 1,
        'start_date' => now()->subDays(15)->toDateString(),
        'end_date' => now()->subDay()->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);

    expect($rotation->fresh()->department)->toBe('intel')
        ->and($rotation->fresh()->departmentLabel())->toBe(JaksaMentor::DEPARTMENTS['intel']);

    // Update department lalu hapus Jaksa -> FK nullOnDelete menjaga record placement & department
    $rotation->update(['department' => $jaksa->department]);
    $jaksa->delete();

    $rotation->refresh();
    expect($rotation->jaksa_id)->toBeNull()
        ->and($rotation->department)->toBe('intel');
});

test('d3 d4 pkl and non hukum intern can rotate manually across multiple bidang rounds without jaksa', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $period->update(['internship_end_date' => now()->addDays(60)->toDateString()]);

    $magangNonHukumCat = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $nonHukumSharedProdi = StudyProgram::where('kategori', 'NON_HUKUM')
        ->where('name', 'Administrasi Perkantoran')
        ->first();

    $d3User = User::factory()->create(['name' => 'Rafi D3 Administrasi', 'role' => 'pemohon']);
    $regD3 = Registration::create([
        'registration_number' => 'REG-D3-ROT-01',
        'user_id' => $d3User->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukumCat->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regD3->id,
        'study_program_id' => $nonHukumSharedProdi->id,
        'jenis_program' => 'PKL',
        'asal_instansi' => 'Politeknik Sleman',
        'semester' => '5',
    ]);

    // 1. Admin menempatkan manual peserta D3 PKL ke Bidang Pembinaan (Ronde 1)
    $this->actingAs($admin)->post(route('admin.placements.manual.store'), [
        'registration_id' => $regD3->id,
        'department' => 'pembinaan',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'notes' => 'Penempatan Bidang Ronde 1',
    ])->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    $round1 = PlacementRotation::where('registration_id', $regD3->id)->where('rotation_round', 1)->first();
    expect($round1)->not->toBeNull()
        ->and($round1->jaksa_id)->toBeNull()
        ->and($round1->department)->toBe('pembinaan')
        ->and($round1->status)->toBe('active');

    // 2. Halaman placement menampilkan badge Putaran 1 dan tombol Rotasi / Pindah Bidang
    $this->actingAs($admin)->get(route('admin.placements.index'))
        ->assertOk()
        ->assertSee('Rafi D3 Administrasi')
        ->assertSee('Putaran 1')
        ->assertSee('Rotasi / Pindah Bidang');

    // 3. Admin memindahkan/merotasi peserta secara manual ke Bidang Pidsus (Ronde 2)
    $this->actingAs($admin)->post(route('admin.placements.manual', $regD3), [
        'registration_id' => $regD3->id,
        'department' => 'pidsus',
        'start_date' => now()->addDays(14)->toDateString(),
        'end_date' => now()->addDays(28)->toDateString(),
        'notes' => 'Rotasi manual antar bidang ke Pidsus',
    ])->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    $round1->refresh();
    $round2 = PlacementRotation::where('registration_id', $regD3->id)->where('rotation_round', 2)->first();

    expect($round1->status)->toBe('completed')
        ->and($round2)->not->toBeNull()
        ->and($round2->jaksa_id)->toBeNull()
        ->and($round2->department)->toBe('pidsus')
        ->and($round2->status)->toBe('active')
        ->and($round2->assignment_type)->toBe('manual');

    // Halaman placement kini menampilkan Putaran 2
    $this->actingAs($admin)->get(route('admin.placements.index'))
        ->assertOk()
        ->assertSee('Putaran 2');
});

test('semi automatic random picker supports admin jaksa overrides, partial auto assignment, duplicate rollback, and rejects non-hukum assignments', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $period->update(['internship_end_date' => now()->addDays(60)->toDateString()]);

    $magangHukumCat = SubmissionCategory::where('slug', 'magang-hukum')->first();
    $magangNonHukumCat = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $hukumProdi = StudyProgram::where('kategori', 'HUKUM')->first();
    $nonHukumProdi = StudyProgram::where('kategori', 'NON_HUKUM')->first();

    $jaksa1 = JaksaMentor::create([
        'nip' => '199101012020011001',
        'name' => 'Jaksa Semi Auto A, S.H.',
        'department' => 'intel',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);
    $jaksa2 = JaksaMentor::create([
        'nip' => '199101012020011002',
        'name' => 'Jaksa Semi Auto B, S.H.',
        'department' => 'pidum',
        'max_mentee_capacity' => 1,
        'is_active' => true,
    ]);

    // Non-aktifkan Jaksa seeder lain agar hanya jaksa1 & jaksa2 yang tersedia untuk auto-pick deterministik
    JaksaMentor::whereNotIn('id', [$jaksa1->id, $jaksa2->id])->update(['is_active' => false]);

    $createHukumReg = function (string $regNum, string $name) use ($period, $magangHukumCat, $hukumProdi) {
        $u = User::factory()->create(['name' => $name, 'role' => 'pemohon']);
        $r = Registration::create([
            'registration_number' => $regNum,
            'user_id' => $u->id,
            'period_id' => $period->id,
            'category_id' => $magangHukumCat->id,
            'status' => 'disetujui',
            'submitted_at' => now(),
        ]);
        RegistrationPracticeDetail::create([
            'registration_id' => $r->id,
            'study_program_id' => $hukumProdi->id,
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'UGM',
            'semester' => '6',
        ]);

        return $r;
    };

    $regA = $createHukumReg('REG-SEMI-HK-01', 'Mahasiswa Hukum A');
    $regB = $createHukumReg('REG-SEMI-HK-02', 'Mahasiswa Hukum B');
    $regC = $createHukumReg('REG-SEMI-HK-03', 'Mahasiswa Hukum C');

    $nonHukumUser = User::factory()->create(['name' => 'Peserta Non-Hukum Queue', 'role' => 'pemohon']);
    $regNonHukum = Registration::create([
        'registration_number' => 'REG-SEMI-NH-01',
        'user_id' => $nonHukumUser->id,
        'period_id' => $period->id,
        'category_id' => $magangNonHukumCat->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNonHukum->id,
        'study_program_id' => $nonHukumProdi->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN Veteran',
        'semester' => '6',
    ]);

    // 1. Admin mencoba memilih Jaksa yang sama untuk regA dan regB -> rollback penuh, tidak ada rotasi tersimpan
    $this->actingAs($admin)->post(route('admin.placements.random-picker'), [
        'start_date' => now()->toDateString(),
        'duration_days' => 14,
        'selected_registrations' => [$regA->id, $regB->id],
        'assignments' => [
            $regA->id => $jaksa1->id,
            $regB->id => $jaksa1->id,
        ],
    ])->assertRedirect()
        ->assertSessionHas('error');

    expect(PlacementRotation::whereIn('registration_id', [$regA->id, $regB->id])->count())->toBe(0);

    // 2. Admin tidak diperbolehkan menyertakan assignment Jaksa untuk peserta Non-Hukum
    $this->actingAs($admin)->post(route('admin.placements.random-picker'), [
        'start_date' => now()->toDateString(),
        'duration_days' => 14,
        'selected_registrations' => [$regA->id, $regNonHukum->id],
        'assignments' => [
            $regA->id => $jaksa1->id,
            $regNonHukum->id => $jaksa2->id,
        ],
    ])->assertRedirect()
        ->assertSessionHas('error');

    expect(PlacementRotation::where('registration_id', $regNonHukum->id)->count())->toBe(0)
        ->and(PlacementRotation::where('registration_id', $regA->id)->count())->toBe(0);

    // 3. Semi-otomatis: regA dipilih manual ke jaksa2, regB dibiarkan kosong (auto-pick -> jaksa1), regC tidak dicentang (tetap disetujui)
    $this->actingAs($admin)->post(route('admin.placements.random-picker'), [
        'start_date' => now()->toDateString(),
        'duration_days' => 14,
        'selected_registrations' => [$regA->id, $regB->id],
        'assignments' => [
            $regA->id => $jaksa2->id,
            $regB->id => '',
        ],
    ])->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('success');

    $rotA = PlacementRotation::where('registration_id', $regA->id)->where('status', 'active')->first();
    $rotB = PlacementRotation::where('registration_id', $regB->id)->where('status', 'active')->first();

    expect($rotA)->not->toBeNull()
        ->and($rotA->jaksa_id)->toBe($jaksa2->id)
        ->and($rotA->department)->toBe('pidum')
        ->and($rotA->assignment_type)->toBe('manual')
        ->and($rotB)->not->toBeNull()
        ->and($rotB->jaksa_id)->toBe($jaksa1->id)
        ->and($rotB->department)->toBe('intel')
        ->and($rotB->assignment_type)->toBe('random')
        ->and($regA->fresh()->status)->toBe('berlangsung')
        ->and($regB->fresh()->status)->toBe('berlangsung')
        ->and($regC->fresh()->status)->toBe('disetujui');
});

test('opsi A separates placement workspace into dedicated Hukum and Non-Hukum tabs with query, session flash, and department stats', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $period->update(['internship_end_date' => now()->addDays(60)->toDateString()]);

    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->first();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->first();
    $prodiSmk = StudyProgram::where('kategori', StudyProgram::KATEGORI_SMA_SMK)->first();

    $jaksa = JaksaMentor::where('is_active', true)->first();
    // Nonaktifkan sementara semua Jaksa agar auto-rotation saat GET index tidak langsung mengosongkan antrean Hukum
    JaksaMentor::query()->update(['is_active' => false]);

    // 1. Peserta Hukum di antrean (REG-TAB-HK)
    $uHk = User::factory()->create(['name' => 'Salsa Magang Hukum', 'role' => 'pemohon']);
    $regHk = Registration::create([
        'registration_number' => 'REG-TAB-HK-01',
        'user_id' => $uHk->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regHk->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'FH UGM',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);

    // 2. Peserta Non-Hukum di antrean (REG-TAB-NH) dengan 3 peserta
    $uNh = User::factory()->create(['name' => 'Bagas Non-Hukum', 'role' => 'pemohon']);
    $regNh = Registration::create([
        'registration_number' => 'REG-TAB-NH-01',
        'user_id' => $uNh->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNh->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'FE UPN',
        'semester' => '6',
        'jumlah_peserta' => 3,
    ]);

    // 3. Siswa SMK sudah aktif di Bidang Intelijen (2 peserta)
    $uSmk = User::factory()->create(['name' => 'Tania PKL SMK', 'role' => 'pemohon']);
    $regSmk = Registration::create([
        'registration_number' => 'REG-TAB-SMK-01',
        'user_id' => $uSmk->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regSmk->id,
        'study_program_id' => $prodiSmk->id,
        'jenis_program' => 'PKL',
        'asal_instansi' => 'SMK N 1 Sleman',
        'semester' => '4',
        'jumlah_peserta' => 2,
    ]);
    PlacementRotation::create([
        'registration_id' => $regSmk->id,
        'jaksa_id' => null,
        'department' => 'intel',
        'rotation_round' => 1,
        'start_date' => now()->subDays(2)->toDateString(),
        'end_date' => now()->addDays(28)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
        'assigned_by' => $admin->id,
    ]);

    // Default visit -> kedua panel dirender, activeTab default 'hukum'
    $defaultRes = $this->actingAs($admin)->get(route('admin.placements.index'));
    $defaultRes->assertOk()
        ->assertSee('id="placement-tab-hukum"', false)
        ->assertSee('id="placement-tab-non-hukum"', false)
        ->assertSee('id="tab-btn-hukum"', false)
        ->assertSee('id="tab-btn-non-hukum"', false)
        ->assertSee('Magang Hukum (Jaksa Pembimbing)')
        ->assertSee('Non-Hukum &amp; SMA/SMK (Rolling Bidang Manual)', false)
        ->assertSee('Penempatan Jaksa Manual')
        ->assertDontSee('Rolling / Penempatan Bidang Manual')
        ->assertDontSee('bg-amber-50/70', false)
        ->assertSee('Pilih Bidang')
        ->assertSee('Rotasi / Pindah Bidang')
        ->assertSee('Sebaran Peserta Non-Hukum &amp; SMA/SMK Aktif per Bidang / Subbagian', false)
        ->assertSee('Seksi Pengelolaan Barang Bukti &amp; Barang Rampasan (PB3R)', false)
        ->assertSee('[Aktif: Seksi Intelijen]')
        ->assertDontSee('[Aktif: intel]')
        ->assertDontSee('>barang_bukti<', false)
        ->assertDontSee('>barang-bukti<', false)
        ->assertSee('Salsa Magang Hukum')
        ->assertSee('Bagas Non-Hukum')
        ->assertSee('Tania PKL SMK')
        ->assertViewHas('activeTab', 'hukum')
        ->assertViewHas('queuedHukumRegistrations', fn ($c) => $c->contains('id', $regHk->id) && ! $c->contains('id', $regNh->id))
        ->assertViewHas('queuedNonHukumRegistrations', fn ($c) => $c->contains('id', $regNh->id) && ! $c->contains('id', $regHk->id))
        ->assertViewHas('activeNonHukumRotations', fn ($c) => $c->contains('registration_id', $regSmk->id))
        ->assertViewHas('nonHukumDepartmentStats', function ($stats) {
            return ($stats['intel']['active_registrations'] ?? 0) === 1
                && ($stats['intel']['active_participants'] ?? 0) === 2
                && ($stats['pidum']['active_registrations'] ?? -1) === 0;
        });

    // Kunjungan dengan ?tab=non-hukum -> activeTab = 'non-hukum', panel hukum & tombol Random Picker header hidden
    $nonHukumTabRes = $this->actingAs($admin)->get(route('admin.placements.index', ['tab' => 'non-hukum']));
    $nonHukumTabRes->assertOk()
        ->assertViewHas('activeTab', 'non-hukum')
        ->assertSee('id="placement-tab-hukum" role="tabpanel" aria-labelledby="tab-btn-hukum" class="space-y-8 hidden"', false)
        ->assertSee('id="placement-tab-non-hukum" role="tabpanel" aria-labelledby="tab-btn-non-hukum" class="space-y-8 "', false)
        ->assertSee('id="btn-header-random-picker"', false);

    $extractElementClass = function (string $html, string $tag, string $id): string {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        return (string) ($xpath->query("//{$tag}[@id='{$id}']/@class")->item(0)?->nodeValue ?? '');
    };

    expect(preg_split('/\s+/', trim($extractElementClass($nonHukumTabRes->getContent(), 'div', 'header-random-picker-wrapper'))))
        ->toContain('hidden')
        ->and(preg_split('/\s+/', trim($extractElementClass($defaultRes->getContent(), 'div', 'header-random-picker-wrapper'))))
        ->not->toContain('hidden');

    $nonHukumActiveTable = extractPlacementTableStructure($nonHukumTabRes->getContent(), 'placement-tab-non-hukum', 'Tabel Rolling Bidang Aktif');
    expect($nonHukumActiveTable['headers'])->toBe([
        'Peserta & Institusi',
        'Program & Prodi / Jurusan',
        'Bidang / Subbagian Saat Ini',
        'Putaran',
        'Periode Penempatan',
        'Aksi',
    ])
        ->and($nonHukumActiveTable['headers'])->not->toContain('Status')
        ->and($nonHukumActiveTable['rows'])->toHaveCount(1)
        ->and($nonHukumActiveTable['rows'][0])->toHaveCount(6)
        ->and($nonHukumActiveTable['body_text'])
        ->toContain('Tania PKL SMK')
        ->not->toContain('Hari Lagi')
        ->not->toContain('Berakhir Hari Ini')
        ->not->toContain('Lewat ');

    // Submit penempatan manual Non-Hukum -> redirect ke route placements.index dengan session active_placement_tab = 'non-hukum'
    $this->actingAs($admin)->post(route('admin.placements.manual', $regNh), [
        'registration_id' => $regNh->id,
        'department' => 'intel',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(21)->toDateString(),
        'notes' => 'Penempatan Non-Hukum ke Bidang Intelijen',
    ])->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('active_placement_tab', 'non-hukum')
        ->assertSessionHas('success');

    // Follow redirect / subsequent view checks non-hukum stats ter-update (2 registrasi, 2 + 3 = 5 peserta di Intelijen)
    $this->actingAs($admin)->get(route('admin.placements.index'))
        ->assertOk()
        ->assertViewHas('activeTab', 'non-hukum')
        ->assertViewHas('nonHukumDepartmentStats', function ($stats) {
            return ($stats['intel']['active_registrations'] ?? 0) === 2
                && ($stats['intel']['active_participants'] ?? 0) === 5;
        });

    // Submit penempatan manual Magang Hukum -> session active_placement_tab = 'hukum'
    if ($jaksa) {
        JaksaMentor::whereKey($jaksa->id)->update(['is_active' => true]);

        $this->actingAs($admin)->post(route('admin.placements.manual', $regHk), [
            'registration_id' => $regHk->id,
            'jaksa_id' => $jaksa->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
        ])->assertRedirect(route('admin.placements.index'))
            ->assertSessionHas('active_placement_tab', 'hukum')
            ->assertSessionHas('success');
    }
});

test('non-hukum placement stats, dropdown options, and validation sync dynamically with active departments table', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->first();
    $prodiNonHukum = StudyProgram::where('kategori', 'NON_HUKUM')->first();

    Department::create([
        'code' => 'pemulihan_aset',
        'name' => 'Seksi Pemulihan Aset',
        'abbreviation' => 'PAPBB',
        'is_active' => true,
        'sort_order' => 7,
    ]);

    Department::create([
        'code' => 'arsip_nonaktif',
        'name' => 'Subbagian Arsip Nonaktif',
        'abbreviation' => 'AN',
        'is_active' => false,
        'sort_order' => 8,
    ]);

    $uNh = User::factory()->create(['name' => 'Dina Non-Hukum Dinamis', 'role' => 'pemohon']);
    $regNh = Registration::create([
        'registration_number' => 'REG-DYN-DEPT-01',
        'user_id' => $uNh->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNh->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'FE UII',
        'semester' => '6',
        'jumlah_peserta' => 2,
    ]);

    // 1. Bidang aktif baru muncul di dropdown dan kartu sebaran, sedangkan bidang nonaktif tidak muncul
    $this->actingAs($admin)
        ->get(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertOk()
        ->assertViewHas('departmentOptions', function ($options) {
            return ($options['pemulihan_aset'] ?? null) === 'Seksi Pemulihan Aset'
                && ! array_key_exists('arsip_nonaktif', $options);
        })
        ->assertViewHas('nonHukumDepartmentStats', function ($stats) {
            return ($stats['pemulihan_aset']['label'] ?? null) === 'Seksi Pemulihan Aset'
                && ($stats['pemulihan_aset']['active_registrations'] ?? -1) === 0
                && ! array_key_exists('arsip_nonaktif', $stats);
        })
        ->assertSee('<option value="pemulihan_aset">Seksi Pemulihan Aset</option>', false)
        ->assertDontSee('<option value="arsip_nonaktif">', false)
        ->assertSee('Seksi Pemulihan Aset')
        ->assertDontSee('Subbagian Arsip Nonaktif');

    // 2. Bidang nonaktif dan kode tidak terdaftar ditolak oleh validasi penempatan manual
    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $regNh), [
            'registration_id' => $regNh->id,
            'department' => 'arsip_nonaktif',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
        ])
        ->assertSessionHasErrors('department');

    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $regNh), [
            'registration_id' => $regNh->id,
            'department' => 'tidak_terdaftar',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
        ])
        ->assertSessionHasErrors('department');

    expect(PlacementRotation::where('registration_id', $regNh->id)->count())->toBe(0);

    // 3. Penempatan ke bidang aktif baru lolos validasi dan tersimpan
    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $regNh), [
            'registration_id' => $regNh->id,
            'department' => 'pemulihan_aset',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(21)->toDateString(),
            'notes' => 'Penempatan bidang baru dari master departemen',
        ])
        ->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('active_placement_tab', 'non-hukum')
        ->assertSessionHas('success');

    $rotation = PlacementRotation::where('registration_id', $regNh->id)->where('status', 'active')->first();
    expect($rotation)->not->toBeNull()
        ->and($rotation->jaksa_id)->toBeNull()
        ->and($rotation->department)->toBe('pemulihan_aset')
        ->and($rotation->departmentLabel())->toBe('Seksi Pemulihan Aset (PAPBB)')
        ->and($regNh->fresh()->status)->toBe('berlangsung');

    // 4. Kartu sebaran non-hukum menghitung peserta pada bidang baru tersebut
    $this->actingAs($admin)
        ->get(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertOk()
        ->assertViewHas('nonHukumDepartmentStats', function ($stats) {
            return ($stats['pemulihan_aset']['active_registrations'] ?? 0) === 1
                && ($stats['pemulihan_aset']['active_participants'] ?? 0) === 2;
        });

    // 5. Fallback ke JaksaMentor::DEPARTMENTS bila tabel departments kosong
    Department::query()->delete();

    $this->actingAs($admin)
        ->get(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertOk()
        ->assertViewHas('departmentOptions', JaksaMentor::DEPARTMENTS)
        ->assertViewHas('nonHukumDepartmentStats', function ($stats) {
            return array_keys($stats) === array_keys(JaksaMentor::DEPARTMENTS);
        });
});

test('non-hukum placement prioritizes departments by target_quota needs, renders need badges & option labels, and rotates across bidang', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $period->update(['internship_end_date' => now()->addDays(45)->toDateString()]);

    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->first();

    Department::where('slug', 'pembinaan')->update(['target_quota' => 4]);
    Department::where('slug', 'pidsus')->update(['target_quota' => 1]);
    Department::where('slug', 'datun')->update(['target_quota' => 0]);

    // 1 peserta aktif di pembinaan (1/4 -> butuh 3) & 1 peserta aktif di pidsus (1/1 -> terpenuhi)
    $uPembinaan = User::factory()->create(['name' => 'Raka Pembinaan', 'role' => 'pemohon']);
    $regPembinaan = Registration::create([
        'registration_number' => 'REG-NEED-PB-01',
        'user_id' => $uPembinaan->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regPembinaan->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);
    PlacementRotation::create([
        'registration_id' => $regPembinaan->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => now()->subDays(2)->toDateString(),
        'end_date' => now()->addDays(20)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $uPidsus = User::factory()->create(['name' => 'Nadia Pidsus', 'role' => 'pemohon']);
    $regPidsus = Registration::create([
        'registration_number' => 'REG-NEED-PS-01',
        'user_id' => $uPidsus->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regPidsus->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UII',
        'semester' => '6',
        'jumlah_peserta' => 1,
    ]);
    $rotPidsus = PlacementRotation::create([
        'registration_id' => $regPidsus->id,
        'jaksa_id' => null,
        'department' => 'pidsus',
        'rotation_round' => 1,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(20)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $res = $this->actingAs($admin)
        ->get(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertOk()
        ->assertSee('Butuh 3 peserta')
        ->assertSee('Terpenuhi')
        ->assertSee('Fleksibel')
        ->assertSee('1 / 4')
        ->assertSee('1 / 1')
        ->assertSee('Sub Bagian Pembinaan: 1/4 terisi (butuh 3)')
        ->assertSee('Tindak Pidana Khusus: 1/1 terisi (terpenuhi)');

    $stats = $res->viewData('nonHukumDepartmentStats');
    $orderedKeys = array_keys($stats);

    expect($stats['pembinaan'])
        ->slug->toBe('pembinaan')
        ->active_count->toBe(1)
        ->target_quota->toBe(4)
        ->needed_count->toBe(3)
        ->is_need_met->toBeFalse()
        ->priority_status->toBe('butuh')
        ->and($stats['pidsus'])
        ->slug->toBe('pidsus')
        ->active_count->toBe(1)
        ->target_quota->toBe(1)
        ->needed_count->toBe(0)
        ->is_need_met->toBeTrue()
        ->priority_status->toBe('terpenuhi')
        ->and($stats['datun'])
        ->slug->toBe('datun')
        ->target_quota->toBe(0)
        ->needed_count->toBe(0)
        ->is_need_met->toBeFalse()
        ->priority_status->toBe('fleksibel')
        ->and($orderedKeys[0])->toBe('pembinaan')
        ->and(array_search('datun', $orderedKeys, true))->toBeLessThan(array_search('pidsus', $orderedKeys, true));

    // Rotasi peserta Nadia dari Pidsus (terpenuhi) ke Pembinaan (butuh 3)
    $this->actingAs($admin)
        ->post(route('admin.placements.manual', $regPidsus), [
            'registration_id' => $regPidsus->id,
            'department' => 'pembinaan',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'notes' => 'Rotasi berdasarkan kebutuhan bidang Pembinaan',
        ])
        ->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('active_placement_tab', 'non-hukum')
        ->assertSessionHas('success');

    expect($rotPidsus->fresh()->status)->toBe('completed');

    $newRot = PlacementRotation::where('registration_id', $regPidsus->id)
        ->where('status', 'active')
        ->first();
    expect($newRot)->not->toBeNull()
        ->and($newRot->jaksa_id)->toBeNull()
        ->and($newRot->department)->toBe('pembinaan')
        ->and($newRot->rotation_round)->toBe(2);

    $this->actingAs($admin)
        ->get(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertOk()
        ->assertSee('Butuh 2 peserta')
        ->assertSee('Butuh 1 peserta');
});

test('completed rotations pagination filters hukum and non-hukum in database query before paginate', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->first();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->first();
    $jaksa = JaksaMentor::where('is_active', true)->first();

    // 12 rotasi selesai Magang Hukum dengan end_date terbaru
    for ($i = 1; $i <= 12; $i++) {
        $u = User::factory()->create(['name' => "Alumni Hukum {$i}", 'role' => 'pemohon']);
        $r = Registration::create([
            'registration_number' => sprintf('REG-COMP-HK-%02d', $i),
            'user_id' => $u->id,
            'period_id' => $period->id,
            'category_id' => $catHukum->id,
            'status' => 'selesai',
            'submitted_at' => now()->subDays(30),
        ]);
        RegistrationPracticeDetail::create([
            'registration_id' => $r->id,
            'study_program_id' => $prodiHukum->id,
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'UGM',
            'semester' => '6',
        ]);
        PlacementRotation::create([
            'registration_id' => $r->id,
            'jaksa_id' => $jaksa->id,
            'department' => $jaksa->department,
            'rotation_round' => 1,
            'start_date' => now()->subDays(20)->toDateString(),
            'end_date' => now()->subDays($i)->toDateString(),
            'status' => 'completed',
            'assignment_type' => 'random',
        ]);
    }

    // 2 rotasi selesai Non-Hukum dengan end_date lebih lama daripada ke-12 rotasi Hukum
    for ($j = 1; $j <= 2; $j++) {
        $u = User::factory()->create(['name' => "Alumni NonHukum {$j}", 'role' => 'pemohon']);
        $r = Registration::create([
            'registration_number' => sprintf('REG-COMP-NH-%02d', $j),
            'user_id' => $u->id,
            'period_id' => $period->id,
            'category_id' => $catNonHukum->id,
            'status' => 'selesai',
            'submitted_at' => now()->subDays(60),
        ]);
        RegistrationPracticeDetail::create([
            'registration_id' => $r->id,
            'study_program_id' => $prodiNonHukum->id,
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'UPN',
            'semester' => '6',
        ]);
        PlacementRotation::create([
            'registration_id' => $r->id,
            'jaksa_id' => null,
            'department' => 'pembinaan',
            'rotation_round' => 1,
            'start_date' => now()->subDays(50)->toDateString(),
            'end_date' => now()->subDays(30 + $j)->toDateString(),
            'status' => 'completed',
            'assignment_type' => 'manual',
        ]);
    }

    $res = $this->actingAs($admin)
        ->get(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertOk()
        ->assertSee('Alumni NonHukum 1')
        ->assertSee('Alumni NonHukum 2');

    expect($res->viewData('completedHukumRotations')->total())->toBe(12)
        ->and($res->viewData('completedHukumRotations')->count())->toBe(10)
        ->and($res->viewData('completedNonHukumRotations')->total())->toBe(2)
        ->and($res->viewData('completedNonHukumRotations')->count())->toBe(2);
});

test('manual finishInternship closes active rotations, marks registration selesai, notifies applicant, and guards invalid statuses', function () {
    $admin = User::where('role', 'admin')->first();
    $period = Period::where('is_active', true)->first();
    $period->update(['internship_end_date' => now()->addDays(30)->toDateString()]);

    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->first();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->first();
    $jaksa = JaksaMentor::where('is_active', true)->first();

    $uHk = User::factory()->create(['name' => 'Peserta Hukum Selesai Manual', 'role' => 'pemohon']);
    $regHk = Registration::create([
        'registration_number' => 'REG-FINISH-MAN-HK-01',
        'user_id' => $uHk->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regHk->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
    ]);
    $rotHk = PlacementRotation::create([
        'registration_id' => $regHk->id,
        'jaksa_id' => $jaksa->id,
        'department' => $jaksa->department,
        'rotation_round' => 1,
        'start_date' => now()->subDays(3)->toDateString(),
        'end_date' => now()->addDays(11)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $uNh = User::factory()->create(['name' => 'Peserta NonHukum Selesai Manual', 'role' => 'pemohon']);
    $regNh = Registration::create([
        'registration_number' => 'REG-FINISH-MAN-NH-01',
        'user_id' => $uNh->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNh->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
    ]);
    $rotNh = PlacementRotation::create([
        'registration_id' => $regNh->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => now()->subDays(3)->toDateString(),
        'end_date' => now()->addDays(11)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    // Tombol Selesai Putaran dan Selesai Magang tampil pada tabel aktif
    $this->actingAs($admin)
        ->get(route('admin.placements.index'))
        ->assertOk()
        ->assertSee('Selesai Putaran')
        ->assertSee('Selesai Magang')
        ->assertSee('window.confirmAction(this)', false)
        ->assertSee(route('admin.placements.finish-internship', $regHk))
        ->assertSee(route('admin.placements.finish-internship', $regNh));

    // 1. Selesaikan peserta Hukum secara manual
    $this->actingAs($admin)
        ->from(route('admin.placements.index'))
        ->post(route('admin.placements.finish-internship', $regHk))
        ->assertRedirect(route('admin.placements.index'))
        ->assertSessionHas('active_placement_tab', 'hukum')
        ->assertSessionHas('success');

    expect($regHk->fresh()->status)->toBe('selesai')
        ->and($rotHk->fresh()->status)->toBe('completed');

    $notifHk = ApplicantNotification::where('registration_id', $regHk->id)->latest('id')->first();
    expect($notifHk)->not->toBeNull()
        ->and($notifHk->message)->toContain('Selesai');

    // 2. Selesaikan peserta Non-Hukum secara manual
    $this->actingAs($admin)
        ->from(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->post(route('admin.placements.finish-internship', $regNh))
        ->assertRedirect(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertSessionHas('active_placement_tab', 'non-hukum')
        ->assertSessionHas('success');

    expect($regNh->fresh()->status)->toBe('selesai')
        ->and($rotNh->fresh()->status)->toBe('completed');

    // 3. Guard: mengulang finish-internship pada status selesai ditolak informatif
    $this->actingAs($admin)
        ->post(route('admin.placements.finish-internship', $regHk))
        ->assertRedirect()
        ->assertSessionHas('error');

    // 4. Guard: status ditolak dan non-magang ditolak
    $rejectedReg = Registration::create([
        'registration_number' => 'REG-FINISH-REJECTED-01',
        'user_id' => $uHk->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'ditolak',
        'submitted_at' => now(),
    ]);
    $this->actingAs($admin)
        ->post(route('admin.placements.finish-internship', $rejectedReg))
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($rejectedReg->fresh()->status)->toBe('ditolak');

    $activityReg = Registration::create([
        'registration_number' => 'REG-FINISH-ACT-01',
        'user_id' => $uHk->id,
        'period_id' => $period->id,
        'category_id' => $catPenelitian->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationActivityDetail::create([
        'registration_id' => $activityReg->id,
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Riset Non Magang',
        'tanggal_pelaksanaan' => now()->toDateString(),
        'jumlah_peserta' => 1,
        'asal_instansi' => 'UGM',
    ]);
    $this->actingAs($admin)
        ->post(route('admin.placements.finish-internship', $activityReg))
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($activityReg->fresh()->status)->toBe('disetujui');
});

test('completeExpiredInternships and auto-rotate command finish expired disetujui, penempatan with active future rotation, and berlangsung internships', function () {
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->first();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->first();
    $catPenelitian = SubmissionCategory::where('slug', SubmissionCategory::SLUG_PENELITIAN)->first();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->first();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->first();
    $jaksa = JaksaMentor::where('is_active', true)->first();

    $expiredPeriod = Period::create([
        'name' => 'Periode Selesai Kemarin',
        'slug' => 'periode-selesai-kemarin-'.uniqid(),
        'registration_start_at' => now()->subMonths(2),
        'registration_end_at' => now()->subMonth(),
        'internship_start_date' => now()->subMonth()->toDateString(),
        'internship_end_date' => now()->subDay()->toDateString(),
        'is_active' => true,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ]);

    $activePeriod = Period::create([
        'name' => 'Periode Masih Berjalan',
        'slug' => 'periode-masih-berjalan-'.uniqid(),
        'registration_start_at' => now()->subDays(15),
        'registration_end_at' => now()->addDays(15),
        'internship_start_date' => now()->subDays(10)->toDateString(),
        'internship_end_date' => now()->addDays(10)->toDateString(),
        'is_active' => true,
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
    ]);

    // 1. Disetujui pada periode berakhir -> harus otomatis selesai
    $u1 = User::factory()->create(['role' => 'pemohon']);
    $regDisetujui = Registration::create([
        'registration_number' => 'REG-EXP-DISETUJUI',
        'user_id' => $u1->id,
        'period_id' => $expiredPeriod->id,
        'category_id' => $catHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now()->subDays(20),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regDisetujui->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
    ]);

    // 2. Penempatan dengan rotasi masih active dan end_date >= today pada periode berakhir -> harus tutup rotasi & selesai
    $u2 = User::factory()->create(['role' => 'pemohon']);
    $regPenempatan = Registration::create([
        'registration_number' => 'REG-EXP-PENEMPATAN',
        'user_id' => $u2->id,
        'period_id' => $expiredPeriod->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now()->subDays(20),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regPenempatan->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
    ]);
    $activeRotExpiredPeriod = PlacementRotation::create([
        'registration_id' => $regPenempatan->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => now()->subDays(10)->toDateString(),
        'end_date' => now()->addDays(10)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    // 3. Berlangsung pada periode berakhir -> harus otomatis selesai & rotasi aktifnya ditutup
    $u3 = User::factory()->create(['role' => 'pemohon']);
    $regBerlangsung = Registration::create([
        'registration_number' => 'REG-EXP-BERLANGSUNG',
        'user_id' => $u3->id,
        'period_id' => $expiredPeriod->id,
        'category_id' => $catHukum->id,
        'status' => 'berlangsung',
        'submitted_at' => now()->subDays(20),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regBerlangsung->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
    ]);
    $activeRotBerlangsung = PlacementRotation::create([
        'registration_id' => $regBerlangsung->id,
        'jaksa_id' => $jaksa->id,
        'department' => $jaksa->department,
        'rotation_round' => 1,
        'start_date' => now()->subDays(10)->toDateString(),
        'end_date' => now()->addDays(4)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    // 4. Penempatan yang sudah mulai pada periode yang BELUM berakhir -> promosi ke berlangsung & tetap active;
    //    penempatan dengan jadwal mulai mendatang -> tetap penempatan
    $u4 = User::factory()->create(['role' => 'pemohon']);
    $regOngoing = Registration::create([
        'registration_number' => 'REG-ACT-ONGOING',
        'user_id' => $u4->id,
        'period_id' => $activePeriod->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now()->subDays(5),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regOngoing->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UII',
        'semester' => '6',
    ]);
    $rotOngoing = PlacementRotation::create([
        'registration_id' => $regOngoing->id,
        'jaksa_id' => null,
        'department' => 'datun',
        'rotation_round' => 1,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(10)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $u4Future = User::factory()->create(['role' => 'pemohon']);
    $regFutureScheduled = Registration::create([
        'registration_number' => 'REG-ACT-FUTURE',
        'user_id' => $u4Future->id,
        'period_id' => $activePeriod->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now()->subDays(2),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regFutureScheduled->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
    ]);
    $rotFutureScheduled = PlacementRotation::create([
        'registration_id' => $regFutureScheduled->id,
        'jaksa_id' => null,
        'department' => 'intel',
        'rotation_round' => 1,
        'start_date' => now()->addDays(2)->toDateString(),
        'end_date' => now()->addDays(10)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    // 5. Layanan non-magang pada periode berakhir -> tidak disentuh completeExpiredInternships
    $u5 = User::factory()->create(['role' => 'pemohon']);
    $regActivity = Registration::create([
        'registration_number' => 'REG-EXP-PENELITIAN',
        'user_id' => $u5->id,
        'period_id' => $expiredPeriod->id,
        'category_id' => $catPenelitian->id,
        'status' => 'disetujui',
        'submitted_at' => now()->subDays(20),
    ]);
    RegistrationActivityDetail::create([
        'registration_id' => $regActivity->id,
        'jenis_kegiatan' => 'PENELITIAN',
        'judul_kegiatan' => 'Riset Expired Period',
        'tanggal_pelaksanaan' => now()->subDays(5)->toDateString(),
        'jumlah_peserta' => 1,
        'asal_instansi' => 'UGM',
    ]);

    $this->artisan('placements:auto-rotate')
        ->expectsOutputToContain('Magang selesai: 3')
        ->assertExitCode(0);

    expect($regDisetujui->fresh()->status)->toBe('selesai')
        ->and($regPenempatan->fresh()->status)->toBe('selesai')
        ->and($regBerlangsung->fresh()->status)->toBe('selesai')
        ->and($activeRotExpiredPeriod->fresh()->status)->toBe('completed')
        ->and($activeRotBerlangsung->fresh()->status)->toBe('completed')
        ->and($regOngoing->fresh()->status)->toBe('berlangsung')
        ->and($rotOngoing->fresh()->status)->toBe('active')
        ->and($regFutureScheduled->fresh()->status)->toBe('penempatan')
        ->and($rotFutureScheduled->fresh()->status)->toBe('active')
        ->and($regActivity->fresh()->status)->toBe('disetujui');

    foreach ([$regDisetujui, $regPenempatan, $regBerlangsung] as $finishedReg) {
        $notif = ApplicantNotification::where('registration_id', $finishedReg->id)->latest('id')->first();
        expect($notif)->not->toBeNull()
            ->and($notif->message)->toContain('Selesai');
    }
});

test('jaksa mentor store and update reject non-18-digit numeric nip and placement views render input guards', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $jaksa = JaksaMentor::where('is_active', true)->firstOrFail();

    foreach (['1234567890', '19850101201001100A', 'abcdefghijklmnopqr'] as $invalidNip) {
        $this->actingAs($admin)
            ->post(route('admin.jaksa-mentors.store'), [
                'nip' => $invalidNip,
                'name' => 'Jaksa NIP Tidak Valid, S.H.',
                'department' => 'pidum',
                'max_mentee_capacity' => 1,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors([
                'nip' => 'NIP harus terdiri dari tepat 18 digit angka.',
            ]);

        $this->actingAs($admin)
            ->put(route('admin.jaksa-mentors.update', $jaksa), [
                'nip' => $invalidNip,
                'name' => $jaksa->name,
                'department' => $jaksa->department,
                'max_mentee_capacity' => 1,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors([
                'nip' => 'NIP harus terdiri dari tepat 18 digit angka.',
            ]);
    }

    $parseXpath = static function (string $html): DOMXPath {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    };

    $jaksaXpath = $parseXpath(
        $this->actingAs($admin)->get(route('admin.jaksa-mentors.index'))->assertOk()->getContent()
    );
    foreach (['create_nip', 'edit_nip'] as $nipId) {
        $nipInput = $jaksaXpath->query("//input[@id='{$nipId}']")->item(0);
        expect($nipInput?->getAttribute('inputmode'))->toBe('numeric')
            ->and($nipInput?->getAttribute('data-input-guard'))->toBe('digits')
            ->and($nipInput?->getAttribute('minlength'))->toBe('18')
            ->and($nipInput?->getAttribute('maxlength'))->toBe('18')
            ->and($nipInput?->getAttribute('pattern'))->toBe('\d{18}');
    }
    expect($jaksaXpath->query("//input[@id='create_name']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($jaksaXpath->query("//input[@id='edit_name']")->item(0)?->getAttribute('maxlength'))->toBe('255')
        ->and($jaksaXpath->query("//input[@name='search']")->item(0)?->getAttribute('maxlength'))->toBe('150');

    $placementHtml = $this->actingAs($admin)->get(route('admin.placements.index'))->assertOk()->getContent();
    $placementXpath = $parseXpath($placementHtml);
    $durationInput = $placementXpath->query("//input[@id='picker_duration']")->item(0);
    $manualEndDateInput = $placementXpath->query("//input[@id='manual_end_date']")->item(0);
    $manualNotesTextarea = $placementXpath->query("//textarea[@id='manual_notes']")->item(0);

    expect($durationInput?->getAttribute('data-input-guard'))->toBe('integer')
        ->and($durationInput?->getAttribute('step'))->toBe('1')
        ->and($durationInput?->getAttribute('inputmode'))->toBe('numeric')
        ->and($manualEndDateInput?->getAttribute('data-date-min-from'))->toBe('#manual_start_date')
        ->and($manualNotesTextarea?->getAttribute('maxlength'))->toBe('1000')
        ->and($placementHtml)->toContain('endInput.required = !isNonHukum;');
});

test('JaksaMentor user relation resolves soft-deleted user via withTrashed', function () {
    $jaksaUser = User::factory()->create([
        'name' => 'Jaksa Soft Deleted',
        'role' => User::ROLE_ADMIN,
        'is_active' => false,
    ]);

    $jaksa = JaksaMentor::create([
        'user_id' => $jaksaUser->id,
        'nip' => '198801012015011099',
        'name' => 'Jaksa Soft Deleted',
        'department' => 'pidum',
        'max_mentee_capacity' => 1,
        'is_active' => false,
    ]);

    $jaksaUser->delete();

    expect($jaksa->fresh()->user)->not->toBeNull()
        ->and($jaksa->fresh()->user->id)->toBe($jaksaUser->id);
});

/**
 * Ekstrak struktur header, sel baris, dan teks body tabel penempatan berdasarkan tab dan judul kartu.
 *
 * @return array{headers: list<string>, rows: list<list<string>>, colspans: list<string>, body_text: string}
 */
function extractPlacementTableStructure(string $html, string $tabId, string $cardTitleContains): array
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $normalize = static fn (string $text): string => trim((string) preg_replace('/\s+/', ' ', $text));
    $table = $xpath->query(
        "//div[@id='{$tabId}']/div[.//h3[contains(., '{$cardTitleContains}')]]//table"
    )->item(0);

    expect($table)->not->toBeNull("Tabel '{$cardTitleContains}' pada tab '{$tabId}' harus ditemukan.");

    $headers = [];
    foreach ($xpath->query('.//thead//th', $table) as $th) {
        $headers[] = $normalize($th->textContent);
    }

    $rows = [];
    $colspans = [];
    foreach ($xpath->query('.//tbody/tr', $table) as $tr) {
        $cells = [];
        foreach ($xpath->query('./td', $tr) as $td) {
            $cells[] = $normalize($td->textContent);
            $colspan = $td->getAttribute('colspan');
            if ($colspan !== '') {
                $colspans[] = $colspan;
            }
        }
        $rows[] = $cells;
    }

    $tbody = $xpath->query('.//tbody', $table)->item(0);
    $bodyText = $tbody ? $normalize($tbody->textContent) : '';

    return [
        'headers' => $headers,
        'rows' => $rows,
        'colspans' => $colspans,
        'body_text' => $bodyText,
    ];
}

test('non-hukum active rolling table omits Status column, omits day-remaining badges, and uses colspan 6 when empty', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();
    $period->update(['internship_end_date' => now()->addDays(45)->toDateString()]);

    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->firstOrFail();
    $prodiSmk = StudyProgram::where('kategori', StudyProgram::KATEGORI_SMA_SMK)->firstOrFail();
    $jaksa = JaksaMentor::where('is_active', true)->firstOrFail();

    // 1. Saat tabel Rolling Bidang Aktif Non-Hukum kosong: tidak ada kolom Status dan empty-row memakai colspan="6"
    $emptyRes = $this->actingAs($admin)
        ->get(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertOk();

    $emptyTable = extractPlacementTableStructure($emptyRes->getContent(), 'placement-tab-non-hukum', 'Tabel Rolling Bidang Aktif');
    expect($emptyTable['headers'])->toBe([
        'Peserta & Institusi',
        'Program & Prodi / Jurusan',
        'Bidang / Subbagian Saat Ini',
        'Putaran',
        'Periode Penempatan',
        'Aksi',
    ])
        ->and($emptyTable['headers'])->not->toContain('Status')
        ->and($emptyTable['colspans'])->toBe(['6'])
        ->and($emptyTable['colspans'])->not->toContain('7');

    // 2. Saat terdapat rotasi aktif Magang Hukum (Tab 1) dan rotasi aktif Non-Hukum & SMK (Tab 2)
    $uHk = User::factory()->create(['name' => 'Hukum Tetap Sisa Waktu', 'role' => 'pemohon']);
    $regHk = Registration::create([
        'registration_number' => 'REG-TAB1-SISA-01',
        'user_id' => $uHk->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regHk->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'FH UGM',
        'semester' => '6',
    ]);
    PlacementRotation::create([
        'registration_id' => $regHk->id,
        'jaksa_id' => $jaksa->id,
        'department' => $jaksa->department,
        'rotation_round' => 1,
        'start_date' => now()->subDays(7)->toDateString(),
        'end_date' => now()->addDays(7)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $uNhFuture = User::factory()->create(['name' => 'NonHukum End Future', 'role' => 'pemohon']);
    $regNhFuture = Registration::create([
        'registration_number' => 'REG-NH-FUTURE-01',
        'user_id' => $uNhFuture->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNhFuture->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'FEB UGM',
        'semester' => '6',
    ]);
    PlacementRotation::create([
        'registration_id' => $regNhFuture->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => now()->subDays(3)->toDateString(),
        'end_date' => now()->addDays(5)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $uSmkToday = User::factory()->create(['name' => 'SMK End Today', 'role' => 'pemohon']);
    $regSmkToday = Registration::create([
        'registration_number' => 'REG-SMK-TODAY-01',
        'user_id' => $uSmkToday->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regSmkToday->id,
        'study_program_id' => $prodiSmk->id,
        'jenis_program' => 'PKL',
        'asal_instansi' => 'SMK N 2 Depok',
        'semester' => '4',
    ]);
    PlacementRotation::create([
        'registration_id' => $regSmkToday->id,
        'jaksa_id' => null,
        'department' => 'intel',
        'rotation_round' => 1,
        'start_date' => now()->subDays(10)->toDateString(),
        'end_date' => now()->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $activeRes = $this->actingAs($admin)
        ->get(route('admin.placements.index', ['tab' => 'non-hukum']))
        ->assertOk();

    $hukumActiveTable = extractPlacementTableStructure($activeRes->getContent(), 'placement-tab-hukum', 'Tabel Penempatan & Rotasi Jaksa Aktif');
    expect($hukumActiveTable['headers'])->toContain('Sisa Waktu')
        ->and($hukumActiveTable['body_text'])->toContain('7 Hari Lagi');

    $nonHukumActiveTable = extractPlacementTableStructure($activeRes->getContent(), 'placement-tab-non-hukum', 'Tabel Rolling Bidang Aktif');
    expect($nonHukumActiveTable['headers'])->toBe([
        'Peserta & Institusi',
        'Program & Prodi / Jurusan',
        'Bidang / Subbagian Saat Ini',
        'Putaran',
        'Periode Penempatan',
        'Aksi',
    ])
        ->and($nonHukumActiveTable['headers'])->not->toContain('Status')
        ->and($nonHukumActiveTable['rows'])->toHaveCount(2)
        ->and($nonHukumActiveTable['rows'][0])->toHaveCount(6)
        ->and($nonHukumActiveTable['rows'][1])->toHaveCount(6)
        ->and($nonHukumActiveTable['body_text'])
        ->toContain('NonHukum End Future')
        ->toContain('SMK End Today')
        ->not->toContain('Hari Lagi')
        ->not->toContain('Berakhir Hari Ini')
        ->not->toContain('Lewat ');
});

test('admin placements index renders finish-internship url using registration uuid and rejects integer id with 404', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::firstOrFail();
    $period->update(['internship_end_date' => now()->addDays(30)->toDateString()]);
    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->firstOrFail();
    $jaksa = JaksaMentor::where('is_active', true)->firstOrFail();

    $uHk = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    $uNh = User::factory()->create(['role' => 'pemohon', 'is_active' => true]);
    ApplicantProfile::create([
        'user_id' => $uHk->id,
        'applicant_type' => 'mahasiswa',
        'birth_place' => 'Sleman',
        'birth_date' => '2001-05-10',
        'gender' => 'L',
        'address' => 'Jl. Kaliurang KM 5, Sleman',
        'institution_name' => 'UGM',
        'study_program' => 'Ilmu Hukum',
    ]);
    ApplicantProfile::create([
        'user_id' => $uNh->id,
        'applicant_type' => 'mahasiswa',
        'birth_place' => 'Sleman',
        'birth_date' => '2001-06-11',
        'gender' => 'P',
        'address' => 'Jl. Ring Road Utara, Sleman',
        'institution_name' => 'UPN',
        'study_program' => 'Manajemen',
    ]);

    $regHk = Registration::create([
        'registration_number' => 'REG-UUID-PLC-HK-01',
        'user_id' => $uHk->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'berlangsung',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regHk->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
    ]);
    PlacementRotation::create([
        'registration_id' => $regHk->id,
        'jaksa_id' => $jaksa->id,
        'department' => $jaksa->department,
        'rotation_round' => 1,
        'start_date' => now()->subDays(2)->toDateString(),
        'end_date' => now()->addDays(12)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $regNh = Registration::create([
        'registration_number' => 'REG-UUID-PLC-NH-01',
        'user_id' => $uNh->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'penempatan',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNh->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
    ]);
    PlacementRotation::create([
        'registration_id' => $regNh->id,
        'jaksa_id' => null,
        'department' => 'pembinaan',
        'rotation_round' => 1,
        'start_date' => now()->subDays(2)->toDateString(),
        'end_date' => now()->addDays(12)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    $finishHkUrl = route('admin.placements.finish-internship', $regHk);
    $finishNhUrl = route('admin.placements.finish-internship', $regNh);

    expect($finishHkUrl)->toEndWith('/admin/placements/finish-internship/'.$regHk->uuid)
        ->and($finishHkUrl)->not->toEndWith('/admin/placements/finish-internship/'.$regHk->id)
        ->and($finishNhUrl)->toEndWith('/admin/placements/finish-internship/'.$regNh->uuid)
        ->and($finishNhUrl)->not->toEndWith('/admin/placements/finish-internship/'.$regNh->id);

    $this->actingAs($admin)
        ->get(route('admin.placements.index'))
        ->assertOk()
        ->assertSee('action="'.$finishHkUrl.'"', false)
        ->assertSee('action="'.$finishNhUrl.'"', false)
        ->assertDontSee('action="'.url('/admin/placements/finish-internship/'.$regHk->id).'"', false)
        ->assertDontSee('action="'.url('/admin/placements/finish-internship/'.$regNh->id).'"', false);

    $this->actingAs($admin)->post("/admin/placements/finish-internship/{$regHk->id}")->assertNotFound();
    $this->actingAs($admin)->post("/admin/placements/finish-internship/{$regNh->id}")->assertNotFound();
});

test('automatic status lifecycle: future start_date stays penempatan then upgrades to berlangsung without duplicate notification, while today/past starts berlangsung immediately and auto-rotates round 2', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();
    $period->update(['internship_end_date' => now()->addDays(60)->toDateString()]);

    $catHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->firstOrFail();
    $prodiHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_HUKUM)->firstOrFail();
    $prodiNonHukum = StudyProgram::where('kategori', StudyProgram::KATEGORI_NON_HUKUM)->firstOrFail();

    $jaksas = JaksaMentor::where('is_active', true)->take(3)->get();
    $jaksaA = $jaksas[0];
    $jaksaB = $jaksas[1];
    $jaksaC = $jaksas[2];
    JaksaMentor::whereNotIn('id', [$jaksaA->id, $jaksaB->id, $jaksaC->id])->update(['is_active' => false]);

    // 1. start_date > today (Hukum & Non-Hukum) -> status 'penempatan', lalu saat tanggal tiba & processAutomaticRotations() -> 'berlangsung' tanpa duplikasi
    $futureHukumUser = User::factory()->create(['role' => 'pemohon']);
    $regFutureHukum = Registration::create([
        'registration_number' => 'REG-AUTO-FUT-HK',
        'user_id' => $futureHukumUser->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regFutureHukum->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UGM',
        'semester' => '6',
    ]);

    $futureNonHukumUser = User::factory()->create(['role' => 'pemohon']);
    $regFutureNonHukum = Registration::create([
        'registration_number' => 'REG-AUTO-FUT-NH',
        'user_id' => $futureNonHukumUser->id,
        'period_id' => $period->id,
        'category_id' => $catNonHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regFutureNonHukum->id,
        'study_program_id' => $prodiNonHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UPN',
        'semester' => '6',
    ]);

    $futureStart = now()->addDays(4)->startOfDay();

    $this->actingAs($admin)->post(route('admin.placements.manual', $regFutureHukum), [
        'jaksa_id' => $jaksaA->id,
        'start_date' => $futureStart->toDateString(),
        'end_date' => $futureStart->copy()->addDays(14)->toDateString(),
    ])->assertRedirect(route('admin.placements.index'));

    $this->actingAs($admin)->post(route('admin.placements.manual', $regFutureNonHukum), [
        'department' => 'datun',
        'start_date' => $futureStart->toDateString(),
        'end_date' => $futureStart->copy()->addDays(21)->toDateString(),
    ])->assertRedirect(route('admin.placements.index'));

    expect($regFutureHukum->fresh()->status)->toBe('penempatan')
        ->and($regFutureNonHukum->fresh()->status)->toBe('penempatan')
        ->and(ApplicantNotification::where('registration_id', $regFutureHukum->id)->count())->toBe(1)
        ->and(ApplicantNotification::where('registration_id', $regFutureNonHukum->id)->count())->toBe(1);

    // Sebelum tanggal mulai tiba, processAutomaticRotations(now()) tetap mempertahankan 'penempatan'
    $service = app(RotationPickerService::class);
    $service->processAutomaticRotations(now());

    expect($regFutureHukum->fresh()->status)->toBe('penempatan')
        ->and($regFutureNonHukum->fresh()->status)->toBe('penempatan');

    // Saat tanggal mulai tiba -> otomatis naik menjadi 'berlangsung' tanpa notifikasi tambahan
    $service->processAutomaticRotations($futureStart);

    expect($regFutureHukum->fresh()->status)->toBe('berlangsung')
        ->and($regFutureNonHukum->fresh()->status)->toBe('berlangsung')
        ->and(ApplicantNotification::where('registration_id', $regFutureHukum->id)->count())->toBe(1)
        ->and(ApplicantNotification::where('registration_id', $regFutureNonHukum->id)->count())->toBe(1);

    // 2. start_date <= today -> langsung 'berlangsung' dengan 1 notifikasi berisi detail Jaksa/Bidang
    $nowHukumUser = User::factory()->create(['role' => 'pemohon']);
    $regNowHukum = Registration::create([
        'registration_number' => 'REG-AUTO-NOW-HK',
        'user_id' => $nowHukumUser->id,
        'period_id' => $period->id,
        'category_id' => $catHukum->id,
        'status' => 'disetujui',
        'submitted_at' => now(),
    ]);
    RegistrationPracticeDetail::create([
        'registration_id' => $regNowHukum->id,
        'study_program_id' => $prodiHukum->id,
        'jenis_program' => 'MAGANG',
        'asal_instansi' => 'UII',
        'semester' => '6',
    ]);

    $this->actingAs($admin)->post(route('admin.placements.manual', $regNowHukum), [
        'jaksa_id' => $jaksaB->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
    ])->assertRedirect(route('admin.placements.index'));

    $nowNotifs = ApplicantNotification::where('registration_id', $regNowHukum->id)->get();
    $nowRot = $regNowHukum->activeRotation()->firstOrFail();
    expect($regNowHukum->fresh()->status)->toBe('berlangsung')
        ->and($nowNotifs)->toHaveCount(1)
        ->and($nowNotifs->first()->message)
        ->toContain($jaksaB->name)
        ->toContain($nowRot->departmentLabel());

    // 3. Saat rotasi Ronde 1 peserta berstatus 'berlangsung' kedaluwarsa -> otomatis masuk antrean & dirotasi ke Ronde 2
    $nowRot->forceFill([
        'start_date' => now()->subDays(16)->toDateString(),
        'end_date' => now()->subDay()->toDateString(),
    ])->saveQuietly();
    $jaksaA->update(['is_active' => false]);

    $service->processAutomaticRotations(now());

    $round2 = PlacementRotation::where('registration_id', $regNowHukum->id)
        ->where('status', 'active')
        ->first();

    expect($nowRot->fresh()->status)->toBe('completed')
        ->and($round2)->not->toBeNull()
        ->and($round2->rotation_round)->toBe(2)
        ->and($round2->jaksa_id)->toBe($jaksaC->id)
        ->and($regNowHukum->fresh()->status)->toBe('berlangsung')
        ->and(ApplicantNotification::where('registration_id', $regNowHukum->id)->count())->toBe(2);
});
