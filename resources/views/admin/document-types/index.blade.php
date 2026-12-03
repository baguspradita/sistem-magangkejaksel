<x-admin-layout title="Jenis Dokumen" breadcrumb="Jenis Dokumen">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="file-text" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Jenis Dokumen Persyaratan</span>
                    <span class="sr-only">Manajemen Berkas Persyaratan</span>
                </h1>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button as="a" href="{{ route('admin.documents.index') }}" variant="outline" size="sm">
                    <x-ui.icon name="list-checks" class="h-4 w-4 mr-1.5" />
                    Aturan Persyaratan
                </x-ui.button>
                <x-ui.button as="a" href="{{ route('admin.document-types.create') }}" variant="default" size="sm">
                    <x-ui.icon name="plus" class="h-4 w-4 mr-1.5" />
                    Tambah Jenis Dokumen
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
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Jenis Dokumen</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalTypes }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-[#0F3E2C] flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-text" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dokumen Aktif</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $activeTypes }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dokumen Nonaktif</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $inactiveTypes }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="alert-circle" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Berkas Diunggah</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalRegistrations }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-check" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Table Card -->
        <x-ui.card>
            <x-ui.card-header class="border-b border-slate-200 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <x-ui.card-title>Daftar Jenis Dokumen Persyaratan</x-ui.card-title>
                        <x-ui.card-description>Secara default hanya menampilkan dokumen aktif. Gunakan filter status untuk meninjau arsip nonaktif atau seluruh data.</x-ui.card-description>
                    </div>

                    <!-- Filter / Search Form -->
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.document-types.filter') }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="hidden" name="status" value="{{ $status }}" />
                            <div class="relative">
                                <x-ui.input
                                    name="q"
                                    value="{{ $search }}"
                                    placeholder="Cari nama / format..."
                                    class="h-9 w-60 text-xs pr-8"
                                />
                            </div>
                            <x-ui.button type="submit" variant="secondary" size="sm" class="h-9">
                                <x-ui.icon name="search" class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </form>
                        @if ($search !== '' || $status !== 'active')
                            <form method="POST" action="{{ route('admin.document-types.filter.reset') }}" class="inline">
                                @csrf
                                <x-ui.button type="submit" variant="outline" size="sm" class="h-9 text-slate-500">
                                    Reset
                                </x-ui.button>
                            </form>
                        @endif
                    </div>
                </div>

                <!-- Status Filter Tabs -->
                @php
                    $statusTabs = [
                        'active' => ['label' => 'Aktif', 'count' => $activeTypes],
                        'inactive' => ['label' => 'Nonaktif (Arsip)', 'count' => $inactiveTypes],
                        'all' => ['label' => 'Semua', 'count' => $totalTypes],
                    ];
                @endphp
                <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-600 mr-1">Status:</span>
                    @foreach ($statusTabs as $tabKey => $tabMeta)
                        @php
                            $isCurrentTab = $status === $tabKey;
                        @endphp
                        <form method="POST" action="{{ route('admin.document-types.filter') }}" class="inline">
                            @csrf
                            <input type="hidden" name="switch_status" value="{{ $tabKey }}">
                            <button
                                type="submit"
                                @if ($isCurrentTab) aria-current="page" @endif
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ $isCurrentTab ? 'bg-[#0F3E2C] text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 hover:text-slate-900' }}"
                            >
                                <span>{{ $tabMeta['label'] }}</span>
                                <span class="inline-flex items-center justify-center rounded-full px-1.5 py-0.2 text-xs font-bold {{ $isCurrentTab ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-700' }}">
                                    {{ $tabMeta['count'] }}
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </x-ui.card-header>

            <div class="p-0 overflow-x-auto">
                <x-ui.table>
                    <x-ui.table-header>
                        <x-ui.table-row>
                            <x-ui.table-head class="min-w-[220px]">Nama Dokumen</x-ui.table-head>
                            <x-ui.table-head class="text-center min-w-[140px]">Ekstensi & Ukuran</x-ui.table-head>
                            <x-ui.table-head class="min-w-[240px]">Deskripsi / Petunjuk</x-ui.table-head>
                            <x-ui.table-head class="text-center min-w-[120px]">Penggunaan</x-ui.table-head>
                            <x-ui.table-head class="text-center min-w-[100px]">Status</x-ui.table-head>
                            <x-ui.table-head class="text-right min-w-[120px]">Aksi</x-ui.table-head>
                        </x-ui.table-row>
                    </x-ui.table-header>
                    <x-ui.table-body>
                        @forelse ($documentTypes as $doc)
                            <x-ui.table-row>
                                <!-- Nama Dokumen -->
                                <x-ui.table-cell class="align-top py-3.5">
                                    <span class="font-semibold text-slate-900 text-sm">
                                        {{ $doc->name }}
                                    </span>
                                </x-ui.table-cell>

                                <!-- Ekstensi & Ukuran -->
                                <x-ui.table-cell class="text-center align-top py-3.5">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="inline-flex items-center rounded bg-slate-100 px-2 py-0.5 text-xs font-mono font-medium text-slate-700 uppercase">
                                            {{ $doc->allowed_extensions }}
                                        </span>
                                        <span class="text-xs text-slate-600 font-mono">
                                            Maks {{ round($doc->max_size_kb / 1024, 1) }} MB ({{ $doc->max_size_kb }} KB)
                                        </span>
                                    </div>
                                </x-ui.table-cell>

                                <!-- Deskripsi -->
                                <x-ui.table-cell class="align-top py-3.5">
                                    @if ($doc->description)
                                        <p class="text-xs text-slate-600 line-clamp-2 max-w-sm">
                                            {{ $doc->description }}
                                        </p>
                                    @else
                                        <span class="text-xs text-slate-600 italic">Tidak ada deskripsi</span>
                                    @endif
                                </x-ui.table-cell>

                                <!-- Penggunaan (Matriks & Unggahan) -->
                                <x-ui.table-cell class="text-center align-top py-3.5">
                                    <div class="flex flex-col items-center gap-0.5 text-xs">
                                        <span class="font-semibold text-slate-800">
                                            {{ $doc->categories_count }} <span class="text-xs font-normal text-slate-600">kategori</span>
                                        </span>
                                        <span class="text-xs text-slate-600">
                                            {{ $doc->registration_documents_count }} unggahan
                                        </span>
                                    </div>
                                </x-ui.table-cell>

                                <!-- Status Aktif -->
                                <x-ui.table-cell class="text-center align-top py-3.5 whitespace-nowrap">
                                    @if ($doc->is_active)
                                        <x-ui.badge variant="success" class="gap-1">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 inline-block"></span>
                                            Aktif
                                        </x-ui.badge>
                                    @else
                                        <x-ui.badge variant="secondary">
                                            Nonaktif
                                        </x-ui.badge>
                                    @endif
                                </x-ui.table-cell>

                                <!-- Aksi -->
                                <x-ui.table-cell class="text-right align-top py-3.5 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        <!-- Edit -->
                                        <x-ui.button
                                            as="a"
                                            href="{{ route('admin.document-types.edit', $doc) }}"
                                            variant="outline"
                                            size="sm"
                                            class="h-8 w-8 p-0"
                                            title="Edit Dokumen"
                                        >
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5 text-slate-600" />
                                        </x-ui.button>

                                        <!-- Toggle Status -->
                                        <form action="{{ route('admin.document-types.toggle-status', $doc) }}" method="POST" class="inline">
                                            @csrf
                                            <button
                                                type="submit"
                                                aria-label="{{ $doc->is_active ? 'Nonaktifkan dokumen ' . $doc->name : 'Aktifkan dokumen ' . $doc->name }}"
                                                title="{{ $doc->is_active ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan' }}"
                                                class="inline-flex min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 sm:h-8 sm:w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors cursor-pointer"
                                            >
                                                <x-ui.icon name="{{ $doc->is_active ? 'toggle-right' : 'toggle-left' }}" class="h-4 w-4 {{ $doc->is_active ? 'text-emerald-700' : 'text-slate-600' }}" />
                                            </button>
                                        </form>

                                        <!-- Delete -->
                                        <form
                                            id="delete-doc-{{ $doc->id }}"
                                            action="{{ route('admin.document-types.destroy', $doc) }}"
                                            method="POST"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="button"
                                                aria-label="Hapus jenis dokumen {{ $doc->name }}"
                                                @if ($doc->registration_documents_count > 0)
                                                    disabled
                                                    title="Tidak dapat dihapus karena sudah ada berkas pemohon yang mengunggah dokumen ini"
                                                @else
                                                    data-confirm-target="#delete-doc-{{ $doc->id }}"
                                                    data-confirm-title="Hapus Berkas Persyaratan"
                                                    data-confirm-message="Apakah Anda yakin ingin menghapus jenis berkas '{{ $doc->name }}'? Tindakan ini tidak dapat dibatalkan."
                                                    data-confirm-text="Ya, Hapus"
                                                    data-confirm-variant="destructive"
                                                    onclick="confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, variant: this.dataset.confirmVariant })"
                                                    title="Hapus jenis dokumen"
                                                @endif
                                                class="inline-flex min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 sm:h-8 sm:w-8 items-center justify-center rounded-md border border-rose-200/60 bg-white text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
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
                                        <div class="h-10 w-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-600">
                                            <x-ui.icon name="file-text" class="h-5 w-5" />
                                        </div>
                                        @if ($search !== '')
                                            <p class="font-medium text-slate-700">Tidak ada jenis dokumen yang sesuai pencarian.</p>
                                            <p class="text-xs text-slate-600">Coba kata kunci lain atau ubah filter status di atas.</p>
                                        @elseif ($status === 'inactive')
                                            <p class="font-medium text-slate-700">Tidak ada dokumen nonaktif (arsip).</p>
                                            <p class="text-xs text-slate-600">Seluruh jenis dokumen saat ini dalam status aktif.</p>
                                        @elseif ($status === 'active')
                                            <p class="font-medium text-slate-700">Belum ada jenis dokumen aktif.</p>
                                            <p class="text-xs text-slate-600">Klik tombol Tambah Jenis Dokumen untuk membuat baru atau cek tab Nonaktif (Arsip).</p>
                                        @else
                                            <p class="font-medium text-slate-700">Belum ada jenis dokumen.</p>
                                            <p class="text-xs text-slate-600">Klik tombol Tambah Jenis Dokumen untuk membuat baru.</p>
                                        @endif
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @endforelse
                    </x-ui.table-body>
                </x-ui.table>
            </div>

            @if ($documentTypes->hasPages())
                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $documentTypes->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
</x-admin-layout>
