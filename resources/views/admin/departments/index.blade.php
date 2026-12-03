<x-admin-layout title="Manajemen Bidang" breadcrumb="Master Data > Manajemen Bidang">
    <div class="space-y-8">
        <!-- Page Header & Action Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="building" class="h-6 w-6 text-[#0F3E2C]" />
                    <span>Manajemen Bidang</span>
                </h1>
               
            </div>
            <div class="flex items-center gap-2.5">
                <x-ui.button
                    variant="default"
                    size="sm"
                    type="button"
                    onclick="window.openDialog('createDepartmentModal')"
                    class="bg-[#0F3E2C] hover:bg-[#14533a] text-white shadow-xs"
                >
                    <x-ui.icon name="plus" class="h-4 w-4 mr-1.5" />
                    Tambah Bidang
                </x-ui.button>
            </div>
        </div>

        <!-- Flash Notifications -->
        @if (session('success'))
            <div class="rounded-lg border border-slate-200 bg-white p-3.5 text-slate-800 shadow-2xs flex items-center gap-3">
                <div class="rounded-full bg-emerald-50 p-1.5 text-[#0F3E2C] shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
                <div class="flex-1 text-xs font-medium">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-rose-200 bg-white p-3.5 text-slate-800 shadow-2xs flex items-center gap-3">
                <div class="rounded-full bg-rose-50 p-1.5 text-rose-600 shrink-0">
                    <x-ui.icon name="alert-circle" class="h-4 w-4" />
                </div>
                <div class="flex-1 text-xs font-medium text-rose-700">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50/70 p-4 text-rose-800 shadow-2xs">
                <div class="flex items-start gap-3">
                    <x-ui.icon name="alert-circle" class="h-4 w-4 text-rose-600 mt-0.5 shrink-0" />
                    <div class="space-y-1 text-xs">
                        <p class="font-semibold">Terdapat kesalahan input pada formulir bidang:</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- 4 Bento Cards Statistik Bidang -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Bidang</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total'] }}</p>
                    <p class="text-xs text-slate-600">Terdaftar dalam master</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-[#0F3E2C] flex items-center justify-center shrink-0">
                    <x-ui.icon name="building" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Bidang Aktif</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['active'] }}</p>
                    <p class="text-xs text-slate-600">Tersedia untuk plotting</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Bidang Nonaktif</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['inactive'] }}</p>
                    <p class="text-xs text-slate-600">Sedang tidak digunakan</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <x-ui.icon name="toggle-left" class="h-4 w-4" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-5 flex items-center justify-between border border-slate-200/90 hover:border-slate-300 bg-white shadow-2xs transition-colors">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Peserta Sedang Magang</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['active_interns'] }}</p>
                    <p class="text-xs text-slate-600">Sedang aktif magang saat ini</p>
                </div>
                <div class="h-9 w-9 rounded-lg bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
                    <x-ui.icon name="users" class="h-4 w-4" />
                </div>
            </x-ui.card>
        </div>

        <!-- Filter & Search Section -->
        <x-ui.card class="p-4 border border-slate-200/80">
            <div class="flex flex-col sm:flex-row items-center gap-3">
                <form id="department-filter-form" action="{{ route('admin.departments.filter') }}" method="POST" class="flex flex-col sm:flex-row items-center gap-3 flex-1 w-full">
                    @csrf
                    <div class="relative flex-1 w-full">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                            <x-ui.icon name="search" class="h-4 w-4" />
                        </div>
                        <input
                            type="text"
                            name="q"
                            value="{{ $search }}"
                            maxlength="100"
                            placeholder="Cari berdasarkan nama bidang atau singkatan..."
                            class="w-full pl-9 pr-4 py-2 text-sm rounded-lg border border-slate-200 bg-white placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-[#0F3E2C] focus:border-[#0F3E2C]"
                        />
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <select
                            name="is_active"
                            aria-label="Filter Status Bidang"
                            class="px-3 py-2 text-sm rounded-lg border border-slate-200 bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-[#0F3E2C] focus:border-[#0F3E2C] w-full sm:w-auto"
                        >
                            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                            <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>

                        <x-ui.button type="submit" variant="default" size="sm" class="bg-[#0F3E2C] hover:bg-[#14533a] text-white h-9">
                            Filter
                        </x-ui.button>
                    </div>
                </form>

                @if ($search !== '' || $statusFilter !== 'all')
                    <form action="{{ route('admin.departments.filter.reset') }}" method="POST" class="shrink-0">
                        @csrf
                        <x-ui.button variant="outline" size="sm" type="submit" class="h-9">
                            Reset
                        </x-ui.button>
                    </form>
                @endif
            </div>
        </x-ui.card>

        <!-- Tabel Master Data Bidang -->
        <x-ui.card class="overflow-hidden border border-slate-200/80">
            <div class="overflow-x-auto">
                <x-ui.table>
                    <x-ui.table-header>
                        <x-ui.table-row>
                            <x-ui.table-head class="w-14 text-center">No</x-ui.table-head>
                            <x-ui.table-head class="min-w-[220px]">Nama</x-ui.table-head>
                            <x-ui.table-head class="min-w-[240px]">Deskripsi</x-ui.table-head>
                            <x-ui.table-head class="text-center w-[160px]">Peserta Sedang Magang</x-ui.table-head>
                            <x-ui.table-head class="text-center w-[150px]">Terisi / Kebutuhan</x-ui.table-head>
                            <x-ui.table-head class="text-center w-[120px]">Status Aktif</x-ui.table-head>
                            <x-ui.table-head class="text-right w-[150px]">Aksi</x-ui.table-head>
                        </x-ui.table-row>
                    </x-ui.table-header>
                    <x-ui.table-body>
                        @forelse ($departments as $department)
                            <x-ui.table-row class="hover:bg-slate-50/80">
                                <x-ui.table-cell class="text-center font-mono text-xs text-slate-500">
                                    {{ ($departments->firstItem() ?? 1) + $loop->index }}
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    <div class="flex flex-col gap-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-slate-900 text-sm">
                                                {{ $department->name }}
                                            </span>
                                        </div>
                                    </div>
                                </x-ui.table-cell>

                                <x-ui.table-cell>
                                    @if (filled($department->description))
                                        <p class="text-xs text-slate-600 line-clamp-2 max-w-md">
                                            {{ $department->description }}
                                        </p>
                                    @else
                                        <span class="text-xs text-slate-600 italic">Tidak ada deskripsi</span>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-center">
                                    @if ($department->active_placement_rotations_count > 0)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            {{ $department->active_placement_rotations_count }} Peserta Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                            0 Peserta
                                        </span>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-center">
                                    @php
                                        $activeRotCount = (int) $department->active_placement_rotations_count;
                                        $targetQuota = (int) ($department->target_quota ?? 0);
                                        $neededQuota = max(0, $targetQuota - $activeRotCount);
                                    @endphp
                                    @if ($targetQuota > 0)
                                        <div class="inline-flex flex-col items-center gap-0.5">
                                            <span class="text-xs font-bold text-slate-900">{{ $activeRotCount }} / {{ $targetQuota }}</span>
                                            @if ($neededQuota > 0)
                                                <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-xs font-semibold text-amber-800">
                                                    Butuh {{ $neededQuota }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-xs font-semibold text-emerald-800">
                                                    Terpenuhi
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="inline-flex flex-col items-center gap-0.5">
                                            <span class="text-xs font-semibold text-slate-700">{{ $activeRotCount }} aktif</span>
                                            <span class="text-xs text-slate-600">Fleksibel</span>
                                        </div>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-center whitespace-nowrap">
                                    @if ($department->is_active)
                                        <x-ui.badge variant="success" class="text-xs">
                                            Aktif
                                        </x-ui.badge>
                                    @else
                                        <x-ui.badge variant="secondary" class="text-xs text-slate-700">
                                            Nonaktif
                                        </x-ui.badge>
                                    @endif
                                </x-ui.table-cell>

                                <x-ui.table-cell class="text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Edit Modal Trigger -->
                                        <x-ui.button
                                            variant="outline"
                                            size="sm"
                                            type="button"
                                            data-id="{{ $department->id }}"
                                            data-name="{{ $department->name }}"
                                            data-abbreviation="{{ $department->abbreviation ?? '' }}"
                                            data-description="{{ $department->description ?? '' }}"
                                            data-target-quota="{{ (int) ($department->target_quota ?? 0) }}"
                                            data-is-active="{{ $department->is_active ? 'true' : 'false' }}"
                                            onclick="openEditDepartmentModal(this)"
                                            title="Ubah Data Bidang"
                                        >
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                        </x-ui.button>

                                        <!-- Toggle Status -->
                                        <form action="{{ route('admin.departments.toggle-status', $department) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <x-ui.button
                                                variant="secondary"
                                                size="sm"
                                                type="submit"
                                                title="{{ $department->is_active ? 'Nonaktifkan Bidang' : 'Aktifkan Bidang' }}"
                                            >
                                                <x-ui.icon
                                                    name="{{ $department->is_active ? 'toggle-right' : 'toggle-left' }}"
                                                    class="h-3.5 w-3.5 {{ $department->is_active ? 'text-[#0F3E2C]' : 'text-slate-500' }}"
                                                />
                                            </x-ui.button>
                                        </form>

                                        <!-- Delete Button -->
                                        <form
                                            id="delete-department-{{ $department->id }}"
                                            action="{{ route('admin.departments.destroy', $department) }}"
                                            method="POST"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button
                                                variant="outline"
                                                size="sm"
                                                type="button"
                                                data-confirm-target="#delete-department-{{ $department->id }}"
                                                data-confirm-title="Hapus Data Bidang"
                                                data-confirm-message="Apakah Anda yakin ingin menghapus bidang {{ $department->name }}?"
                                                data-confirm-text="Ya, Hapus"
                                                data-confirm-variant="destructive"
                                                onclick="confirmAction(this.dataset.confirmTarget, { title: this.dataset.confirmTitle, message: this.dataset.confirmMessage, confirmText: this.dataset.confirmText, variant: this.dataset.confirmVariant })"
                                                class="text-rose-600 hover:text-rose-700 hover:bg-rose-50"
                                                title="Hapus Bidang"
                                            >
                                                <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                                            </x-ui.button>
                                        </form>
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @empty
                            <x-ui.table-row>
                                <x-ui.table-cell colspan="7" class="py-8 text-center text-slate-600">
                                    <p class="text-sm font-medium text-slate-700">Tidak ada data bidang ditemukan.</p>
                                    <p class="text-xs text-slate-600 mt-1">Gunakan tombol "Tambah Bidang" untuk menambahkan data master bidang baru.</p>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @endforelse
                    </x-ui.table-body>
                </x-ui.table>
            </div>

            @if ($departments->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $departments->links() }}
                </div>
            @endif
        </x-ui.card>

        <!-- Modal Dialog: Tambah Bidang Baru -->
        <x-ui.dialog
            id="createDepartmentModal"
            title="Tambah Bidang Baru"
            description="Lengkapi informasi nama lengkap bidang, singkatan, dan deskripsi tugas."
        >
            <form action="{{ route('admin.departments.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <x-ui.label for="create_name" :required="true">Nama Lengkap Bidang</x-ui.label>
                    <x-ui.input
                        type="text"
                        id="create_name"
                        name="name"
                        placeholder="Contoh: Tindak Pidana Umum"
                        maxlength="150"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="create_abbreviation" :required="true">Singkatan Bidang</x-ui.label>
                    <x-ui.input
                        type="text"
                        id="create_abbreviation"
                        name="abbreviation"
                        placeholder="Contoh: PIDUM"
                        maxlength="50"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="create_description">Deskripsi Bidang</x-ui.label>
                    <x-ui.textarea
                        id="create_description"
                        name="description"
                        rows="3"
                        maxlength="2000"
                        placeholder="Deskripsi tugas, fungsi, dan tanggung jawab bidang..."
                    ></x-ui.textarea>
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="create_target_quota">Kebutuhan Peserta</x-ui.label>
                    <x-ui.input
                        type="number"
                        id="create_target_quota"
                        name="target_quota"
                        value="0"
                        min="0"
                        max="100"
                        step="1"
                        inputmode="numeric"
                        data-input-guard="integer"
                        placeholder="0"
                    />
                    <p class="text-xs text-slate-600 mt-1">Isi 0 jika kebutuhan peserta bersifat fleksibel (tanpa target tetap).</p>
                </div>

                <div class="pt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input
                            type="checkbox"
                            id="create_is_active"
                            name="is_active"
                            value="1"
                            checked
                            class="rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C]"
                        />
                        <span class="text-sm font-medium text-slate-700">Bidang Aktif (Tersedia untuk penempatan peserta)</span>
                    </label>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-ui.button variant="outline" size="sm" type="button" onclick="window.closeDialog('createDepartmentModal')">
                        Batal
                    </x-ui.button>
                    <x-ui.button variant="default" size="sm" type="submit" class="bg-[#0F3E2C] hover:bg-[#14533a] text-white">
                        <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                        Simpan Bidang
                    </x-ui.button>
                </div>
            </form>
        </x-ui.dialog>

        <!-- Modal Dialog: Edit Bidang -->
        <x-ui.dialog
            id="editDepartmentModal"
            title="Edit Data Bidang"
            description="Perbarui informasi nama bidang, singkatan, deskripsi, atau status aktif."
        >
            <form
                id="form-edit-department"
                action=""
                data-update-url-template="{{ route('admin.departments.update', '__DEPARTMENT_ID__') }}"
                method="POST"
                class="space-y-4"
            >
                @csrf
                @method('PUT')
                <div class="space-y-1.5">
                    <x-ui.label for="edit_name" :required="true">Nama Lengkap Bidang</x-ui.label>
                    <x-ui.input
                        type="text"
                        id="edit_name"
                        name="name"
                        placeholder="Contoh: Tindak Pidana Umum"
                        maxlength="150"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="edit_abbreviation" :required="true">Singkatan Bidang</x-ui.label>
                    <x-ui.input
                        type="text"
                        id="edit_abbreviation"
                        name="abbreviation"
                        placeholder="Contoh: PIDUM"
                        maxlength="50"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="edit_description">Deskripsi Bidang</x-ui.label>
                    <x-ui.textarea
                        id="edit_description"
                        name="description"
                        rows="3"
                        maxlength="2000"
                    ></x-ui.textarea>
                </div>

                <div class="space-y-1.5">
                    <x-ui.label for="edit_target_quota">Kebutuhan Peserta</x-ui.label>
                    <x-ui.input
                        type="number"
                        id="edit_target_quota"
                        name="target_quota"
                        value="0"
                        min="0"
                        max="100"
                        step="1"
                        inputmode="numeric"
                        data-input-guard="integer"
                        placeholder="0"
                    />
                    <p class="text-xs text-slate-600 mt-1">Isi 0 jika kebutuhan peserta bersifat fleksibel (tanpa target tetap).</p>
                </div>

                <div class="pt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input
                            type="checkbox"
                            id="edit_is_active"
                            name="is_active"
                            value="1"
                            class="rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C]"
                        />
                        <span class="text-sm font-medium text-slate-700">Bidang Aktif (Tersedia untuk penempatan peserta)</span>
                    </label>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-ui.button variant="outline" size="sm" type="button" onclick="window.closeDialog('editDepartmentModal')">
                        Batal
                    </x-ui.button>
                    <x-ui.button variant="default" size="sm" type="submit" class="bg-[#0F3E2C] hover:bg-[#14533a] text-white">
                        <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                        Perbarui Bidang
                    </x-ui.button>
                </div>
            </form>
        </x-ui.dialog>
    </div>

    @push('scripts')
    <script>
        function openEditDepartmentModal(button) {
            const form = document.getElementById('form-edit-department');
            const template = form.dataset.updateUrlTemplate;
            form.action = template.replace('__DEPARTMENT_ID__', button.dataset.id);

            document.getElementById('edit_name').value = button.dataset.name || '';
            document.getElementById('edit_abbreviation').value = button.dataset.abbreviation || '';
            document.getElementById('edit_description').value = button.dataset.description || '';
            document.getElementById('edit_target_quota').value = button.dataset.targetQuota ?? '0';
            document.getElementById('edit_is_active').checked = button.dataset.isActive === 'true';

            window.openDialog('editDepartmentModal');
        }
    </script>
    @endpush
</x-admin-layout>