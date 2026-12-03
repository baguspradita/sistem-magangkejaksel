<x-admin-layout title="Pengguna dan Role" breadcrumb="Pengguna Staf">
    <div class="space-y-6">
        <!-- Top Heading -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <span>Pengguna dan Role</span>
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Kelola akun Super Admin dan Admin internal Kejaksaan Negeri Sleman terpisah dari pendaftar umum.
                </p>
            </div>
        </div>

        @if (session('temp_password'))
            @php $temp = session('temp_password'); @endphp
            <div class="rounded-lg border border-amber-200 bg-amber-50/80 p-4 text-amber-950 shadow-2xs space-y-2">
                <div class="flex items-center gap-2 text-xs font-semibold">
                    <x-ui.icon name="alert-triangle" class="h-4 w-4 text-amber-600 shrink-0" />
                    <span>Password sementara untuk {{ $temp['name'] }} (hanya ditampilkan sekali)</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <code id="temp-password-value" class="rounded-md border border-amber-300 bg-white px-3 py-1.5 font-mono text-sm font-semibold text-slate-900 select-all break-all">{{ $temp['password'] }}</code>
                    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('temp-password-value').textContent.trim()); this.textContent = 'Tersalin';" class="rounded-md border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100 cursor-pointer">Salin</button>
                </div>
                <p class="text-xs text-amber-900/90">Sampaikan kepada staf secara aman. Staf wajib menggantinya saat login pertama. Password ini tidak dapat dilihat lagi setelah halaman ditutup.</p>
            </div>
        @endif

        @if (session('success'))
            <div class="rounded-lg border border-slate-200 bg-white p-3.5 text-slate-800 shadow-2xs flex items-center gap-3">
                <div class="rounded-full bg-slate-100 p-1.5 text-[#0F3E2C] shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
                <div class="flex-1 text-xs font-medium">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-slate-200 bg-white p-3.5 text-slate-800 shadow-2xs flex items-center gap-3">
                <div class="rounded-full bg-slate-100 p-1.5 text-rose-600 shrink-0">
                    <x-ui.icon name="alert-circle" class="h-4 w-4" />
                </div>
                <div class="flex-1 text-xs font-medium">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-slate-200 bg-white p-4 text-slate-800 shadow-2xs">
                <div class="flex items-center gap-2 font-semibold text-xs text-rose-700">
                    <x-ui.icon name="alert-triangle" class="h-4 w-4" />
                    <span>Terdapat kesalahan pengisian data staf:</span>
                </div>
                <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-slate-600">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Summary KPI Row -->
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                    <x-ui.card-title class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Staf</x-ui.card-title>
                    <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                        <x-ui.icon name="shield" class="h-4 w-4" />
                    </div>
                </x-ui.card-header>
                <x-ui.card-content>
                    <div class="text-2xl font-extrabold text-slate-900">{{ $metrics['total_staff'] }}</div>
                    <div class="text-xs text-slate-600 mt-0.5">{{ $metrics['total_super_admin'] }} Super Admin &middot; {{ $metrics['total_admin'] }} Admin</div>
                </x-ui.card-content>
            </x-ui.card>

            <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                    <x-ui.card-title class="text-xs font-semibold uppercase tracking-wider text-slate-500">Admin Aktif</x-ui.card-title>
                    <div class="h-9 w-9 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-ui.icon name="check-circle" class="h-4 w-4" />
                    </div>
                </x-ui.card-header>
                <x-ui.card-content>
                    <div class="text-2xl font-extrabold text-slate-900">{{ $metrics['total_active'] }}</div>
                    <div class="text-xs text-slate-600 mt-0.5">Dapat login ke sistem</div>
                </x-ui.card-content>
            </x-ui.card>

            <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                    <x-ui.card-title class="text-xs font-semibold uppercase tracking-wider text-slate-500">Non-Aktif</x-ui.card-title>
                    <div class="h-9 w-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <x-ui.icon name="x-circle" class="h-4 w-4" />
                    </div>
                </x-ui.card-header>
                <x-ui.card-content>
                    <div class="text-2xl font-extrabold text-slate-900">{{ $metrics['total_inactive'] }}</div>
                    <div class="text-xs text-slate-600 mt-0.5">Akses dinonaktifkan</div>
                </x-ui.card-content>
            </x-ui.card>

            <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                    <x-ui.card-title class="text-xs font-semibold uppercase tracking-wider text-slate-500">Wajib Ganti Password</x-ui.card-title>
                    <div class="h-9 w-9 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                        <x-ui.icon name="key" class="h-4 w-4" />
                    </div>
                </x-ui.card-header>
                <x-ui.card-content>
                    <div class="text-2xl font-extrabold text-slate-900">{{ $metrics['must_change_password_count'] }}</div>
                    <div class="text-xs text-slate-600 mt-0.5">Saat login berikutnya</div>
                </x-ui.card-content>
            </x-ui.card>
        </div>

        <!-- Bento Grid: Form Tambah (Kiri/Atas) & Daftar Pengguna (Kanan/Bawah) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Tambah Pengguna Staf (Mockup Layar 16) -->
            <x-ui.card class="lg:col-span-1">
                <x-ui.card-header>
                    <x-ui.card-title class="text-base font-semibold flex items-center gap-2">
                        <x-ui.icon name="plus" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Tambah Pengguna Staf</span>
                    </x-ui.card-title>
                    <x-ui.card-description>Buat akun baru untuk staf internal Kejaksaan.</x-ui.card-description>
                </x-ui.card-header>
                <x-ui.card-content>
                    <form action="{{ route('admin.staff.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="space-y-1.5">
                            <x-ui.label for="name" :required="true">Nama Lengkap</x-ui.label>
                            <x-ui.input
                                id="name"
                                name="name"
                                value="{{ old('name') }}"
                                placeholder="misal: Budi Santoso, S.H."
                                maxlength="255"
                                required
                            />
                        </div>

                        <div class="space-y-1.5">
                            <x-ui.label for="email" :required="true">Email Dinas</x-ui.label>
                            <x-ui.input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="staf@kejaksaan.go.id"
                                maxlength="255"
                                required
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <x-ui.label for="role" :required="true">Role Hak Akses</x-ui.label>
                                <x-ui.select id="role" name="role" required>
                                    <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected(old('role', \App\Models\User::ROLE_ADMIN) === \App\Models\User::ROLE_ADMIN)>Admin (admin)</option>
                                    <option value="{{ \App\Models\User::ROLE_SUPER_ADMIN }}" @selected(old('role') === \App\Models\User::ROLE_SUPER_ADMIN)>Super Admin (super_admin)</option>
                                </x-ui.select>
                            </div>

                            <div class="space-y-1.5">
                                <x-ui.label for="is_active">Status Akun</x-ui.label>
                                <x-ui.select id="is_active" name="is_active">
                                    <option value="1" @selected(old('is_active', '1') == '1')>Aktif</option>
                                    <option value="0" @selected(old('is_active') == '0')>Nonaktif</option>
                                </x-ui.select>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <x-ui.label for="phone_number">No. Handphone / WhatsApp</x-ui.label>
                            <x-ui.input
                                type="tel"
                                id="phone_number"
                                name="phone_number"
                                inputmode="tel"
                                data-input-guard="phone"
                                maxlength="15"
                                pattern="^(\+62|62|0)8[0-9]{7,12}$"
                                value="{{ old('phone_number') }}"
                                placeholder="08xxxxxxxxxx"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <x-ui.label for="password" :required="true">Password Awal</x-ui.label>
                            <x-ui.input
                                type="password"
                                id="password"
                                name="password"
                                minlength="8"
                                maxlength="255"
                                placeholder="Minimal 8 karakter..."
                                required
                            />
                            <p class="text-xs text-amber-700 font-medium flex items-center gap-1">
                                <x-ui.icon name="info" class="h-3 w-3 inline shrink-0" />
                                Wajib diganti saat login pertama kali.
                            </p>
                        </div>

                        <div class="pt-2">
                            <x-ui.button type="submit" variant="default" size="default" class="w-full">
                                <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                                Simpan Pengguna
                            </x-ui.button>
                        </div>
                    </form>
                </x-ui.card-content>
            </x-ui.card>

            <!-- Daftar Pengguna Staf (Mockup Layar 16) -->
            <x-ui.card class="lg:col-span-2">
                <x-ui.card-header class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-3 gap-3">
                    <div>
                        <x-ui.card-title class="text-base font-semibold">Daftar Pengguna Staf</x-ui.card-title>
                        <x-ui.card-description>Akun internal dengan hak operasional backoffice.</x-ui.card-description>
                    </div>
                </x-ui.card-header>
                <x-ui.card-content class="p-0">
                    <div class="overflow-x-auto">
                        <x-ui.table>
                            <x-ui.table-header>
                                <x-ui.table-row>
                                    <x-ui.table-head>Pengguna</x-ui.table-head>
                                    <x-ui.table-head>Role Akses</x-ui.table-head>
                                    <x-ui.table-head>Status</x-ui.table-head>
                                    <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                                </x-ui.table-row>
                            </x-ui.table-header>
                            <x-ui.table-body>
                                @forelse ($staffUsers as $user)
                                    <x-ui.table-row>
                                        <x-ui.table-cell>
                                            <div class="flex items-center gap-3">
                                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-slate-700 text-xs font-bold">
                                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                                </div>
                                                <div>
                                                    <div class="font-semibold text-slate-900 text-xs">
                                                        {{ $user->name }}
                                                        @if (auth()->id() === $user->id)
                                                            <span class="ml-1 text-xs text-emerald-700 font-normal">(Anda)</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-xs text-slate-600">{{ $user->email }}</div>
                                                    @if ($user->phone_number)
                                                        <div class="text-xs text-slate-600">{{ $user->phone_number }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </x-ui.table-cell>
                                        <x-ui.table-cell>
                                            @if ($user->isSuperAdmin())
                                                <x-ui.badge variant="default" class="text-xs">Super Admin</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="secondary" class="text-xs">Admin</x-ui.badge>
                                            @endif

                                            @if (auth()->id() !== $user->id)
                                                <form
                                                    action="{{ route('admin.staff.update-role', $user) }}"
                                                    method="POST"
                                                    class="mt-1.5 flex items-center gap-1.5"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <select
                                                        name="role"
                                                        aria-label="Ubah role {{ $user->name }}"
                                                        class="h-8 rounded-md border border-slate-200 bg-white px-2 text-xs text-slate-700 focus:border-slate-500 focus:outline-none cursor-pointer"
                                                    >
                                                        <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected($user->role === \App\Models\User::ROLE_ADMIN)>Admin</option>
                                                        <option value="{{ \App\Models\User::ROLE_SUPER_ADMIN }}" @selected($user->role === \App\Models\User::ROLE_SUPER_ADMIN)>Super Admin</option>
                                                    </select>
                                                    <button
                                                        type="submit"
                                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer"
                                                    >
                                                        Simpan
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($user->must_change_password)
                                                <div class="mt-1">
                                                    <span class="inline-flex items-center text-xs font-medium text-amber-700">
                                                        &bull; Wajib ganti sandi
                                                    </span>
                                                </div>
                                            @endif
                                        </x-ui.table-cell>
                                        <x-ui.table-cell>
                                            @if ($user->is_active)
                                                <x-ui.badge variant="success" class="text-xs">Aktif</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="destructive" class="text-xs">Nonaktif</x-ui.badge>
                                            @endif
                                        </x-ui.table-cell>
                                        <x-ui.table-cell class="text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                @if (auth()->id() !== $user->id)
                                                    <!-- Reset Password Form -->
                                                    <form
                                                        id="reset-pass-{{ $user->id }}"
                                                        action="{{ route('admin.staff.reset-password', $user) }}"
                                                        method="POST"
                                                    >
                                                        @csrf
                                                        <button
                                                            type="button"
                                                            data-confirm-target="#reset-pass-{{ $user->id }}"
                                                            data-confirm-title="Reset Password Staf"
                                                            data-confirm-message="Reset password akun staf {{ $user->name }} ke password sementara acak?"
                                                            data-confirm-text="Ya, Reset Password"
                                                            data-confirm-variant="warning"
                                                            onclick="confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, variant: this.dataset.confirmVariant })"
                                                            title="Reset Password Default"
                                                            class="inline-flex min-h-11 sm:min-h-8 items-center gap-1 rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                                        >
                                                            <x-ui.icon name="refresh" class="h-3 w-3 text-amber-700" />
                                                            Reset
                                                        </button>
                                                    </form>

                                                    <!-- Toggle Aktif / Nonaktif Form -->
                                                    <form
                                                        id="toggle-user-{{ $user->id }}"
                                                        action="{{ route('admin.staff.toggle-status', $user) }}"
                                                        method="POST"
                                                    >
                                                        @csrf
                                                        <button
                                                            type="button"
                                                            data-confirm-target="#toggle-user-{{ $user->id }}"
                                                            data-confirm-title="Ubah Status Akun"
                                                            data-confirm-message="Ubah status aktif akun staf {{ $user->name }}?"
                                                            data-confirm-text="Ya, Ubah Status"
                                                            data-confirm-variant="primary"
                                                            onclick="window.confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, variant: this.dataset.confirmVariant })"
                                                            aria-label="{{ $user->is_active ? 'Nonaktifkan akun ' . $user->name : 'Aktifkan akun ' . $user->name }}"
                                                            title="{{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                                            class="inline-flex min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 items-center justify-center rounded-md border border-slate-200 bg-white p-1 text-slate-700 hover:bg-slate-50 cursor-pointer"
                                                        >
                                                            @if ($user->is_active)
                                                                <x-ui.icon name="toggle-right" class="h-4 w-4 text-emerald-700" />
                                                            @else
                                                                <x-ui.icon name="toggle-left" class="h-4 w-4 text-slate-600" />
                                                            @endif
                                                        </button>
                                                    </form>

                                                    <!-- Hapus Akun Staf Resign (Soft Delete) -->
                                                    <form
                                                        id="delete-user-{{ $user->id }}"
                                                        action="{{ route('admin.staff.destroy', $user) }}"
                                                        method="POST"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="button"
                                                            data-confirm-target="#delete-user-{{ $user->id }}"
                                                            data-confirm-title="Hapus Akun Staf"
                                                            data-confirm-message="Hapus akun staf {{ $user->name }} dari akses sistem? Akun akan dinonaktifkan dan tidak bisa login lagi, namun seluruh riwayat aktivitas verifikasi, penempatan, dan pengajuan tetap tersimpan aman."
                                                            data-confirm-text="Ya, Hapus Akun"
                                                            data-confirm-variant="destructive"
                                                            onclick="window.confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, variant: this.dataset.confirmVariant })"
                                                            title="Hapus Akun Staf Resign"
                                                            class="inline-flex min-h-11 sm:min-h-8 items-center gap-1 rounded-md border border-rose-200 bg-white px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer"
                                                        >
                                                            <x-ui.icon name="trash" class="h-3 w-3 text-rose-600" />
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </x-ui.table-cell>
                                    </x-ui.table-row>
                                @empty
                                    <x-ui.table-row>
                                        <x-ui.table-cell colspan="4" class="text-center py-8 text-slate-500">
                                            Tidak ada staf yang ditemukan.
                                        </x-ui.table-cell>
                                    </x-ui.table-row>
                                @endforelse
                            </x-ui.table-body>
                        </x-ui.table>
                    </div>
                </x-ui.card-content>
                @if ($staffUsers->hasPages())
                    <x-ui.card-footer class="border-t border-slate-100 py-3">
                        {{ $staffUsers->links() }}
                    </x-ui.card-footer>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-admin-layout>