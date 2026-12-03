<?php

use App\Models\Period;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\SampleMockupRegistrationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('login page renders correctly with shadcn elements according to Layar 2 Mockup', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('Masuk ke Sistem Magang');
    $response->assertSee('Kejaksaan Negeri Sleman');
    $response->assertSee('Alamat Email');
    $response->assertSee('Kata Sandi');
    $response->assertSee('Ingat saya di perangkat ini');
    $response->assertSee('Masuk ke Akun');
    $response->assertDontSee('Akses Instan Pengembang');
    $response->assertDontSee('Masuk Langsung sebagai Super Admin');
    $response->assertDontSee('/dev-login');
    $response->assertSee(route('register'));
    $response->assertSee('Daftar sekarang');
    $response->assertSee('Sistem Informasi Pendaftaran &amp; Manajemen Magang', false);
});

test('login page renders accessible password visibility toggle for password', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
    $response->assertSee('data-password-toggle="password"', false);
    $response->assertSee('aria-controls="password"', false);
    $response->assertSee('initPasswordToggles', false);
    $response->assertSee('passwordToggleBound', false);

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($response->getContent());
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $inputs = $xpath->query("//input[@id='password']");
    expect($inputs)->not->toBeFalse()
        ->and($inputs->length)->toBe(1);

    $input = $inputs->item(0);
    expect($input->getAttribute('type'))->toBe('password')
        ->and($input->getAttribute('class'))->toMatch('/\bpr-10\b/')
        ->and($input->parentNode?->getAttribute('class') ?? '')->toMatch('/\brelative\b/');

    $buttons = $xpath->query("//button[@data-password-toggle='password']");
    expect($buttons)->not->toBeFalse()
        ->and($buttons->length)->toBe(1);

    $button = $buttons->item(0);
    expect($button->getAttribute('type'))->toBe('button')
        ->and($button->getAttribute('aria-controls'))->toBe('password')
        ->and($button->getAttribute('aria-pressed'))->toBe('false')
        ->and($button->getAttribute('aria-label'))->toBe('Tampilkan kata sandi')
        ->and($button->getAttribute('title'))->toBe('Tampilkan kata sandi');

    $eyeIcons = $xpath->query(".//*[@data-password-icon='eye']", $button);
    $eyeOffIcons = $xpath->query(".//*[@data-password-icon='eye-off']", $button);

    expect($eyeIcons?->length)->toBe(1)
        ->and($eyeIcons->item(0)->getAttribute('class'))->not->toMatch('/\bhidden\b/')
        ->and($eyeOffIcons?->length)->toBe(1)
        ->and($eyeOffIcons->item(0)->getAttribute('class'))->toMatch('/\bhidden\b/')
        ->and($xpath->query('.//path', $eyeOffIcons->item(0))?->length)->toBe(3)
        ->and($xpath->query('.//line', $eyeOffIcons->item(0))?->length)->toBe(1);

    // Non-password inputs do not get a password toggle button
    expect($xpath->query("//button[@data-password-toggle='email']")?->length)->toBe(0);
});

