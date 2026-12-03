<x-admin-layout title="Verifikasi Berkas" breadcrumb="Verifikasi Berkas">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="file-check" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Verifikasi Berkas</span>
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Pemeriksaan granular keabsahan berkas permohonan magang, riset, dan PKL oleh Admin hingga keputusan persetujuan akhir.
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

        <!-- 4 Bento Cards Statistik Status Pendaftaran -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Diajukan -->
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Total Diajukan</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $metrics['total_diajukan'] }}</p>
                    <p class="text-xs text-slate-600">Permohonan masuk antrean</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="clock" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <!-- Siap Diperiksa -->
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Siap Diperiksa</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $metrics['siap_periksa'] }}</p>
                    <p class="text-xs text-slate-600">Menunggu verifikasi admin</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-text" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <!-- Perlu Perbaikan -->
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Perlu Perbaikan</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $metrics['perlu_perbaikan'] }}</p>
                    <p class="text-xs text-slate-600">Menunggu revisi pemohon</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="alert-triangle" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <!-- Terverifikasi -->
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Terverifikasi</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $metrics['terverifikasi'] }}</p>
                    <p class="text-xs text-slate-600">Menunggu persetujuan akhir Admin</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-check" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Filter Bar Minimalis -->
        <x-ui.card class="p-4 sm:p-5">
            <form id="verification-filter-form" method="POST" action="{{ route('admin.verifications.filter') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="status" value="{{ $activeFilters['status'] }}">

                <!-- Status Pills Navigation -->
                <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-slate-200 text-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-600 mr-2 shrink-0">Status:</span>
                    @php
                        $currentStatus = $activeFilters['status'];
                        $reuploadTabCount = (int) ($metrics['revisi_diunggah'] ?? 0);
                        $statusTabs = [
                            'all' => 'Semua',
                            'antrean' => 'Siap Diperiksa',
                            'revisi_diunggah' => 'Revisi Diunggah',
                            'diajukan' => 'Diajukan',
                            'perlu_perbaikan' => 'Perlu Perbaikan',
                            'terverifikasi' => 'Terverifikasi',
                            'disetujui' => 'Disetujui',
                            'ditolak' => 'Ditolak',
                        ];
                    @endphp
                    @foreach ($statusTabs as $val => $label)
                        @php
                            $isActiveTab = $currentStatus === $val;
                            $isReuploadTab = $val === 'revisi_diunggah';
                            $tabClasses = match (true) {
                                $isReuploadTab && $isActiveTab => 'bg-sky-700 text-white font-semibold shadow-xs',
                                $isReuploadTab && $reuploadTabCount > 0 => 'border border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100',
                                $isActiveTab => 'bg-[#0F3E2C] text-white font-semibold shadow-xs',
                                default => 'bg-slate-100 text-slate-600 hover:bg-slate-200/70 hover:text-slate-900',
                            };
                        @endphp
                        <button
                            type="submit"
                            name="status"
                            value="{{ $val }}"
                            class="inline-flex min-h-11 sm:min-h-0 items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-all shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $tabClasses }}"
                        >
                            @if ($isReuploadTab)
                                <x-ui.icon name="refresh" class="h-3.5 w-3.5 shrink-0" />
                            @endif
                            <span>{{ $label }}</span>
                            @if ($isReuploadTab)
                                <span class="inline-flex items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-bold {{ $isActiveTab ? 'bg-white/20 text-white' : ($reuploadTabCount > 0 ? 'bg-sky-700 text-white' : 'bg-slate-200 text-slate-700') }}">
                                    {{ $reuploadTabCount }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <!-- Input Controls Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                    <!-- Search Input -->
                    <div class="lg:col-span-2">
                        <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Pencarian</label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-600">
                                <x-ui.icon name="search" class="h-4 w-4" />
                            </div>
                            <input
                                type="text"
                                id="search"
                                name="search"
                                maxlength="150"
                                value="{{ $activeFilters['search'] }}"
                                placeholder="Cari nama pemohon, no. registrasi, kampus..."
                                class="w-full rounded-md border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm placeholder:text-slate-500 focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                            />
                        </div>
                    </div>

                    <!-- Periode Dropdown -->
                    <div>
                        <label for="period_id" class="block text-xs font-medium text-slate-600 mb-1">Periode Gelombang</label>
                        <select
                            id="period_id"
                            name="period_id"
                            class="w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">Semua Periode</option>
                            @foreach ($periods as $p)
                                <option value="{{ $p->id }}" {{ (string) $activeFilters['period_id'] === (string) $p->id ? 'selected' : '' }}>
                                    {{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Kategori Dropdown -->
                    <div>
                        <label for="category_id" class="block text-xs font-medium text-slate-600 mb-1">Kategori Pengajuan</label>
                        <select
                            id="category_id"
                            name="category_id"
                            class="w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" {{ (string) $activeFilters['category_id'] === (string) $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>

            <!-- Action Filter Buttons -->
            <div class="mt-4 flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <form method="POST" action="{{ route('admin.verifications.filter.reset') }}" class="inline-flex">
                    @csrf
                    <x-ui.button type="submit" variant="ghost" size="sm">
                        Reset Filter
                    </x-ui.button>
                </form>
                <x-ui.button type="submit" form="verification-filter-form" variant="default" size="sm">
                    <x-ui.icon name="search" class="h-3.5 w-3.5 mr-1.5" />
                    Terapkan Filter
                </x-ui.button>
            </div>
        </x-ui.card>

        <!-- Data Table Registrations -->
        <x-ui.card class="overflow-hidden">
            <x-ui.table>
                <x-ui.table-header>
                    <x-ui.table-row>
                        <x-ui.table-head class="w-36">No Registrasi</x-ui.table-head>
                        <x-ui.table-head>Nama Pendaftar</x-ui.table-head>
                        <x-ui.table-head>Asal Institusi</x-ui.table-head>
                        <x-ui.table-head>Kategori</x-ui.table-head>
                        <x-ui.table-head class="w-32">Diajukan</x-ui.table-head>
                        <x-ui.table-head class="w-36 text-center">Status Berkas</x-ui.table-head>
                        <x-ui.table-head class="w-44 text-center">Status</x-ui.table-head>
                        <x-ui.table-head class="w-36 text-right">Aksi</x-ui.table-head>
                    </x-ui.table-row>
                </x-ui.table-header>
                <x-ui.table-body>
                    @forelse ($registrations as $reg)
                        @php
                            $applicant = $reg->applicantProfile ?? $reg->user?->applicantProfile;
                            $docs = $reg->documents;
                            $totalDocs = $docs->count();
                            $sahDocs = $docs->where('status', 'sah')->count();
                            $rejectedDocs = $docs->where('status', 'ditolak')->count();
                            $pendingDocs = $docs->where('status', 'pending')->count();
                            $isReuploadSubmission = $reg->isReuploadSubmission();
                            $reuploadedDocsCount = $isReuploadSubmission ? $reg->reuploadedDocumentsCount() : 0;

                            $statusVariant = match ($reg->status) {
                                'diajukan' => 'info',
                                'perlu_perbaikan' => 'warning',
                                'terverifikasi' => 'success',
                                'disetujui' => 'default',
                                'ditolak' => 'destructive',
                                default => 'secondary',
                            };

                            $statusLabel = $reg->statusLabel();
                        @endphp
                        <x-ui.table-row class="{{ $isReuploadSubmission ? 'bg-sky-50/40 hover:bg-sky-50/70' : '' }}">
                            <!-- No Registrasi -->
                            <x-ui.table-cell class="font-mono text-xs font-semibold text-slate-900">
                                {{ $reg->registration_number }}
                            </x-ui.table-cell>

                            <!-- Nama Pendaftar -->
                            <x-ui.table-cell>
                                <div class="font-medium text-slate-900">
                                    {{ $reg->user?->name ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-600">
                                    {{ $reg->user?->email ?? '-' }}
                                </div>
                            </x-ui.table-cell>

                            <!-- Asal Institusi -->
                            <x-ui.table-cell>
                                <div class="font-medium text-slate-800">
                                    {{ $applicant?->institution_name ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-600">
                                    {{ $applicant?->study_program ?? '-' }}
                                    @if ($applicant?->nim_nisn)
                                        &bull; {{ $applicant->nim_nisn }}
                                    @endif
                                </div>
                            </x-ui.table-cell>

                            <!-- Kategori -->
                            <x-ui.table-cell>
                                <span class="inline-block rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $reg->category?->name ?? '-' }}
                                </span>
                                @if ($reg->period)
                                    <div class="text-xs text-slate-600 mt-0.5">
                                        {{ $reg->period->name }}
                                    </div>
                                @endif
                            </x-ui.table-cell>

                            <!-- Tanggal Diajukan -->
                            <x-ui.table-cell class="text-xs text-slate-600">
                                @if ($reg->submitted_at)
                                    <div>{{ $reg->submitted_at->translatedFormat('d M Y') }}</div>
                                    <div class="text-xs text-slate-600">{{ $reg->submitted_at->format('H:i') }} WIB</div>
                                @else
                                    <span class="text-slate-600">-</span>
                                @endif
                            </x-ui.table-cell>

                            <!-- Status Berkas (x dari y diterima) -->
                            <x-ui.table-cell class="text-center">
                                @if ($totalDocs > 0)
                                    <div class="inline-flex flex-col items-center gap-1">
                                        <span class="text-xs font-semibold {{ $sahDocs === $totalDocs ? 'text-emerald-700' : 'text-slate-700' }}">
                                            {{ $sahDocs }} / {{ $totalDocs }} Diterima
                                        </span>
                                        <div class="flex items-center gap-1">
                                            @if ($rejectedDocs > 0)
                                                <x-ui.badge variant="destructive" class="text-xs px-1.5 py-0">
                                                    {{ $rejectedDocs }} Ditolak
                                                </x-ui.badge>
                                            @endif
                                            @if ($pendingDocs > 0)
                                                <x-ui.badge variant="warning" class="text-xs px-1.5 py-0">
                                                    {{ $pendingDocs }} {{ \App\Models\RegistrationDocument::statusLabelFor('pending') }}
                                                </x-ui.badge>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-600 italic">Belum ada</span>
                                @endif
                            </x-ui.table-cell>

                            <!-- Badge Status Pendaftaran -->
                            <x-ui.table-cell class="text-center">
                                <div class="inline-flex flex-col items-center gap-1.5">
                                    <x-ui.badge :variant="$statusVariant">
                                        {{ $statusLabel }}
                                    </x-ui.badge>
                                    @if ($isReuploadSubmission)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800 whitespace-nowrap">
                                            <x-ui.icon name="refresh" class="h-3 w-3 shrink-0" />
                                            <span>Revisi Diunggah ({{ $reuploadedDocsCount }} berkas)</span>
                                        </span>
                                    @endif
                                </div>
                            </x-ui.table-cell>

                            <!-- Tombol Aksi -->
                            <x-ui.table-cell class="text-right">
                                @if ($reg->isReadyForVerification())
                                    @if ($isReuploadSubmission)
                                        <a
                                            href="{{ route('admin.verifications.show', $reg) }}"
                                            class="inline-flex min-h-11 sm:min-h-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-md font-medium h-8 px-3 text-xs transition-all duration-150 bg-sky-700 text-white hover:bg-sky-800 shadow-xs active:translate-y-[0.5px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-600/30"
                                        >
                                            <x-ui.icon name="refresh" class="h-3.5 w-3.5 shrink-0" />
                                            <span>Periksa Revisi</span>
                                        </a>
                                    @else
                                        <x-ui.button as="a" href="{{ route('admin.verifications.show', $reg) }}" variant="default" size="sm">
                                            Periksa Berkas
                                        </x-ui.button>
                                    @endif
                                @elseif ($reg->status === 'terverifikasi')
                                    <x-ui.button as="a" href="{{ route('admin.verifications.show', $reg) }}" variant="secondary" size="sm">
                                        Putuskan Admin
                                    </x-ui.button>
                                @elseif ($reg->status === 'perlu_perbaikan')
                                    <div class="inline-flex flex-col items-end gap-1">
                                        <x-ui.button as="a" href="{{ route('admin.verifications.show', $reg) }}" variant="outline" size="sm">
                                            Lihat Detail
                                        </x-ui.button>
                                        <span class="text-xs text-amber-700 font-medium">Menunggu revisi pemohon</span>
                                    </div>
                                @else
                                    <x-ui.button as="a" href="{{ route('admin.verifications.show', $reg) }}" variant="outline" size="sm">
                                        Lihat Detail
                                    </x-ui.button>
                                @endif
                            </x-ui.table-cell>
                        </x-ui.table-row>
                    @empty
                        <x-ui.table-row>
                            <x-ui.table-cell colspan="8" class="text-center py-12 text-slate-600">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <div class="h-12 w-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-600">
                                        <x-ui.icon name="file-text" class="h-6 w-6" />
                                    </div>
                                    <p class="font-medium text-sm text-slate-800">Tidak ada pengajuan ditemukan</p>
                                    <p class="text-xs text-slate-600 max-w-sm">
                                        Belum ada permohonan pendaftaran yang sesuai dengan kriteria filter yang Anda pilih.
                                    </p>
                                </div>
                            </x-ui.table-cell>
                        </x-ui.table-row>
                    @endforelse
                </x-ui.table-body>
            </x-ui.table>

            <!-- Pagination -->
            @if ($registrations->hasPages())
                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $registrations->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
</x-admin-layout>

