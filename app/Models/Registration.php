<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Str;

#[Fillable([
    'registration_number',
    'user_id',
    'period_id',
    'category_id',
    'status',
    'keterangan_admin',
    'cover_letter_number',
    'cover_letter_date',
    'motivation',
    'research_abstract',
    'submitted_at',
])]
class Registration extends Model
{
    use HasFactory;

    /**
     * Label kanonik bahasa Indonesia untuk seluruh status pendaftaran.
     */
    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'terverifikasi' => 'Terverifikasi',
        'disetujui' => 'Disetujui',
        'penempatan' => 'Penempatan',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    /**
     * Statuses where verification mutations (verifying documents, requesting revision, admin approval/rejection) are actionable.
     */
    public const VERIFICATION_ACTIONABLE_STATUSES = ['diajukan', 'perlu_perbaikan', 'terverifikasi'];

    /**
     * Status pendaftaran yang sudah disetujui untuk dihitung pada tampilan kuota publik.
     */
    public const APPROVED_STATUSES = ['disetujui', 'penempatan', 'berlangsung', 'selesai'];

    public static function statusLabelFor(?string $status): string
    {
        if ($status === null || $status === '') {
            return '-';
        }

        return self::STATUS_LABELS[$status] ?? ucwords(str_replace('_', ' ', $status));
    }

    public function statusLabel(): string
    {
        return self::statusLabelFor($this->status);
    }

    protected static function booted(): void
    {
        static::creating(function (Registration $registration): void {
            if (empty($registration->uuid)) {
                $registration->uuid = (string) Str::uuid();
            }
        });

        static::updated(function (Registration $registration): void {
            if (! $registration->wasChanged('status')) {
                return;
            }

            ApplicantNotification::notifyStatusChange($registration);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'period_id' => 'integer',
            'category_id' => 'integer',
            'cover_letter_date' => 'date',
            'submitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SubmissionCategory::class, 'category_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class);
    }

    public function applicantProfile(): HasOneThrough
    {
        return $this->hasOneThrough(
            ApplicantProfile::class,
            User::class,
            'id',
            'user_id',
            'user_id',
            'id'
        )->withTrashedParents();
    }

    public function rotations(): HasMany
    {
        return $this->hasMany(PlacementRotation::class);
    }

    public function statusNotifications(): HasMany
    {
        return $this->hasMany(ApplicantNotification::class)->latest()->latest('id');
    }

    public function activeRotation(): HasOne
    {
        return $this->hasOne(PlacementRotation::class)
            ->ofMany(['id' => 'max'], function (Builder $query): void {
                $query->where('status', 'active');
            });
    }

    public function practiceDetail(): HasOne
    {
        return $this->hasOne(RegistrationPracticeDetail::class);
    }

    public function activityDetail(): HasOne
    {
        return $this->hasOne(RegistrationActivityDetail::class);
    }

    public function isPractice(): bool
    {
        if ($this->relationLoaded('practiceDetail') && $this->getRelation('practiceDetail') !== null) {
            return true;
        }

        if ($this->category?->isPractice()) {
            return true;
        }

        if ($this->relationLoaded('practiceDetail')) {
            return $this->getRelation('practiceDetail') !== null;
        }

        return $this->practiceDetail()->exists();
    }

    public function isActivity(): bool
    {
        if ($this->relationLoaded('activityDetail') && $this->getRelation('activityDetail') !== null) {
            return true;
        }

        $slug = $this->category?->slug;
        if ($slug && in_array($slug, SubmissionCategory::allActivitySlugs(), true)) {
            return true;
        }

        if ($this->relationLoaded('activityDetail')) {
            return $this->getRelation('activityDetail') !== null;
        }

        return $this->activityDetail()->exists();
    }

    public function allDocumentsApproved(): bool
    {
        return $this->documents->isNotEmpty() && $this->documents->every(fn ($doc) => $doc->status === 'sah');
    }

    public function hasRejectedDocument(): bool
    {
        return $this->documents->contains(fn ($doc) => $doc->status === 'ditolak');
    }

    public function hasPendingDocument(): bool
    {
        return $this->documents->contains(fn ($doc) => $doc->status === 'pending');
    }

    public function scopeOccupyingQuota(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['draft', 'ditolak']);
    }

