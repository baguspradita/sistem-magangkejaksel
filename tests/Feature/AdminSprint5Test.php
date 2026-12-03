<?php

use App\Http\Controllers\Admin\StaffUserController;
use App\Models\ApplicantProfile;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

// Helper untuk membuat pendaftar sampel
function createSprint5Registration(string $name, string $institution, string $status, ?string $department = null): Registration
{
    $period = Period::where('is_active', true)->first() ?? Period::first();
    $category = SubmissionCategory::first();

    $user = User::factory()->create([
        'name' => $name,
        'email' => strtolower(str_replace(' ', '.', $name)).'@kampus.ac.id',
        'role' => 'pemohon',
        'is_active' => true,
    ]);

    ApplicantProfile::create([
        'user_id' => $user->id,
        'applicant_type' => 'mahasiswa',
        'birth_place' => 'Sleman',
        'birth_date' => '2002-01-15',
        'gender' => 'L',
        'address' => 'Jl. Kaliurang KM 7, Sleman',
        'emergency_contact_name' => 'Wali',
        'emergency_contact_phone' => '081299887766',
        'institution_name' => $institution,
        'nim_nisn' => '21/HK/'.rand(1000, 9999),
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
        'gpa' => 3.75,
    ]);

    $reg = Registration::create([
        'registration_number' => 'REG-'.rand(10000, 99999),
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => $status,
        'submitted_at' => now(),
    ]);

    if ($department) {
        $jaksa = JaksaMentor::where('department', $department)->first() ?? JaksaMentor::create([
            'nip' => '19'.rand(1000000000000000, 9999999999999999),
            'name' => 'Jaksa '.ucfirst($department),
            'department' => $department,
            'max_mentee_capacity' => 1,
            'is_active' => true,
        ]);

        $admin = User::where('role', 'admin')->first();

        PlacementRotation::create([
            'registration_id' => $reg->id,
            'jaksa_id' => $jaksa->id,
            'rotation_round' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'status' => 'active',
            'assignment_type' => 'manual',
            'assigned_by' => $admin->id,
        ]);
    }

    return $reg;
}

/*
|--------------------------------------------------------------------------
| 1. DASHBOARD ANALYTICS (Layar 10 Mockup)
|--------------------------------------------------------------------------
*/

test('guest is redirected to login when accessing admin dashboard', function () {
    $this->get(route('admin.dashboard'))->assertRedirect('/login');
});

test('admin can view executive dashboard with 4 summary conditions and department distribution', function () {
    $admin = User::where('role', 'admin')->first();

    // Buat data dengan berbagai status dan seksi
    createSprint5Registration('Aulia Rahma', 'Universitas Gadjah Mada', 'diajukan');
    createSprint5Registration('Bima Pratama', 'Universitas Islam Indonesia', 'perlu_perbaikan');
    createSprint5Registration('Citra Lestari', 'Universitas Atma Jaya', 'terverifikasi');
    createSprint5Registration('Doni Saputra', 'Universitas Negeri Yogyakarta', 'berlangsung', 'pidum');
    createSprint5Registration('Eka Wahyu', 'Universitas Sanata Dharma', 'berlangsung', 'pidsus');

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Dashboard Utama')
        ->assertSee('Diajukan')
        ->assertSee('Perlu Perbaikan')
        ->assertSee('Terverifikasi')
        ->assertSee('Berlangsung')
        ->assertSee('Pendaftar per bidang')
        ->assertSee('Pidana Umum')
        ->assertSee('Pidana Khusus')
        ->assertSee('Perdata dan TUN')
        ->assertSee('Intelijen')
        ->assertSee('Pengelolaan Barang Bukti & PB3R')
        ->assertSee('Monitoring Kuota')
        ->assertSee('Pendaftar terbaru')
        ->assertSee('Aulia Rahma')
        ->assertSee('Bima Pratama')
        ->assertSee('Citra Lestari');
});

test('dashboard can filter metrics and registrations by period', function () {
    $admin = User::where('role', 'admin')->first();
    $periods = Period::all();
    $firstPeriod = $periods->first();

    $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period_id' => $firstPeriod->id]));

    $response->assertOk()
        ->assertSee($firstPeriod->name);
});

