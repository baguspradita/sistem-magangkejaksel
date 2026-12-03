<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\JaksaMentorController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\VerificationController;
use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function parsePrgHtmlXPath(string $html): DOMXPath
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($dom);
}

function createPrgRegistration(array $overrides = []): Registration
{
    $period = $overrides['period'] ?? Period::where('is_active', true)->firstOrFail();
    $category = $overrides['category'] ?? SubmissionCategory::where('slug', 'magang-hukum')->firstOrFail();

    $user = User::factory()->create([
        'name' => $overrides['name'] ?? 'Pemohon PRG Test',
        'email' => $overrides['email'] ?? ('prg.'.uniqid().'@example.test'),
        'role' => 'pemohon',
        'is_active' => true,
    ]);

    ApplicantProfile::create([
        'user_id' => $user->id,
        'applicant_type' => $overrides['applicant_type'] ?? ApplicantProfile::TYPE_MAHASISWA,
        'birth_place' => 'Sleman',
        'birth_date' => '2002-05-10',
        'gender' => 'L',
        'address' => 'Sleman, DIY',
        'institution_name' => $overrides['institution_name'] ?? 'Universitas Gadjah Mada',
        'nim_nisn' => $overrides['nim_nisn'] ?? ('22/HK/'.rand(1000, 9999)),
        'study_program' => $overrides['study_program'] ?? 'Ilmu Hukum',
        'semester' => $overrides['semester'] ?? 6,
    ]);

    return Registration::create([
        'registration_number' => $overrides['registration_number'] ?? ('REG-PRG-'.uniqid()),
        'user_id' => $user->id,
        'period_id' => $period->id,
        'category_id' => $category->id,
        'status' => $overrides['status'] ?? 'diajukan',
        'submitted_at' => $overrides['submitted_at'] ?? now(),
    ]);
}

/*
|--------------------------------------------------------------------------
| 1. VERIFICATIONS PRG
|--------------------------------------------------------------------------
*/

test('verifications index renders POST filter and reset forms without GET forms or request helper patterns', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $response = $this->actingAs($admin)->get(route('admin.verifications.index'));
    $response->assertOk();

    $html = $response->getContent();
    expect($html)->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $xpath = parsePrgHtmlXPath($html);
    $filterAction = route('admin.verifications.filter');
    $resetAction = route('admin.verifications.filter.reset');

    $filterForms = $xpath->query(
        "//form[@id='verification-filter-form' and translate(@method, 'getpost', 'GETPOST')='POST' and @action='{$filterAction}']"
    );
    expect($filterForms)->not->toBeFalse()
        ->and($filterForms->length)->toBe(1)
        ->and($xpath->query(".//input[@type='hidden' and @name='_token']", $filterForms->item(0))->length)->toBe(1)
        ->and($xpath->query(".//button[@type='submit' and @name='status' and @value='revisi_diunggah']", $filterForms->item(0))->length)->toBe(1);

    $resetForms = $xpath->query(
        "//form[translate(@method, 'getpost', 'GETPOST')='POST' and @action='{$resetAction}' and .//button[@type='submit' and normalize-space()='Reset Filter']]"
    );
    expect($resetForms)->not->toBeFalse()
        ->and($resetForms->length)->toBe(1)
        ->and($xpath->query(".//input[@type='hidden' and @name='_token']", $resetForms->item(0))->length)->toBe(1);
});

