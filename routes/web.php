<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DocumentSettingController;
use App\Http\Controllers\Admin\DocumentTypeController;
use App\Http\Controllers\Admin\JaksaMentorController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PeriodHistoryController;
use App\Http\Controllers\Admin\PeriodQuotaController;
use App\Http\Controllers\Admin\PlacementController;
use App\Http\Controllers\Admin\RegistrationManagementController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SecureDocumentController;
use App\Http\Controllers\Admin\StaffUserController;
use App\Http\Controllers\Admin\StudyProgramController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\ApplicantPortalController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

// Halaman Utama / Landing Page Publik
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Autentikasi Pengguna & Sesi (Layar 2 Mockup)
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:6,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'applicant'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [ApplicantPortalController::class, 'index'])->name('index');
    Route::get('/profile', [ApplicantPortalController::class, 'profile'])->name('profile');
    Route::put('/profile', [ApplicantPortalController::class, 'updateProfile'])
        ->middleware('throttle:10,1')
        ->name('profile.update');
    Route::get('/notifications', [ApplicantPortalController::class, 'notifications'])->name('notifications.index');
    Route::post('/notifications/read-all', [ApplicantPortalController::class, 'readAllNotifications'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [ApplicantPortalController::class, 'markNotificationRead'])->name('notifications.read');
    Route::get('/assignments', [ApplicantPortalController::class, 'assignments'])->name('assignments.index');
    Route::get('/applications', [ApplicantPortalController::class, 'applications'])->name('applications.index');
    Route::get('/applications/create', [ApplicantPortalController::class, 'create'])->name('applications.create');
    Route::post('/applications', [ApplicantPortalController::class, 'store'])->name('applications.store');
    Route::get('/applications/{registration}', [ApplicantPortalController::class, 'show'])->name('applications.show');
    Route::post('/applications/{registration}/documents/{document}', [ApplicantPortalController::class, 'replaceDocument'])->name('applications.documents.replace');
    Route::get('/applications/{registration}/documents/{document}', [ApplicantPortalController::class, 'download'])->name('applications.documents.download');
});