test('dashboard removes all-periods filter and defaults period_id=all safely to active period', function () {
    $admin = User::where('role', 'admin')->first();
    $activePeriod = Period::where('is_active', true)->first();

    $inactivePeriod = Period::create([
        'name' => 'Gelombang Lampau 2025',
        'slug' => 'gelombang-lampau-2025',
        'registration_start_at' => now()->subMonths(7),
        'registration_end_at' => now()->subMonths(6),
        'internship_start_date' => now()->subMonths(6),
        'internship_end_date' => now()->subMonths(3),
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
        'is_active' => false,
    ]);

    createSprint5Registration('Peserta Aktif', 'UGM', 'diajukan');
    $regInactive = createSprint5Registration('Peserta Lama', 'UII', 'diajukan');
    $regInactive->update(['period_id' => $inactivePeriod->id]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period_id' => 'all']));

    $response->assertOk()
        ->assertDontSee('Semua Periode Gelombang')
        ->assertSee($activePeriod->name)
        ->assertSee('Peserta Aktif')
        ->assertDontSee('Peserta Lama')
        ->assertViewHas('selectedPeriod', fn ($selected) => $selected?->id === $activePeriod->id);
});

test('dashboard shows empty state cleanly when no periods exist', function () {
    $admin = User::where('role', 'admin')->first();
    Registration::query()->delete();
    Period::query()->delete();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Tidak Ada Periode')
        ->assertSee('Belum ada periode')
        ->assertViewHas('dualPool', function ($dualPool) {
            return $dualPool['hukum_capacity'] === 0
                && $dualPool['hukum_filled'] === 0
                && $dualPool['non_hukum_capacity'] === 0
                && $dualPool['non_hukum_filled'] === 0;
        });
});

/*
|--------------------------------------------------------------------------
| 2. MODUL LAPORAN & EKSPOR DATA (Layar 15 Mockup)
|--------------------------------------------------------------------------
*/

test('guest and non-admin cannot access report module', function () {
    $this->get(route('admin.reports.index'))->assertRedirect('/login');

    $pemohon = User::where('role', 'pemohon')->first();
    $this->actingAs($pemohon)->get(route('admin.reports.index'))->assertForbidden();
});

test('admin can view report preview with multi-criteria filters', function () {
    $admin = User::where('role', 'admin')->first();
    createSprint5Registration('Dewi Sartika', 'Universitas Atma Jaya', 'diajukan');

    $response = $this->actingAs($admin)->get(route('admin.reports.index'));

    $response->assertOk()
        ->assertSee('Laporan & Rekapitulasi Data', false)
        ->assertSee('Filter Rekapitulasi Data')
        ->assertSee('Periode Gelombang')
        ->assertSee('Kategori Pengajuan')
        ->assertSee('Bidang Kejaksaan')
        ->assertSee('Status Pendaftaran')
        ->assertSee('Tampilkan Pratinjau')
        ->assertDontSee('Ekspor Excel')
        ->assertSee('Cetak Dokumen PDF')
        ->assertSee('Penempatan</option>', false)
        ->assertSee('Terverifikasi</option>', false)
        ->assertSee('Berlangsung</option>', false)
        ->assertDontSee('Terverifikasi (Diterima)')
        ->assertDontSee('Aktif Berlangsung')
        ->assertDontSee('Pilihan Aksi / Format Ekspor')
        ->assertDontSee('Rentang Tanggal Masuk')
        ->assertDontSee('Penempatan Jaksa</option>', false)
        ->assertDontSee('Ekspor Laporan')
        ->assertSee('Pratinjau Data Laporan')
        ->assertSee('Dewi Sartika');
});

test('admin can filter reports by status and institution', function () {
    $admin = User::where('role', 'admin')->first();
    createSprint5Registration('Mahasiswa UGM', 'Universitas Gadjah Mada', 'diajukan');
    createSprint5Registration('Mahasiswa UNY', 'Universitas Negeri Yogyakarta', 'terverifikasi');

    $response = $this->actingAs($admin)->get(route('admin.reports.index', [
        'institution' => 'Gadjah Mada',
        'status' => 'diajukan',
    ]));

    $response->assertOk()
        ->assertSee('Mahasiswa UGM')
        ->assertDontSee('Mahasiswa UNY');
});

test('excel csv report export endpoint returns 404 and format=excel renders normal report view', function () {
    $admin = User::where('role', 'admin')->first();
    createSprint5Registration('Fajar Pratama', 'Universitas Diponegoro', 'berlangsung', 'datun');

    $this->actingAs($admin)
        ->get('/admin/reports/export-excel')
        ->assertNotFound();

    $response = $this->actingAs($admin)->get(route('admin.reports.index', ['format' => 'excel']));

    $response->assertOk()
        ->assertViewIs('admin.reports.index')
        ->assertSee('Laporan & Rekapitulasi Data', false)
        ->assertSee('Fajar Pratama');

    expect((string) $response->headers->get('Content-Type'))->not->toContain('text/csv');
});

test('admin can view printable report with official letterhead and signature block', function () {
    $admin = User::where('role', 'admin')->first();
    createSprint5Registration('Gita Gutawa', 'Universitas Sebelas Maret', 'terverifikasi');
    createSprint5Registration('Hendra Revisi', 'Universitas Muhammadiyah Yogyakarta', 'perlu_perbaikan');

    $response = $this->actingAs($admin)->get(route('admin.reports.print'));

    $response->assertOk()
        ->assertSee('Kejaksaan Republik Indonesia')
        ->assertSee('Kejaksaan Tinggi Daerah Istimewa Yogyakarta')
        ->assertSee('Kejaksaan Negeri Sleman')
        ->assertSee('Laporan Rekapitulasi Pendaftaran', false)
        ->assertSee('An. KEPALA KEJAKSAAN NEGERI SLEMAN')
        ->assertSee('Gita Gutawa')
        ->assertSee('Terverifikasi')
        ->assertSee('Perlu Perbaikan')
        ->assertDontSee('perlu perbaikan')
        ->assertDontSee('>NIK<', false);
});

/*
|--------------------------------------------------------------------------
| 4. MANAJEMEN PENGGUNA STAF & RBAC (Layar 16 Mockup)
|--------------------------------------------------------------------------
*/

test('guest and non-admin cannot access staff management', function () {
    $this->get(route('admin.staff.index'))->assertRedirect('/login');

    $pemohon = User::where('role', User::ROLE_PEMOHON)->first();
    $this->actingAs($pemohon)->get(route('admin.staff.index'))->assertForbidden();
});

test('regular admin receives 403 on all staff management routes but retains access to operational and master data modules', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->first();
    $otherStaff = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
    ]);

    // Seluruh endpoint manajemen staf wajib ditolak 403 bagi admin biasa
    $this->actingAs($admin)->get(route('admin.staff.index'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'Ilegal Admin Buat',
        'email' => 'ilegal.buat@kejaksaan.go.id',
        'role' => 'admin',
        'password' => 'SlemanRahasia123',
    ])->assertForbidden();
    $this->actingAs($admin)->patch(route('admin.staff.update-role', $otherStaff), [
        'role' => User::ROLE_SUPER_ADMIN,
    ])->assertForbidden();
    $this->actingAs($admin)->post(route('admin.staff.toggle-status', $otherStaff))->assertForbidden();
    $this->actingAs($admin)->patch(route('admin.staff.toggle-status', $otherStaff))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.staff.reset-password', $otherStaff))->assertForbidden();
    $this->actingAs($admin)->delete(route('admin.staff.destroy', $otherStaff))->assertForbidden();

    expect(User::where('email', 'ilegal.buat@kejaksaan.go.id')->exists())->toBeFalse()
        ->and($otherStaff->fresh()->deleted_at)->toBeNull();

    // Admin biasa tetap dapat mengakses seluruh modul operasional dan master data
    foreach ([
        route('admin.dashboard'),
        route('admin.verifications.index'),
        route('admin.registrations.index'),
        route('admin.placements.index'),
        route('admin.periods.index'),
        route('admin.categories.index'),
        route('admin.departments.index'),
        route('admin.study-programs.index'),
        route('admin.document-types.index'),
        route('admin.documents.index'),
        route('admin.jaksa-mentors.index'),
        route('admin.reports.index'),
    ] as $allowedUrl) {
        $this->actingAs($admin)->get($allowedUrl)->assertOk();
    }
});

