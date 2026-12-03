<x-admin-layout title="Dashboard Admin" breadcrumb="Dashboard">
    <div class="space-y-6">
        <!-- Top Heading & Filter Gelombang (Layar 10 Mockup) -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <span>Dashboard Utama</span>
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Sistem Informasi Pendaftaran & Manajemen Magang (SIMAGANG): Backoffice Kejaksaan Negeri Sleman.
                </p>
            </div>

            <!-- Dropdown Filter Periode Gelombang (Layar 10 Mockup) -->
            <form method="POST" action="{{ route('admin.dashboard.filter') }}" class="flex items-center gap-2">
                @csrf
                <div class="flex min-h-11 sm:min-h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 shadow-2xs">
                    <x-ui.icon name="calendar" class="h-4 w-4 text-[#0F3E2C] shrink-0" />
                    <select
                        name="period_id"
                        aria-label="Filter Periode Gelombang"
                        onchange="this.form.submit()"
                        class="bg-transparent rounded border border-transparent px-1 py-0.5 text-xs font-semibold text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1 focus-visible:border-[#0F3E2C] cursor-pointer"
                    >
                        @forelse ($periods as $p)
                            <option value="{{ $p->id }}" @selected($selectedPeriod?->id === $p->id)>
                                {{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}
                            </option>
                        @empty
                            <option value="" disabled selected>Belum ada periode</option>
                        @endforelse
                    </select>
                </div>
            </form>
        </div>

        <!-- Flash & Validation Alerts -->
        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3.5 text-slate-800 shadow-2xs flex items-center gap-3">
                <div class="rounded-full bg-emerald-100 p-1.5 text-[#0F3E2C] shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
                <div class="flex-1 text-xs font-medium text-emerald-950">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50/80 p-3.5 text-rose-950 shadow-2xs flex items-center gap-3">
                <div class="rounded-full bg-rose-100 p-1.5 text-rose-700 shrink-0">
                    <x-ui.icon name="alert-circle" class="h-4 w-4" />
                </div>
                <div class="flex-1 text-xs font-medium">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50/80 p-4 text-rose-950 shadow-2xs">
                <p class="font-semibold text-xs text-rose-800 mb-1">Terjadi kesalahan validasi:</p>
                <ul class="list-disc list-inside text-xs text-rose-800 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Banner Pemberitahuan Pembaruan / Revisi Berkas dari Pemohon -->
        @if (isset($reuploadRegistrations) && $reuploadRegistrations->isNotEmpty())
            <div class="rounded-xl border border-sky-200 bg-sky-50/90 p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700 mt-0.5">
                        <x-ui.icon name="refresh" class="h-4 w-4" />
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-sky-950">Pembaruan Berkas dari Pemohon</span>
                            <x-ui.badge variant="info" class="text-xs px-2 py-0">
                                {{ $reuploadRegistrations->count() }} Revisi Diunggah
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-sky-900 leading-relaxed">
                            Terdapat <strong>{{ $reuploadRegistrations->count() }} pemohon</strong> yang telah mengunggah ulang berkas perbaikan dan siap diperiksa kembali:
                            @foreach ($reuploadRegistrations->take(3) as $reupReg)
                                <a href="{{ route('admin.verifications.show', $reupReg) }}" class="font-semibold underline hover:text-[#0F3E2C]">{{ $reupReg->user?->name ?? $reupReg->registration_number }}</a>{{ ! $loop->last ? ', ' : '' }}
                            @endforeach
                            @if ($reuploadRegistrations->count() > 3)
                                <span>dan {{ $reuploadRegistrations->count() - 3 }} lainnya.</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="shrink-0">
                    <form method="POST" action="{{ route('admin.verifications.filter') }}" class="inline-flex">
                        @csrf
                        <input type="hidden" name="status" value="revisi_diunggah">
                        <x-ui.button type="submit" size="sm" class="bg-sky-700 hover:bg-sky-800 text-white">
                            <span>Periksa Revisi</span>
                            <x-ui.icon name="arrow-right" class="h-3.5 w-3.5 ml-1.5" />
                        </x-ui.button>
                    </form>
                </div>
            </div>
        @endif

        <!-- 4 Bento Cards Ringkasan Kondisi Pendaftaran (Layar 10 Mockup) -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Card 1: Diajukan -->
            <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                    <x-ui.card-title class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Diajukan
                    </x-ui.card-title>
                    <div class="h-9 w-9 rounded-lg bg-amber-50 text-amber-800 flex items-center justify-center shrink-0">
                        <x-ui.icon name="file-text" class="h-4 w-4" />
                    </div>
                </x-ui.card-header>
                <x-ui.card-content>
                    <div class="text-3xl font-extrabold text-slate-900">
                        {{ $stats['diajukan'] }}
                    </div>
                    <p class="mt-1 text-xs text-slate-600 font-medium">
                        Menunggu telaah verifikator
                    </p>
                </x-ui.card-content>
            </x-ui.card>

            <!-- Card 2: Perlu Perbaikan -->
            <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                    <x-ui.card-title class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Perlu Perbaikan
                    </x-ui.card-title>
                    <div class="h-9 w-9 rounded-lg bg-rose-50 text-rose-700 flex items-center justify-center shrink-0">
                        <x-ui.icon name="alert-triangle" class="h-4 w-4" />
                    </div>
                </x-ui.card-header>
                <x-ui.card-content>
                    <div class="text-3xl font-extrabold text-slate-900">
                        {{ $stats['perlu_perbaikan'] }}
                    </div>
                    <p class="mt-1 text-xs text-slate-600 font-medium">
                        Menunggu unggah ulang berkas
                    </p>
                </x-ui.card-content>
            </x-ui.card>

            <!-- Card 3: Terverifikasi -->
            <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                    <x-ui.card-title class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Terverifikasi
                    </x-ui.card-title>
                    <div class="h-9 w-9 rounded-lg bg-emerald-50 text-[#0F3E2C] flex items-center justify-center shrink-0">
                        <x-ui.icon name="file-check" class="h-4 w-4" />
                    </div>
                </x-ui.card-header>
                <x-ui.card-content>
                    <div class="text-3xl font-extrabold text-slate-900">
                        {{ $stats['terverifikasi'] }}
                    </div>
                    <p class="mt-1 text-xs text-slate-600 font-medium">
                        Berkas Diterima: Siap disetujui / penempatan
                    </p>
                </x-ui.card-content>
            </x-ui.card>

            <!-- Card 4: Berlangsung -->
            <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                    <x-ui.card-title class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Berlangsung
                    </x-ui.card-title>
                    <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                        <x-ui.icon name="user-check" class="h-4 w-4" />
                    </div>
                </x-ui.card-header>
                <x-ui.card-content>
                    <div class="text-3xl font-extrabold text-slate-900">
                        {{ $stats['berlangsung'] }}
                    </div>
                    <p class="mt-1 text-xs text-slate-600 font-medium">
                        Aktif bimbingan rotasi
                    </p>
                </x-ui.card-content>
            </x-ui.card>
        </div>

        <!-- Monitoring Kuota Dual-Pool Resmi Kejaksaan (Aturan Bisnis No. 2 & 3) -->
        <div class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                        <x-ui.icon name="users" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Monitoring Kuota Dual-Pool Resmi Kejaksaan</span>
                    </h2>
                    <p class="text-xs text-slate-600">
                        Alokasi kuota baku Kejaksaan Negeri Sleman (25 Kuota Magang Hukum &bull; 25 Kuota Non-Hukum & SMA/SMK).
                    </p>
                </div>
                @if ($targetQuotaPeriod)
                    <x-ui.badge variant="secondary" class="text-xs self-start sm:self-auto shrink-0">
                        {{ $targetQuotaPeriod->name }}
                    </x-ui.badge>
                @else
                    <x-ui.badge variant="outline" class="text-xs self-start sm:self-auto shrink-0">
                        Tidak Ada Periode
                    </x-ui.badge>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Card a: Kuota Magang Hukum -->
                <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                    <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                        <div>
                            <x-ui.card-title class="text-sm font-bold text-slate-900">
                                Kuota Magang Hukum
                            </x-ui.card-title>
                            <x-ui.card-description class="text-xs text-slate-600">
                                Mahasiswa Ilmu Hukum / Syariah (Rotasi Bidang 2 Mingguan)
                            </x-ui.card-description>
                        </div>
                        @if (! $targetQuotaPeriod)
                            <x-ui.badge variant="outline" class="text-xs font-semibold">Tidak Aktif</x-ui.badge>
                        @else
                            <x-ui.badge variant="{{ $dualPool['hukum_remaining'] > 0 ? 'success' : 'destructive' }}" class="text-xs font-semibold">
                                {{ $dualPool['hukum_remaining'] > 0 ? 'Sisa ' . $dualPool['hukum_remaining'] : 'Penuh' }}
                            </x-ui.badge>
                        @endif
                    </x-ui.card-header>
                    <x-ui.card-content class="space-y-3 pt-1">
                        <div class="flex items-baseline justify-between">
                            <span class="text-xs text-slate-600 font-medium">Terisi:</span>
                            <span class="text-2xl font-extrabold text-slate-900 font-mono">
                                {{ $dualPool['hukum_filled'] }} / {{ $dualPool['hukum_capacity'] }}
                            </span>
                        </div>
                        <div class="space-y-1">
                            <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div
                                    class="h-full rounded-full bg-[#0F3E2C] transition-all duration-500"
                                    style="width: 0%"
                                    data-progress-width="{{ $dualPool['hukum_percentage'] }}"
                                ></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-600">
                                <span>{{ $dualPool['hukum_percentage'] }}% terpakai</span>
                                <span>Maksimal: {{ $dualPool['hukum_capacity'] }} orang</span>
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                <!-- Card b: Kuota Non-Hukum & SMA/SMK -->
                <x-ui.card class="border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                    <x-ui.card-header class="flex flex-row items-center justify-between pb-2 space-y-0">
                        <div>
                            <x-ui.card-title class="text-sm font-bold text-slate-900">
                                Kuota Non-Hukum & SMA/SMK
                            </x-ui.card-title>
                            <x-ui.card-description class="text-xs text-slate-600">
                                Gabungan Mahasiswa Non-Hukum & Siswa SMK/SMA
                            </x-ui.card-description>
                        </div>
                        @if (! $targetQuotaPeriod)
                            <x-ui.badge variant="outline" class="text-xs font-semibold">Tidak Aktif</x-ui.badge>
                        @else
                            <x-ui.badge variant="{{ $dualPool['non_hukum_remaining'] > 0 ? 'warning' : 'destructive' }}" class="text-xs font-semibold">
                                {{ $dualPool['non_hukum_remaining'] > 0 ? 'Sisa ' . $dualPool['non_hukum_remaining'] : 'Penuh' }}
                            </x-ui.badge>
                        @endif
                    </x-ui.card-header>
                    <x-ui.card-content class="space-y-3 pt-1">
                        <div class="flex items-baseline justify-between">
                            <span class="text-xs text-slate-600 font-medium">Terisi:</span>
                            <span class="text-2xl font-extrabold text-slate-900 font-mono">
                                {{ $dualPool['non_hukum_filled'] }} / {{ $dualPool['non_hukum_capacity'] }}
                            </span>
                        </div>
                        <div class="space-y-1">
                            <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div
                                    class="h-full rounded-full bg-[#0F3E2C] transition-all duration-500"
                                    style="width: 0%"
                                    data-progress-width="{{ $dualPool['non_hukum_percentage'] }}"
                                ></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-600">
                                <span>{{ $dualPool['non_hukum_percentage'] }}% terpakai</span>
                                <span>Maksimal: {{ $dualPool['non_hukum_capacity'] }} orang</span>
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>
        </div>

        <!-- Middle Bento Grid: Pendaftar per Bidang & Kapasitas Kuota FCFS -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Pendaftar per Bidang (Bar Horizontal Layar 10 Mockup) -->
            <div class="lg:col-span-2 space-y-6">
                <x-ui.card>
                    <x-ui.card-header class="flex flex-row items-center justify-between pb-4">
                        <div>
                            <x-ui.card-title class="text-base font-semibold flex items-center gap-2">
                                <x-ui.icon name="layers" class="h-4 w-4 text-[#0F3E2C]" />
                                <span>Pendaftar per bidang</span>
                            </x-ui.card-title>
                            <x-ui.card-description class="text-slate-600">
                                Sebaran alokasi mahasiswa pada 5 Seksi / Bidang Kejaksaan Negeri Sleman.
                            </x-ui.card-description>
                        </div>
                        <x-ui.badge variant="secondary" class="text-xs">
                            {{ $selectedPeriod ? $selectedPeriod->name : 'Belum Ada Periode' }}
                        </x-ui.badge>
                    </x-ui.card-header>
                    <x-ui.card-content class="space-y-4">
                        @forelse ($departmentStats as $dept)
                            @php
                                $pct = $maxDeptCount > 0 && $dept['count'] > 0
                                    ? min(100, max(8, round(($dept['count'] / $maxDeptCount) * 100)))
                                    : 4;
                            @endphp
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs font-semibold">
                                    <span class="text-slate-800">{{ $dept['name'] }}</span>
                                    <span class="text-slate-900 font-mono">{{ $dept['count'] }}</span>
                                </div>
                                <div class="h-3 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-[#0F3E2C] transition-all duration-500 ease-out"
                                        style="width: 0%"
                                        data-progress-width="{{ $dept['count'] > 0 ? $pct : 0 }}"
                                    ></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-600 italic py-2">
                                Belum ada data sebaran bidang pada periode ini.
                            </p>
                        @endforelse

                        <!-- Sebaran per Kategori Tambahan -->
                        <div class="pt-4 border-t border-slate-100">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wider mb-3">Sebaran per 3 Kategori Pengajuan</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-3 gap-3">
                                @forelse ($categoryStats as $cStat)
                                    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-2.5">
                                        <p class="text-xs font-medium text-slate-600 truncate" title="{{ $cStat['name'] }}">{{ $cStat['name'] }}</p>
                                        <p class="text-lg font-bold text-slate-900 mt-0.5">{{ $cStat['count'] }}</p>
                                    </div>
                                @empty
                                    <p class="col-span-full text-xs text-slate-600 italic">
                                        Belum ada data statistik kategori pengajuan pada periode ini.
                                    </p>
                                @endforelse
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            <!-- Right 1 Col: Kapasitas Kuota FCFS Terisi vs Sisa -->
            <div class="space-y-6">
                <x-ui.card>
                    <x-ui.card-header class="pb-3">
                        <div class="flex items-center justify-between">
                            <x-ui.card-title class="text-sm font-semibold">Monitoring Kuota</x-ui.card-title>
                            @if (! $targetQuotaPeriod)
                                <x-ui.badge variant="outline" class="text-xs">Non-Aktif</x-ui.badge>
                            @else
                                <x-ui.badge variant="{{ $quotaRemaining > 0 ? 'success' : 'destructive' }}" class="text-xs">
                                    {{ $quotaRemaining > 0 ? 'Tersedia' : 'Penuh' }}
                                </x-ui.badge>
                            @endif
                        </div>
                        <x-ui.card-description class="truncate text-slate-600">
                            {{ $targetQuotaPeriod?->name ?? 'Belum ada periode' }}
                        </x-ui.card-description>
                    </x-ui.card-header>
                    <x-ui.card-content class="space-y-4">
                        <!-- Total Kapasitas Ringkasan -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-600">Total Daya Tampung:</span>
                                <span class="font-bold text-slate-900">{{ $quotaCapacity }} Kursi</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-600">Kuota Terisi:</span>
                                <span class="font-semibold text-slate-900">{{ $quotaFilled }} Terisi</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-600">Sisa Kuota:</span>
                                <span class="font-bold text-slate-900">
                                    {{ $quotaRemaining }} Sisa
                                </span>
                            </div>
                            <div class="pt-1">
                                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-[#0F3E2C] transition-all duration-500"
                                        style="width: 0%"
                                        data-progress-width="{{ $quotaPercentage }}"
                                    ></div>
                                </div>
                                <p class="text-xs text-right text-slate-600 mt-1">{{ $quotaPercentage }}% kapasitas terpakai</p>
                            </div>
                        </div>

                        <!-- Per-Kategori breakdown -->
                        <div class="space-y-2.5">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Rincian per Kategori</p>
                            @forelse ($categoryQuotas as $qItem)
                                @php
                                    $itemCap = $qItem->capacity;
                                    $itemFilled = $qItem->filled;
                                    $itemPct = $itemCap > 0 ? min(100, round(($itemFilled / $itemCap) * 100)) : 0;
                                @endphp
                                <div class="space-y-1">
                                    <div class="flex justify-between text-xs font-medium">
                                        <span class="text-slate-700 truncate pr-2">{{ $qItem->category?->name ?? 'Kategori' }}</span>
                                        <span class="text-slate-600 font-mono text-xs shrink-0">{{ $itemFilled }} / {{ $itemCap }}</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-[#0F3E2C] transition-all duration-500"
                                            style="width: 0%"
                                            data-progress-width="{{ $itemPct }}"
                                        ></div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-600 italic">Belum ada kuota yang dikonfigurasi pada periode ini.</p>
                            @endforelse
                        </div>
                    </x-ui.card-content>
                    <x-ui.card-footer class="border-t border-slate-100 pt-3">
                        <x-ui.button variant="outline" size="sm" class="w-full" as="a" href="{{ route('admin.periods.index') }}">
                            Kelola Kuota & Periode
                        </x-ui.button>
                    </x-ui.card-footer>
                </x-ui.card>
            </div>
        </div>

        <!-- Bento Bottom: Pendaftar Terbaru (Layar 10 Mockup) -->
        <x-ui.card>
            <x-ui.card-header class="flex flex-row items-center justify-between pb-3">
                <div>
                    <x-ui.card-title class="text-base font-semibold">Pendaftar terbaru</x-ui.card-title>
                    <x-ui.card-description class="text-slate-600">
                        Daftar 10 berkas pendaftar terbaru pada {{ $selectedPeriod ? $selectedPeriod->name : 'periode ini' }}.
                    </x-ui.card-description>
                </div>
                <x-ui.button variant="ghost" size="sm" as="a" href="{{ route('admin.verifications.index') }}">
                    Lihat Semua
                    <x-ui.icon name="arrow-right" class="h-3.5 w-3.5 ml-1" />
                </x-ui.button>
            </x-ui.card-header>
            <x-ui.card-content class="p-0">
                <div class="overflow-x-auto">
                    <x-ui.table>
                        <x-ui.table-header>
                            <x-ui.table-row>
                                <x-ui.table-head>Pemohon</x-ui.table-head>
                                <x-ui.table-head>Institusi</x-ui.table-head>
                                <x-ui.table-head>Kategori</x-ui.table-head>
                                <x-ui.table-head>Status</x-ui.table-head>
                                <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                            </x-ui.table-row>
                        </x-ui.table-header>
                        <x-ui.table-body>
                            @forelse ($recentRegistrations as $reg)
                                @php
                                    $badgeVariant = match ($reg->status) {
                                        'diajukan' => 'warning',
                                        'perlu_perbaikan' => 'destructive',
                                        'terverifikasi', 'disetujui' => 'success',
                                        'penempatan', 'berlangsung' => 'info',
                                        default => 'outline',
                                    };
                                    $statusLabel = $reg->statusLabel();
                                @endphp
                                <x-ui.table-row>
                                    <x-ui.table-cell>
                                        <div class="font-semibold text-slate-900 text-xs">
                                            {{ $reg->user?->name ?? 'Pemohon' }}
                                        </div>
                                        <div class="text-xs text-slate-600 font-mono">
                                            {{ $reg->registration_number }}
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="text-xs text-slate-800 font-medium">
                                            {{ $reg->applicantProfile?->institution_name ?? '-' }}
                                        </div>
                                        <div class="text-xs text-slate-600">
                                            {{ $reg->applicantProfile?->study_program ?? '-' }}
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <span class="text-xs text-slate-700 font-medium">
                                            {{ $reg->category?->name ?? '-' }}
                                        </span>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-ui.badge variant="{{ $badgeVariant }}">
                                                {{ $statusLabel }}
                                            </x-ui.badge>
                                            @if ($reg->isReuploadSubmission())
                                                <x-ui.badge variant="info" class="text-xs px-1.5 py-0">
                                                    Revisi Diunggah
                                                </x-ui.badge>
                                            @endif
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-right">
                                        <a
                                            href="{{ route('admin.verifications.show', $reg) }}"
                                            class="inline-flex min-h-11 sm:min-h-0 items-center justify-center rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C]"
                                        >
                                            Detail
                                        </a>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @empty
                                <x-ui.table-row>
                                    <x-ui.table-cell colspan="5" class="py-10 text-center text-slate-600">
                                        <div class="flex flex-col items-center justify-center space-y-1.5">
                                            <x-ui.icon name="users" class="h-7 w-7 text-slate-500" />
                                            <p class="text-sm font-medium text-slate-800">Belum ada data pendaftar pada periode ini.</p>
                                            <p class="text-xs text-slate-600 max-w-md">
                                                Pilih periode lain melalui filter gelombang di kanan atas, atau tinjau semua riwayat di menu
                                                <a href="{{ route('admin.registrations.index') }}" class="font-semibold text-[#0F3E2C] underline-offset-2 hover:underline">Pendaftar &amp; Peserta</a>.
                                            </p>
                                        </div>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @endforelse
                        </x-ui.table-body>
                    </x-ui.table>
                </div>
            </x-ui.card-content>
        </x-ui.card>
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-progress-width]').forEach(function (el) {
                const width = Number(el.dataset.progressWidth);
                if (!Number.isNaN(width)) {
                    el.style.width = `${Math.max(0, Math.min(100, width))}%`;
                }
            });
        })();
    </script>
</x-admin-layout>