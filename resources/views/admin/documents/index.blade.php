<x-admin-layout title="Matriks Persyaratan Dokumen" breadcrumb="Aturan Persyaratan">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="list-checks" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Matriks Persyaratan Dokumen per Kategori</span>
                </h1>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button as="a" href="{{ route('admin.document-types.index') }}" variant="outline" size="sm">
                    <x-ui.icon name="file-text" class="h-4 w-4 mr-1.5" />
                    <span>Kelola Jenis Dokumen</span>
                    <span class="sr-only">Kelola Manajemen Berkas</span>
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
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Master Jenis Dokumen</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalTypes }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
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
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Relasi Matriks</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalRequirements }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-[#0F3E2C] flex items-center justify-center shrink-0">
                    <x-ui.icon name="layers" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-4 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Persyaratan Wajib</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $requiredCount }}</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
                    <x-ui.icon name="file-check" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- MAIN CARD: Matriks Persyaratan Dokumen per Kategori -->
        <x-ui.card class="border border-slate-200/90">
            <x-ui.card-header class="border-b border-slate-200/80">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <x-ui.card-title class="flex items-center gap-2">
                            <x-ui.icon name="layers" class="h-5 w-5 text-[#0F3E2C]" />
                            <span>Matriks Persyaratan Dokumen per Kategori</span>
                        </x-ui.card-title>
                        <x-ui.card-description class="mt-1">
                            Tentukan status kewajiban berkas untuk setiap kategori pendaftaran: <span class="font-semibold text-emerald-700">Wajib Diunggah</span>, <span class="font-semibold text-sky-700">Opsional / Tambahan</span>, atau <span class="font-semibold text-slate-500">Tidak Diperlukan</span>.
                        </x-ui.card-description>
                    </div>
                    @if ($inactiveTypes > 0 || $showInactive)
                        <div class="flex items-center shrink-0">
                            <form method="POST" action="{{ route('admin.documents.filter') }}">
                                @csrf
                                <input type="hidden" name="show_inactive" value="{{ $showInactive ? '0' : '1' }}">
                                <x-ui.button type="submit" variant="outline" size="sm">
                                    <x-ui.icon name="eye" class="h-4 w-4 mr-1.5" />
                                    @if ($showInactive)
                                        Sembunyikan Dokumen Nonaktif
                                    @else
                                        Tampilkan Dokumen Nonaktif ({{ $inactiveTypes }})
                                    @endif
                                </x-ui.button>
                            </form>
                        </div>
                    @endif
                </div>
            </x-ui.card-header>

            <form action="{{ route('admin.documents.requirements.update') }}" method="POST">
                @csrf
                @if ($showInactive)
                    <input type="hidden" name="show_inactive" value="1">
                @endif
                <div class="p-0 overflow-x-auto">
                    <x-ui.table>
                        <x-ui.table-header>
                            <x-ui.table-row>
                                <x-ui.table-head class="min-w-[280px]">Jenis Dokumen Persyaratan</x-ui.table-head>
                                @foreach ($categories as $category)
                                    <x-ui.table-head class="text-center min-w-[190px]">
                                        <span class="font-semibold text-slate-900">{{ $category->name }}</span>
                                    </x-ui.table-head>
                                @endforeach
                            </x-ui.table-row>
                        </x-ui.table-header>
                        <x-ui.table-body>
                            @forelse ($documentTypes as $doc)
                                <x-ui.table-row class="{{ ! $doc->is_active ? 'bg-slate-50/70' : '' }}">
                                    <!-- Document Details -->
                                    <x-ui.table-cell class="align-top py-4">
                                        <div class="flex flex-col gap-1">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-sm text-slate-900">
                                                    {{ $doc->name }}
                                                </span>
                                                @if (!$doc->is_active)
                                                    <x-ui.badge variant="destructive" class="text-[10px] px-1 py-0">Nonaktif</x-ui.badge>
                                                @endif
                                            </div>
                                            @if ($doc->description)
                                                <p class="text-xs text-slate-500 line-clamp-2 max-w-sm">
                                                    {{ $doc->description }}
                                                </p>
                                            @endif
                                            <div class="flex items-center gap-2 mt-1">
                                                <span class="inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-mono text-slate-600">
                                                    Format: {{ strtoupper($doc->allowed_extensions) }}
                                                </span>
                                                <span class="inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-mono text-slate-600">
                                                    Maks: {{ round($doc->max_size_kb / 1024, 1) }} MB ({{ $doc->max_size_kb }} KB)
                                                </span>
                                            </div>
                                        </div>
                                    </x-ui.table-cell>

                                    <!-- Category Requirement Cells -->
                                    @foreach ($categories as $category)
                                        @php
                                            $val = old("matrix.{$doc->id}.{$category->id}", $matrix[$doc->id][$category->id] ?? 'none');
                                        @endphp
                                        <x-ui.table-cell class="align-top text-center py-4">
                                            <div class="inline-flex flex-col gap-1.5 p-2 rounded-lg border border-slate-200/60 bg-slate-50/50 text-left w-full max-w-[175px]">
                                                <!-- Radio: Wajib -->
                                                <label class="flex items-center gap-2 px-2 py-1 rounded cursor-pointer transition-colors {{ $val === 'required' ? 'bg-emerald-50 text-emerald-900 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                                                    <input
                                                        type="radio"
                                                        name="matrix[{{ $doc->id }}][{{ $category->id }}]"
                                                        value="required"
                                                        {{ $val === 'required' ? 'checked' : '' }}
                                                        class="h-3.5 w-3.5 text-emerald-600 border-slate-300 focus:ring-emerald-500 cursor-pointer"
                                                    >
                                                    <span class="text-xs">Wajib</span>
                                                </label>

                                                <!-- Radio: Opsional -->
                                                <label class="flex items-center gap-2 px-2 py-1 rounded cursor-pointer transition-colors {{ $val === 'optional' ? 'bg-sky-50 text-sky-900 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                                                    <input
                                                        type="radio"
                                                        name="matrix[{{ $doc->id }}][{{ $category->id }}]"
                                                        value="optional"
                                                        {{ $val === 'optional' ? 'checked' : '' }}
                                                        class="h-3.5 w-3.5 text-sky-600 border-slate-300 focus:ring-sky-500 cursor-pointer"
                                                    >
                                                    <span class="text-xs">Opsional</span>
                                                </label>

                                                <!-- Radio: Tidak Diperlukan -->
                                                <label class="flex items-center gap-2 px-2 py-1 rounded cursor-pointer transition-colors {{ $val === 'none' ? 'bg-slate-200/70 text-slate-900 font-medium' : 'text-slate-500 hover:bg-slate-100' }}">
                                                    <input
                                                        type="radio"
                                                        name="matrix[{{ $doc->id }}][{{ $category->id }}]"
                                                        value="none"
                                                        {{ $val === 'none' ? 'checked' : '' }}
                                                        class="h-3.5 w-3.5 text-slate-500 border-slate-300 focus:ring-slate-500 cursor-pointer"
                                                    >
                                                    <span class="text-xs">Tidak Butuh</span>
                                                </label>
                                            </div>
                                        </x-ui.table-cell>
                                    @endforeach
                                </x-ui.table-row>
                            @empty
                                <x-ui.table-row>
                                    <x-ui.table-cell colspan="{{ $categories->count() + 1 }}" class="py-12 text-center text-slate-500">
                                        @if (! $showInactive && $inactiveTypes > 0)
                                            Belum ada jenis dokumen aktif. Klik tombol "Tampilkan Dokumen Nonaktif ({{ $inactiveTypes }})" untuk melihat arsip atau aktifkan kembali di menu Jenis Dokumen.
                                        @else
                                            Belum ada data jenis berkas persyaratan. Silakan buat jenis berkas terlebih dahulu di menu Jenis Dokumen.
                                        @endif
                                    </x-ui.table-cell>
                                </x-ui.table-row>
                            @endforelse
                        </x-ui.table-body>
                    </x-ui.table>
                </div>

                <!-- Footer Save Action -->
                <div class="p-4 border-t border-slate-200/80 bg-slate-50/50 flex items-center justify-between">
                    <span class="text-xs text-slate-500">
                        Pastikan seluruh pengaturan persyaratan dokumen telah disesuaikan sebelum menyimpan.
                    </span>
                    <x-ui.button type="submit" variant="default">
                        <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                        Simpan Pengaturan Dokumen
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-admin-layout>
