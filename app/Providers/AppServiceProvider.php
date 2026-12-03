<?php

namespace App\Providers;

use App\Models\Registration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('admin.layouts.sidebar', function ($view): void {
            $pendingCount = 0;
            $readyPlacementsCount = 0;

            if (Schema::hasTable('registrations')) {
                $attributes = request()->attributes;

                if ($attributes->has('admin.pending_verifications_count')) {
                    $pendingCount = (int) $attributes->get('admin.pending_verifications_count');
                } else {
                    $pendingCount = Registration::needsAdminNotification()->count();
                    $attributes->set('admin.pending_verifications_count', $pendingCount);
                }

                if ($attributes->has('admin.ready_placements_count')) {
                    $readyPlacementsCount = (int) $attributes->get('admin.ready_placements_count');
                } else {
                    $readyPlacementsCount = Registration::readyForPlacement()->count();
                    $attributes->set('admin.ready_placements_count', $readyPlacementsCount);
                }
            }

            $view->with([
                'pendingVerificationsCount' => $pendingCount,
                'readyPlacementsCount' => $readyPlacementsCount,
            ]);
        });
    }
}
