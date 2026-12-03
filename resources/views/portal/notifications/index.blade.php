<x-portal-layout title="Notifikasi">
    <section class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-950">Notifikasi</h1>
            <p class="mt-1 text-sm text-slate-600">Pembaruan status dan informasi terkait pengajuan Anda.</p>
        </div>
        @if (($unreadCount ?? 0) > 0)
            <form method="POST" action="{{ route('portal.notifications.read-all') }}">
                @csrf
                <x-ui.button type="submit" variant="outline" size="sm">
                    <x-ui.icon name="check" class="h-3.5 w-3.5" />
                    <span>Tandai Semua Dibaca</span>
                </x-ui.button>
            </form>
        @endif
    </section>

    <x-ui.card class="overflow-hidden">
        @forelse ($notifications as $notification)
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 p-5 last:border-0 {{ $notification->read_at ? '' : 'bg-emerald-50/40' }}">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-slate-900">{{ $notification->title }}</h2>
                        @unless ($notification->read_at)
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-900">Baru</span>
                        @endunless
                    </div>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $notification->message }}</p>
                    <p class="mt-2 text-xs text-slate-600">{{ $notification->created_at->translatedFormat('d F Y, H:i') }}</p>
                    @if ($notification->registration)
                        <a href="{{ route('portal.applications.show', $notification->registration) }}" class="mt-1 inline-flex min-h-11 sm:min-h-8 items-center rounded text-xs font-semibold text-[#0F3E2C] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1">Lihat pengajuan {{ $notification->registration->category?->name ?? 'ini' }}</a>
                    @endif
                </div>
                @unless ($notification->read_at)
                    <form method="POST" action="{{ route('portal.notifications.read', $notification) }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 sm:min-h-9 items-center rounded-md px-2.5 text-xs font-semibold text-[#0F3E2C] hover:bg-emerald-50 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1 cursor-pointer">Tandai dibaca</button>
                    </form>
                @endunless
            </div>
        @empty
            <div class="p-8 text-center">
                <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-600">
                    <x-ui.icon name="bell" class="h-5 w-5" />
                </div>
                <h2 class="text-base font-semibold text-slate-900">Belum ada notifikasi</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-600">Pemberitahuan terkait status verifikasi berkas, persetujuan, dan penempatan akan muncul di sini.</p>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    <x-ui.button href="{{ route('portal.applications.index') }}" variant="outline" size="sm">Lihat Riwayat Pengajuan</x-ui.button>
                    <x-ui.button href="{{ route('portal.index') }}" size="sm">Kembali ke Beranda</x-ui.button>
                </div>
            </div>
        @endforelse
    </x-ui.card>

    <div class="mt-5">{{ $notifications->links() }}</div>
</x-portal-layout>
