<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\JaksaMentor;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Services\RotationPickerService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlacementController extends Controller
{
    public function __construct(
        protected RotationPickerService $rotationService
    ) {}

    /**
     * Tampilkan matriks penempatan, antrean mahasiswa siap ditempatkan, dan kapasitas Jaksa.
     */
    public function index(Request $request): View
    {
        // 0. Jalankan pemrosesan otomatis rotasi kedaluwarsa & penempatan terlebih dahulu
        $autoRotationSummary = $this->rotationService->processAutomaticRotations();

        // 1. Antrean pendaftar yang siap ditempatkan (status disetujui atau penempatan tanpa rotasi aktif, seluruh peserta Magang / PKL)
        $queueRegistrations = Registration::with([
            'user',
            'period',
            'category',
            'applicantProfile',
            'practiceDetail.studyProgram',
            'activityDetail',
            'rotations.jaksa',
        ])
            ->readyForPlacement()
            ->orderBy('updated_at', 'desc')
            ->get();

        // 2. Matriks Penempatan Aktif
        $activeRotations = PlacementRotation::with([
            'registration.user',
            'registration.applicantProfile',
            'registration.category',
            'registration.period',
            'registration.practiceDetail.studyProgram',
            'registration.activityDetail',
            'registration.rotations',
            'jaksa',
        ])
            ->where('status', 'active')
            ->orderBy('end_date', 'asc')
            ->get();

        // 3. Riwayat log rotasi yang telah selesai (filter Hukum vs Non-Hukum di query sebelum paginate)
        $completedRelations = [
            'registration.user',
            'registration.category',
            'registration.practiceDetail.studyProgram',
            'registration.applicantProfile',
            'jaksa',
            'assignedBy',
        ];

        $completedHukumRotations = PlacementRotation::with($completedRelations)
            ->where('status', 'completed')
            ->whereHas('registration', fn ($q) => $q->hukumMagang())
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'hukum_completed_page');

        $completedNonHukumRotations = PlacementRotation::with($completedRelations)
            ->where('status', 'completed')
            ->where(function ($q) {
                $q->whereDoesntHave('registration', fn ($rq) => $rq->hukumMagang());
            })
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'non_hukum_completed_page');

        // 4. Penentuan tab aktif ('hukum' | 'non-hukum') dan pemecahan data per jalur
        $queryTab = $request->query('tab');
        $requestedTab = is_string($queryTab) && $queryTab !== ''
            ? $queryTab
            : (string) session('active_placement_tab', 'hukum');
        $activeTab = $requestedTab === 'non-hukum' ? 'non-hukum' : 'hukum';
        $completedRotations = $activeTab === 'non-hukum' ? $completedNonHukumRotations : $completedHukumRotations;

        $queuedHukumRegistrations = $queueRegistrations->filter(fn (Registration $reg) => $reg->isHukumMagang())->values();
        $queuedNonHukumRegistrations = $queueRegistrations->reject(fn (Registration $reg) => $reg->isHukumMagang())->values();

        $activeHukumRotations = $activeRotations->filter(fn (PlacementRotation $rot) => $rot->registration?->isHukumMagang())->values();
        $activeNonHukumRotations = $activeRotations->reject(fn (PlacementRotation $rot) => $rot->registration?->isHukumMagang())->values();

        $activeDepartmentModels = Schema::hasTable('departments')
            ? Department::active()->get()->keyBy('slug')
            : collect();
        $departmentOptions = $activeDepartmentModels->isNotEmpty()
            ? $activeDepartmentModels->pluck('name', 'slug')->toArray()
            : JaksaMentor::DEPARTMENTS;

        $fallbackAbbreviations = [
            'pidum' => 'PIDUM',
            'pidsus' => 'PIDSUS',
            'datun' => 'DATUN',
            'intel' => 'INTEL',
            'intelijen' => 'INTEL',
            'barang_bukti' => 'PB3R',
            'barang-bukti' => 'PB3R',
            'pembinaan' => 'PEMBINAAN',
        ];

        // Statistik sebaran & kebutuhan peserta Non-Hukum & SMA/SMK aktif per Bidang / Subbagian
        $matchKeysByDeptKey = [];
        $deptKeysByAlias = [];
        foreach (array_keys($departmentOptions) as $deptKey) {
            $matchKeys = Department::matchingSlugs((string) $deptKey);
            $matchKeysByDeptKey[$deptKey] = $matchKeys;

            foreach ($matchKeys as $alias) {
                $deptKeysByAlias[$alias][$deptKey] = $deptKey;
            }
        }

        $rotationsByDeptKey = [];
        foreach ($activeNonHukumRotations as $rot) {
            $rotDepartment = $rot->department ?? $rot->jaksa?->department;
            if (! is_string($rotDepartment) || ! isset($deptKeysByAlias[$rotDepartment])) {
                continue;
            }

            foreach ($deptKeysByAlias[$rotDepartment] as $matchedDeptKey) {
                $rotationsByDeptKey[$matchedDeptKey][] = $rot;
            }
        }

        $nonHukumDepartmentStats = [];
        foreach ($departmentOptions as $deptKey => $deptLabel) {
            $matchKeys = $matchKeysByDeptKey[$deptKey];
            $deptRotations = collect($rotationsByDeptKey[$deptKey] ?? []);

            $departmentModel = $activeDepartmentModels->get((string) $deptKey);
            if (! $departmentModel) {
                foreach ($matchKeys as $aliasSlug) {
                    if ($activeDepartmentModels->has($aliasSlug)) {
                        $departmentModel = $activeDepartmentModels->get($aliasSlug);
                        break;
                    }
                }
            }

            $activeRegistrationsCount = $deptRotations->count();
            $activeParticipantsCount = (int) $deptRotations->sum(
                fn (PlacementRotation $rot) => max(1, (int) ($rot->registration?->practiceDetail?->jumlah_peserta ?? 1))
            );
            $activeCount = $activeParticipantsCount;
            $targetQuota = (int) ($departmentModel?->target_quota ?? 0);
            $neededCount = max(0, $targetQuota - $activeCount);
            $isNeedMet = $targetQuota > 0 && $activeCount >= $targetQuota;
            $priorityStatus = match (true) {
                $neededCount > 0 => 'butuh',
                $targetQuota > 0 => 'terpenuhi',
                default => 'fleksibel',
            };
            $abbreviation = filled($departmentModel?->abbreviation)
                ? (string) $departmentModel->abbreviation
                : ($fallbackAbbreviations[strtolower((string) $deptKey)] ?? null);

            $nonHukumDepartmentStats[$deptKey] = [
                'key' => $deptKey,
                'slug' => (string) $deptKey,
                'label' => $deptLabel,
                'abbreviation' => $abbreviation,
                'active_registrations' => $activeRegistrationsCount,
                'active_participants' => $activeParticipantsCount,
                'active_count' => $activeCount,
                'target_quota' => $targetQuota,
                'needed_count' => $neededCount,
                'is_need_met' => $isNeedMet,
                'priority_status' => $priorityStatus,
            ];
        }

        // Urutkan rekomendasi bidang tujuan: bidang dengan kebutuhan terbanyak (needed_count terbesar) berada di urutan teratas.
        uasort($nonHukumDepartmentStats, function (array $a, array $b): int {
            $rankA = match ($a['priority_status']) {
                'butuh' => 0,
                'fleksibel' => 1,
                default => 2,
            };
            $rankB = match ($b['priority_status']) {
                'butuh' => 0,
                'fleksibel' => 1,
                default => 2,
            };

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            if ($rankA === 0) {
                if ($a['needed_count'] !== $b['needed_count']) {
                    return $b['needed_count'] <=> $a['needed_count'];
                }

                return $a['active_count'] <=> $b['active_count'];
            }

            return 0;
        });

        // 5. Rekap beban kerja Jaksa
        $jaksaMentors = JaksaMentor::withCount(['rotations as active_mentees_count' => function ($query) {
            $query->where('status', 'active');
        }])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        // Seluruh Jaksa aktif untuk dropdown modal
        $activeJaksas = $jaksaMentors->where('is_active', true)->values();

        // Daftar registrasi Magang Hukum di antrean untuk Semi-Auto Random Picker
        $pickerHukumRegistrations = $queuedHukumRegistrations;

        // Daftar registrasi untuk modal penempatan manual / rotasi antar bidang (antrean + penempatan aktif)
        $manualPlacementRegistrations = $queueRegistrations
            ->concat($activeRotations->pluck('registration')->filter())
            ->unique('id')
            ->values();

        // Peta bidang aktif saat ini per registration_id untuk konteks UI Rotasi / Pindah Bidang
        $activeDepartmentByRegistration = $activeRotations
            ->mapWithKeys(fn (PlacementRotation $rot) => [$rot->registration_id => $rot->department])
            ->toArray();

        $activeDepartmentLabelByRegistration = $activeRotations
            ->mapWithKeys(fn (PlacementRotation $rot) => [$rot->registration_id => $rot->departmentLabel()])
            ->toArray();

        // Hitung 3 Bento Cards Metrik
        $totalActiveMentees = $activeRotations->count();
        $availableJaksaCount = $jaksaMentors->where('is_active', true)
            ->filter(fn (JaksaMentor $j) => $j->active_mentees_count < min(JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $j->max_mentee_capacity)))
            ->count();

        $metrics = [
            'queue_count' => $queueRegistrations->count(),
            'active_rotations_count' => $totalActiveMentees,
            'available_jaksa_count' => $availableJaksaCount,
        ];

        return view('admin.placements.index', compact(
            'activeTab',
            'queueRegistrations',
            'activeRotations',
            'completedRotations',
            'queuedHukumRegistrations',
            'queuedNonHukumRegistrations',
            'activeHukumRotations',
            'activeNonHukumRotations',
            'completedHukumRotations',
            'completedNonHukumRotations',
            'departmentOptions',
            'nonHukumDepartmentStats',
            'jaksaMentors',
            'activeJaksas',
            'pickerHukumRegistrations',
            'manualPlacementRegistrations',
            'activeDepartmentByRegistration',
            'activeDepartmentLabelByRegistration',
            'metrics',
            'autoRotationSummary'
        ));
    }

    /**
     * Simpan tab penempatan aktif ke session tanpa mengubah query string URL.
     */
    public function switchTab(Request $request): JsonResponse|RedirectResponse
    {
        $requestedTab = is_scalar($request->input('tab'))
            ? trim((string) $request->input('tab'))
            : 'hukum';
        $tab = $requestedTab === 'non-hukum' ? 'non-hukum' : 'hukum';

        session()->put('active_placement_tab', $tab);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['tab' => $tab]);
        }

        return redirect()->route('admin.placements.index');
    }

    /**
     * Memicu Random Picker (semi-otomatis atau acak penuh) rotasi 2 mingguan untuk antrean peserta Magang Hukum.
     */
    public function runRandomPicker(Request $request, ?RotationPickerService $service = null): RedirectResponse
    {
        $service = $service ?? $this->rotationService;

        $request->validate([
            'start_date' => ['nullable', 'date'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'selected_registrations' => ['nullable', 'array'],
            'selected_registrations.*' => ['integer', 'exists:registrations,id'],
            'assignments' => ['nullable', 'array'],
            'assignments.*' => ['nullable', 'integer', 'exists:jaksa_mentors,id'],
        ], [
            'assignments.*.exists' => 'Jaksa pembimbing yang dipilih tidak terdaftar.',
        ]);

        $registrations = Registration::with([
            'user',
            'period',
            'category',
            'practiceDetail.studyProgram',
            'activityDetail',
            'applicantProfile',
        ])
            ->readyForPlacement()
            ->get();

        if ($registrations->isEmpty()) {
            return redirect()->back()
                ->with('error', 'Tidak ada peserta Magang / PKL di antrean siap penempatan saat ini.');
        }

        $startDate = $request->filled('start_date') ? Carbon::parse($request->input('start_date')) : now();
        $durationDays = $request->integer('duration_days', 14);
        $filterHukumOnly = $request->boolean('hukum_only', true);

        if ($filterHukumOnly && $registrations->filter(fn (Registration $r) => $r->isHukumMagang())->isEmpty()) {
            return redirect()->back()
                ->with('error', 'Tidak ada peserta Magang Hukum di antrean siap penempatan saat ini. Peserta Magang/PKL Non-Hukum & SMA/SMK ditempatkan langsung pada Bidang/Subbagian tanpa rotasi Jaksa.');
        }

        if ($request->has('selected_registrations')) {
            $selectedIds = array_map('intval', $request->input('selected_registrations', []));
            $registrations = $registrations->whereIn('id', $selectedIds)->values();

            if ($registrations->isEmpty()) {
                return redirect()->back()
                    ->with('error', 'Pilih minimal satu peserta Magang Hukum sebelum memproses penempatan.');
            }
        }

        $assignmentsInput = collect($request->input('assignments', []))
            ->filter(fn ($jaksaId) => filled($jaksaId))
            ->all();

        try {
            $result = ! empty($assignmentsInput)
                ? $service->assignSemiAutomaticRotations($registrations, $assignmentsInput, $startDate, $durationDays, $filterHukumOnly)
                : $service->assignRotations($registrations, $startDate, $durationDays, $filterHukumOnly);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }

        if ($result['assigned'] > 0 && $result['unassigned'] === 0) {
            return redirect()->route('admin.placements.index')
                ->with('success', "Random Picker berhasil menempatkan {$result['assigned']} peserta Magang Hukum ke Jaksa pembimbing (rotasi {$durationDays} hari).");
        }

        if ($result['assigned'] > 0 && $result['unassigned'] > 0) {
            return redirect()->route('admin.placements.index')
                ->with('warning', "Random Picker selesai: {$result['assigned']} peserta berhasil ditempatkan, namun {$result['unassigned']} peserta belum mendapat Jaksa karena batasan kapasitas atau seluruh Jaksa telah pernah membimbing.");
        }

        return redirect()->route('admin.placements.index')
            ->with('error', "Seluruh ({$result['unassigned']}) peserta belum dapat ditempatkan otomatis karena seluruh Jaksa pembimbing aktif telah mencapai batas kapasitas (1 peserta/Jaksa) atau terkendala aturan rotasi no-repeat. Aktifkan/tambah Jaksa Pembimbing baru atau tunggu hingga ada rotasi aktif yang selesai.");
    }

    /**
     * Form submit untuk menetapkan Jaksa Pembimbing (Magang Hukum) atau Bidang/Subbagian (Non-Hukum & SMA/SMK) secara manual.
     */
    public function manualPlacement(Request $request, ?Registration $registration = null, ?RotationPickerService $service = null): RedirectResponse
    {
        $service = $service ?? $this->rotationService;

        if (! $registration) {
            $request->validate([
                'registration_id' => ['required', 'exists:registrations,id'],
            ], [
                'registration_id.required' => 'Peserta magang wajib dipilih.',
                'registration_id.exists' => 'Data pendaftaran peserta tidak ditemukan.',
            ]);

            $registration = Registration::findOrFail($request->input('registration_id'));
        }

        $registration->loadMissing(['category', 'practiceDetail.studyProgram', 'applicantProfile', 'period']);

        if (! $registration->isMagangPlacementEligible()) {
            return redirect()->back()
                ->with('error', 'Penempatan pembimbing & rotasi 2 mingguan hanya diperuntukkan bagi peserta layanan Magang / PKL.');
        }

        $studentName = $registration->user?->name ?? $registration->registration_number;

        if ($registration->isHukumMagang()) {
            $validated = $request->validate([
                'jaksa_id' => ['required', 'exists:jaksa_mentors,id'],
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                'notes' => ['nullable', 'string', 'max:1000'],
            ], [
                'jaksa_id.required' => 'Jaksa pembimbing wajib dipilih.',
                'jaksa_id.exists' => 'Jaksa pembimbing yang dipilih tidak terdaftar.',
                'start_date.required' => 'Tanggal mulai rotasi wajib diisi.',
                'end_date.required' => 'Tanggal selesai rotasi wajib diisi.',
                'end_date.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
            ]);

            $jaksa = JaksaMentor::findOrFail($validated['jaksa_id']);

            if (! $jaksa->is_active) {
                return redirect()->back()
                    ->with('error', 'Jaksa pembimbing yang dipilih sedang berstatus tidak aktif.');
            }

            try {
                $service->manualAssign(
                    $registration,
                    $jaksa,
                    Carbon::parse($validated['start_date']),
                    Carbon::parse($validated['end_date']),
                    $validated['notes'] ?? null
                );
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()
                    ->with('error', $e->getMessage());
            }

            $request->session()->put('active_placement_tab', 'hukum');

            return redirect()->route('admin.placements.index')
                ->with('success', "Penempatan manual mahasiswa {$studentName} ({$registration->registration_number}) ke Jaksa {$jaksa->name} berhasil disimpan.");
        }

        $allowedDepartments = Department::expandSlugAliases(array_keys(Department::activeOptionsWithFallback()));

        $validated = $request->validate([
            'jaksa_id' => [Rule::prohibitedIf(fn () => $request->filled('jaksa_id'))],
            'department' => ['required', 'string', Rule::in($allowedDepartments)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'jaksa_id.prohibited' => 'Peserta Magang/PKL Non-Hukum & SMA/SMK tidak menggunakan Jaksa Pembimbing; tempatkan langsung ke Bidang / Subbagian.',
            'department.required' => 'Bidang / Subbagian penempatan wajib dipilih untuk peserta Non-Hukum & SMA/SMK.',
            'department.in' => 'Bidang / Subbagian yang dipilih tidak valid.',
            'start_date.required' => 'Tanggal mulai penempatan wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
        ]);

        try {
            $rotation = $service->assignDepartmentPlacement(
                $registration,
                $validated['department'],
                Carbon::parse($validated['start_date']),
                $request->filled('end_date') ? Carbon::parse($validated['end_date']) : null,
                Auth::id(),
                $validated['notes'] ?? null
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }

        $departmentLabel = $rotation->departmentLabel() ?? $validated['department'];
        $request->session()->put('active_placement_tab', 'non-hukum');

        return redirect()->route('admin.placements.index')
            ->with('success', "Penempatan langsung peserta {$studentName} ({$registration->registration_number}) ke {$departmentLabel} berhasil disimpan.");
    }

    /**
     * Menyelesaikan masa rotasi aktif menjadi completed.
     */
    public function completeRotation(Request $request, PlacementRotation $rotation, ?RotationPickerService $service = null): RedirectResponse
    {
        $service = $service ?? $this->rotationService;
        $rotation->loadMissing(['registration.category', 'registration.practiceDetail.studyProgram', 'registration.applicantProfile']);
        $isHukum = $rotation->registration?->isHukumMagang() ?? true;

        $service->completeRotation($rotation);

        $regNumber = $rotation->registration?->registration_number ?? "#{$rotation->registration_id}";
        $request->session()->put('active_placement_tab', $isHukum ? 'hukum' : 'non-hukum');

        return redirect()->back()
            ->with('success', "Masa rotasi Ronde {$rotation->rotation_round} untuk mahasiswa {$regNumber} telah diselesaikan.");
    }

    /**
     * Menandai peserta magang telah menyelesaikan seluruh program magang secara manual.
     */
    public function finishInternship(Registration $registration): RedirectResponse
    {
        $registration->loadMissing(['user', 'category', 'practiceDetail.studyProgram', 'applicantProfile']);
        $isHukum = $registration->isHukumMagang();
        $studentName = $registration->user?->name ?? $registration->registration_number;

        if (! $registration->isMagangPlacementEligible()) {
            return redirect()->back()
                ->with('error', 'Penyelesaian magang pada modul penempatan hanya diperuntukkan bagi peserta layanan Magang / PKL.');
        }

        if (! in_array($registration->status, ['disetujui', 'penempatan', 'berlangsung'], true)) {
            $message = match ($registration->status) {
                'selesai' => "Peserta {$studentName} ({$registration->registration_number}) sudah berstatus Selesai magang.",
                'ditolak' => "Pengajuan {$registration->registration_number} berstatus Ditolak sehingga tidak dapat ditandai selesai magang.",
                default => "Status pengajuan {$registration->registration_number} saat ini belum berada pada tahap aktif magang untuk diselesaikan.",
            };
            session()->put('active_placement_tab', $isHukum ? 'hukum' : 'non-hukum');

            return redirect()->back()
                ->with('error', $message);
        }

        $invalidConcurrentStatus = false;

        DB::transaction(function () use ($registration, &$invalidConcurrentStatus) {
            $lockedRegistration = Registration::whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedRegistration->status, ['disetujui', 'penempatan', 'berlangsung'], true)) {
                $invalidConcurrentStatus = true;

                return;
            }

            $lockedRegistration->rotations()
                ->where('status', 'active')
                ->update(['status' => 'completed']);

            $lockedRegistration->update(['status' => 'selesai']);
        });

        session()->put('active_placement_tab', $isHukum ? 'hukum' : 'non-hukum');

        if ($invalidConcurrentStatus) {
            return redirect()->back()
                ->with('error', "Status pengajuan {$registration->registration_number} telah berubah dan tidak lagi berada pada tahap aktif magang.");
        }

        return redirect()->back()
            ->with('success', "Peserta {$studentName} ({$registration->registration_number}) berhasil ditandai selesai magang.");
    }
}
