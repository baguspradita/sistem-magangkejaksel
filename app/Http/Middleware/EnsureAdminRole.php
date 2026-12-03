<?php

namespace App\Http\Middleware;

use App\Models\RegistrationDocument;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->guest('/login');
        }

        if (method_exists($user, 'trashed') && $user->trashed()) {
            abort(403, 'Akun Anda telah dihapus dari akses sistem.');
        }

        if (isset($user->is_active) && ! $user->is_active) {
            abort(403, 'Akun Anda dinonaktifkan. Silakan hubungi administrator.');
        }

        $allowedRoles = empty($roles) ? User::ADMIN_ROLES : $roles;

        if (! in_array($user->role, $allowedRoles, true)) {
            // Check if accessing own document stream
            if ($request->routeIs('admin.documents.stream')) {
                $document = $request->route('document');
                if ($document instanceof RegistrationDocument) {
                    $document->loadMissing('registration');
                    if ($document->registration && $document->registration->user_id === $user->id) {
                        return $next($request);
                    }
                }
            }

            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
