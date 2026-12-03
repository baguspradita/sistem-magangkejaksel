<x-admin-layout title="Kelola Pendaftar & Peserta Magang" breadcrumb="Pendaftar & Peserta">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="user-check" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Kelola Pendaftar & Peserta Magang</span>
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Kelola data pemohon, berkas pendaftaran, status seleksi, dan status keaktifan peserta magang Kejaksaan Negeri Sleman.
                </p>
            </div>
        </div>

        <!-- Flash Notifications -->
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

        <!-- Summary Bento 4 Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Total Pendaftaran</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $metrics['total_count'] }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">Akun terdaftar &amp; semua pengajuan</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="users" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Pendaftar Proses</p>
                    <p class="text-2xl font-extrabold text-amber-700 mt-1">{{ $metrics['pendaftar_proses_count'] }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">Baru register &amp; proses seleksi</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-text" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Peserta Aktif</p>
                    <p class="text-2xl font-extrabold text-[#0F3E2C] mt-1">{{ $metrics['peserta_aktif_count'] }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">Disetujui & Berlangsung</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-emerald-50 text-[#0F3E2C] flex items-center justify-center shrink-0">
                    <x-ui.icon name="user-check" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Selesai & Ditolak</p>
                    <p class="text-2xl font-extrabold text-slate-700 mt-1">{{ $metrics['selesai_ditolak_count'] }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">Arsip riwayat pendaftaran</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Filter Bar & Navigation Tabs -->
        <x-ui.card class="p-4 sm:p-5">
            <!-- Tabs Navigation -->
            <div class="flex items-center gap-2 overflow-x-auto pb-3 border-b border-slate-200 text-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-600 mr-2 shrink-0">Tampilan:</span>
                @foreach ([
                    'all' => 'Semua Data',
                    'pendaftar' => 'Pendaftar (Tahap Seleksi)',
                    'peserta' => 'Peserta Magang',
                ] as $tabKey => $tabLabel)
                    <form method="POST" action="{{ route('admin.registrations.filter') }}" class="inline-flex shrink-0">
                        @csrf
                        <input type="hidden" name="switch_tab" value="{{ $tabKey }}">
                        <button
                            type="submit"
                            class="min-h-11 sm:min-h-0 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $tab === $tabKey ? 'bg-[#0F3E2C] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}"
                        >
                            {{ $tabLabel }}
                        </button>
                    </form>
                @endforeach
            </div>

            <!-- Filters Form -->
            <form id="registration-filter-form" method="POST" action="{{ route('admin.registrations.filter') }}" class="pt-4 space-y-4">
                @csrf
                <input type="hidden" name="tab" value="{{ $activeFilters['tab'] }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Search Input -->
                    <div>
                        <x-ui.label for="search" class="text-xs">Pencarian</x-ui.label>
                        <x-ui.input
                            id="search"
                            name="search"
                            type="text"
                            maxlength="150"
                            placeholder="No. Reg, nama, email, kampus..."
                            value="{{ $activeFilters['search'] }}"
                            class="mt-1"
                        />
                    </div>

                    <!-- Status Filter -->
                    <div>
                        <x-ui.label for="status" class="text-xs">Status</x-ui.label>
                        <select
                            id="status"
                            name="status"
                            class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $val => $lbl)
                                <option value="{{ $val }}" {{ $activeFilters['status'] === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Category Filter -->
                    <div>
                        <x-ui.label for="category_id" class="text-xs">Kategori Pengajuan</x-ui.label>
                        <select
                            id="category_id"
                            name="category_id"
                            class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) $activeFilters['category_id'] === (string) $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Period Filter -->
                    <div>
                        <x-ui.label for="period_id" class="text-xs">Periode Gelombang</x-ui.label>
                        <select
                            id="period_id"
                            name="period_id"
                            class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">Semua Periode</option>
                            @foreach ($periods as $prd)
                                <option value="{{ $prd->id }}" {{ (string) $activeFilters['period_id'] === (string) $prd->id ? 'selected' : '' }}>
                                    {{ $prd->name }} {{ $prd->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>

            <!-- Action Filter Buttons -->
            <div class="mt-4 flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <form method="POST" action="{{ route('admin.registrations.filter.reset') }}" class="inline-flex">
                    @csrf
                    <x-ui.button type="submit" variant="ghost" size="sm">
                        Reset Filter
                    </x-ui.button>
                </form>
                <x-ui.button type="submit" form="registration-filter-form" variant="default" size="sm">
                    <x-ui.icon name="search" class="h-3.5 w-3.5 mr-1.5" />
                    Terapkan Filter
                </x-ui.button>
            </div>
        </x-ui.card>

        <!-- Registrations Table -->
        <x-ui.card class="overflow-hidden">
            <x-ui.table>
                <x-ui.table-header>
                    <x-ui.table-row>
                        <x-ui.table-head class="w-36">No. Registrasi</x-ui.table-head>
                        <x-ui.table-head>Nama & Kontak</x-ui.table-head>
                        <x-ui.table-head>Instansi & Prodi</x-ui.table-head>
                        <x-ui.table-head>Kategori & Periode</x-ui.table-head>
                        <x-ui.table-head class="text-center w-28">Status</x-ui.table-head>
                        <x-ui.table-head>Pembimbing Aktif</x-ui.table-head>
                        <x-ui.table-head class="w-32 text-right">Aksi</x-ui.table-head>
                    </x-ui.table-row>
                </x-ui.table-header>
                <x-ui.table-body>
                    @forelse ($registrations as $entry)
                        @if ($entry->type === 'account' && $entry->user)
                            @php
                                $accountUser = $entry->user;
                                $profile = $accountUser->applicantProfile;
                            @endphp
                            <x-ui.table-row class="hover:bg-slate-50/70 transition-colors">
                                <x-ui.table-cell>
                                    <span class="inline-flex items-center rounded bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 border border-amber-200">
                                        Belum Mengajukan
                                    </span>
                                    <p class="text-xs text-slate-600 mt-1">
                                        Daftar: {{ $accountUser->created_at?->format('d M Y') ?? '-' }}
                                    </p>
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    <p class="font-semibold text-slate-900">{{ $accountUser->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-600">{{ $accountUser->email ?? '-' }}</p>
                                    @if ($accountUser->phone_number)
                                        <p class="text-xs text-slate-600">{{ $accountUser->phone_number }}</p>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    <p class="font-medium text-slate-700">
                                        {{ $profile?->institution_name ?: 'Belum memilih instansi' }}
                                    </p>
                                    <p class="text-xs text-slate-600">
                                        {{ $profile?->address ? \Illuminate\Support\Str::limit($profile->address, 42) : '-' }}
                                    </p>
                                    <span class="inline-block mt-1 text-xs font-medium px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">
                                        Akun Pemohon
                                    </span>
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    <p class="font-medium text-slate-600">Belum memilih layanan</p>
                                    <p class="text-xs text-slate-600">-</p>
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-center">
                                    <x-ui.badge variant="warning" class="text-xs">
                                        {{ $statusLabels['belum_mengajukan'] ?? 'Belum Mengajukan' }}
                                    </x-ui.badge>
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    <span class="text-xs text-slate-600">-</span>
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <x-ui.button
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            title="Lihat Profil Akun Pemohon"
                                            data-name="{{ $accountUser->name ?? '-' }}"
                                            data-email="{{ $accountUser->email ?? '-' }}"
                                            data-phone="{{ $accountUser->phone_number ?? '-' }}"
                                            data-birth-place="{{ $profile?->birth_place ?? '-' }}"
                                            data-birth-date="{{ $profile?->birth_date?->format('d M Y') ?? '-' }}"
                                            data-gender="{{ $profile?->gender ?? '-' }}"
                                            data-address="{{ $profile?->address ?? '-' }}"
                                            data-registered-at="{{ $accountUser->created_at?->format('d M Y H:i') ?? '-' }}"
                                            onclick="openAccountDetailModal(this)"
                                        >
                                            Profil
                                        </x-ui.button>
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @elseif ($entry->registration)
                            @php
                                $reg = $entry->registration;
                                $profile = $reg->applicantProfile ?? $reg->user?->applicantProfile;
                                $activeRot = $reg->activeRotation;
                                $statusVariant = match ($reg->status) {
                                    'diajukan' => 'info',
                                    'perlu_perbaikan' => 'warning',
                                    'terverifikasi' => 'info',
                                    'disetujui' => 'default',
                                    'penempatan' => 'default',
                                    'berlangsung' => 'success',
                                    'selesai' => 'secondary',
                                    'ditolak' => 'destructive',
                                    default => 'secondary',
                                };
                                $statusLabel = $statusLabels[$reg->status] ?? $reg->status;
                            @endphp
                            <x-ui.table-row class="hover:bg-slate-50/70 transition-colors">
                                <x-ui.table-cell>
                                    <a href="{{ route('admin.registrations.show', $reg) }}" class="font-bold text-[#0F3E2C] hover:underline">
                                        {{ $reg->registration_number }}
                                    </a>
                                    <p class="text-xs text-slate-600 mt-0.5">
                                        {{ $reg->submitted_at ? $reg->submitted_at->format('d M Y') : $reg->created_at->format('d M Y') }}
                                    </p>
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    <p class="font-semibold text-slate-900">{{ $reg->user?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-600">{{ $reg->user?->email ?? '-' }}</p>
                                    @if ($reg->user?->phone_number)
                                        <p class="text-xs text-slate-600">{{ $reg->user->phone_number }}</p>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    <p class="font-medium text-slate-800">
                                        {{ $profile?->institution_name ?? ($reg->practiceDetail?->asal_instansi ?? ($reg->activityDetail?->asal_instansi ?? '-')) }}
                                    </p>
                                    <p class="text-xs text-slate-600">
                                        {{ $profile?->study_program ?? '-' }}
                                        @if ($profile?->nim_nisn && $profile->nim_nisn !== '-')
                                            @php
                                                $identityNumberLabel = match ($profile->applicant_type) {
                                                    'siswa_smk' => 'NISN:',
                                                    'mahasiswa' => 'NIM:',
                                                    default => 'No. Identitas:',
                                                };
                                            @endphp
                                            • {{ $identityNumberLabel }} {{ $profile->nim_nisn }}
                                        @endif
                                    </p>
                                    @if ($profile?->applicant_type)
                                        <span class="inline-block mt-1 text-xs font-medium px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">
                                            {{ match ($profile->applicant_type) {
                                                'siswa_smk' => 'Siswa SMK',
                                                'mahasiswa' => 'Mahasiswa',
                                                default => 'Umum',
                                            } }}
                                        </span>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    <p class="font-semibold text-slate-800">{{ $reg->category?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-600">{{ $reg->period?->name ?? '-' }}</p>
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-center">
                                    <x-ui.badge variant="{{ $statusVariant }}" class="capitalize text-xs">
                                        {{ $statusLabel }}
                                    </x-ui.badge>
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    @if ($activeRot && $activeRot->jaksa)
                                        <div>
                                            <p class="text-xs font-semibold text-slate-800">{{ $activeRot->jaksa->name }}</p>
                                            <p class="text-xs text-slate-600">{{ $activeRot->departmentLabel() ?? $activeRot->department ?? 'Jaksa Pembimbing' }}</p>
                                        </div>
                                    @elseif ($activeRot)
                                        <div>
                                            <p class="text-xs font-semibold text-slate-700">Tanpa Jaksa Pembimbing</p>
                                            <p class="text-xs text-slate-600">{{ $activeRot->departmentLabel() ?? ($activeRot->department ?? 'Penempatan Bidang / Subbagian') }}</p>
                                        </div>
                                    @elseif ($reg->category?->isPractice() && in_array($reg->status, ['disetujui', 'penempatan', 'berlangsung']))
                                        <span class="text-xs text-amber-700 font-medium">Belum Ditempatkan</span>
                                    @else
                                        <span class="text-xs text-slate-600">-</span>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <x-ui.button as="a" href="{{ route('admin.registrations.show', $reg) }}" variant="outline" size="xs" title="Lihat Detail">
                                            Detail
                                        </x-ui.button>
                                        <x-ui.button
                                            as="a"
                                            href="{{ route('admin.registrations.edit', $reg) }}"
                                            variant="ghost"
                                            size="xs"
                                            title="Edit Data"
                                            aria-label="Edit {{ $reg->user?->name ?? $reg->registration_number }}"
                                            class="min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 sm:px-2 inline-flex items-center justify-center"
                                        >
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5 text-slate-600" />
                                        </x-ui.button>
                                        <button
                                            type="button"
                                            class="min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 inline-flex items-center justify-center rounded-md text-slate-600 hover:text-rose-600 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 transition-colors cursor-pointer"
                                            title="Hapus Pendaftaran"
                                            aria-label="Hapus {{ $reg->user?->name ?? $reg->registration_number }}"
                                            data-confirm-target="#delete-reg-{{ $reg->id }}"
                                            data-confirm-title="Hapus Pendaftaran {{ $reg->registration_number }}?"
                                            data-confirm-message="Apakah Anda yakin ingin menghapus data pendaftaran {{ $reg->user?->name }}? Tindakan ini tidak dapat dibatalkan."
                                            data-confirm-text="Ya, Hapus Data"
                                            data-confirm-cancel-text="Batal"
                                            data-confirm-variant="destructive"
                                            onclick="confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, cancelText: this.dataset.confirmCancelText, variant: this.dataset.confirmVariant })"
                                        >
                                            <x-ui.icon name="trash" class="h-4 w-4" />
                                        </button>
                                        <form id="delete-reg-{{ $reg->id }}" action="{{ route('admin.registrations.destroy', $reg) }}" method="POST" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @endif
                    @empty
                        <x-ui.table-row>
                            <x-ui.table-cell colspan="7" class="text-center py-8 text-slate-600">
                                <x-ui.icon name="users" class="h-8 w-8 mx-auto text-slate-500 mb-2" />
                                <p class="text-sm font-medium text-slate-800">Tidak ada data pendaftar atau peserta yang sesuai dengan filter.</p>
                                <p class="text-xs text-slate-600 mt-1">Coba sesuaikan kata kunci pencarian atau tab tampilan Anda.</p>
                            </x-ui.table-cell>
                        </x-ui.table-row>
                    @endforelse
                </x-ui.table-body>
            </x-ui.table>

            @if ($registrations->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">
                    {{ $registrations->links() }}
                </div>
            @endif
        </x-ui.card>

        <!-- Modal Detail Akun Pemohon Belum Mengajukan Layanan -->
        <x-ui.dialog
            id="applicantAccountModal"
            title="Profil Akun Pemohon"
            description="Pemohon telah mendaftar akun melalui halaman register, namun belum mengirim pengajuan layanan."
        >
            <div class="space-y-3 text-sm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-lg border border-slate-200 bg-slate-50/70 p-3.5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Nama Lengkap</p>
                        <p id="acc-modal-name" class="font-semibold text-slate-900 mt-0.5">-</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Tanggal Register</p>
                        <p id="acc-modal-registered-at" class="font-medium text-slate-800 mt-0.5">-</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Email</p>
                        <p id="acc-modal-email" class="text-slate-700 mt-0.5 break-all">-</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">WhatsApp / Telepon</p>
                        <p id="acc-modal-phone" class="text-slate-700 mt-0.5">-</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Tempat, Tanggal Lahir</p>
                        <p id="acc-modal-ttl" class="text-slate-700 mt-0.5">-</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Jenis Kelamin</p>
                        <p id="acc-modal-gender" class="text-slate-700 mt-0.5">-</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Alamat</p>
                        <p id="acc-modal-address" class="text-slate-700 mt-0.5">-</p>
                    </div>
                </div>
            </div>
            <div class="mt-5 flex justify-end border-t border-slate-100 pt-4">
                <x-ui.button type="button" variant="outline" size="sm" onclick="closeDialog('applicantAccountModal')">
                    Tutup
                </x-ui.button>
            </div>
        </x-ui.dialog>
    </div>

    <script>
        function openAccountDetailModal(button) {
            const d = button.dataset;
            document.getElementById('acc-modal-name').textContent = d.name || '-';
            document.getElementById('acc-modal-registered-at').textContent = d.registeredAt || '-';
            document.getElementById('acc-modal-email').textContent = d.email || '-';
            document.getElementById('acc-modal-phone').textContent = d.phone || '-';
            const place = d.birthPlace || '-';
            const date = d.birthDate || '-';
            document.getElementById('acc-modal-ttl').textContent = (place === '-' && date === '-') ? '-' : `${place}, ${date}`;
            document.getElementById('acc-modal-gender').textContent = d.gender || '-';
            document.getElementById('acc-modal-address').textContent = d.address || '-';
            openDialog('applicantAccountModal');
        }
    </script>
</x-admin-layout>