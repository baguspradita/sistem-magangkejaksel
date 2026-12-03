<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Daftar Akun Pemohon - Kejaksaan Negeri Sleman</title>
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

            <div class="max-w-md space-y-6">
                <h2 class="text-3xl xl:text-4xl font-bold tracking-tight leading-tight">
                    Mulai perjalanan magang Anda bersama Kejari Sleman
                </h2>
                <ul class="space-y-3 text-sm text-emerald-100/90">
                    <li class="flex items-start gap-2.5">
                        <x-ui.icon name="check" class="h-4 w-4 mt-0.5 shrink-0 text-amber-300" />
                        <span>Daftar secara daring dengan sistem kuota first-come first-served.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <x-ui.icon name="check" class="h-4 w-4 mt-0.5 shrink-0 text-amber-300" />
                        <span>Unggah berkas persyaratan dan pantau status verifikasi.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <x-ui.icon name="check" class="h-4 w-4 mt-0.5 shrink-0 text-amber-300" />
                        <span>Dapatkan informasi penempatan langsung dari portal.</span>
                    </li>
                </ul>
            </div>

            <p class="text-[11px] text-emerald-200/70">
                &copy; {{ date('Y') }} Kejaksaan Negeri Sleman &bull; Dinas Kominfo Sleman
            </p>
        </aside>

        <!-- Panel Form -->
        <main class="flex flex-col justify-center px-4 py-10 sm:px-8">
            <div class="mx-auto w-full max-w-xl">
                <div class="flex flex-col items-center text-center">
                    <img src="{{ asset('assets/logo.png') }}" alt="Logo Kejaksaan Negeri Sleman" class="h-16 w-auto object-contain mb-4 lg:hidden">
                    <div class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-[#0F3E2C] border border-emerald-200/80 mb-2">
                        <span>Kejaksaan Negeri Sleman</span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Daftar Akun Pemohon</h1>
                    <p class="text-xs text-slate-500 mt-1.5 max-w-sm">
                        Buat akun untuk mengajukan layanan magang, PKL, penelitian, penyuluhan hukum (Penkum/Luhkum), atau pengadilan semu. Biodata akademis diisi saat mengajukan layanan terkait.
                    </p>
                </div>

                <div class="mt-8 rounded-xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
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

                    <form method="POST" action="{{ route('register') }}" class="space-y-6" id="register-form">
                        @csrf

                        {{-- Bagian 1: Akun --}}
                        <fieldset class="space-y-4">
                            <legend class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">1. Akun Login</legend>

                            <div class="space-y-1.5">
                                <x-ui.label for="name" required>Nama Lengkap</x-ui.label>
                                <x-ui.input id="name" name="name" value="{{ old('name') }}" placeholder="Sesuai KTP / kartu pelajar" maxlength="255" required autofocus autocomplete="name" :error="$errors->first('name')" />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1.5 min-w-0">
                                    <x-ui.label for="email" required>Alamat Email</x-ui.label>
                                    <x-ui.input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com" maxlength="255" required autocomplete="email" :error="$errors->first('email')" />
                                </div>
                                <div class="space-y-1.5 min-w-0">
                                    <x-ui.label for="phone_number" required>Nomor WhatsApp</x-ui.label>
                                    <x-ui.input id="phone_number" name="phone_number" type="tel" inputmode="tel" data-input-guard="phone" maxlength="15" pattern="^(\+62|62|0)8[0-9]{7,12}$" title="Gunakan format nomor WhatsApp Indonesia (contoh: 081234567890 atau +6281234567890)" value="{{ old('phone_number') }}" placeholder="081234567890" required autocomplete="tel" :error="$errors->first('phone_number')" />
                                </div>
                                <div class="space-y-1.5 min-w-0">
                                    <x-ui.label for="password" required>Kata Sandi</x-ui.label>
                                    <div class="relative">
                                        <x-ui.input
                                            id="password"
                                            name="password"
                                            type="password"
                                            placeholder="Min. 8 karakter"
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
                                <div class="space-y-1.5 min-w-0">
                                    <x-ui.label for="password_confirmation" required>Konfirmasi Sandi</x-ui.label>
                                    <div class="relative">
                                        <x-ui.input
                                            id="password_confirmation"
                                            name="password_confirmation"
                                            type="password"
                                            placeholder="Ulangi kata sandi"
                                            minlength="8"
                                            maxlength="255"
                                            required
                                            autocomplete="new-password"
                                            class="pr-10"
                                        />
                                        <button
                                            type="button"
                                            data-password-toggle="password_confirmation"
                                            aria-label="Tampilkan konfirmasi kata sandi"
                                            aria-pressed="false"
                                            aria-controls="password_confirmation"
                                            title="Tampilkan konfirmasi kata sandi"
                                            class="absolute inset-y-0 right-0 flex w-9 items-center justify-center rounded-r-md text-slate-400 transition-colors hover:text-slate-600 focus:outline-none focus-visible:text-[#0F3E2C] focus-visible:ring-2 focus-visible:ring-[#0F3E2C]/30 cursor-pointer"
                                        >
                                            <x-ui.icon name="eye" data-password-icon="eye" class="h-4 w-4" />
                                            <x-ui.icon name="eye-off" data-password-icon="eye-off" class="h-4 w-4 hidden" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-400 -mt-1">Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.</p>
                        </fieldset>

                        {{-- Bagian 2: Data Pribadi --}}
                        <fieldset class="space-y-4 border-t border-slate-100 pt-5">
                            <legend class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">2. Data Pribadi</legend>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1.5 min-w-0">
                                    <x-ui.label for="birth_place" required>Tempat Lahir</x-ui.label>
                                    <x-ui.input id="birth_place" name="birth_place" value="{{ old('birth_place') }}" placeholder="Kota kelahiran" maxlength="255" required :error="$errors->first('birth_place')" />
                                </div>
                                <div class="space-y-1.5 min-w-0">
                                    <x-ui.label for="birth_date" required>Tanggal Lahir</x-ui.label>
                                    <x-ui.input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date') }}" min="1900-01-01" max="{{ now()->subDay()->toDateString() }}" required :error="$errors->first('birth_date')" />
                                </div>
                                <div class="space-y-1.5 min-w-0 sm:col-span-2">
                                    <x-ui.label for="gender" required>Jenis Kelamin</x-ui.label>
                                    <x-ui.select id="gender" name="gender" required :error="$errors->first('gender')">
                                        <option value="">Pilih jenis kelamin</option>
                                        <option value="Laki-laki" @selected(old('gender') === 'Laki-laki')>Laki-laki</option>
                                        <option value="Perempuan" @selected(old('gender') === 'Perempuan')>Perempuan</option>
                                    </x-ui.select>
                                </div>
                                <div class="space-y-1.5 min-w-0 sm:col-span-2">
                                    <x-ui.label for="address" required>Alamat Domisili</x-ui.label>
                                    <x-ui.textarea id="address" name="address" rows="2" maxlength="1000" placeholder="Alamat lengkap saat ini" required>{{ old('address') }}</x-ui.textarea>
                                </div>
                            </div>
                        </fieldset>

                        <div class="pt-2">
                            <x-ui.button type="submit" class="w-full h-10 justify-center bg-[#0F3E2C] hover:bg-[#14533a] text-white shadow-xs font-semibold text-sm transition-all">
                                <span>Buat Akun</span>
                            </x-ui.button>
                        </div>
                    </form>

                    <x-ui.password-toggle-script />

                    <p class="text-center text-xs text-slate-500">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="font-semibold text-[#0F3E2C] hover:underline">Masuk</a>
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
</body>
</html>
