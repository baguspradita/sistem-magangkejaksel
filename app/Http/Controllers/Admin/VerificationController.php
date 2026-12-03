<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentType;
use App\Models\Period;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\SubmissionCategory;
use App\Services\ApplicantQuotaService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.verifications.filters';

    public const VALID_STATUSES = [
        'all',
        'antrean',
        'siap_periksa',
        'revisi_diunggah',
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

    /**
     * Display a listing of registrations for verification.
     */
    public function index(Request $request): View
    {
        $sessionFilters = session(self::FILTER_SESSION_KEY, []);
        $hasSessionFilters = is_array($sessionFilters) && $sessionFilters !== [];

        $rawFilters = $hasSessionFilters
            ? $sessionFilters
            : array_intersect_key(
                $request->query(),
                array_flip(['status', 'search', 'period_id', 'category_id'])
            );

        $activeFilters = $this->normalizeFilters((array) $rawFilters);

        $query = Registration::with([
            'user.applicantProfile',
            'applicantProfile',
            'category',
            'period',
            'documents.documentType',
            'statusNotifications',
        ])->latest('updated_at')->latest('submitted_at')->latest('id');

        // Filter by Period
        if ($activeFilters['period_id'] !== '') {
            $query->where('period_id', (int) $activeFilters['period_id']);
        }

        // Filter by Category
        if ($activeFilters['category_id'] !== '') {
            $query->where('category_id', (int) $activeFilters['category_id']);
        }

        // Filter by Status
        if ($activeFilters['status'] !== '' && $activeFilters['status'] !== 'all') {
            $status = $activeFilters['status'];
            if (in_array($status, ['antrean', 'siap_periksa'], true)) {
                $query->needsAdminNotification();
            } elseif ($status === 'revisi_diunggah') {
                $this->applyReuploadFilter($query);
            } else {
                $query->where('status', $status);
            }
        }

        // Search by Keyword (Nama pemohon, No Registrasi, Asal Kampus/Sekolah, NIM/NISN)
        if ($activeFilters['search'] !== '') {
            $search = $activeFilters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('registration_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user.applicantProfile', function ($pq) use ($search) {
                        $pq->where('institution_name', 'like', "%{$search}%")
                            ->orWhere('nim_nisn', 'like', "%{$search}%");
                    });
            });
        }

        $registrations = $query->paginate(15);

        $reuploadCount = $this->applyReuploadFilter(Registration::query())->count();
        $pendingCount = Registration::needsAdminNotification()->count();
        $request->attributes->set('admin.pending_verifications_count', $pendingCount);

        $statusSummary = Registration::query()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN status = 'diajukan' THEN 1 ELSE 0 END), 0) AS total_diajukan,
                COALESCE(SUM(CASE WHEN status = 'perlu_perbaikan' THEN 1 ELSE 0 END), 0) AS perlu_perbaikan,
                COALESCE(SUM(CASE WHEN status = 'terverifikasi' THEN 1 ELSE 0 END), 0) AS terverifikasi
            ")
            ->toBase()
            ->first();

        // 4 Bento Metric Cards & Filter Tab Counters
        $metrics = [
            'total_diajukan' => (int) ($statusSummary->total_diajukan ?? 0),
            'siap_periksa' => $pendingCount,
            'perlu_telaah' => $pendingCount,
            'revisi_diunggah' => $reuploadCount,
            'perlu_perbaikan' => (int) ($statusSummary->perlu_perbaikan ?? 0),
            'terverifikasi' => (int) ($statusSummary->terverifikasi ?? 0),
        ];

        $periods = Period::orderByDesc('registration_start_at')->get();
        $categories = SubmissionCategory::orderBy('sort_order')->get();

        return view('admin.verifications.index', compact(
            'registrations',
            'periods',
            'categories',
            'metrics',
            'activeFilters'
        ));
    }

    /**
     * Terapkan filter daftar verifikasi ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $filters = $this->normalizeFilters($request->only([
            'status',
            'search',
            'period_id',
            'category_id',
        ]));

        session()->put(self::FILTER_SESSION_KEY, $filters);

        return redirect()->route('admin.verifications.index');
    }

    /**
     * Hapus seluruh filter aktif verifikasi dari session (PRG privacy-first).
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.verifications.index');
    }

    /**
     * Display the specified registration for verification.
     */
    public function show(Registration $registration): View
    {
        $registration->load([
            'user.applicantProfile',
            'applicantProfile',
            'category',
            'period',
            'practiceDetail.studyProgram',
            'activityDetail',
            'documents.documentType',
            'documents.verifiedBy',
            'statusNotifications',
        ]);

        $isVerificationLocked = $registration->isVerificationLocked();

        return view('admin.verifications.show', compact('registration', 'isVerificationLocked'));
    }

    /**
     * Streaming dokumen PDF persyaratan gabungan pemohon (Aturan Bisnis No. 8).
     */
    public function streamCombinedPdf(Registration $registration, SecureDocumentController $documentController): mixed
    {
        $registration->loadMissing('documents.documentType');

        $isPdf = fn (RegistrationDocument $doc): bool => strtolower($doc->file_extension ?? '') === 'pdf'
            || strtolower(pathinfo((string) $doc->file_path, PATHINFO_EXTENSION)) === 'pdf';

        $pdfDocument = $registration->documents->first(
            fn (RegistrationDocument $doc): bool => $doc->documentType?->slug === DocumentType::SLUG_DOKUMEN_PERSYARATAN && $isPdf($doc)
        )
            ?? $registration->documents->first($isPdf)
            ?? $registration->documents->first();

        if (! $pdfDocument) {
            abort(404, 'Dokumen PDF persyaratan gabungan tidak ditemukan.');
        }

        return $documentController->stream($pdfDocument);
    }

    /**
     * Verify an individual document (Diterima or Ditolak).
     */
    public function verifyDocument(Request $request, RegistrationDocument $document): RedirectResponse
    {
        $document->loadMissing(['registration', 'documentType']);
        if ($document->registration && $response = $this->guardUnlockedVerification($document->registration)) {
            return $response;
        }

        $validated = $request->validate([
            'status' => ['required', 'in:sah,ditolak'],
            'keterangan' => ['required_if:status,ditolak', 'nullable', 'string', 'max:1000'],
        ], [
            'status.required' => 'Status keputusan berkas wajib dipilih.',
            'status.in' => 'Status keputusan harus berupa Diterima atau Ditolak.',
            'keterangan.required_if' => 'Keterangan wajib diisi apabila berkas ditolak.',
        ]);

        $docName = $document->documentType?->name ?? 'Berkas';
        $reason = filled($validated['keterangan'] ?? null)
            ? trim((string) $validated['keterangan'])
            : null;

        DB::transaction(function () use ($document, $validated, $docName, $reason): void {
            $document->update([
                'status' => $validated['status'],
                'keterangan' => $reason,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $registration = $document->registration;
            if ($validated['status'] === 'ditolak' && $registration && $this->canMarkRevisionFromDocument($registration)) {
                $this->markRegistrationNeedsRevision($registration, $docName, $reason);
            }
        });

        $statusLabel = $validated['status'] === 'sah' ? 'DITERIMA' : 'DITOLAK';

        return redirect()->back()
            ->with('success', "Keputusan untuk berkas '{$docName}' berhasil disimpan sebagai {$statusLabel}.");
    }

    /**
     * Verify documents belonging to a registration in bulk.
     */
    public function verifyDocuments(Request $request, Registration $registration): RedirectResponse
    {
        if ($response = $this->guardUnlockedVerification($registration)) {
            return $response;
        }

        $registration->loadMissing('documents.documentType');

        $validated = $request->validate([
            'documents' => ['required', 'array'],
            'documents.*.status' => ['nullable', 'in:sah,ditolak,pending'],
            'documents.*.keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $errors = [];
        $updates = [];

        foreach ($registration->documents as $doc) {
            $entry = $validated['documents'][$doc->id] ?? null;
            if (! is_array($entry)) {
                continue;
            }

            $status = $entry['status'] ?? null;
            if (empty($status) || $status === 'pending') {
                continue;
            }

            $keterangan = $entry['keterangan'] ?? null;
            $docName = $doc->documentType?->name ?? 'Berkas';

            if ($status === 'ditolak' && trim((string) $keterangan) === '') {
                $errors["documents.{$doc->id}.keterangan"] = "Keterangan wajib diisi apabila berkas '{$docName}' ditolak.";
            } else {
                $updates[] = [
                    'document' => $doc,
                    'status' => $status,
                    'keterangan' => $status === 'ditolak'
                        ? trim((string) $keterangan)
                        : (filled($keterangan) ? trim((string) $keterangan) : null),
                ];
            }
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        if (empty($updates)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Pilih minimal satu keputusan berkas (Diterima atau Ditolak) sebelum menyimpan.');
        }

        DB::transaction(function () use ($updates) {
            $now = now();
            $userId = Auth::id();

            foreach ($updates as $item) {
                $item['document']->update([
                    'status' => $item['status'],
                    'keterangan' => $item['keterangan'],
                    'verified_by' => $userId,
                    'verified_at' => $now,
                ]);
            }
        });

        $updatedCount = count($updates);

        return redirect()->back()
            ->with('success', "Keputusan untuk {$updatedCount} berkas berhasil disimpan.");
    }

    /**
     * Request revision for registration when at least 1 document is rejected.
     */
    public function requestRevision(Request $request, Registration $registration): RedirectResponse
    {
        if ($response = $this->guardUnlockedVerification($registration)) {
            return $response;
        }

        $rejectedDocs = $registration->documents()->where('status', 'ditolak')->with('documentType')->get();

        if ($rejectedDocs->isEmpty()) {
            return redirect()->back()
                ->with('error', 'Tidak dapat meminta perbaikan karena tidak ada berkas yang ditolak.');
        }

        $validated = $request->validate([
            'keterangan_admin' => ['nullable', 'string', 'max:2000'],
        ]);

        $notes = filled($validated['keterangan_admin'] ?? null)
            ? trim((string) $validated['keterangan_admin'])
            : null;
        if (blank($notes)) {
            $notes = $rejectedDocs->map(function ($doc) {
                $name = $doc->documentType?->name ?? 'Dokumen';
                $ket = $doc->keterangan ? ": {$doc->keterangan}" : '';

                return "- {$name}{$ket}";
            })->implode("\n");
        }

        $registration->update([
            'status' => 'perlu_perbaikan',
            'keterangan_admin' => $notes,
        ]);

        return redirect()->route('admin.verifications.show', $registration)
            ->with('success', 'Status pendaftaran berhasil diubah menjadi Perlu Perbaikan.');
    }

    /**
     * Finalize verification and approve registration directly by Admin when all documents are sah.
     */
    public function approve(Request $request, Registration $registration): RedirectResponse
    {
        if ($response = $this->guardUnlockedVerification($registration)) {
            return $response;
        }

        $registration->loadMissing([
            'documents.documentType',
            'category',
            'period',
            'practiceDetail.studyProgram',
            'activityDetail',
            'applicantProfile',
        ]);

        $documents = $registration->documents;

        if ($documents->isEmpty()) {
            return redirect()->back()
                ->with('error', 'Pendaftaran belum memiliki dokumen unggahan.');
        }

        $allSah = $documents->every(fn ($doc) => $doc->status === 'sah');

        if (! $allSah) {
            return redirect()->back()
                ->with('error', 'Seluruh berkas persyaratan wajib berstatus DITERIMA sebelum pengajuan disetujui oleh Admin.');
        }

        if ($registration->requiresKrsSemester5() && ! $registration->hasVerifiedKrsSemester5()) {
            return redirect()->back()
                ->with('error', 'Mahasiswa Magang Hukum wajib melengkapi dan memverifikasi (Diterima) berkas KRS Semester 5 sebelum pengajuan dapat disetujui.');
        }

        $validated = $request->validate([
            'keterangan_admin' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($registration, $validated) {
                $period = $registration->period_id
                    ? Period::whereKey($registration->period_id)->lockForUpdate()->first()
                    : null;

                $lockedRegistration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
                $lockedRegistration->loadMissing([
                    'documents.documentType',
                    'category',
                    'practiceDetail.studyProgram',
                    'activityDetail',
                    'applicantProfile',
                ]);

                if ($lockedRegistration->status === 'selesai') {
                    throw ValidationException::withMessages([
                        'status' => "Pengajuan {$lockedRegistration->registration_number} sudah berstatus Selesai dan bersifat final.",
                    ]);
                }

                $documents = $lockedRegistration->documents;
                if ($documents->isEmpty() || ! $documents->every(fn ($doc) => $doc->status === 'sah')) {
                    throw ValidationException::withMessages([
                        'status' => 'Seluruh berkas persyaratan wajib berstatus DITERIMA sebelum pengajuan disetujui oleh Admin.',
                    ]);
                }

                if ($lockedRegistration->requiresKrsSemester5() && ! $lockedRegistration->hasVerifiedKrsSemester5()) {
                    throw ValidationException::withMessages([
                        'status' => 'Mahasiswa Magang Hukum wajib melengkapi dan memverifikasi (Diterima) berkas KRS Semester 5 sebelum pengajuan dapat disetujui.',
                    ]);
                }

                $category = $lockedRegistration->category;

                if ($period && $category && ($category->isMagangHukum() || $category->isMagangNonHukum())) {
                    $quotaService = app(ApplicantQuotaService::class);
                    $poolCapacity = $quotaService->resolveAdminPoolCapacity($period, $category);
                    $incomingParticipants = max(1, (int) ($lockedRegistration->practiceDetail?->jumlah_peserta ?? 1));
                    $currentFilled = $quotaService->countEligiblePoolParticipants(
                        $period,
                        $category->isMagangHukum(),
                        $lockedRegistration->id
                    );

                    if (($currentFilled + $incomingParticipants) > $poolCapacity) {
                        throw ValidationException::withMessages([
                            'status' => "Kuota {$category->name} pada periode {$period->name} sudah penuh ({$currentFilled}/{$poolCapacity} peserta). Pengajuan tidak dapat disetujui.",
                        ]);
                    }
                }

                $updatePayload = [
                    'status' => 'disetujui',
                ];
                if (array_key_exists('keterangan_admin', $validated) && filled($validated['keterangan_admin'])) {
                    $updatePayload['keterangan_admin'] = $validated['keterangan_admin'];
                }

                $lockedRegistration->update($updatePayload);
                Quota::syncFilled(
                    $lockedRegistration->period_id,
                    $lockedRegistration->category_id,
                    $period?->quota_reset_at ?? false,
                    $category
                );
            });
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Kuota kategori sudah terpenuhi.';

            return redirect()->back()->with('error', $firstMessage);
        }

        $successMessage = $registration->isMagangPlacementEligible()
            ? 'Seluruh berkas telah diterima dan pengajuan disetujui oleh Admin. Peserta kini siap ditempatkan.'
            : 'Seluruh berkas telah diterima dan pengajuan disetujui oleh Admin.';

        return redirect()->route('admin.verifications.show', $registration)
            ->with('success', $successMessage);
    }

    /**
     * Reject a registration directly by Admin during verification.
     */
    public function reject(Request $request, Registration $registration): RedirectResponse
    {
        if ($response = $this->guardUnlockedVerification($registration)) {
            return $response;
        }

        $validated = $request->validate([
            'keterangan_admin' => ['required', 'string', 'max:2000'],
        ], [
            'keterangan_admin.required' => 'Alasan penolakan pengajuan wajib diisi.',
        ]);

        $lockedRedirect = DB::transaction(function () use ($registration, $validated): ?RedirectResponse {
            $period = $registration->period_id
                ? Period::whereKey($registration->period_id)->lockForUpdate()->first()
                : null;

            $lockedRegistration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if ($lockedRegistration->isVerificationLocked()) {
                return redirect()->route('admin.verifications.show', $lockedRegistration)
                    ->with('error', 'Pengajuan ini sudah berstatus final atau tidak berada pada tahap verifikasi, sehingga tidak dapat diubah.');
            }

            $lockedRegistration->loadMissing('category');

            $lockedRegistration->update([
                'status' => 'ditolak',
                'keterangan_admin' => $validated['keterangan_admin'],
            ]);

            $lockedRegistration->rotations()->where('status', 'active')->update(['status' => 'completed']);
            Quota::syncFilled(
                $lockedRegistration->period_id,
                $lockedRegistration->category_id,
                $period?->quota_reset_at ?? false,
                $lockedRegistration->category
            );

            return null;
        });

        if ($lockedRedirect !== null) {
            return $lockedRedirect;
        }

        return redirect()->route('admin.verifications.show', $registration)
            ->with('success', 'Pengajuan pendaftaran berhasil ditolak oleh Admin.');
    }

    /**
     * Guard against mutating locked or non-actionable verification registrations.
     */
    private function guardUnlockedVerification(Registration $registration): ?RedirectResponse
    {
        if ($registration->isVerificationLocked()) {
            return redirect()->back()
                ->with('error', 'Pengajuan ini sudah berstatus final atau tidak berada pada tahap verifikasi, sehingga tidak dapat diubah.');
        }

        return null;
    }

    /**
     * Determine whether rejecting a document may transition the registration to revision status.
     */
    private function canMarkRevisionFromDocument(Registration $registration): bool
    {
        return in_array($registration->status, Registration::VERIFICATION_ACTIONABLE_STATUSES, true);
    }

    /**
     * Transition a registration to perlu_perbaikan and append a non-duplicate document rejection note.
     */
    private function markRegistrationNeedsRevision(Registration $registration, string $docName, ?string $reason): void
    {
        $noteReason = $reason ?? 'Mohon unggah berkas yang sesuai.';
        $noteLine = "{$docName} ditolak: {$noteReason}";

        $existingNotes = trim((string) $registration->keterangan_admin);
        $existingLines = $existingNotes !== ''
            ? array_map('trim', preg_split('/\r\n|\r|\n/', $existingNotes) ?: [])
            : [];

        $updatedNotes = in_array($noteLine, $existingLines, true)
            ? $existingNotes
            : ($existingNotes !== '' ? $existingNotes."\n".$noteLine : $noteLine);

        $registration->update([
            'status' => 'perlu_perbaikan',
            'keterangan_admin' => $updatedNotes,
        ]);
    }

    /**
     * Normalisasikan struktur parameter filter daftar verifikasi.
     *
     * @param  array<string, mixed>  $raw
     * @return array{status: string, search: string, period_id: string, category_id: string}
     */
    protected function normalizeFilters(array $raw): array
    {
        $readValue = static fn (mixed $value): string => (is_string($value) || is_int($value) || is_float($value))
            ? trim((string) $value)
            : '';

        $status = $readValue($raw['status'] ?? 'all');
        if (! in_array($status, self::VALID_STATUSES, true)) {
            $status = 'all';
        }

        $periodId = $readValue($raw['period_id'] ?? '');
        if ($periodId === 'all') {
            $periodId = '';
        }

        $categoryId = $readValue($raw['category_id'] ?? '');
        if ($categoryId === 'all') {
            $categoryId = '';
        }

        return [
            'status' => $status,
            'search' => $readValue($raw['search'] ?? ''),
            'period_id' => $periodId,
            'category_id' => $categoryId,
        ];
    }

    /**
     * Terapkan filter registrasi yang merupakan unggah ulang berkas revisi (ekuivalen dengan Registration::isReuploadSubmission()).
     */
    private function applyReuploadFilter(Builder $query): Builder
    {
        return $query->needsAdminNotification()
            ->whereHas('documents', fn (Builder $dq) => $dq->where('status', 'pending'))
            ->whereDoesntHave('documents', fn (Builder $dq) => $dq->where('status', 'ditolak'))
            ->where(function (Builder $reupQ): void {
                $reupQ->where('status', 'perlu_perbaikan')
                    ->orWhere(function (Builder $diajukanQ): void {
                        $diajukanQ->where('status', 'diajukan')
                            ->where(function (Builder $reuploadSignalQ): void {
                                $reuploadSignalQ
                                    ->whereHas('documents', fn (Builder $dq) => $dq
                                        ->where('status', 'pending')
                                        ->whereNotNull('created_at')
                                        ->whereNotNull('updated_at')
                                        ->whereColumn('updated_at', '>', 'created_at'))
                                    ->orWhereHas('statusNotifications', fn (Builder $nq) => $nq
                                        ->whereRaw("LOWER(COALESCE(message, '')) LIKE ?", ['%perlu perbaikan%']));
                            });
                    });
            });
    }
}