test('verifications POST filter stores session, redirects cleanly, paginates without query filters, and resets cleanly', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();
    $category = SubmissionCategory::where('slug', 'magang-hukum')->firstOrFail();

    for ($i = 1; $i <= 16; $i++) {
        createPrgRegistration([
            'registration_number' => sprintf('REG-VERIF-PRG-%02d', $i),
            'institution_name' => 'Universitas PRG Verifikasi',
            'period' => $period,
            'category' => $category,
            'status' => 'perlu_perbaikan',
        ]);
    }

    createPrgRegistration([
        'registration_number' => 'REG-VERIF-OTHER-01',
        'institution_name' => 'Kampus Non Match',
        'period' => $period,
        'category' => $category,
        'status' => 'diajukan',
    ]);

    $cleanUrl = route('admin.verifications.index');

    $filterRes = $this->actingAs($admin)->post(route('admin.verifications.filter'), [
        'status' => 'perlu_perbaikan',
        'search' => '  PRG Verifikasi  ',
        'period_id' => $period->id,
        'category_id' => $category->id,
    ]);

    $filterRes->assertRedirect($cleanUrl);
    expect($filterRes->headers->get('Location'))->toBe($cleanUrl)
        ->and($filterRes->headers->get('Location'))->not->toContain('?')
        ->and(session(VerificationController::FILTER_SESSION_KEY))->toBe([
            'status' => 'perlu_perbaikan',
            'search' => 'PRG Verifikasi',
            'period_id' => (string) $period->id,
            'category_id' => (string) $category->id,
        ]);

    $page1 = $this->actingAs($admin)->get($cleanUrl);
    $page1->assertOk()
        ->assertSee('REG-VERIF-PRG-16')
        ->assertDontSee('REG-VERIF-OTHER-01');

    $xpath = parsePrgHtmlXPath($page1->getContent());
    expect($xpath->query("//input[@id='search']/@value")->item(0)?->nodeValue)->toBe('PRG Verifikasi')
        ->and($xpath->query("//select[@id='period_id']/option[@selected]/@value")->item(0)?->nodeValue)->toBe((string) $period->id)
        ->and($xpath->query("//select[@id='category_id']/option[@selected]/@value")->item(0)?->nodeValue)->toBe((string) $category->id);

    $pageLinks = $xpath->query("//a[contains(@href, 'page=')]");
    expect($pageLinks->length)->toBeGreaterThan(0);

    foreach ($pageLinks as $link) {
        $href = (string) $link->getAttribute('href');
        parse_str((string) (parse_url($href, PHP_URL_QUERY) ?? ''), $params);
        expect($params)->toHaveKey('page')
            ->and($params)->not->toHaveKey('search')
            ->and($params)->not->toHaveKey('status')
            ->and($params)->not->toHaveKey('period_id')
            ->and($params)->not->toHaveKey('category_id');
    }

    $this->actingAs($admin)->get(route('admin.verifications.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('REG-VERIF-PRG-01')
        ->assertDontSee('REG-VERIF-OTHER-01');

    // Negative: invalid status sanitizes to 'all'
    $this->actingAs($admin)->post(route('admin.verifications.filter'), [
        'status' => 'status_ngawur',
        'search' => '',
    ])->assertRedirect($cleanUrl);
    expect(session(VerificationController::FILTER_SESSION_KEY)['status'] ?? null)->toBe('all');

    // Reset clears session
    $resetRes = $this->actingAs($admin)->post(route('admin.verifications.filter.reset'));
    $resetRes->assertRedirect($cleanUrl);
    expect($resetRes->headers->get('Location'))->toBe($cleanUrl)
        ->and(session()->has(VerificationController::FILTER_SESSION_KEY))->toBeFalse();
});

test('verifications PRG routes enforce admin RBAC', function () {
    $pemohon = User::where('role', 'pemohon')->firstOrFail();

    $this->post(route('admin.verifications.filter'), ['search' => 'abc'])->assertRedirect('/login');
    $this->post(route('admin.verifications.filter.reset'))->assertRedirect('/login');

    $this->actingAs($pemohon)->post(route('admin.verifications.filter'), ['search' => 'abc'])->assertForbidden();
    $this->actingAs($pemohon)->post(route('admin.verifications.filter.reset'))->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| 2. DASHBOARD PRG
|--------------------------------------------------------------------------
*/

test('dashboard renders POST period filter and POST revisi_diunggah form without GET forms or query links', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $docType = DocumentType::firstOrFail();

    $reuploadReg = createPrgRegistration([
        'registration_number' => 'REG-DASH-REUP-01',
        'status' => 'perlu_perbaikan',
    ]);
    $doc = RegistrationDocument::create([
        'registration_id' => $reuploadReg->id,
        'document_type_id' => $docType->id,
        'file_path' => 'documents/dash-reup.pdf',
        'original_name' => 'dash-reup.pdf',
        'file_size_kb' => 100,
        'file_extension' => 'pdf',
        'status' => 'pending',
    ]);
    $doc->forceFill(['updated_at' => now()->addMinute()])->save();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));
    $response->assertOk()
        ->assertDontSee('?status=revisi_diunggah', false);

    $html = $response->getContent();
    expect($html)->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $xpath = parsePrgHtmlXPath($html);
    $dashFilterAction = route('admin.dashboard.filter');
    $verifFilterAction = route('admin.verifications.filter');

    $dashForms = $xpath->query(
        "//form[translate(@method, 'getpost', 'GETPOST')='POST' and @action='{$dashFilterAction}' and .//select[@name='period_id']]"
    );
    expect($dashForms)->not->toBeFalse()
        ->and($dashForms->length)->toBe(1)
        ->and($xpath->query(".//input[@type='hidden' and @name='_token']", $dashForms->item(0))->length)->toBe(1);

    $reupForms = $xpath->query(
        "//form[translate(@method, 'getpost', 'GETPOST')='POST' and @action='{$verifFilterAction}' and .//input[@type='hidden' and @name='status' and @value='revisi_diunggah']]"
    );
    expect($reupForms)->not->toBeFalse()
        ->and($reupForms->length)->toBe(1)
        ->and($xpath->query(".//input[@type='hidden' and @name='_token']", $reupForms->item(0))->length)->toBe(1);
});

