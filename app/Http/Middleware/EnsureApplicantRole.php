<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApplicantRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isPemohon()) {
            abort(403, 'Halaman ini hanya dapat diakses oleh pemohon.');
        }

        if (method_exists($user, 'trashed') && $user->trashed()) {
            abort(403, 'Akun Anda telah dihapus dari akses sistem.');
        }

        if (! $user->is_active) {
            abort(403, 'Akun Anda dinonaktifkan. Silakan hubungi administrator.');
        }

        return $next($request);
    }
}
