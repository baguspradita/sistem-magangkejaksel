<?php

namespace App\Services;

use App\Models\Department;
use App\Models\JaksaMentor;
use App\Models\PlacementRotation;
use App\Models\Registration;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RotationPickerService
{
    /**
     * Daftar 5 Seksi resmi Kejaksaan Negeri Sleman (Aturan Bisnis No. 6).
     */
    public const OFFICIAL_DEPARTMENTS = [
        'pidum',
        'pidsus',
        'datun',
        'intel',
        'barang_bukti',
    ];

    /**
     * Mendapatkan daftar 5 Seksi resmi Kejaksaan Negeri Sleman.
     *
     * @return array<int, string>
     */
    public function getOfficialDepartments(): array
    {
        return self::OFFICIAL_DEPARTMENTS;
    }

    /**
     * Cek apakah pendaftaran merupakan peserta Magang kategori Hukum.
     * Sesuai Aturan Bisnis No. 2 & 5: mendelegasikan ke method model Registration::isHukumMagang()
     */
    public function isHukumRegistration(Registration $registration): bool
    {
        return $registration->isHukumMagang();
    }

    /**
     * Memfilter koleksi registrasi pendaftaran khusus mahasiswa kategori Hukum.
     *
     * @param  Collection<int, Registration>  $registrations
     * @return Collection<int, Registration>
     */
    public function filterHukumRegistrations(Collection $registrations): Collection
    {
        return $registrations->filter(fn (Registration $reg) => $this->isHukumRegistration($reg))->values();
    }

    /**
     * Menjalankan algoritma random picker rotasi 2 mingguan penempatan mahasiswa ke Jaksa pembimbing.
     * Dikhususkan untuk Magang Hukum (default filterHukumOnly = true).
     * Menerapkan aturan no-repeat dan batasan kuota bimbingan (max_mentee_capacity).
     *
     * @param  Collection<int, Registration>  $registrations
     * @return array{
     *     assigned: int,
     *     unassigned: int,
     *     details: array<int, array{
     *         registration_id: int,
     *         registration_number: string,
     *         student_name: string,
     *         jaksa_id: int|null,
     *         jaksa_name: string|null,
     *         department: string|null,
     *         rotation_round: int|null,
     *         status: string,
     *         reason: string|null
     *     }>
     * }
     */
    public function assignRotations(
        Collection $registrations,
        ?Carbon $startDate = null,
        int $durationDays = 14,
        bool $filterHukumOnly = true,
        ?Carbon $referenceDate = null
    ): array {
        return DB::transaction(function () use ($registrations, $startDate, $durationDays, $filterHukumOnly, $referenceDate) {
            $effectiveStartDate = $startDate ? $startDate->copy()->startOfDay() : now()->startOfDay();
            $effectiveEndDate = $effectiveStartDate->copy()->addDays($durationDays);

            $this->ensureRegistrationRelationsLoaded($registrations);

            // Selalu kecualikan layanan non-Magang/PKL terlebih dahulu
            $registrations = $registrations->filter(fn (Registration $reg) => $reg->isMagangPlacementEligible())->values();

            if ($filterHukumOnly) {
                $registrations = $this->filterHukumRegistrations($registrations);
            }

            if ($registrations->isEmpty()) {
                return [
                    'assigned' => 0,
                    'unassigned' => 0,
                    'details' => [],
                ];
            }

            // Pre-fetch riwayat Jaksa, ronde terakhir, dan status rotasi aktif seluruh peserta dalam 1 query batch
            $registrationIds = $registrations->pluck('id')->all();
            $existingRotations = PlacementRotation::whereIn('registration_id', $registrationIds)
                ->get(['registration_id', 'jaksa_id', 'rotation_round', 'status']);

            $excludedJaksaIdsByReg = [];
            $maxRoundByReg = [];
            $hasActiveRotationByReg = [];
            foreach ($existingRotations as $existingRotation) {
                $regId = (int) $existingRotation->registration_id;
                if ($existingRotation->jaksa_id !== null) {
                    $excludedJaksaIdsByReg[$regId][(int) $existingRotation->jaksa_id] = true;
                }

                $round = (int) $existingRotation->rotation_round;
                if (! isset($maxRoundByReg[$regId]) || $round > $maxRoundByReg[$regId]) {
                    $maxRoundByReg[$regId] = $round;
                }

                if ($existingRotation->status === 'active') {
                    $hasActiveRotationByReg[$regId] = true;
                }
            }

            // Muat seluruh Jaksa aktif (termasuk Seksi barang_bukti / PB3R aktif)
            $allActiveJaksas = JaksaMentor::where('is_active', true)->get();

            // Hitung beban aktif Jaksa saat ini di database
            $activeRotationsCount = PlacementRotation::whereNotNull('jaksa_id')
                ->where('status', 'active')
                ->select('jaksa_id', DB::raw('count(*) as count'))
                ->groupBy('jaksa_id')
                ->pluck('count', 'jaksa_id');

            $currentLoads = [];
            $effectiveCapacities = [];
            $availableJaksas = [];
            foreach ($allActiveJaksas as $jaksa) {
                $currentLoad = (int) ($activeRotationsCount[$jaksa->id] ?? 0);
                $effectiveCapacity = min(JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $jaksa->max_mentee_capacity));

                $currentLoads[$jaksa->id] = $currentLoad;
                $effectiveCapacities[$jaksa->id] = $effectiveCapacity;

                if ($currentLoad < $effectiveCapacity) {
                    $availableJaksas[$jaksa->id] = $jaksa;
                }
            }

            $assignedCount = 0;
            $unassignedCount = 0;
            $details = [];

            foreach ($registrations as $registration) {
                $studentName = $registration->user?->name ?? 'Mahasiswa #'.$registration->id;
                $excludedJaksaIds = $excludedJaksaIdsByReg[$registration->id] ?? [];

                // Hitung ronde berikutnya
                $lastRound = $maxRoundByReg[$registration->id] ?? 0;
                $nextRound = $lastRound + 1;

                // Filter kandidat Jaksa dari Jaksa yang masih memiliki kapasitas:
                // 1. jaksa.id TIDAK ADA dalam riwayat (No-Repeat Rule)
                // 2. Beban bimbingan belum penuh (< max_mentee_capacity, max 1)
                $candidates = [];
                foreach ($availableJaksas as $jaksaId => $jaksa) {
                    if (! isset($excludedJaksaIds[$jaksaId])) {
                        $candidates[] = $jaksa;
                    }
                }

                if ($candidates !== []) {
                    /** @var JaksaMentor $chosenJaksa */
                    $chosenJaksa = Arr::random($candidates);

                    // Selesaikan rotasi aktif sebelumnya jika masih ada
                    if (! empty($hasActiveRotationByReg[$registration->id])) {
                        PlacementRotation::where('registration_id', $registration->id)
                            ->where('status', 'active')
                            ->update(['status' => 'completed']);
                    }

                    // Clamp rotation end_date jika periode magang peserta berakhir sebelum durasi rotasi penuh (14 hari)
                    $rotationEndDate = $this->resolveClampedEndDate($registration, $effectiveStartDate, $effectiveEndDate);

                    $previousStatus = $registration->status;

                    // Buat rotasi baru sambil meneruskan relasi termuat agar observer notifikasi bebas query berulang
                    $rotation = new PlacementRotation([
                        'registration_id' => $registration->id,
                        'jaksa_id' => $chosenJaksa->id,
                        'department' => $chosenJaksa->department,
                        'rotation_round' => $nextRound,
                        'start_date' => $effectiveStartDate->toDateString(),
                        'end_date' => $rotationEndDate->toDateString(),
                        'status' => 'active',
                        'assignment_type' => 'random',
                        'notes' => null,
                        'assigned_by' => Auth::id(),
                    ]);
                    $rotation->setRelation('registration', $registration);
                    $rotation->setRelation('jaksa', $chosenJaksa);
                    $rotation->save();

                    // Update status registrasi ke target status ('berlangsung' / 'penempatan') tanpa menggandakan notifikasi saat bukan dari 'disetujui'
                    $this->transitionRegistrationToPlacement($registration, $previousStatus, $rotation, $referenceDate);

                    // Tambahkan beban bimbingan Jaksa terpilih untuk iterasi berikutnya dan keluarkan jika sudah penuh
                    $currentLoads[$chosenJaksa->id] = ($currentLoads[$chosenJaksa->id] ?? 0) + 1;
                    if ($currentLoads[$chosenJaksa->id] >= $effectiveCapacities[$chosenJaksa->id]) {
                        unset($availableJaksas[$chosenJaksa->id]);
                    }

                    $assignedCount++;
                    $details[] = [
                        'registration_id' => $registration->id,
                        'registration_number' => $registration->registration_number,
                        'student_name' => $studentName,
                        'jaksa_id' => $chosenJaksa->id,
                        'jaksa_name' => $chosenJaksa->name,
                        'department' => $chosenJaksa->department,
                        'rotation_round' => $nextRound,
                        'status' => 'assigned',
                        'reason' => null,
                    ];
                } else {
                    $unassignedCount++;

                    $reason = 'Kapasitas seluruh Jaksa telah penuh atau mahasiswa telah dibimbing oleh seluruh Jaksa yang tersedia.';
                    $details[] = [
                        'registration_id' => $registration->id,
                        'registration_number' => $registration->registration_number,
                        'student_name' => $studentName,
                        'jaksa_id' => null,
                        'jaksa_name' => null,
                        'department' => null,
                        'rotation_round' => $nextRound,
                        'status' => 'unassigned',
                        'reason' => $reason,
                    ];
                }
            }

            return [
                'assigned' => $assignedCount,
                'unassigned' => $unassignedCount,
                'details' => $details,
            ];
        });
    }

    /**
     * Memproses siklus rotasi 2 mingguan secara otomatis:
     * 1. Menandai rotasi aktif yang telah melewati batas tanggal berakhir (end_date < today) menjadi 'completed'.
     * 1b. Menyeimbangkan Jaksa yang over-capacity (> 1 atau > max_mentee_capacity) dengan menyelesaikan rotasi surplus
     *     dan menyisakan rotasi tertua, sehingga mentee surplus otomatis diredistribusikan.
     * 2. Memeriksa seluruh peserta yang siap ditempatkan: jika masa magang pada periodenya telah berakhir (internship_end_date < today),
     *    ubah status peserta menjadi 'selesai'.
     * 3. Menjalankan penempatan acak (assignRotations) untuk seluruh peserta yang masih aktif/eligible ke Jaksa pembimbing (Ronde 1 atau Ronde N+1)
     *    dengan mematuhi aturan No-Repeat dan kapasitas bimbingan Jaksa.
     *
     * @param  Carbon|null  $referenceDate  Tanggal rujukan komputasi (default: now())
     * @return array{
     *     expired_completed: int,
     *     rebalanced_completed: int,
     *     internship_finished: int,
     *     started_activated: int,
     *     assigned: int,
     *     unassigned: int,
     *     details: array<int, mixed>
     * }
     */
    public function processAutomaticRotations(?Carbon $referenceDate = null): array
    {
        $today = ($referenceDate ? $referenceDate->copy() : now())->startOfDay();

        return DB::transaction(function () use ($today) {
            // 1. Selesaikan seluruh rotasi aktif yang telah kedaluwarsa (< today).
            // PlacementRotation::updated tidak memicu notifikasi untuk status != 'active'.
            $expiredCompleted = PlacementRotation::where('status', 'active')
                ->whereDate('end_date', '<', $today->toDateString())
                ->update(['status' => 'completed']);

            // 1b. Periksa dan seimbangkan Jaksa yang over-capacity (> effectiveCapacity)
            // Memastikan data lama/legacy yang memiliki rotasi aktif melebihi batas kapasitas (max 1 mentee) dipangkas,
            // mempertahankan rotasi tertua sejumlah effectiveCapacity (order by start_date asc, id asc),
            // dan menandai rotasi surplus sebagai 'completed' agar otomatis masuk antrean readyForPlacement()
            // untuk diredistribusikan ke Jaksa lain yang masih memiliki slot.
            $rebalancedCompleted = 0;
            $overCapacityJaksas = JaksaMentor::whereHas('rotations', fn ($q) => $q->where('status', 'active'))
                ->with(['rotations' => fn ($q) => $q->where('status', 'active')->orderBy('start_date', 'asc')->orderBy('id', 'asc')])
                ->get();

            $surplusRotationIds = [];
            foreach ($overCapacityJaksas as $jaksa) {
                $effectiveCapacity = min(JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $jaksa->max_mentee_capacity));
                $activeRotations = $jaksa->rotations;

                if ($activeRotations->count() > $effectiveCapacity) {
                    foreach ($activeRotations->slice($effectiveCapacity) as $surplus) {
                        $surplusRotationIds[] = $surplus->id;
                    }
                }
            }

            if ($surplusRotationIds !== []) {
                $rebalancedCompleted = PlacementRotation::whereIn('id', $surplusRotationIds)
                    ->where('status', 'active')
                    ->update(['status' => 'completed']);
            }

            // 2. Selesaikan program magang yang masa periodenya telah berakhir (< today),
            // baik berstatus disetujui, penempatan (termasuk yang masih memiliki rotasi aktif), maupun berlangsung.
            $internshipFinished = $this->completeExpiredInternships($today);

            // 2b. Sinkronkan peserta berstatus 'penempatan' yang rotasi aktifnya telah memasuki tanggal mulai (start_date <= $today)
            // ke 'berlangsung' secara diam-diam agar tidak mengirim notifikasi duplikat.
            $startedActivated = $this->activateStartedPlacements($today);

            // 3. Jalankan penempatan / rotasi 2 mingguan (14 hari) khusus peserta Magang Hukum ke Jaksa Pembimbing
            $eligibleRegistrations = Registration::with([
                'user',
                'period',
                'category',
                'practiceDetail.studyProgram',
                'activityDetail',
                'applicantProfile',
            ])
                ->readyForPlacement()
                ->get();

            $assignResult = $this->assignRotations($eligibleRegistrations, $today, 14, true, $today);

            return [
                'expired_completed' => $expiredCompleted,
                'rebalanced_completed' => $rebalancedCompleted,
                'internship_finished' => $internshipFinished,
                'started_activated' => $startedActivated,
                'assigned' => $assignResult['assigned'],
                'unassigned' => $assignResult['unassigned'],
                'details' => $assignResult['details'],
            ];
        });
    }

    /**
     * Menyelesaikan seluruh registrasi magang yang masa periodenya telah berakhir (internship_end_date < today)
     * sekaligus menutup rotasi aktif yang masih berjalan menjadi completed.
     */
    public function completeExpiredInternships(?Carbon $referenceDate = null): int
    {
        $today = ($referenceDate ? $referenceDate->copy() : now())->startOfDay();

        $expiredRegistrations = Registration::with(['period', 'category', 'activeRotation'])
            ->magangPlacementEligible()
            ->whereIn('status', ['disetujui', 'penempatan', 'berlangsung'])
            ->whereHas('period', function ($query) use ($today) {
                $query->whereNotNull('internship_end_date')
                    ->whereDate('internship_end_date', '<', $today->toDateString());
            })
            ->get();

        $finishedCount = 0;

        foreach ($expiredRegistrations as $registration) {
            DB::transaction(function () use ($registration, &$finishedCount) {
                $lockedRegistration = Registration::query()
                    ->whereKey($registration->id)
                    ->whereIn('status', ['disetujui', 'penempatan', 'berlangsung'])
                    ->lockForUpdate()
                    ->first();

                if (! $lockedRegistration) {
                    return;
                }

                if ($registration->relationLoaded('category') && $lockedRegistration->category_id === $registration->category_id) {
                    $lockedRegistration->setRelation('category', $registration->category);
                }

                $lockedRegistration->rotations()
                    ->where('status', 'active')
                    ->update(['status' => 'completed']);

                $lockedRegistration->update(['status' => 'selesai']);
                $finishedCount++;
            });
        }

        return $finishedCount;
    }

    /**
     * Penetapan atau penukaran Jaksa secara manual oleh Administrator (khusus Magang Hukum).
     */
    public function manualAssign(
        Registration $registration,
        JaksaMentor $jaksa,
        Carbon $startDate,
        Carbon $endDate,
        ?string $notes = null
    ): PlacementRotation {
        if (! $registration->isMagangPlacementEligible()) {
            throw new \InvalidArgumentException('Penempatan pembimbing & rotasi 2 mingguan hanya diperuntukkan bagi peserta layanan Magang / PKL.');
        }

        if (! $registration->isHukumMagang()) {
            throw new \InvalidArgumentException('Peserta Magang/PKL Non-Hukum & SMA/SMK tidak menggunakan Jaksa Pembimbing dan tidak mengikuti rotasi 2 mingguan. Tempatkan langsung ke Bidang / Subbagian.');
        }

        if (! in_array($registration->status, ['disetujui', 'penempatan', 'berlangsung'], true)) {
            throw new \InvalidArgumentException('Hanya peserta berstatus disetujui, penempatan, atau berlangsung yang dapat ditempatkan ke Jaksa Pembimbing.');
        }

        $registration->loadMissing('period');
        $effectiveEndDate = $this->resolveClampedEndDate($registration, $startDate, $endDate);

        return DB::transaction(function () use ($registration, $jaksa, $startDate, $effectiveEndDate, $notes) {
            $lockedJaksa = JaksaMentor::whereKey($jaksa->id)->lockForUpdate()->firstOrFail();
            $lockedRegistration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedRegistration->status, ['disetujui', 'penempatan', 'berlangsung'], true)) {
                throw new \InvalidArgumentException('Status pendaftaran sudah berubah dan tidak dapat ditempatkan ke Jaksa Pembimbing.');
            }

            $effectiveCapacity = min(JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $lockedJaksa->max_mentee_capacity));
            $activeMenteeCount = PlacementRotation::where('jaksa_id', $lockedJaksa->id)
                ->where('status', 'active')
                ->where('registration_id', '!=', $lockedRegistration->id)
                ->count();

            if ($activeMenteeCount >= $effectiveCapacity) {
                throw new \InvalidArgumentException("Jaksa {$lockedJaksa->name} sudah mencapai batas maksimal {$effectiveCapacity} peserta bimbingan aktif (aturan 1 Jaksa mengampu 1 anak magang).");
            }

            // Non-aktifkan rotasi aktif sebelumnya jika ada
            PlacementRotation::where('registration_id', $lockedRegistration->id)
                ->where('status', 'active')
                ->update(['status' => 'completed']);

            $lastRound = PlacementRotation::where('registration_id', $lockedRegistration->id)
                ->max('rotation_round') ?? 0;
            $nextRound = $lastRound + 1;

            $previousStatus = $lockedRegistration->status;
            $lockedRegistration->loadMissing('category');

            $rotation = new PlacementRotation([
                'registration_id' => $lockedRegistration->id,
                'jaksa_id' => $lockedJaksa->id,
                'department' => $lockedJaksa->department,
                'rotation_round' => $nextRound,
                'start_date' => $startDate->toDateString(),
                'end_date' => $effectiveEndDate->toDateString(),
                'status' => 'active',
                'assignment_type' => 'manual',
                'notes' => $notes,
                'assigned_by' => Auth::id(),
            ]);
            $rotation->setRelation('registration', $lockedRegistration);
            $rotation->setRelation('jaksa', $lockedJaksa);
            $rotation->save();

            $this->transitionRegistrationToPlacement($lockedRegistration, $previousStatus, $rotation);

            return $rotation;
        });
    }

    /**
     * Penempatan langsung ke Bidang / Subbagian tanpa Jaksa Pembimbing
     * khusus untuk peserta Magang/PKL Non-Hukum & SMA/SMK.
     */
    public function assignDepartmentPlacement(
        Registration $registration,
        string $department,
        Carbon $startDate,
        ?Carbon $endDate = null,
        ?int $assignedBy = null,
        ?string $notes = null
    ): PlacementRotation {
        if (! $registration->isMagangPlacementEligible()) {
            throw new \InvalidArgumentException('Penempatan bidang hanya diperuntukkan bagi peserta layanan Magang / PKL.');
        }

        if ($registration->isHukumMagang()) {
            throw new \InvalidArgumentException('Peserta Magang Hukum harus ditempatkan ke Jaksa Pembimbing, bukan penempatan langsung tanpa Jaksa.');
        }

        if (! in_array($registration->status, ['disetujui', 'penempatan', 'berlangsung'], true)) {
            throw new \InvalidArgumentException('Hanya peserta berstatus disetujui, penempatan, atau berlangsung yang dapat ditempatkan ke Bidang.');
        }

        $allowedDepartments = Department::expandSlugAliases(array_keys(Department::activeOptionsWithFallback()));

        if (! in_array($department, $allowedDepartments, true)) {
            throw new \InvalidArgumentException("Bidang / Subbagian '{$department}' tidak terdaftar.");
        }

        $registration->loadMissing(['practiceDetail', 'period']);

        $effectiveStartDate = $startDate->copy()->startOfDay();
        $effectiveEndDate = $endDate?->copy()->startOfDay()
            ?? ($registration->practiceDetail?->tanggal_selesai ? Carbon::parse($registration->practiceDetail->tanggal_selesai)->startOfDay() : null)
            ?? ($registration->period?->internship_end_date ? Carbon::parse($registration->period->internship_end_date)->startOfDay() : null);

        if (! $effectiveEndDate || $effectiveEndDate->lt($effectiveStartDate)) {
            $effectiveEndDate = $effectiveStartDate->copy()->addDays(30);
        }

        $effectiveEndDate = $this->resolveClampedEndDate($registration, $effectiveStartDate, $effectiveEndDate);

        return DB::transaction(function () use ($registration, $department, $effectiveStartDate, $effectiveEndDate, $assignedBy, $notes) {
            $lockedRegistration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedRegistration->status, ['disetujui', 'penempatan', 'berlangsung'], true)) {
                throw new \InvalidArgumentException('Status pendaftaran sudah berubah dan tidak dapat ditempatkan ke Bidang.');
            }

            PlacementRotation::where('registration_id', $lockedRegistration->id)
                ->where('status', 'active')
                ->update(['status' => 'completed']);

            $lastRound = PlacementRotation::where('registration_id', $lockedRegistration->id)
                ->max('rotation_round') ?? 0;

            $previousStatus = $lockedRegistration->status;
            $lockedRegistration->loadMissing('category');

            $rotation = new PlacementRotation([
                'registration_id' => $lockedRegistration->id,
                'jaksa_id' => null,
                'department' => $department,
                'rotation_round' => $lastRound + 1,
                'start_date' => $effectiveStartDate->toDateString(),
                'end_date' => $effectiveEndDate->toDateString(),
                'status' => 'active',
                'assignment_type' => 'manual',
                'notes' => $notes,
                'assigned_by' => $assignedBy ?? Auth::id(),
            ]);
            $rotation->setRelation('registration', $lockedRegistration);
            $rotation->save();

            $this->transitionRegistrationToPlacement($lockedRegistration, $previousStatus, $rotation);

            return $rotation;
        });
    }

    /**
     * Semi-otomatis Random Picker untuk Magang Hukum: memproses pasangan Jaksa yang dipilih/disesuaikan Admin
     * terlebih dahulu (validasi kapasitas 1:1 & keaktifan), lalu mengisi peserta tersisa secara otomatis.
     *
     * @param  Collection<int, Registration>  $registrations
     * @param  array<int|string, int|string|null>  $manualAssignments
     */
    public function assignSemiAutomaticRotations(
        Collection $registrations,
        array $manualAssignments,
        ?Carbon $startDate = null,
        int $durationDays = 14,
        bool $filterHukumOnly = true
    ): array {
        return DB::transaction(function () use ($registrations, $manualAssignments, $startDate, $durationDays, $filterHukumOnly) {
            $effectiveStartDate = $startDate ? $startDate->copy()->startOfDay() : now()->startOfDay();
            $effectiveEndDate = $effectiveStartDate->copy()->addDays($durationDays);

            $this->ensureRegistrationRelationsLoaded($registrations);

            $knownRegistrationIdSet = array_flip($registrations->pluck('id')->map(fn ($id) => (int) $id)->all());
            $missingManualRegIds = [];
            foreach ($manualAssignments as $regId => $jaksaId) {
                $numericRegId = (int) $regId;
                if (filled($jaksaId) && ! isset($knownRegistrationIdSet[$numericRegId])) {
                    $missingManualRegIds[] = $numericRegId;
                }
            }

            $extraManualRegistrations = $missingManualRegIds !== []
                ? Registration::with(['category', 'practiceDetail.studyProgram', 'activityDetail', 'applicantProfile'])
                    ->whereIn('id', array_values(array_unique($missingManualRegIds)))
                    ->get()
                    ->keyBy('id')
                : collect();

            $registrationsById = $registrations->keyBy('id');

            foreach ($manualAssignments as $regId => $jaksaId) {
                if (! filled($jaksaId)) {
                    continue;
                }

                $targetReg = $registrationsById->get((int) $regId)
                    ?? $extraManualRegistrations->get((int) $regId);

                if ($targetReg && ! $targetReg->isMagangPlacementEligible()) {
                    throw new \InvalidArgumentException('Penempatan Jaksa hanya diperuntukkan bagi peserta layanan Magang / PKL.');
                }

                if ($filterHukumOnly && $targetReg && ! $targetReg->isHukumMagang()) {
                    throw new \InvalidArgumentException('Peserta Magang/PKL Non-Hukum & SMA/SMK tidak menggunakan Jaksa Pembimbing dan ditempatkan langsung pada Bidang/Subbagian.');
                }
            }

            $eligible = $registrations->filter(fn (Registration $reg) => $reg->isMagangPlacementEligible())->values();
            if ($filterHukumOnly) {
                $eligible = $this->filterHukumRegistrations($eligible);
            }

            $manualEligibleRegIds = [];
            $manualJaksaIds = [];
            foreach ($eligible as $registration) {
                $chosenJaksaId = $manualAssignments[$registration->id] ?? $manualAssignments[(string) $registration->id] ?? null;
                if (filled($chosenJaksaId)) {
                    $manualEligibleRegIds[] = (int) $registration->id;
                    $manualJaksaIds[] = (int) $chosenJaksaId;
                }
            }
            $manualJaksaIds = array_values(array_unique($manualJaksaIds));

            $mentorsById = $manualJaksaIds !== []
                ? JaksaMentor::whereIn('id', $manualJaksaIds)->get()->keyBy('id')
                : collect();

            $activeRegIdsByJaksa = [];
            $activeJaksaIdsByReg = [];
            if ($manualJaksaIds !== []) {
                $activeMentorRotations = PlacementRotation::whereIn('jaksa_id', $manualJaksaIds)
                    ->where('status', 'active')
                    ->get(['jaksa_id', 'registration_id']);

                foreach ($activeMentorRotations as $activeMentorRotation) {
                    $trackedJaksaId = (int) $activeMentorRotation->jaksa_id;
                    $trackedRegId = (int) $activeMentorRotation->registration_id;
                    $activeRegIdsByJaksa[$trackedJaksaId][$trackedRegId] = true;
                    $activeJaksaIdsByReg[$trackedRegId][$trackedJaksaId] = true;
                }
            }

            $maxRoundByReg = [];
            $hasActiveRotationByReg = [];
            if ($manualEligibleRegIds !== []) {
                $existingManualRotations = PlacementRotation::whereIn('registration_id', $manualEligibleRegIds)
                    ->get(['registration_id', 'rotation_round', 'status']);

                foreach ($existingManualRotations as $existingRotation) {
                    $regId = (int) $existingRotation->registration_id;
                    $round = (int) $existingRotation->rotation_round;
                    if (! isset($maxRoundByReg[$regId]) || $round > $maxRoundByReg[$regId]) {
                        $maxRoundByReg[$regId] = $round;
                    }
                    if ($existingRotation->status === 'active') {
                        $hasActiveRotationByReg[$regId] = true;
                    }
                }
            }

            $assignedCount = 0;
            $unassignedCount = 0;
            $details = [];
            $remainingAutoRegs = collect();

            foreach ($eligible as $registration) {
                $chosenJaksaId = $manualAssignments[$registration->id] ?? $manualAssignments[(string) $registration->id] ?? null;

                if (! filled($chosenJaksaId)) {
                    $remainingAutoRegs->push($registration);

                    continue;
                }

                $numericJaksaId = (int) $chosenJaksaId;
                /** @var JaksaMentor|null $jaksa */
                $jaksa = $mentorsById->get($numericJaksaId);
                if (! $jaksa) {
                    throw (new ModelNotFoundException)->setModel(JaksaMentor::class, [$numericJaksaId]);
                }

                if (! $jaksa->is_active) {
                    throw new \InvalidArgumentException("Jaksa {$jaksa->name} berstatus tidak aktif.");
                }

                $effectiveCapacity = min(JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $jaksa->max_mentee_capacity));
                $jaksaActiveRegs = $activeRegIdsByJaksa[$jaksa->id] ?? [];
                unset($jaksaActiveRegs[$registration->id]);
                $activeMenteeCount = count($jaksaActiveRegs);

                if ($activeMenteeCount >= $effectiveCapacity) {
                    throw new \InvalidArgumentException("Jaksa {$jaksa->name} sudah mencapai batas maksimal {$effectiveCapacity} peserta bimbingan aktif (aturan 1 Jaksa mengampu 1 anak magang).");
                }

                if (! empty($hasActiveRotationByReg[$registration->id])) {
                    PlacementRotation::where('registration_id', $registration->id)
                        ->where('status', 'active')
                        ->update(['status' => 'completed']);

                    foreach (array_keys($activeJaksaIdsByReg[$registration->id] ?? []) as $trackedJaksaId) {
                        unset($activeRegIdsByJaksa[$trackedJaksaId][$registration->id]);
                    }
                    unset($activeJaksaIdsByReg[$registration->id]);
                }

                $lastRound = $maxRoundByReg[$registration->id] ?? 0;
                $nextRound = $lastRound + 1;

                $rotationEndDate = $this->resolveClampedEndDate($registration, $effectiveStartDate, $effectiveEndDate);
                $previousStatus = $registration->status;

                $rotation = new PlacementRotation([
                    'registration_id' => $registration->id,
                    'jaksa_id' => $jaksa->id,
                    'department' => $jaksa->department,
                    'rotation_round' => $nextRound,
                    'start_date' => $effectiveStartDate->toDateString(),
                    'end_date' => $rotationEndDate->toDateString(),
                    'status' => 'active',
                    'assignment_type' => 'manual',
                    'notes' => null,
                    'assigned_by' => Auth::id(),
                ]);
                $rotation->setRelation('registration', $registration);
                $rotation->setRelation('jaksa', $jaksa);
                $rotation->save();

                $activeRegIdsByJaksa[$jaksa->id][$registration->id] = true;
                $activeJaksaIdsByReg[$registration->id][$jaksa->id] = true;

                $this->transitionRegistrationToPlacement($registration, $previousStatus, $rotation);

                $assignedCount++;
                $details[] = [
                    'registration_id' => $registration->id,
                    'registration_number' => $registration->registration_number,
                    'student_name' => $registration->user?->name ?? 'Mahasiswa #'.$registration->id,
                    'jaksa_id' => $jaksa->id,
                    'jaksa_name' => $jaksa->name,
                    'department' => $jaksa->department,
                    'rotation_round' => $nextRound,
                    'status' => 'assigned',
                    'reason' => null,
                ];
            }

            if ($remainingAutoRegs->isNotEmpty()) {
                $autoResult = $this->assignRotations($remainingAutoRegs, $effectiveStartDate, $durationDays, $filterHukumOnly);
                $assignedCount += $autoResult['assigned'];
                $unassignedCount += $autoResult['unassigned'];
                $details = array_merge($details, $autoResult['details']);
            }

            return [
                'assigned' => $assignedCount,
                'unassigned' => $unassignedCount,
                'details' => $details,
            ];
        });
    }

    /**
     * Muat relasi standar peserta sekaligus agar pengecekan kategori, periode, dan notifikasi bebas N+1.
     *
     * @param  Collection<int, Registration>  $registrations
     */
    private function ensureRegistrationRelationsLoaded(Collection $registrations): void
    {
        if ($registrations->isEmpty()) {
            return;
        }

        $relations = [
            'user',
            'period',
            'category',
            'practiceDetail.studyProgram',
            'activityDetail',
            'applicantProfile',
        ];

        if ($registrations instanceof EloquentCollection) {
            $registrations->loadMissing($relations);

            return;
        }

        EloquentCollection::make($registrations->all())->loadMissing($relations);
    }

    /**
     * Menyelesaikan masa rotasi aktif menjadi completed.
     */
    public function completeRotation(PlacementRotation $rotation): bool
    {
        return $rotation->update(['status' => 'completed']);
    }

    /**
     * Sinkronkan registrasi berstatus 'penempatan' yang rotasi aktifnya telah memasuki tanggal mulai (start_date <= $today)
     * menjadi 'berlangsung' tanpa mengirim notifikasi ganda.
     */
    private function activateStartedPlacements(Carbon $today): int
    {
        $registrations = Registration::with('activeRotation')
            ->where('status', 'penempatan')
            ->whereHas('rotations', function ($query) use ($today): void {
                $query->where('status', 'active')
                    ->whereNotNull('start_date')
                    ->whereDate('start_date', '<=', $today->toDateString());
            })
            ->lockForUpdate()
            ->get();

        $activatedCount = 0;

        foreach ($registrations as $registration) {
            $activeRotation = $registration->activeRotation;
            if (! $activeRotation || ! $activeRotation->start_date) {
                continue;
            }

            if ($activeRotation->start_date->copy()->startOfDay()->gt($today)) {
                continue;
            }

            // Notifikasi penempatan sudah dikirim saat rotasi dibuat.
            $registration->forceFill([
                'status' => 'berlangsung',
            ])->saveQuietly();

            $activatedCount++;
        }

        return $activatedCount;
    }

    /**
     * Tentukan status target registrasi berdasarkan tanggal mulai rotasi aktif.
     */
    private function resolvePlacementTargetStatus(PlacementRotation $rotation, ?Carbon $referenceDate = null): string
    {
        $effectiveReferenceDate = ($referenceDate ? $referenceDate->copy() : today())->startOfDay();

        if ($rotation->start_date !== null && $rotation->start_date->copy()->startOfDay()->lte($effectiveReferenceDate)) {
            return 'berlangsung';
        }

        return 'penempatan';
    }

    /**
     * Transisikan status registrasi ke target status penempatan/berlangsung tanpa memicu notifikasi ganda.
     */
    private function transitionRegistrationToPlacement(
        Registration $registration,
        string $previousStatus,
        PlacementRotation $rotation,
        ?Carbon $referenceDate = null
    ): void {
        $targetStatus = $this->resolvePlacementTargetStatus($rotation, $referenceDate);

        if ($previousStatus === 'disetujui') {
            $registration->update([
                'status' => $targetStatus,
            ]);

            return;
        }

        if ($previousStatus !== $targetStatus) {
            // PlacementRotation::created sudah mengirim notifikasi rotasi/penugasan aktif untuk status penempatan/berlangsung.
            $registration->forceFill([
                'status' => $targetStatus,
            ])->saveQuietly();
        }
    }

    protected function resolveClampedEndDate(Registration $registration, Carbon $effectiveStartDate, Carbon $effectiveEndDate): Carbon
    {
        $rotationEndDate = $effectiveEndDate->copy();

        if ($registration->period?->internship_end_date) {
            $periodEndDate = $registration->period->internship_end_date instanceof Carbon
                ? $registration->period->internship_end_date->copy()->startOfDay()
                : Carbon::parse($registration->period->internship_end_date)->startOfDay();

            if ($periodEndDate->gte($effectiveStartDate) && $periodEndDate->lt($effectiveEndDate)) {
                $rotationEndDate = $periodEndDate;
            }
        }

        return $rotationEndDate;
    }
}
