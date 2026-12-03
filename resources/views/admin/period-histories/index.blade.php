<x-admin-layout title="Histori Periode & Arsip Gelombang" breadcrumb="Histori Periode">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <span>Histori Periode &amp; Arsip Gelombang</span>
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    Arsip siklus gelombang magang yang telah berakhir atau di-reset. Admin dapat mencetak atau menyimpan dokumen PDF kapan saja.
                </p>
            </div>

            <x-ui.button as="a" href="{{ route('admin.periods.index') }}" variant="outline" size="sm" class="self-start sm:self-auto">
                <x-ui.icon name="calendar" class="h-4 w-4 mr-1.5" />
                Kelola Periode &amp; Kuota
            </x-ui.button>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 bg-white shadow-2xs">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Arsip Siklus</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalArchives }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-[#0F3E2C] flex items-center justify-center shrink-0">
                    <x-ui.icon name="clock" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 bg-white shadow-2xs">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Berkas Terarsip</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">
                        {{ $totalArchivedRegistrations }} <span class="text-xs font-normal text-slate-600">berkas</span>
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-text" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 bg-white shadow-2xs">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Kuota Terisi (Arsip)</p>
                    <p class="text-2xl font-extrabold text-[#0F3E2C] mt-1">
                        {{ $totalArchivedFilled }} <span class="text-xs font-normal text-slate-600">peserta</span>
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-emerald-50 text-[#0F3E2C] flex items-center justify-center shrink-0">
                    <x-ui.icon name="users" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Filter Bar -->
        <x-ui.card class="p-4 border border-slate-200 bg-white">
            <div class="flex flex-col sm:flex-row sm:items-end gap-3">
                <form method="POST" action="{{ route('admin.period-histories.filter') }}" class="flex flex-col sm:flex-row sm:items-end gap-3 flex-1">
                    @csrf
                    <div class="flex-1 space-y-1">
                        <label for="q" class="block text-xs font-semibold text-slate-600">Cari Label Arsip atau Nama Gelombang</label>
                        <input
                            type="text"
                            id="q"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Contoh: Tahun 2026 atau Gelombang 1..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                    </div>

                    <div class="w-full sm:w-64 space-y-1">
                        <label for="period_id" class="block text-xs font-semibold text-slate-600">Filter Gelombang</label>
                        <select
                            id="period_id"
                            name="period_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">Semua Gelombang</option>
                            @foreach ($periods as $periodOption)
                                <option value="{{ $periodOption->id }}" @selected($selectedPeriodId === $periodOption->id)>
                                    {{ $periodOption->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-ui.button type="submit" variant="default" size="sm" class="h-9 px-4">
                            Terapkan
                        </x-ui.button>
                    </div>
                </form>

                @if ($selectedPeriodId || $search !== '')
                    <form method="POST" action="{{ route('admin.period-histories.filter.reset') }}" class="shrink-0">
                        @csrf
                        <x-ui.button type="submit" variant="outline" size="sm" class="h-9 px-3">
                            Reset Filter
                        </x-ui.button>
                    </form>
                @endif
            </div>
        </x-ui.card>

        <!-- Histories List -->
        <div class="space-y-4">
            @forelse ($histories as $history)
                @php
                    $regStart = $history->registration_start_at?->copy()->locale('id')->translatedFormat('d M Y');
                    $regEnd = $history->registration_end_at?->copy()->locale('id')->translatedFormat('d M Y');
                    $internSchedule = $history->formattedInternshipSchedule('d M Y') ?? '-';
                    $archivedAt = $history->reset_at?->copy()->locale('id')->translatedFormat('d M Y H:i') ?? '-';
                @endphp
                <x-ui.card class="p-5 border border-slate-200 bg-white shadow-2xs">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="space-y-2 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge variant="secondary" class="font-bold text-xs px-2.5 py-0.5 bg-emerald-100 text-[#0F3E2C]">
                                    {{ $history->label }}
                                </x-ui.badge>
                                <h2 class="text-base font-bold text-slate-900">{{ $history->name }}</h2>
                                @if ($history->reset_by === null)
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        Arsip Otomatis Sistem
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">
                                        Diarsipkan oleh {{ $history->resetBy?->name ?? 'Admin' }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-slate-600">
                                <div class="flex items-center gap-1.5">
                                    <x-ui.icon name="clock" class="h-3.5 w-3.5 text-slate-600" />
                                    <span>Pendaftaran: <strong class="text-slate-700">{{ $regStart ?? '-' }}</strong> s.d. <strong class="text-slate-700">{{ $regEnd ?? '-' }}</strong></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-ui.icon name="calendar" class="h-3.5 w-3.5 text-slate-600" />
                                    <span>Magang: <strong class="text-slate-700">{{ $internSchedule }}</strong></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-ui.icon name="file-text" class="h-3.5 w-3.5 text-slate-600" />
                                    <span>Total Berkas: <strong class="text-slate-800">{{ $history->total_registrations }} berkas</strong></span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
                                <span class="rounded bg-emerald-50 border border-emerald-200/80 px-2.5 py-1 font-medium text-[#0F3E2C]">
                                    Kuota Hukum: <strong>{{ $history->filled_hukum }}</strong> / {{ $history->kuota_hukum }}
                                </span>
                                <span class="rounded bg-amber-50 border border-amber-200/80 px-2.5 py-1 font-medium text-amber-800">
                                    Kuota Non-Hukum &amp; SMA/SMK: <strong>{{ $history->filled_non_hukum_sma }}</strong> / {{ $history->kuota_non_hukum_sma }}
                                </span>
                                <span class="text-xs text-slate-600">
                                    Diarsipkan pada {{ $archivedAt }} WIB
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <x-ui.button
                                as="a"
                                :href="route('admin.periods.export', ['period' => $history->period_id, 'format' => 'pdf', 'history_id' => $history->id])"
                                target="_blank"
                                rel="noopener noreferrer"
                                variant="default"
                                size="sm"
                                class="h-9 px-3 text-xs"
                            >
                                <x-ui.icon name="file-text" class="h-3.5 w-3.5 mr-1.5" />
                                Cetak / Simpan PDF
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card class="p-12 text-center text-slate-600 border border-slate-200 bg-white">
                    <div class="flex flex-col items-center justify-center gap-3">
                        <div class="h-12 w-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-600">
                            <x-ui.icon name="clock" class="h-6 w-6" />
                        </div>
                        <p class="font-semibold text-slate-800">Belum ada histori arsip gelombang.</p>
                        <p class="text-xs text-slate-600 max-w-md">
                            Arsip gelombang akan masuk ke halaman ini secara otomatis setelah jadwal magang gelombang berakhir dan seluruh pesertanya selesai, atau saat admin menekan Reset Kuota.
                        </p>
                    </div>
                </x-ui.card>
            @endforelse
        </div>

        @if ($histories->hasPages())
            <div class="pt-2">
                {{ $histories->links() }}
            </div>
        @endif
    </div>
</x-admin-layout>
