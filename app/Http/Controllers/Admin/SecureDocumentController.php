<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistrationDocument;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SecureDocumentController extends Controller
{
    /**
     * Stream a private registration document securely with inline disposition.
     */
    public function stream(RegistrationDocument $document): BinaryFileResponse|Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        $document->loadMissing('registration');
        $registration = $document->registration;
        $isOwner = $registration && $registration->user_id === $user->id;

        if (! ($user->isAdmin() || $isOwner)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk melihat dokumen ini.');
        }

        $rawPath = $document->file_path;
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        $absolutePath = null;

        // Check various possible private storage locations safely
        if ($disk->exists($rawPath)) {
            $absolutePath = $disk->path($rawPath);
        } else {
            $cleanRelative = preg_replace('#^/?(storage/app/|app/|private/)+#', '', (string) $rawPath);
            if ($cleanRelative !== '' && $disk->exists($cleanRelative)) {
                $absolutePath = $disk->path($cleanRelative);
            } else {
                $allowedBase = realpath(storage_path('app'));
                foreach ([
                    storage_path('app/private/'.$cleanRelative),
                    storage_path('app/'.ltrim((string) $rawPath, '/\\')),
                ] as $candidate) {
                    $resolved = realpath($candidate);
                    if ($allowedBase !== false && $resolved !== false && str_starts_with($resolved, $allowedBase.DIRECTORY_SEPARATOR) && is_file($resolved)) {
                        $absolutePath = $resolved;
                        break;
                    }
                }
            }
        }

        if (! $absolutePath || ! is_file($absolutePath)) {
            abort(404, 'Berkas fisik dokumen tidak ditemukan di penyimpanan server.');
        }

        $extension = strtolower($document->file_extension ?: pathinfo($absolutePath, PATHINFO_EXTENSION));

        $inlineMimeMap = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
        ];
        $isSafeInline = array_key_exists($extension, $inlineMimeMap);
        $mimeType = $inlineMimeMap[$extension] ?? 'application/octet-stream';
        $disposition = $isSafeInline ? 'inline' : 'attachment';

        $rawName = basename((string) ($document->original_name ?: $absolutePath));
        $safeFilename = preg_replace('/[^A-Za-z0-9._ -]/', '_', str_replace(['"', ';', "\r", "\n"], '', $rawName)) ?: 'document';

        return response()->file($absolutePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition.'; filename="'.$safeFilename.'"',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }
}
