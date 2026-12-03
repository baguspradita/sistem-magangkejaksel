@php
    $selectedKategori = old('kategori', $studyProgram->kategori ?? \App\Models\StudyProgram::KATEGORI_NON_HUKUM);
    $initialCategories = old(
        'category_ids',
        $selectedCategoryIds ?? ($defaultCategoryMap[$selectedKategori] ?? [])
    );
@endphp

<div class="space-y-6">
    <!-- Section 1: Informasi Program Studi / Jurusan -->
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title>Informasi Utama Program Studi / Jurusan</x-ui.card-title>
            <x-ui.card-description>
                Nama yang sama diperbolehkan berada pada kelompok berbeda (contoh: Administrasi Perkantoran untuk Non-Hukum D3 - S1 dan SMA / SMK).
            </x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <x-ui.label for="name" :required="true">Nama Program Studi / Jurusan</x-ui.label>
                    <x-ui.input
                        id="name"
                        name="name"
                        value="{{ old('name', $studyProgram->name ?? '') }}"
                        placeholder="Contoh: Administrasi Perkantoran, Manajemen, Multimedia"
                        maxlength="255"
                        :error="$errors->first('name')"
                        required
                    />
                    @error('name')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="kategori" :required="true">Kelompok / Jenjang</x-ui.label>
                    <select
                        id="kategori"
                        name="kategori"
                        required
                        class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm shadow-xs focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                    >
                        @foreach ($kategoriLabels as $kVal => $kLabel)
                            <option value="{{ $kVal }}" {{ $selectedKategori === $kVal ? 'selected' : '' }}>
                                {{ $kLabel }}
                            </option>
                        @endforeach
                    </select>
                    @error('kategori')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="space-y-1.5">
                <x-ui.label for="faculty">Fakultas / Unit Sekolah (Opsional)</x-ui.label>
                <x-ui.input
                    id="faculty"
                    name="faculty"
                    value="{{ old('faculty', $studyProgram->faculty ?? '') }}"
                    placeholder="Contoh: Fakultas Ekonomi dan Bisnis, atau SMA / SMK"
                    maxlength="255"
                    :error="$errors->first('faculty')"
                />
                <p class="text-xs text-slate-500">
                    Jika dikosongkan pada kelompok Jurusan SMA / SMK, otomatis terisi sebagai &ldquo;SMA / SMK&rdquo;.
                </p>
                @error('faculty')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </x-ui.card-content>
    </x-ui.card>

    <!-- Section 2: Pemetaan Kategori Pengajuan -->
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <x-ui.card-title class="flex items-center gap-2">
                        <x-ui.icon name="layers" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Kategori Pengajuan yang Diperbolehkan</span>
                    </x-ui.card-title>
                    <x-ui.card-description class="mt-1">
                        Pilih kategori layanan Kejaksaan yang dapat diikuti oleh program studi / jurusan ini. Perubahan di sini langsung tersinkron ke menu Kategori Pengajuan.
                    </x-ui.card-description>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a
                        href="{{ route('admin.categories.index') }}"
                        class="text-xs font-semibold text-slate-700 hover:text-[#0F3E2C] px-2.5 py-1 rounded border border-slate-200 bg-white"
                    >
                        Kelola Kategori Pengajuan
                    </a>
                    <button
                        type="button"
                        id="btn-apply-recommended-categories"
                        class="text-xs font-semibold text-[#0F3E2C] hover:underline cursor-pointer px-2.5 py-1 rounded bg-emerald-50 border border-emerald-200"
                    >
                        Gunakan Rekomendasi Sesuai Kelompok
                    </button>
                </div>
            </div>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-4">
            <input type="hidden" name="has_category_selector" value="1">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @forelse ($categories as $category)
                    @php
                        $checked = in_array($category->id, $initialCategories);
                    @endphp
                    <label class="flex items-start gap-3 p-3.5 rounded-lg border border-slate-200 bg-slate-50/40 hover:bg-slate-50 cursor-pointer transition-colors">
                        <input
                            type="checkbox"
                            name="category_ids[]"
                            value="{{ $category->id }}"
                            {{ $checked ? 'checked' : '' }}
                            class="prodi-category-checkbox mt-0.5 h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C] cursor-pointer"
                        >
                        <div class="space-y-1 select-none min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="block text-sm font-semibold text-slate-900">{{ $category->name }}</span>
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                    {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500">
                                <span>{{ $category->study_programs_count ?? 0 }} prodi terhubung</span>
                            </div>
                        </div>
                    </label>
                @empty
                    <div class="md:col-span-3 rounded-lg border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                        Belum ada kategori pengajuan aktif.
                        <a href="{{ route('admin.categories.create') }}" class="font-semibold text-[#0F3E2C] hover:underline ml-1">
                            Tambah Kategori Pengajuan &rarr;
                        </a>
                    </div>
                @endforelse
            </div>

            @error('category_ids')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
            @error('category_ids.*')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </x-ui.card-content>
    </x-ui.card>

    <!-- Form Actions Footer -->
    <div class="flex items-center justify-end gap-3 pt-4">
        <x-ui.button as="a" href="{{ route('admin.study-programs.index') }}" variant="outline">
            Batal
        </x-ui.button>
        <x-ui.button type="submit" variant="default">
            <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
            Simpan Program Studi
        </x-ui.button>
    </div>
</div>

<div
    id="study-program-form-config"
    class="hidden"
    data-default-category-map="{{ json_encode($defaultCategoryMap) }}"
    data-is-create-mode="{{ ! isset($studyProgram) ? '1' : '0' }}"
></div>

<script>
    (function () {
        const formConfigEl = document.getElementById('study-program-form-config');
        const kategoriSelect = document.getElementById('kategori');
        const applyBtn = document.getElementById('btn-apply-recommended-categories');
        let defaultCategoryMap = {};
        try {
            defaultCategoryMap = JSON.parse(formConfigEl?.dataset.defaultCategoryMap || '{}');
        } catch (e) {
            defaultCategoryMap = {};
        }
        const isCreateMode = formConfigEl?.dataset.isCreateMode === '1';

        function applyRecommendedCategories() {
            if (!kategoriSelect) return;
            const recommended = (defaultCategoryMap[kategoriSelect.value] || []).map(Number);
            document.querySelectorAll('.prodi-category-checkbox').forEach(function (cb) {
                cb.checked = recommended.includes(Number(cb.value));
            });
        }

        if (applyBtn) {
            applyBtn.addEventListener('click', applyRecommendedCategories);
        }

        if (kategoriSelect && isCreateMode) {
            kategoriSelect.addEventListener('change', applyRecommendedCategories);
        }
    })();
</script>