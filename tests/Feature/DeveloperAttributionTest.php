<?php

use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

function extractElementHtmlByXPath(string $html, string $xpathQuery): string
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();

    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query($xpathQuery);

    expect($nodes)->not->toBeFalse()
        ->and($nodes->length)->toBeGreaterThan(0);

    return (string) $dom->saveHTML($nodes->item(0));
}

test('konfigurasi attribution menyediakan label dan nama pengembang default', function () {
    expect(config('attribution.label'))->toBe('Dikembangkan oleh')
        ->and(config('attribution.developer_name'))->toBe('Bagus Pradita');
});

test('komponen developer-credit merender varian sidebar dan footer sesuai konfigurasi dan fallback', function () {
    $sidebarHtml = Blade::render('<x-developer-credit />');
    expect($sidebarHtml)
        ->toContain('Dikembangkan oleh')
        ->toContain('Bagus Pradita')
        ->toContain('border-t border-slate-200/80 px-4 py-3 text-xs text-slate-600')
        ->toContain('font-semibold text-slate-800')
        ->not->toContain('text-slate-400')
        ->not->toContain('text-[10px]')
        ->not->toContain('text-[11px]')
        ->not->toContain('—');

    $footerHtml = Blade::render('<x-developer-credit variant="footer" />');
    expect($footerHtml)
        ->toContain('Dikembangkan oleh')
        ->toContain('Bagus Pradita')
        ->toContain('footer-credit')
        ->toContain('footer-credit-name')
        ->not->toContain('text-slate-400')
        ->not->toContain('text-[10px]')
        ->not->toContain('text-[11px]')
        ->not->toContain('—');

    config([
        'attribution.label' => 'Disusun oleh',
        'attribution.developer_name' => 'Tim Pengembang Sistem',
    ]);

    $overriddenHtml = Blade::render('<x-developer-credit />');
    expect($overriddenHtml)
        ->toContain('Disusun oleh')
        ->toContain('Tim Pengembang Sistem')
        ->not->toContain('Bagus Pradita');

    config([
        'attribution.label' => '',
        'attribution.developer_name' => null,
    ]);

    $fallbackHtml = Blade::render('<x-developer-credit />');
    expect($fallbackHtml)
        ->toContain('Dikembangkan oleh')
        ->toContain('Bagus Pradita');
});

test('landing page menampilkan informasi pengembang pada bottom bar footer tanpa merusak hak cipta', function () {
    $this->seed(CategorySeeder::class);

    $response = $this->get(route('landing'))->assertOk();
    $html = $response->getContent();
    $footerBottomHtml = extractElementHtmlByXPath($html, "//footer[contains(@class, 'site-footer')]//div[contains(@class, 'footer-bottom')]");

    expect($footerBottomHtml)
        ->toContain('Seluruh hak dilindungi.')
        ->toContain(config('attribution.label'))
        ->toContain(config('attribution.developer_name'))
        ->toContain('footer-credit')
        ->toContain('footer-credit-name')
        ->not->toContain('—');
});

test('sidebar admin menampilkan informasi pengembang pada bagian bawah aside', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();

    $sidebarHtml = extractElementHtmlByXPath($response->getContent(), "//aside[@id='admin-sidebar']");

    expect($sidebarHtml)
        ->toContain(config('attribution.label'))
        ->toContain(config('attribution.developer_name'))
        ->toContain('border-t border-slate-200/80 px-4 py-3 text-xs text-slate-600')
        ->toContain('font-semibold text-slate-800')
        ->not->toContain('text-slate-400')
        ->not->toContain('text-[10px]')
        ->not->toContain('text-[11px]')
        ->not->toContain('—');
});

test('sidebar portal pemohon menampilkan informasi pengembang pada bagian bawah aside', function () {
    $applicant = User::factory()->create([
        'role' => User::ROLE_PEMOHON,
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $response = $this->actingAs($applicant)
        ->get(route('portal.index'))
        ->assertOk();

    $sidebarHtml = extractElementHtmlByXPath($response->getContent(), "//aside[@id='portal-sidebar']");

    expect($sidebarHtml)
        ->toContain(config('attribution.label'))
        ->toContain(config('attribution.developer_name'))
        ->toContain('border-t border-slate-200/80 px-4 py-3 text-xs text-slate-600')
        ->toContain('font-semibold text-slate-800')
        ->not->toContain('text-slate-400')
        ->not->toContain('text-[10px]')
        ->not->toContain('text-[11px]')
        ->not->toContain('—');
});
