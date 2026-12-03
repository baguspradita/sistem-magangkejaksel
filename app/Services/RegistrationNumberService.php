<?php

namespace App\Services;

use App\Models\Registration;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RegistrationNumberService
{
    private const SEQUENCE_PADDING = 3;

    private const TRANSACTION_ATTEMPTS = 5;

    private const LOCK_ATTEMPTS = 2;

    /**
     * Hasilkan nomor registrasi unik berurutan per tanggal dengan format YYYYMMDD-001.
     */
    public function generate(?CarbonInterface $date = null): string
    {
        $dateKey = ($date ?? now())->format('Ymd');

        return DB::transaction(function () use ($dateKey): string {
            $existingMax = $this->resolveExistingMaxSequence($dateKey);
            $sequence = $this->ensureAndLockSequenceRow($dateKey, $existingMax);
            $next = max((int) $sequence->last_number, $existingMax) + 1;

            DB::table('registration_sequences')
                ->where('sequence_date', $dateKey)
                ->update([
                    'last_number' => $next,
                    'updated_at' => now(),
                ]);

            return sprintf('%s-%s', $dateKey, str_pad((string) $next, self::SEQUENCE_PADDING, '0', STR_PAD_LEFT));
        }, self::TRANSACTION_ATTEMPTS);
    }

    /**
     * Pastikan baris sequence tanggal tersedia lalu kunci barisnya agar increment berlangsung atomic.
     */
    private function ensureAndLockSequenceRow(string $dateKey, int $seedNumber): object
    {
        $sequence = null;

        for ($attempt = 0; $attempt < self::LOCK_ATTEMPTS && $sequence === null; $attempt++) {
            // Hindari gap-lock deadlock InnoDB dengan insertOrIgnore sebelum lockForUpdate saat tanggal belum tercatat.
            if ($attempt > 0 || ! DB::table('registration_sequences')->where('sequence_date', $dateKey)->exists()) {
                $now = now();

                DB::table('registration_sequences')->insertOrIgnore([
                    'sequence_date' => $dateKey,
                    'last_number' => $seedNumber,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $sequence = DB::table('registration_sequences')
                ->where('sequence_date', $dateKey)
                ->lockForUpdate()
                ->first();
        }

        if ($sequence === null) {
            throw new RuntimeException("Gagal mengunci sequence nomor registrasi untuk tanggal {$dateKey}.");
        }

        return $sequence;
    }

    /**
     * Ambil suffix numerik terbesar yang sudah ada di tabel registrations untuk tanggal terkait.
     */
    private function resolveExistingMaxSequence(string $dateKey): int
    {
        $existingNumbers = Registration::query()
            ->where('registration_number', 'like', "{$dateKey}-%")
            ->pluck('registration_number');

        $pattern = '/^'.preg_quote($dateKey, '/').'-(\d+)$/';
        $max = 0;

        foreach ($existingNumbers as $registrationNumber) {
            if (preg_match($pattern, (string) $registrationNumber, $matches) === 1) {
                $sequence = (int) $matches[1];
                if ($sequence > $max) {
                    $max = $sequence;
                }
            }
        }

        return $max;
    }
}
