<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function staffWithTempPassword(): User
{
    return User::factory()->create([
        'role' => 'admin',
        'password' => Hash::make('Sementara123'),
        'must_change_password' => true,
        'is_active' => true,
    ]);
}

test('staf ber-flag dialihkan dari dashboard ke halaman ganti password', function () {
    $this->actingAs(staffWithTempPassword())
        ->get('/admin')
        ->assertRedirect(route('password.change'));
});

test('halaman ganti password dan logout tetap dapat diakses saat flag aktif', function () {
    $user = staffWithTempPassword();

    $this->actingAs($user)->get('/password/change')->assertOk()->assertSee('wajib mengganti password');
    $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
});

test('staf tanpa flag tidak dialihkan', function () {
    $user = staffWithTempPassword();
    $user->update(['must_change_password' => false]);

    $this->actingAs($user)->get('/admin')->assertOk();
});

test('ganti password berhasil mematikan flag dan membuka akses dashboard', function () {
    $user = staffWithTempPassword();

    $this->actingAs($user)->post('/password/change', [
        'current_password' => 'Sementara123',
        'password' => 'BaruAman456',
        'password_confirmation' => 'BaruAman456',
    ])->assertRedirect(route('admin.dashboard'));

    $user->refresh();
    expect($user->must_change_password)->toBeFalse();
    expect(Hash::check('BaruAman456', $user->password))->toBeTrue();

    $this->actingAs($user)->get('/admin')->assertOk();
});

test('ganti password ditolak jika password lama salah atau baru sama dengan lama', function () {
    $user = staffWithTempPassword();

    $this->actingAs($user)->from('/password/change')->post('/password/change', [
        'current_password' => 'salah',
        'password' => 'BaruAman456',
        'password_confirmation' => 'BaruAman456',
    ])->assertSessionHasErrors('current_password');

    $this->actingAs($user)->from('/password/change')->post('/password/change', [
        'current_password' => 'Sementara123',
        'password' => 'Sementara123',
        'password_confirmation' => 'Sementara123',
    ])->assertSessionHasErrors('password');

    expect($user->fresh()->must_change_password)->toBeTrue();
});

test('tamu diarahkan ke login saat membuka halaman ganti password', function () {
    $this->get('/password/change')->assertRedirect(route('login'));
});

test('halaman ganti password merender toggle visibilitas untuk seluruh input password', function () {
    $user = staffWithTempPassword();

    $response = $this->actingAs($user)->get(route('password.change'));

    $response->assertOk();
    $response->assertSee('initPasswordToggles', false);
    $response->assertSee('passwordToggleBound', false);

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($response->getContent());
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $expectedToggles = [
        'current_password' => 'Tampilkan password saat ini',
        'password' => 'Tampilkan password baru',
        'password_confirmation' => 'Tampilkan konfirmasi password baru',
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
});
