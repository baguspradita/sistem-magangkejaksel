<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SubmissionCategory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Tampilkan formulir login (Layar 2 Mockup).
     */
    public function showLoginForm(Request $request): View|RedirectResponse
    {
        $layananSlug = is_string($request->query('layanan'))
            ? strtolower(str_replace('_', '-', trim($request->query('layanan'))))
            : null;
        $intendedTarget = null;

        if ($layananSlug !== null && $layananSlug !== '') {
            $categoryId = SubmissionCategory::query()
                ->where('slug', $layananSlug)
                ->where('is_active', true)
                ->value('id');

            if ($categoryId) {
                $intendedTarget = route('portal.applications.create', ['category_id' => $categoryId]);
                $request->session()->put('url.intended', $intendedTarget);
            }
        }

        if (Auth::check()) {
            $user = Auth::user();
            if (! $user->is_active || (method_exists($user, 'trashed') && $user->trashed())) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return view('auth.login');
            }

            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            if ($user->isPemohon()) {
                return $intendedTarget ? redirect($intendedTarget) : redirect()->route('portal.index');
            }

            return redirect('/');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi login pengguna dengan proteksi rate limiting (FR-1.1).
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
        $ipThrottleKey = 'login-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 20)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($ipThrottleKey));
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk gagal. Harap tunggu {$seconds} detik sebelum mencoba lagi.",
            ]);
        }

        $remember = $request->boolean('remember');

        if (Auth::attemptWhen($credentials, fn (User $user): bool => (bool) $user->is_active, $remember)) {
            RateLimiter::clear($throttleKey);
            RateLimiter::clear($ipThrottleKey);
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();

            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'));
            }

            return $user->isPemohon()
                ? redirect()->intended(route('portal.index'))
                : redirect()->intended('/');
        }

        RateLimiter::hit($throttleKey, 60);
        RateLimiter::hit($ipThrottleKey, 60);

        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors([
                'email' => 'Email atau kata sandi yang Anda masukkan salah.',
            ]);
    }

    /**
     * Logout pengguna dari sesi aktif.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}
