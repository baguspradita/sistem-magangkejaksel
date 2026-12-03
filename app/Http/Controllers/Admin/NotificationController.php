<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function index(): JsonResponse
    {
        $registrations = Registration::with(['user', 'category', 'documents', 'statusNotifications'])
            ->needsAdminNotification()
            ->latest('updated_at')
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $totalCount = $registrations->count();

        $items = $registrations
            ->take(6)
            ->values()
            ->map(fn (Registration $reg) => [
                'id' => $reg->id,
                'name' => $reg->user?->name ?? 'Pemohon',
                'category' => $reg->category?->name ?? 'Pengajuan',
                'registration_number' => $reg->registration_number,
                'status' => $reg->status,
                'status_label' => $reg->isReuploadSubmission() ? 'Upload Ulang' : 'Diajukan',
                'time_ago' => ($reg->updated_at ?? $reg->submitted_at ?? $reg->created_at)?->diffForHumans() ?? '',
                'url' => route('admin.verifications.show', $reg),
            ]);

        return response()->json([
            'count' => $totalCount,
            'items' => $items,
        ]);
    }
}
