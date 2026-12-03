<?php

namespace App\Console\Commands;

use App\Services\RotationPickerService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('placements:auto-rotate')]
#[Description('Menyelesaikan rotasi kedaluwarsa (>14 hari), menyelesaikan magang yang telah habis masa berlakunya, dan menempatkan/merotasi peserta otomatis.')]
class AutoRotatePlacementsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(RotationPickerService $service): int
    {
        $this->info('Memulai pemrosesan rotasi dan penempatan otomatis...');

        $summary = $service->processAutomaticRotations();
        $extraInternshipFinished = $service->completeExpiredInternships();
        $totalInternshipFinished = ($summary['internship_finished'] ?? 0) + $extraInternshipFinished;

        $this->line("Rotasi kedaluwarsa diselesaikan: {$summary['expired_completed']}");
        if (! empty($summary['rebalanced_completed'])) {
            $this->line("Rotasi over-capacity disesuaikan: {$summary['rebalanced_completed']}");
        }
        $this->line("Magang selesai: {$totalInternshipFinished}");
        $this->line("Peserta ditempatkan/dirotasi otomatis: {$summary['assigned']}");
        $this->line("Menunggu slot (antrean): {$summary['unassigned']}");

        $this->info('Pemrosesan rotasi dan penempatan otomatis selesai.');

        return self::SUCCESS;
    }
}
