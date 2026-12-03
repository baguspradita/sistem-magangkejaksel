<x-admin-layout title="Edit Periode & Kuota" breadcrumb="Periode & Kuota / Edit">
    <div class="w-full min-w-0 space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="edit" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Edit Periode & Penyesuaian Kuota</span>
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Sesuaikan rentang tanggal pendaftaran, jadwal magang, status aktif, dan kapasitas kuota kategori.
                </p>
            </div>
            <x-ui.button as="a" href="{{ route('admin.periods.index') }}" variant="outline" size="sm">
                <x-ui.icon name="arrow-right" class="h-4 w-4 mr-1.5 rotate-180" />
                Kembali
            </x-ui.button>
        </div>

        <!-- Form -->
        <form action="{{ route('admin.periods.update', $period) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.periods._form', [
                'period' => $period,
                'quotaMap' => $quotaMap,
                'filledMap' => $filledMap,
            ])
        </form>
    </div>
</x-admin-layout>