<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'registration_id',
    'title',
    'message',
    'read_at',
])]
class ApplicantNotification extends Model
{
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'registration_id' => 'integer',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * Otomatis membersihkan kode nomor registrasi (misal REG-DEMO-xxx)
     * agar pesan notifikasi selalu ramah dan menampilkan nama layanan.
     */
    public function getMessageAttribute(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        if (preg_match('/REG-[A-Za-z0-9-]+/', $value, $matches)) {
            $catName = $this->registration?->category?->name ?? 'layanan';
            $cleaned = preg_replace('/Status pengajuan REG-[A-Za-z0-9-]+/i', "Pengajuan {$catName}", $value);
            $cleaned = preg_replace('/Penugasan pengajuan REG-[A-Za-z0-9-]+/i', "Penugasan {$catName}", $cleaned);
            $cleaned = preg_replace('/Penempatan pengajuan REG-[A-Za-z0-9-]+/i', "Penempatan {$catName}", $cleaned);

            return str_replace($matches[0], $catName, $cleaned);
        }

        return $value;
    }

    public static function notifyStatusChange(Registration $registration): self
    {
        $statusLabel = $registration->statusLabel();
        $message = self::buildStatusChangeMessage($registration, $statusLabel);

        return self::query()->create([
            'user_id' => $registration->user_id,
            'registration_id' => $registration->id,
            'title' => 'Status pengajuan diperbarui',
            'message' => $message,
        ]);
    }

    public static function notifyPlacementRotation(
        PlacementRotation $rotation,
        Registration $registration,
        bool $isInPlaceUpdate = false,
    ): self {
        $summary = self::formatPlacementSummary($rotation);
        $round = $rotation->rotation_round;
        $layanan = $registration->category?->name ?? 'layanan ini';

        if ($isInPlaceUpdate || $round < 2) {
            $title = 'Penugasan penempatan diperbarui';
            $prefix = "Penugasan {$layanan} (Ronde {$round}) diperbarui";
        } else {
            $title = "Rotasi penempatan Ronde {$round}";
            $prefix = "Penempatan {$layanan} berlanjut ke Ronde {$round}";
        }

        $message = $summary !== null
            ? "{$prefix}. {$summary}."
            : "{$prefix}.";

        return self::query()->create([
            'user_id' => $registration->user_id,
            'registration_id' => $registration->id,
            'title' => $title,
            'message' => $message,
        ]);
    }

    private static function buildStatusChangeMessage(Registration $registration, string $statusLabel): string
    {
        $adminNotes = trim((string) $registration->keterangan_admin);
        $layanan = $registration->category?->name ?? 'layanan ini';

        if ($registration->status === 'ditolak') {
            if ($adminNotes !== '') {
                return "Pengajuan {$layanan} Anda ditolak. Alasan: {$adminNotes}";
            }

            return "Pengajuan {$layanan} Anda ditolak. Alasan penolakan belum dicantumkan; silakan hubungi admin untuk informasi lebih lanjut.";
        }

        if ($registration->status === 'perlu_perbaikan') {
            if ($adminNotes !== '') {
                return "Pengajuan {$layanan} Anda perlu perbaikan berkas (Status: Perlu Perbaikan). Catatan admin: {$adminNotes}";
            }

            return "Pengajuan {$layanan} Anda perlu perbaikan (Status: Perlu Perbaikan). Silakan periksa berkas Anda dan unggah ulang dokumen yang perlu diperbaiki.";
        }

        if ($registration->status === 'disetujui') {
            if ($registration->wasChanged('category_id')) {
                $registration->load('category');
            }

            if ($registration->isMagangPlacementEligible() && ! $registration->activeRotation()->exists()) {
                return "Pengajuan {$layanan} Anda telah disetujui dan sedang menunggu penempatan.";
            }

            return "Pengajuan {$layanan} Anda telah disetujui.";
        }

        if (in_array($registration->status, ['penempatan', 'berlangsung'], true)) {
            $activeRotation = $registration->activeRotation()->with('jaksa')->first();
            $summary = $activeRotation ? self::formatPlacementSummary($activeRotation) : null;

            if ($registration->status === 'penempatan') {
                if ($summary !== null) {
                    return "Pengajuan {$layanan} Anda mendapat penempatan. {$summary}.";
                }

                return "Pengajuan {$layanan} Anda mendapat penempatan.";
            }

            if ($summary !== null) {
                return "Pengajuan {$layanan} Anda mendapat penempatan dan sedang berlangsung. {$summary}.";
            }
        }

        return "Status pengajuan {$layanan} Anda berubah menjadi {$statusLabel}.";
    }

    private static function formatPlacementSummary(PlacementRotation $rotation): ?string
    {
        if ($rotation->jaksa_id === null) {
            $rotation->setRelation('jaksa', null);
        } elseif (! $rotation->relationLoaded('jaksa') || $rotation->jaksa?->id !== $rotation->jaksa_id) {
            $rotation->load('jaksa');
        }

        $department = $rotation->departmentLabel();
        $period = $rotation->formattedPeriod();
        $segments = [];

        if ($rotation->jaksa !== null) {
            $segments[] = "Jaksa Pembimbing: {$rotation->jaksa->name}";
            $resolvedDepartment = $department ?? $rotation->jaksa->department_label;
            if (filled($resolvedDepartment)) {
                $segments[] = "Bidang: {$resolvedDepartment}";
            }
        } elseif (filled($department)) {
            $segments[] = "Bidang: {$department}";
        }

        if ($segments === []) {
            return null;
        }

        if (filled($period)) {
            $segments[] = "Periode: {$period}";
        }

        return implode(', ', $segments);
    }
}
