<x-admin-layout title="Tambah Program Studi & Jurusan" breadcrumb="Program Studi & Jurusan / Tambah">
    <div class="w-full min-w-0 space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="plus" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Tambah Prodi / Jurusan Baru</span>
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Tambahkan program studi perguruan tinggi (Hukum S1 atau Non-Hukum D3 - S1) maupun jurusan SMA / SMK.
                </p>
            </div>
            <x-ui.button as="a" href="{{ route('admin.study-programs.index') }}" variant="outline" size="sm">
                <x-ui.icon name="arrow-right" class="h-4 w-4 mr-1.5 rotate-180" />
                Kembali
            </x-ui.button>
        </div>

        <!-- Form -->
        <form action="{{ route('admin.study-programs.store') }}" method="POST">
            @csrf
            @include('admin.study-programs._form', [
                'studyProgram' => null,
                'selectedCategoryIds' => null,
            ])
        </form>
    </div>
</x-admin-layout>