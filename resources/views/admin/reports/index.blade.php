<x-admin-layout title="Laporan & Ekspor Data" breadcrumb="Laporan">
    <div class="space-y-6">
        <!-- Top Heading -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Laporan & Rekapitulasi Data
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Rekapitulasi data pendaftar dan peserta magang terpadu untuk keperluan pelaporan instansi dan evaluasi internal.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.reports.print') }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 sm:min-h-9 items-center justify-center rounded-lg bg-[#0F3E2C] px-3 py-2 text-xs font-semibold text-white shadow-xs hover:bg-[#0F3E2C]/90 transition-colors"
                >
                    <x-ui.icon name="eye" class="h-3.5 w-3.5 mr-1.5" />
                    Cetak Dokumen PDF
                </a>
            </div>
        </div>

        <!-- Flash & Validation Notifications -->
        @if (session('error'))
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50/70 p-3.5 text-rose-800 shadow-2xs flex items-center gap-3">
                <div class="rounded-full bg-rose-100 p-1.5 text-rose-700 shrink-0">
                    <x-ui.icon name="alert-circle" class="h-4 w-4" />
                </div>
                <div class="flex-1 text-xs font-medium">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50/70 p-4 text-rose-800 shadow-2xs">
                <div class="flex items-start gap-3">
                    <x-ui.icon name="alert-circle" class="h-4 w-4 text-rose-700 mt-0.5 shrink-0" />
                    <div class="space-y-1 text-xs">
                        <p class="font-semibold">Terdapat kesalahan pada filter laporan:</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- Filter Card -->
        <x-ui.card>
            <x-ui.card-header class="pb-3 border-b border-slate-100">
                <div class="flex items-center justify-between gap-3">
                    <x-ui.card-title class="text-sm font-semibold flex items-center gap-2">
                        <x-ui.icon name="filter" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Filter Rekapitulasi Data</span>
                    </x-ui.card-title>
                </div>
            </x-ui.card-header>
            <x-ui.card-content class="pt-4">
                <form id="report-filter-form" action="{{ route('admin.reports.filter') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- 1. Periode Gelombang -->
                        <div class="space-y-1.5">
                            <x-ui.label for="period_id">Periode Gelombang</x-ui.label>
                            <x-ui.select id="period_id" name="period_id">
                                <option value="all">Semua Periode</option>
                                @foreach ($periods as $period)
                                    <option value="{{ $period->id }}" @selected((string) $activeFilters['period_id'] === (string) $period->id)>
                                        {{ $period->name }} {{ $period->is_active ? '(Aktif)' : '' }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </div>

                        <!-- 2. Kategori Pengajuan -->
                        <div class="space-y-1.5">
                            <x-ui.label for="category_id">Kategori Pengajuan</x-ui.label>
                            <x-ui.select id="category_id" name="category_id">
                                <option value="all">Semua Kategori</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected((string) $activeFilters['category_id'] === (string) $cat->id)>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </div>

                        <!-- 3. Bidang Kejaksaan -->
                        <div class="space-y-1.5">
                            <x-ui.label for="bidang">Bidang Kejaksaan</x-ui.label>
                            <x-ui.select id="bidang" name="bidang">
                                <option value="all">Semua Bidang</option>
                                @foreach ($departments as $deptKey => $deptLabel)
                                    <option value="{{ $deptKey }}" @selected($activeFilters['bidang'] === (string) $deptKey)>
                                        {{ $deptLabel }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </div>

                        <!-- 4. Status Pendaftaran -->
                        <div class="space-y-1.5">
                            <x-ui.label for="status">Status Pendaftaran</x-ui.label>
                            <x-ui.select id="status" name="status">
                                <option value="all">Semua Status</option>
                                @foreach (\Illuminate\Support\Arr::except(\App\Models\Registration::STATUS_LABELS, ['draft']) as $statusKey => $statusLabel)
                                    <option value="{{ $statusKey }}" @selected($activeFilters['status'] === $statusKey)>{{ $statusLabel }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                    </div>
                </form>

                <div class="mt-4 flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <form method="POST" action="{{ route('admin.reports.filter.reset') }}" class="inline-flex">
                        @csrf
                        <x-ui.button type="submit" variant="ghost" size="sm">
                            Reset Filter
                        </x-ui.button>
                    </form>
                    <x-ui.button type="submit" form="report-filter-form" variant="default" size="sm">
                        <x-ui.icon name="eye" class="h-3.5 w-3.5 mr-1.5" />
                        Tampilkan Pratinjau
                    </x-ui.button>
                </div>
            </x-ui.card-content>
        </x-ui.card>

        <!-- KPI Ringkasan Metrik Terfilter -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-lg border border-slate-200/90 hover:border-slate-300 bg-white p-3.5 shadow-2xs transition-colors">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Ditemukan</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summaryStats['total'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200/90 hover:border-slate-300 bg-white p-3.5 shadow-2xs transition-colors">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Diajukan</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summaryStats['diajukan'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200/90 hover:border-slate-300 bg-white p-3.5 shadow-2xs transition-colors">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Perlu Perbaikan</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summaryStats['perbaikan'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200/90 hover:border-slate-300 bg-white p-3.5 shadow-2xs transition-colors">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Terverifikasi</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summaryStats['terverifikasi'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200/90 hover:border-slate-300 bg-white p-3.5 shadow-2xs transition-colors">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Berlangsung</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summaryStats['berlangsung'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200/90 hover:border-slate-300 bg-white p-3.5 shadow-2xs transition-colors">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Selesai</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summaryStats['selesai'] }}</p>
            </div>
        </div>

        <!-- Tabel Pratinjau (Layar 15 Mockup) -->
        <x-ui.card>
            <x-ui.card-header class="flex flex-row items-center justify-between pb-3">
                <div>
                    <x-ui.card-title class="text-base font-semibold">Pratinjau Data Laporan</x-ui.card-title>
                    <x-ui.card-description>
                        Menampilkan {{ $registrations->firstItem() ?? 0 }} - {{ $registrations->lastItem() ?? 0 }} dari total {{ $registrations->total() }} pendaftar terfilter.
                    </x-ui.card-description>
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.badge variant="outline" class="font-normal text-xs">
                        Halaman {{ $registrations->currentPage() }} dari {{ $registrations->lastPage() ?: 1 }}
                    </x-ui.badge>
                </div>
            </x-ui.card-header>
            <x-ui.card-content class="p-0">
                <div class="overflow-x-auto">
                    <x-ui.table>
                        <x-ui.table-header>
                            <x-ui.table-row>
                                <x-ui.table-head class="w-12 text-center">#</x-ui.table-head>
                                <x-ui.table-head>No. Registrasi & Pemohon</x-ui.table-head>
                                <x-ui.table-head>Institusi & Program Studi</x-ui.table-head>
                                <x-ui.table-head>Kategori</x-ui.table-head>
                                <x-ui.table-head>Pembimbing & Bidang</x-ui.table-head>
                                <x-ui.table-head>Status</x-ui.table-head>
                                <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                            </x-ui.table-row>
                        </x-ui.table-header>
                        <x-ui.table-body>
                            @forelse ($registrations as $index => $reg)
                                @php
                                    $activeRot = \App\Http\Controllers\Admin\ReportController::resolveDisplayRotation($reg);
                                    $mentor = $activeRot?->jaksa;
                                    $badgeVariant = match ($reg->status) {
                                        'diajukan' => 'warning',
                                        'perlu_perbaikan' => 'destructive',
                                        'terverifikasi', 'disetujui' => 'success',
                                        'penempatan', 'berlangsung' => 'info',
                                        'selesai' => 'secondary',
                                        default => 'outline',
                                    };
                                @endphp
                                <x-ui.table-row>
                                    <x-ui.table-cell class="text-center text-xs text-slate-600">
                                        {{ ($registrations->currentPage() - 1) * $registrations->perPage() + $loop->iteration }}
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="font-semibold text-slate-900 text-xs">
                                            {{ $reg->user?->name ?? 'Pemohon' }}
                                        </div>
                                        <div class="text-xs text-slate-600 font-mono">
                                            {{ $reg->registration_number }}
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="text-xs font-medium text-slate-900">
                                            {{ $reg->applicantProfile?->institution_name ?? '-' }}
                                        </div>
                                        <div class="text-xs text-slate-600">
                                            {{ $reg->applicantProfile?->study_program ?? '-' }}
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <span class="inline-flex items-center text-xs text-slate-700 font-medium">
                                            {{ $reg->category?->name ?? '-' }}
                                        </span>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        @if ($mentor)
                                            <div class="text-xs font-medium text-slate-900">{{ $mentor->name }}</div>
                                            <div class="text-xs text-slate-600 font-medium">{{ $activeRot?->departmentLabel() ?? $mentor->department_label }}</div>
                                        @elseif ($activeRot && $activeRot->department)
                                            <div class="text-xs font-medium text-slate-700">Tanpa Jaksa Pembimbing</div>
                                            <div class="text-xs text-slate-600 font-medium">{{ $activeRot->departmentLabel() }}</div>
                                        @else
                                            <span class="text-xs text-slate-600 italic">Belum Ditempatkan</span>
                                        @endif
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <x-ui.badge variant="{{ $badgeVariant }}">
                                            {{ $reg->statusLabel() }}
                                        </x-ui.badge>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-right">
                                        <a
                                            href="{{ route('admin.verifications.show', $reg) }}"
                                            class="inline-flex min-h-11 sm:min-h-8 items-center justify-center rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                        >
                                            Detail
                                        </a>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @empty
                                <x-ui.table-row>
                                    <x-ui.table-cell colspan="7" class="py-12 text-center">
                                        <div class="flex flex-col items-center justify-center text-slate-600">
                                            <x-ui.icon name="file-text" class="h-10 w-10 mb-2 text-slate-500" />
                                            <p class="text-sm font-semibold text-slate-700">Tidak ada data pendaftar yang cocok dengan filter</p>
                                            <p class="text-xs text-slate-600 mt-1">Coba sesuaikan pilihan filter gelombang, kategori, bidang, atau status.</p>
                                        </div>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @endforelse
                        </x-ui.table-body>
                    </x-ui.table>
                </div>
            </x-ui.card-content>
            @if ($registrations->hasPages())
                <x-ui.card-footer class="border-t border-slate-100 py-3">
                    {{ $registrations->links() }}
                </x-ui.card-footer>
            @endif
        </x-ui.card>
    </div>
</x-admin-layout>