    public function scopeApprovedForQuota(Builder $query): Builder
    {
        return $query->whereIn('status', self::APPROVED_STATUSES);
    }

    /**
     * Syarat khusus Mahasiswa Magang Hukum: wajib melengkapi berkas KRS Semester 5.
     */
    public function requiresKrsSemester5(): bool
    {
        return $this->isHukumMagang();
    }

    public function krsSemester5Document(): ?RegistrationDocument
    {
        $this->loadMissing('documents.documentType');

        return $this->documents->first(
            fn (RegistrationDocument $doc) => $doc->documentType?->slug === DocumentType::SLUG_KRS_SEMESTER_5
        );
    }

    public function hasUploadedKrsSemester5(): bool
    {
        return $this->krsSemester5Document() !== null;
    }

    public function hasVerifiedKrsSemester5(): bool
    {
        $krsDoc = $this->krsSemester5Document();

        return $krsDoc !== null && $krsDoc->status === 'sah';
    }

    /**
     * Menentukan apakah pendaftaran merupakan peserta Magang kategori Hukum.
     * Sesuai ketentuan, alokasi Jaksa Pembimbing & rotasi 2 mingguan hanya berlaku untuk Magang Hukum.
     */
    public function isHukumMagang(): bool
    {
        $this->loadMissing([
            'category',
            'practiceDetail.studyProgram',
            'activityDetail',
            'applicantProfile',
        ]);

        if ($this->activityDetail !== null) {
            return false;
        }

        $slug = $this->category?->slug;
        if ($slug && in_array($slug, SubmissionCategory::allActivitySlugs(), true)) {
            return false;
        }

        if ($slug === SubmissionCategory::SLUG_MAGANG_HUKUM) {
            return true;
        }

        if ($slug === SubmissionCategory::SLUG_MAGANG_NON_HUKUM) {
            return false;
        }

        $isPracticeCategory = $this->practiceDetail !== null
            || in_array($slug, SubmissionCategory::LEGACY_MAGANG_SLUGS, true);

        if (! $isPracticeCategory) {
            return false;
        }

        if ($this->practiceDetail?->study_program_category !== null) {
            return strtoupper($this->practiceDetail->study_program_category) === StudyProgram::KATEGORI_HUKUM;
        }

        if ($this->practiceDetail?->studyProgram !== null) {
            return $this->practiceDetail->studyProgram->kategori === 'HUKUM';
        }

        $profile = $this->applicantProfile;
        $programName = $this->practiceDetail?->study_program ?? $profile?->study_program;
        $faculty = $this->practiceDetail?->faculty ?? $profile?->faculty;

        return StudyProgram::categoryFromName($programName, $faculty) === StudyProgram::KATEGORI_HUKUM;
    }

    /**
     * Menentukan apakah pendaftaran merupakan peserta layanan Magang / PKL
     * yang berhak atas alokasi pembimbing dan rotasi berkala.
     * Layanan non-magang (Penelitian, Penkum/Luhkum, Pengadilan Semu) dikecualikan.
     */
    public function isMagangPlacementEligible(): bool
    {
        $this->loadMissing([
            'category',
            'practiceDetail',
            'activityDetail',
        ]);

        if ($this->activityDetail !== null) {
            return false;
        }

        $slug = $this->category?->slug;
        if ($slug && in_array($slug, SubmissionCategory::allActivitySlugs(), true)) {
            return false;
        }

        return $this->practiceDetail !== null
            || in_array($slug, array_merge(SubmissionCategory::MAGANG_SLUGS, SubmissionCategory::LEGACY_MAGANG_SLUGS), true);
    }

