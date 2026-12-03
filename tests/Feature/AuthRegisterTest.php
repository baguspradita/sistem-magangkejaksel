<?php

use App\Models\ApplicantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->withoutMiddleware(ThrottleRequests::class);
});

test('login page renders split screen view and contains register link', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
    $response->assertSee('Sistem Informasi Pendaftaran &amp; Manajemen Magang', false);
    $response->assertSee(route('register'));
    $response->assertSee('Daftar sekarang');
});

test('registration page renders 200 OK with generic personal fields and without nik or education fields', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
    $response->assertSee('Daftar Akun Pemohon');
    $response->assertSee('1. Akun Login');
    $response->assertSee('2. Data Pribadi');
    $response->assertDontSee('3. Data Pendidikan');
    $response->assertSee('name="name"', false);
    $response->assertSee('name="email"', false);
    $response->assertSee('name="phone_number"', false);
    $response->assertSee('name="password"', false);
    $response->assertSee('name="password_confirmation"', false);
    $response->assertDontSee('name="nik"', false);
    $response->assertDontSee('Nomor Induk Kependudukan');
    $response->assertSee('name="birth_place"', false);
    $response->assertSee('name="birth_date"', false);
    $response->assertSee('name="gender"', false);
    $response->assertSee('name="address"', false);
    $response->assertDontSee('name="nik"', false);
    $response->assertDontSee('name="emergency_contact_name"', false);
    $response->assertDontSee('name="emergency_contact_phone"', false);
    $response->assertDontSee('Nama Kontak Darurat');
    $response->assertDontSee('Nomor Kontak Darurat');
    $response->assertDontSee('name="applicant_type"', false);
    $response->assertDontSee('name="institution_name"', false);
    $response->assertDontSee('name="nim_nisn"', false);
    $response->assertDontSee('name="faculty"', false);
    $response->assertDontSee('name="study_program"', false);
    $response->assertDontSee('name="semester"', false);
    $response->assertDontSee('<datalist', false);
    $response->assertDontSee('name="gpa"', false);
    $response->assertDontSee('IPK (opsional)');
});

test('registration page renders accessible password visibility toggles for password and password_confirmation', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
    $response->assertSee('data-password-toggle="password"', false);
    $response->assertSee('data-password-toggle="password_confirmation"', false);
    $response->assertSee('aria-controls="password"', false);
    $response->assertSee('aria-controls="password_confirmation"', false);
    $response->assertSee('type="button"', false);

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($response->getContent());
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $expectedToggles = [
        'password' => 'Tampilkan kata sandi',
        'password_confirmation' => 'Tampilkan konfirmasi kata sandi',
    ];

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

    $response->assertSee('initPasswordToggles', false);
    $response->assertSee('passwordToggleBound', false);
});

test('authenticated admin visiting register is redirected to admin dashboard', function () {
    $admin = User::where('role', 'admin')->first();

    $this->actingAs($admin)
        ->get(route('register'))
        ->assertRedirect(route('admin.dashboard'));
});

test('authenticated pemohon visiting register is redirected to portal or home', function () {
    $pemohon = User::factory()->create([
        'role' => 'pemohon',
        'is_active' => true,
    ]);

    $expected = Route::has('portal.index') ? route('portal.index') : '/';

    $this->actingAs($pemohon)
        ->get(route('register'))
        ->assertRedirect($expected);
});

test('post register successfully registers generic umum user without nik or education fields and logs in', function () {
    $payload = [
        'name' => 'Siti Aminah Guru',
        'email' => 'siti.guru@example.com',
        'phone_number' => '081298765432',
        'password' => 'Rahasia123',
        'password_confirmation' => 'Rahasia123',
        'birth_place' => 'Sleman',
        'birth_date' => '1990-05-15',
        'gender' => 'Perempuan',
        'address' => 'Jl. Magelang Km. 10, Sleman, D.I. Yogyakarta',
    ];

    $response = $this->post(route('register'), $payload);

    $expectedRedirect = Route::has('portal.index') ? route('portal.index') : '/';
    $response->assertRedirect($expectedRedirect);
    $response->assertSessionHas('success');

    $this->assertAuthenticated();

    $user = User::where('email', 'siti.guru@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Siti Aminah Guru')
        ->and($user->phone_number)->toBe('081298765432')
        ->and($user->role)->toBe(User::ROLE_PEMOHON)
        ->and($user->is_active)->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and(Hash::check('Rahasia123', $user->password))->toBeTrue();

    $profile = $user->applicantProfile;
    expect($profile)->not->toBeNull()
        ->and($profile->applicant_type)->toBe(ApplicantProfile::TYPE_UMUM)
        ->and($profile->jenjang_pendidikan)->toBeNull()
        ->and(Schema::hasColumn('applicant_profiles', 'nik'))->toBeFalse()
        ->and($profile->birth_place)->toBe('Sleman')
        ->and($profile->birth_date->format('Y-m-d'))->toBe('1990-05-15')
        ->and($profile->gender)->toBe('Perempuan')
        ->and($profile->address)->toBe('Jl. Magelang Km. 10, Sleman, D.I. Yogyakarta')
        ->and($profile->emergency_contact_name)->toBeNull()
        ->and($profile->emergency_contact_phone)->toBeNull()
        ->and($profile->institution_name)->toBeNull()
        ->and($profile->nim_nisn)->toBeNull()
        ->and($profile->faculty)->toBeNull()
        ->and($profile->study_program)->toBeNull()
        ->and($profile->semester)->toBeNull()
        ->and($profile->gpa)->toBeNull()
        ->and($profile->isAcademicComplete())->toBeFalse()
        ->and($user->fresh()->isProfileComplete())->toBeFalse();

    $this->assertDatabaseHas('applicant_profiles', [
        'user_id' => $user->id,
        'applicant_type' => ApplicantProfile::TYPE_UMUM,
        'jenjang_pendidikan' => null,
        'institution_name' => null,
        'nim_nisn' => null,
        'faculty' => null,
        'study_program' => null,
        'semester' => null,
        'gpa' => null,
    ]);

    // Pemohon baru langsung dapat membuka portal & formulir ajukan layanan tanpa blokir profil
    $this->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Ajukan Layanan')
        ->assertDontSee('Lengkapi Profil Dulu');

    $this->get(route('portal.applications.create'))
        ->assertOk();
});

