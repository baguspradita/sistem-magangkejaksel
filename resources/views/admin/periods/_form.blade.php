<div class="space-y-6">
    <!-- Section 1: Informasi Utama Periode -->
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title>Informasi Gelombang Pendaftaran</x-ui.card-title>
            <x-ui.card-description>Nama periode resmi dan status ketersediaan gelombang.</x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-4">
            <div class="space-y-1.5">
                <x-ui.label for="name" :required="true">Nama Periode / Gelombang</x-ui.label>
                <x-ui.input
                    id="name"
                    name="name"
                    value="{{ old('name', $period->name ?? '') }}"
                    placeholder="Contoh: Gelombang 1 - Semester Gasal 2026/2027"
                    maxlength="255"
                    :error="$errors->first('name')"
                    required
                />
                @error('name')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Toggle is_active -->
            <div class="flex items-start gap-3 p-4 rounded-lg border border-slate-200 bg-slate-50/50">
                <input type="hidden" name="is_active" value="0">
                <input
                    type="checkbox"
                    id="is_active"
                    name="is_active"
                    value="1"
                    {{ old('is_active', $period->is_active ?? true) ? 'checked' : '' }}
                    class="mt-1 h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C] cursor-pointer"
                >
                <div class="flex-1">
                    <label for="is_active" class="text-sm font-semibold text-slate-900 cursor-pointer select-none">
                        Status Periode Aktif
                    </label>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Jika dicentang, gelombang ini aktif dan dapat menerima pendaftaran pemohon dalam rentang jadwal yang ditentukan.
                    </p>
                </div>
            </div>
        </x-ui.card-content>
    </x-ui.card>

    <!-- Section 2: Jadwal Pendaftaran & Pelaksanaan Magang -->
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title class="flex items-center gap-2">
                <x-ui.icon name="clock" class="h-4 w-4 text-[#0F3E2C]" />
                <span>Jadwal Pendaftaran & Pelaksanaan Magang</span>
            </x-ui.card-title>
            <x-ui.card-description>Tentukan batas waktu pendaftaran online serta rentang tanggal pelaksanaan magang di Kejaksaan.</x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6 space-y-5">
            <!-- Pendaftaran -->
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">1. Jadwal Pendaftaran Online</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <x-ui.label for="registration_start_at" :required="true">Waktu Mulai Pendaftaran</x-ui.label>
                        <x-ui.input
                            type="datetime-local"
                            id="registration_start_at"
                            name="registration_start_at"
                            value="{{ old('registration_start_at', isset($period) && $period->registration_start_at ? $period->registration_start_at->format('Y-m-d\TH:i') : '') }}"
                            :error="$errors->first('registration_start_at')"
                            required
                        />
                        @error('registration_start_at')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <x-ui.label for="registration_end_at" :required="true">Waktu Penutupan Pendaftaran</x-ui.label>
                        <x-ui.input
                            type="datetime-local"
                            id="registration_end_at"
                            name="registration_end_at"
                            data-date-min-from="#registration_start_at"
                            value="{{ old('registration_end_at', isset($period) && $period->registration_end_at ? $period->registration_end_at->format('Y-m-d\TH:i') : '') }}"
                            :error="$errors->first('registration_end_at')"
                            required
                        />
                        @error('registration_end_at')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">2. Jadwal Pelaksanaan Magang</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <x-ui.label for="internship_start_date" :required="true">Tanggal Mulai Magang</x-ui.label>
                        <x-ui.input
                            type="date"
                            id="internship_start_date"
                            name="internship_start_date"
                            data-date-min-from="#registration_end_at"
                            value="{{ old('internship_start_date', isset($period) && $period->internship_start_date ? $period->internship_start_date->format('Y-m-d') : '') }}"
                            :error="$errors->first('internship_start_date')"
                            required
                        />
                        @error('internship_start_date')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <x-ui.label for="internship_end_date" :required="true">Tanggal Selesai Magang</x-ui.label>
                        <x-ui.input
                            type="date"
                            id="internship_end_date"
                            name="internship_end_date"
                            data-date-min-from="#internship_start_date"
                            value="{{ old('internship_end_date', isset($period) && $period->internship_end_date ? $period->internship_end_date->format('Y-m-d') : '') }}"
                            :error="$errors->first('internship_end_date')"
                            required
                        />
                        @error('internship_end_date')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </x-ui.card-content>
    </x-ui.card>

    <!-- Section 3: Alokasi Kuota Kapasitas FCFS per Kategori -->
    <x-ui.card>
        <x-ui.card-header class="border-b border-slate-200 pb-4">
            <x-ui.card-title class="flex items-center gap-2">
                <x-ui.icon name="users" class="h-4 w-4 text-[#0F3E2C]" />
                <span>Alokasi Kuota Kapasitas First-Come, First-Served</span>
            </x-ui.card-title>
            <x-ui.card-description>
                Kapasitas kuota (&le; 25 peserta) hanya diatur untuk kategori <strong>Magang Hukum</strong> dan <strong>Magang/PKL Non-Hukum &amp; SMA/SMK</strong>, sedangkan kategori kegiatan lainnya bersifat statis <strong>Tanpa Batas Kuota</strong>.
            </x-ui.card-description>
        </x-ui.card-header>

        <x-ui.card-content class="pt-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 gap-4">
                @foreach ($categories as $category)
                    @php
                        $hasQuotaLimit = $category->hasQuotaLimit();
                        $isMagangPool = in_array($category->slug, [\App\Models\SubmissionCategory::SLUG_MAGANG_HUKUM, \App\Models\SubmissionCategory::SLUG_MAGANG_NON_HUKUM], true);
                        $defaultCapacity = match ($category->slug) {
                            \App\Models\SubmissionCategory::SLUG_MAGANG_HUKUM => (int) (isset($period) ? ($period->kuota_hukum ?? \App\Models\SubmissionCategory::MAX_MAGANG_QUOTA) : \App\Models\SubmissionCategory::MAX_MAGANG_QUOTA),
                            \App\Models\SubmissionCategory::SLUG_MAGANG_NON_HUKUM => (int) (isset($period) ? ($period->kuota_non_hukum_sma ?? \App\Models\SubmissionCategory::MAX_MAGANG_QUOTA) : \App\Models\SubmissionCategory::MAX_MAGANG_QUOTA),
                            default => 0,
                        };
                        $fallbackCapacity = is_numeric($quotaMap[$category->id] ?? null) ? (int) $quotaMap[$category->id] : $defaultCapacity;
                        $rawCapacity = old('quotas.' . $category->id, $fallbackCapacity);
                        $currentCapacity = (is_scalar($rawCapacity) || $rawCapacity === null) ? $rawCapacity : $fallbackCapacity;
                        $numericCapacity = is_numeric($currentCapacity) ? (int) $currentCapacity : $fallbackCapacity;
                        $currentFilled = (int) ($filledMap[$category->id] ?? 0);
                        $remaining = max(0, $numericCapacity - $currentFilled);
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 flex flex-col justify-between space-y-3">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="font-bold text-sm text-slate-900">
                                    {{ $category->name }}
                                </span>
                                @if ($hasQuotaLimit)
                                    @if ($isMagangPool)
                                        <x-ui.badge variant="secondary" class="text-xs px-1.5 py-0 shrink-0">
                                            Maks 25
                                        </x-ui.badge>
                                    @endif
                                @else
                                    <x-ui.badge variant="success" class="text-xs px-1.5 py-0 shrink-0">
                                        Tanpa Batas Kuota
                                    </x-ui.badge>
                                @endif
                            </div>
                            @if ($category->description)
                                <p class="text-xs text-slate-500 line-clamp-2">
                                    {{ $category->description }}
                                </p>
                            @endif
                        </div>

                        @if ($hasQuotaLimit)
                            @if (isset($period))
                                <div class="rounded-md bg-white p-2 border border-slate-200 text-xs text-slate-600 flex justify-between items-center">
                                    <span>Terisi Saat Ini: <strong class="text-slate-900">{{ $currentFilled }}</strong></span>
                                    <span>Sisa: <strong class="{{ $remaining > 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $remaining }}</strong></span>
                                </div>
                            @endif

                            <div class="space-y-1.5">
                                <x-ui.label for="quota_{{ $category->id }}" :required="true">Kapasitas Kuota (Orang)</x-ui.label>
                                <x-ui.input
                                    type="number"
                                    id="quota_{{ $category->id }}"
                                    name="quotas[{{ $category->id }}]"
                                    data-category-slug="{{ $category->slug }}"
                                    value="{{ $currentCapacity }}"
                                    min="0"
                                    :max="$isMagangPool ? 25 : null"
                                    step="1"
                                    inputmode="numeric"
                                    data-input-guard="integer"
                                    placeholder="0"
                                    :error="$errors->first('quotas.' . $category->id)"
                                    required
                                />
                                @error('quotas.' . $category->id)
                                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            <div class="rounded-lg border border-emerald-200/80 bg-emerald-50/60 p-3 space-y-1">
                                <div class="flex items-center gap-1.5 text-xs font-semibold text-emerald-800">
                                    <x-ui.icon name="check-circle" class="h-3.5 w-3.5 text-emerald-600 shrink-0" />
                                    <span>Terbuka Sepanjang Tahun</span>
                                </div>
                                <p class="text-xs text-emerald-700/90 leading-relaxed">
                                    Tidak dibatasi kuota gelombang; dapat diajukan kapan saja.
                                </p>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @error('quotas')
                <p class="text-xs text-rose-600 mt-2">{{ $message }}</p>
            @enderror
            @error('quotas.*')
                <p class="text-xs text-rose-600 mt-2">{{ $message }}</p>
            @enderror
        </x-ui.card-content>
    </x-ui.card>

    <!-- Form Actions Footer -->
    <div class="flex items-center justify-end gap-3 pt-4">
        <x-ui.button as="a" href="{{ route('admin.periods.index') }}" variant="outline">
            Batal
        </x-ui.button>
        <x-ui.button type="submit" variant="default">
            <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
            Simpan Periode & Kuota
        </x-ui.button>
    </div>
</div>
