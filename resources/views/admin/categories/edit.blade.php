<x-admin-layout title="Edit Kategori Pengajuan" breadcrumb="Kategori Pengajuan / Edit">
    <div class="w-full min-w-0 space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="edit" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Edit Kategori: {{ $category->name }}</span>
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Sesuaikan informasi kategori, toggle kewajiban abstrak riset, dan perbarui whitelist program studi.
                </p>
            </div>
            <x-ui.button as="a" href="{{ route('admin.categories.index') }}" variant="outline" size="sm">
                <x-ui.icon name="arrow-right" class="h-4 w-4 mr-1.5 rotate-180" />
                Kembali
            </x-ui.button>
        </div>

        <!-- Form -->
        <form action="{{ route('admin.categories.update', $category) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.categories._form', [
                'category' => $category,
                'selectedProgramIds' => $selectedProgramIds,
            ])
        </form>
    </div>
</x-admin-layout>