test('super admin can view staff management index with user list and role badges', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();
    $regularAdmin = User::where('role', User::ROLE_ADMIN)->first();

    $response = $this->actingAs($superAdmin)->get(route('admin.staff.index'));

    $response->assertOk()
        ->assertSee('Pengguna dan Role')
        ->assertSee('Tambah Pengguna Staf')
        ->assertSee('Daftar Pengguna Staf')
        ->assertSee('Simpan Pengguna')
        ->assertSee('Super Admin')
        ->assertSee('window.confirmAction', false)
        ->assertSee(route('admin.staff.update-role', $regularAdmin), false)
        ->assertSee(route('admin.staff.destroy', $regularAdmin), false)
        ->assertSee($superAdmin->name)
        ->assertSee($superAdmin->email)
        ->assertSee($regularAdmin->name)
        ->assertSee($regularAdmin->email);
});

test('super admin can add admin and super_admin staff users with must_change_password flag set to true', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

    $adminPayload = [
        'name' => 'Admin Bimbingan Baru, S.H.',
        'email' => 'admin.baru@kejaksaan.go.id',
        'role' => User::ROLE_ADMIN,
        'phone_number' => '081234567899',
        'password' => 'SlemanRahasia123',
        'is_active' => '1',
    ];

    $this->actingAs($superAdmin)->post(route('admin.staff.store'), $adminPayload)
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success');

    $newAdmin = User::where('email', 'admin.baru@kejaksaan.go.id')->first();
    expect($newAdmin)->not->toBeNull()
        ->and($newAdmin->name)->toBe('Admin Bimbingan Baru, S.H.')
        ->and($newAdmin->role)->toBe(User::ROLE_ADMIN)
        ->and($newAdmin->must_change_password)->toBeTrue()
        ->and($newAdmin->is_active)->toBeTrue()
        ->and(Hash::check('SlemanRahasia123', $newAdmin->password))->toBeTrue();

    $superAdminPayload = [
        'name' => 'Super Admin Kedua, S.H.',
        'email' => 'super.kedua@kejaksaan.go.id',
        'role' => User::ROLE_SUPER_ADMIN,
        'phone_number' => '081234567888',
        'password' => 'SlemanRahasia456',
        'is_active' => '1',
    ];

    $this->actingAs($superAdmin)->post(route('admin.staff.store'), $superAdminPayload)
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success');

    $newSuperAdmin = User::where('email', 'super.kedua@kejaksaan.go.id')->first();
    expect($newSuperAdmin)->not->toBeNull()
        ->and($newSuperAdmin->role)->toBe(User::ROLE_SUPER_ADMIN)
        ->and($newSuperAdmin->isSuperAdmin())->toBeTrue()
        ->and($newSuperAdmin->isAdmin())->toBeTrue()
        ->and($newSuperAdmin->must_change_password)->toBeTrue();
});