test('post register validates invalid and duplicate email', function () {
    User::factory()->create([
        'email' => 'duplicate@example.com',
    ]);

    $basePayload = [
        'name' => 'Test User',
        'phone_number' => '081234567890',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
        'birth_place' => 'Sleman',
        'birth_date' => '1999-01-01',
        'gender' => 'Laki-laki',
        'address' => 'Sleman',
    ];

    // Invalid format
    $response = $this->post(route('register'), array_merge($basePayload, [
        'email' => 'not-an-email',
    ]));
    $response->assertSessionHasErrors('email');

    // Duplicate email
    $response = $this->post(route('register'), array_merge($basePayload, [
        'email' => 'duplicate@example.com',
    ]));
    $response->assertSessionHasErrors('email');
});

test('post register validates required personal fields and password rules without requiring nik or education fields', function () {
    $response = $this->post(route('register'), []);

    $response->assertSessionHasErrors([
        'name',
        'email',
        'phone_number',
        'password',
        'birth_place',
        'birth_date',
        'gender',
        'address',
    ]);

    $response->assertSessionDoesntHaveErrors([
        'nik',
        'applicant_type',
        'jenjang_pendidikan',
        'institution_name',
        'nim_nisn',
        'faculty',
        'study_program',
        'semester',
        'emergency_contact_name',
        'emergency_contact_phone',
        'gpa',
    ]);
});

test('post register ignores unexpected nik, education, and gpa payloads and saves generic umum profile', function () {
    $payload = [
        'name' => 'Budi Santoso',
        'email' => 'budi.santoso@example.com',
        'phone_number' => '081298765433',
        'password' => 'Rahasia123',
        'password_confirmation' => 'Rahasia123',
        'birth_place' => 'Sleman',
        'birth_date' => '2002-05-15',
        'gender' => 'Laki-laki',
        'address' => 'Jl. Magelang Km. 10, Sleman',
        'nik' => '3404011203980099',
        'applicant_type' => 'mahasiswa',
        'jenjang_pendidikan' => 'S1',
        'institution_name' => 'Universitas Gadjah Mada',
        'nim_nisn' => '20/123456/HK/99999',
        'faculty' => 'Fakultas Hukum',
        'study_program' => 'Ilmu Hukum',
        'semester' => 6,
        'gpa' => 9.99,
    ];

    $this->post(route('register'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(Route::has('portal.index') ? route('portal.index') : '/');

    $user = User::where('email', 'budi.santoso@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->applicantProfile->applicant_type)->toBe(ApplicantProfile::TYPE_UMUM)
        ->and($user->applicantProfile->jenjang_pendidikan)->toBeNull()
        ->and(Schema::hasColumn('applicant_profiles', 'nik'))->toBeFalse()
        ->and($user->applicantProfile->institution_name)->toBeNull()
        ->and($user->applicantProfile->nim_nisn)->toBeNull()
        ->and($user->applicantProfile->faculty)->toBeNull()
        ->and($user->applicantProfile->study_program)->toBeNull()
        ->and($user->applicantProfile->semester)->toBeNull()
        ->and($user->applicantProfile->gpa)->toBeNull();
});

test('registration page preserves old personal data values on validation error', function () {
    $response = $this->from(route('register'))->post(route('register'), [
        'name' => 'Andi Pratama',
        'email' => 'not-valid-email',
        'phone_number' => '081234567890',
        'password' => 'Rahasia123',
        'password_confirmation' => 'Rahasia123',
        'birth_place' => 'Sleman',
        'birth_date' => '2002-05-15',
        'gender' => 'Laki-laki',
        'address' => 'Jl. Kaliurang KM 7, Sleman',
    ]);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors('email');

    $page = $this->get(route('register'));
    $page->assertOk();
    $content = $page->getContent();

    expect($content)->toContain('value="Andi Pratama"')
        ->toContain('value="Sleman"')
        ->toContain('value="2002-05-15"')
        ->toMatch('/<option value="Laki-laki"[^>]*selected/')
        ->toContain('Jl. Kaliurang KM 7, Sleman');
});
