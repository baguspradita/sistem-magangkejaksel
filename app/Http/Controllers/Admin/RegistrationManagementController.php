<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicantProfile;
use App\Models\Period;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\RegistrationActivityDetail;
use App\Models\RegistrationPracticeDetail;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use App\Models\User;
use App\Services\ApplicantQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationManagementController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.registrations.filters';

    public const STATUS_UNREGISTERED = 'belum_mengajukan';

    public const VALID_TABS = [
        'all',
        'pendaftar',
        'peserta',
    ];

    public const VALID_STATUSES = [
        'draft',
        'diajukan',
        'perlu_perbaikan',
        'terverifikasi',
        'disetujui',
        'penempatan',
        'berlangsung',
        'selesai',
        'ditolak',
    ];

    public const STATUS_LABELS = Registration::STATUS_LABELS;

    public const FILTERABLE_STATUS_LABELS = [
        'belum_mengajukan' => 'Belum Mengajukan',
        'diajukan' => Registration::STATUS_LABELS['diajukan'],
        'perlu_perbaikan' => Registration::STATUS_LABELS['perlu_perbaikan'],
        'disetujui' => Registration::STATUS_LABELS['disetujui'],
        'penempatan' => Registration::STATUS_LABELS['penempatan'],
        'berlangsung' => Registration::STATUS_LABELS['berlangsung'],
        'selesai' => Registration::STATUS_LABELS['selesai'],
        'ditolak' => Registration::STATUS_LABELS['ditolak'],
    ];

    public const PENDAFTAR_FILTER_STATUSES = [
        'belum_mengajukan',
        'diajukan',
        'perlu_perbaikan',
    ];

    public const PESERTA_FILTER_STATUSES = [
        'disetujui',
        'penempatan',
        'berlangsung',
        'selesai',
    ];

    public const STATUS_VARIANTS = [
        'belum_mengajukan' => 'warning',
        'draft' => 'secondary',
        'diajukan' => 'info',
        'perlu_perbaikan' => 'warning',
        'terverifikasi' => 'info',
        'disetujui' => 'default',
        'penempatan' => 'default',
        'berlangsung' => 'success',
        'selesai' => 'secondary',
        'ditolak' => 'destructive',
    ];

    /**
     * Tampilkan daftar pendaftar (termasuk akun baru register) dan peserta yang diterima.
     */
    public function index(Request $request): View
    {
        $sessionFilters = session(self::FILTER_SESSION_KEY, []);
        $hasSessionFilters = is_array($sessionFilters) && $sessionFilters !== [];

        $rawFilters = $hasSessionFilters
            ? $sessionFilters
            : array_intersect_key(
                $request->query(),
                array_flip(['tab', 'search', 'status', 'category_id', 'period_id'])
            );

        $activeFilters = $this->normalizeFilters((array) $rawFilters);
        $tab = $activeFilters['tab'];

        $registrations = $this->buildUnifiedEntriesPaginator($activeFilters);

        $unregisteredCount = User::where('role', User::ROLE_PEMOHON)
            ->whereDoesntHave('registrations')
            ->count();

        $registrationMetrics = Registration::query()
            ->selectRaw("
                COUNT(*) AS total_count,
                COALESCE(SUM(CASE WHEN status IN ('draft', 'diajukan', 'perlu_perbaikan', 'terverifikasi') THEN 1 ELSE 0 END), 0) AS pendaftar_proses_count,
                COALESCE(SUM(CASE WHEN status IN ('disetujui', 'penempatan', 'berlangsung') THEN 1 ELSE 0 END), 0) AS peserta_aktif_count,
                COALESCE(SUM(CASE WHEN status IN ('selesai', 'ditolak') THEN 1 ELSE 0 END), 0) AS selesai_ditolak_count
            ")
            ->toBase()
            ->first();

        $metrics = [
            'total_count' => (int) ($registrationMetrics->total_count ?? 0) + $unregisteredCount,
            'pendaftar_proses_count' => $unregisteredCount + (int) ($registrationMetrics->pendaftar_proses_count ?? 0),
            'peserta_aktif_count' => (int) ($registrationMetrics->peserta_aktif_count ?? 0),
            'selesai_ditolak_count' => (int) ($registrationMetrics->selesai_ditolak_count ?? 0),
        ];

        $periods = Period::orderByDesc('is_active')->orderByDesc('registration_start_at')->get();
        $categories = SubmissionCategory::orderBy('sort_order')->orderBy('name')->get();
        $filterStatuses = match ($tab) {
            'pendaftar' => array_intersect_key(
                self::FILTERABLE_STATUS_LABELS,
                array_flip(self::PENDAFTAR_FILTER_STATUSES)
            ),
            'peserta' => array_intersect_key(
                self::FILTERABLE_STATUS_LABELS,
                array_flip(self::PESERTA_FILTER_STATUSES)
            ),
            default => self::FILTERABLE_STATUS_LABELS,
        };
        $statuses = $filterStatuses;
        $statusLabels = array_merge(
            [self::STATUS_UNREGISTERED => 'Belum Mengajukan'],
            self::STATUS_LABELS
        );

        return view('admin.registrations.index', compact(
            'registrations',
            'metrics',
            'periods',
            'categories',
            'statuses',
            'statusLabels',
            'tab',
            'activeFilters'
        ));
    }

    /**
     * Bangun paginator terpadu yang menggabungkan pengajuan dan pemohon baru register.
     *
     * @param  array{tab: string, search: string, status: string, category_id: string, period_id: string}  $activeFilters
     */
    protected function buildUnifiedEntriesPaginator(array $activeFilters): LengthAwarePaginator
    {
        $tab = $activeFilters['tab'];
        $search = $activeFilters['search'];
        $status = $activeFilters['status'];
        $categoryId = $activeFilters['category_id'];
        $periodId = $activeFilters['period_id'];

        $includeRegistrations = $status !== self::STATUS_UNREGISTERED;
        $includeUnregistered = $tab !== 'peserta'
            && ($status === '' || $status === self::STATUS_UNREGISTERED)
            && $categoryId === ''
            && $periodId === '';

        $combinedQuery = null;

        if ($includeRegistrations) {
            $regQuery = Registration::query();

            if ($tab === 'pendaftar') {
                $regQuery->whereIn('registrations.status', ['draft', 'diajukan', 'perlu_perbaikan', 'terverifikasi']);
            } elseif ($tab === 'peserta') {
                $regQuery->whereIn('registrations.status', ['disetujui', 'penempatan', 'berlangsung', 'selesai']);
            }

            if ($status !== '') {
                $regQuery->where('registrations.status', $status);
            }

            if ($categoryId !== '') {
                $regQuery->where('registrations.category_id', $categoryId);
            }

            if ($periodId !== '') {
                $regQuery->where('registrations.period_id', $periodId);
            }

            if ($search !== '') {
                $regQuery->where(function ($q) use ($search) {
                    $q->where('registrations.registration_number', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($uq) use ($search) {
                            $uq->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                                ->orWhere('phone_number', 'like', "%{$search}%")
                                ->orWhereHas('applicantProfile', function ($apq) use ($search) {
                                    $apq->where('institution_name', 'like', "%{$search}%")
                                        ->orWhere('nim_nisn', 'like', "%{$search}%");
                                });
                        })
                        ->orWhereHas('practiceDetail', function ($pdq) use ($search) {
                            $pdq->where('asal_instansi', 'like', "%{$search}%");
                        })
                        ->orWhereHas('activityDetail', function ($adq) use ($search) {
                            $adq->where('asal_instansi', 'like', "%{$search}%");
                        });
                });
            }

            $regBase = $regQuery->selectRaw(
                "'registration' as entry_type, registrations.id as source_id, registrations.created_at as sort_at"
            )->toBase();

            $combinedQuery = $regBase;
        }

        if ($includeUnregistered) {
            $userQuery = User::query()
                ->whereNull('users.deleted_at')
                ->where('users.role', User::ROLE_PEMOHON)
                ->whereDoesntHave('registrations');

            if ($search !== '') {
                $userQuery->where(function ($q) use ($search) {
                    $q->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('users.phone_number', 'like', "%{$search}%")
                        ->orWhereHas('applicantProfile', function ($apq) use ($search) {
                            $apq->where('institution_name', 'like', "%{$search}%")
                                ->orWhere('nim_nisn', 'like', "%{$search}%")
                                ->orWhere('address', 'like', "%{$search}%");
                        });
                });
            }

            $userBase = $userQuery->selectRaw(
                "'account' as entry_type, users.id as source_id, users.created_at as sort_at"
            )->toBase();

            $combinedQuery = $combinedQuery !== null
                ? $combinedQuery->unionAll($userBase)
                : $userBase;
        }

        if ($combinedQuery === null) {
            return new LengthAwarePaginator([], 0, 15, LengthAwarePaginator::resolveCurrentPage(), [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
            ]);
        }

        $entries = DB::query()
            ->fromSub($combinedQuery, 'combined_entries')
            ->orderByDesc('sort_at')
            ->orderBy('entry_type')
            ->orderByDesc('source_id')
            ->paginate(15);

        $pageItems = collect($entries->items());

        $registrationIds = $pageItems
            ->where('entry_type', 'registration')
            ->pluck('source_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $accountUserIds = $pageItems
            ->where('entry_type', 'account')
            ->pluck('source_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $registrationsMap = $registrationIds === []
            ? collect()
            : Registration::with([
                'user.applicantProfile',
                'period',
                'category',
                'applicantProfile',
                'practiceDetail.studyProgram',
                'activityDetail',
                'activeRotation.jaksa',
            ])->whereIn('id', $registrationIds)->get()->keyBy('id');

        $accountsMap = $accountUserIds === []
            ? collect()
            : User::with(['applicantProfile'])
                ->whereIn('id', $accountUserIds)
                ->get()
                ->keyBy('id');

        return $entries->through(function (object $row) use ($registrationsMap, $accountsMap): object {
            if ($row->entry_type === 'registration') {
                return (object) [
                    'type' => 'registration',
                    'registration' => $registrationsMap->get((int) $row->source_id),
                    'user' => null,
                ];
            }

            return (object) [
                'type' => 'account',
                'registration' => null,
                'user' => $accountsMap->get((int) $row->source_id),
            ];
        });
    }

    /**
     * Terapkan filter pencarian atau perpindahan tab ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $currentFilters = $this->normalizeFilters((array) session(self::FILTER_SESSION_KEY, []));

        if ($request->filled('switch_tab')) {
            $requestedTab = is_scalar($request->input('switch_tab'))
                ? trim((string) $request->input('switch_tab'))
                : 'all';
            $tab = in_array($requestedTab, self::VALID_TABS, true) ? $requestedTab : 'all';

            $filters = [
                'tab' => $tab,
                'search' => $currentFilters['search'],
                'status' => '',
                'category_id' => $currentFilters['category_id'],
                'period_id' => $currentFilters['period_id'],
            ];
        } else {
            $filters = $this->normalizeFilters($request->only([
                'tab',
                'search',
                'status',
                'category_id',
                'period_id',
            ]));
        }

        session()->put(self::FILTER_SESSION_KEY, $filters);

        return redirect()->route('admin.registrations.index');
    }

    /**
     * Hapus seluruh filter aktif dari session (PRG privacy-first).
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.registrations.index');
    }

    /**
     * Tampilkan 360-degree detail pendaftar / peserta.
     */
    public function show(Registration $registration): View
    {
        $registration->load([
            'user.applicantProfile',
            'period',
            'category',
            'applicantProfile',
            'practiceDetail.studyProgram',
            'activityDetail',
            'documents.documentType',
            'documents.verifiedBy',
            'rotations.jaksa',
            'rotations.assignedBy',
        ]);

        return view('admin.registrations.show', compact('registration'));
    }

    /**
     * Tampilkan formulir edit pendaftar / peserta.
     */
    public function edit(Registration $registration): View
    {
        $registration->load([
            'user.applicantProfile',
            'period',
            'category',
            'practiceDetail',
            'activityDetail',
        ]);

        $periods = Period::orderByDesc('is_active')->orderByDesc('registration_start_at')->get();
        $categories = SubmissionCategory::with('studyPrograms:id')
            ->where(function ($q) use ($registration) {
                $q->where('is_active', true)
                    ->orWhere('id', $registration->category_id);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $studyPrograms = StudyProgram::with('submissionCategories:id,slug')
            ->orderBy('name')
            ->get();
        $faculties = $studyPrograms
            ->where('kategori', '!=', StudyProgram::KATEGORI_SMA_SMK)
            ->pluck('faculty')
            ->filter(fn (?string $faculty): bool => filled($faculty))
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('admin.registrations.edit', compact(
            'registration',
            'periods',
            'categories',
            'studyPrograms',
            'faculties'
        ));
    }

    /**
     * Perbarui data pendaftar / peserta.
     */
    public function update(Request $request, Registration $registration): RedirectResponse
    {
        $validated = $this->validateRegistrationPayload($request, $registration);
        $category = SubmissionCategory::findOrFail($validated['category_id']);
        $selectedProdi = ! empty($validated['study_program_id'])
            ? StudyProgram::find($validated['study_program_id'])
            : null;

        $this->validateStudyProgramAlignment($validated, $category, $selectedProdi);

        if ($category->requiresPeriod() && empty($validated['period_id'])) {
            throw ValidationException::withMessages([
                'period_id' => 'Gelombang Periode wajib dipilih untuk kategori Magang.',
            ]);
        }

        $oldPeriodId = $registration->period_id;
        $oldCategoryId = $registration->category_id;

        DB::transaction(function () use ($validated, $request, $registration, $oldPeriodId, $oldCategoryId, $category, $selectedProdi) {
            $period = ! empty($validated['period_id'])
                ? Period::whereKey($validated['period_id'])->lockForUpdate()->first()
                : null;

            $lockedRegistration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            $currentStatus = $lockedRegistration->status;

            if ($period && ! in_array($currentStatus, ['draft', 'ditolak'], true)) {
                $this->ensurePoolQuotaAvailable(
                    $period,
                    $category,
                    max(1, (int) ($validated['jumlah_peserta'] ?? 1)),
                    $lockedRegistration->id
                );
            }

            // 1. Update User
            $targetUser = $registration->user;
            abort_unless($targetUser && $targetUser->isPemohon(), 403, 'Hanya akun pemohon yang dapat diperbarui melalui modul ini.');
            $nextIsActive = $request->has('is_active') ? $request->boolean('is_active') : (bool) $targetUser->is_active;

            $targetUser->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'] ?? null,
                'is_active' => $nextIsActive,
            ]);

            if (! $nextIsActive) {
                $targetUser->forceFill(['remember_token' => null])->save();
                DB::table('sessions')->where('user_id', $targetUser->id)->delete();
            }

            // 2. Update or create ApplicantProfile
            $isMahasiswa = $validated['applicant_type'] === ApplicantProfile::TYPE_MAHASISWA;
            $isUmum = $validated['applicant_type'] === ApplicantProfile::TYPE_UMUM;
            $existingProfile = $registration->user?->applicantProfile;
            $resolvedJenjang = $validated['jenjang_pendidikan'] ?? null;
            if (blank($resolvedJenjang)) {
                $resolvedJenjang = match (true) {
                    $isUmum => null,
                    $validated['applicant_type'] === ApplicantProfile::TYPE_SISWA_SMK => in_array($existingProfile?->jenjang_pendidikan, ApplicantProfile::JENJANG_SISWA, true)
                        ? $existingProfile->jenjang_pendidikan
                        : 'SMK',
                    $isMahasiswa => in_array($existingProfile?->jenjang_pendidikan, ApplicantProfile::JENJANG_MAHASISWA, true)
                        ? $existingProfile->jenjang_pendidikan
                        : ($this->isDiplomaProgram($selectedProdi, $validated['study_program'] ?? '', $validated['faculty'] ?? null) ? 'D3' : 'S1'),
                    default => $existingProfile?->jenjang_pendidikan,
                };
            }

            $profileData = [
                'applicant_type' => $validated['applicant_type'],
                'jenjang_pendidikan' => $resolvedJenjang,
                'institution_name' => $validated['institution_name'],
                'nim_nisn' => ! empty($validated['nim_nisn']) ? $validated['nim_nisn'] : null,
                'faculty' => $isMahasiswa ? ($validated['faculty'] ?? null) : null,
                'study_program' => $validated['study_program'] ?? null,
                'semester' => filled($validated['semester'] ?? null) ? (int) $validated['semester'] : null,
            ];
            if (! empty($validated['gender'])) {
                $profileData['gender'] = match ($validated['gender']) {
                    'L' => 'Laki-laki',
                    'P' => 'Perempuan',
                    default => $validated['gender'],
                };
            }
            if (! empty($validated['address'])) {
                $profileData['address'] = $validated['address'];
            }
            if (! empty($validated['birth_place'])) {
                $profileData['birth_place'] = $validated['birth_place'];
            }
            if (! empty($validated['birth_date'])) {
                $profileData['birth_date'] = $validated['birth_date'];
            }

            ApplicantProfile::updateOrCreate(
                ['user_id' => $registration->user_id],
                $profileData
            );

            // 3. Update Registration (status tetap dikelola otomatis oleh sistem)
            $submittedAt = $lockedRegistration->submitted_at;
            if ($submittedAt === null && $currentStatus !== 'draft') {
                $submittedAt = now();
            }

            $resolvedPeriodId = $category->requiresPeriod() ? $period?->id : null;
            $resolvedAbstract = $category->has_abstract
                ? (array_key_exists('research_abstract', $validated) ? $validated['research_abstract'] : $lockedRegistration->research_abstract)
                : null;

            $lockedRegistration->update([
                'period_id' => $resolvedPeriodId,
                'category_id' => $validated['category_id'],
                'motivation' => $validated['motivation'] ?? null,
                'research_abstract' => $resolvedAbstract,
                'keterangan_admin' => $validated['keterangan_admin'] ?? null,
                'submitted_at' => $submittedAt,
            ]);

            // 4. Practice / Activity Detail
            $this->syncRegistrationDetail($lockedRegistration, $category, $validated, $selectedProdi);

            if ($lockedRegistration->period_id && $category->hasQuotaLimit()) {
                Quota::syncFilled(
                    $lockedRegistration->period_id,
                    $lockedRegistration->category_id,
                    $period?->quota_reset_at ?? false,
                    $category
                );
            }
            if ($oldPeriodId && ($oldPeriodId !== $lockedRegistration->period_id || $oldCategoryId !== $lockedRegistration->category_id)) {
                Quota::syncFilled($oldPeriodId, $oldCategoryId);
            }
        });

        return redirect()->route('admin.registrations.show', $registration)
            ->with('success', "Data pendaftaran {$registration->registration_number} berhasil diperbarui.");
    }

    /**
     * Hapus data pendaftaran.
     */
    public function destroy(Registration $registration): RedirectResponse
    {
        if ($registration->rotations()->where('status', 'active')->exists()) {
            return redirect()->back()
                ->with('error', "Pendaftaran {$registration->registration_number} tidak dapat dihapus karena masih memiliki rotasi pembimbing jaksa yang aktif. Harap selesaikan rotasi terlebih dahulu.");
        }

        $registrationId = $registration->id;
        $regNumber = $registration->registration_number;
        $periodId = $registration->period_id;
        $categoryId = $registration->category_id;

        DB::transaction(function () use ($registration, $periodId, $categoryId) {
            $registration->delete();
            Quota::syncFilled($periodId, $categoryId);
        });

        Storage::disk('local')->deleteDirectory("registrations/{$registrationId}");

        return redirect()->route('admin.registrations.index')
            ->with('success', "Pendaftaran {$regNumber} berhasil dihapus.");
    }

    /**
     * Normalisasikan struktur parameter filter daftar pendaftar & peserta.
     *
     * @param  array<string, mixed>  $raw
     * @return array{tab: string, search: string, status: string, category_id: string, period_id: string}
     */
    protected function normalizeFilters(array $raw): array
    {
        $readValue = static fn (mixed $value): string => (is_string($value) || is_int($value) || is_float($value))
            ? trim((string) $value)
            : '';

        $tab = $readValue($raw['tab'] ?? 'all');
        if (! in_array($tab, self::VALID_TABS, true)) {
            $tab = 'all';
        }

        $search = $readValue($raw['search'] ?? '');

        $status = $readValue($raw['status'] ?? '');
        if ($status !== self::STATUS_UNREGISTERED && ! in_array($status, self::VALID_STATUSES, true)) {
            $status = '';
        }

        return [
            'tab' => $tab,
            'search' => $search,
            'status' => $status,
            'category_id' => $readValue($raw['category_id'] ?? ''),
            'period_id' => $readValue($raw['period_id'] ?? ''),
        ];
    }

    /**
     * Validasi payload form edit pendaftaran.
     *
     * @return array<string, mixed>
     */
    protected function validateRegistrationPayload(Request $request, Registration $registration): array
    {
        $emailUniqueRule = Rule::unique('users', 'email')->ignore($registration->user_id);

        $applicantType = $request->input('applicant_type');
        $isMahasiswa = $applicantType === ApplicantProfile::TYPE_MAHASISWA;
        $isUmum = $applicantType === ApplicantProfile::TYPE_UMUM;

        $facultyRules = ['nullable', 'string', 'max:255'];
        if ($isMahasiswa) {
            $facultyRules[] = Rule::exists('study_programs', 'faculty')
                ->where(fn ($query) => $query->where('kategori', '!=', StudyProgram::KATEGORI_SMA_SMK));
        }

        $rules = [
            // User fields
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $emailUniqueRule],
            'phone_number' => ['nullable', 'string', 'max:15', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'is_active' => ['nullable', 'boolean'],

            // Profile fields
            'applicant_type' => ['required', Rule::in([
                ApplicantProfile::TYPE_MAHASISWA,
                ApplicantProfile::TYPE_SISWA_SMK,
                ApplicantProfile::TYPE_UMUM,
            ])],
            'jenjang_pendidikan' => ['nullable', 'string', Rule::in(ApplicantProfile::JENJANG_OPTIONS)],
            'institution_name' => ['required', 'string', 'max:255'],
            'nim_nisn' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\/.-]+$/'],
            'faculty' => $facultyRules,
            'study_program' => [$isUmum ? 'nullable' : 'required', 'nullable', 'string', 'max:255'],
            'semester' => [$isMahasiswa ? 'required' : 'nullable', 'nullable', 'integer', 'min:1', 'max:14'],
            'gender' => ['nullable', 'string', Rule::in(['Laki-laki', 'Perempuan', 'L', 'P'])],
            'address' => ['nullable', 'string', 'max:1000'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'after_or_equal:1900-01-01', 'before:today'],

            // Registration fields
            'period_id' => ['nullable', 'exists:periods,id'],
            'category_id' => ['required', 'exists:submission_categories,id'],
            'motivation' => ['nullable', 'string', 'max:5000'],
            'research_abstract' => ['nullable', 'string', 'max:10000'],
            'keterangan_admin' => ['nullable', 'string', 'max:2000'],

            // Practice / Activity details
            'study_program_id' => ['nullable', 'exists:study_programs,id'],
            'jenis_program' => ['nullable', Rule::in(['MAGANG', 'PKL'])],
            'jumlah_peserta' => ['nullable', 'integer', 'in:1'],
            'tujuan' => ['nullable', 'string', 'max:5000'],
            'judul_kegiatan' => ['nullable', 'string', 'max:255'],
            'jenis_kegiatan' => ['nullable', Rule::in(['PENELITIAN', 'PENKUM_LUHKUM', 'PENGADILAN_SEMU'])],
            'deskripsi_kegiatan' => ['nullable', 'string', 'max:10000'],
            'tanggal_pelaksanaan' => ['nullable', 'date'],
        ];

        return $request->validate($rules, [
            'phone_number.max' => 'Nomor WhatsApp maksimal 15 karakter.',
            'phone_number.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'nim_nisn.max' => 'NIM / NISN maksimal 50 karakter.',
            'nim_nisn.regex' => 'NIM / NISN hanya boleh berisi huruf, angka, garis miring (/), tanda hubung (-), atau titik.',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'birth_date.after_or_equal' => 'Tanggal lahir tidak boleh sebelum 1 Januari 1900.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'address.max' => 'Alamat domisili maksimal 1000 karakter.',
            'motivation.max' => 'Keterangan tambahan maksimal 5000 karakter.',
            'keterangan_admin.max' => 'Catatan admin maksimal 2000 karakter.',
            'tujuan.max' => 'Tujuan magang / PKL maksimal 5000 karakter.',
            'deskripsi_kegiatan.max' => 'Deskripsi kegiatan maksimal 10000 karakter.',
            'jumlah_peserta.integer' => 'Jumlah peserta tidak valid.',
            'jumlah_peserta.in' => 'Pengajuan hanya diperbolehkan secara individu (1 peserta).',
        ]);
    }

    /**
     * Validasi kesesuaian tipe pemohon dan program studi terhadap kategori Magang Hukum / Non-Hukum & SMA/SMK.
     *
     * @param  array<string, mixed>  $validated
     */
    protected function validateStudyProgramAlignment(
        array $validated,
        ?SubmissionCategory $category = null,
        ?StudyProgram $selectedProdi = null,
    ): void {
        $category ??= SubmissionCategory::find($validated['category_id']);
        if (! $category) {
            return;
        }

        $applicantType = $validated['applicant_type'];
        if ($selectedProdi === null && ! empty($validated['study_program_id'])) {
            $selectedProdi = StudyProgram::find($validated['study_program_id']);
        }

        $isHukumProgram = $this->resolvesToHukumStudyProgram($selectedProdi, $validated['study_program'] ?? '', $validated['faculty'] ?? null);
        $isDiplomaProgram = $this->isDiplomaProgram($selectedProdi, $validated['study_program'] ?? '', $validated['faculty'] ?? null);

        if ($category->isMagangHukum()) {
            if ($applicantType === ApplicantProfile::TYPE_UMUM) {
                throw ValidationException::withMessages([
                    'applicant_type' => 'Kategori Magang Hukum hanya diperuntukkan bagi Mahasiswa S1 Program Studi Hukum.',
                ]);
            }

            if ($applicantType === 'siswa_smk') {
                throw ValidationException::withMessages([
                    'applicant_type' => 'Kategori Magang Hukum hanya diperuntukkan bagi Mahasiswa S1 Program Studi Hukum, bukan Siswa SMA/SMK.',
                ]);
            }

            if ($isDiplomaProgram) {
                $errorField = $selectedProdi ? 'study_program_id' : 'study_program';
                throw ValidationException::withMessages([
                    $errorField => 'Mahasiswa D3/D4 mengikuti program PKL di kategori Magang/PKL Non-Hukum & SMA/SMK, bukan Magang Hukum (khusus S1 Hukum).',
                ]);
            }

            if (($validated['jenis_program'] ?? null) === 'PKL') {
                throw ValidationException::withMessages([
                    'jenis_program' => 'Jenis program untuk kategori Magang Hukum harus MAGANG (khusus Mahasiswa S1 Hukum).',
                ]);
            }
        }

        $allowedStudyProgramIds = $selectedProdi
            ? $category->studyPrograms()
                ->pluck('study_programs.id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all()
            : [];
        $hasDynamicWhitelist = $allowedStudyProgramIds !== [];

        if ($selectedProdi && $hasDynamicWhitelist && ! in_array((int) $selectedProdi->id, $allowedStudyProgramIds, true)) {
            throw ValidationException::withMessages([
                'study_program_id' => "Program studi / jurusan yang dipilih tidak terdaftar pada kategori pengajuan {$category->name}.",
            ]);
        }

        if (! $category->isMagangHukum() && ! $category->isMagangNonHukum()) {
            return;
        }

        if ($category->isMagangHukum()) {
            if (! $hasDynamicWhitelist && $selectedProdi && $selectedProdi->kategori !== 'HUKUM') {
                throw ValidationException::withMessages([
                    'study_program_id' => 'Program Studi yang dipilih bukan rumpun Hukum. Gunakan kategori Magang/PKL Non-Hukum & SMA/SMK.',
                ]);
            }

            if (! $selectedProdi && ! $isHukumProgram) {
                throw ValidationException::withMessages([
                    'study_program' => 'Program Studi pada kategori Magang Hukum harus berasal dari rumpun Ilmu Hukum / Syariah.',
                ]);
            }

            return;
        }

        if ($applicantType === ApplicantProfile::TYPE_UMUM) {
            throw ValidationException::withMessages([
                'applicant_type' => 'Kategori Magang/PKL Non-Hukum & SMA/SMK hanya diperuntukkan bagi Mahasiswa atau Siswa SMA/SMK.',
            ]);
        }

        // Kategori Magang/PKL Non-Hukum & SMA/SMK:
        // - Mahasiswa S1 Non-Hukum = MAGANG; Mahasiswa D3/D4 Non-Hukum = PKL (shared D3-S1 prodi mengizinkan MAGANG & PKL)
        // - Siswa SMA/SMK = prodi SMA_SMK & jenis_program PKL
        if (! $hasDynamicWhitelist && $selectedProdi && $selectedProdi->kategori === 'HUKUM' && ! $isDiplomaProgram) {
            throw ValidationException::withMessages([
                'study_program_id' => 'Mahasiswa S1 Program Studi Hukum wajib didaftarkan pada kategori Magang Hukum.',
            ]);
        }

        if (! $selectedProdi && $applicantType === 'mahasiswa' && $isHukumProgram && ! $isDiplomaProgram) {
            throw ValidationException::withMessages([
                'study_program' => 'Mahasiswa S1 Program Studi Hukum wajib didaftarkan pada kategori Magang Hukum.',
            ]);
        }

        if ($applicantType === 'siswa_smk') {
            if ($selectedProdi && $selectedProdi->kategori !== 'SMA_SMK') {
                throw ValidationException::withMessages([
                    'study_program_id' => 'Siswa SMA/SMK harus memilih Program Studi / Jurusan kategori SMA/SMK.',
                ]);
            }

            if (($validated['jenis_program'] ?? null) === 'MAGANG') {
                throw ValidationException::withMessages([
                    'jenis_program' => 'Siswa SMA/SMK mengikuti jenis program PKL, bukan MAGANG.',
                ]);
            }
        }

        if ($applicantType === 'mahasiswa' && $selectedProdi && $selectedProdi->kategori === 'SMA_SMK') {
            throw ValidationException::withMessages([
                'study_program_id' => 'Mahasiswa harus memilih Program Studi kategori Non-Hukum (D3 - S1), bukan jurusan SMA/SMK.',
            ]);
        }

        if ($isDiplomaProgram && ($validated['jenis_program'] ?? null) === 'MAGANG') {
            throw ValidationException::withMessages([
                'jenis_program' => 'Mahasiswa D3/D4 mengikuti jenis program PKL pada kategori Magang/PKL Non-Hukum & SMA/SMK, sedangkan MAGANG khusus Mahasiswa S1.',
            ]);
        }
    }

    protected function isDiplomaProgram(?StudyProgram $selectedProdi, string $studyProgramName, ?string $faculty): bool
    {
        if ($selectedProdi && $selectedProdi->isDiplomaProgram()) {
            return true;
        }

        $haystack = $studyProgramName.' '.($faculty ?? '');

        return (bool) preg_match('/\b(d\s?-?\s?[1-4]|diploma|sarjana terapan)\b/i', $haystack);
    }

    protected function resolvesToHukumStudyProgram(?StudyProgram $selectedProdi, string $studyProgramName, ?string $faculty): bool
    {
        if ($selectedProdi) {
            return $selectedProdi->kategori === 'HUKUM';
        }

        $normalized = strtolower(trim($studyProgramName));
        if ($normalized !== '') {
            $matched = StudyProgram::whereRaw('LOWER(name) = ?', [$normalized])->first();
            if ($matched) {
                return $matched->kategori === 'HUKUM';
            }
        }

        return StudyProgram::categoryFromName($studyProgramName, $faculty) === StudyProgram::KATEGORI_HUKUM;
    }

    /**
     * Pastikan kuota pool Magang Hukum / Non-Hukum & SMA/SMK (maks 25 peserta) tidak terlampaui.
     */
    protected function ensurePoolQuotaAvailable(
        Period $period,
        SubmissionCategory $category,
        int $incomingParticipants,
        ?int $excludeRegistrationId = null
    ): void {
        if (! $category->isMagangHukum() && ! $category->isMagangNonHukum()) {
            return;
        }

        $quotaService = app(ApplicantQuotaService::class);
        $poolCapacity = $quotaService->resolveAdminPoolCapacity($period, $category);
        $currentFilled = $quotaService->countEligiblePoolParticipants(
            $period,
            $category->isMagangHukum(),
            $excludeRegistrationId
        );

        if (($currentFilled + $incomingParticipants) > $poolCapacity) {
            $remaining = max(0, $poolCapacity - $currentFilled);

            throw ValidationException::withMessages([
                'category_id' => "Kuota {$category->name} pada periode {$period->name} tidak mencukupi (terisi {$currentFilled}/{$poolCapacity} peserta, sisa {$remaining}, diajukan {$incomingParticipants} peserta). Maksimal {$poolCapacity} peserta.",
            ]);
        }
    }

    /**
     * Sinkronkan detail praktik atau kegiatan non-magang sesuai kategori terpilih.
     *
     * @param  array<string, mixed>  $validated
     */
    protected function syncRegistrationDetail(
        Registration $registration,
        SubmissionCategory $category,
        array $validated,
        ?StudyProgram $selectedProdi = null,
    ): void {
        if ($category->isActivityCategory()) {
            $defaultJenis = match ($category->slug) {
                SubmissionCategory::SLUG_PENELITIAN => 'PENELITIAN',
                SubmissionCategory::SLUG_PENKUM_LUHKUM => 'PENKUM_LUHKUM',
                SubmissionCategory::SLUG_PENGADILAN_SEMU => 'PENGADILAN_SEMU',
                default => 'PENELITIAN',
            };
            $jenisKegiatan = ! empty($validated['jenis_kegiatan']) ? $validated['jenis_kegiatan'] : $defaultJenis;

            RegistrationActivityDetail::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'jenis_kegiatan' => $jenisKegiatan,
                    'judul_kegiatan' => ! empty($validated['judul_kegiatan']) ? $validated['judul_kegiatan'] : ($validated['motivation'] ?? ('Kegiatan '.$category->name)),
                    'deskripsi_kegiatan' => $validated['deskripsi_kegiatan'] ?? ($validated['motivation'] ?? null),
                    'tanggal_pelaksanaan' => $validated['tanggal_pelaksanaan'] ?? now()->addDays(14)->toDateString(),
                    'jumlah_peserta' => 1,
                    'asal_instansi' => $validated['institution_name'],
                ]
            );

            $registration->practiceDetail()?->delete();

            return;
        }

        if ($selectedProdi === null && ! empty($validated['study_program_id'])) {
            $selectedProdi = StudyProgram::find($validated['study_program_id']);
        }
        $isDiplomaProgram = $this->isDiplomaProgram($selectedProdi, $validated['study_program'] ?? '', $validated['faculty'] ?? null);

        $jenisProgram = $validated['jenis_program'] ?? null;
        if ($category->isMagangHukum()) {
            $jenisProgram = 'MAGANG';
        } elseif ($validated['applicant_type'] === 'siswa_smk' || $isDiplomaProgram) {
            $jenisProgram = 'PKL';
        } elseif (! in_array($jenisProgram, ['MAGANG', 'PKL'], true)) {
            $jenisProgram = 'MAGANG';
        }

        $studyProgramCategory = $selectedProdi?->kategori === StudyProgram::KATEGORI_HUKUM
            ? StudyProgram::KATEGORI_HUKUM
            : StudyProgram::categoryFromName($validated['study_program'] ?? null, $validated['faculty'] ?? null);

        RegistrationPracticeDetail::updateOrCreate(
            ['registration_id' => $registration->id],
            [
                'study_program_id' => $validated['study_program_id'] ?? null,
                'study_program' => $validated['study_program'] ?? null,
                'faculty' => $validated['applicant_type'] === ApplicantProfile::TYPE_MAHASISWA ? ($validated['faculty'] ?? null) : null,
                'study_program_category' => $studyProgramCategory,
                'jenis_program' => $jenisProgram,
                'asal_instansi' => $validated['institution_name'],
                'semester' => filled($validated['semester'] ?? null) ? (string) $validated['semester'] : null,
                'jumlah_peserta' => 1,
                'tujuan' => $validated['tujuan'] ?? ($validated['motivation'] ?? null),
            ]
        );

        $registration->activityDetail()?->delete();
    }
}
