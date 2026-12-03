<x-admin-layout title="Master Periode & Kuota FCFS" breadcrumb="Periode & Kuota">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="calendar" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Master Periode & Kuota FCFS</span>
                </h1>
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

        <!-- Summary Bento Mini-Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Periode</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalPeriods }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="calendar" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Periode Aktif</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">
                        {{ $activePeriods }}
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Kapasitas</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">
                        {{ $totalCapacity }} <span class="text-xs font-normal text-slate-600">kuota</span>
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="users" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kuota Terisi</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">
                        {{ $totalFilled }} <span class="text-xs font-normal text-slate-600">pendaftar</span>
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-check" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Periods List (Bento Card per Gelombang) -->
        <div class="space-y-4">
            @forelse ($periods as $period)
                @php
                    $now = now();
                    $regStart = $period->registration_start_at;
                    $regEnd = $period->registration_end_at;
                    $internStart = $period->internship_start_date ? \Carbon\Carbon::parse($period->internship_start_date) : null;
                    $internEnd = $period->internship_end_date ? \Carbon\Carbon::parse($period->internship_end_date) : null;

                    if (! $regStart || ! $regEnd || ! $internStart || ! $internEnd) {
                        $timelineBadge = ['label' => 'Jadwal Belum Lengkap', 'variant' => 'outline'];
                    } elseif ($now->lt($regStart)) {
                        $timelineBadge = ['label' => 'Akan Datang', 'variant' => 'secondary'];
                    } elseif ($now->between($regStart, $regEnd)) {
                        $timelineBadge = ['label' => 'Pendaftaran Dibuka', 'variant' => 'success'];
                    } elseif ($now->between($regEnd, $internStart)) {
                        $timelineBadge = ['label' => 'Verifikasi & Seleksi', 'variant' => 'warning'];
                    } elseif ($now->between($internStart, $internEnd)) {
                        $timelineBadge = ['label' => 'Magang Berjalan', 'variant' => 'info'];
                    } else {
                        $timelineBadge = ['label' => 'Selesai', 'variant' => 'outline'];
                    }

                    $limitedQuotas = $period->quotas->filter(fn ($q) => $q->category?->hasQuotaLimit() ?? false);
                    $totalPeriodCapacity = $limitedQuotas->sum('capacity');
                    $totalPeriodFilled = $limitedQuotas->sum('filled');
                    $totalPeriodRemaining = max(0, $totalPeriodCapacity - $totalPeriodFilled);
                    $periodPercentage = $totalPeriodCapacity > 0 ? round(($totalPeriodFilled / $totalPeriodCapacity) * 100) : 0;
                @endphp

                <x-ui.card class="overflow-visible border border-slate-200 shadow-xs">
                    <!-- Period Header Bar -->
                    <div class="p-5 rounded-t-xl border-b border-slate-200 bg-slate-50/50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-slate-900">
                                    {{ $period->name }}
                                </h2>
                                @if ($period->is_active)
                                    <x-ui.badge variant="success" class="gap-1.5">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600 inline-block"></span>
                                        Aktif
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge variant="destructive" class="gap-1.5">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-600 inline-block"></span>
                                        Tutup / Nonaktif
                                    </x-ui.badge>
                                @endif
                                <span class="text-xs font-medium text-slate-600">
                                    &bull; {{ $timelineBadge['label'] }}
                                </span>
                            </div>

                            <!-- Dates Info -->
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-xs text-slate-600">
                                <div class="flex items-center gap-1.5">
                                    <x-ui.icon name="clock" class="h-3.5 w-3.5 text-slate-600" />
                                    <span>Pendaftaran: <strong class="text-slate-700">{{ $period->registration_start_at?->translatedFormat('d M Y H:i') ?? '-' }}</strong> s.d. <strong class="text-slate-700">{{ $period->registration_end_at?->translatedFormat('d M Y H:i') ?? '-' }}</strong></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-ui.icon name="calendar" class="h-3.5 w-3.5 text-slate-600" />
                                    <span>Magang: <strong class="text-slate-700">{{ $internStart?->translatedFormat('d M Y') ?? '-' }}</strong> s.d. <strong class="text-slate-700">{{ $internEnd?->translatedFormat('d M Y') ?? '-' }}</strong></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-ui.icon name="file-text" class="h-3.5 w-3.5 text-slate-600" />
                                    <span>Pendaftaran Masuk (Siklus Aktif): <strong class="text-slate-700">{{ $period->active_registrations_count ?? $period->registrations_count }} berkas</strong></span>
                                    @if ($period->histories->isNotEmpty())
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-700">
                                            {{ $period->histories->count() }} arsip
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-ui.icon name="shield" class="h-3.5 w-3.5 text-[#0F3E2C]" />
                                    <span>Dual-Pool: <strong class="text-[#0F3E2C]">Hukum: {{ $period->kuota_hukum ?? 25 }}</strong> &bull; <strong class="text-amber-700">Non-Hukum &amp; SMA/SMK: {{ $period->kuota_non_hukum_sma ?? 25 }}</strong></span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions Buttons -->
                        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto shrink-0">
                            <!-- Toggle Active Status -->
                            <form action="{{ route('admin.periods.toggle-status', $period) }}" method="POST" class="inline">
                                @csrf
                                <button
                                    type="submit"
                                    aria-label="{{ $period->is_active ? 'Nonaktifkan gelombang ' . $period->name : 'Aktifkan gelombang ' . $period->name }}"
                                    title="{{ $period->is_active ? 'Klik untuk menonaktifkan gelombang' : 'Klik untuk mengaktifkan gelombang' }}"
                                    class="inline-flex min-h-11 min-w-11 sm:min-h-9 sm:min-w-9 sm:h-9 sm:w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors cursor-pointer"
                                >
                                    <x-ui.icon name="{{ $period->is_active ? 'toggle-right' : 'toggle-left' }}" class="h-5 w-5 {{ $period->is_active ? 'text-emerald-700' : 'text-slate-600' }}" />
                                </button>
                            </form>

                            <!-- Edit Button -->
                            <x-ui.button
                                as="a"
                                href="{{ route('admin.periods.edit', $period) }}"
                                variant="outline"
                                size="sm"
                                class="h-9 px-3 text-xs"
                            >
                                <x-ui.icon name="edit" class="h-3.5 w-3.5 mr-1.5" />
                                Edit Periode & Kuota
                            </x-ui.button>

                            <!-- Reset Kuota Button -->
                            @php
                                $defaultCycleLabel = 'Tahun ' . ($period->registration_start_at?->format('Y') ?? now()->format('Y'));
                                $unfinishedCount = (int) ($period->unfinished_registrations_count ?? 0);
                                $isResetBlocked = $unfinishedCount > 0;
                            @endphp
                            <x-ui.button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-9 px-3 text-xs border-amber-300 text-amber-800 hover:bg-amber-50 hover:text-amber-900 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-white"
                                :disabled="$isResetBlocked"
                                title="{{ $isResetBlocked ? 'Reset terkunci: masih terdapat ' . $unfinishedCount . ' berkas/peserta aktif yang belum selesai' : 'Arsipkan siklus saat ini dan reset kuota terisi menjadi 0' }}"
                                data-reset-quota-trigger
                                data-reset-action="{{ route('admin.periods.reset-quota', $period) }}"
                                data-period-name="{{ $period->name }}"
                                data-cycle-label="{{ $defaultCycleLabel }}"
                            >
                                <x-ui.icon name="{{ $isResetBlocked ? 'lock' : 'refresh-cw' }}" class="h-3.5 w-3.5 mr-1.5" />
                                Reset Kuota
                            </x-ui.button>

                            <!-- Export Dropdown -->
                            <div class="relative" data-export-dropdown>
                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="h-9 px-3 text-xs"
                                    data-export-dropdown-trigger
                                    aria-expanded="false"
                                    aria-haspopup="menu"
                                >
                                    <x-ui.icon name="download" class="h-3.5 w-3.5" />
                                    <span>Export</span>
                                    <x-ui.icon name="chevron-down" class="h-3.5 w-3.5 text-slate-600 transition-transform duration-150" data-export-dropdown-chevron />
                                </x-ui.button>

                                <div
                                    data-export-dropdown-menu
                                    role="menu"
                                    class="absolute right-0 mt-2 w-72 max-w-[calc(100vw-2rem)] origin-top-right rounded-xl border border-slate-200 bg-white p-2 shadow-lg z-30 hidden space-y-1.5"
                                >
                                    <div class="px-2 pt-1 pb-0.5 text-xs font-bold uppercase tracking-wider text-slate-600">
                                        Siklus Aktif Saat Ini ({{ $period->active_registrations_count ?? $period->registrations_count }} berkas)
                                    </div>

                                    <a
                                        href="{{ route('admin.periods.export', ['period' => $period, 'format' => 'pdf']) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        role="menuitem"
                                        data-export-dropdown-item
                                        class="flex items-start gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition-colors"
                                    >
                                        <x-ui.icon name="file-text" class="h-4 w-4 text-[#0F3E2C] shrink-0 mt-0.5" />
                                        <span class="flex flex-col">
                                            <span class="font-semibold text-slate-800">Cetak / Simpan PDF</span>
                                            <span class="text-xs text-slate-600">Pratinjau dokumen cetak resmi</span>
                                        </span>
                                    </a>

                                    @if ($period->histories->isNotEmpty())
                                        <div class="border-t border-slate-100 pt-2 mt-1 space-y-1">
                                            <div class="px-2 text-xs font-bold uppercase tracking-wider text-slate-600">
                                                Arsip Siklus Lampau
                                            </div>
                                            @foreach ($period->histories as $history)
                                                <div class="rounded-lg border border-slate-100 bg-slate-50/70 px-2.5 py-2 space-y-1.5">
                                                    <div class="flex items-center justify-between gap-2 text-xs">
                                                        <span class="font-semibold text-slate-800 truncate" title="{{ $history->label }}">
                                                            {{ $history->label }}
                                                        </span>
                                                        <span class="text-slate-600 shrink-0">{{ $history->total_registrations }} berkas</span>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <a
                                                            href="{{ route('admin.periods.export', ['period' => $period, 'format' => 'pdf', 'history_id' => $history->id]) }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            role="menuitem"
                                                            data-export-dropdown-item
                                                            class="inline-flex items-center gap-1 rounded border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-[#0F3E2C] hover:bg-slate-100 transition-colors"
                                                        >
                                                            <x-ui.icon name="file-text" class="h-3 w-3" />
                                                            PDF
                                                        </a>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dual-Pool Quota Badges (Aturan Bisnis No. 2 & 3) -->
                    <div class="px-5 py-3 bg-slate-50 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-700 uppercase tracking-wider text-xs flex items-center gap-1.5">
                                <x-ui.icon name="shield" class="h-3.5 w-3.5 text-[#0F3E2C]" />
                                Alokasi Kuota Dual-Pool Kejaksaan:
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            <div class="flex items-center gap-1.5">
                                <span class="text-slate-600 font-medium">Kuota Magang Hukum:</span>
                                <span class="rounded bg-emerald-100 px-2.5 py-0.5 font-bold font-mono text-[#0F3E2C]">
                                    {{ $period->kuota_hukum ?? 25 }} Orang
                                </span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-slate-600 font-medium">Kuota Non-Hukum &amp; SMA/SMK:</span>
                                <span class="rounded bg-amber-100 px-2.5 py-0.5 font-bold font-mono text-amber-800">
                                    {{ $period->kuota_non_hukum_sma ?? 25 }} Orang
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Rincian Kuota per Kategori -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                Alokasi Kuota Kategori (First-Come, First-Served)
                            </span>
                            <span class="text-xs font-medium text-slate-600">
                                Total: <strong>{{ $totalPeriodFilled }}</strong> / {{ $totalPeriodCapacity }} (Sisa: {{ $totalPeriodRemaining }}) &bull; {{ $periodPercentage }}%
                            </span>
                        </div>

                        <!-- Progress Bar Overall -->
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div
                                class="h-full rounded-full bg-[#0F3E2C] transition-all duration-300"
                                style="width: 0%"
                                data-progress-width="{{ min(100, $periodPercentage) }}"
                            ></div>
                        </div>

                        <!-- Bento Grid for Quota per Category -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 gap-3 pt-1">
                            @foreach ($categories as $cat)
                                @if ($cat->isUnlimitedQuota())
                                    <div class="rounded-lg border border-emerald-200/80 bg-emerald-50/40 p-3.5 flex flex-col justify-between gap-2.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-xs text-slate-900 truncate" title="{{ $cat->name }}">
                                                    {{ $cat->name }}
                                                </p>
                                            </div>
                                            <x-ui.badge variant="success" class="text-xs px-2 py-0.5 shrink-0">
                                                Tanpa Batas Kuota
                                            </x-ui.badge>
                                        </div>

                                        <div class="space-y-0.5">
                                            <p class="text-xs font-semibold text-emerald-800 flex items-center gap-1.5">
                                                <x-ui.icon name="check-circle" class="h-3.5 w-3.5 text-emerald-700 shrink-0" />
                                                <span>Terbuka Sepanjang Tahun</span>
                                            </p>
                                            <p class="text-xs text-slate-600">
                                                Tidak dibatasi kuota gelombang
                                            </p>
                                        </div>
                                    </div>
                                @else
                                    @php
                                        $quota = $period->quotas->firstWhere('category_id', $cat->id);
                                        $cap = $quota ? $quota->capacity : 0;
                                        $fil = $quota ? $quota->filled : 0;
                                        $rem = max(0, $cap - $fil);
                                        $pct = $cap > 0 ? round(($fil / $cap) * 100) : 0;
                                        $isFull = $cap > 0 && $fil >= $cap;
                                    @endphp
                                    <div class="rounded-lg border border-slate-200 bg-slate-50/40 p-3.5 flex flex-col justify-between gap-2.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-xs text-slate-900 truncate" title="{{ $cat->name }}">
                                                    {{ $cat->name }}
                                                </p>
                                                <p class="text-xs text-slate-600">
                                                    Kapasitas: <strong class="text-slate-700">{{ $cap }}</strong>
                                                </p>
                                            </div>
                                            @if ($isFull)
                                                <x-ui.badge variant="destructive" class="text-xs px-2 py-0.5 font-bold shrink-0">
                                                    PENUH
                                                </x-ui.badge>
                                            @else
                                                <span class="inline-flex items-center text-xs font-semibold text-slate-700">
                                                    Sisa {{ $rem }}
                                                </span>
                                            @endif
                                        </div>

                                        <!-- Category Progress Bar -->
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between text-xs text-slate-600">
                                                <span>Terisi: {{ $fil }}</span>
                                                <span>{{ $pct }}%</span>
                                            </div>
                                            <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                                <div
                                                    class="h-full rounded-full bg-[#0F3E2C] transition-all duration-300"
                                                    style="width: 0%"
                                                    data-progress-width="{{ min(100, $pct) }}"
                                                ></div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card class="p-12 text-center text-slate-600">
                    <div class="flex flex-col items-center justify-center gap-3">
                        <div class="h-12 w-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-600">
                            <x-ui.icon name="calendar" class="h-6 w-6" />
                        </div>
                        <p class="font-semibold text-slate-800">Belum ada data gelombang periode magang yang tersedia.</p>
                        <p class="text-xs text-slate-600 max-w-sm">Data gelombang periode magang akan ditampilkan di sini untuk pengaturan jadwal dan penyesuaian kuota kategori.</p>
                    </div>
                </x-ui.card>
            @endforelse
        </div>
    </div>

    <!-- Modal Konfirmasi Reset Kuota -->
    <x-ui.dialog
        id="reset-quota-modal"
        maxWidth="max-w-md"
        title="Reset Kuota Siklus Gelombang"
    >
        <p class="mb-3 text-xs text-slate-600">
            Gelombang: <strong id="reset-quota-period-name" class="text-slate-900">-</strong>
        </p>

        <form id="reset-quota-form" method="POST" action="" class="space-y-4">
            @csrf
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 leading-relaxed">
                Tindakan ini akan mengarsipkan snapshot kuota dan pendaftar siklus saat ini ke riwayat arsip, lalu mengembalikan kuota terisi menjadi <strong>0</strong> untuk tahun/siklus baru. Data pendaftar lama <strong>tidak dihapus</strong> dan tetap dapat di-export kapan saja.
            </div>

            <div class="space-y-1.5">
                <label for="cycle_label" class="block text-xs font-semibold text-slate-700">
                    Label Arsip Siklus yang Ditutup
                </label>
                <input
                    type="text"
                    id="cycle_label"
                    name="cycle_label"
                    maxlength="100"
                    placeholder="Contoh: Tahun 2026"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                <p class="text-xs text-slate-600">Label ini akan muncul pada pilihan Export Arsip (PDF).</p>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                <x-ui.button type="button" variant="outline" size="sm" id="reset-quota-cancel" onclick="window.closeDialog('reset-quota-modal')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="default" size="sm" class="bg-amber-600 hover:bg-amber-700 text-white">
                    Arsipkan &amp; Reset ke 0
                </x-ui.button>
            </div>
        </form>
    </x-ui.dialog>

    <script>
        (function () {
            document.querySelectorAll('[data-progress-width]').forEach(function (el) {
                const width = Number(el.dataset.progressWidth);
                if (!Number.isNaN(width)) {
                    el.style.width = `${Math.max(0, Math.min(100, width))}%`;
                }
            });

            const dropdowns = Array.from(document.querySelectorAll('[data-export-dropdown]'));

            function setDropdownState(dropdown, isOpen) {
                const trigger = dropdown.querySelector('[data-export-dropdown-trigger]');
                const menu = dropdown.querySelector('[data-export-dropdown-menu]');
                const chevron = dropdown.querySelector('[data-export-dropdown-chevron]');

                if (!trigger || !menu) {
                    return;
                }

                menu.classList.toggle('hidden', !isOpen);
                trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

                if (chevron) {
                    chevron.classList.toggle('rotate-180', isOpen);
                }
            }

            function closeAllDropdowns(exceptDropdown, restoreFocus) {
                dropdowns.forEach(function (dropdown) {
                    if (dropdown === exceptDropdown) {
                        return;
                    }
                    const menu = dropdown.querySelector('[data-export-dropdown-menu]');
                    const trigger = dropdown.querySelector('[data-export-dropdown-trigger]');
                    const wasOpen = menu && !menu.classList.contains('hidden');
                    setDropdownState(dropdown, false);
                    if (restoreFocus && wasOpen && trigger && (dropdown.contains(document.activeElement) || document.activeElement === document.body)) {
                        trigger.focus();
                    }
                });
            }

            dropdowns.forEach(function (dropdown) {
                const trigger = dropdown.querySelector('[data-export-dropdown-trigger]');
                const menu = dropdown.querySelector('[data-export-dropdown-menu]');

                if (!trigger || !menu) {
                    return;
                }

                trigger.addEventListener('click', function (event) {
                    event.stopPropagation();
                    const willOpen = menu.classList.contains('hidden');
                    closeAllDropdowns(willOpen ? dropdown : null, false);
                    setDropdownState(dropdown, willOpen);
                });

                dropdown.querySelectorAll('[data-export-dropdown-item]').forEach(function (item) {
                    item.addEventListener('click', function () {
                        setDropdownState(dropdown, false);
                    });
                });
            });

            document.addEventListener('click', function (event) {
                if (!event.target.closest('[data-export-dropdown]')) {
                    closeAllDropdowns(null, false);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeAllDropdowns(null, true);
                }
            });

            const resetForm = document.getElementById('reset-quota-form');
            const resetPeriodName = document.getElementById('reset-quota-period-name');
            const cycleLabelInput = document.getElementById('cycle_label');

            document.querySelectorAll('[data-reset-quota-trigger]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!resetForm) return;
                    resetForm.setAttribute('action', btn.dataset.resetAction || '');
                    if (resetPeriodName) {
                        resetPeriodName.textContent = btn.dataset.periodName || '-';
                    }
                    if (cycleLabelInput) {
                        cycleLabelInput.value = btn.dataset.cycleLabel || '';
                    }
                    if (typeof window.openDialog === 'function') {
                        window.openDialog('reset-quota-modal');
                    }
                });
            });
        })();
    </script>
</x-admin-layout>