test('submitting invalid or legacy role to staff store fails validation', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

    $this->actingAs($superAdmin)->post(route('admin.staff.store'), [
        'name' => 'Jaksa Ilegal',
        'email' => 'jaksa.ilegal@kejaksaan.go.id',
        'role' => 'jaksa',
        'password' => 'SlemanRahasia123',
    ])->assertSessionHasErrors('role');

    $this->actingAs($superAdmin)->post(route('admin.staff.store'), [
        'name' => 'Pimpinan Ilegal',
        'email' => 'pimpinan.ilegal@kejaksaan.go.id',
        'role' => 'pimpinan',
        'password' => 'SlemanRahasia123',
    ])->assertSessionHasErrors('role');

    $this->actingAs($superAdmin)->post(route('admin.staff.store'), [
        'name' => 'Pemohon Ilegal',
        'email' => 'pemohon.ilegal@kejaksaan.go.id',
        'role' => User::ROLE_PEMOHON,
        'password' => 'SlemanRahasia123',
    ])->assertSessionHasErrors('role');
});

test('super admin can update staff role and is protected from self-demotion and demoting last super admin', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();
    $staff = User::where('role', User::ROLE_ADMIN)->first();
    $pemohon = User::where('role', User::ROLE_PEMOHON)->first();

    // Promosikan admin menjadi super_admin
    $this->actingAs($superAdmin)
        ->patch(route('admin.staff.update-role', $staff), ['role' => User::ROLE_SUPER_ADMIN])
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success');
    expect($staff->fresh()->role)->toBe(User::ROLE_SUPER_ADMIN);

    // Turunkan kembali menjadi admin
    $this->actingAs($superAdmin)
        ->patch(route('admin.staff.update-role', $staff), ['role' => User::ROLE_ADMIN])
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success');
    expect($staff->fresh()->role)->toBe(User::ROLE_ADMIN);

    // Tidak bisa menurunkan role diri sendiri (juga menjadi super_admin aktif terakhir)
    $this->actingAs($superAdmin)
        ->patch(route('admin.staff.update-role', $superAdmin), ['role' => User::ROLE_ADMIN])
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('error');
    expect($superAdmin->fresh()->role)->toBe(User::ROLE_SUPER_ADMIN);

    // Tidak bisa mengubah role pemohon melalui manajemen staf
    $this->actingAs($superAdmin)
        ->patch(route('admin.staff.update-role', $pemohon), ['role' => User::ROLE_ADMIN])
        ->assertForbidden();
});

