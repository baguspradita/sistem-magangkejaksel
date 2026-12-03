<x-admin-layout title="Penempatan & Rotasi" breadcrumb="Penempatan & Rotasi">
    <div class="space-y-8">
        <!-- Page Header & Action Bar -->
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div class="space-y-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="users" class="h-6 w-6 text-[#0F3E2C]" />
                        <span>Penempatan & Rotasi Jaksa Pembimbing</span>
                    </h1>
                </div>

                <!-- Status & Jadwal Rotasi Otomatis -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                        Mode Rotasi Otomatis Aktif
                    </span>
                </div>

                
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0 pt-1 lg:pt-0">
                <x-ui.button as="a" href="{{ route('admin.jaksa-mentors.index') }}" variant="outline" size="sm">
                    <x-ui.icon name="briefcase" class="h-4 w-4 mr-1.5" />
                    Kelola Jaksa Pembimbing
                </x-ui.button>
                <x-ui.button
                    variant="outline"
                    size="sm"
                    type="button"
                    id="btn-open-manual-placement"
                >
                    <x-ui.icon name="edit" class="h-4 w-4 mr-1.5" />
                    Penempatan Manual
                </x-ui.button>
                <div id="header-random-picker-wrapper" class="{{ ($activeTab ?? 'hukum') === 'hukum' ? '' : 'hidden' }}">
                    <x-ui.button
                        id="btn-header-random-picker"
                        variant="default"
                        size="sm"
                        type="button"
                        onclick="window.openDialog('dialog-random-picker')"
                        class="bg-[#0F3E2C] hover:bg-[#14533a] text-white shadow-xs"
                    >
                        <x-ui.icon name="refresh" class="h-4 w-4 mr-1.5" />
                        Jalankan Random Picker
                    </x-ui.button>
                </div>
            </div>
        </div>

        @if (!empty($autoRotationSummary) && ($autoRotationSummary['expired_completed'] > 0 || $autoRotationSummary['internship_finished'] > 0 || $autoRotationSummary['assigned'] > 0))
            <div class="rounded-xl border border-sky-200 bg-sky-50/80 p-4 text-sky-900 shadow-2xs flex items-start gap-3">
                <div class="rounded-lg bg-sky-600/10 p-2 text-sky-700 shrink-0 mt-0.5">
                    <x-ui.icon name="check" class="h-5 w-5" />
                </div>
                <div class="flex-1 text-xs">
                    <p class="font-semibold text-sky-900">Sistem Rotasi Otomatis Baru Saja Memproses:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5 text-sky-800">
                        @if ($autoRotationSummary['expired_completed'] > 0)
                            <li><strong>{{ $autoRotationSummary['expired_completed'] }}</strong> rotasi aktif melewati 14 hari telah otomatis diselesaikan.</li>
                        @endif
                        @if ($autoRotationSummary['internship_finished'] > 0)
                            <li><strong>{{ $autoRotationSummary['internship_finished'] }}</strong> peserta magang yang masa periodenya berakhir telah diselesaikan statusnya.</li>
                        @endif
                        @if ($autoRotationSummary['assigned'] > 0)
                            <li><strong>{{ $autoRotationSummary['assigned'] }}</strong> peserta berhasil ditempatkan/dirotasi ke Jaksa pembimbing baru secara otomatis.</li>
                        @endif
                        @if ($autoRotationSummary['unassigned'] > 0)
                            <li><strong>{{ $autoRotationSummary['unassigned'] }}</strong> peserta masih berada di antrean karena menunggu kuota Jaksa tersedia.</li>
                        @endif
                    </ul>
                </div>
            </div>
        @endif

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

        @if (session('warning'))
            <div class="rounded-lg border border-slate-200 bg-white p-3.5 text-slate-800 shadow-2xs flex items-center gap-3">
                <div class="rounded-full bg-slate-100 p-1.5 text-amber-600 shrink-0">
                    <x-ui.icon name="alert" class="h-4 w-4" />
                </div>
                <div class="flex-1 text-xs font-medium">
                    {{ session('warning') }}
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

        <!-- 3 Bento Cards Metrik -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Bento 1: Mahasiswa Siap Ditempatkan -->
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Siap Ditempatkan</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $metrics['queue_count'] }}</p>
                    <p class="text-xs text-slate-600">
                        {{ $queuedHukumRegistrations->count() }} Magang Hukum &bull; {{ $queuedNonHukumRegistrations->count() }} Non-Hukum &amp; SMA/SMK
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="users" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <!-- Bento 2: Rotasi Aktif Saat Ini -->
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rotasi Aktif Saat Ini</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $metrics['active_rotations_count'] }}</p>
                    <p class="text-xs text-slate-600">
                        {{ $activeHukumRotations->count() }} Magang Hukum &bull; {{ $activeNonHukumRotations->count() }} Non-Hukum &amp; SMA/SMK
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="refresh" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <!-- Bento 3: Jaksa Tersedia -->
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jaksa Tersedia</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $metrics['available_jaksa_count'] }}</p>
                    <p class="text-xs text-slate-600">Aktif &amp; kuota belum penuh (Khusus Hukum)</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="briefcase" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- 2-Tab Navigation Bar -->
        <div id="placement-tab-bar" role="tablist" aria-label="Kategori Penempatan Magang dan PKL" data-active-tab="{{ $activeTab ?? 'hukum' }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <button
                id="tab-btn-hukum"
                type="button"
                role="tab"
                tabindex="{{ ($activeTab ?? 'hukum') === 'hukum' ? '0' : '-1' }}"
                aria-selected="{{ $activeTab === 'hukum' ? 'true' : 'false' }}"
                aria-controls="placement-tab-hukum"
                onclick="switchPlacementTab('hukum')"
                class="text-left rounded-xl border p-4 transition-all cursor-pointer flex items-start justify-between gap-3 {{ $activeTab === 'hukum' ? 'border-[#0F3E2C] bg-emerald-50/60 text-[#0F3E2C] ring-1 ring-[#0F3E2C]/20 shadow-xs' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:border-slate-300' }}"
            >
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <x-ui.icon name="shield" class="h-4 w-4 shrink-0" />
                        <span class="font-bold text-sm text-slate-900">Magang Hukum (Jaksa Pembimbing)</span>
                    </div>
                    <p class="text-xs text-slate-600">
                        Pemilihan Jaksa Terjadwal &amp; Rotasi 2 Mingguan (1:1)
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row items-end sm:items-center gap-1.5 shrink-0">
                    <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-xs font-semibold text-amber-800">
                        Antrean: {{ $queuedHukumRegistrations->count() }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-xs font-semibold text-emerald-800">
                        Aktif: {{ $activeHukumRotations->count() }}
                    </span>
                </div>
            </button>

            <button
                id="tab-btn-non-hukum"
                type="button"
                role="tab"
                tabindex="{{ ($activeTab ?? 'hukum') === 'non-hukum' ? '0' : '-1' }}"
                aria-selected="{{ $activeTab === 'non-hukum' ? 'true' : 'false' }}"
                aria-controls="placement-tab-non-hukum"
                onclick="switchPlacementTab('non-hukum')"
                class="text-left rounded-xl border p-4 transition-all cursor-pointer flex items-start justify-between gap-3 {{ $activeTab === 'non-hukum' ? 'border-[#0F3E2C] bg-emerald-50/60 text-[#0F3E2C] ring-1 ring-[#0F3E2C]/20 shadow-xs' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:border-slate-300' }}"
            >
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <x-ui.icon name="building" class="h-4 w-4 shrink-0" />
                        <span class="font-bold text-sm text-slate-900">Non-Hukum &amp; SMA/SMK (Rolling Bidang Manual)</span>
                    </div>
                    <p class="text-xs text-slate-600">
                        Penempatan &amp; Rolling Manual Antar Bidang (Tanpa Jaksa)
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row items-end sm:items-center gap-1.5 shrink-0">
                    <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-xs font-semibold text-amber-800">
                        Antrean: {{ $queuedNonHukumRegistrations->count() }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-sky-50 border border-sky-200 px-2 py-0.5 text-xs font-semibold text-sky-800">
                        Aktif: {{ $activeNonHukumRotations->count() }}
                    </span>
                </div>
            </button>
        </div>

        <div id="placement-tab-feedback" class="hidden rounded-lg border px-3 py-2 text-xs font-medium" role="status" aria-live="polite"></div>

        <!-- TAB 1: MAGANG HUKUM (JAKSA PEMBIMBING & RANDOM PICKER) -->
        <div id="placement-tab-hukum" role="tabpanel" aria-labelledby="tab-btn-hukum" class="space-y-8 {{ $activeTab === 'hukum' ? '' : 'hidden' }}">
            <!-- Action Header Tab 1 -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-xl border border-emerald-200/80 bg-emerald-50/50 p-4">
                <div class="space-y-0.5">
                    <h2 class="text-sm font-bold text-slate-900">
                        Jalur Magang Hukum (S1): Pembimbingan 1:1 dengan Jaksa
                    </h2>
                    <p class="text-xs text-slate-600">
                        Setiap peserta Magang Hukum wajib dibimbing langsung oleh 1 Jaksa Pembimbing aktif dengan skema rotasi 2 mingguan dan aturan non-ulang.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <x-ui.button
                        variant="outline"
                        size="sm"
                        type="button"
                        onclick="openManualPlacementModal(null, null, true, '', 'hukum')"
                    >
                        <x-ui.icon name="edit" class="h-3.5 w-3.5 mr-1.5" />
                        Penempatan Jaksa Manual
                    </x-ui.button>
                    <x-ui.button
                        variant="default"
                        size="sm"
                        type="button"
                        onclick="window.openDialog('dialog-random-picker')"
                        class="bg-[#0F3E2C] hover:bg-[#14533a] text-white"
                    >
                        <x-ui.icon name="refresh" class="h-3.5 w-3.5 mr-1.5" />
                        Jalankan Random Picker
                    </x-ui.button>
                </div>
            </div>

            <!-- Tab 1 Section 1: Antrean Siap Penempatan Magang Hukum -->
            <x-ui.card class="overflow-hidden border border-slate-200/80">
                <x-ui.card-header class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <x-ui.card-title class="text-base font-semibold flex items-center gap-2 text-slate-900">
                                <span class="inline-flex h-2 w-2 rounded-full bg-amber-500"></span>
                                <span>Antrean Siap Penempatan: Magang Hukum (S1)</span>
                                <x-ui.badge variant="secondary" class="text-xs">
                                    {{ $queuedHukumRegistrations->count() }} Pendaftar
                                </x-ui.badge>
                            </x-ui.card-title>
                            <x-ui.card-description class="text-xs text-slate-500 mt-0.5">
                                Peserta Magang Hukum yang telah disetujui atau menunggu rotasi Jaksa putaran berikutnya.
                            </x-ui.card-description>
                        </div>
                    </div>
                </x-ui.card-header>

                <div class="overflow-x-auto">
                    <x-ui.table>
                        <x-ui.table-header>
                            <x-ui.table-row>
                                <x-ui.table-head class="w-[180px]">No. Registrasi</x-ui.table-head>
                                <x-ui.table-head>Mahasiswa &amp; Institusi</x-ui.table-head>
                                <x-ui.table-head>Kategori</x-ui.table-head>
                                <x-ui.table-head>Riwayat Jaksa Pembimbing</x-ui.table-head>
                                <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                            </x-ui.table-row>
                        </x-ui.table-header>
                        <x-ui.table-body>
                            @forelse ($queuedHukumRegistrations as $reg)
                                @php
                                    $regProdi = $reg->practiceDetail?->studyProgram?->name ?? $reg->applicantProfile?->study_program;
                                @endphp
                                <x-ui.table-row class="hover:bg-slate-50/80">
                                    <x-ui.table-cell class="font-mono text-xs font-semibold text-slate-900">
                                        {{ $reg->registration_number }}
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="space-y-0.5">
                                            <div class="font-medium text-slate-900">
                                                {{ $reg->user?->name ?? 'Mahasiswa' }}
                                            </div>
                                            <div class="text-xs text-slate-500">
                                                {{ $reg->applicantProfile?->institution_name ?? '-' }}
                                                @if ($regProdi)
                                                    &bull; {{ $regProdi }}
                                                @endif
                                            </div>
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <x-ui.badge variant="outline" class="text-xs">
                                            {{ $reg->category?->name ?? 'Magang Hukum' }}
                                        </x-ui.badge>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        @if ($reg->rotations->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($reg->rotations as $prevRotation)
                                                    @php
                                                        $prevLabel = $prevRotation->jaksa?->name ?? ($prevRotation->departmentLabel() ?? 'Jaksa');
                                                    @endphp
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200" title="Putaran {{ $prevRotation->rotation_round }}: {{ $prevLabel }}">
                                                        R{{ $prevRotation->rotation_round }}: {{ str($prevLabel)->limit(20) }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-600 italic">Belum ada Jaksa (Penempatan Awal)</span>
                                        @endif
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-right">
                                        <x-ui.button
                                            variant="outline"
                                            size="sm"
                                            type="button"
                                            data-manual-reg-id="{{ $reg->id }}"
                                            data-manual-mode="hukum"
                                        >
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5 mr-1" />
                                            Pilih Jaksa
                                        </x-ui.button>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @empty
                                <x-ui.table-row>
                                    <x-ui.table-cell colspan="5" class="py-8 text-center text-slate-500">
                                        <div class="flex flex-col items-center justify-center space-y-2">
                                            <div class="h-10 w-10 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center">
                                                <x-ui.icon name="check" class="h-5 w-5" />
                                            </div>
                                            <p class="text-sm font-medium text-slate-700">Tidak ada antrean Magang Hukum siap ditempatkan.</p>
                                            <p class="text-xs text-slate-600">Seluruh peserta Magang Hukum yang disetujui telah mendapat Jaksa pembimbing.</p>
                                        </div>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @endforelse
                        </x-ui.table-body>
                    </x-ui.table>
                </div>
            </x-ui.card>

            <!-- Tab 1 Section 2: Tabel Penempatan & Rotasi Jaksa Aktif (Magang Hukum) -->
            <x-ui.card class="overflow-hidden border border-slate-200/80">
                <x-ui.card-header class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <x-ui.card-title class="text-base font-semibold flex items-center gap-2 text-slate-900">
                                <span class="inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                                <span>Tabel Penempatan &amp; Rotasi Jaksa Aktif (Magang Hukum)</span>
                                <x-ui.badge variant="success" class="text-xs">
                                    {{ $activeHukumRotations->count() }} Mahasiswa Aktif
                                </x-ui.badge>
                            </x-ui.card-title>
                            <x-ui.card-description class="text-xs text-slate-500 mt-0.5">
                                Daftar bimbingan Magang Hukum yang sedang berjalan dengan batas periode 14 hari per putaran.
                            </x-ui.card-description>
                        </div>
                    </div>
                </x-ui.card-header>

                <div class="overflow-x-auto">
                    <x-ui.table>
                        <x-ui.table-header>
                            <x-ui.table-row>
                                <x-ui.table-head>Mahasiswa</x-ui.table-head>
                                <x-ui.table-head>Seksi Penugasan</x-ui.table-head>
                                <x-ui.table-head>Jaksa Pembimbing</x-ui.table-head>
                                <x-ui.table-head>Putaran</x-ui.table-head>
                                <x-ui.table-head>Periode 14 Hari</x-ui.table-head>
                                <x-ui.table-head>Sisa Waktu</x-ui.table-head>
                                <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                            </x-ui.table-row>
                        </x-ui.table-header>
                        <x-ui.table-body>
                            @forelse ($activeHukumRotations as $rot)
                                @php
                                    $daysLeft = $rot->days_remaining;
                                    $badgeVariant = $daysLeft > 3 ? 'success' : ($daysLeft >= 0 ? 'warning' : 'destructive');
                                @endphp
                                <x-ui.table-row class="hover:bg-slate-50/80">
                                    <x-ui.table-cell>
                                        <div class="space-y-0.5">
                                            <div class="font-medium text-slate-900">
                                                {{ $rot->registration?->user?->name ?? 'Mahasiswa' }}
                                            </div>
                                            <div class="text-xs font-mono text-slate-500">
                                                {{ $rot->registration?->registration_number }}
                                            </div>
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <x-ui.badge variant="secondary" class="text-xs font-semibold">
                                            {{ $rot->departmentLabel() ?? '-' }}
                                        </x-ui.badge>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="space-y-0.5">
                                            @if ($rot->jaksa)
                                                <div class="font-medium text-slate-900">
                                                    {{ $rot->jaksa->name }}
                                                </div>
                                                <div class="text-xs font-mono text-slate-600">
                                                    NIP: {{ $rot->jaksa->nip }}
                                                </div>
                                            @else
                                                <div class="font-medium text-slate-600">Belum ditetapkan</div>
                                            @endif
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <span class="text-xs font-semibold text-[#0F3E2C]">
                                            Putaran {{ $rot->rotation_round }}
                                        </span>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-xs font-medium text-slate-700">
                                        {{ $rot->start_date?->format('d M Y') }} &ndash; {{ $rot->end_date?->format('d M Y') }}
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <x-ui.badge variant="{{ $badgeVariant }}" class="text-xs">
                                            @if ($daysLeft > 0)
                                                {{ $daysLeft }} Hari Lagi
                                            @elseif ($daysLeft === 0)
                                                Berakhir Hari Ini
                                            @else
                                                Lewat {{ abs($daysLeft) }} Hari
                                            @endif
                                        </x-ui.badge>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-right">
                                        @php
                                            $canFinishHukum = $rot->registration && in_array($rot->registration->status, ['disetujui', 'penempatan', 'berlangsung'], true);
                                        @endphp
                                        <div class="inline-flex w-[224px] flex-col gap-1.5 text-left">
                                            <x-ui.button
                                                variant="outline"
                                                size="xs"
                                                type="button"
                                                class="w-full justify-center"
                                                data-manual-reg-id="{{ $rot->registration_id }}"
                                                data-manual-mode="hukum"
                                                title="Ganti / Rotasi Jaksa"
                                            >
                                                <x-ui.icon name="edit" class="h-3 w-3 shrink-0" />
                                                <span>Ganti / Rotasi Jaksa</span>
                                            </x-ui.button>
                                            <div class="grid {{ $canFinishHukum ? 'grid-cols-2' : 'grid-cols-1' }} gap-1.5">
                                                <form
                                                    id="complete-rot-{{ $rot->id }}"
                                                    action="{{ route('admin.placements.complete', $rot) }}"
                                                    method="POST"
                                                >
                                                    @csrf
                                                    <x-ui.button
                                                        variant="secondary"
                                                        size="xs"
                                                        type="button"
                                                        class="w-full justify-center"
                                                        data-confirm-target="#complete-rot-{{ $rot->id }}"
                                                        data-confirm-title="Selesaikan Masa Rotasi"
                                                        data-confirm-message="Apakah Anda yakin ingin menyelesaikan periode rotasi Putaran {{ $rot->rotation_round }} mahasiswa {{ $rot->registration?->user?->name ?? '' }}?"
                                                        data-confirm-text="Ya, Selesai Putaran"
                                                        data-confirm-variant="primary"
                                                        onclick="window.confirmAction(this)"
                                                        title="Selesaikan Masa Rotasi Putaran Ini"
                                                    >
                                                        <x-ui.icon name="check" class="h-3 w-3 shrink-0" />
                                                        <span>Selesai Putaran</span>
                                                    </x-ui.button>
                                                </form>
                                                @if ($canFinishHukum)
                                                    <form
                                                        id="finish-internship-hukum-{{ $rot->registration_id }}"
                                                        action="{{ route('admin.placements.finish-internship', $rot->registration) }}"
                                                        method="POST"
                                                    >
                                                        @csrf
                                                        <x-ui.button
                                                            variant="default"
                                                            size="xs"
                                                            type="button"
                                                            class="w-full justify-center bg-[#0F3E2C] hover:bg-[#14533a] text-white"
                                                            data-confirm-target="#finish-internship-hukum-{{ $rot->registration_id }}"
                                                            data-confirm-title="Selesai Program Magang"
                                                            data-confirm-message="Apakah Anda yakin ingin menandai peserta {{ $rot->registration?->user?->name ?? '' }} telah menyelesaikan seluruh program magang?"
                                                            data-confirm-text="Ya, Selesai Magang"
                                                            data-confirm-variant="primary"
                                                            onclick="window.confirmAction(this)"
                                                            title="Tandai Selesai Seluruh Program Magang"
                                                        >
                                                            <x-ui.icon name="check-circle" class="h-3 w-3 shrink-0" />
                                                            <span>Selesai Magang</span>
                                                        </x-ui.button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @empty
                                <x-ui.table-row>
                                    <x-ui.table-cell colspan="7" class="py-8 text-center text-slate-600">
                                        <p class="text-sm font-medium text-slate-700">Belum ada rotasi Jaksa Magang Hukum yang sedang aktif.</p>
                                        <p class="text-xs text-slate-600">Jalankan Random Picker untuk mengalokasikan peserta Magang Hukum dari antrean di atas.</p>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @endforelse
                        </x-ui.table-body>
                    </x-ui.table>
                </div>
            </x-ui.card>

            <!-- Tab 1 Section 3: Ringkasan Kapasitas Bimbingan Jaksa -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 flex items-center gap-2">
                            <x-ui.icon name="briefcase" class="h-4 w-4 text-[#0F3E2C]" />
                            <span>Ringkasan Kapasitas Bimbingan Jaksa</span>
                        </h2>
                        <p class="text-xs text-slate-600">
                            Beban kuota aktif vs kapasitas maksimal tiap Jaksa pembimbing (aturan tetap: 1 Jaksa mengampu maksimal 1 anak magang).
                        </p>
                    </div>
                    <a href="{{ route('admin.jaksa-mentors.index') }}" class="text-xs font-semibold text-[#0F3E2C] hover:underline flex items-center gap-1">
                        <span>Kelola Master Jaksa</span>
                        <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                    @forelse ($jaksaMentors as $jaksa)
                        @php
                            $used = $jaksa->active_mentees_count ?? 0;
                            $max = min(\App\Models\JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $jaksa->max_mentee_capacity));
                            $pct = $max > 0 ? min(100, round(($used / $max) * 100)) : 0;
                        @endphp
                        <x-ui.card class="p-4 border {{ $jaksa->is_active ? 'border-slate-200/90 hover:border-slate-300 bg-white' : 'bg-slate-50/80 border-dashed border-slate-300 opacity-85' }} shadow-2xs transition-colors space-y-3 relative overflow-hidden">
                            <div class="flex items-start justify-between gap-2">
                                <div class="space-y-0.5 min-w-0">
                                    <h3 class="text-xs font-bold text-slate-900 line-clamp-1" title="{{ $jaksa->name }}">
                                        {{ $jaksa->name }}
                                    </h3>
                                    <p class="text-xs font-mono text-slate-600">{{ $jaksa->nip }}</p>
                                </div>
                                <x-ui.badge variant="{{ $jaksa->is_active ? 'secondary' : 'outline' }}" class="text-xs px-1.5 py-0 shrink-0">
                                    {{ $jaksa->department_label ?: '-' }}
                                </x-ui.badge>
                            </div>

                            <!-- Progress Bar Beban -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-slate-600">Beban Bimbingan:</span>
                                    <span class="font-bold text-slate-900">
                                        {{ $used }} / {{ $max }}
                                    </span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-[#0F3E2C] transition-all duration-300" style="width: 0%" data-progress-width="{{ $pct }}"></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-xs">
                                <span class="text-slate-600">Status:</span>
                                @if ($jaksa->is_active)
                                    <span class="text-emerald-700 font-semibold flex items-center gap-1">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <x-ui.badge variant="outline" class="text-xs px-2 py-0.5 text-slate-700 bg-slate-100 border-slate-300 font-medium">
                                        Non-Aktif
                                    </x-ui.badge>
                                @endif
                            </div>
                        </x-ui.card>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-8 text-center space-y-1">
                            <p class="text-sm font-medium text-slate-700">Belum ada data Jaksa Pembimbing terdaftar.</p>
                            <p class="text-xs text-slate-600">Tambahkan data Jaksa Pembimbing terlebih dahulu melalui menu Kelola Master Jaksa.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Tab 1 Section 4: Riwayat Rotasi Jaksa Selesai (Magang Hukum) -->
            @if ($completedHukumRotations->isNotEmpty())
                <x-ui.card class="overflow-hidden border border-slate-200/80">
                    <x-ui.card-header class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <x-ui.card-title class="text-base font-semibold text-slate-900">
                                    Riwayat Rotasi Jaksa Selesai (Magang Hukum)
                                </x-ui.card-title>
                                <x-ui.card-description class="text-xs text-slate-500 mt-0.5">
                                    Audit trail penugasan rotasi 2 mingguan Magang Hukum yang telah diselesaikan.
                                </x-ui.card-description>
                            </div>
                        </div>
                    </x-ui.card-header>

                    <div class="overflow-x-auto">
                        <x-ui.table>
                            <x-ui.table-header>
                                <x-ui.table-row>
                                    <x-ui.table-head>Mahasiswa</x-ui.table-head>
                                    <x-ui.table-head>Jaksa Pembimbing</x-ui.table-head>
                                    <x-ui.table-head>Putaran</x-ui.table-head>
                                    <x-ui.table-head>Tipe Alokasi</x-ui.table-head>
                                    <x-ui.table-head>Periode</x-ui.table-head>
                                    <x-ui.table-head>Status</x-ui.table-head>
                                </x-ui.table-row>
                            </x-ui.table-header>
                            <x-ui.table-body>
                                @foreach ($completedHukumRotations as $comp)
                                    <x-ui.table-row class="hover:bg-slate-50/80">
                                        <x-ui.table-cell class="text-xs">
                                            <div class="font-medium text-slate-900">{{ $comp->registration?->user?->name ?? 'Mahasiswa' }}</div>
                                            <div class="font-mono text-slate-600">{{ $comp->registration?->registration_number }}</div>
                                        </x-ui.table-cell>
                                        <x-ui.table-cell class="text-xs font-medium text-slate-900">
                                            {{ $comp->jaksa?->name ?? '-' }} ({{ $comp->departmentLabel() ?? '-' }})
                                        </x-ui.table-cell>
                                        <x-ui.table-cell class="text-xs">
                                            Putaran {{ $comp->rotation_round }}
                                        </x-ui.table-cell>
                                        <x-ui.table-cell>
                                            <x-ui.badge variant="secondary" class="text-xs uppercase">
                                                {{ $comp->assignment_type }}
                                            </x-ui.badge>
                                        </x-ui.table-cell>
                                        <x-ui.table-cell class="text-xs text-slate-600">
                                            {{ $comp->start_date?->format('d M Y') }} &ndash; {{ $comp->end_date?->format('d M Y') }}
                                        </x-ui.table-cell>
                                        <x-ui.table-cell>
                                            <x-ui.badge variant="secondary" class="text-xs text-slate-700">
                                                {{ $comp->statusLabel() }}
                                            </x-ui.badge>
                                        </x-ui.table-cell>
                                    </x-ui.table-row>
                                @endforeach
                            </x-ui.table-body>
                        </x-ui.table>
                    </div>

                    @if ($completedHukumRotations->hasPages())
                        <div class="px-6 py-4 border-t border-slate-100">
                            {{ $completedHukumRotations->links() }}
                        </div>
                    @endif
                </x-ui.card>
            @endif
        </div>

        <!-- TAB 2: NON-HUKUM & SMA/SMK (ROLLING BIDANG MANUAL) -->
        <div id="placement-tab-non-hukum" role="tabpanel" aria-labelledby="tab-btn-non-hukum" class="space-y-8 {{ $activeTab === 'non-hukum' ? '' : 'hidden' }}">
            <!-- Tab 2 Section 1: Sebaran Peserta Non-Hukum & SMA/SMK Aktif per Bidang / Subbagian -->
            <div class="space-y-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="building" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Sebaran Peserta Non-Hukum &amp; SMA/SMK Aktif per Bidang / Subbagian</span>
                    </h2>
                    <p class="text-xs text-slate-500">
                        Pantau distribusi dan kebutuhan peserta di masing-masing Bidang sebelum melakukan penempatan awal atau rolling antar bidang.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($nonHukumDepartmentStats as $deptStat)
                        @php
                            $statusBadgeClass = match ($deptStat['priority_status']) {
                                'butuh' => 'bg-amber-50 text-amber-800 border-amber-200',
                                'terpenuhi' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                            $statusBadgeText = match ($deptStat['priority_status']) {
                                'butuh' => 'Butuh ' . $deptStat['needed_count'] . ' peserta',
                                'terpenuhi' => 'Terpenuhi',
                                default => 'Fleksibel',
                            };
                        @endphp
                        <x-ui.card class="p-4 border {{ $deptStat['priority_status'] === 'butuh' ? 'border-amber-200/90 hover:border-amber-300' : 'border-slate-200/90 hover:border-slate-300' }} bg-white shadow-2xs transition-colors flex items-center justify-between gap-3">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (filled($deptStat['abbreviation'] ?? null))
                                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                            {{ $deptStat['abbreviation'] }}
                                        </span>
                                    @endif
                                    <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {{ $statusBadgeClass }}">
                                        {{ $statusBadgeText }}
                                    </span>
                                </div>
                                <h3 class="text-xs font-bold text-slate-900 leading-snug">
                                    {{ $deptStat['label'] }}
                                </h3>
                                <p class="text-xs text-slate-600">
                                    {{ $deptStat['active_registrations'] }} Peserta Aktif
                                </p>
                                <p class="text-xs font-medium text-slate-600">
                                    Terisi / Kebutuhan:
                                    @if ($deptStat['target_quota'] > 0)
                                        <span class="font-bold text-slate-900">{{ $deptStat['active_count'] }} / {{ $deptStat['target_quota'] }}</span>
                                    @else
                                        <span class="font-bold text-slate-900">{{ $deptStat['active_count'] }} aktif</span>
                                    @endif
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                @if ($deptStat['target_quota'] > 0)
                                    <p class="text-2xl font-extrabold text-[#0F3E2C]">{{ $deptStat['active_count'] }}<span class="text-sm font-semibold text-slate-600">/{{ $deptStat['target_quota'] }}</span></p>
                                @else
                                    <p class="text-2xl font-extrabold text-[#0F3E2C]">{{ $deptStat['active_participants'] }}</p>
                                @endif
                                <p class="text-xs font-medium uppercase tracking-wider text-slate-600">Peserta</p>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            </div>

            <!-- Tab 2 Section 2: Antrean Siap Penempatan Bidang: Non-Hukum & SMA/SMK -->
            <x-ui.card class="overflow-hidden border border-slate-200/80">
                <x-ui.card-header class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <x-ui.card-title class="text-base font-semibold flex items-center gap-2 text-slate-900">
                                <span class="inline-flex h-2 w-2 rounded-full bg-amber-500"></span>
                                <span>Antrean Siap Penempatan Bidang: Non-Hukum &amp; SMA/SMK</span>
                                <x-ui.badge variant="secondary" class="text-xs">
                                    {{ $queuedNonHukumRegistrations->count() }} Pendaftar
                                </x-ui.badge>
                            </x-ui.card-title>
                            <x-ui.card-description class="text-xs text-slate-500 mt-0.5">
                                Peserta Magang S1 Non-Hukum serta PKL (Mahasiswa D3/D4 &amp; Siswa SMA/SMK) yang siap ditempatkan ke Bidang / Subbagian.
                            </x-ui.card-description>
                        </div>
                    </div>
                </x-ui.card-header>

                <div class="overflow-x-auto">
                    <x-ui.table>
                        <x-ui.table-header>
                            <x-ui.table-row>
                                <x-ui.table-head class="w-[160px]">No. Registrasi</x-ui.table-head>
                                <x-ui.table-head>Peserta &amp; Institusi</x-ui.table-head>
                                <x-ui.table-head>Program &amp; Prodi / Jurusan</x-ui.table-head>
                                <x-ui.table-head class="text-center">Jumlah Peserta</x-ui.table-head>
                                <x-ui.table-head>Riwayat Penempatan Bidang</x-ui.table-head>
                                <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                            </x-ui.table-row>
                        </x-ui.table-header>
                        <x-ui.table-body>
                            @forelse ($queuedNonHukumRegistrations as $reg)
                                @php
                                    $jenisProg = $reg->practiceDetail?->jenis_program ?? ($reg->applicantProfile?->applicant_type === 'siswa_smk' ? 'PKL' : 'MAGANG');
                                    $prodiName = $reg->practiceDetail?->studyProgram?->name ?? $reg->applicantProfile?->study_program ?? '-';
                                    $jumlahPeserta = max(1, (int) ($reg->practiceDetail?->jumlah_peserta ?? 1));
                                @endphp
                                <x-ui.table-row class="hover:bg-slate-50/80">
                                    <x-ui.table-cell class="font-mono text-xs font-semibold text-slate-900">
                                        {{ $reg->registration_number }}
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="space-y-0.5">
                                            <div class="font-medium text-slate-900">
                                                {{ $reg->user?->name ?? 'Peserta' }}
                                            </div>
                                            <div class="text-xs text-slate-500">
                                                {{ $reg->applicantProfile?->institution_name ?? '-' }}
                                            </div>
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-ui.badge variant="{{ $jenisProg === 'PKL' ? 'warning' : 'info' }}" class="text-xs">
                                                {{ $jenisProg }}
                                            </x-ui.badge>
                                            <span class="text-xs font-medium text-slate-700">{{ $prodiName }}</span>
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-center text-xs font-semibold text-slate-800">
                                        {{ $jumlahPeserta }} Orang
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        @if ($reg->rotations->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($reg->rotations as $prevRotation)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                                        Putaran {{ $prevRotation->rotation_round }}: {{ $prevRotation->departmentLabel() ?? 'Bidang' }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-600 italic">Belum ada bidang (Penempatan Awal)</span>
                                        @endif
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-right">
                                        <x-ui.button
                                            variant="outline"
                                            size="sm"
                                            type="button"
                                            data-manual-reg-id="{{ $reg->id }}"
                                            data-manual-mode="non-hukum"
                                        >
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5 mr-1" />
                                            Pilih Bidang
                                        </x-ui.button>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @empty
                                <x-ui.table-row>
                                    <x-ui.table-cell colspan="6" class="py-8 text-center text-slate-600">
                                        <div class="flex flex-col items-center justify-center space-y-2">
                                            <div class="h-10 w-10 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center">
                                                <x-ui.icon name="check" class="h-5 w-5" />
                                            </div>
                                            <p class="text-sm font-medium text-slate-700">Tidak ada antrean Non-Hukum &amp; SMA/SMK siap ditempatkan.</p>
                                            <p class="text-xs text-slate-600">Seluruh peserta Non-Hukum &amp; SMA/SMK yang disetujui telah mendapat bidang penugasan.</p>
                                        </div>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @endforelse
                        </x-ui.table-body>
                    </x-ui.table>
                </div>
            </x-ui.card>

            <!-- Tab 2 Section 3: Tabel Rolling Bidang Aktif: Non-Hukum & SMA/SMK -->
            <x-ui.card class="overflow-hidden border border-slate-200/80">
                <x-ui.card-header class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <x-ui.card-title class="text-base font-semibold flex items-center gap-2 text-slate-900">
                                <span class="inline-flex h-2 w-2 rounded-full bg-sky-500"></span>
                                <span>Tabel Rolling Bidang Aktif: Non-Hukum &amp; SMA/SMK</span>
                                <x-ui.badge variant="info" class="text-xs">
                                    {{ $activeNonHukumRotations->count() }} Penempatan Aktif
                                </x-ui.badge>
                            </x-ui.card-title>
                            <x-ui.card-description class="text-xs text-slate-500 mt-0.5">
                                Penempatan langsung antar Bidang/Subbagian tanpa Jaksa Pembimbing. Klik <strong>Rotasi / Pindah Bidang</strong> untuk melakukan rolling manual.
                            </x-ui.card-description>
                        </div>
                    </div>
                </x-ui.card-header>

                <div class="overflow-x-auto">
                    <x-ui.table>
                        <x-ui.table-header>
                            <x-ui.table-row>
                                <x-ui.table-head>Peserta &amp; Institusi</x-ui.table-head>
                                <x-ui.table-head>Program &amp; Prodi / Jurusan</x-ui.table-head>
                                <x-ui.table-head>Bidang / Subbagian Saat Ini</x-ui.table-head>
                                <x-ui.table-head>Putaran</x-ui.table-head>
                                <x-ui.table-head>Periode Penempatan</x-ui.table-head>
                                <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                            </x-ui.table-row>
                        </x-ui.table-header>
                        <x-ui.table-body>
                            @forelse ($activeNonHukumRotations as $rot)
                                @php
                                    $jenisProg = $rot->registration?->practiceDetail?->jenis_program ?? ($rot->registration?->applicantProfile?->applicant_type === 'siswa_smk' ? 'PKL' : 'MAGANG');
                                    $prodiName = $rot->registration?->practiceDetail?->studyProgram?->name ?? $rot->registration?->applicantProfile?->study_program ?? '-';
                                    $jumlahPeserta = max(1, (int) ($rot->registration?->practiceDetail?->jumlah_peserta ?? 1));
                                @endphp
                                <x-ui.table-row class="hover:bg-slate-50/80">
                                    <x-ui.table-cell>
                                        <div class="space-y-0.5">
                                            <div class="font-medium text-slate-900">
                                                {{ $rot->registration?->user?->name ?? 'Peserta' }}
                                            </div>
                                            <div class="text-xs font-mono text-slate-500">
                                                {{ $rot->registration?->registration_number }} &bull; {{ $rot->registration?->applicantProfile?->institution_name ?? '-' }}
                                            </div>
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="space-y-0.5">
                                            <div class="flex items-center gap-1.5">
                                                <x-ui.badge variant="{{ $jenisProg === 'PKL' ? 'warning' : 'info' }}" class="text-xs">
                                                    {{ $jenisProg }}
                                                </x-ui.badge>
                                                <span class="text-xs font-medium text-slate-800">{{ $prodiName }}</span>
                                            </div>
                                            <div class="text-xs text-slate-600">
                                                {{ $jumlahPeserta }} Peserta
                                            </div>
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <div class="space-y-0.5">
                                            <div class="font-semibold text-xs text-slate-900">
                                                {{ $rot->departmentLabel() ?? '-' }}
                                            </div>
                                            <div class="text-xs text-slate-600">
                                                Tanpa Jaksa Pembimbing &bull; Penempatan Bidang / Subbagian
                                            </div>
                                        </div>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell>
                                        <span class="text-xs font-semibold text-slate-800">
                                            Putaran {{ $rot->rotation_round }}
                                        </span>
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-xs font-medium text-slate-700">
                                        {{ $rot->start_date?->format('d M Y') }} &ndash; {{ $rot->end_date?->format('d M Y') }}
                                    </x-ui.table-cell>
                                    <x-ui.table-cell class="text-right">
                                        @php
                                            $canFinishNonHukum = $rot->registration && in_array($rot->registration->status, ['disetujui', 'penempatan', 'berlangsung'], true);
                                        @endphp
                                        <div class="inline-flex w-[224px] flex-col gap-1.5 text-left">
                                            <x-ui.button
                                                variant="outline"
                                                size="xs"
                                                type="button"
                                                class="w-full justify-center"
                                                data-manual-reg-id="{{ $rot->registration_id }}"
                                                data-manual-mode="non-hukum"
                                                title="Rolling / Pindah Bidang"
                                            >
                                                <x-ui.icon name="refresh" class="h-3 w-3 shrink-0" />
                                                <span>Rotasi / Pindah Bidang</span>
                                            </x-ui.button>
                                            <div class="grid {{ $canFinishNonHukum ? 'grid-cols-2' : 'grid-cols-1' }} gap-1.5">
                                                <form
                                                    id="complete-nonhukum-rot-{{ $rot->id }}"
                                                    action="{{ route('admin.placements.complete', $rot) }}"
                                                    method="POST"
                                                >
                                                    @csrf
                                                    <x-ui.button
                                                        variant="secondary"
                                                        size="xs"
                                                        type="button"
                                                        class="w-full justify-center"
                                                        data-confirm-target="#complete-nonhukum-rot-{{ $rot->id }}"
                                                        data-confirm-title="Selesaikan Penempatan Bidang"
                                                        data-confirm-message="Apakah Anda yakin ingin menyelesaikan penempatan bidang Putaran {{ $rot->rotation_round }} peserta {{ $rot->registration?->user?->name ?? '' }}?"
                                                        data-confirm-text="Ya, Selesai Putaran"
                                                        data-confirm-variant="primary"
                                                        onclick="window.confirmAction(this)"
                                                        title="Selesaikan Penempatan Putaran Ini"
                                                    >
                                                        <x-ui.icon name="check" class="h-3 w-3 shrink-0" />
                                                        <span>Selesai Putaran</span>
                                                    </x-ui.button>
                                                </form>
                                                @if ($canFinishNonHukum)
                                                    <form
                                                        id="finish-internship-nonhukum-{{ $rot->registration_id }}"
                                                        action="{{ route('admin.placements.finish-internship', $rot->registration) }}"
                                                        method="POST"
                                                    >
                                                        @csrf
                                                        <x-ui.button
                                                            variant="default"
                                                            size="xs"
                                                            type="button"
                                                            class="w-full justify-center bg-[#0F3E2C] hover:bg-[#14533a] text-white"
                                                            data-confirm-target="#finish-internship-nonhukum-{{ $rot->registration_id }}"
                                                            data-confirm-title="Selesai Program Magang"
                                                            data-confirm-message="Apakah Anda yakin ingin menandai peserta {{ $rot->registration?->user?->name ?? '' }} telah menyelesaikan seluruh program magang?"
                                                            data-confirm-text="Ya, Selesai Magang"
                                                            data-confirm-variant="primary"
                                                            onclick="window.confirmAction(this)"
                                                            title="Tandai Selesai Seluruh Program Magang"
                                                        >
                                                            <x-ui.icon name="check-circle" class="h-3 w-3 shrink-0" />
                                                            <span>Selesai Magang</span>
                                                        </x-ui.button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @empty
                                <x-ui.table-row>
                                    <x-ui.table-cell colspan="6" class="py-8 text-center text-slate-600">
                                        <p class="text-sm font-medium text-slate-700">Belum ada penempatan bidang Non-Hukum &amp; SMA/SMK yang sedang aktif.</p>
                                        <p class="text-xs text-slate-600">Klik <strong>Pilih Bidang</strong> pada tabel antrean di atas untuk menempatkan peserta ke Bidang / Subbagian.</p>
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @endforelse
                        </x-ui.table-body>
                    </x-ui.table>
                </div>
            </x-ui.card>

            <!-- Tab 2 Section 4: Riwayat Rolling Bidang Selesai: Non-Hukum & SMA/SMK -->
            @if ($completedNonHukumRotations->isNotEmpty())
                <x-ui.card class="overflow-hidden border border-slate-200/80">
                    <x-ui.card-header class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <x-ui.card-title class="text-base font-semibold text-slate-900">
                                    Riwayat Rolling Bidang Selesai: Non-Hukum &amp; SMA/SMK
                                </x-ui.card-title>
                                <x-ui.card-description class="text-xs text-slate-600 mt-0.5">
                                    Riwayat perpindahan bidang peserta Non-Hukum &amp; SMA/SMK yang telah diselesaikan.
                                </x-ui.card-description>
                            </div>
                        </div>
                    </x-ui.card-header>

                    <div class="overflow-x-auto">
                        <x-ui.table>
                            <x-ui.table-header>
                                <x-ui.table-row>
                                    <x-ui.table-head>Peserta</x-ui.table-head>
                                    <x-ui.table-head>Bidang / Subbagian</x-ui.table-head>
                                    <x-ui.table-head>Putaran</x-ui.table-head>
                                    <x-ui.table-head>Tipe Alokasi</x-ui.table-head>
                                    <x-ui.table-head>Periode</x-ui.table-head>
                                    <x-ui.table-head>Status</x-ui.table-head>
                                </x-ui.table-row>
                            </x-ui.table-header>
                            <x-ui.table-body>
                                @foreach ($completedNonHukumRotations as $comp)
                                    <x-ui.table-row class="hover:bg-slate-50/80">
                                        <x-ui.table-cell class="text-xs">
                                            <div class="font-medium text-slate-900">{{ $comp->registration?->user?->name ?? 'Peserta' }}</div>
                                            <div class="font-mono text-slate-600">{{ $comp->registration?->registration_number }}</div>
                                        </x-ui.table-cell>
                                        <x-ui.table-cell class="text-xs font-medium text-slate-900">
                                            <span>{{ $comp->departmentLabel() ?? '-' }}</span>
                                            <span class="block text-xs font-normal text-slate-600">Tanpa Jaksa Pembimbing</span>
                                        </x-ui.table-cell>
                                        <x-ui.table-cell class="text-xs">
                                            Putaran {{ $comp->rotation_round }}
                                        </x-ui.table-cell>
                                        <x-ui.table-cell>
                                            <x-ui.badge variant="secondary" class="text-xs uppercase">
                                                {{ $comp->assignment_type }}
                                            </x-ui.badge>
                                        </x-ui.table-cell>
                                        <x-ui.table-cell class="text-xs text-slate-600">
                                            {{ $comp->start_date?->format('d M Y') }} &ndash; {{ $comp->end_date?->format('d M Y') }}
                                        </x-ui.table-cell>
                                        <x-ui.table-cell>
                                            <x-ui.badge variant="secondary" class="text-xs text-slate-700">
                                                {{ $comp->statusLabel() }}
                                            </x-ui.badge>
                                        </x-ui.table-cell>
                                    </x-ui.table-row>
                                @endforeach
                            </x-ui.table-body>
                        </x-ui.table>
                    </div>

                    @if ($completedNonHukumRotations->hasPages())
                        <div class="px-6 py-4 border-t border-slate-100">
                            {{ $completedNonHukumRotations->links() }}
                        </div>
                    @endif
                </x-ui.card>
            @endif
        </div>

        <!-- Modal Dialog 1: Penetapan Acak Jaksa Pembimbing (Magang Hukum) -->
        <x-ui.dialog
            id="dialog-random-picker"
            maxWidth="max-w-3xl"
            title="Penetapan Acak Jaksa Pembimbing (Magang Hukum)"
            description="Acak rekomendasi Jaksa Pembimbing secara otomatis lalu sesuaikan atau pilih langsung Jaksa per peserta sebelum menyimpan."
        >
            <form id="form-random-picker" action="{{ route('admin.placements.random-picker') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="hukum_only" value="1">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs space-y-1.5">
                    <p class="font-semibold text-slate-900 flex items-center gap-1.5">
                        <x-ui.icon name="info" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Ketentuan Pemilihan Jaksa Tanpa Pengulangan &amp; Rotasi Magang Hukum:</span>
                    </p>
                    <ul class="list-disc list-inside space-y-1 text-slate-600">
                        <li>Rotasi Jaksa 2 mingguan (pengacakan maupun otomatis) <strong>berlaku khusus bagi peserta Magang Hukum (S1)</strong> di antrean siap penempatan.</li>
                        <li>Peserta <strong>Magang/PKL Non-Hukum &amp; SMA/SMK (S1/D3/D4)</strong> ditempatkan/diputar manual antar Bidang melalui modal <strong>Penempatan Manual</strong> tanpa Jaksa Pembimbing.</li>
                        <li>Klik <strong>Acak Rekomendasi Jaksa (Otomatis)</strong> untuk mengisi pasangan bebas bentrok &amp; non-ulang (1 Jaksa maksimal 1 anak magang), lalu ubah dropdown per anak sesuai kebutuhan Admin.</li>
                    </ul>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <x-ui.label for="picker_start_date" :required="true">Tanggal Mulai Rotasi</x-ui.label>
                        <x-ui.input
                            type="date"
                            id="picker_start_date"
                            name="start_date"
                            value="{{ now()->toDateString() }}"
                            required
                        />
                    </div>
                    <div class="space-y-1.5">
                        <x-ui.label for="picker_duration" :required="true">Durasi Rotasi (Hari)</x-ui.label>
                        <x-ui.input
                            type="number"
                            id="picker_duration"
                            name="duration_days"
                            value="14"
                            inputmode="numeric"
                            data-input-guard="integer"
                            step="1"
                            min="1"
                            max="60"
                            required
                        />
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-800">
                            Daftar Antrean Magang Hukum ({{ $pickerHukumRegistrations->count() }} Peserta)
                        </span>
                        <div class="flex items-center gap-2">
                            <x-ui.button
                                variant="outline"
                                size="sm"
                                type="button"
                                id="btn-reset-picker-assignments"
                            >
                                Reset Pilihan
                            </x-ui.button>
                            <x-ui.button
                                variant="secondary"
                                size="sm"
                                type="button"
                                id="btn-shuffle-picker-recommendations"
                                :disabled="$pickerHukumRegistrations->isEmpty()"
                            >
                                <x-ui.icon name="refresh" class="h-3.5 w-3.5 mr-1" />
                                Acak Rekomendasi Jaksa (Otomatis)
                            </x-ui.button>
                        </div>
                    </div>

                    <div id="picker-duplicate-warning" class="hidden rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                        Perhatian: Jaksa yang sama terpilih untuk lebih dari satu peserta. Sesuai aturan, 1 Jaksa hanya dapat mengampu maksimal 1 peserta aktif.
                    </div>

                    @if ($pickerHukumRegistrations->isEmpty())
                        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/70 p-4 text-center text-xs text-slate-600">
                            Belum ada peserta Magang Hukum di antrean siap penempatan saat ini.
                        </div>
                    @else
                        <div class="max-h-64 overflow-x-auto overflow-y-auto rounded-lg border border-slate-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600 border-b border-slate-200">
                                    <tr>
                                        <th class="px-3 py-2 w-8 text-center">Ikut</th>
                                        <th class="px-3 py-2">Peserta Magang Hukum</th>
                                        <th class="px-3 py-2">Jaksa Pembimbing</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($pickerHukumRegistrations as $pReg)
                                        @php
                                            $historyJaksaIds = $pReg->rotations->pluck('jaksa_id')->filter()->unique()->values()->all();
                                            $historyJaksaLookup = array_flip($historyJaksaIds);
                                        @endphp
                                        <tr>
                                            <td class="px-3 py-2.5 text-center align-top">
                                                <input
                                                    type="checkbox"
                                                    name="selected_registrations[]"
                                                    value="{{ $pReg->id }}"
                                                    data-reg-id="{{ $pReg->id }}"
                                                    aria-label="Ikutkan {{ $pReg->user?->name ?? 'Mahasiswa' }}"
                                                    class="picker-include-checkbox h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C]"
                                                    checked
                                                />
                                            </td>
                                            <td class="px-3 py-2.5 align-top">
                                                <div class="font-semibold text-slate-900">{{ $pReg->user?->name ?? 'Mahasiswa' }}</div>
                                                <div class="font-mono text-xs text-slate-600">{{ $pReg->registration_number }}</div>
                                            </td>
                                            <td class="px-3 py-2.5 align-top">
                                                <select
                                                    id="picker_assignment_{{ $pReg->id }}"
                                                    name="assignments[{{ $pReg->id }}]"
                                                    data-reg-id="{{ $pReg->id }}"
                                                    data-history-jaksas="{{ json_encode($historyJaksaIds) }}"
                                                    class="picker-assignment-select w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                                                >
                                                    <option value="">-- Acak Otomatis saat Simpan --</option>
                                                    @foreach ($activeJaksas as $aj)
                                                        @php
                                                            $rem = $aj->remaining_capacity;
                                                            $isFull = $rem <= 0;
                                                            $wasMentor = isset($historyJaksaLookup[$aj->id]);
                                                        @endphp
                                                        <option
                                                            value="{{ $aj->id }}"
                                                            data-remaining="{{ $rem }}"
                                                            {{ $isFull ? 'disabled' : '' }}
                                                        >
                                                            {{ $aj->name }} ({{ $aj->department_label }}){{ $wasMentor ? ' [Pernah Membimbing]' : '' }}{{ $isFull ? ' (Penuh)' : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-ui.button variant="outline" size="sm" type="button" onclick="window.closeDialog('dialog-random-picker')">
                        Batal
                    </x-ui.button>
                    <x-ui.button variant="default" size="sm" type="submit" class="bg-[#0F3E2C] hover:bg-[#14533a] text-white">
                        <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                        Simpan &amp; Proses Penempatan
                    </x-ui.button>
                </div>
            </form>
        </x-ui.dialog>

        <!-- Modal Dialog 2: Penempatan Manual (Jaksa untuk Magang Hukum / Rotasi Bidang untuk Non-Hukum & SMA/SMK) -->
        <x-ui.dialog
            id="dialog-manual-placement"
            title="Penempatan Manual & Rotasi Bidang"
            description="Tetapkan Jaksa Pembimbing untuk peserta Magang Hukum, atau tempatkan/rotasi manual peserta Magang/PKL Non-Hukum &amp; SMA/SMK antar Bidang."
        >
            <form
                id="form-manual-placement"
                action="{{ $manualPlacementRegistrations->isNotEmpty() ? route('admin.placements.manual', $manualPlacementRegistrations->first()) : route('admin.placements.manual.store') }}"
                method="POST"
                class="space-y-4"
            >
                @csrf

                <div class="space-y-1.5">
                    <x-ui.label for="manual_registration_id" :required="true">Pilih Peserta Magang / PKL</x-ui.label>
                    <select
                        id="manual_registration_id"
                        name="registration_id"
                        required
                        class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm shadow-xs transition-colors focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                    >
                        @if ($manualPlacementRegistrations->isEmpty())
                            <option value="" data-is-hukum="1" data-action="{{ route('admin.placements.manual.store') }}" data-current-department="" data-current-department-label="">
                                -- Tidak ada peserta Magang / PKL di antrean atau penempatan aktif --
                            </option>
                        @else
                            @foreach ($manualPlacementRegistrations as $reg)
                                @php
                                    $isHukumReg = $reg->isHukumMagang();
                                    $defaultDeptEnd = $reg->period?->internship_end_date?->toDateString() ?? now()->addDays(30)->toDateString();
                                    $currentDept = $activeDepartmentByRegistration[$reg->id] ?? '';
                                    $currentDeptLabel = $activeDepartmentLabelByRegistration[$reg->id] ?? '';
                                @endphp
                                <option
                                    value="{{ $reg->id }}"
                                    data-is-hukum="{{ $isHukumReg ? '1' : '0' }}"
                                    data-action="{{ route('admin.placements.manual', $reg) }}"
                                    data-default-end-date="{{ $defaultDeptEnd }}"
                                    data-current-department="{{ $currentDept }}"
                                    data-current-department-label="{{ $currentDeptLabel }}"
                                >
                                    {{ $reg->registration_number }} &bull; {{ $reg->user?->name ?? 'Peserta' }} ({{ $reg->category?->name ?? 'Magang' }}){{ $currentDeptLabel ? ' [Aktif: '.$currentDeptLabel.']' : '' }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <!-- Pilihan 1: Jaksa Pembimbing (Khusus Magang Hukum) -->
                <div id="manual-jaksa-wrapper" class="space-y-1.5">
                    <x-ui.label for="manual_jaksa_id" :required="true">Pilih Jaksa Pembimbing</x-ui.label>
                    <select
                        id="manual_jaksa_id"
                        name="jaksa_id"
                        class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm shadow-xs transition-colors focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                    >
                        <option value="">-- Pilih Jaksa Pembimbing --</option>
                        @foreach ($activeJaksas as $aj)
                            @php
                                $cap = min(\App\Models\JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $aj->max_mentee_capacity));
                                $rem = $aj->remaining_capacity;
                                $isFull = $rem <= 0;
                            @endphp
                            <option value="{{ $aj->id }}" {{ $isFull ? 'disabled' : '' }}>
                                {{ $aj->name }} ({{ $aj->department_label }}) &bull; Sisa Kapasitas: {{ $rem }} / {{ $cap }}{{ $isFull ? ' (Penuh)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Pilihan 2: Bidang / Subbagian (Khusus Magang/PKL Non-Hukum & SMA/SMK) -->
                <div id="manual-department-wrapper" class="space-y-2 hidden">
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 space-y-1">
                        <p>Peserta Magang/PKL Non-Hukum &amp; SMA/SMK ditempatkan langsung pada Bidang/Subbagian tanpa Jaksa Pembimbing.</p>
                        <p id="manual-current-dept-note" class="hidden font-semibold text-amber-950"></p>
                    </div>
                    <div class="space-y-1.5">
                        <x-ui.label for="manual_department" :required="true">Pilih Bidang / Subbagian Penempatan</x-ui.label>
                        <select
                            id="manual_department"
                            name="department"
                            disabled
                            class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm shadow-xs transition-colors focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">-- Pilih Bidang / Subbagian --</option>
                            @php
                                $departmentDropdownItems = $nonHukumDepartmentStats
                                    ?? collect($departmentOptions ?? \App\Models\Department::activeOptionsWithFallback())
                                        ->map(fn ($lbl) => ['label' => $lbl, 'target_quota' => 0, 'active_count' => 0, 'needed_count' => 0])
                                        ->all();
                            @endphp
                            @foreach ($departmentDropdownItems as $deptKey => $deptStat)
                                @php
                                    $deptLabel = $deptStat['label'];
                                    $targetQuota = (int) ($deptStat['target_quota'] ?? 0);
                                    $activeCount = (int) ($deptStat['active_count'] ?? 0);
                                    $neededCount = (int) ($deptStat['needed_count'] ?? 0);

                                    if ($targetQuota > 0) {
                                        $needSummary = $neededCount > 0 ? "butuh {$neededCount}" : 'terpenuhi';
                                        $optionText = "{$deptLabel}: {$activeCount}/{$targetQuota} terisi ({$needSummary})";
                                    } elseif ($activeCount > 0) {
                                        $optionText = "{$deptLabel}: {$activeCount} aktif (fleksibel)";
                                    } else {
                                        $optionText = $deptLabel;
                                    }
                                @endphp
                                <option value="{{ $deptKey }}">{{ $optionText }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-slate-600">Urutan bidang diprioritaskan berdasarkan kebutuhan peserta terbanyak.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <x-ui.label for="manual_start_date" :required="true">Tanggal Mulai</x-ui.label>
                        <x-ui.input
                            type="date"
                            id="manual_start_date"
                            name="start_date"
                            value="{{ now()->toDateString() }}"
                            required
                        />
                    </div>
                    <div class="space-y-1.5">
                        <x-ui.label for="manual_end_date" :required="true">Tanggal Selesai</x-ui.label>
                        <x-ui.input
                            type="date"
                            id="manual_end_date"
                            name="end_date"
                            data-date-min-from="#manual_start_date"
                            value="{{ now()->addDays(14)->toDateString() }}"
                            required
                        />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="manual_notes">Catatan Penempatan (Opsional)</x-ui.label>
                    <x-ui.textarea
                        id="manual_notes"
                        name="notes"
                        rows="2"
                        maxlength="1000"
                        placeholder="Catatan penugasan atau deskripsi tugas pada bidang terkait..."
                    ></x-ui.textarea>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-ui.button variant="outline" size="sm" type="button" onclick="window.closeDialog('dialog-manual-placement')">
                        Batal
                    </x-ui.button>
                    <x-ui.button variant="default" size="sm" type="submit" id="btn-submit-manual-placement" class="bg-[#0F3E2C] hover:bg-[#14533a] text-white" :disabled="$manualPlacementRegistrations->isEmpty()">
                        <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                        Simpan Penempatan
                    </x-ui.button>
                </div>
            </form>
        </x-ui.dialog>
    </div>

    <script>
        (function () {
            const tabContainer = document.getElementById('placement-tab-bar');
            const tabHukumBtn = document.getElementById('tab-btn-hukum');
            const tabNonHukumBtn = document.getElementById('tab-btn-non-hukum');
            const tabHukumPanel = document.getElementById('placement-tab-hukum');
            const tabNonHukumPanel = document.getElementById('placement-tab-non-hukum');
            const tabFeedbackEl = document.getElementById('placement-tab-feedback');
            const headerRandomPickerWrapper = document.getElementById('header-random-picker-wrapper');
            const placementTabs = [tabHukumBtn, tabNonHukumBtn].filter(Boolean);
            let currentActivePlacementTab = (tabContainer && tabContainer.dataset.activeTab) ? tabContainer.dataset.activeTab : 'hukum';
            let tabSyncRequestSeq = 0;

            function setTabFeedback(type, message) {
                if (!tabFeedbackEl) return;

                if (!type || !message) {
                    tabFeedbackEl.textContent = '';
                    tabFeedbackEl.className = 'hidden rounded-lg border px-3 py-2 text-xs font-medium';
                    tabFeedbackEl.setAttribute('role', 'status');
                    return;
                }

                if (type === 'error') {
                    tabFeedbackEl.className = 'rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800';
                    tabFeedbackEl.setAttribute('role', 'alert');
                } else {
                    tabFeedbackEl.className = 'rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700';
                    tabFeedbackEl.setAttribute('role', 'status');
                }
                tabFeedbackEl.textContent = message;
            }

            function setTabButtonsLoading(isLoading) {
                if (tabContainer) {
                    tabContainer.setAttribute('aria-busy', isLoading ? 'true' : 'false');
                }

                placementTabs.forEach(function (btn) {
                    btn.disabled = isLoading;
                    btn.classList.toggle('opacity-70', isLoading);
                    btn.classList.toggle('cursor-wait', isLoading);
                });
            }

            function applyTabVisualState(btn, active) {
                if (!btn) return;
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
                btn.setAttribute('tabindex', active ? '0' : '-1');
                if (active) {
                    btn.classList.add('border-[#0F3E2C]', 'bg-emerald-50/60', 'text-[#0F3E2C]', 'ring-1', 'ring-[#0F3E2C]/20', 'shadow-xs');
                    btn.classList.remove('border-slate-200', 'bg-white', 'text-slate-600', 'hover:bg-slate-50', 'hover:border-slate-300');
                } else {
                    btn.classList.remove('border-[#0F3E2C]', 'bg-emerald-50/60', 'text-[#0F3E2C]', 'ring-1', 'ring-[#0F3E2C]/20', 'shadow-xs');
                    btn.classList.add('border-slate-200', 'bg-white', 'text-slate-600', 'hover:bg-slate-50', 'hover:border-slate-300');
                }
            }

            window.switchPlacementTab = function (tab) {
                const normalized = tab === 'non-hukum' ? 'non-hukum' : 'hukum';
                currentActivePlacementTab = normalized;

                if (tabHukumPanel) {
                    tabHukumPanel.classList.toggle('hidden', normalized !== 'hukum');
                }
                if (tabNonHukumPanel) {
                    tabNonHukumPanel.classList.toggle('hidden', normalized !== 'non-hukum');
                }
                if (headerRandomPickerWrapper) {
                    headerRandomPickerWrapper.classList.toggle('hidden', normalized !== 'hukum');
                }

                applyTabVisualState(tabHukumBtn, normalized === 'hukum');
                applyTabVisualState(tabNonHukumBtn, normalized === 'non-hukum');

                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

                if (window.fetch) {
                    const requestSeq = ++tabSyncRequestSeq;
                    const focusedBeforeDisable = placementTabs.includes(document.activeElement);
                    let hadError = false;

                    setTabButtonsLoading(true);
                    setTabFeedback('loading', 'Menyimpan pilihan tab...');

                    Promise.resolve()
                        .then(function () {
                            return window.fetch("{{ route('admin.placements.tab') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken || '',
                                    'Accept': 'application/json',
                                },
                                body: JSON.stringify({ tab: normalized }),
                            });
                        })
                        .then(async function (response) {
                            if (!response || !response.ok) {
                                let serverMessage = '';
                                if (response) {
                                    try {
                                        const payload = await response.json();
                                        serverMessage = payload && payload.message ? payload.message : '';
                                    } catch (e) {
                                        serverMessage = '';
                                    }
                                }
                                const statusCode = response ? response.status : 'unknown';
                                throw new Error(serverMessage || 'Gagal menyimpan preferensi tab penempatan (HTTP ' + statusCode + ').');
                            }
                        })
                        .catch(function (error) {
                            if (requestSeq !== tabSyncRequestSeq) return;
                            hadError = true;
                            const message = error && error.message
                                ? error.message
                                : 'Gagal menyinkronkan tab penempatan. Silakan coba lagi.';
                            setTabFeedback('error', message);
                        })
                        .finally(function () {
                            if (requestSeq !== tabSyncRequestSeq) return;
                            setTabButtonsLoading(false);
                            if (!hadError) {
                                setTabFeedback(null, '');
                            }
                            if (focusedBeforeDisable || document.activeElement === document.body) {
                                const activeTabBtn = normalized === 'non-hukum' ? tabNonHukumBtn : tabHukumBtn;
                                if (activeTabBtn) {
                                    activeTabBtn.focus();
                                }
                            }
                        });
                }
            };

            placementTabs.forEach(function (tabBtn, index) {
                tabBtn.addEventListener('keydown', function (event) {
                    let nextIndex = null;
                    if (event.key === 'ArrowRight') {
                        nextIndex = (index + 1) % placementTabs.length;
                    } else if (event.key === 'ArrowLeft') {
                        nextIndex = (index - 1 + placementTabs.length) % placementTabs.length;
                    } else if (event.key === 'Home') {
                        nextIndex = 0;
                    } else if (event.key === 'End') {
                        nextIndex = placementTabs.length - 1;
                    }

                    if (nextIndex === null) return;
                    event.preventDefault();
                    const nextBtn = placementTabs[nextIndex];
                    const targetTab = nextBtn && nextBtn.id === 'tab-btn-non-hukum' ? 'non-hukum' : 'hukum';
                    window.switchPlacementTab(targetTab);
                    if (nextBtn && !nextBtn.disabled) {
                        nextBtn.focus();
                    }
                });
            });

            const form = document.getElementById('form-manual-placement');
            const regSelect = document.getElementById('manual_registration_id');
            const jaksaWrapper = document.getElementById('manual-jaksa-wrapper');
            const jaksaSelect = document.getElementById('manual_jaksa_id');
            const deptWrapper = document.getElementById('manual-department-wrapper');
            const deptSelect = document.getElementById('manual_department');
            const currentDeptNote = document.getElementById('manual-current-dept-note');
            const startInput = document.getElementById('manual_start_date');
            const endInput = document.getElementById('manual_end_date');
            const submitManualBtn = document.getElementById('btn-submit-manual-placement');
            const openHeaderBtn = document.getElementById('btn-open-manual-placement');

            function addDaysIso(isoDate, days) {
                if (!isoDate) return '';
                const d = new window.Date(isoDate + 'T00:00:00');
                if (Number.isNaN(d.getTime())) return '';
                d.setDate(d.getDate() + days);
                return d.toISOString().slice(0, 10);
            }

            function filterManualRegistrationOptions(modeFilter, targetRegId) {
                if (!regSelect) return;

                const normalizedFilter = modeFilter === 'hukum' || modeFilter === 'non-hukum' ? modeFilter : 'all';
                let firstEligibleValue = null;
                let hasExactMatch = false;

                Array.from(regSelect.options).forEach(function (opt) {
                    if (!opt.value) {
                        opt.hidden = false;
                        opt.disabled = false;
                        return;
                    }

                    const isHukumOpt = opt.dataset.isHukum === '1';
                    let visible = true;
                    if (normalizedFilter === 'hukum') {
                        visible = isHukumOpt;
                    } else if (normalizedFilter === 'non-hukum') {
                        visible = !isHukumOpt;
                    }

                    if (targetRegId && String(opt.value) === String(targetRegId)) {
                        visible = true;
                        hasExactMatch = true;
                    }

                    opt.hidden = !visible;
                    opt.disabled = !visible;

                    if (visible && firstEligibleValue === null) {
                        firstEligibleValue = opt.value;
                    }
                });

                if (targetRegId && hasExactMatch) {
                    regSelect.value = String(targetRegId);
                } else if (firstEligibleValue !== null) {
                    regSelect.value = firstEligibleValue;
                } else {
                    regSelect.value = '';
                }

                if (submitManualBtn) {
                    submitManualBtn.disabled = !regSelect.value;
                }
            }

            function syncManualPlacementFields(resetEndDate) {
                if (!regSelect || !form) return;

                const selected = regSelect.options[regSelect.selectedIndex];
                if (!selected || !selected.value) {
                    const fallbackNonHukum = currentActivePlacementTab === 'non-hukum';
                    if (jaksaWrapper && jaksaSelect) {
                        jaksaWrapper.classList.toggle('hidden', fallbackNonHukum);
                        jaksaSelect.disabled = true;
                        jaksaSelect.required = false;
                    }
                    if (deptWrapper && deptSelect) {
                        deptWrapper.classList.toggle('hidden', !fallbackNonHukum);
                        deptSelect.disabled = true;
                        deptSelect.required = false;
                    }
                    if (currentDeptNote) {
                        currentDeptNote.textContent = '';
                        currentDeptNote.classList.add('hidden');
                    }
                    if (endInput) {
                        endInput.required = !fallbackNonHukum;
                        if (typeof window.syncDateMin === 'function') {
                            window.syncDateMin(endInput);
                        }
                    }
                    if (submitManualBtn) {
                        submitManualBtn.disabled = true;
                    }
                    return;
                }

                if (submitManualBtn) {
                    submitManualBtn.disabled = false;
                }

                const isHukum = selected.dataset.isHukum !== '0';
                const isNonHukum = !isHukum;
                const currentDept = selected.dataset.currentDepartment || '';
                const currentDeptLabel = selected.dataset.currentDepartmentLabel || currentDept;
                if (selected.dataset.action) {
                    form.action = selected.dataset.action;
                }

                if (endInput) {
                    endInput.required = !isNonHukum;
                }

                if (jaksaWrapper && jaksaSelect) {
                    jaksaWrapper.classList.toggle('hidden', !isHukum);
                    jaksaSelect.disabled = !isHukum;
                    jaksaSelect.required = isHukum;
                    if (!isHukum) {
                        jaksaSelect.value = '';
                    }
                }

                if (deptWrapper && deptSelect) {
                    deptWrapper.classList.toggle('hidden', isHukum);
                    deptSelect.disabled = isHukum;
                    deptSelect.required = !isHukum;
                    if (isHukum) {
                        deptSelect.value = '';
                    }
                    if (currentDeptNote) {
                        if (!isHukum && currentDeptLabel) {
                            currentDeptNote.textContent = 'Bidang aktif saat ini: ' + currentDeptLabel + ' (pilih bidang tujuan baru untuk rolling manual).';
                            currentDeptNote.classList.remove('hidden');
                        } else {
                            currentDeptNote.textContent = '';
                            currentDeptNote.classList.add('hidden');
                        }
                    }
                }

                if (resetEndDate && startInput && endInput) {
                    if (isHukum) {
                        endInput.value = addDaysIso(startInput.value, 14);
                    } else if (selected.dataset.defaultEndDate && selected.dataset.defaultEndDate >= startInput.value) {
                        endInput.value = selected.dataset.defaultEndDate;
                    } else {
                        endInput.value = addDaysIso(startInput.value, 30);
                    }
                }

                if (endInput && typeof window.syncDateMin === 'function') {
                    window.syncDateMin(endInput);
                }
            }

            window.openManualPlacementModal = function (regId, regLabel, isHukum, currentDept, modeFilter) {
                const resolvedMode = modeFilter || (isHukum === true ? 'hukum' : (isHukum === false ? 'non-hukum' : currentActivePlacementTab));
                filterManualRegistrationOptions(resolvedMode, regId || null);
                syncManualPlacementFields(true);
                window.openDialog('dialog-manual-placement');
            };

            if (regSelect) {
                regSelect.addEventListener('change', function () {
                    syncManualPlacementFields(true);
                });
            }

            if (startInput) {
                startInput.addEventListener('change', function () {
                    syncManualPlacementFields(true);
                });
            }

            if (openHeaderBtn) {
                openHeaderBtn.addEventListener('click', function () {
                    window.openManualPlacementModal(null, null, null, '', currentActivePlacementTab);
                });
            }

            document.querySelectorAll('[data-manual-reg-id]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const regId = btn.dataset.manualRegId;
                    const mode = btn.dataset.manualMode || currentActivePlacementTab;
                    window.openManualPlacementModal(regId, null, mode === 'hukum', '', mode);
                });
            });

            filterManualRegistrationOptions(currentActivePlacementTab, null);
            syncManualPlacementFields(false);

            // Semi-Automatic Random Picker JS
            const shuffleBtn = document.getElementById('btn-shuffle-picker-recommendations');
            const resetPickerBtn = document.getElementById('btn-reset-picker-assignments');
            const duplicateWarning = document.getElementById('picker-duplicate-warning');
            const pickerSelects = Array.from(document.querySelectorAll('.picker-assignment-select'));
            const pickerCheckboxes = Array.from(document.querySelectorAll('.picker-include-checkbox'));

            function refreshPickerDuplicateWarning() {
                if (!duplicateWarning) return;
                const seen = new window.Set();
                let hasDuplicate = false;

                pickerSelects.forEach(function (sel) {
                    if (sel.disabled || !sel.value) return;
                    if (seen.has(sel.value)) {
                        hasDuplicate = true;
                    }
                    seen.add(sel.value);
                });

                duplicateWarning.classList.toggle('hidden', !hasDuplicate);
            }

            pickerCheckboxes.forEach(function (cb) {
                cb.addEventListener('change', function () {
                    const regId = cb.dataset.regId;
                    const sel = document.getElementById('picker_assignment_' + regId);
                    if (sel) {
                        sel.disabled = !cb.checked;
                        if (!cb.checked) {
                            sel.value = '';
                        }
                    }
                    refreshPickerDuplicateWarning();
                });
            });

            pickerSelects.forEach(function (sel) {
                sel.addEventListener('change', refreshPickerDuplicateWarning);
            });

            if (resetPickerBtn) {
                resetPickerBtn.addEventListener('click', function () {
                    pickerSelects.forEach(function (sel) {
                        sel.value = '';
                    });
                    refreshPickerDuplicateWarning();
                });
            }

            if (shuffleBtn) {
                shuffleBtn.addEventListener('click', function () {
                    const usedJaksaIds = new window.Set();

                    pickerSelects.forEach(function (sel) {
                        if (sel.disabled) return;

                        let history = [];
                        try {
                            history = JSON.parse(sel.dataset.historyJaksas || '[]').map(String);
                        } catch (e) {
                            history = [];
                        }
                        const historySet = new window.Set(history);

                        const eligibleOptions = Array.from(sel.options).filter(function (opt) {
                            if (!opt.value || opt.disabled) return false;
                            if (usedJaksaIds.has(opt.value)) return false;
                            return !historySet.has(String(opt.value));
                        });

                        if (eligibleOptions.length === 0) {
                            sel.value = '';
                            return;
                        }

                        const chosen = eligibleOptions[Math.floor(Math.random() * eligibleOptions.length)];
                        sel.value = chosen.value;
                        usedJaksaIds.add(chosen.value);
                    });

                    refreshPickerDuplicateWarning();
                });
            }

            document.querySelectorAll('[data-progress-width]').forEach(function (el) {
                const width = Number(el.dataset.progressWidth);
                if (!Number.isNaN(width)) {
                    el.style.width = `${Math.max(0, Math.min(100, width))}%`;
                }
            });
        })();
    </script>
</x-admin-layout>