test('admin can login successfully and redirected to admin dashboard', function () {
    $response = $this->post('/login', [
        'email' => 'admin@kejaksaan.go.id',
        'password' => 'password',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticated();
});

test('pemohon can log in and is redirected to the applicant portal', function () {
    User::factory()->create([
        'email' => 'pemohon@example.test',
        'password' => 'password-aman',
        'role' => 'pemohon',
        'is_active' => true,
    ]);

    $this->post('/login', [
        'email' => 'pemohon@example.test',
        'password' => 'password-aman',
    ])->assertRedirect(route('portal.index'));

    $this->assertAuthenticated();
});

test('login fails with invalid credentials', function () {
    $response = $this->from('/login')->post('/login', [
        'email' => 'admin@kejaksaan.go.id',
        'password' => 'wrongpassword',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('dev login route is removed and returns not found', function () {
    $this->get('/dev-login')->assertNotFound();
    $this->assertGuest();
});

test('authenticated admin visiting login is redirected to dashboard', function () {
    $admin = User::where('email', 'admin@kejaksaan.go.id')->first();

    $response = $this->actingAs($admin)->get('/login');

    $response->assertRedirect(route('admin.dashboard'));
});

test('user can logout successfully', function () {
    $admin = User::where('email', 'admin@kejaksaan.go.id')->first();

    $response = $this->actingAs($admin)->post('/logout');

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

test('sample mockup registrations seeder creates 5 valid applicants and updates quotas', function () {
    Storage::fake('local');
    $this->seed(SampleMockupRegistrationsSeeder::class);

    // Verify 5 registrations
    $aulia = Registration::where('registration_number', 'REG-2026-0001')->first();
    expect($aulia)->not->toBeNull();
    expect($aulia->user->name)->toBe('Aulia Rahma');
    expect($aulia->status)->toBe('diajukan');
    expect($aulia->documents->count())->toBe(2); // 2 berkas wajib Magang Hukum (Dokumen Persyaratan PDF Gabungan & KRS Semester 5)

    $bima = Registration::where('registration_number', 'REG-2026-0002')->first();
    expect($bima)->not->toBeNull();
    expect($bima->user->name)->toBe('Bima Pratama');
    expect($bima->status)->toBe('terverifikasi');
    expect($bima->documents->where('status', 'sah')->count())->toBe(1);

    $citra = Registration::where('registration_number', 'REG-2026-0003')->first();
    expect($citra)->not->toBeNull();
    expect($citra->user->name)->toBe('Citra Lestari');
    expect($citra->status)->toBe('perlu_perbaikan');
    expect($citra->research_abstract)->not->toBeNull();
    $rejectedKtp = $citra->documents->where('status', 'ditolak')->first();
    expect($rejectedKtp)->not->toBeNull();
    expect($rejectedKtp->keterangan)->toContain('KTP buram');

    $dewi = Registration::where('registration_number', 'REG-2026-0004')->first();
    expect($dewi)->not->toBeNull();
    expect($dewi->user->name)->toBe('Dewi Anggraini');
    expect($dewi->status)->toBe('disetujui');

    $eko = Registration::where('registration_number', 'REG-2026-0005')->first();
    expect($eko)->not->toBeNull();
    expect($eko->user->name)->toBe('Eko Saputra');
    expect($eko->status)->toBe('penempatan');
    expect($eko->activeRotation)->not->toBeNull();
    expect($eko->activeRotation->status)->toBe('active');

    // Verify quota filled updated per category
    $activePeriod = Period::where('is_active', true)->first();
    $magangHukumQuota = Quota::where('period_id', $activePeriod->id)
        ->whereHas('category', fn ($c) => $c->where('slug', 'magang-hukum'))
        ->first();
    $magangNonHukumQuota = Quota::where('period_id', $activePeriod->id)
        ->whereHas('category', fn ($c) => $c->where('slug', 'magang-pkl-non-hukum'))
        ->first();
    expect($magangHukumQuota->filled)->toBe(3) // Aulia, Dewi, Eko
        ->and($magangNonHukumQuota->filled)->toBe(1); // Bima (PKL)
});

test('inactive user login is rejected without clearing rate limiter and visiting login logs out inactive session', function () {
    $inactive = User::factory()->create([
        'email' => 'nonaktif@kejaksaan.go.id',
        'password' => 'Rahasia123',
        'role' => User::ROLE_ADMIN,
        'is_active' => false,
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->from('/login')->post('/login', [
            'email' => 'nonaktif@kejaksaan.go.id',
            'password' => 'Rahasia123',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // Percobaan ke-6 terkena throttle rate limiter
    $this->from('/login')->post('/login', [
        'email' => 'nonaktif@kejaksaan.go.id',
        'password' => 'Rahasia123',
    ])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Terlalu banyak percobaan masuk gagal');

    // Jika sesi terlanjur memegang user non-aktif, GET /login membersihkan sesi dan menampilkan form login
    $this->actingAs($inactive)->get('/login')->assertOk();
    $this->assertGuest();
});