test('super admin can toggle staff user status', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

    $targetStaff = User::factory()->create([
        'name' => 'Staf Dinonaktifkan',
        'email' => 'staf.nonaktif@kejaksaan.go.id',
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
    ]);

    // Nonaktifkan
    $response = $this->actingAs($superAdmin)->post(route('admin.staff.toggle-status', $targetStaff));
    $response->assertRedirect(route('admin.staff.index'));
    expect($targetStaff->fresh()->is_active)->toBeFalse();

    // Aktifkan kembali
    $this->actingAs($superAdmin)->post(route('admin.staff.toggle-status', $targetStaff));
    expect($targetStaff->fresh()->is_active)->toBeTrue();
});

test('super admin cannot deactivate themselves', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

    $response = $this->actingAs($superAdmin)->post(route('admin.staff.toggle-status', $superAdmin));

    $response->assertSessionHas('error');
    expect($superAdmin->fresh()->is_active)->toBeTrue();
});

test('super admin can reset staff password to default with must_change_password flag', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

    $staff = User::factory()->create([
        'name' => 'Staf Lupa Password',
        'email' => 'staf.lupa@kejaksaan.go.id',
        'role' => User::ROLE_ADMIN,
        'password' => Hash::make('passwordLama123'),
        'must_change_password' => false,
        'is_active' => true,
    ]);

    $response = $this->actingAs($superAdmin)->post(route('admin.staff.reset-password', $staff));

    $response->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success')
        ->assertSessionHas('temp_password');

    $staff->refresh();
    expect($staff->must_change_password)->toBeTrue();
    $temp = session('temp_password')['password'];
    expect(Hash::check($temp, $staff->password))->toBeTrue();
    expect(Hash::check('passwordLama123', $staff->password))->toBeFalse();
    expect(Hash::check('KejariSleman2026!', $staff->password))->toBeFalse();
});