// Ganti password (FR-1.3) - hanya untuk pengguna yang sudah login
Route::middleware('auth')->group(function () {
    Route::get('/password/change', [ChangePasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [ChangePasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware(['web', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('dashboard/filter', [DashboardController::class, 'applyFilter'])->name('dashboard.filter');
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::match(['post', 'patch'], 'categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])
        ->name('categories.toggle-status');
    Route::resource('categories', CategoryController::class)->except(['show']);

    // Master Program Studi & Jurusan
    Route::post('study-programs/filter', [StudyProgramController::class, 'applyFilter'])
        ->name('study-programs.filter');
    Route::post('study-programs/filter/reset', [StudyProgramController::class, 'resetFilter'])
        ->name('study-programs.filter.reset');
    Route::resource('study-programs', StudyProgramController::class)
        ->parameters(['study-programs' => 'studyProgram'])
        ->except(['show']);

    // Master Periode & Kuota FCFS
    Route::match(['post', 'patch'], 'periods/{period}/toggle-status', [PeriodQuotaController::class, 'toggleStatus'])
        ->whereNumber('period')
        ->name('periods.toggle-status');
    Route::post('periods/{period}/reset-quota', [PeriodQuotaController::class, 'resetQuota'])
        ->whereNumber('period')
        ->name('periods.reset-quota');
    Route::get('periods/{period}/export', [PeriodQuotaController::class, 'export'])
        ->whereNumber('period')
        ->name('periods.export');
    Route::resource('periods', PeriodQuotaController::class)
        ->only(['index', 'edit', 'update'])
        ->whereNumber('period');
    Route::get('period-histories', [PeriodHistoryController::class, 'index'])
        ->name('period-histories.index');
    Route::post('period-histories/filter', [PeriodHistoryController::class, 'applyFilter'])
        ->name('period-histories.filter');
    Route::post('period-histories/filter/reset', [PeriodHistoryController::class, 'resetFilter'])
        ->name('period-histories.filter.reset');

    // Kelola Pendaftar & Peserta Magang
    Route::post('registrations/filter', [RegistrationManagementController::class, 'applyFilter'])
        ->name('registrations.filter');
    Route::post('registrations/filter/reset', [RegistrationManagementController::class, 'resetFilter'])
        ->name('registrations.filter.reset');
    Route::resource('registrations', RegistrationManagementController::class)
        ->except(['create', 'store']);

    // Master Jenis Dokumen
    Route::post('document-types/filter', [DocumentTypeController::class, 'applyFilter'])
        ->name('document-types.filter');
    Route::post('document-types/filter/reset', [DocumentTypeController::class, 'resetFilter'])
        ->name('document-types.filter.reset');
    Route::match(['post', 'patch'], 'document-types/{documentType}/toggle-status', [DocumentTypeController::class, 'toggleStatus'])
        ->name('document-types.toggle-status');
    Route::resource('document-types', DocumentTypeController::class)->except(['show']);

    // Matriks Persyaratan Dokumen per Kategori
    Route::get('documents', [DocumentSettingController::class, 'index'])->name('documents.index');
    Route::post('documents/filter', [DocumentSettingController::class, 'applyFilter'])->name('documents.filter');
    Route::post('documents/requirements', [DocumentSettingController::class, 'updateRequirements'])->name('documents.requirements.update');

    // Secure Document Streamer
    Route::get('documents/stream/{document}', [SecureDocumentController::class, 'stream'])
        ->name('documents.stream');

    // Verifikasi Berkas & Alur Persetujuan Admin
    Route::get('verifications', [VerificationController::class, 'index'])->name('verifications.index');
    Route::post('verifications/filter', [VerificationController::class, 'applyFilter'])->name('verifications.filter');
    Route::post('verifications/filter/reset', [VerificationController::class, 'resetFilter'])->name('verifications.filter.reset');
    Route::get('verifications/{registration}', [VerificationController::class, 'show'])->name('verifications.show');
    Route::get('verifications/{registration}/stream-pdf', [VerificationController::class, 'streamCombinedPdf'])->name('verifications.stream-pdf');
    Route::post('verifications/documents/{document}', [VerificationController::class, 'verifyDocument'])->name('verifications.document');
    Route::post('verifications/{registration}/documents', [VerificationController::class, 'verifyDocuments'])->name('verifications.documents.bulk');
    Route::post('verifications/{registration}/request-revision', [VerificationController::class, 'requestRevision'])->name('verifications.request-revision');
    Route::post('verifications/{registration}/approve', [VerificationController::class, 'approve'])->name('verifications.approve');
    Route::post('verifications/{registration}/reject', [VerificationController::class, 'reject'])->name('verifications.reject');
    Route::post('verifications/{registration}/send-to-pimpinan', [VerificationController::class, 'approve'])->name('verifications.send-to-pimpinan');

    // Penempatan Mahasiswa & Rotasi Jaksa 2-Mingguan
    Route::get('placements', [PlacementController::class, 'index'])->name('placements.index');
    Route::post('placements/tab', [PlacementController::class, 'switchTab'])->name('placements.tab');
    Route::post('placements/random-picker', [PlacementController::class, 'runRandomPicker'])->name('placements.random-picker');
    Route::post('placements/manual', [PlacementController::class, 'manualPlacement'])->name('placements.manual.store');
    Route::post('placements/finish-internship/{registration}', [PlacementController::class, 'finishInternship'])->name('placements.finish-internship');
    Route::post('placements/{registration}/manual', [PlacementController::class, 'manualPlacement'])->name('placements.manual');
    Route::post('placements/rotations/{rotation}/complete', [PlacementController::class, 'completeRotation'])->name('placements.complete');

    // Master Data Jaksa Pembimbing
    Route::post('jaksa-mentors/filter', [JaksaMentorController::class, 'applyFilter'])
        ->name('jaksa-mentors.filter');
    Route::post('jaksa-mentors/filter/reset', [JaksaMentorController::class, 'resetFilter'])
        ->name('jaksa-mentors.filter.reset');
    Route::match(['post', 'patch'], 'jaksa-mentors/{jaksa_mentor}/toggle-status', [JaksaMentorController::class, 'toggleStatus'])
        ->name('jaksa-mentors.toggle-status');
    Route::resource('jaksa-mentors', JaksaMentorController::class)
        ->except(['create', 'show', 'edit']);

    // Master Data Manajemen Bidang
    Route::post('departments/filter', [DepartmentController::class, 'applyFilter'])
        ->name('departments.filter');
    Route::post('departments/filter/reset', [DepartmentController::class, 'resetFilter'])
        ->name('departments.filter.reset');
    Route::match(['post', 'patch'], 'departments/{department}/toggle-status', [DepartmentController::class, 'toggleStatus'])
        ->name('departments.toggle-status');
    Route::resource('departments', DepartmentController::class)
        ->except(['create', 'show', 'edit']);

    // Modul Laporan & Ekspor Data
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('reports/filter', [ReportController::class, 'applyFilter'])->name('reports.filter');
    Route::post('reports/filter/reset', [ReportController::class, 'resetFilter'])->name('reports.filter.reset');
    Route::get('reports/print', [ReportController::class, 'exportPdf'])->name('reports.print');

    // Manajemen Pengguna Staf & RBAC (Khusus Super Admin)
    Route::middleware('admin:super_admin')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/', [StaffUserController::class, 'index'])->name('index');
        Route::post('/filter', [StaffUserController::class, 'applyFilter'])->name('filter');
        Route::post('/filter/reset', [StaffUserController::class, 'resetFilter'])->name('filter.reset');
        Route::post('/', [StaffUserController::class, 'store'])->name('store');
        Route::patch('/{user}/role', [StaffUserController::class, 'updateRole'])->name('update-role');
        Route::match(['post', 'patch'], '/{user}/toggle-status', [StaffUserController::class, 'toggleStatus'])
            ->name('toggle-status');
        Route::post('/{user}/reset-password', [StaffUserController::class, 'resetPassword'])
            ->name('reset-password');
        Route::delete('/{user}', [StaffUserController::class, 'destroy'])->name('destroy');
    });
});
