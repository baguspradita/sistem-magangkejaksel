<x-portal-layout title="Riwayat Pengajuan">
    <section class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-950">Riwayat Pengajuan</h1>
            <p class="mt-1 text-sm text-slate-600">Status dan informasi setiap layanan yang Anda ajukan.</p>
        </div>
        <x-ui.button href="{{ route('portal.applications.create') }}">Ajukan Layanan</x-ui.button>
    </section>

    <x-ui.card class="overflow-hidden">
        @forelse ($registrations as $registration)
            @php
                $variant = match ($registration->status) {
                    'disetujui', 'berlangsung', 'selesai' => 'success',
                    'ditolak' => 'destructive',
                    'perlu_perbaikan' => 'warning',
                    default => 'info',
                };
            @endphp
            <a href="{{ route('portal.applications.show', $registration) }}" class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 last:border-0 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0F3E2C] transition-colors">
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-slate-900">{{ $registration->category?->name ?? '-' }}</p>
                    <p class="mt-1 text-xs text-slate-600">{{ $registration->registration_number }} · Diajukan {{ $registration->submitted_at?->translatedFormat('d M Y, H:i') }}</p>
                    @if ($registration->period)
                        <p class="mt-1 text-sm text-slate-600">Periode {{ $registration->period->name }}</p>
                    @else
                        <p class="mt-1 text-sm text-slate-600">Sepanjang Tahun (Tanpa Periode)</p>
                    @endif
                    @if ($registration->status === 'perlu_perbaikan' && filled($registration->keterangan_admin))
                        <p class="mt-1.5 text-xs font-medium text-amber-800">Catatan Admin: {{ \Illuminate\Support\Str::limit($registration->keterangan_admin, 90) }}</p>
                    @endif
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    @if ($registration->status === 'perlu_perbaikan')
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">
                            <x-ui.icon name="alert-triangle" class="h-3.5 w-3.5 shrink-0 text-amber-700" />
                            Perlu Unggah Ulang Berkas
                        </span>
                    @else
                        <x-ui.badge :variant="$variant">{{ $registration->statusLabel() }}</x-ui.badge>
                    @endif
                </div>
            </a>
        @empty
            <div class="p-8 text-center">
                <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-600">
                    <x-ui.icon name="layers" class="h-5 w-5" />
                </div>
                <h2 class="text-base font-semibold text-slate-900">Belum ada riwayat pengajuan</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-600">Pengajuan yang Anda kirim akan tampil di halaman ini lengkap dengan status verifikasi dan penempatannya.</p>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    <x-ui.button href="{{ route('portal.applications.create') }}" size="sm">Ajukan Layanan Sekarang</x-ui.button>
                    <x-ui.button href="{{ route('portal.index') }}" variant="outline" size="sm">Lihat Periode &amp; Kuota</x-ui.button>
                </div>
            </div>
        @endforelse
    </x-ui.card>

    @if ($registrations->hasPages())
        <div class="mt-5">{{ $registrations->links() }}</div>
    @endif
</x-portal-layout>
