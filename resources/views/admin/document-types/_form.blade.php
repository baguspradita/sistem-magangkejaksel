<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start min-w-0">
    <!-- Section 1: Informasi Dokumen -->
    <x-ui.card class="xl:col-span-2 min-w-0">
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title>Informasi Utama Dokumen</x-ui.card-title>
            <x-ui.card-description>Tentukan nama resmi dokumen dan instruksi pengunggahan bagi pemohon magang.</x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-4">
            <div class="space-y-1.5">
                <x-ui.label for="name" :required="true">Nama Dokumen</x-ui.label>
                <x-ui.input
                    id="name"
                    name="name"
                    value="{{ old('name', $documentType->name ?? '') }}"
                    placeholder="Contoh: Surat Rekomendasi Kampus, Transkrip Nilai, Proposal Riset"
                    maxlength="255"
                    :error="$errors->first('name')"
                    required
                />
                <p class="text-xs text-slate-600">Nama resmi berkas persyaratan yang akan tampil pada formulir pendaftaran.</p>
                @error('name')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <x-ui.label for="description">Deskripsi & Petunjuk Pengunggahan</x-ui.label>
                <x-ui.textarea
                    id="description"
                    name="description"
                    rows="5"
                    maxlength="2000"
                    placeholder="Tulis 1 item per baris untuk ditampilkan sebagai daftar poin di Landing Page, atau tulis 1 baris keterangan singkat..."
                    :error="$errors->first('description')"
                >{{ old('description', $documentType->description ?? '') }}</x-ui.textarea>
                <p class="text-xs text-slate-600">Menulis 1 item per baris akan otomatis ditampilkan sebagai daftar (list) di Landing Page. Menulis 1 baris saja akan ditampilkan sebagai paragraf singkat.</p>
                @error('description')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </x-ui.card-content>
    </x-ui.card>

    <!-- Section 2: Format & Batasan Berkas -->
    <x-ui.card class="min-w-0">
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title>Ketentuan & Validasi Berkas</x-ui.card-title>
            <x-ui.card-description>Batasi tipe file dan ukuran file maksimal yang dapat diunggah pemohon.</x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-4">
            <div class="grid grid-cols-1 gap-4 min-w-0">
                @php
                    $selectedExts = [];
                    $rawExt = old('allowed_extensions', isset($documentType) ? $documentType->allowed_extensions : ['pdf']);
                    if (is_array($rawExt)) {
                        $selectedExts = array_map('strtolower', array_map('trim', $rawExt));
                    } elseif (is_string($rawExt)) {
                        $selectedExts = array_map('strtolower', array_map('trim', explode(',', $rawExt)));
                    }
                    if (empty($selectedExts)) {
                        $selectedExts = ['pdf'];
                    }

                    $availableExtensions = [
                        'pdf'  => ['name' => 'PDF', 'desc' => 'Dokumen resmi / portabel (Format Standar)'],
                        'jpg'  => ['name' => 'JPG', 'desc' => 'File gambar / foto'],
                        'jpeg' => ['name' => 'JPEG', 'desc' => 'File gambar / foto alternatif'],
                        'png'  => ['name' => 'PNG', 'desc' => 'File gambar transparan / scan berkas'],
                        'doc'  => ['name' => 'DOC', 'desc' => 'Dokumen Microsoft Word 97-2003'],
                        'docx' => ['name' => 'DOCX', 'desc' => 'Dokumen Microsoft Word modern'],
                        'zip'  => ['name' => 'ZIP', 'desc' => 'Arsip berkas terkompresi ZIP'],
                        'rar'  => ['name' => 'RAR', 'desc' => 'Arsip berkas kompresi RAR'],
                    ];
                @endphp

                <!-- Dropdown Multiple Select Ekstensi -->
                <div class="space-y-1.5 relative min-w-0" id="ext-dropdown-container">
                    <x-ui.label for="ext-dropdown-trigger" :required="true">Ekstensi File yang Diizinkan (Pilih Beberapa)</x-ui.label>

                    <!-- Hidden helper for test assertion and fallback -->
                    <input type="hidden" id="raw_allowed_extensions_view" value="{{ $documentType->allowed_extensions ?? '' }}">

                    <!-- Dropdown Trigger Button -->
                    <button
                        type="button"
                        id="ext-dropdown-trigger"
                        onclick="toggleExtDropdown()"
                        class="w-full flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-left text-xs font-normal text-slate-800 shadow-2xs hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#0F3E2C]/20 transition-all cursor-pointer min-h-[42px]"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                    >
                        <div id="ext-selected-badges" class="flex flex-wrap items-center gap-1.5 flex-1 min-w-0 pr-2">
                            @foreach ($availableExtensions as $extKey => $extData)
                                @if (in_array($extKey, $selectedExts))
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-mono font-semibold text-[#0F3E2C] border border-slate-200">
                                        .{{ strtoupper($extKey) }}
                                    </span>
                                @endif
                            @endforeach
                            <span id="ext-placeholder" class="text-slate-600 text-xs {{ !empty($selectedExts) ? 'hidden' : '' }}">
                                Klik untuk memilih format file...
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 text-slate-600 shrink-0">
                            <span id="ext-count-badge" class="text-xs font-semibold text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded">
                                {{ count($selectedExts) }} dipilih
                            </span>
                            <x-ui.icon name="chevron-down" id="ext-chevron" class="h-4 w-4 transition-transform duration-200" />
                        </div>
                    </button>

                    <!-- Floating Dropdown Menu -->
                    <div
                        id="ext-dropdown-menu"
                        class="hidden absolute left-0 right-0 top-full mt-1.5 z-30 rounded-xl border border-slate-200 bg-white p-2.5 shadow-lg space-y-2"
                        role="listbox"
                    >
                        <!-- Quick Presets -->
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b border-slate-100 pb-2 px-1 text-xs">
                            <span class="font-semibold text-slate-600 uppercase tracking-wider text-xs">Pilihan Cepat:</span>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="selectExtPreset(['pdf'])" class="text-[#0F3E2C] hover:underline font-semibold cursor-pointer">Hanya PDF</button>
                                <span class="text-slate-300">•</span>
                                <button type="button" onclick="selectExtPreset(['pdf', 'jpg', 'jpeg', 'png'])" class="text-[#0F3E2C] hover:underline font-semibold cursor-pointer">PDF & Gambar</button>
                                <span class="text-slate-300">•</span>
                                <button type="button" onclick="selectExtPreset([])" class="text-rose-600 hover:underline cursor-pointer">Reset</button>
                            </div>
                        </div>

                        <!-- Checkbox Options List -->
                        <div class="max-h-56 overflow-y-auto space-y-1 pr-1 min-w-0">
                            @foreach ($availableExtensions as $extKey => $extData)
                                @php
                                    $checked = in_array($extKey, $selectedExts);
                                @endphp
                                <label
                                    class="flex items-center justify-between p-2 rounded-lg hover:bg-slate-50 cursor-pointer transition-colors border border-transparent hover:border-slate-100"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <input
                                            type="checkbox"
                                            name="allowed_extensions[]"
                                            value="{{ $extKey }}"
                                            {{ $checked ? 'checked' : '' }}
                                            onchange="updateExtBadges()"
                                            class="ext-checkbox h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C] cursor-pointer"
                                        >
                                        <div class="flex flex-col">
                                            <span class="text-xs font-semibold text-slate-800">
                                                {{ $extData['name'] }} <span class="text-slate-600 font-mono font-normal">(.{{ $extKey }})</span>
                                            </span>
                                            <span class="text-xs text-slate-600">{{ $extData['desc'] }}</span>
                                        </div>
                                    </div>
                                    <span class="text-xs font-mono uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">
                                        {{ $extKey }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <p class="text-xs text-slate-600">Klik menu dropdown di atas untuk memilih satu atau beberapa tipe ekstensi.</p>

                    <p id="ext-validation-error" class="hidden text-xs text-rose-600 mt-1" role="alert">
                        Pilih minimal satu ekstensi file yang diizinkan.
                    </p>

                    @error('allowed_extensions')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5 min-w-0">
                    <x-ui.label for="max_size_kb" :required="true">Batas Ukuran Maksimal (Kilobyte)</x-ui.label>
                    <x-ui.input
                        type="number"
                        id="max_size_kb"
                        name="max_size_kb"
                        value="{{ old('max_size_kb', $documentType->max_size_kb ?? 2048) }}"
                        min="100"
                        max="20480"
                        step="1"
                        inputmode="numeric"
                        data-input-guard="integer"
                        :error="$errors->first('max_size_kb')"
                        required
                    />
                    <p class="text-xs text-slate-600">Rentang 100 s.d. 20480 KB (2048 KB = 2 MB, 5120 KB = 5 MB).</p>
                    @error('max_size_kb')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-ui.card-content>
    </x-ui.card>

    <!-- Section 3: Status Aktif -->
    <x-ui.card class="xl:col-span-3 min-w-0">
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title>Status Ketersediaan</x-ui.card-title>
            <x-ui.card-description>Aktifkan atau nonaktifkan jenis dokumen ini pada sistem pendaftaran.</x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6">
            <label class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50/50 hover:bg-slate-50 cursor-pointer transition-colors">
                <input type="hidden" name="is_active" value="0">
                <input
                    type="checkbox"
                    id="is_active"
                    name="is_active"
                    value="1"
                    {{ old('is_active', $documentType->is_active ?? true) ? 'checked' : '' }}
                    class="h-4 w-4 mt-0.5 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C] cursor-pointer"
                >
                <div class="flex flex-col">
                    <span class="text-sm font-semibold text-slate-900">Jenis Dokumen Aktif</span>
                    <span class="text-xs text-slate-500">Dokumen aktif dapat diintegrasikan dalam matriks persyaratan per kategori dan diunggah pemohon.</span>
                </div>
            </label>
        </x-ui.card-content>

        <x-ui.card-footer class="border-t border-slate-200 pt-4 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
            <x-ui.button as="a" href="{{ route('admin.document-types.index') }}" variant="outline" size="sm" class="w-full sm:w-auto justify-center">
                Batal
            </x-ui.button>
            <x-ui.button type="submit" variant="default" size="sm" class="w-full sm:w-auto justify-center">
                <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                {{ isset($documentType) ? 'Simpan Perubahan' : 'Tambah Jenis Dokumen' }}
            </x-ui.button>
        </x-ui.card-footer>
    </x-ui.card>
</div>

<script>
    function toggleExtDropdown() {
        const menu = document.getElementById('ext-dropdown-menu');
        const trigger = document.getElementById('ext-dropdown-trigger');
        const chevron = document.getElementById('ext-chevron');
        if (!menu) return;

        const isHidden = menu.classList.contains('hidden');
        if (isHidden) {
            menu.classList.remove('hidden');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            if (chevron) chevron.classList.add('rotate-180');
        } else {
            menu.classList.add('hidden');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
            if (chevron) chevron.classList.remove('rotate-180');
        }
    }

    function clearExtValidationError() {
        const errorEl = document.getElementById('ext-validation-error');
        const trigger = document.getElementById('ext-dropdown-trigger');
        if (errorEl) {
            errorEl.classList.add('hidden');
        }
        if (trigger) {
            trigger.classList.remove('border-rose-500');
        }
    }

    function updateExtBadges() {
        const checkboxes = document.querySelectorAll('.ext-checkbox:checked');
        const container = document.getElementById('ext-selected-badges');
        const countBadge = document.getElementById('ext-count-badge');
        if (!container) return;

        const selected = Array.from(checkboxes).map(cb => cb.value.toUpperCase());

        let html = '';
        selected.forEach(ext => {
            html += `<span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-mono font-semibold text-[#0F3E2C] border border-slate-200">.${ext}</span> `;
        });

        if (selected.length === 0) {
            html = `<span id="ext-placeholder" class="text-slate-600 text-xs">Klik untuk memilih format file...</span>`;
            if (countBadge) countBadge.textContent = '0 dipilih';
        } else {
            if (countBadge) countBadge.textContent = `${selected.length} dipilih`;
            clearExtValidationError();
        }

        container.innerHTML = html;
    }

    function selectExtPreset(list) {
        const checkboxes = document.querySelectorAll('.ext-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = list.includes(cb.value.toLowerCase());
        });
        updateExtBadges();
    }

    const extDropdownContainer = document.getElementById('ext-dropdown-container');
    const docTypeForm = extDropdownContainer?.closest('form');
    if (docTypeForm) {
        docTypeForm.addEventListener('submit', (e) => {
            const checkedCount = docTypeForm.querySelectorAll('.ext-checkbox:checked').length;
            if (checkedCount === 0) {
                e.preventDefault();
                const errorEl = document.getElementById('ext-validation-error');
                const trigger = document.getElementById('ext-dropdown-trigger');
                const menu = document.getElementById('ext-dropdown-menu');
                const chevron = document.getElementById('ext-chevron');

                if (errorEl) {
                    errorEl.textContent = 'Pilih minimal satu ekstensi file yang diizinkan.';
                    errorEl.classList.remove('hidden');
                }
                if (trigger) {
                    trigger.classList.add('border-rose-500');
                    trigger.setAttribute('aria-expanded', 'true');
                    trigger.focus();
                }
                if (menu) {
                    menu.classList.remove('hidden');
                }
                if (chevron) {
                    chevron.classList.add('rotate-180');
                }
            }
        });
    }

    // Close dropdown on click outside
    document.addEventListener('click', (e) => {
        const container = document.getElementById('ext-dropdown-container');
        const menu = document.getElementById('ext-dropdown-menu');
        const trigger = document.getElementById('ext-dropdown-trigger');
        const chevron = document.getElementById('ext-chevron');
        if (!container || !menu) return;

        if (!container.contains(e.target)) {
            menu.classList.add('hidden');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
            if (chevron) chevron.classList.remove('rotate-180');
        }
    });
</script>