test('super admin can soft delete resigned staff without losing verification, placement, or registration history', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

    $resignStaff = User::factory()->create([
        'name' => 'Staf Resign Teladan, S.H.',
        'email' => 'staf.resign@kejaksaan.go.id',
        'role' => User::ROLE_ADMIN,
        'password' => Hash::make('ResignAman123'),
        'must_change_password' => false,
        'is_active' => true,
    ]);

    // Simulasikan sesi aktif di tabel sessions
    DB::table('sessions')->insert([
        'id' => 'sess-resign-001',
        'user_id' => $resignStaff->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PestTestAgent',
        'payload' => base64_encode('test'),
        'last_activity' => now()->timestamp,
    ]);

    // Buat riwayat verifikasi dokumen & penempatan rotasi oleh staf tersebut
    $registration = createSprint5Registration('Peserta Audit Riwayat', 'Universitas Gadjah Mada', 'penempatan', 'pidum');
    $docType = DocumentType::first();

    $doc = RegistrationDocument::create([
        'registration_id' => $registration->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/audit-test.pdf',
        'original_name' => 'audit-test.pdf',
        'file_size_kb' => 256,
        'file_extension' => 'pdf',
        'status' => 'sah',
        'verified_by' => $resignStaff->id,
        'verified_at' => now()->subDay(),
    ]);

    $rotation = $registration->rotations()->first();
    $rotation->update(['assigned_by' => $resignStaff->id]);

    // Super admin menghapus akun staf resign
    $deleteResponse = $this->actingAs($superAdmin)->delete(route('admin.staff.destroy', $resignStaff));
    $deleteResponse->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success');

    // 1. Akun berstatus soft-deleted & nonaktif, sesi terhapus, hilang dari daftar aktif
    expect(User::find($resignStaff->id))->toBeNull();
    $trashedStaff = User::withTrashed()->find($resignStaff->id);
    expect($trashedStaff)->not->toBeNull()
        ->and($trashedStaff->deleted_at)->not->toBeNull()
        ->and($trashedStaff->is_active)->toBeFalse();
    expect(DB::table('sessions')->where('user_id', $resignStaff->id)->exists())->toBeFalse();

    $this->actingAs($superAdmin)->get(route('admin.staff.index'))
        ->assertOk()
        ->assertDontSee('staf.resign@kejaksaan.go.id');

    // 2. Akun staf yang sudah dihapus gagal login & ditolak saat mengakses backoffice
    $this->post('/logout');
    $this->assertGuest();

    $this->post('/login', [
        'email' => 'staf.resign@kejaksaan.go.id',
        'password' => 'ResignAman123',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($trashedStaff)->get(route('admin.dashboard'))->assertForbidden();

    // 3. Riwayat verifikasi & penempatan tetap utuh 100% dan nama staf tetap terbaca via withTrashed()
    $freshDoc = RegistrationDocument::find($doc->id);
    $freshRotation = PlacementRotation::find($rotation->id);
    expect($freshDoc->verified_by)->toBe($resignStaff->id)
        ->and($freshDoc->verifiedBy)->not->toBeNull()
        ->and($freshDoc->verifiedBy->name)->toBe('Staf Resign Teladan, S.H.')
        ->and($freshDoc->verifier?->name)->toBe('Staf Resign Teladan, S.H.');
    expect($freshRotation->assigned_by)->toBe($resignStaff->id)
        ->and($freshRotation->assignedBy)->not->toBeNull()
        ->and($freshRotation->assignedBy->name)->toBe('Staf Resign Teladan, S.H.');

    // Halaman detail pendaftar & verifikasi tetap menampilkan nama verifikator/penempat dengan aman
    $this->actingAs($superAdmin)->get(route('admin.registrations.show', $registration))
        ->assertOk()
        ->assertSee('Staf Resign Teladan, S.H.');
    $this->actingAs($superAdmin)->get(route('admin.verifications.show', $registration))
        ->assertOk()
        ->assertSee('Staf Resign Teladan, S.H.');

    // Relasi Registration::user() juga tetap terbaca bila user di-soft-delete
    $applicant = $registration->user;
    $applicant->update(['is_active' => false]);
    $applicant->delete();
    expect(Registration::find($registration->id)->user?->name)->toBe('Peserta Audit Riwayat');
});

test('staff deletion blocks self-deletion, pemohon deletion, and deleting last active super_admin', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();
    $pemohon = User::where('role', User::ROLE_PEMOHON)->first();

    // 1. Tidak bisa menghapus diri sendiri
    $this->actingAs($superAdmin)
        ->delete(route('admin.staff.destroy', $superAdmin))
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('error');
    expect(User::find($superAdmin->id))->not->toBeNull();

    // 2. Tidak bisa menghapus akun pemohon melalui endpoint manajemen staf
    $this->actingAs($superAdmin)
        ->delete(route('admin.staff.destroy', $pemohon))
        ->assertForbidden();
    expect(User::find($pemohon->id))->not->toBeNull();

    // 3. Tidak bisa menghapus super_admin aktif terakhir walaupun ada super_admin lain yang nonaktif
    $inactiveSuperAdmin = User::factory()->create([
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => false,
    ]);
    $this->actingAs($inactiveSuperAdmin);
    $controller = app(StaffUserController::class);
    $controller->destroy($superAdmin);
    expect(session('error'))->toContain('Super Admin aktif terakhir')
        ->and(User::find($superAdmin->id))->not->toBeNull();

    // Tetapi jika ada >= 2 super_admin aktif, super_admin lain dapat dihapus
    $secondActiveSuperAdmin = User::factory()->create([
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);
    $this->actingAs($superAdmin)
        ->delete(route('admin.staff.destroy', $secondActiveSuperAdmin))
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success');
    expect(User::withTrashed()->find($secondActiveSuperAdmin->id)->trashed())->toBeTrue();
});

test('super admin cannot reset own password and deactivating or resetting clears remember_token and blocks password change route', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();
    $oldHash = $superAdmin->password;

    // 1. Self-reset password diblokir di controller dan form tidak dirender untuk diri sendiri
    $this->actingAs($superAdmin)
        ->get(route('admin.staff.index'))
        ->assertOk()
        ->assertDontSee("reset-pass-{$superAdmin->id}");

    $this->actingAs($superAdmin)
        ->post(route('admin.staff.reset-password', $superAdmin))
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('error');

    expect($superAdmin->fresh()->password)->toBe($oldHash)
        ->and($superAdmin->fresh()->must_change_password)->toBeFalse();

    // 2. Menonaktifkan & mereset staf membersihkan remember_token serta memblokir /password/change
    $staff = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'remember_token' => 'token-lama-abc',
        'must_change_password' => true,
    ]);

    $this->actingAs($superAdmin)
        ->post(route('admin.staff.reset-password', $staff))
        ->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('temp_password');
    expect($staff->fresh()->remember_token)->toBeNull();

    $staff->forceFill(['remember_token' => 'token-lama-xyz'])->save();

    $this->actingAs($superAdmin)
        ->post(route('admin.staff.toggle-status', $staff))
        ->assertRedirect(route('admin.staff.index'));
    expect($staff->fresh()->is_active)->toBeFalse()
        ->and($staff->fresh()->remember_token)->toBeNull();

    $this->actingAs($staff->fresh())->get(route('password.change'))->assertForbidden();
    $this->actingAs($staff->fresh())->post(route('password.update'), [
        'current_password' => 'password',
        'password' => 'BaruAman999',
        'password_confirmation' => 'BaruAman999',
    ])->assertForbidden();
});

