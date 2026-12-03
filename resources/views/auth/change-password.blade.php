<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Ganti Password - Kejaksaan Negeri Sleman</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-900 bg-slate-50">
    <x-ui.toast />

    <main class="min-h-screen flex flex-col justify-center px-4 py-10 sm:px-8">
        <div class="mx-auto w-full max-w-md">
            <div class="flex flex-col items-center text-center">
                <img src="{{ asset('assets/logo.png') }}" alt="Logo Kejaksaan Negeri Sleman" class="h-16 w-auto object-contain mb-4">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Ganti Password</h1>
                <p class="text-xs text-slate-500 mt-1.5 max-w-sm">
                    @if ($forced)
                        Demi keamanan, Anda wajib mengganti password sementara sebelum melanjutkan.
                    @else
                        Perbarui password akun Anda.
                    @endif
                </p>
            </div>

            <div class="mt-8 rounded-xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
                @if ($forced)
                    <div class="rounded-lg border border-amber-200 bg-amber-50/80 p-3 text-xs font-medium text-amber-900 flex items-start gap-2.5">
                        <x-ui.icon name="alert-circle" class="h-4 w-4 text-amber-600 shrink-0 mt-0.5" />
                        <span>Login pertama atau password baru saja direset oleh administrator.</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-lg border border-rose-200 bg-rose-50/90 p-3 text-xs font-medium text-rose-900 flex items-start gap-2.5">
                        <x-ui.icon name="alert-circle" class="h-4 w-4 text-rose-600 shrink-0 mt-0.5" />
                        <div class="flex-1 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf

                    <div class="space-y-1.5">
                        <x-ui.label for="current_password" required>Password Saat Ini</x-ui.label>
                        <div class="relative">
                            <x-ui.input
                                id="current_password"
                                name="current_password"
                                type="password"
                                required
                                autofocus
                                autocomplete="current-password"
                                :error="$errors->first('current_password')"
                                class="pr-10"
                            />
                            <button
                                type="button"
                                data-password-toggle="current_password"
                                aria-label="Tampilkan password saat ini"
                                aria-pressed="false"
                                aria-controls="current_password"
                                title="Tampilkan password saat ini"
                                class="absolute inset-y-0 right-0 flex w-9 items-center justify-center rounded-r-md text-slate-400 transition-colors hover:text-slate-600 focus:outline-none focus-visible:text-[#0F3E2C] focus-visible:ring-2 focus-visible:ring-[#0F3E2C]/30 cursor-pointer"
                            >
                                <x-ui.icon name="eye" data-password-icon="eye" class="h-4 w-4" />
                                <x-ui.icon name="eye-off" data-password-icon="eye-off" class="h-4 w-4 hidden" />
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <x-ui.label for="password" required>Password Baru</x-ui.label>
                        <div class="relative">
                            <x-ui.input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Min. 8 karakter, huruf dan angka"
                                minlength="8"
                                maxlength="255"
                                required
                                autocomplete="new-password"
                                :error="$errors->first('password')"
                                class="pr-10"
                            />
                            <button
                                type="button"
                                data-password-toggle="password"
                                aria-label="Tampilkan password baru"
                                aria-pressed="false"
                                aria-controls="password"
                                title="Tampilkan password baru"
                                class="absolute inset-y-0 right-0 flex w-9 items-center justify-center rounded-r-md text-slate-400 transition-colors hover:text-slate-600 focus:outline-none focus-visible:text-[#0F3E2C] focus-visible:ring-2 focus-visible:ring-[#0F3E2C]/30 cursor-pointer"
                            >
                                <x-ui.icon name="eye" data-password-icon="eye" class="h-4 w-4" />
                                <x-ui.icon name="eye-off" data-password-icon="eye-off" class="h-4 w-4 hidden" />
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <x-ui.label for="password_confirmation" required>Konfirmasi Password Baru</x-ui.label>
                        <div class="relative">
                            <x-ui.input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                minlength="8"
                                maxlength="255"
                                required
                                autocomplete="new-password"
                                class="pr-10"
                            />
                            <button
                                type="button"
                                data-password-toggle="password_confirmation"
                                aria-label="Tampilkan konfirmasi password baru"
                                aria-pressed="false"
                                aria-controls="password_confirmation"
                                title="Tampilkan konfirmasi password baru"
                                class="absolute inset-y-0 right-0 flex w-9 items-center justify-center rounded-r-md text-slate-400 transition-colors hover:text-slate-600 focus:outline-none focus-visible:text-[#0F3E2C] focus-visible:ring-2 focus-visible:ring-[#0F3E2C]/30 cursor-pointer"
                            >
                                <x-ui.icon name="eye" data-password-icon="eye" class="h-4 w-4" />
                                <x-ui.icon name="eye-off" data-password-icon="eye-off" class="h-4 w-4 hidden" />
                            </button>
                        </div>
                    </div>

                    <x-ui.button type="submit" class="w-full h-10 justify-center bg-[#0F3E2C] hover:bg-[#14533a] text-white shadow-xs font-semibold text-sm">
                        <span>Simpan Password Baru</span>
                    </x-ui.button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="text-center">
                    @csrf
                    <button type="submit" class="text-xs text-slate-500 hover:text-[#0F3E2C] transition-colors cursor-pointer">
                        Keluar (Logout)
                    </button>
                </form>
            </div>
        </div>
    </main>

    <x-ui.password-toggle-script />
</body>
</html>
