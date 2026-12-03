<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ApplicantProfile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    /**
     * Tampilkan formulir registrasi akun pemohon.
     */
    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->isAdmin()
                ? route('admin.dashboard')
                : (Route::has('portal.index') ? route('portal.index') : '/'));
        }

        return view('auth.register');
    }

    /**
     * Simpan akun pemohon baru. Role selalu 'pemohon' (tidak dapat diubah dari input).
     */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],

            // Data pribadi generik (dipakai ulang pada formulir pengajuan)
            'birth_place' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'after_or_equal:1900-01-01', 'before:today'],
            'gender' => ['required', 'in:Laki-laki,Perempuan'],
            'address' => ['required', 'string', 'max:1000'],
        ], [
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.after_or_equal' => 'Tanggal lahir tidak valid.',
            'birth_date.before' => 'Tanggal lahir tidak valid.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'address.required' => 'Alamat wajib diisi.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'phone_number.required' => 'Nomor WhatsApp wajib diisi.',
            'phone_number.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone_number' => $data['phone_number'],
                'password' => $data['password'],
                'role' => User::ROLE_PEMOHON,
                'must_change_password' => false,
                'is_active' => true,
            ]);

            ApplicantProfile::create([
                'user_id' => $user->id,
                'applicant_type' => ApplicantProfile::TYPE_UMUM,
                'jenjang_pendidikan' => null,
                'birth_place' => $data['birth_place'],
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
                'address' => $data['address'],
                'emergency_contact_name' => null,
                'emergency_contact_phone' => null,
                'institution_name' => null,
                'nim_nisn' => null,
                'faculty' => null,
                'study_program' => null,
                'semester' => null,
                'gpa' => null,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $redirectUrl = Route::has('portal.index') ? route('portal.index') : '/';

        return redirect($redirectUrl)->with('success', 'Akun berhasil dibuat. Selamat datang di Portal Layanan Kejari Sleman.');
    }
}
