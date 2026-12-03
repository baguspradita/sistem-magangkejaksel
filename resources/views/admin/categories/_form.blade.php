<div class="space-y-6">
    <!-- Section 1: Informasi Dasar -->
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title>Informasi Utama Kategori</x-ui.card-title>
            <x-ui.card-description>Tentukan nama kategori dan deskripsi singkat.</x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-4">
            <div class="space-y-1.5">
                <x-ui.label for="name" :required="true">Nama Kategori</x-ui.label>
                <x-ui.input
                    id="name"
                    name="name"
                    value="{{ old('name', $category->name ?? '') }}"
                    placeholder="Contoh: Magang Hukum, Magang/PKL Non-Hukum & SMA/SMK, Penelitian"
                    maxlength="255"
                    :error="$errors->first('name')"
                    required
                />
                @error('name')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <x-ui.label for="description">Deskripsi Kategori</x-ui.label>
                <x-ui.textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="5000"
                    placeholder="Jelaskan ruang lingkup program, kriteria pendaftar, dan kegiatan magang..."
                    :error="$errors->first('description')"
                >{{ old('description', $category->description ?? '') }}</x-ui.textarea>
                @error('description')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </x-ui.card-content>
    </x-ui.card>

    <!-- Section 2: Konfigurasi Aturan & Abstrak -->
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title>Konfigurasi Aturan & Formulir</x-ui.card-title>
            <x-ui.card-description>Aturan pengisian formulir khusus pendaftar dan ketersediaan kategori.</x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-4">
            <!-- Toggle has_abstract -->
            <div class="flex items-start gap-3 p-4 rounded-lg border border-slate-200 bg-slate-50/50">
                <input type="hidden" name="has_abstract" value="0">
                <input
                    type="checkbox"
                    id="has_abstract"
                    name="has_abstract"
                    value="1"
                    {{ old('has_abstract', $category->has_abstract ?? false) ? 'checked' : '' }}
                    class="mt-1 h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C] cursor-pointer"
                >
                <div class="flex-1">
                    <label for="has_abstract" class="text-sm font-semibold text-slate-900 cursor-pointer select-none">
                        Wajibkan Abstrak & Rencana Penelitian
                    </label>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Aktifkan jika pendaftar pada kategori ini wajib mengisi abstrak penelitian dan rencana riset saat pendaftaran (misal untuk kategori Riset/Skripsi).
                    </p>
                </div>
            </div>

            <!-- Toggle is_active -->
            <div class="flex items-start gap-3 p-4 rounded-lg border border-slate-200 bg-slate-50/50">
                <input type="hidden" name="is_active" value="0">
                <input
                    type="checkbox"
                    id="is_active"
                    name="is_active"
                    value="1"
                    {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }}
                    class="mt-1 h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C] cursor-pointer"
                >
                <div class="flex-1">
                    <label for="is_active" class="text-sm font-semibold text-slate-900 cursor-pointer select-none">
                        Status Kategori Aktif
                    </label>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kategori yang aktif dapat dipilih oleh pemohon saat membuka alur pendaftaran. Nonaktifkan jika program sedang ditutup.
                    </p>
                </div>
            </div>
        </x-ui.card-content>
    </x-ui.card>

    <!-- Section 3: Rincian Isi Dokumen Persyaratan (PDF Gabungan) -->
    @php
        $rawRequiredItems = old('required_document_items', $category?->requiredDocumentItems() ?? []);
        $requiredDocumentItems = is_array($rawRequiredItems)
            ? array_values(array_map(fn ($item): string => is_scalar($item) ? (string) $item : '', $rawRequiredItems))
            : [];
        if ($requiredDocumentItems === []) {
            $requiredDocumentItems = [''];
        }
    @endphp
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <x-ui.card-title class="flex items-center gap-2">
                        <x-ui.icon name="file-text" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Rincian Isi Dokumen Persyaratan (PDF Gabungan)</span>
                    </x-ui.card-title>
                    <x-ui.card-description class="mt-1">
                        Tentukan daftar berkas yang digabung dalam 1 file PDF persyaratan untuk kategori ini. Tampil otomatis di Landing Page dan Portal Pemohon.
                    </x-ui.card-description>
                </div>
                <x-ui.button
                    type="button"
                    id="add-required-document-item"
                    variant="outline"
                    size="sm"
                    onclick="addRequiredDocumentItem()"
                    class="shrink-0"
                >
                    <span>+ Tambah Berkas</span>
                </x-ui.button>
            </div>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-3">
            <div id="required-document-items-list" class="space-y-2.5">
                @foreach ($requiredDocumentItems as $index => $itemValue)
                    @php
                        $itemError = $errors->first("required_document_items.{$index}");
                    @endphp
                    <div class="required-document-item-row space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="required-document-item-index inline-flex h-9 w-8 shrink-0 items-center justify-center rounded-md border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                {{ $loop->iteration }}
                            </span>
                            <x-ui.input
                                type="text"
                                name="required_document_items[]"
                                value="{{ $itemValue }}"
                                maxlength="255"
                                placeholder="Contoh: Surat Pengantar dari Kampus"
                                :error="$itemError"
                            />
                            <button
                                type="button"
                                onclick="removeRequiredDocumentItem(this)"
                                title="Hapus berkas"
                                aria-label="Hapus berkas"
                                class="inline-flex h-9 shrink-0 items-center gap-1 rounded-md border border-rose-200 bg-white px-2.5 text-xs font-medium text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer"
                            >
                                <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                                <span>Hapus</span>
                            </button>
                        </div>
                        @if ($itemError)
                            <p class="pl-10 text-xs text-rose-600">{{ $itemError }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="text-xs text-slate-600">
                Baris yang dikosongkan tidak akan disimpan. Jika semua baris dikosongkan, sistem akan memakai rincian bawaan dari master Jenis Dokumen.
            </p>

            @error('required_document_items')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </x-ui.card-content>
    </x-ui.card>

    <!-- Section 4: Whitelist Program Studi -->
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <x-ui.card-title class="flex items-center gap-2">
                        <x-ui.icon name="graduation-cap" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Whitelist Program Studi yang Diperbolehkan</span>
                    </x-ui.card-title>
                    <x-ui.card-description class="mt-1">
                        Pilih program studi yang diizinkan mendaftar pada kategori ini. Jika tidak ada yang dipilih, kategori terbuka untuk seluruh program studi.
                    </x-ui.card-description>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a
                        href="{{ route('admin.study-programs.index') }}"
                        class="text-xs font-semibold text-slate-700 hover:text-[#0F3E2C] px-2 py-1 rounded border border-slate-200 bg-white"
                    >
                        Kelola Prodi &amp; Jurusan
                    </a>
                    <button
                        type="button"
                        onclick="applyRecommendedProdi()"
                        class="text-xs font-semibold text-[#0F3E2C] hover:underline cursor-pointer px-2 py-1 rounded bg-emerald-50 border border-emerald-200"
                    >
                        Pilih Sesuai Rekomendasi
                    </button>
                    <button
                        type="button"
                        onclick="selectAllProdi(true)"
                        class="text-xs font-semibold text-[#0F3E2C] hover:underline cursor-pointer px-2 py-1 rounded bg-emerald-50"
                    >
                        Pilih Semua
                    </button>
                    <button
                        type="button"
                        onclick="selectAllProdi(false)"
                        class="text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer px-2 py-1 rounded bg-slate-100"
                    >
                        Kosongkan Pilihan
                    </button>
                </div>
            </div>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-5">
            <input type="hidden" name="has_study_program_selector" value="1">
            @php
                $selectedSet = collect(old('study_program_ids', $selectedProgramIds ?? []))->map(fn ($id) => (int) $id)->all();
                $selectedLookup = array_flip(array_map('intval', $selectedSet));
            @endphp

            @forelse ($studyProgramsByKategori as $kategoriKey => $group)
                <div class="rounded-lg border border-slate-200 bg-slate-50/50 p-4">
                    <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-200">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                {{ $group['label'] }}
                            </span>
                            <span class="inline-flex items-center rounded-full bg-white border border-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">
                                {{ $group['programs']->count() }} Prodi / Jurusan
                            </span>
                        </div>
                        <button
                            type="button"
                            data-group="{{ $kategoriKey }}"
                            onclick="toggleKategoriGroup(this.dataset.group)"
                            class="text-xs font-semibold text-[#0F3E2C] hover:underline cursor-pointer"
                        >
                            Pilih Semua Kelompok
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach ($group['programs'] as $prodi)
                            @php
                                $isChecked = isset($selectedLookup[(int) $prodi->id]);
                            @endphp
                            <div class="flex items-start justify-between gap-2 p-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 transition-colors">
                                <label class="flex items-start gap-2.5 cursor-pointer flex-1 min-w-0">
                                    <input
                                        type="checkbox"
                                        name="study_program_ids[]"
                                        value="{{ $prodi->id }}"
                                        data-group="{{ $kategoriKey }}"
                                        {{ $isChecked ? 'checked' : '' }}
                                        class="prodi-item mt-0.5 h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C] cursor-pointer shrink-0"
                                    >
                                    <div class="min-w-0 select-none">
                                        <span class="block text-xs font-semibold text-slate-800 truncate">
                                            {{ $prodi->name }}
                                        </span>
                                        <span class="block text-xs text-slate-600 truncate">
                                            {{ $prodi->faculty ?: $prodi->kategoriLabel() }}
                                        </span>
                                    </div>
                                </label>
                                <a
                                    href="{{ route('admin.study-programs.edit', $prodi) }}"
                                    aria-label="Edit {{ $prodi->name }}"
                                    title="Edit {{ $prodi->name }}"
                                    class="text-slate-600 hover:text-[#0F3E2C] p-1 shrink-0"
                                >
                                    <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                    Belum ada data Program Studi / Jurusan.
                    <a href="{{ route('admin.study-programs.create') }}" class="font-semibold text-[#0F3E2C] hover:underline ml-1">
                        Tambah Program Studi sekarang &rarr;
                    </a>
                </div>
            @endforelse

            @error('study_program_ids')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
            @error('study_program_ids.*')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </x-ui.card-content>
    </x-ui.card>

    <!-- Form Actions Footer -->
    <div class="flex items-center justify-end gap-3 pt-4">
        <x-ui.button as="a" href="{{ route('admin.categories.index') }}" variant="outline">
            Batal
        </x-ui.button>
        <x-ui.button type="submit" variant="default">
            <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
            Simpan Kategori
        </x-ui.button>
    </div>
</div>

<div
    id="category-prodi-config"
    class="hidden"
    data-recommended-prodi-ids="{{ json_encode(array_map('intval', $recommendedProgramIds ?? [])) }}"
></div>

<template id="required-document-item-template">
    <div class="required-document-item-row space-y-1">
        <div class="flex items-center gap-2">
            <span class="required-document-item-index inline-flex h-9 w-8 shrink-0 items-center justify-center rounded-md border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                1
            </span>
            <input
                type="text"
                name="required_document_items[]"
                value=""
                maxlength="255"
                placeholder="Contoh: Surat Pengantar dari Kampus"
                class="flex min-h-11 sm:min-h-9 w-full rounded-md border border-slate-400 bg-white px-3 py-1 text-sm text-slate-900 shadow-xs transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-slate-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C] disabled:cursor-not-allowed disabled:opacity-50"
            />
            <button
                type="button"
                onclick="removeRequiredDocumentItem(this)"
                title="Hapus berkas"
                aria-label="Hapus berkas"
                class="inline-flex h-9 shrink-0 items-center gap-1 rounded-md border border-rose-200 bg-white px-2.5 text-xs font-medium text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer"
            >
                <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                <span>Hapus</span>
            </button>
        </div>
    </div>
</template>

<script>
    const categoryConfigEl = document.getElementById('category-prodi-config');
    let recommendedProdiIds = [];
    try {
        recommendedProdiIds = JSON.parse(categoryConfigEl?.dataset.recommendedProdiIds || '[]');
    } catch (e) {
        recommendedProdiIds = [];
    }

    function applyRecommendedProdi() {
        document.querySelectorAll('.prodi-item').forEach(function (checkbox) {
            checkbox.checked = recommendedProdiIds.includes(Number(checkbox.value));
        });
    }

    function selectAllProdi(select) {
        document.querySelectorAll('.prodi-item').forEach(function (checkbox) {
            checkbox.checked = select;
        });
    }

    function toggleKategoriGroup(groupKey) {
        const checkboxes = document.querySelectorAll('.prodi-item[data-group="' + groupKey + '"]');
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        checkboxes.forEach(function (checkbox) {
            checkbox.checked = !allChecked;
        });
    }

    function syncRequiredDocumentItemIndexes() {
        const list = document.getElementById('required-document-items-list');
        if (!list) return;

        list.querySelectorAll('.required-document-item-row').forEach(function (row, index) {
            const badge = row.querySelector('.required-document-item-index');
            if (badge) {
                badge.textContent = String(index + 1);
            }
        });
    }

    function addRequiredDocumentItem() {
        const list = document.getElementById('required-document-items-list');
        const template = document.getElementById('required-document-item-template');
        if (!list || !template) return;

        const fragment = template.content.cloneNode(true);
        list.appendChild(fragment);
        syncRequiredDocumentItemIndexes();

        const inputs = list.querySelectorAll('input[name="required_document_items[]"]');
        const lastInput = inputs[inputs.length - 1];
        if (lastInput) {
            lastInput.focus();
        }
    }

    function removeRequiredDocumentItem(button) {
        const list = document.getElementById('required-document-items-list');
        const row = button.closest('.required-document-item-row');
        if (!list || !row) return;

        const rows = list.querySelectorAll('.required-document-item-row');
        if (rows.length <= 1) {
            const input = row.querySelector('input[name="required_document_items[]"]');
            if (input) {
                input.value = '';
                input.focus();
            }
            return;
        }

        row.remove();
        syncRequiredDocumentItemIndexes();
    }
</script>