<x-admin-layout title="Tambah Berkas Persyaratan" breadcrumb="Jenis Dokumen / Tambah">
    <div class="w-full min-w-0 space-y-6">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <span>Tambah Berkas Persyaratan</span>
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Buat jenis dokumen baru untuk diintegrasikan ke formulir pendaftaran dan matriks persyaratan kategori.
                </p>
            </div>
            <x-ui.button as="a" href="{{ route('admin.document-types.index') }}" variant="outline" size="sm" class="self-start sm:self-auto shrink-0">
                <x-ui.icon name="arrow-right" class="h-4 w-4 mr-1.5 rotate-180" />
                Kembali
            </x-ui.button>
        </div>

        <!-- Form -->
        <form action="{{ route('admin.document-types.store') }}" method="POST">
            @csrf
            @include('admin.document-types._form', [
                'documentType' => null,
            ])
        </form>
    </div>
</x-admin-layout>