test('dashboard POST period filter stores session, redirects cleanly, handles invalid period_id, and enforces RBAC', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $activePeriod = Period::where('is_active', true)->firstOrFail();

    $otherPeriod = Period::create([
        'name' => 'Gelombang PRG Khusus 2026',
        'slug' => 'gelombang-prg-khusus-2026',
        'registration_start_at' => now()->subDays(5),
        'registration_end_at' => now()->addDays(15),
        'internship_start_date' => now()->addDays(20),
        'internship_end_date' => now()->addMonths(3),
        'kuota_hukum' => 25,
        'kuota_non_hukum_sma' => 25,
        'is_active' => false,
    ]);

    createPrgRegistration([
        'registration_number' => 'REG-DASH-OTHER-01',
        'name' => 'Pemohon Gelombang Khusus',
        'period' => $otherPeriod,
    ]);

    $this->post(route('admin.dashboard.filter'), ['period_id' => $otherPeriod->id])->assertRedirect('/login');
    $this->actingAs($pemohon)->post(route('admin.dashboard.filter'), ['period_id' => $otherPeriod->id])->assertForbidden();

    $cleanDashUrl = route('admin.dashboard');
    $res = $this->actingAs($admin)->post(route('admin.dashboard.filter'), [
        'period_id' => $otherPeriod->id,
    ]);

    $res->assertRedirect($cleanDashUrl);
    expect($res->headers->get('Location'))->toBe($cleanDashUrl)
        ->and($res->headers->get('Location'))->not->toContain('?')
        ->and(session(DashboardController::FILTER_SESSION_KEY))->toBe([
            'period_id' => (string) $otherPeriod->id,
        ]);

    $this->actingAs($admin)->get($cleanDashUrl)
        ->assertOk()
        ->assertViewHas('selectedPeriod', fn ($selected) => $selected?->id === $otherPeriod->id)
        ->assertSee('Pemohon Gelombang Khusus');

    // Negative: invalid period_id normalizes to empty and falls back safely to active period
    $this->actingAs($admin)->post(route('admin.dashboard.filter'), [
        'period_id' => 'invalid-all',
    ])->assertRedirect($cleanDashUrl);

    expect(session(DashboardController::FILTER_SESSION_KEY))->toBe(['period_id' => '']);

    $this->actingAs($admin)->get($cleanDashUrl)
        ->assertOk()
        ->assertViewHas('selectedPeriod', fn ($selected) => $selected?->id === $activePeriod->id);
});

/*
|--------------------------------------------------------------------------
| 3. PLACEMENTS PRG / SESSION TAB
|--------------------------------------------------------------------------
*/

