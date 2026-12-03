<x-portal-layout title="Beranda">
    <section class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-[#0F3E2C]">Selamat datang, {{ $user->name }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">Ringkasan Pemohon</h1>
            <p class="mt-1 text-sm text-slate-600">Pantau periode, kuota, dan perkembangan pengajuan Anda.</p>
        </div>
        <x-ui.button href="{{ route('portal.applications.create') }}">Ajukan Layanan</x-ui.button>
    </section>

    @php
        $pendingRevision = $pendingRevision ?? $recentRegistrations->firstWhere('status', 'perlu_perbaikan');
    @endphp
    @if ($pendingRevision)
        <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50/90 p-4 text-sm text-amber-950 flex flex-wrap items-center justify-between gap-4 shadow-xs">
            <div class="flex items-start gap-3 min-w-0 flex-1">
                <div class="rounded-full bg-amber-100 p-2 text-amber-800 shrink-0">
                    <x-ui.icon name="alert-triangle" class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-amber-900">Perhatian: Berkas Pengajuan Perlu Perbaikan</p>
                    <p class="mt-0.5 text-xs text-amber-800">
                        Pengajuan <strong>{{ $pendingRevision->category?->name ?? 'Layanan' }} ({{ $pendingRevision->registration_number }})</strong> dikembalikan oleh admin untuk perbaikan berkas.
                    </p>
                    @if (filled($pendingRevision->keterangan_admin))
                        <p class="mt-1.5 text-xs text-slate-800 bg-white/80 p-2 rounded border border-amber-200"><span class="font-semibold text-amber-900">Catatan Admin:</span> <span class="whitespace-pre-line">{{ $pendingRevision->keterangan_admin }}</span></p>
                    @endif
                </div>
            </div>
            <x-ui.button href="{{ route('portal.applications.show', $pendingRevision) }}" size="sm" class="bg-amber-700 text-white hover:bg-amber-800 border-none">
                Unggah Ulang Berkas Sekarang →
            </x-ui.button>
        </div>
    @endif

    <section class="mb-7 grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Ringkasan status pengajuan">
        @foreach ([
            'diajukan' => \App\Models\Registration::STATUS_LABELS['diajukan'],
            'perlu_perbaikan' => \App\Models\Registration::STATUS_LABELS['perlu_perbaikan'],
            'disetujui' => \App\Models\Registration::STATUS_LABELS['disetujui'],
            'berlangsung' => \App\Models\Registration::STATUS_LABELS['berlangsung'],
        ] as $status => $label)
            @php
                $count = $statusCounts[$status] ?? 0;
                $highlightRevision = $status === 'perlu_perbaikan' && $count > 0;
            @endphp
            @if ($highlightRevision)
                <a href="{{ route('portal.applications.index') }}" class="block rounded-lg border border-amber-300 bg-amber-50/70 p-4 transition-colors hover:bg-amber-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2">
                    <p class="text-xs font-medium text-amber-900">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-semibold text-amber-950">{{ $count }}</p>
                </a>
            @else
                <div class="rounded-lg border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-600">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-950">{{ $count }}</p>
                </div>
            @endif
        @endforeach
    </section>

    <section class="mb-8" aria-labelledby="period-heading">
        <div class="mb-3">
            <h2 id="period-heading" class="text-lg font-semibold tracking-tight text-slate-900">Periode dan kuota</h2>
            <p class="mt-1 text-sm text-slate-600">Informasi periode pendaftaran dan sisa kuota terbaru.</p>
        </div>
        <div class="space-y-3">
            @forelse ($periodSnapshots as $snapshot)
                @php
                    $period = $snapshot['period'];
                    $quota = $snapshot['quota'];
                    $regStart = $period->registration_start_at?->copy()->locale('id')->translatedFormat('d M Y');
                    $regEnd = $period->registration_end_at?->copy()->locale('id')->translatedFormat('d M Y');
                    $registrationWindow = ($regStart && $regEnd)
                        ? "{$regStart} – {$regEnd}"
                        : ($regStart ?? $regEnd ?? 'Belum ditentukan');
                    $internshipSchedule = $period->formattedInternshipSchedule('d M Y');
                @endphp
                <x-ui.card>
                    <div class="p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-semibold text-slate-900">{{ $period->name }}</h3>
                                <p class="mt-1 text-xs text-slate-600">
                                    Pendaftaran {{ $registrationWindow }}
                                    @if ($internshipSchedule)
                                        · Kegiatan {{ $internshipSchedule }}
                                    @endif
                                </p>
                            </div>
                            @if ($snapshot['is_open'])
                                <x-ui.badge :variant="$snapshot['is_full'] ? 'warning' : 'success'">{{ $snapshot['is_full'] ? 'Kuota Penuh' : 'Dibuka' }}</x-ui.badge>
                            @else
                                <x-ui.badge variant="secondary">{{ $period->is_active ? 'Belum / Tidak dalam masa pendaftaran' : 'Tidak aktif' }}</x-ui.badge>
                            @endif
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-md bg-slate-50 p-3 border border-slate-100">
                                <p class="text-xs font-semibold text-slate-800">Magang Hukum</p>
                                <p class="mt-2 text-sm font-bold text-slate-900">{{ $quota['law']['filled'] }} / {{ $quota['law']['capacity'] }} terisi</p>
                                <p class="text-xs text-slate-600">Sisa {{ $quota['law']['remaining'] }} slot</p>
                            </div>
                            <div class="rounded-md bg-slate-50 p-3 border border-slate-100">
                                <p class="text-xs font-semibold text-slate-800">Magang/PKL Non-Hukum &amp; SMA/SMK</p>
                                <p class="mt-2 text-sm font-bold text-slate-900">{{ $quota['non_law']['filled'] }} / {{ $quota['non_law']['capacity'] }} terisi</p>
                                <p class="text-xs text-slate-600">Sisa {{ $quota['non_law']['remaining'] }} slot</p>
                            </div>
                        </div>
                        @if ($snapshot['is_open'] && ! $snapshot['is_full'])
                            @if ($internshipState !== null)
                                <div class="mt-4 flex flex-wrap items-center gap-3">
                                    <button type="button" disabled class="inline-flex min-h-11 sm:min-h-9 items-center justify-center gap-2 rounded-md border border-slate-200 bg-slate-100 px-4 py-2 text-sm font-medium text-slate-600 opacity-75 cursor-not-allowed select-none">
                                        {{ $internshipState === 'accepted' ? 'Sudah Diterima Magang' : 'Pengajuan Sedang Diproses' }}
                                    </button>
                                    <span class="text-xs font-medium text-amber-800">
                                        {{ $internshipState === 'accepted'
                                            ? 'Anda sudah diterima pada program magang.'
                                            : 'Anda sudah membuat satu pengajuan magang yang saat ini sedang diproses verifikasi.' }}
                                    </span>
                                </div>
                            @else
                                <x-ui.button href="{{ route('portal.applications.create', ['period_id' => $period->id]) }}" variant="outline" class="mt-4">
                                    Ajukan pada periode ini
                                </x-ui.button>
                            @endif
                        @elseif ($snapshot['is_open'] && $snapshot['is_full'])
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900">
                                <div class="flex items-center gap-2">
                                    <x-ui.icon name="alert-triangle" class="h-4 w-4 shrink-0 text-amber-700" />
                                    <span class="font-semibold">Kuota pendaftaran magang pada periode ini telah terpenuhi.</span>
                                </div>
                                <button type="button" disabled class="inline-flex min-h-11 sm:min-h-8 items-center justify-center rounded border border-slate-200 bg-slate-100 px-3 py-1.5 font-medium text-slate-600 opacity-75 cursor-not-allowed select-none">
                                    Pendaftaran Ditutup
                                </button>
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card>
                    <div class="p-6 text-center">
                        <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-600 mb-3">
                            <x-ui.icon name="calendar" class="h-5 w-5" />
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900">Belum Ada Gelombang Dibuka</h3>
                        <p class="mt-1 text-xs text-slate-600 max-w-md mx-auto">
                            Saat ini belum ada periode pendaftaran magang yang sedang dibuka. Informasi kuota dan gelombang pendaftaran berikutnya akan diumumkan secara resmi melalui portal ini.
                        </p>
                    </div>
                </x-ui.card>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="recent-heading">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="recent-heading" class="text-lg font-semibold tracking-tight text-slate-900">Pengajuan terbaru</h2>
                <p class="mt-1 text-sm text-slate-600">Klik pengajuan untuk melihat keterangan, timeline, dan status penugasan.</p>
            </div>
            <a href="{{ route('portal.applications.index') }}" class="inline-flex min-h-11 sm:min-h-8 items-center text-sm font-semibold text-[#0F3E2C] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1 rounded">Semua riwayat</a>
        </div>
        <x-ui.card class="overflow-hidden">
            @forelse ($recentRegistrations as $registration)
                @php
                    $variant = match ($registration->status) {
                        'disetujui', 'berlangsung', 'selesai' => 'success',
                        'ditolak' => 'destructive',
                        'perlu_perbaikan' => 'warning',
                        default => 'info',
                    };
                @endphp
                <a href="{{ route('portal.applications.show', $registration) }}" class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 last:border-b-0 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0F3E2C] transition-colors">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-slate-900">{{ $registration->category?->name ?? '-' }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $registration->registration_number }} · {{ $registration->submitted_at?->copy()->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}</p>
                        @if ($registration->status === 'perlu_perbaikan' && filled($registration->keterangan_admin))
                            <p class="mt-1.5 text-xs text-amber-800 font-medium">Catatan Admin: {{ \Illuminate\Support\Str::limit($registration->keterangan_admin, 90) }}</p>
                        @endif
                    </div>
                    @if ($registration->status === 'perlu_perbaikan')
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-amber-300 bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">
                            <x-ui.icon name="alert-triangle" class="h-3.5 w-3.5 shrink-0 text-amber-700" />
                            Perlu Unggah Ulang Berkas
                        </span>
                    @else
                        <x-ui.badge :variant="$variant">{{ $registration->statusLabel() }}</x-ui.badge>
                    @endif
                </a>
            @empty
                <div class="px-5 py-10 text-center">
                    <p class="font-medium text-slate-900">Belum ada pengajuan</p>
                    <p class="mt-1 text-sm text-slate-600">Pilih layanan yang tersedia untuk memulai pengajuan.</p>
                </div>
            @endforelse
        </x-ui.card>
    </section>
</x-portal-layout>
