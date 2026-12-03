<x-admin-layout title="Tambah Kategori Pengajuan" breadcrumb="Kategori Pengajuan / Tambah">
    <div class="w-full min-w-0 space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">   
                    <span>Tambah Kategori Baru</span>
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Buat opsi kategori pendaftaran magang atau penelitian baru serta tentukan prodi yang diizinkan.
                </p>
            </div>
            <x-ui.button as="a" href="{{ route('admin.categories.index') }}" variant="outline" size="sm">
                <x-ui.icon name="arrow-right" class="h-4 w-4 mr-1.5 rotate-180" />
                Kembali
            </x-ui.button>
        </div>

        <!-- Form -->
        <form action="{{ route('admin.categories.store') }}" method="POST">
            @csrf
            @include('admin.categories._form', [
                'category' => null,
                'selectedProgramIds' => [],
            ])
        </form>
    </div>
</x-admin-layout>