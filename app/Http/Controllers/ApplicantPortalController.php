<?php

namespace App\Http\Controllers;

use App\Models\ApplicantProfile;
use App\Models\DocumentType;
use App\Models\Period;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationDocument;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\ApplicantQuotaService;
use App\Services\RegistrationNumberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ApplicantPortalController extends Controller
{
    private const PROFILE_FIELDS = [
        'jenjang_pendidikan',
        'birth_place',
        'birth_date',
        'gender',
        'address',
        'institution_name',
        'nim_nisn',
        'faculty',
        'study_program',
        'semester',
    ];

    public function index(Request $request, ApplicantQuotaService $quotaService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load('applicantProfile');
        $recentRegistrations = $user->registrations()
            ->with(['category', 'period'])
            ->latest('submitted_at')
            ->limit(5)
            ->get();
        $periods = Period::query()
            ->where('is_active', true)
            ->with('quotas.category')
            ->orderByDesc('registration_start_at')
            ->limit(3)
            ->get();
        $activeCategories = SubmissionCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'description', 'sort_order']);
        $limitedCategories = $activeCategories->filter(
            fn (SubmissionCategory $category): bool => $category->hasQuotaLimit()
        );
        $otherCategories = $activeCategories->filter(
            fn (SubmissionCategory $category): bool => $category->isUnlimitedQuota()
        )->values();
        $quotaSnapshots = $quotaService->snapshotsForPeriods($periods);
        $periodSnapshots = $periods->map(function (Period $period) use ($quotaSnapshots, $limitedCategories): array {
            $quota = $quotaSnapshots[$period->id];
            $isOpen = $period->is_active
                && ($period->registration_start_at?->lte(now()) ?? false)
                && ($period->registration_end_at?->gte(now()) ?? false);
            $isFull = $limitedCategories->isNotEmpty()
                ? $limitedCategories->every(function (SubmissionCategory $category) use ($quota): bool {
                    if ($category->isMagangHukum()) {
                        return $quota['law']['remaining'] === 0;
                    }

                    if ($category->isMagangNonHukum()) {
                        return $quota['non_law']['remaining'] === 0;
                    }

                    return $quota['law']['remaining'] === 0 && $quota['non_law']['remaining'] === 0;
                })
                : ($quota['law']['remaining'] === 0 && $quota['non_law']['remaining'] === 0);

            return [
                'period' => $period,
                'quota' => $quota,
                'is_open' => $isOpen,
                'is_full' => $isOpen && $isFull,
            ];
        });
        $pendingRevision = $user->registrations()
            ->where('status', 'perlu_perbaikan')
            ->with('category')
            ->latest('updated_at')
            ->latest('id')
            ->first();
        $statusCounts = $user->registrations()
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $statusCounts = collect([
            'diajukan',
            'perlu_perbaikan',
            'terverifikasi',
            'disetujui',
            'ditolak',
            'penempatan',
            'berlangsung',
            'selesai',
        ])->mapWithKeys(fn (string $status): array => [$status => (int) $statusCounts->get($status, 0)]);
        $internshipState = $this->getInternshipState($user);
        $hasActiveInternship = $internshipState !== null;
        $isProfileComplete = $user->isProfileComplete();
        $unreadNotificationsCount = $user->applicantNotifications()->whereNull('read_at')->count();
        $request->attributes->set('portal.unread_notifications_count', $unreadNotificationsCount);

        return view('portal.index', compact(
            'user',
            'recentRegistrations',
            'periodSnapshots',
            'otherCategories',
            'pendingRevision',
            'statusCounts',
            'hasActiveInternship',
            'internshipState',
            'isProfileComplete',
            'unreadNotificationsCount',
        ));
    }

    public function applications(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $registrations = $user->registrations()
            ->with(['category', 'period'])
            ->latest('submitted_at')
            ->paginate(10);

        return view('portal.applications.index', compact('registrations'));
    }

    public function profile(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load('applicantProfile');

        $studyPrograms = StudyProgram::query()
            ->orderBy('name')
            ->orderBy('faculty')
            ->get(['id', 'name', 'faculty', 'kategori']);

        $faculties = $studyPrograms
            ->where('kategori', '!=', StudyProgram::KATEGORI_SMA_SMK)
            ->pluck('faculty')
            ->filter(fn (?string $faculty): bool => filled($faculty))
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $isProfileComplete = $user->isProfileComplete();

        return view('portal.profile', compact(
            'user',
            'studyPrograms',
            'faculties',
            'isProfileComplete',
        ));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->load('applicantProfile');
        $existingProfile = $user->applicantProfile;
        $isUpdatingProfileData = $request->hasAny(self::PROFILE_FIELDS);

        [$rules, $messages] = $this->buildProfileValidation(
            $request,
            $user,
            $existingProfile,
            $isUpdatingProfileData
        );

        $validated = $request->validate($rules, $messages);

        DB::transaction(function () use ($request, $user, $existingProfile, $validated, $isUpdatingProfileData): void {
            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'],
            ]);

            $passwordChanged = ! empty($validated['password']);
            if ($passwordChanged) {
                $user->password = $validated['password'];
                $user->must_change_password = false;
                $user->setRememberToken(null);
            }

            $user->save();

            if ($isUpdatingProfileData) {
                $this->syncApplicantProfile($request, $user, $existingProfile, $validated);
            }
        });

        if (! empty($validated['password'])) {
            $request->session()->regenerate();
        }

        $user->load('applicantProfile');

        return redirect()->route('portal.profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function notifications(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $notifications = $user->applicantNotifications()
            ->with('registration.category')
            ->latest()
            ->latest('id')
            ->paginate(15);
        $unreadCount = $user->applicantNotifications()->whereNull('read_at')->count();
        $request->attributes->set('portal.unread_notifications_count', $unreadCount);

        return view('portal.notifications.index', compact('notifications', 'unreadCount'));
    }

    public function readAllNotifications(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->applicantNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->route('portal.notifications.index')
            ->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    public function markNotificationRead(int $notification): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $notification = $user->applicantNotifications()->findOrFail($notification);
        $notification->update(['read_at' => now()]);

        return redirect()->back();
    }

    public function assignments(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $registrations = $user->registrations()
            ->whereIn('status', ['disetujui', 'penempatan', 'berlangsung', 'selesai'])
            ->magangPlacementEligible()
            ->with(['category', 'period', 'practiceDetail', 'activityDetail', 'rotations.jaksa'])
            ->latest('submitted_at')
            ->latest('id')
            ->get()
            ->filter(fn (Registration $registration): bool => $registration->isMagangPlacementEligible())
            ->values();

        return view('portal.assignments.index', compact('registrations'));
    }

    public function create(Request $request, ApplicantQuotaService $quotaService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load('applicantProfile');

        $applicantProfile = $user->applicantProfile;
        $applicantStudyProgram = $this->resolveApplicantStudyProgram($applicantProfile);
        $studyProgramCategory = $this->resolveStudyProgramCategory($applicantProfile, $applicantStudyProgram);
        $applicantIsDiploma = $this->isDiplomaProgram($applicantProfile, $applicantStudyProgram);
        $resolvedJenjang = $applicantProfile?->jenjang_pendidikan;
        $jenjangPendidikan = $resolvedJenjang;

        $collegePrograms = StudyProgram::query()
            ->where('kategori', '!=', StudyProgram::KATEGORI_SMA_SMK)
            ->whereNotNull('faculty')
            ->where('faculty', '!=', '')
            ->orderBy('faculty')
            ->get(['faculty', 'kategori']);

        $faculties = $collegePrograms
            ->pluck('faculty')
            ->filter(fn (?string $faculty): bool => filled($faculty))
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $facultyCategories = $collegePrograms
            ->groupBy('faculty')
            ->map(function ($programs, string $faculty): string {
                if ($programs->contains(fn (StudyProgram $program): bool => $program->kategori === StudyProgram::KATEGORI_HUKUM)) {
                    return StudyProgram::KATEGORI_HUKUM;
                }

                return StudyProgram::categoryFromName(null, $faculty);
            })
            ->all();

        $categories = SubmissionCategory::query()
            ->where('is_active', true)
            ->with([
                'documentTypes' => fn ($query) => $query->where('document_types.is_active', true),
                'studyPrograms:id,name,kategori',
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $periods = Period::query()
            ->where('is_active', true)
            ->where('registration_start_at', '<=', now())
            ->where('registration_end_at', '>=', now())
            ->with('quotas.category')
            ->orderBy('registration_start_at')
            ->get();
        $quotaSnapshots = $quotaService->snapshotsForPeriods($periods);
        $periodQuotas = $periods->mapWithKeys(function (Period $period) use ($quotaSnapshots): array {
            $snapshot = $quotaSnapshots[$period->id];

            return [$period->id => [
                'law_capacity' => $snapshot['law']['capacity'],
                'law_filled' => $snapshot['law']['filled'],
                'law_remaining' => $snapshot['law']['remaining'],
                'non_law_capacity' => $snapshot['non_law']['capacity'],
                'non_law_filled' => $snapshot['non_law']['filled'],
                'non_law_remaining' => $snapshot['non_law']['remaining'],
                'categories' => collect($snapshot['categories'])
                    ->mapWithKeys(fn (array $categoryQuota): array => [$categoryQuota['category']->id => [
                        'capacity' => $categoryQuota['capacity'],
                        'filled' => $categoryQuota['filled'],
                        'remaining' => $categoryQuota['remaining'],
                    ]])
                    ->all(),
            ]];
        });

        // Cek ketersediaan kategori di seluruh periode aktif (bukan dikunci hanya ke ?period_id tertentu)
        $isLawQuotaFull = $periods->isEmpty() || $periods->every(fn (Period $p): bool => ($periodQuotas[$p->id]['law_remaining'] ?? 0) <= 0);
        $isNonLawQuotaFull = $periods->isEmpty() || $periods->every(fn (Period $p): bool => ($periodQuotas[$p->id]['non_law_remaining'] ?? 0) <= 0);

        $categoryQuotaFullStatus = $categories->mapWithKeys(function (SubmissionCategory $category) use (
            $isLawQuotaFull,
            $isNonLawQuotaFull
        ): array {
            if (! $category->requiresPeriod() || $category->isUnlimitedQuota()) {
                return [$category->id => false];
            }

            if ($category->isMagangHukum()) {
                return [$category->id => $isLawQuotaFull];
            }

            if ($category->isMagangNonHukum()) {
                return [$category->id => $isNonLawQuotaFull];
            }

            return [$category->id => $isLawQuotaFull && $isNonLawQuotaFull];
        })->all();

        $activeRegistrations = $user->registrations()
            ->whereIn('status', [
                'diajukan',
                'perlu_perbaikan',
                'terverifikasi',
                'disetujui',
                'penempatan',
                'berlangsung',
            ])
            ->with([
                'category:id,slug',
                'period:id,internship_end_date',
                'activityDetail:id,registration_id,tanggal_pelaksanaan,tanggal_selesai',
            ])
            ->get(['id', 'status', 'period_id', 'category_id']);

        $practiceRegistrations = $activeRegistrations->filter(
            fn (Registration $registration): bool => $registration->category?->isPractice() ?? false
        );
        $internshipState = $this->resolveInternshipStateFromRegistrations($practiceRegistrations);
        $hasActiveInternship = $internshipState !== null;

        $activeCategoryIds = $categories->mapWithKeys(function (SubmissionCategory $category) use (
            $hasActiveInternship,
            $activeRegistrations
        ): array {
            if ($category->isPractice()) {
                return [$category->id => ! $category->has_abstract && $hasActiveInternship];
            }

            $isActive = $activeRegistrations->contains(
                fn (Registration $registration): bool => $this->matchesActivityCategory($registration, $category)
                    && $this->isActiveActivityRegistrationRecord($registration)
            );

            return [$category->id => $isActive];
        })->all();

        return view('portal.applications.create', compact(
            'categories',
            'periods',
            'periodQuotas',
            'user',
            'applicantProfile',
            'faculties',
            'facultyCategories',
            'resolvedJenjang',
            'hasActiveInternship',
            'internshipState',
            'jenjangPendidikan',
            'studyProgramCategory',
            'applicantStudyProgram',
            'applicantIsDiploma',
            'isLawQuotaFull',
            'isNonLawQuotaFull',
            'categoryQuotaFullStatus',
            'activeCategoryIds',
        ));
    }

    public function store(
        Request $request,
        ApplicantQuotaService $quotaService,
        RegistrationNumberService $registrationNumberService
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $user->load('applicantProfile');

        $isPositiveInt = static fn (mixed $value): bool => (is_int($value) && $value > 0)
            || (is_string($value) && preg_match('/^[1-9]\d*$/', $value) === 1);

        $rawCategoryId = $request->input('category_id');
        $targetCategory = $isPositiveInt($rawCategoryId)
            ? SubmissionCategory::query()->where('is_active', true)->find((int) $rawCategoryId)
            : null;

        $requiresPeriod = $targetCategory === null || $targetCategory->requiresPeriod();

        $rawPeriodId = $request->input('period_id');
        $targetPeriod = $isPositiveInt($rawPeriodId)
            ? Period::query()->find((int) $rawPeriodId)
            : null;

        $periodRules = $requiresPeriod
            ? ($targetPeriod !== null && $targetPeriod->is_active
                ? ['required', 'integer']
                : ['required', 'integer', Rule::exists('periods', 'id')->where('is_active', true)])
            : ($targetPeriod !== null
                ? ['nullable', 'integer']
                : ['nullable', 'integer', Rule::exists('periods', 'id')]);

        $categoryRules = $targetCategory !== null
            ? ['required', 'integer']
            : ['required', 'integer', Rule::exists('submission_categories', 'id')->where('is_active', true)];

        $validated = $request->validate([
            'category_id' => $categoryRules,
            'period_id' => $periodRules,
            'jumlah_peserta' => ['nullable', 'integer', 'in:1'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'research_abstract' => ['nullable', 'string', 'max:10000'],
            'tujuan' => ['nullable', 'string', 'max:5000'],
            'judul_kegiatan' => ['nullable', 'string', 'max:200'],
            'deskripsi_kegiatan' => ['nullable', 'string', 'max:10000'],
            'tanggal_pelaksanaan' => ['nullable', 'date', 'after_or_equal:today'],
            'tanggal_mulai' => ['nullable', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'documents' => ['nullable', 'array'],
        ], [
            'jumlah_peserta.integer' => 'Jumlah peserta tidak valid.',
            'jumlah_peserta.in' => 'Pengajuan layanan hanya dapat dilakukan secara individu (1 peserta).',
        ]);

        $category = ($targetCategory !== null && (int) $validated['category_id'] === $targetCategory->id)
            ? $targetCategory
            : SubmissionCategory::query()
                ->where('is_active', true)
                ->findOrFail($validated['category_id']);

        $category->load([
            'documentTypes' => fn ($query) => $query->where('document_types.is_active', true),
            'studyPrograms:id,name,kategori',
        ]);

        $period = null;
        if (! empty($validated['period_id'])) {
            $period = ($targetPeriod !== null && (int) $validated['period_id'] === $targetPeriod->id)
                ? $targetPeriod
                : Period::query()->findOrFail($validated['period_id']);

            if (! $period->is_active || ! now()->between($period->registration_start_at, $period->registration_end_at)) {
                throw ValidationException::withMessages([
                    'period_id' => 'Periode pendaftaran yang dipilih sedang tidak dibuka.',
                ]);
            }
        } elseif ($category->requiresPeriod()) {
            throw ValidationException::withMessages([
                'period_id' => 'Periode pendaftaran wajib dipilih untuk kategori magang.',
            ]);
        }

        $isPractice = $category->isPractice();
        if ($isPractice && ! $category->has_abstract && $this->hasActiveInternship($user)) {
            throw ValidationException::withMessages([
                'category_id' => 'Anda masih memiliki pengajuan magang aktif. Pengajuan magang terpisah tidak dapat diajukan kembali.',
            ]);
        }

        $requiresAcademicProfile = $isPractice || $category->isPenelitian() || $category->has_abstract;

        if (! $isPractice && $this->hasActiveActivityRegistration($user, $category)) {
            throw ValidationException::withMessages([
                'category_id' => "Anda masih memiliki pengajuan {$category->name} yang sedang aktif. Silakan selesaikan masa kegiatan terlebih dahulu sebelum mengajukan kembali.",
            ]);
        }

        $rules = [
            'jumlah_peserta' => ['nullable', 'integer', 'in:1'],
        ];
        $messages = [
            'jumlah_peserta.integer' => 'Jumlah peserta tidak valid.',
            'jumlah_peserta.in' => 'Pengajuan layanan hanya dapat dilakukan secara individu (1 peserta).',
            'jenjang_pendidikan.required' => 'Jenjang pendidikan wajib dipilih.',
            'jenjang_pendidikan.in' => 'Jenjang pendidikan yang dipilih tidak valid.',
            'institution_name.required' => 'Nama institusi / sekolah / kampus wajib diisi.',
            'nim_nisn.required' => 'NIM / NISN wajib diisi.',
            'nim_nisn.regex' => 'NIM / NISN hanya boleh berisi huruf, angka, garis miring (/), tanda hubung (-), atau titik.',
            'faculty.exists' => 'Fakultas yang dipilih tidak terdaftar.',
            'study_program.required' => 'Program studi / jurusan wajib diisi.',
            'semester.required' => 'Semester wajib diisi untuk mahasiswa.',
            'semester.between' => 'Semester harus antara 1 sampai 14.',
            'asal_instansi.required' => 'Asal instansi / sekolah / lembaga wajib diisi.',
        ];

        if ($category->has_abstract) {
            $rules['research_abstract'] = ['required', 'string', 'max:10000'];
        }

        if ($isPractice) {
            $rules['tujuan'] = ['required', 'string', 'max:5000'];
        } else {
            $rules['judul_kegiatan'] = ['required', 'string', 'max:200'];
            $rules['deskripsi_kegiatan'] = ['required', 'string', 'max:10000'];
            if ($category->isPenelitian()) {
                $rules['tanggal_mulai'] = ['required', 'date', 'after_or_equal:today'];
                $rules['tanggal_selesai'] = ['required', 'date', 'after_or_equal:tanggal_mulai'];
            } else {
                $rules['tanggal_pelaksanaan'] = ['required', 'date', 'after_or_equal:today'];
            }
        }

        if ($requiresAcademicProfile) {
            $jenjangInput = $request->input('jenjang_pendidikan');
            $isMahasiswaInput = in_array($jenjangInput, ApplicantProfile::JENJANG_MAHASISWA, true);

            $facultyRules = ['nullable', 'string', 'max:255'];
            if ($isMahasiswaInput) {
                $facultyRules[] = Rule::exists('study_programs', 'faculty')
                    ->where(fn ($query) => $query->where('kategori', '!=', StudyProgram::KATEGORI_SMA_SMK));
            }

            $rules['jenjang_pendidikan'] = ['required', 'string', Rule::in(ApplicantProfile::JENJANG_OPTIONS)];
            $rules['institution_name'] = ['required', 'string', 'max:255'];
            $rules['nim_nisn'] = ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9\/.-]+$/'];
            $rules['faculty'] = $facultyRules;
            $rules['study_program'] = ['required', 'string', 'max:255'];
            $rules['semester'] = $isMahasiswaInput
                ? ['required', 'integer', 'between:1,14']
                : ['nullable'];
        } else {
            $rules['asal_instansi'] = ['required', 'string', 'max:255'];
        }

        foreach ($category->documentTypes as $documentType) {
            $rules["documents.{$documentType->id}"] = $this->documentUploadRules(
                $documentType,
                (bool) $documentType->pivot->is_required,
                'documents',
                "Jenis berkas {$documentType->name} belum memiliki format file yang valid."
            );
        }

        $details = $request->validate($rules, $messages);

        $existingProfile = $user->applicantProfile;
        $applicantStudyProgram = null;
        $studyProgramCategory = StudyProgram::KATEGORI_NON_HUKUM;
        $isDiploma = false;
        $isSiswa = false;
        $jenisProgram = 'MAGANG';
        $academicProfilePayload = null;

        if ($requiresAcademicProfile) {
            $jenjang = $details['jenjang_pendidikan'];
            $isSiswa = in_array($jenjang, ApplicantProfile::JENJANG_SISWA, true);
            $resolvedFaculty = $isSiswa ? null : ($details['faculty'] ?? null);
            $resolvedSemester = $isSiswa ? null : (int) $details['semester'];
            $resolvedType = $isSiswa ? ApplicantProfile::TYPE_SISWA_SMK : ApplicantProfile::TYPE_MAHASISWA;

            $academicProfilePayload = [
                'applicant_type' => $resolvedType,
                'jenjang_pendidikan' => $jenjang,
                'institution_name' => $details['institution_name'],
                'nim_nisn' => $details['nim_nisn'],
                'faculty' => $resolvedFaculty,
                'study_program' => $details['study_program'],
                'semester' => $resolvedSemester,
            ];

            $candidateProfile = ($existingProfile ? clone $existingProfile : new ApplicantProfile)->forceFill($academicProfilePayload);
            $applicantStudyProgram = $this->resolveApplicantStudyProgram($candidateProfile);
            $studyProgramCategory = $this->resolveStudyProgramCategory($candidateProfile, $applicantStudyProgram);
            $isDiploma = $this->isDiplomaProgram($candidateProfile, $applicantStudyProgram);
            $jenisProgram = $this->resolveJenisProgram($jenjang, $isSiswa, $isDiploma);

            $ineligibleReason = $this->validateCategoryEligibility(
                $category,
                $candidateProfile,
                $applicantStudyProgram,
                $studyProgramCategory,
                $isDiploma
            );
            if ($ineligibleReason !== null) {
                throw ValidationException::withMessages([
                    'category_id' => $ineligibleReason,
                ]);
            }
        }

        $storedPaths = [];

        try {
            $registration = DB::transaction(function () use (
                $request,
                $validated,
                $details,
                $category,
                $period,
                $isPractice,
                $requiresAcademicProfile,
                $academicProfilePayload,
                $applicantStudyProgram,
                $studyProgramCategory,
                $isSiswa,
                $jenisProgram,
                $quotaService,
                $registrationNumberService,
                &$storedPaths
            ): Registration {
                /** @var User $authUser */
                $authUser = $request->user();
                $user = User::query()->whereKey($authUser->id)->lockForUpdate()->firstOrFail();
                $lockedPeriod = null;

                if ($period !== null) {
                    $lockedPeriod = Period::query()
                        ->whereKey($period->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (! $lockedPeriod->is_active || ! now()->between($lockedPeriod->registration_start_at, $lockedPeriod->registration_end_at)) {
                        throw ValidationException::withMessages([
                            'period_id' => 'Periode pendaftaran yang dipilih sudah ditutup.',
                        ]);
                    }
                }

                if ($isPractice && ! $category->has_abstract && $this->hasActiveInternship($user)) {
                    throw ValidationException::withMessages([
                        'category_id' => 'Anda masih memiliki pengajuan magang aktif. Pengajuan magang terpisah tidak dapat diajukan kembali.',
                    ]);
                }

                if (! $isPractice && $this->hasActiveActivityRegistration($user, $category)) {
                    throw ValidationException::withMessages([
                        'category_id' => "Anda masih memiliki pengajuan {$category->name} yang sedang aktif. Silakan selesaikan masa kegiatan terlebih dahulu sebelum mengajukan kembali.",
                    ]);
                }

                $currentProfile = $user->applicantProfile()->first();
                $applicantProfile = $currentProfile;
                if ($requiresAcademicProfile && $academicProfilePayload !== null) {
                    if ($currentProfile !== null) {
                        $currentProfile->update($academicProfilePayload);
                        $applicantProfile = $currentProfile->fresh();
                    } else {
                        $applicantProfile = $user->applicantProfile()->create(array_merge([
                            'birth_place' => '-',
                            'birth_date' => '2000-01-01',
                            'gender' => 'Laki-laki',
                            'address' => '-',
                        ], $academicProfilePayload));
                    }
                } elseif ($currentProfile !== null && blank($currentProfile->institution_name)) {
                    $currentProfile->update([
                        'institution_name' => $details['asal_instansi'],
                    ]);
                    $applicantProfile = $currentProfile->fresh();
                }

                $quotaService->ensureAvailable($lockedPeriod, $category, $isPractice ? $studyProgramCategory : null);
                $registration = $user->registrations()->create([
                    'registration_number' => $registrationNumberService->generate(),
                    'period_id' => $lockedPeriod?->id,
                    'category_id' => $category->id,
                    'status' => 'diajukan',
                    'motivation' => $validated['keterangan'] ?? null,
                    'research_abstract' => $details['research_abstract'] ?? null,
                    'submitted_at' => now(),
                ]);

                if ($isPractice) {
                    RegistrationPracticeDetail::query()->create([
                        'registration_id' => $registration->id,
                        'study_program_id' => $applicantStudyProgram?->id,
                        'study_program' => $applicantProfile?->study_program,
                        'faculty' => $applicantProfile?->faculty,
                        'study_program_category' => $studyProgramCategory,
                        'jenis_program' => $jenisProgram,
                        'asal_instansi' => $applicantProfile?->institution_name ?? '',
                        'semester' => ! $isSiswa ? $applicantProfile?->semester : null,
                        'jumlah_peserta' => 1,
                        'tujuan' => $details['tujuan'],
                    ]);
                } else {
                    $jenisKegiatan = match ($category->slug) {
                        SubmissionCategory::SLUG_PENELITIAN => 'PENELITIAN',
                        SubmissionCategory::SLUG_PENKUM_LUHKUM => 'PENKUM_LUHKUM',
                        SubmissionCategory::SLUG_PENGADILAN_SEMU => 'PENGADILAN_SEMU',
                        default => strtoupper(str_replace('-', '_', $category->slug)),
                    };

                    RegistrationActivityDetail::query()->create([
                        'registration_id' => $registration->id,
                        'jenis_kegiatan' => $jenisKegiatan,
                        'judul_kegiatan' => $details['judul_kegiatan'],
                        'deskripsi_kegiatan' => $details['deskripsi_kegiatan'],
                        'tanggal_pelaksanaan' => $category->isPenelitian() ? $details['tanggal_mulai'] : $details['tanggal_pelaksanaan'],
                        'tanggal_mulai' => $category->isPenelitian() ? $details['tanggal_mulai'] : null,
                        'tanggal_selesai' => $category->isPenelitian() ? $details['tanggal_selesai'] : null,
                        'jumlah_peserta' => 1,
                        'asal_instansi' => $requiresAcademicProfile
                            ? ($applicantProfile?->institution_name ?? '')
                            : $details['asal_instansi'],
                    ]);
                }

                foreach ($category->documentTypes as $documentType) {
                    $file = $request->file("documents.{$documentType->id}");

                    if (! $file) {
                        continue;
                    }

                    $path = $file->store("registrations/{$registration->id}", 'local');

                    if (! $path) {
                        throw new \RuntimeException('Dokumen gagal disimpan.');
                    }

                    $storedPaths[] = $path;
                    RegistrationDocument::query()->create([
                        'registration_id' => $registration->id,
                        'document_type_id' => $documentType->id,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'file_size_kb' => (int) ceil($file->getSize() / 1024),
                        'file_extension' => $file->extension(),
                        'status' => 'pending',
                    ]);
                }

                if ($lockedPeriod !== null && $category->hasQuotaLimit()) {
                    Quota::syncFilled($lockedPeriod->id, $category->id);
                }

                return $registration;
            }, 5);
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        return redirect()
            ->route('portal.applications.show', $registration)
            ->with('success', 'Pengajuan berhasil dikirim. Pantau statusnya melalui menu Riwayat Pengajuan.');
    }

    public function show(Registration $registration): View
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($registration->user_id === $user->id, 404);

        $registration->load([
            'category',
            'period',
            'documents.documentType',
            'practiceDetail.studyProgram',
            'activityDetail',
            'activeRotation.jaksa',
            'statusNotifications',
            'statusNotifications.registration.category',
        ]);

        return view('portal.applications.show', compact('registration'));
    }

    public function replaceDocument(Request $request, Registration $registration, RegistrationDocument $document): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(
            $registration->user_id === $user->id && $document->registration_id === $registration->id,
            404
        );

        if (! in_array($registration->status, ['perlu_perbaikan', 'diajukan'], true)) {
            $errorMessage = 'Dokumen tidak dapat diunggah ulang karena status pengajuan sudah final atau sedang diproses lanjut.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $errorMessage], 422);
            }

            return redirect()
                ->route('portal.applications.show', $registration)
                ->with('error', $errorMessage);
        }

        $document->loadMissing('documentType');
        $canReplacePendingRevision = $registration->status === 'perlu_perbaikan'
            && $document->status === 'pending'
            && ! $registration->documents()->where('status', 'ditolak')->exists();

        abort_unless(
            $document->status === 'ditolak' || $canReplacePendingRevision,
            403,
            'Hanya dokumen yang perlu diperbaiki yang dapat diunggah ulang.'
        );

        $validated = $request->validate([
            'document' => $this->documentUploadRules(
                $document->documentType,
                true,
                'document',
                'Jenis berkas ini belum memiliki format file yang valid.'
            ),
        ]);
        $file = $validated['document'];
        $newPath = $file->store("registrations/{$registration->id}", 'local');

        if (! $newPath) {
            throw new \RuntimeException('Dokumen gagal disimpan.');
        }

        $oldPath = $document->file_path;

        try {
            DB::transaction(function () use ($document, $registration, $file, $newPath): void {
                $now = now();
                $reuploadTimestamp = ($document->created_at && $now->copy()->startOfSecond()->lte($document->created_at->copy()->startOfSecond()))
                    ? $document->created_at->copy()->addSecond()
                    : $now;

                $document->forceFill([
                    'file_path' => $newPath,
                    'original_name' => $file->getClientOriginalName(),
                    'file_size_kb' => (int) ceil($file->getSize() / 1024),
                    'file_extension' => $file->extension(),
                    'status' => 'pending',
                    'keterangan' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                    'updated_at' => $reuploadTimestamp,
                ])->save();

                $remainingRejectedDocs = $registration->documents()
                    ->where('status', 'ditolak')
                    ->with('documentType')
                    ->get();

                if ($remainingRejectedDocs->isEmpty()) {
                    $registration->update([
                        'status' => 'diajukan',
                        'keterangan_admin' => null,
                    ]);
                } else {
                    $remainingNotes = $remainingRejectedDocs->map(function (RegistrationDocument $doc): string {
                        $name = $doc->documentType?->name ?? 'Dokumen';
                        $ket = $doc->keterangan ? ": {$doc->keterangan}" : '';

                        return "- {$name}{$ket}";
                    })->implode("\n");

                    $registration->update([
                        'keterangan_admin' => $remainingNotes ?: null,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPath);

            throw $exception;
        }

        Storage::disk('local')->delete($oldPath);

        $docName = $document->documentType?->name ?? 'Dokumen';
        $fileName = $file->getClientOriginalName();

        $redirectUrl = route('portal.applications.index');
        $successMessage = "Berkas perbaikan '{$docName}' ({$fileName}) berhasil diunggah dan kini menunggu verifikasi ulang oleh admin.";

        if ($request->expectsJson()) {
            $request->session()->flash('success', $successMessage);
            $request->session()->flash('reuploaded_document_id', $document->id);
            $request->session()->flash('reuploaded_document_name', $fileName);

            return response()->json([
                'message' => $successMessage,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()->to($redirectUrl)
            ->with('success', $successMessage)
            ->with('reuploaded_document_id', $document->id)
            ->with('reuploaded_document_name', $fileName);
    }

    public function download(Registration $registration, RegistrationDocument $document): StreamedResponse
    {
        abort_unless(
            $registration->user_id === Auth::id() && $document->registration_id === $registration->id,
            404
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        abort_unless($disk->exists($document->file_path), 404);

        return $disk->download(
            $document->file_path,
            basename($document->original_name),
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }

    public function getInternshipState(User $user): ?string
    {
        $practiceRegistrations = $user->registrations()
            ->whereHas('category', fn ($query) => $query->practice())
            ->with('period:id,internship_end_date')
            ->get(['id', 'status', 'period_id']);

        return $this->resolveInternshipStateFromRegistrations($practiceRegistrations);
    }

    private function hasActiveInternship(User $user): bool
    {
        return $this->getInternshipState($user) !== null;
    }

    public function hasActiveActivityRegistration(User $user, SubmissionCategory $category): bool
    {
        $registrations = $user->registrations()
            ->where(function (Builder $query) use ($category): void {
                $query->where('category_id', $category->id);
                if ($category->isPenelitian()) {
                    $query->orWhereHas('category', fn (Builder $q) => $q->whereIn('slug', ['penelitian', 'penelitian-riset']));
                } elseif ($category->isPenkumLuhkum()) {
                    $query->orWhereHas('category', fn (Builder $q) => $q->where('slug', SubmissionCategory::SLUG_PENKUM_LUHKUM));
                } elseif ($category->isPengadilanSemu()) {
                    $query->orWhereHas('category', fn (Builder $q) => $q->where('slug', SubmissionCategory::SLUG_PENGADILAN_SEMU));
                }
            })
            ->with('activityDetail')
            ->get(['id', 'status', 'category_id']);

        if ($registrations->isEmpty()) {
            return false;
        }

        return $registrations->contains(
            fn (Registration $registration): bool => $this->isActiveActivityRegistrationRecord($registration)
        );
    }

    /**
     * @param  Collection<int, Registration>  $practiceRegistrations
     */
    private function resolveInternshipStateFromRegistrations(Collection $practiceRegistrations): ?string
    {
        if ($practiceRegistrations->isEmpty()) {
            return null;
        }

        $hasAccepted = $practiceRegistrations->contains(function (Registration $registration): bool {
            if (in_array($registration->status, ['penempatan', 'berlangsung'], true)) {
                return true;
            }

            if ($registration->status === 'disetujui') {
                return $registration->period === null
                    || $registration->period->internship_end_date === null
                    || $registration->period->internship_end_date->gte(today());
            }

            return false;
        });

        if ($hasAccepted) {
            return 'accepted';
        }

        $hasInProcess = $practiceRegistrations->contains(
            fn (Registration $registration): bool => in_array(
                $registration->status,
                ['diajukan', 'perlu_perbaikan', 'terverifikasi'],
                true
            )
        );

        return $hasInProcess ? 'in_process' : null;
    }

    private function matchesActivityCategory(Registration $registration, SubmissionCategory $category): bool
    {
        if ($registration->category_id === $category->id) {
            return true;
        }

        $registrationSlug = $registration->category?->slug;

        if ($category->isPenelitian()) {
            return in_array($registrationSlug, ['penelitian', 'penelitian-riset'], true);
        }

        if ($category->isPenkumLuhkum()) {
            return $registrationSlug === SubmissionCategory::SLUG_PENKUM_LUHKUM;
        }

        if ($category->isPengadilanSemu()) {
            return $registrationSlug === SubmissionCategory::SLUG_PENGADILAN_SEMU;
        }

        return false;
    }

    private function isActiveActivityRegistrationRecord(Registration $registration): bool
    {
        if (in_array($registration->status, ['diajukan', 'perlu_perbaikan', 'terverifikasi', 'berlangsung'], true)) {
            return true;
        }

        if ($registration->status === 'disetujui') {
            $activityDetail = $registration->activityDetail;
            if (! $activityDetail) {
                return true;
            }

            $endDate = $activityDetail->tanggal_selesai ?? $activityDetail->tanggal_pelaksanaan;
            if (! $endDate) {
                return true;
            }

            return $endDate->gte(today());
        }

        return false;
    }

    private function isSiswaApplicant(?ApplicantProfile $applicantProfile): bool
    {
        return $applicantProfile?->applicant_type === 'siswa_smk'
            || in_array($applicantProfile?->jenjang_pendidikan, ApplicantProfile::JENJANG_SISWA, true);
    }

    private function resolveJenisProgram(?string $jenjang, bool $isSiswa, bool $isDiploma): string
    {
        if ($isSiswa || in_array($jenjang, ['D3', 'D4'], true) || $isDiploma) {
            return 'PKL';
        }

        if ($jenjang === 'S1') {
            return 'MAGANG';
        }

        return $isDiploma ? 'PKL' : 'MAGANG';
    }

    /**
     * Susun aturan dan pesan validasi pembaruan profil pemohon.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function buildProfileValidation(
        Request $request,
        User $user,
        ?ApplicantProfile $existingProfile,
        bool $isUpdatingProfileData
    ): array {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ];

        $messages = [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'phone_number.required' => 'Nomor WhatsApp wajib diisi.',
            'phone_number.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'current_password.required_with' => 'Kata sandi saat ini wajib diisi untuk mengganti kata sandi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];

        if (! $isUpdatingProfileData) {
            return [$rules, $messages];
        }

        $jenjang = $request->exists('jenjang_pendidikan')
            ? $request->input('jenjang_pendidikan')
            : $existingProfile?->jenjang_pendidikan;
        $isSiswa = in_array($jenjang, ApplicantProfile::JENJANG_SISWA, true);
        $isMahasiswa = in_array($jenjang, ApplicantProfile::JENJANG_MAHASISWA, true);
        $isUmum = blank($jenjang);
        $identityPresence = $existingProfile !== null ? 'sometimes' : 'required';

        $facultyRules = ['nullable', 'string', 'max:255'];
        if ($isMahasiswa) {
            $facultyRules[] = Rule::exists('study_programs', 'faculty')
                ->where(fn ($query) => $query->where('kategori', '!=', StudyProgram::KATEGORI_SMA_SMK));
        }

        $academicFieldRule = function (string $field) use ($request, $existingProfile, $isUmum): array {
            if ($isUmum) {
                return ['nullable', 'string', 'max:255'];
            }

            if ($existingProfile === null || $request->exists($field) || blank($existingProfile->{$field})) {
                return ['required', 'string', 'max:255'];
            }

            return ['sometimes', 'required', 'string', 'max:255'];
        };

        $nimNisnRules = $academicFieldRule('nim_nisn');
        $nimNisnRules[array_key_last($nimNisnRules)] = 'max:50';
        $nimNisnRules[] = 'regex:/^[A-Za-z0-9\/.-]+$/';

        $semesterRules = ['nullable'];
        if ($isMahasiswa) {
            $semesterPresence = ($existingProfile !== null && ! $request->exists('semester') && $existingProfile->semester !== null)
                ? 'sometimes'
                : 'required';
            $semesterRules = [$semesterPresence, 'required', 'integer', 'between:1,14'];
        }

        $rules = array_merge($rules, [
            'jenjang_pendidikan' => ['nullable', 'string', Rule::in(ApplicantProfile::JENJANG_OPTIONS)],
            'birth_place' => [$identityPresence, 'required', 'string', 'max:255'],
            'birth_date' => [$identityPresence, 'required', 'date', 'after_or_equal:1900-01-01', 'before:today'],
            'gender' => [$identityPresence, 'required', 'in:Laki-laki,Perempuan'],
            'address' => [$identityPresence, 'required', 'string', 'max:1000'],
            'institution_name' => $academicFieldRule('institution_name'),
            'nim_nisn' => $nimNisnRules,
            'faculty' => $facultyRules,
            'study_program' => $academicFieldRule('study_program'),
            'semester' => $semesterRules,
        ]);

        $messages = array_merge($messages, [
            'jenjang_pendidikan.in' => 'Jenjang pendidikan yang dipilih tidak valid.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.after_or_equal' => 'Tanggal lahir tidak valid.',
            'birth_date.before' => 'Tanggal lahir tidak valid.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'address.required' => 'Alamat wajib diisi.',
            'institution_name.required' => 'Nama institusi wajib diisi.',
            'nim_nisn.required' => 'NIM / NISN wajib diisi.',
            'nim_nisn.regex' => 'NIM / NISN hanya boleh berisi huruf, angka, garis miring (/), tanda hubung (-), atau titik.',
            'faculty.exists' => 'Fakultas yang dipilih tidak terdaftar.',
            'study_program.required' => 'Program studi / jurusan wajib diisi.',
            'semester.required' => 'Semester wajib diisi untuk mahasiswa.',
            'semester.between' => 'Semester harus antara 1 sampai 14.',
        ]);

        return [$rules, $messages];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncApplicantProfile(
        Request $request,
        User $user,
        ?ApplicantProfile $existingProfile,
        array $validated
    ): void {
        $resolvedJenjang = $request->exists('jenjang_pendidikan')
            ? ($validated['jenjang_pendidikan'] ?? null)
            : $existingProfile?->jenjang_pendidikan;
        $resolvedIsSiswa = in_array($resolvedJenjang, ApplicantProfile::JENJANG_SISWA, true);
        $resolvedIsMahasiswa = in_array($resolvedJenjang, ApplicantProfile::JENJANG_MAHASISWA, true);
        $resolvedApplicantType = match (true) {
            $resolvedIsSiswa => ApplicantProfile::TYPE_SISWA_SMK,
            $resolvedIsMahasiswa => ApplicantProfile::TYPE_MAHASISWA,
            default => ApplicantProfile::TYPE_UMUM,
        };

        $resolvedStudyProgram = $request->exists('study_program')
            ? ($validated['study_program'] ?? null)
            : $existingProfile?->study_program;
        $resolvedInstitution = $request->exists('institution_name')
            ? ($validated['institution_name'] ?? null)
            : $existingProfile?->institution_name;
        $resolvedNimNisn = $request->exists('nim_nisn')
            ? ($validated['nim_nisn'] ?? null)
            : $existingProfile?->nim_nisn;

        if ($resolvedIsSiswa) {
            $resolvedFaculty = null;
            $resolvedSemester = null;
        } elseif ($resolvedIsMahasiswa) {
            if ($request->exists('faculty')) {
                $resolvedFaculty = $validated['faculty'] ?? null;
            } elseif (array_key_exists('study_program', $validated) && filled($validated['study_program'])) {
                $resolvedFaculty = StudyProgram::query()
                    ->where('name', $validated['study_program'])
                    ->where('kategori', '!=', StudyProgram::KATEGORI_SMA_SMK)
                    ->value('faculty');
            } else {
                $resolvedFaculty = $existingProfile?->faculty;
            }

            $resolvedSemester = array_key_exists('semester', $validated) && $validated['semester'] !== null
                ? (int) $validated['semester']
                : $existingProfile?->semester;
        } else {
            $resolvedFaculty = null;
            $resolvedSemester = null;
        }

        $user->applicantProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'applicant_type' => $resolvedApplicantType,
                'jenjang_pendidikan' => $resolvedJenjang,
                'birth_place' => $validated['birth_place'] ?? $existingProfile?->birth_place,
                'birth_date' => $validated['birth_date'] ?? $existingProfile?->birth_date,
                'gender' => $validated['gender'] ?? $existingProfile?->gender,
                'address' => $validated['address'] ?? $existingProfile?->address,
                'institution_name' => $resolvedInstitution,
                'nim_nisn' => $resolvedNimNisn,
                'faculty' => $resolvedFaculty,
                'study_program' => $resolvedStudyProgram,
                'semester' => $resolvedSemester,
            ]
        );
    }

    private function resolveApplicantStudyProgram(?ApplicantProfile $applicantProfile): ?StudyProgram
    {
        $studyProgramName = trim((string) ($applicantProfile?->study_program ?? ''));
        if ($studyProgramName === '') {
            return null;
        }

        $faculty = trim((string) ($applicantProfile?->faculty ?? ''));
        $query = StudyProgram::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($studyProgramName)]);

        if ($this->isSiswaApplicant($applicantProfile)) {
            return (clone $query)->where('kategori', StudyProgram::KATEGORI_SMA_SMK)->first();
        }

        if ($applicantProfile?->applicant_type === ApplicantProfile::TYPE_MAHASISWA
            || in_array($applicantProfile?->jenjang_pendidikan, ApplicantProfile::JENJANG_MAHASISWA, true)) {
            $mhsQuery = (clone $query)->whereIn('kategori', [
                StudyProgram::KATEGORI_HUKUM,
                StudyProgram::KATEGORI_NON_HUKUM,
            ]);

            if ($faculty !== '') {
                $facultyMatch = (clone $mhsQuery)
                    ->whereRaw('LOWER(COALESCE(faculty, \'\')) = ?', [mb_strtolower($faculty)])
                    ->first();
                if ($facultyMatch) {
                    return $facultyMatch;
                }
            }

            $mhsMatch = $mhsQuery->first();
            if ($mhsMatch) {
                return $mhsMatch;
            }
        }

        return $query->first();
    }

    private function resolveStudyProgramCategory(?ApplicantProfile $applicantProfile, ?StudyProgram $studyProgram): string
    {
        if ($studyProgram !== null) {
            return $studyProgram->kategori === StudyProgram::KATEGORI_HUKUM ? 'HUKUM' : 'NON_HUKUM';
        }

        if ($this->isSiswaApplicant($applicantProfile)) {
            return 'NON_HUKUM';
        }

        return StudyProgram::categoryFromName(
            $applicantProfile?->study_program,
            $applicantProfile?->faculty
        );
    }

    private function isDiplomaProgram(?ApplicantProfile $applicantProfile, ?StudyProgram $studyProgram): bool
    {
        if (in_array($applicantProfile?->jenjang_pendidikan, ['D3', 'D4'], true)) {
            return true;
        }

        if ($studyProgram?->isDiplomaProgram()) {
            return true;
        }

        return (bool) preg_match('/\b(d\s?-?\s?[1-4]|diploma|sarjana terapan)\b/i', (string) ($applicantProfile?->study_program ?? ''));
    }

    private function validateCategoryEligibility(
        SubmissionCategory $category,
        ?ApplicantProfile $applicantProfile,
        ?StudyProgram $studyProgram,
        string $studyProgramCategory,
        bool $isDiploma
    ): ?string {
        if (! $category->isPractice()) {
            return null;
        }

        if (! $applicantProfile || ! $applicantProfile->isAcademicComplete()) {
            return 'Biodata akademis wajib dilengkapi sebelum mengajukan layanan magang atau PKL.';
        }

        $isSiswa = $this->isSiswaApplicant($applicantProfile);

        if ($category->slug === SubmissionCategory::SLUG_MAGANG_HUKUM) {
            if ($isSiswa || $studyProgramCategory !== 'HUKUM' || $isDiploma) {
                return 'Kategori Magang Hukum hanya diperuntukkan bagi Mahasiswa S1 rumpun Hukum.';
            }

            if ((int) ($applicantProfile->semester ?? 0) < 5) {
                return 'Kategori Magang Hukum mewajibkan mahasiswa S1 Hukum telah menempuh minimal semester 5.';
            }
        }

        if ($category->slug === SubmissionCategory::SLUG_MAGANG_NON_HUKUM) {
            if ($studyProgramCategory === 'HUKUM' && ! $isSiswa && ! $isDiploma) {
                return 'Program studi rumpun Hukum silakan memilih kategori Magang Hukum.';
            }
        }

        if ($category->isPractice() && $studyProgram !== null) {
            $allowedPrograms = $category->relationLoaded('studyPrograms')
                ? $category->studyPrograms
                : $category->studyPrograms()->get(['study_programs.id']);

            if ($allowedPrograms->isNotEmpty() && ! $allowedPrograms->contains('id', $studyProgram->id)) {
                return "Program studi atau jurusan {$applicantProfile->study_program} tidak diperbolehkan pada kategori {$category->name}.";
            }
        }

        return null;
    }

    /**
     * Bangun aturan validasi upload berkas secara dinamis dari konfigurasi tabel document_types.
     *
     * @return list<string>
     */
    private function documentUploadRules(
        ?DocumentType $documentType,
        bool $isRequired,
        string $errorKey,
        string $invalidFormatMessage
    ): array {
        $extensions = $documentType?->normalizedAllowedExtensions() ?? [];

        if ($extensions === []) {
            throw ValidationException::withMessages([
                $errorKey => $invalidFormatMessage,
            ]);
        }

        $rules = [
            $isRequired ? 'required' : 'nullable',
            'file',
            'mimes:'.implode(',', $extensions),
        ];

        if ((int) $documentType->max_size_kb > 0) {
            $rules[] = 'max:'.(int) $documentType->max_size_kb;
        }

        return $rules;
    }
}