test('placements blade uses POST placements.tab fetch without URL searchParams replaceState and paginates without ?tab', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $catNonHukum = SubmissionCategory::where('slug', 'magang-pkl-non-hukum')->firstOrFail();
    $prodiNonHukum = StudyProgram::where('kategori', 'NON_HUKUM')->firstOrFail();

    for ($i = 1; $i <= 11; $i++) {
        $reg = createPrgRegistration([
            'registration_number' => sprintf('REG-NH-COMP-%02d', $i),
            'category' => $catNonHukum,
            'status' => 'selesai',
        ]);
        RegistrationPracticeDetail::create([
            'registration_id' => $reg->id,
            'study_program_id' => $prodiNonHukum->id,
            'jenis_program' => 'MAGANG',
            'asal_instansi' => 'UNY',
            'semester' => '6',
            'jumlah_peserta' => 1,
        ]);
        PlacementRotation::create([
            'registration_id' => $reg->id,
            'jaksa_id' => null,
            'department' => 'pidum',
            'rotation_round' => 1,
            'start_date' => now()->subDays(20)->toDateString(),
            'end_date' => now()->subDays(5)->toDateString(),
            'status' => 'completed',
            'assignment_type' => 'manual',
            'assigned_by' => $admin->id,
        ]);
    }

    // RBAC on POST placements/tab
    $this->postJson(route('admin.placements.tab'), ['tab' => 'non-hukum'])->assertUnauthorized();
    $this->actingAs($pemohon)->postJson(route('admin.placements.tab'), ['tab' => 'non-hukum'])->assertForbidden();

    // JSON request stores session and returns json
    $this->actingAs($admin)
        ->postJson(route('admin.placements.tab'), ['tab' => 'non-hukum'])
        ->assertOk()
        ->assertJson(['tab' => 'non-hukum']);

    expect(session('active_placement_tab'))->toBe('non-hukum');

    // Non-JSON request redirects cleanly without ?tab=
    $redirectRes = $this->actingAs($admin)
        ->post(route('admin.placements.tab'), ['tab' => 'bogus-tab']);
    $redirectRes->assertRedirect(route('admin.placements.index'));
    expect($redirectRes->headers->get('Location'))->not->toContain('?')
        ->and(session('active_placement_tab'))->toBe('hukum');

    // Switch back to non-hukum via JSON and inspect rendered placements page & pagination links
    $this->actingAs($admin)
        ->postJson(route('admin.placements.tab'), ['tab' => 'non-hukum'])
        ->assertOk();

    $indexRes = $this->actingAs($admin)->get(route('admin.placements.index'));
    $indexRes->assertOk()
        ->assertViewHas('activeTab', 'non-hukum')
        ->assertSee(route('admin.placements.tab'), false)
        ->assertDontSee("searchParams.set('tab'", false)
        ->assertDontSee('window.history.replaceState', false);

    $xpath = parsePrgHtmlXPath($indexRes->getContent());
    $pageLinks = $xpath->query("//a[contains(@href, 'non_hukum_completed_page=')]");
    expect($pageLinks->length)->toBeGreaterThan(0);

    foreach ($pageLinks as $link) {
        $href = (string) $link->getAttribute('href');
        parse_str((string) (parse_url($href, PHP_URL_QUERY) ?? ''), $params);
        expect($params)->toHaveKey('non_hukum_completed_page')
            ->and($params)->not->toHaveKey('tab');
    }

    $this->actingAs($admin)->get(route('admin.placements.index', ['non_hukum_completed_page' => 2]))
        ->assertOk()
        ->assertViewHas('activeTab', 'non-hukum');
});

/*
|--------------------------------------------------------------------------
| 4. JAKSA MENTORS PRG
|--------------------------------------------------------------------------
*/

