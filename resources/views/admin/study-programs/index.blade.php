<x-admin-layout title="Program Studi & Jurusan" breadcrumb="Program Studi & Jurusan">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="graduation-cap" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Program Studi &amp; Jurusan</span>
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button as="a" href="{{ route('admin.categories.index') }}" variant="outline" size="sm">
                    <x-ui.icon name="layers" class="h-4 w-4 mr-1.5" />
                    Kategori Pengajuan
                </x-ui.button>
                <x-ui.button as="a" href="{{ route('admin.study-programs.create') }}" variant="default" size="sm">
                    <x-ui.icon name="plus" class="h-4 w-4 mr-1.5" />
                    Tambah Prodi / Jurusan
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
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Prodi &amp; Jurusan</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalCount }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="graduation-cap" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rumpun Hukum (S1)</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $hukumCount }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-emerald-50 text-[#0F3E2C] flex items-center justify-center shrink-0">
                    <x-ui.icon name="shield" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Non-Hukum (D3 - S1)</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $nonHukumCount }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
                    <x-ui.icon name="briefcase" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jurusan SMA / SMK</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $smaSmkCount }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                    <x-ui.icon name="building" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Filter Bar -->
        <x-ui.card class="p-4 space-y-3">
            <div class="flex flex-col xl:flex-row xl:items-center gap-3 justify-between">
                <div class="flex flex-wrap items-center gap-1.5">
                    @php
                        $filterTabs = array_merge(['' => 'Semua'], $kategoriLabels);
                    @endphp
                    @foreach ($filterTabs as $tabKey => $tabLabel)
                        <form method="POST" action="{{ route('admin.study-programs.filter') }}" class="inline">
                            @csrf
                            <input type="hidden" name="switch_kategori" value="{{ $tabKey }}">
                            <button
                                type="submit"
                                class="px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ $kategoriFilter === $tabKey ? 'bg-[#0F3E2C] text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900' }}"
                            >
                                {{ $tabLabel }}
                            </button>
                        </form>
                    @endforeach
                </div>

                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                    <form id="study-program-filter-form" method="POST" action="{{ route('admin.study-programs.filter') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        @csrf
                        @if ($kategoriFilter !== '')
                            <input type="hidden" name="kategori" value="{{ $kategoriFilter }}">
                        @endif
                        <select
                            name="category_id"
                            aria-label="Filter Kategori Pengajuan"
                            onchange="this.form.submit()"
                            class="w-full sm:w-64 rounded-md border border-slate-200 bg-white py-2 px-3 text-xs font-medium text-slate-700 focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">Semua Kategori Pengajuan</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (int) $selectedCategoryId === (int) $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}{{ $cat->is_active ? '' : ' (Nonaktif)' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="relative w-full sm:w-64">
                            <x-ui.icon name="search" class="h-4 w-4 text-slate-600 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <x-ui.input
                                type="text"
                                name="q"
                                value="{{ $search }}"
                                placeholder="Cari prodi / jurusan / fakultas..."
                                class="pl-9 text-xs"
                            />
                        </div>
                        <x-ui.button type="submit" variant="default" size="sm">
                            Filter
                        </x-ui.button>
                    </form>
                    @if ($kategoriFilter !== '' || $selectedCategoryId !== null || $search !== '')
                        <form method="POST" action="{{ route('admin.study-programs.filter.reset') }}" class="inline">
                            @csrf
                            <x-ui.button type="submit" variant="outline" size="sm">
                                Reset
                            </x-ui.button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($selectedCategory)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs text-emerald-950">
                    <div class="flex items-center gap-2">
                        <x-ui.icon name="layers" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>
                            Menampilkan program studi yang terhubung ke kategori:
                            <strong>{{ $selectedCategory->name }}</strong>
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <a
                            href="{{ route('admin.categories.edit', $selectedCategory) }}"
                            class="font-semibold text-[#0F3E2C] hover:underline"
                        >
                            Edit Whitelist Kategori &rarr;
                        </a>
                        <form method="POST" action="{{ route('admin.study-programs.filter') }}" class="inline">
                            @csrf
                            <input type="hidden" name="clear_category" value="1">
                            <button type="submit" class="text-slate-600 hover:text-slate-900 underline">
                                Hapus Filter Kategori
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </x-ui.card>

        <!-- Main Study Programs Table Card -->
        <x-ui.card>
            <x-ui.card-header class="border-b border-slate-200">
                <div class="flex items-center justify-between">
                    <div>
                        <x-ui.card-title>Daftar Program Studi &amp; Jurusan</x-ui.card-title>
                        <x-ui.card-description>Pemetaan rumpun pendidikan terhadap kategori layanan Magang / PKL &amp; Penelitian Kejaksaan Negeri Sleman.</x-ui.card-description>
                    </div>
                </div>
            </x-ui.card-header>

            <div class="p-0 overflow-x-auto">
                <x-ui.table>
                    <x-ui.table-header>
                        <x-ui.table-row>
                            <x-ui.table-head>Nama Program Studi / Jurusan</x-ui.table-head>
                            <x-ui.table-head>Kelompok / Kategori</x-ui.table-head>
                            <x-ui.table-head>Fakultas / Instansi</x-ui.table-head>
                            <x-ui.table-head>Kategori Pengajuan Terkait</x-ui.table-head>
                            <x-ui.table-head class="text-center">Jumlah Pendaftar</x-ui.table-head>
                            <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                        </x-ui.table-row>
                    </x-ui.table-header>
                    <x-ui.table-body>
                        @forelse ($studyPrograms as $prodi)
                            @php
                                $kategoriBadgeVariant = match ($prodi->kategori) {
                                    \App\Models\StudyProgram::KATEGORI_HUKUM => 'success',
                                    \App\Models\StudyProgram::KATEGORI_SMA_SMK => 'warning',
                                    default => 'info',
                                };
                            @endphp
                            <x-ui.table-row>
                                <x-ui.table-cell class="min-w-[220px]">
                                    <span class="font-semibold text-slate-900 text-sm">
                                        {{ $prodi->name }}
                                    </span>
                                </x-ui.table-cell>

                                <x-ui.table-cell class="whitespace-nowrap">
                                    <div class="flex flex-col gap-1 items-start">
                                        <x-ui.badge :variant="$kategoriBadgeVariant">
                                            {{ $prodi->kategori }}
                                        </x-ui.badge>
                                        <span class="text-xs text-slate-600">
                                            {{ $prodi->kategoriLabel() }}
                                        </span>
                                    </div>
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-xs text-slate-600 min-w-[180px]">
                                    {{ $prodi->faculty ?: '-' }}
                                </x-ui.table-cell>

                                <x-ui.table-cell class="min-w-[220px]">
                                    @if ($prodi->categories->isEmpty())
                                        <div class="flex flex-col items-start gap-1">
                                            <x-ui.badge variant="outline" class="text-slate-600 border-dashed">
                                                Belum Terhubung
                                            </x-ui.badge>
                                            <a
                                                href="{{ route('admin.study-programs.edit', $prodi) }}"
                                                class="text-xs font-medium text-[#0F3E2C] hover:underline"
                                            >
                                                Hubungkan Kategori &rarr;
                                            </a>
                                        </div>
                                    @else
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($prodi->categories as $cat)
                                                <a
                                                    href="{{ route('admin.categories.index', ['highlight' => $cat->id]) }}"
                                                    title="Lihat {{ $cat->name }} di menu Kategori Pengajuan"
                                                    class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold transition-colors {{ $cat->is_active ? 'border-slate-200 bg-slate-100 text-slate-800 hover:border-[#0F3E2C] hover:bg-emerald-50 hover:text-[#0F3E2C]' : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' }}"
                                                >
                                                    <span>{{ $cat->name }}</span>
                                                    @if (! $cat->is_active)
                                                        <span class="text-xs font-normal">(Nonaktif)</span>
                                                    @endif
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-center whitespace-nowrap">
                                    <span class="text-xs font-semibold text-slate-800">
                                        {{ $prodi->practice_details_count }} Pendaftar
                                    </span>
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        <x-ui.button
                                            as="a"
                                            href="{{ route('admin.study-programs.edit', $prodi) }}"
                                            variant="outline"
                                            size="sm"
                                            class="h-8 px-2.5 text-xs"
                                        >
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5 mr-1" />
                                            Edit
                                        </x-ui.button>

                                        <form
                                            id="delete-prodi-{{ $prodi->id }}"
                                            action="{{ route('admin.study-programs.destroy', $prodi) }}"
                                            method="POST"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="button"
                                                data-confirm-target="#delete-prodi-{{ $prodi->id }}"
                                                data-confirm-title="Hapus Program Studi / Jurusan"
                                                data-confirm-message="Apakah Anda yakin ingin menghapus '{{ $prodi->name }}' ({{ $prodi->kategoriLabel() }})? Tindakan ini tidak dapat dibatalkan."
                                                data-confirm-text="Ya, Hapus"
                                                data-confirm-variant="destructive"
                                                onclick="confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, variant: this.dataset.confirmVariant })"
                                                title="Hapus Program Studi / Jurusan"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-rose-200/60 bg-white text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer"
                                            >
                                                <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @empty
                            <x-ui.table-row>
                                <x-ui.table-cell colspan="6" class="py-12 text-center text-slate-600">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <x-ui.icon name="graduation-cap" class="h-8 w-8 text-slate-600" />
                                        <p class="font-medium text-sm text-slate-700">Tidak ada data program studi atau jurusan yang ditemukan.</p>
                                        <x-ui.button as="a" href="{{ route('admin.study-programs.create') }}" variant="outline" size="sm" class="mt-2">
                                            Tambah Prodi / Jurusan Sekarang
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