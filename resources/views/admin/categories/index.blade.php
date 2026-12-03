<x-admin-layout title="Kategori Pengajuan" breadcrumb="Kategori Pengajuan">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="layers" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Kategori Pengajuan</span>
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button as="a" href="{{ route('admin.study-programs.index') }}" variant="outline" size="sm">
                    <x-ui.icon name="graduation-cap" class="h-4 w-4 mr-1.5" />
                    Program Studi &amp; Jurusan
                </x-ui.button>
                <x-ui.button as="a" href="{{ route('admin.categories.create') }}" variant="default" size="sm">
                    <x-ui.icon name="plus" class="h-4 w-4 mr-1.5" />
                    Tambah Kategori
                </x-ui.button>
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
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Kategori</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $categories->count() }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="layers" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kategori Aktif</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">
                        {{ $categories->where('is_active', true)->count() }}
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Wajib Abstrak Riset</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">
                        {{ $categories->where('has_abstract', true)->count() }}
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-text" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Whitelist Terbatas</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">
                        {{ $categories->filter(fn($c) => $c->studyPrograms->isNotEmpty())->count() }}
                    </p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="graduation-cap" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Main Categories Table Card -->
        <x-ui.card>
            <x-ui.card-header class="border-b border-slate-200">
                <div class="flex items-center justify-between">
                    <div>
                        <x-ui.card-title>Daftar Seluruh Kategori</x-ui.card-title>
                        <x-ui.card-description>Konfigurasi aturan dan whitelist prodi untuk tiap opsi kategori pendaftaran.</x-ui.card-description>
                    </div>
                </div>
            </x-ui.card-header>

            <div class="p-0 overflow-x-auto">
                <x-ui.table>
                    <x-ui.table-header>
                        <x-ui.table-row>
                            <x-ui.table-head class="w-14 text-center">No</x-ui.table-head>
                            <x-ui.table-head>Nama Kategori</x-ui.table-head>
                            <x-ui.table-head>Abstrak Penelitian</x-ui.table-head>
                            <x-ui.table-head>Whitelist Program Studi</x-ui.table-head>
                            <x-ui.table-head class="text-center">Statistik</x-ui.table-head>
                            <x-ui.table-head class="text-center">Status</x-ui.table-head>
                            <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                        </x-ui.table-row>
                    </x-ui.table-header>
                    <x-ui.table-body>
                        @php
                            $highlightId = request()->integer('highlight');
                        @endphp
                        @forelse ($categories as $category)
                            <x-ui.table-row class="{{ $highlightId === $category->id ? 'bg-emerald-50/70 ring-1 ring-inset ring-emerald-300' : '' }}">
                                <!-- Row Number -->
                                <x-ui.table-cell class="text-center font-mono text-xs text-slate-500">
                                    {{ $loop->iteration }}
                                </x-ui.table-cell>

                                <!-- Name & Description -->
                                <x-ui.table-cell class="min-w-[240px]">
                                    <div class="flex flex-col gap-1">
                                        <span class="font-semibold text-slate-900 text-sm">
                                            {{ $category->name }}
                                        </span>
                                        @if ($category->description)
                                            <p class="text-xs text-slate-500 line-clamp-1 max-w-md">
                                                {{ $category->description }}
                                            </p>
                                        @endif
                                    </div>
                                </x-ui.table-cell>

                                <!-- Has Abstract -->
                                <x-ui.table-cell class="whitespace-nowrap">
                                    @if ($category->has_abstract)
                                        <x-ui.badge variant="warning" class="gap-1">
                                            <x-ui.icon name="file-text" class="h-3 w-3" />
                                            <span>Wajib Abstrak</span>
                                        </x-ui.badge>
                                    @else
                                        <x-ui.badge variant="secondary">
                                            Tidak Wajib
                                        </x-ui.badge>
                                    @endif
                                </x-ui.table-cell>

                                <!-- Whitelist Prodi -->
                                <x-ui.table-cell class="min-w-[260px]">
                                    @if ($category->studyPrograms->isEmpty())
                                        <div class="flex flex-col items-start gap-1">
                                            <x-ui.badge variant="outline" class="text-slate-500 border-dashed">
                                                Semua Prodi (Terbuka)
                                            </x-ui.badge>
                                            <a
                                                href="{{ route('admin.categories.edit', $category) }}"
                                                class="text-xs font-medium text-[#0F3E2C] hover:underline"
                                            >
                                                Atur Prodi Terhubung &rarr;
                                            </a>
                                        </div>
                                    @else
                                        <div class="flex flex-wrap gap-1 max-w-md">
                                            @foreach ($category->studyPrograms as $prodi)
                                                @php
                                                    $prodiShortGroup = match ($prodi->kategori) {
                                                        \App\Models\StudyProgram::KATEGORI_HUKUM => 'Hukum',
                                                        \App\Models\StudyProgram::KATEGORI_SMA_SMK => 'SMA/SMK',
                                                        default => 'D3-S1',
                                                    };
                                                @endphp
                                                <a
                                                    href="{{ route('admin.study-programs.edit', $prodi) }}"
                                                    title="Edit prodi {{ $prodi->name }} ({{ $prodi->kategoriLabel() }})"
                                                    class="inline-flex items-center gap-1 rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-xs font-medium text-slate-700 hover:border-[#0F3E2C] hover:bg-emerald-50 hover:text-[#0F3E2C] transition-colors"
                                                >
                                                    <span>{{ $prodi->name }}</span>
                                                    <span class="text-xs text-slate-600">({{ $prodiShortGroup }})</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </x-ui.table-cell>

                                <!-- Statistik Pendaftar / Kuota -->
                                <x-ui.table-cell class="text-center whitespace-nowrap">
                                    <div class="flex flex-col items-center text-xs text-slate-600">
                                        <span class="font-semibold text-slate-800">
                                            {{ $category->registrations_count }} Pendaftar
                                        </span>
                                        <span class="text-xs text-slate-600">
                                            {{ $category->quotas_count }} Periode Kuota
                                        </span>
                                    </div>
                                </x-ui.table-cell>

                                <!-- Status -->
                                <x-ui.table-cell class="text-center whitespace-nowrap">
                                    @if ($category->is_active)
                                        <x-ui.badge variant="success" class="gap-1.5">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600 inline-block"></span>
                                            Aktif
                                        </x-ui.badge>
                                    @else
                                        <x-ui.badge variant="destructive" class="gap-1.5">
                                            <span class="h-1.5 w-1.5 rounded-full bg-rose-600 inline-block"></span>
                                            Nonaktif
                                        </x-ui.badge>
                                    @endif
                                </x-ui.table-cell>

                                <!-- Actions -->
                                <x-ui.table-cell class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        <!-- Quick Toggle Status -->
                                        <form action="{{ route('admin.categories.toggle-status', $category) }}" method="POST" class="inline">
                                            @csrf
                                            <button
                                                type="submit"
                                                aria-label="{{ $category->is_active ? 'Nonaktifkan kategori ' . $category->name : 'Aktifkan kategori ' . $category->name }}"
                                                title="{{ $category->is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan' }}"
                                                class="inline-flex min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 sm:h-8 sm:w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors cursor-pointer"
                                            >
                                                <x-ui.icon name="{{ $category->is_active ? 'toggle-right' : 'toggle-left' }}" class="h-4 w-4 {{ $category->is_active ? 'text-emerald-700' : 'text-slate-600' }}" />
                                            </button>
                                        </form>

                                        <!-- Edit Button -->
                                        <x-ui.button
                                            as="a"
                                            href="{{ route('admin.categories.edit', $category) }}"
                                            variant="outline"
                                            size="sm"
                                            class="h-8 px-2.5 text-xs"
                                        >
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5 mr-1" />
                                            Edit
                                        </x-ui.button>

                                        <!-- Delete Button -->
                                        <form
                                            id="delete-category-{{ $category->id }}"
                                            action="{{ route('admin.categories.destroy', $category) }}"
                                            method="POST"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="button"
                                                data-confirm-target="#delete-category-{{ $category->id }}"
                                                data-confirm-title="Hapus Kategori Pengajuan"
                                                data-confirm-message="Apakah Anda yakin ingin menghapus kategori '{{ $category->name }}'? Tindakan ini tidak dapat dibatalkan."
                                                data-confirm-text="Ya, Hapus"
                                                data-confirm-variant="destructive"
                                                onclick="confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, variant: this.dataset.confirmVariant })"
                                                aria-label="Hapus kategori {{ $category->name }}"
                                                title="Hapus Kategori"
                                                class="inline-flex min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 sm:h-8 sm:w-8 items-center justify-center rounded-md border border-rose-200/60 bg-white text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer"
                                            >
                                                <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @empty
                            <x-ui.table-row>
                                <x-ui.table-cell colspan="7" class="py-12 text-center text-slate-600">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <x-ui.icon name="layers" class="h-8 w-8 text-slate-600" />
                                        <p class="font-medium text-sm text-slate-700">Belum ada kategori pengajuan.</p>
                                        <x-ui.button as="a" href="{{ route('admin.categories.create') }}" variant="outline" size="sm" class="mt-2">
                                            Tambah Kategori Sekarang
                                        </x-ui.button>
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @endforelse
                    </x-ui.table-body>
                </x-ui.table>
            </div>
        </x-ui.card>
    </div>
</x-admin-layout>