    /**
     * Scope untuk menyaring pendaftar khusus kategori Magang Hukum.
     */
    public function scopeHukumMagang(Builder $query): Builder
    {
        $allPracticeSlugs = array_merge(SubmissionCategory::MAGANG_SLUGS, SubmissionCategory::LEGACY_MAGANG_SLUGS);

        return $query->whereDoesntHave('activityDetail')
            ->whereDoesntHave('category', function (Builder $c) {
                $c->whereIn('slug', SubmissionCategory::allActivitySlugs());
            })
            ->where(function (Builder $catQuery) use ($allPracticeSlugs) {
                $catQuery->whereHas('practiceDetail')
                    ->orWhereHas('category', function (Builder $c) use ($allPracticeSlugs) {
                        $c->whereIn('slug', $allPracticeSlugs);
                    });
            })
            ->where(function (Builder $hukumQuery) {
                $hukumQuery->whereHas('category', function (Builder $c) {
                    $c->where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM);
                })->orWhere(function (Builder $legacyQuery) {
                    $legacyQuery->whereDoesntHave('category', function (Builder $c) {
                        $c->where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM);
                    })->where(function (Builder $spOrProfileQuery) {
                        $spOrProfileQuery->where(function (Builder $hasSpQuery) {
                            $hasSpQuery->whereHas('practiceDetail.studyProgram', function (Builder $spQuery) {
                                $spQuery->where(function (Builder $sq) {
                                    $sq->whereRaw("UPPER(COALESCE(kategori, '')) = ?", ['HUKUM'])
                                        ->orWhere(function (Builder $rawSq) {
                                            $rawSq->where(function (Builder $w) {
                                                $w->whereNull('kategori')->orWhere('kategori', '');
                                            })->where(function (Builder $w) {
                                                $w->whereRaw("LOWER(COALESCE(name, '')) LIKE '%hukum%'")
                                                    ->orWhereRaw("LOWER(COALESCE(name, '')) LIKE '%syariah%'")
                                                    ->orWhereRaw("LOWER(COALESCE(faculty, '')) LIKE '%hukum%'")
                                                    ->orWhereRaw("LOWER(COALESCE(faculty, '')) LIKE '%syariah%'");
                                            });
                                        });
                                });
                            });
                        })->orWhere(function (Builder $noSpQuery) {
                            $noSpQuery->whereDoesntHave('practiceDetail.studyProgram')
                                ->whereHas('applicantProfile', function (Builder $apQuery) {
                                    $apQuery->where(function (Builder $rawAp) {
                                        $rawAp->whereRaw("LOWER(COALESCE(study_program, '')) LIKE '%hukum%'")
                                            ->orWhereRaw("LOWER(COALESCE(study_program, '')) LIKE '%syariah%'")
                                            ->orWhereRaw("LOWER(COALESCE(faculty, '')) LIKE '%hukum%'")
                                            ->orWhereRaw("LOWER(COALESCE(faculty, '')) LIKE '%syariah%'");
                                    });
                                });
                        });
                    });
                });
            });
    }

    /**
     * Scope untuk menyaring pendaftar layanan Magang / PKL yang eligible untuk penempatan.
     */
    public function scopeMagangPlacementEligible(Builder $query): Builder
    {
        $allPracticeSlugs = array_merge(SubmissionCategory::MAGANG_SLUGS, SubmissionCategory::LEGACY_MAGANG_SLUGS);

        return $query->whereDoesntHave('activityDetail')
            ->whereDoesntHave('category', function (Builder $c) {
                $c->whereIn('slug', SubmissionCategory::allActivitySlugs());
            })
            ->where(function (Builder $catQuery) use ($allPracticeSlugs) {
                $catQuery->whereHas('practiceDetail')
                    ->orWhereHas('category', function (Builder $c) use ($allPracticeSlugs) {
                        $c->whereIn('slug', $allPracticeSlugs);
                    });
            });
    }

    /**
     * Scope untuk antrean pendaftar yang siap ditempatkan ke Jaksa Pembimbing / rotasi.
     */
    public function scopeReadyForPlacement(Builder $query): Builder
    {
        return $query->where(function (Builder $statusQuery) {
            $statusQuery->where('status', 'disetujui')
                ->orWhere(function (Builder $sub) {
                    $sub->whereIn('status', ['penempatan', 'berlangsung'])
                        ->whereDoesntHave('rotations', function (Builder $r) {
                            $r->where('status', 'active');
                        });
                });
        })->magangPlacementEligible();
    }

    /**
     * Backward-compatible alias untuk scopeReadyForPlacement.
     */
    public function scopeReadyForJaksaPlacement(Builder $query): Builder
    {
        return $this->scopeReadyForPlacement($query);
    }

    /**
     * Scope a query to only include registrations that require admin notification.
     */
    public function scopeNeedsAdminNotification(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', 'diajukan')
                ->orWhere(function (Builder $reuploadQuery) {
                    $reuploadQuery->where('status', 'perlu_perbaikan')
                        ->whereHas('documents', fn (Builder $docQuery) => $docQuery->where('status', 'pending'))
                        ->whereDoesntHave('documents', fn (Builder $docQuery) => $docQuery->where('status', 'ditolak'));
                });
        });
    }

    /**
     * Scope for registrations ready to be verified by admin.
     * Alias for scopeNeedsAdminNotification.
     */
    public function scopeReadyForVerification(Builder $query): Builder
    {
        return $this->scopeNeedsAdminNotification($query);
    }

    /**
     * Determine whether the registration is ready for admin verification.
     */
    public function isReadyForVerification(): bool
    {
        if ($this->status === 'diajukan') {
            return true;
        }

        if ($this->status === 'perlu_perbaikan') {
            return $this->hasPendingDocument() && ! $this->hasRejectedDocument();
        }

        return false;
    }

    /**
     * Determine whether the registration's verification workflow is locked (read-only).
     */
    public function isVerificationLocked(): bool
    {
        return ! in_array($this->status, self::VERIFICATION_ACTIONABLE_STATUSES, true);
    }

    /**
     * Apakah pengajuan ini merupakan hasil perbaikan / unggah ulang berkas oleh pemohon
     * yang sedang menunggu pemeriksaan ulang Admin.
     */
    public function isReuploadSubmission(): bool
    {
        $this->loadMissing('documents');

        if ($this->hasRejectedDocument() || ! $this->hasPendingDocument()) {
            return false;
        }

        if ($this->status === 'perlu_perbaikan') {
            return true;
        }

        if ($this->status === 'diajukan') {
            if ($this->documents->contains(fn (RegistrationDocument $doc) => $doc->isReuploaded())) {
                return true;
            }

            if ($this->relationLoaded('statusNotifications')) {
                return $this->statusNotifications->contains(
                    fn (ApplicantNotification $n) => str_contains(strtolower($n->message ?? ''), 'perlu perbaikan')
                );
            }

            return $this->statusNotifications()
                ->where('message', 'like', '%Perlu Perbaikan%')
                ->exists();
        }

        return false;
    }

    /**
     * Jumlah berkas yang telah diunggah ulang oleh pemohon dan menunggu telaah Admin.
     */
    public function reuploadedDocumentsCount(): int
    {
        $this->loadMissing('documents');

        if (! $this->isReuploadSubmission()) {
            return 0;
        }

        $reuploadedCount = $this->documents->filter(fn (RegistrationDocument $doc) => $doc->isReuploaded())->count();
        if ($reuploadedCount > 0) {
            return $reuploadedCount;
        }

        return $this->documents->where('status', 'pending')->count();
    }
}
