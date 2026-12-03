<x-admin-layout title="Master Jaksa Pembimbing" breadcrumb="Jaksa Pembimbing">
    <div class="space-y-8">
        <!-- Page Header & Action Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="briefcase" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Master Data Jaksa Pembimbing</span>
                </h1>
            </div>
            <div class="flex items-center gap-2.5">
                <x-ui.button as="a" href="{{ route('admin.placements.index') }}" variant="outline" size="sm">
                    <x-ui.icon name="arrow-right" class="h-4 w-4 mr-1.5 rotate-180" />
                    Kembali ke Penempatan
                </x-ui.button>
                <x-ui.button
                    variant="default"
                    size="sm"
                    type="button"
                    onclick="window.openDialog('dialog-create-jaksa')"
                    class="bg-[#0F3E2C] hover:bg-[#14533a] text-white shadow-xs"
                >
                    <x-ui.icon name="plus" class="h-4 w-4 mr-1.5" />
                    Tambah Jaksa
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

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-rose-800 shadow-2xs space-y-1 text-xs">
                <p class="font-semibold">Terdapat kesalahan input:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 4 Bento Cards Metrik Jaksa -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Jaksa</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total'] }}</p>
                    <p class="text-xs text-slate-600">Terdaftar dalam sistem</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="briefcase" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jaksa Aktif</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['active'] }}</p>
                    <p class="text-xs text-slate-600">Siap menerima mahasiswa</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Kapasitas</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total_capacity'] }}</p>
                    <p class="text-xs text-slate-600">Slot mahasiswa aktif</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="layers" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sedang Membimbing</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total_mentees'] }}</p>
                    <p class="text-xs text-slate-600">Total mentee aktif</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="users" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Filter & Search Section -->
        <x-ui.card class="p-4 border border-slate-200/80">
            <div class="flex flex-col sm:flex-row items-center gap-3">
                <form id="jaksa-filter-form" action="{{ route('admin.jaksa-mentors.filter') }}" method="POST" class="flex flex-col sm:flex-row items-center gap-3 flex-1 w-full">
                    @csrf
                    <div class="relative flex-1 w-full">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                            <x-ui.icon name="search" class="h-4 w-4" />
                        </div>
                        <input
                            type="text"
                            name="search"
                            maxlength="150"
                            value="{{ $activeFilters['search'] }}"
                            placeholder="Cari berdasarkan nama Jaksa atau NIP..."
                            class="w-full pl-9 pr-4 py-2 text-sm rounded-lg border border-slate-200 bg-white placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-[#0F3E2C] focus:border-[#0F3E2C]"
                        />
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <select
                            name="department"
                            class="px-3 py-2 text-sm rounded-lg border border-slate-200 bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-[#0F3E2C] focus:border-[#0F3E2C] w-full sm:w-auto"
                            onchange="this.form.submit()"
                        >
                            <option value="">Semua Seksi</option>
                            @foreach ($departments as $deptCode => $deptName)
                                @php
                                    $isSelected = match ($deptCode) {
                                        'intel' => in_array($activeFilters['department'], ['intel', 'intelijen'], true),
                                        'barang-bukti' => in_array($activeFilters['department'], ['barang-bukti', 'barang_bukti'], true),
                                        default => $activeFilters['department'] === $deptCode,
                                    };
                                    $labelLookupKey = $deptCode === 'barang-bukti' ? 'barang_bukti' : $deptCode;
                                @endphp
                                <option
                                    value="{{ $deptCode }}"
                                    {{ $isSelected ? 'selected' : '' }}
                                >
                                    {{ \App\Models\JaksaMentor::DEPARTMENTS[$labelLookupKey] ?? $deptName }}
                                </option>
                            @endforeach
                        </select>

                        <select
                            name="is_active"
                            class="px-3 py-2 text-sm rounded-lg border border-slate-200 bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-[#0F3E2C] focus:border-[#0F3E2C] w-full sm:w-auto"
                            onchange="this.form.submit()"
                        >
                            <option value="">Semua Status</option>
                            <option value="1" {{ $activeFilters['is_active'] === '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ $activeFilters['is_active'] === '0' ? 'selected' : '' }}>Non-Aktif</option>
                        </select>
                    </div>
                </form>

                <form action="{{ route('admin.jaksa-mentors.filter.reset') }}" method="POST" class="inline-flex shrink-0 self-end sm:self-auto">
                    @csrf
                    <x-ui.button variant="ghost" size="sm" type="submit">
                        Reset
                    </x-ui.button>
                </form>
            </div>
        </x-ui.card>

        <!-- Tabel Master Data Jaksa -->
        <x-ui.card class="overflow-hidden border border-slate-200/80">
            <div class="overflow-x-auto">
                <x-ui.table>
                    <x-ui.table-header>
                        <x-ui.table-row>
                            <x-ui.table-head class="w-[180px]">NIP</x-ui.table-head>
                            <x-ui.table-head>Nama Lengkap Jaksa</x-ui.table-head>
                            <x-ui.table-head>Seksi / Bidang</x-ui.table-head>
                            <x-ui.table-head class="w-[200px]">Beban / Kapasitas Maks</x-ui.table-head>
                            <x-ui.table-head>Status</x-ui.table-head>
                            <x-ui.table-head class="text-right">Aksi</x-ui.table-head>
                        </x-ui.table-row>
                    </x-ui.table-header>
                    <x-ui.table-body>
                        @forelse ($jaksas as $jaksa)
                            @php
                                $used = $jaksa->active_mentees_count ?? 0;
                                $max = min(\App\Models\JaksaMentor::MAX_MENTEE_CAPACITY, max(0, (int) $jaksa->max_mentee_capacity));
                                $pct = $max > 0 ? min(100, round(($used / $max) * 100)) : 0;
                            @endphp
                            <x-ui.table-row class="hover:bg-slate-50/80">
                                <x-ui.table-cell class="font-mono text-xs font-semibold text-slate-900">
                                    {{ $jaksa->nip }}
                                </x-ui.table-cell>
                                <x-ui.table-cell>
                                    <div class="font-medium text-slate-900">
                                        {{ $jaksa->name }}
                                    </div>
                                </x-ui.table-cell>
                                <x-ui.table-cell>
                                    <x-ui.badge variant="secondary" class="text-xs font-semibold uppercase">
                                        {{ $jaksa->department }}
                                    </x-ui.badge>
                                </x-ui.table-cell>
                                <x-ui.table-cell>
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-slate-500">Terisi:</span>
                                            <span class="font-bold text-slate-900">
                                                {{ $used }} / {{ $max }}
                                            </span>
                                        </div>
                                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-[#0F3E2C] transition-all duration-300" style="width: 0%" data-progress-width="{{ $pct }}"></div>
                                        </div>
                                    </div>
                                </x-ui.table-cell>
                                <x-ui.table-cell>
                                    @if ($jaksa->is_active)
                                        <x-ui.badge variant="success" class="text-xs">
                                            Aktif
                                        </x-ui.badge>
                                    @else
                                        <x-ui.badge variant="outline" class="text-xs text-slate-700">
                                            Non-Aktif
                                        </x-ui.badge>
                                    @endif
                                </x-ui.table-cell>
                                <x-ui.table-cell class="text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Edit Modal Trigger -->
                                        <x-ui.button
                                            variant="outline"
                                            size="sm"
                                            type="button"
                                            data-jaksa-id="{{ $jaksa->id }}"
                                            data-nip="{{ $jaksa->nip }}"
                                            data-name="{{ $jaksa->name }}"
                                            data-department="{{ $jaksa->department }}"
                                            data-capacity="{{ $jaksa->max_mentee_capacity }}"
                                            data-is-active="{{ $jaksa->is_active ? 'true' : 'false' }}"
                                            onclick="openEditJaksaModal(this.dataset.jaksaId, this.dataset.nip, this.dataset.name, this.dataset.department, this.dataset.capacity, this.dataset.isActive === 'true')"
                                            class="min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 sm:h-8 px-2.5"
                                            aria-label="Edit {{ $jaksa->name }}"
                                            title="Ubah Data"
                                        >
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                        </x-ui.button>

                                        <!-- Toggle Status -->
                                        <form action="{{ route('admin.jaksa-mentors.toggle-status', $jaksa) }}" method="POST">
                                            @csrf
                                            <x-ui.button
                                                variant="secondary"
                                                size="sm"
                                                type="submit"
                                                class="min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 sm:h-8 px-2.5"
                                                aria-label="Ubah status {{ $jaksa->name }}"
                                                title="{{ $jaksa->is_active ? 'Nonaktifkan Jaksa' : 'Aktifkan Jaksa' }}"
                                            >
                                                <x-ui.icon name="{{ $jaksa->is_active ? 'toggle-right' : 'toggle-left' }}" class="h-3.5 w-3.5 text-slate-600" />
                                            </x-ui.button>
                                        </form>

                                        <!-- Delete Button -->
                                        <form
                                            id="delete-jaksa-{{ $jaksa->id }}"
                                            action="{{ route('admin.jaksa-mentors.destroy', $jaksa) }}"
                                            method="POST"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button
                                                variant="outline"
                                                size="sm"
                                                type="button"
                                                data-confirm-target="#delete-jaksa-{{ $jaksa->id }}"
                                                data-confirm-title="Hapus Data Jaksa"
                                                data-confirm-message="Apakah Anda yakin ingin menghapus data Jaksa {{ $jaksa->name }}?"
                                                data-confirm-text="Ya, Hapus"
                                                data-confirm-variant="destructive"
                                                onclick="confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, variant: this.dataset.confirmVariant })"
                                                class="min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 sm:h-8 px-2.5 text-rose-600 hover:text-rose-700 hover:bg-rose-50"
                                                aria-label="Hapus {{ $jaksa->name }}"
                                                title="Hapus Jaksa"
                                            >
                                                <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                                            </x-ui.button>
                                        </form>
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @empty
                            <x-ui.table-row>
                                <x-ui.table-cell colspan="6" class="py-8 text-center text-slate-600">
                                    <p class="text-sm font-medium text-slate-700">Tidak ada data Jaksa Pembimbing ditemukan.</p>
                                    <p class="text-xs text-slate-600 mt-1">Gunakan tombol "Tambah Jaksa" untuk memasukkan data master pembimbing baru.</p>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @endforelse
                    </x-ui.table-body>
                </x-ui.table>
            </div>

            @if ($jaksas->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $jaksas->links() }}
                </div>
            @endif
        </x-ui.card>

        <!-- Modal Dialog: Tambah Jaksa Pembimbing -->
        <x-ui.dialog
            id="dialog-create-jaksa"
            title="Tambah Jaksa Pembimbing Baru"
            description="Lengkapi informasi NIP, nama lengkap, penugasan seksi, dan kapasitas bimbingan."
        >
            <form action="{{ route('admin.jaksa-mentors.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <x-ui.label for="create_nip" :required="true">NIP (18 Digit)</x-ui.label>
                    <x-ui.input
                        type="text"
                        id="create_nip"
                        name="nip"
                        inputmode="numeric"
                        data-input-guard="digits"
                        placeholder="Contoh: 198501012010011001"
                        minlength="18"
                        maxlength="18"
                        pattern="\d{18}"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="create_name" :required="true">Nama Lengkap & Gelar</x-ui.label>
                    <x-ui.input
                        type="text"
                        id="create_name"
                        name="name"
                        maxlength="255"
                        placeholder="Contoh: Tri Nugroho, S.H., M.H."
                        required
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <x-ui.label for="create_department" :required="true">Seksi / Bidang</x-ui.label>
                        <select
                            id="create_department"
                            name="department"
                            required
                            class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm shadow-xs transition-colors focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            <option value="">-- Pilih Seksi --</option>
                            @foreach ($departments as $deptCode => $deptName)
                                <option value="{{ $deptCode }}">{{ $deptName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <x-ui.label for="create_max_mentee_capacity" :required="true">Kapasitas Maksimal</x-ui.label>
                        <x-ui.input
                            type="number"
                            id="create_max_mentee_capacity"
                            name="max_mentee_capacity"
                            value="1"
                            min="1"
                            max="1"
                            readonly
                            required
                            class="bg-slate-50 cursor-not-allowed"
                        />
                        <p class="text-xs text-slate-600">Aturan sistem: 1 Jaksa pembimbing hanya mengampu maksimal 1 anak magang aktif.</p>
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            checked
                            class="rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C]"
                        />
                        <span class="text-sm font-medium text-slate-700">Jaksa Aktif (Siap menerima mahasiswa)</span>
                    </label>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-ui.button variant="outline" size="sm" type="button" onclick="window.closeDialog('dialog-create-jaksa')">
                        Batal
                    </x-ui.button>
                    <x-ui.button variant="default" size="sm" type="submit" class="bg-[#0F3E2C] hover:bg-[#14533a] text-white">
                        <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                        Simpan Jaksa
                    </x-ui.button>
                </div>
            </form>
        </x-ui.dialog>

        <!-- Modal Dialog: Edit Jaksa Pembimbing -->
        <x-ui.dialog
            id="dialog-edit-jaksa"
            title="Ubah Data Jaksa Pembimbing"
            description="Perbarui informasi data pembimbing, seksi, kapasitas maksimal, atau status aktif."
        >
            <form id="form-edit-jaksa" action="" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="space-y-1.5">
                    <x-ui.label for="edit_nip" :required="true">NIP (18 Digit)</x-ui.label>
                    <x-ui.input
                        type="text"
                        id="edit_nip"
                        name="nip"
                        inputmode="numeric"
                        data-input-guard="digits"
                        minlength="18"
                        maxlength="18"
                        pattern="\d{18}"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="edit_name" :required="true">Nama Lengkap & Gelar</x-ui.label>
                    <x-ui.input
                        type="text"
                        id="edit_name"
                        name="name"
                        maxlength="255"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <x-ui.label for="edit_department" :required="true">Seksi / Bidang</x-ui.label>
                        <select
                            id="edit_department"
                            name="department"
                            required
                            class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm shadow-xs transition-colors focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                        >
                            @foreach ($departments as $deptCode => $deptName)
                                <option value="{{ $deptCode }}">{{ $deptName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <x-ui.label for="edit_max_mentee_capacity" :required="true">Kapasitas Maksimal</x-ui.label>
                        <x-ui.input
                            type="number"
                            id="edit_max_mentee_capacity"
                            name="max_mentee_capacity"
                            value="1"
                            min="1"
                            max="1"
                            readonly
                            required
                            class="bg-slate-50 cursor-not-allowed"
                        />
                        <p class="text-xs text-slate-600">Aturan sistem: 1 Jaksa pembimbing hanya mengampu maksimal 1 anak magang aktif.</p>
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input
                            type="checkbox"
                            id="edit_is_active"
                            name="is_active"
                            value="1"
                            class="rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C]"
                        />
                        <span class="text-sm font-medium text-slate-700">Jaksa Aktif (Siap menerima mahasiswa)</span>
                    </label>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-ui.button variant="outline" size="sm" type="button" onclick="window.closeDialog('dialog-edit-jaksa')">
                        Batal
                    </x-ui.button>
                    <x-ui.button variant="default" size="sm" type="submit" class="bg-[#0F3E2C] hover:bg-[#14533a] text-white">
                        <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                        Perbarui Data
                    </x-ui.button>
                </div>
            </form>
        </x-ui.dialog>
    </div>

    @push('scripts')
    <script>
        function openEditJaksaModal(id, nip, name, department, capacity, isActive) {
            const form = document.getElementById('form-edit-jaksa');
            form.action = @json(route('admin.jaksa-mentors.update', '__ID__')).replace('__ID__', String(id));

            document.getElementById('edit_nip').value = nip;
            document.getElementById('edit_name').value = name;
            const deptSelect = document.getElementById('edit_department');
            const aliasMap = {
                barang_bukti: 'barang-bukti',
                'barang-bukti': 'barang_bukti',
                intelijen: 'intel',
                intel: 'intelijen',
            };
            const optionValues = Array.from(deptSelect.options).map((opt) => opt.value);
            deptSelect.value = optionValues.includes(department)
                ? department
                : (optionValues.includes(aliasMap[department]) ? aliasMap[department] : department);
            document.getElementById('edit_max_mentee_capacity').value = 1;
            document.getElementById('edit_is_active').checked = (isActive === true || isActive === 'true' || isActive === '1' || isActive === 1);

            window.openDialog('dialog-edit-jaksa');
        }

        document.querySelectorAll('[data-progress-width]').forEach(function (el) {
            const width = Number(el.dataset.progressWidth);
            if (!Number.isNaN(width)) {
                el.style.width = `${Math.max(0, Math.min(100, width))}%`;
            }
        });
    </script>
    @endpush
</x-admin-layout>
