<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-1.3: pengguna dengan flag must_change_password = true hanya boleh
 * membuka halaman ganti password dan logout sampai password diganti.
 */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->must_change_password) {
            return $next($request);
        }

        // Halaman yang tetap boleh diakses agar tidak terjadi redirect loop.
        if ($request->routeIs('password.change', 'password.update', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Anda wajib mengganti password terlebih dahulu.'], 423);
        }

        return redirect()->route('password.change');
    }
}
