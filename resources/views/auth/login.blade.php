<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk ke Sistem Magang - Kejaksaan Negeri Sleman</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-900 bg-slate-50">
    <x-ui.toast />

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        <!-- Panel Brand (Desktop) -->
        <aside class="hidden lg:flex flex-col justify-between bg-[#0F3E2C] text-white p-12 xl:p-16">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-white p-1.5 shadow-xs">
                    <img src="{{ asset('assets/logo.png') }}" alt="Logo Kejaksaan" class="h-full w-full object-contain">
                </div>
                <div class="flex flex-col leading-tight">
                    <span class="text-xs font-bold uppercase tracking-wider">Kejaksaan Negeri</span>
                    <span class="text-[11px] font-semibold text-emerald-200">Kabupaten Sleman</span>
                </div>
            </div>

            <div class="max-w-md space-y-4">
                <h2 class="text-3xl xl:text-4xl font-bold tracking-tight leading-tight">
                    Sistem Informasi Pendaftaran &amp; Manajemen Magang
                </h2>
                <p class="text-sm text-emerald-100/80 leading-relaxed">
                    Kelola pendaftaran, verifikasi berkas, kuota, dan penempatan peserta magang Kejaksaan Negeri Sleman secara terpadu, transparan, dan akuntabel.
                </p>
            </div>

            <p class="text-[11px] text-emerald-200/70">
                &copy; {{ date('Y') }} Kejaksaan Negeri Sleman &bull; Dinas Kominfo Sleman
            </p>
        </aside>

        <!-- Panel Form -->
        <main class="flex flex-col justify-center px-4 py-10 sm:px-8">
            <div class="mx-auto w-full max-w-md">
                <!-- Brand (Mobile & Form header) -->
                <div class="flex flex-col items-center text-center">
                    <img src="{{ asset('assets/logo.png') }}" alt="Logo Kejaksaan Negeri Sleman" class="h-20 w-auto object-contain mb-4">
                    <div class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-[#0F3E2C] border border-emerald-200/80 mb-2">
                        <span>Kejaksaan Negeri Sleman</span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke Sistem Magang</h1>
                    <p class="text-xs text-slate-500 mt-1.5 max-w-sm">
                        Portal Staf Backoffice &amp; Pemohon — silakan masuk menggunakan akun Anda.
                    </p>
                </div>

                <div class="mt-8 rounded-xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
                    @if ($errors->any())
                        <div class="rounded-lg border border-rose-200 bg-rose-50/90 p-3 text-xs font-medium text-rose-900 flex items-start gap-2.5">
                            <x-ui.icon name="alert-circle" class="h-4 w-4 text-rose-600 shrink-0 mt-0.5" />
                            <div class="flex-1">
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="space-y-4">
                        @csrf

                        <div class="space-y-1.5">
                            <x-ui.label for="email" required>Alamat Email</x-ui.label>
                            <x-ui.input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                placeholder="nama@instansi.go.id"
                                maxlength="255"
                                required
                                autofocus
                                autocomplete="email"
                                :error="$errors->first('email')"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <x-ui.label for="password" required>Kata Sandi</x-ui.label>
                            <div class="relative">
                                <x-ui.input
                                    id="password"
                                    name="password"
                                    type="password"
                                    placeholder="••••••••"
                                    required
                                    autocomplete="current-password"
                                    :error="$errors->first('password')"
                                    class="pr-10"
                                />
                                <button
                                    type="button"
                                    data-password-toggle="password"
                                    aria-label="Tampilkan kata sandi"
                                    aria-pressed="false"
                                    aria-controls="password"
                                    title="Tampilkan kata sandi"
                                    class="absolute inset-y-0 right-0 flex w-9 items-center justify-center rounded-r-md text-slate-400 transition-colors hover:text-slate-600 focus:outline-none focus-visible:text-[#0F3E2C] focus-visible:ring-2 focus-visible:ring-[#0F3E2C]/30 cursor-pointer"
                                >
                                    <x-ui.icon name="eye" data-password-icon="eye" class="h-4 w-4" />
                                    <x-ui.icon name="eye-off" data-password-icon="eye-off" class="h-4 w-4 hidden" />
                                </button>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 cursor-pointer select-none pt-1">
                            <input
                                type="checkbox"
                                id="remember"
                                name="remember"
                                value="1"
                                {{ old('remember') ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C]/20"
                            />
                            <span class="text-xs font-medium text-slate-600">Ingat saya di perangkat ini</span>
                        </label>

                        <div class="pt-2">
                            <x-ui.button
                                type="submit"
                                class="w-full h-10 justify-center bg-[#0F3E2C] hover:bg-[#14533a] text-white shadow-xs font-semibold text-sm transition-all"
                            >
                                <span>Masuk ke Akun</span>
                            </x-ui.button>
                        </div>
                    </form>

                    <p class="text-center text-xs text-slate-500">
                        Belum punya akun?
                        <a href="{{ route('register') }}" class="font-semibold text-[#0F3E2C] hover:underline">Daftar sekarang</a>
                    </p>
                </div>

                <div class="mt-6 flex flex-col items-center gap-2 text-center text-xs text-slate-500">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-1 hover:text-[#0F3E2C] transition-colors">
                        <x-ui.icon name="chevron-left" class="h-3.5 w-3.5" />
                        <span>Kembali ke Halaman Beranda</span>
                    </a>
                    <p class="text-[11px] text-slate-400 lg:hidden">
                        &copy; {{ date('Y') }} Kejaksaan Negeri Sleman &bull; Dinas Kominfo Sleman
                    </p>
                </div>
            </div>
        </main>
    </div>

    <x-ui.password-toggle-script />
</body>
</html>