test('jaksa mentors uses POST PRG filter and reset, preserves session across pagination without query params, and enforces RBAC', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();

    for ($i = 1; $i <= 13; $i++) {
        JaksaMentor::create([
            'nip' => sprintf('19900101202001%04d', $i),
            'name' => sprintf('Jaksa PRG Intel %02d, S.H.', $i),
            'department' => 'intel',
            'max_mentee_capacity' => 1,
            'is_active' => true,
        ]);
    }

    JaksaMentor::create([
        'nip' => '198801012015019999',
        'name' => 'Jaksa Pidsus Nonaktif',
        'department' => 'pidsus',
        'max_mentee_capacity' => 1,
        'is_active' => false,
    ]);

    $this->post(route('admin.jaksa-mentors.filter'), ['search' => 'Intel'])->assertRedirect('/login');
    $this->post(route('admin.jaksa-mentors.filter.reset'))->assertRedirect('/login');
    $this->actingAs($pemohon)->post(route('admin.jaksa-mentors.filter'), ['search' => 'Intel'])->assertForbidden();
    $this->actingAs($pemohon)->post(route('admin.jaksa-mentors.filter.reset'))->assertForbidden();

    $cleanUrl = route('admin.jaksa-mentors.index');
    $initialRes = $this->actingAs($admin)->get($cleanUrl);
    $initialRes->assertOk();
    $initialHtml = $initialRes->getContent();
    expect($initialHtml)->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $filterRes = $this->actingAs($admin)->post(route('admin.jaksa-mentors.filter'), [
        'search' => '  PRG Intel  ',
        'department' => 'intel',
        'is_active' => '1',
    ]);
    $filterRes->assertRedirect($cleanUrl);
    expect($filterRes->headers->get('Location'))->toBe($cleanUrl)
        ->and($filterRes->headers->get('Location'))->not->toContain('?')
        ->and(session(JaksaMentorController::FILTER_SESSION_KEY))->toBe([
            'search' => 'PRG Intel',
            'department' => 'intel',
            'is_active' => '1',
        ]);

    $page1 = $this->actingAs($admin)->get($cleanUrl);
    $page1->assertOk()
        ->assertSee('Jaksa PRG Intel 01, S.H.')
        ->assertDontSee('Jaksa Pidsus Nonaktif');

    $xpath = parsePrgHtmlXPath($page1->getContent());
    expect($xpath->query("//input[@name='search']/@value")->item(0)?->nodeValue)->toBe('PRG Intel')
        ->and($xpath->query("//select[@name='department']/option[@selected]/@value")->item(0)?->nodeValue)->toBe('intel')
        ->and($xpath->query("//select[@name='is_active']/option[@selected]/@value")->item(0)?->nodeValue)->toBe('1');

    $pageLinks = $xpath->query("//a[contains(@href, 'page=')]");
    expect($pageLinks->length)->toBeGreaterThan(0);

    foreach ($pageLinks as $link) {
        $href = (string) $link->getAttribute('href');
        parse_str((string) (parse_url($href, PHP_URL_QUERY) ?? ''), $params);
        expect($params)->toHaveKey('page')
            ->and($params)->not->toHaveKey('search')
            ->and($params)->not->toHaveKey('department')
            ->and($params)->not->toHaveKey('is_active');
    }

    $this->actingAs($admin)->get(route('admin.jaksa-mentors.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Jaksa PRG Intel 13, S.H.')
        ->assertDontSee('Jaksa Pidsus Nonaktif');

    // Negative: bogus is_active sanitizes to ''
    $this->actingAs($admin)->post(route('admin.jaksa-mentors.filter'), [
        'is_active' => 'invalid',
    ])->assertRedirect($cleanUrl);
    expect(session(JaksaMentorController::FILTER_SESSION_KEY)['is_active'] ?? null)->toBe('');

    // Reset clears session
    $resetRes = $this->actingAs($admin)->post(route('admin.jaksa-mentors.filter.reset'));
    $resetRes->assertRedirect($cleanUrl);
    expect(session()->has(JaksaMentorController::FILTER_SESSION_KEY))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 5. REPORTS PRG
|--------------------------------------------------------------------------
*/

test('reports uses POST PRG filter and reset, clean export and print URLs backed by session, clean pagination, and RBAC', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $pemohon = User::where('role', 'pemohon')->firstOrFail();
    $period = Period::where('is_active', true)->firstOrFail();
    $category = SubmissionCategory::where('slug', 'magang-hukum')->firstOrFail();

    for ($i = 1; $i <= 16; $i++) {
        $reg = createPrgRegistration([
            'registration_number' => sprintf('REG-REP-PRG-%02d', $i),
            'name' => sprintf('Peserta Laporan %02d', $i),
            'institution_name' => 'Universitas Laporan Sleman',
            'period' => $period,
            'category' => $category,
            'status' => 'disetujui',
        ]);
        PlacementRotation::create([
            'registration_id' => $reg->id,
            'jaksa_id' => null,
            'department' => 'datun',
            'rotation_round' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'status' => 'active',
            'assignment_type' => 'manual',
            'assigned_by' => $admin->id,
        ]);
    }

    createPrgRegistration([
        'registration_number' => 'REG-REP-OTHER-01',
        'name' => 'Peserta Laporan Lain',
        'institution_name' => 'Kampus Berbeda',
        'period' => $period,
        'category' => $category,
        'status' => 'diajukan',
    ]);

    $this->post(route('admin.reports.filter'), ['status' => 'disetujui'])->assertRedirect('/login');
    $this->post(route('admin.reports.filter.reset'))->assertRedirect('/login');
    $this->actingAs($pemohon)->post(route('admin.reports.filter'), ['status' => 'disetujui'])->assertForbidden();
    $this->actingAs($pemohon)->post(route('admin.reports.filter.reset'))->assertForbidden();

    $cleanReportUrl = route('admin.reports.index');
    $cleanPrintUrl = route('admin.reports.print');

    $initialRes = $this->actingAs($admin)->get($cleanReportUrl);
    $initialRes->assertOk();
    $initialHtml = $initialRes->getContent();
    expect($initialHtml)->not->toMatch('/<form\b[^>]*\bmethod=["\']?get["\']?/i');

    $initialXpath = parsePrgHtmlXPath($initialHtml);
    expect($initialXpath->query("//a[@href='{$cleanPrintUrl}']")->length)->toBe(1);

    $filterRes = $this->actingAs($admin)->post(route('admin.reports.filter'), [
        'period_id' => $period->id,
        'category_id' => $category->id,
        'bidang' => 'datun',
        'status' => 'disetujui',
        'institution' => '  Laporan Sleman  ',
    ]);
    $filterRes->assertRedirect($cleanReportUrl);
    expect($filterRes->headers->get('Location'))->toBe($cleanReportUrl)
        ->and($filterRes->headers->get('Location'))->not->toContain('?')
        ->and(session(ReportController::FILTER_SESSION_KEY))->toBe([
            'period_id' => (string) $period->id,
            'category_id' => (string) $category->id,
            'bidang' => 'datun',
            'status' => 'disetujui',
            'institution' => 'Laporan Sleman',
            'start_date' => '',
            'end_date' => '',
        ]);

    $page1 = $this->actingAs($admin)->get($cleanReportUrl);
    $page1->assertOk()
        ->assertSee('REG-REP-PRG-16')
        ->assertDontSee('REG-REP-OTHER-01');

    $xpath = parsePrgHtmlXPath($page1->getContent());
    expect($xpath->query("//a[@href='{$cleanPrintUrl}']")->length)->toBe(1)
        ->and($xpath->query("//select[@id='period_id']/option[@selected]/@value")->item(0)?->nodeValue)->toBe((string) $period->id)
        ->and($xpath->query("//select[@id='category_id']/option[@selected]/@value")->item(0)?->nodeValue)->toBe((string) $category->id)
        ->and($xpath->query("//select[@id='bidang']/option[@selected]/@value")->item(0)?->nodeValue)->toBe('datun')
        ->and($xpath->query("//select[@id='status']/option[@selected]/@value")->item(0)?->nodeValue)->toBe('disetujui');

    $pageLinks = $xpath->query("//a[contains(@href, 'page=')]");
    expect($pageLinks->length)->toBeGreaterThan(0);

    foreach ($pageLinks as $link) {
        $href = (string) $link->getAttribute('href');
        parse_str((string) (parse_url($href, PHP_URL_QUERY) ?? ''), $params);
        expect($params)->toHaveKey('page')
            ->and($params)->not->toHaveKey('period_id')
            ->and($params)->not->toHaveKey('category_id')
            ->and($params)->not->toHaveKey('bidang')
            ->and($params)->not->toHaveKey('status');
    }

    $this->actingAs($admin)->get(route('admin.reports.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('REG-REP-PRG-01')
        ->assertDontSee('REG-REP-OTHER-01');

    // Print PDF view without query string reads session filters
    $this->actingAs($admin)->get($cleanPrintUrl)
        ->assertOk()
        ->assertSee('REG-REP-PRG-16')
        ->assertSee($period->name)
        ->assertSee($category->name)
        ->assertSee(ReportController::DEPARTMENTS['datun'])
        ->assertDontSee('REG-REP-OTHER-01');

    // Negative: invalid status and 'all' normalize to ''
    $this->actingAs($admin)->post(route('admin.reports.filter'), [
        'period_id' => 'all',
        'status' => 'bogus_status',
    ])->assertRedirect($cleanReportUrl);
    expect(session(ReportController::FILTER_SESSION_KEY))->toBe([
        'period_id' => '',
        'category_id' => '',
        'bidang' => '',
        'status' => '',
        'institution' => '',
        'start_date' => '',
        'end_date' => '',
    ]);

    // Reset clears session
    $resetRes = $this->actingAs($admin)->post(route('admin.reports.filter.reset'));
    $resetRes->assertRedirect($cleanReportUrl);
    expect(session()->has(ReportController::FILTER_SESSION_KEY))->toBeFalse();
});