test('staff store rejects invalid phone_number format and renders input guards on staff form', function () {
    $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->firstOrFail();

    $this->actingAs($superAdmin)
        ->post(route('admin.staff.store'), [
            'name' => 'Staf Nomor Tidak Valid',
            'email' => 'staf.invalid.phone@kejaksaan.go.id',
            'role' => User::ROLE_ADMIN,
            'phone_number' => 'bukan-nomor',
            'password' => 'SlemanRahasia123',
        ])
        ->assertSessionHasErrors([
            'phone_number' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
        ]);

    $this->assertDatabaseMissing('users', [
        'email' => 'staf.invalid.phone@kejaksaan.go.id',
    ]);

    $this->actingAs($superAdmin)
        ->get(route('admin.staff.index'))
        ->assertOk()
        ->assertSee('type="tel"', false)
        ->assertSee('inputmode="tel"', false)
        ->assertSee('data-input-guard="phone"', false)
        ->assertSee('maxlength="15"', false)
        ->assertSee('pattern="^(\+62|62|0)8[0-9]{7,12}$"', false)
        ->assertSee('maxlength="255"', false)
        ->assertSee('minlength="8"', false);
});

test('reports use dynamic departments, filter bidang by active or latest rotation, and show latest rotation department label', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    Department::create([
        'slug' => 'papbb-test',
        'name' => 'Pemulihan Aset & Pengelolaan Barang Bukti',
        'abbreviation' => 'PAPBB',
        'is_active' => true,
        'sort_order' => 9,
    ]);

    $jaksaPidum = JaksaMentor::where('department', 'pidum')->firstOrFail();
    $jaksaPidsus = JaksaMentor::where('department', 'pidsus')->firstOrFail();

    // 1. Peserta aktif rolling dari Pidum (completed) -> Pidsus (active): tidak boleh muncul di filter pidum
    $regRolledActive = createSprint5Registration('Peserta Rolling Aktif', 'Universitas Gadjah Mada', 'penempatan');
    PlacementRotation::create([
        'registration_id' => $regRolledActive->id,
        'jaksa_id' => $jaksaPidum->id,
        'department' => 'pidum',
        'rotation_round' => 1,
        'start_date' => now()->subDays(20)->toDateString(),
        'end_date' => now()->subDays(6)->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);
    PlacementRotation::create([
        'registration_id' => $regRolledActive->id,
        'jaksa_id' => $jaksaPidsus->id,
        'department' => 'pidsus',
        'rotation_round' => 2,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(9)->toDateString(),
        'status' => 'active',
        'assignment_type' => 'manual',
    ]);

    // 2. Peserta selesai rolling dari Pidum (completed) -> Datun (completed): pakai rotasi terbaru (Datun)
    $regSelesai = createSprint5Registration('Alumni Rolling Selesai', 'Universitas Islam Indonesia', 'selesai');
    PlacementRotation::create([
        'registration_id' => $regSelesai->id,
        'jaksa_id' => $jaksaPidum->id,
        'department' => 'pidum',
        'rotation_round' => 1,
        'start_date' => now()->subDays(40)->toDateString(),
        'end_date' => now()->subDays(26)->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);
    PlacementRotation::create([
        'registration_id' => $regSelesai->id,
        'jaksa_id' => null,
        'department' => 'datun',
        'rotation_round' => 2,
        'start_date' => now()->subDays(25)->toDateString(),
        'end_date' => now()->subDays(10)->toDateString(),
        'status' => 'completed',
        'assignment_type' => 'manual',
    ]);

    // Filter pidum harus mengecualikan keduanya dan menampilkan opsi departemen dinamis
    $pidumRes = $this->actingAs($admin)->get(route('admin.reports.index', ['bidang' => 'pidum']));
    $pidumRes->assertOk()
        ->assertSee('Pemulihan Aset &amp; Pengelolaan Barang Bukti', false)
        ->assertDontSee('Peserta Rolling Aktif')
        ->assertDontSee('Alumni Rolling Selesai');

    // Filter pidsus menampilkan Peserta Rolling Aktif dengan label canonical Seksi Tindak Pidana Khusus (Pidsus)
    $pidsusRes = $this->actingAs($admin)->get(route('admin.reports.index', ['bidang' => 'pidsus']));
    $pidsusRes->assertOk()
        ->assertSee('Peserta Rolling Aktif')
        ->assertSee(JaksaMentor::DEPARTMENTS['pidsus'])
        ->assertDontSee('Alumni Rolling Selesai');

    // Filter datun menampilkan Alumni Rolling Selesai (fallback ke rotasi terbaru saat tidak ada rotasi aktif)
    $datunRes = $this->actingAs($admin)->get(route('admin.reports.index', ['bidang' => 'datun']));
    $datunRes->assertOk()
        ->assertSee('Alumni Rolling Selesai')
        ->assertSee(JaksaMentor::DEPARTMENTS['datun'])
        ->assertDontSee('Peserta Rolling Aktif');

    $printDatunRes = $this->actingAs($admin)->get(route('admin.reports.print', ['bidang' => 'datun']));
    $printDatunRes->assertOk()
        ->assertSee('Alumni Rolling Selesai')
        ->assertSee(JaksaMentor::DEPARTMENTS['datun'])
        ->assertDontSee('Peserta Rolling Aktif');

    $printDynamicDeptRes = $this->actingAs($admin)->get(route('admin.reports.print', ['bidang' => 'papbb-test']));
    $printDynamicDeptRes->assertOk()
        ->assertSee('Pemulihan Aset &amp; Pengelolaan Barang Bukti (PAPBB)', false);
});
