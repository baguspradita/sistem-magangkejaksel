@php
    $user = $registration->user ?? null;
    $profile = $registration->applicantProfile ?? $user?->applicantProfile ?? null;
    $practice = $registration->practiceDetail ?? null;
    $activity = $registration->activityDetail ?? null;
    $isEdit = isset($registration) && $registration->exists;
    $facultiesList = isset($faculties)
        ? collect($faculties)
        : collect($studyPrograms ?? [])
            ->where('kategori', '!=', \App\Models\StudyProgram::KATEGORI_SMA_SMK)
            ->pluck('faculty')
            ->filter(fn (?string $item): bool => filled($item))
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    $currentAdminApplicantType = old('applicant_type', $profile?->applicant_type ?? 'mahasiswa');
    $currentAdminFaculty = old('faculty', $profile?->faculty ?? $practice?->faculty ?? '');
    $hasMissingAdminFaculty = filled($currentAdminFaculty)
        && $currentAdminApplicantType === 'mahasiswa'
        && $currentAdminFaculty !== 'SMA / SMK'
        && ! $facultiesList->contains($currentAdminFaculty);
@endphp

<div class="space-y-8">
    <!-- Bagian 1: Akun & Identitas Pemohon -->
    <x-ui.card class="p-5 sm:p-6 space-y-5">
        <div class="border-b border-slate-100 pb-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                <x-ui.icon name="user" class="h-4 w-4 text-[#0F3E2C]" />
                <span>1. Akun & Identitas Pribadi Pemohon</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Informasi akun login pemohon dan data pribadi.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- Nama Lengkap -->
            <div class="sm:col-span-2 lg:col-span-2">
                <x-ui.label for="name" required>Nama Lengkap</x-ui.label>
                <x-ui.input
                    id="name"
                    name="name"
                    type="text"
                    maxlength="255"
                    required
                    placeholder="Contoh: Aulia Rahma"
                    value="{{ old('name', $user?->name) }}"
                    class="mt-1"
                />
                @error('name')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tipe Pemohon -->
            <div>
                <x-ui.label for="applicant_type" required>Tipe Pemohon</x-ui.label>
                <select
                    id="applicant_type"
                    name="applicant_type"
                    required
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                    <option value="mahasiswa" {{ $currentAdminApplicantType === 'mahasiswa' ? 'selected' : '' }}>
                        Mahasiswa (S1 / D3 / D4)
                    </option>
                    <option value="siswa_smk" {{ $currentAdminApplicantType === 'siswa_smk' ? 'selected' : '' }}>
                        Siswa SMA/SMK (PKL)
                    </option>
                    <option value="umum" {{ $currentAdminApplicantType === 'umum' ? 'selected' : '' }}>
                        Umum (Guru / Lembaga / Non-Akademik)
                    </option>
                </select>
                @error('applicant_type')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div class="lg:col-span-2">
                <x-ui.label for="email" required>Alamat Email</x-ui.label>
                <x-ui.input
                    id="email"
                    name="email"
                    type="email"
                    maxlength="255"
                    required
                    placeholder="email@instansi.ac.id"
                    value="{{ old('email', $user?->email) }}"
                    class="mt-1"
                />
                @error('email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- No Telepon -->
            <div>
                <x-ui.label for="phone_number">No. Telepon / WhatsApp</x-ui.label>
                <x-ui.input
                    id="phone_number"
                    name="phone_number"
                    type="tel"
                    inputmode="tel"
                    data-input-guard="phone"
                    maxlength="15"
                    pattern="^(\+62|62|0)8[0-9]{7,12}$"
                    title="Gunakan format nomor WhatsApp Indonesia (contoh: 081234567890 atau +6281234567890)"
                    placeholder="08123456789"
                    value="{{ old('phone_number', $user?->phone_number) }}"
                    class="mt-1"
                />
                @error('phone_number')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Jenis Kelamin -->
            @php
                $rawGender = old('gender', $profile?->gender);
                $selectedGender = match ($rawGender) {
                    'L', 'Laki-laki' => 'Laki-laki',
                    'P', 'Perempuan' => 'Perempuan',
                    default => '',
                };
            @endphp
            <div>
                <x-ui.label for="gender">Jenis Kelamin</x-ui.label>
                <select
                    id="gender"
                    name="gender"
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                    <option value="" @selected($selectedGender === '')>Pilih Jenis Kelamin</option>
                    <option value="Laki-laki" @selected($selectedGender === 'Laki-laki')>Laki-laki</option>
                    <option value="Perempuan" @selected($selectedGender === 'Perempuan')>Perempuan</option>
                </select>
                @error('gender')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tempat Lahir -->
            <div>
                <x-ui.label for="birth_place">Tempat Lahir</x-ui.label>
                <x-ui.input
                    id="birth_place"
                    name="birth_place"
                    type="text"
                    maxlength="100"
                    placeholder="Contoh: Sleman"
                    value="{{ old('birth_place', $profile?->birth_place) }}"
                    class="mt-1"
                />
                @error('birth_place')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tanggal Lahir -->
            <div>
                <x-ui.label for="birth_date">Tanggal Lahir</x-ui.label>
                <x-ui.input
                    id="birth_date"
                    name="birth_date"
                    type="date"
                    min="1900-01-01"
                    max="{{ now()->subDay()->toDateString() }}"
                    value="{{ old('birth_date', $profile?->birth_date ? $profile->birth_date->format('Y-m-d') : '') }}"
                    class="mt-1"
                />
                @error('birth_date')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Alamat Domisili -->
            <div class="sm:col-span-2 lg:col-span-3">
                <x-ui.label for="address">Alamat Domisili / Tempat Tinggal</x-ui.label>
                <textarea
                    id="address"
                    name="address"
                    rows="2"
                    maxlength="1000"
                    placeholder="Jl. Kaliurang KM 5, Sleman, D.I. Yogyakarta"
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >{{ old('address', $profile?->address) }}</textarea>
                @error('address')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            @if ($isEdit)
                <!-- Status Akun Aktif -->
                <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-2 pt-2 border-t border-slate-100">
                    <input
                        type="checkbox"
                        id="is_active"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $user?->is_active ?? true) ? 'checked' : '' }}
                        class="h-4 w-4 rounded border-slate-300 text-[#0F3E2C] focus:ring-[#0F3E2C]"
                    />
                    <label for="is_active" class="text-xs font-semibold text-slate-800">
                        Akun Pengguna Aktif (Bisa Login)
                    </label>
                </div>
            @endif
        </div>
    </x-ui.card>

    <!-- Bagian 2: Data Pendidikan / Instansi Asal -->
    <x-ui.card class="p-5 sm:p-6 space-y-5">
        <div class="border-b border-slate-100 pb-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                <x-ui.icon name="layers" class="h-4 w-4 text-[#0F3E2C]" />
                <span>2. Data Pendidikan & Institusi Asal</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Asal universitas/sekolah, fakultas, program studi, dan rekam akademik.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- Nama Institusi -->
            <div class="sm:col-span-2">
                <x-ui.label for="institution_name" required>Nama Institusi / Universitas / Sekolah</x-ui.label>
                <x-ui.input
                    id="institution_name"
                    name="institution_name"
                    type="text"
                    maxlength="255"
                    required
                    placeholder="Contoh: Universitas Gadjah Mada"
                    value="{{ old('institution_name', $profile?->institution_name) }}"
                    class="mt-1"
                />
                @error('institution_name')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- NIM / NISN -->
            <div>
                <x-ui.label for="nim_nisn">NIM / NISN</x-ui.label>
                <x-ui.input
                    id="nim_nisn"
                    name="nim_nisn"
                    type="text"
                    data-input-guard="nim-nisn"
                    maxlength="50"
                    pattern="[A-Za-z0-9/.-]+"
                    placeholder="Contoh: 21/478921/HK/22819"
                    value="{{ old('nim_nisn', $profile?->nim_nisn) }}"
                    class="mt-1"
                />
                @error('nim_nisn')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Fakultas -->
            <div id="admin-faculty-wrapper" class="{{ $currentAdminApplicantType === 'mahasiswa' ? '' : 'hidden' }}">
                <x-ui.label for="faculty">Fakultas</x-ui.label>
                <select
                    id="faculty"
                    name="faculty"
                    @disabled($currentAdminApplicantType !== 'mahasiswa')
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                    <option value="">Pilih Fakultas</option>
                    @if ($hasMissingAdminFaculty)
                        <option value="{{ $currentAdminFaculty }}" selected>{{ $currentAdminFaculty }}</option>
                    @endif
                    @foreach ($facultiesList as $fac)
                        <option value="{{ $fac }}" {{ $currentAdminFaculty === $fac ? 'selected' : '' }}>
                            {{ $fac }}
                        </option>
                    @endforeach
                </select>
                @error('faculty')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Program Studi -->
            <div id="admin-study-program-wrapper" class="{{ $currentAdminApplicantType === 'umum' ? 'hidden' : '' }}">
                <x-ui.label for="study_program" required>Program Studi / Jurusan</x-ui.label>
                <x-ui.input
                    id="study_program"
                    name="study_program"
                    type="text"
                    maxlength="255"
                    :required="$currentAdminApplicantType !== 'umum'"
                    :disabled="$currentAdminApplicantType === 'umum'"
                    placeholder="Contoh: Ilmu Hukum / Ekonomi Syariah"
                    value="{{ old('study_program', $profile?->study_program) }}"
                    class="mt-1"
                />
                @error('study_program')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Semester -->
            <div id="admin-semester-wrapper" class="{{ $currentAdminApplicantType === 'mahasiswa' ? '' : 'hidden' }}">
                <x-ui.label for="semester" required>Semester</x-ui.label>
                <x-ui.input
                    id="semester"
                    name="semester"
                    type="number"
                    inputmode="numeric"
                    data-input-guard="integer"
                    step="1"
                    min="1"
                    max="14"
                    :required="$currentAdminApplicantType === 'mahasiswa'"
                    :disabled="$currentAdminApplicantType !== 'mahasiswa'"
                    placeholder="Contoh: 6"
                    value="{{ old('semester', $profile?->semester ?? ($currentAdminApplicantType === 'mahasiswa' ? 1 : '')) }}"
                    class="mt-1"
                />
                @error('semester')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </x-ui.card>

    <!-- Bagian 3: Data Gelombang, Kategori & Status Pendaftaran -->
    <x-ui.card class="p-5 sm:p-6 space-y-5">
        <div class="border-b border-slate-100 pb-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                <x-ui.icon name="calendar" class="h-4 w-4 text-[#0F3E2C]" />
                <span>3. Data Gelombang, Kategori & Status Pendaftaran</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Penetapan gelombang kuota magang, kategori pengajuan, dan status administrasi.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- Periode Gelombang -->
            <div>
                <x-ui.label for="period_id" id="period_id_label">Gelombang Periode (Wajib untuk Magang)</x-ui.label>
                <select
                    id="period_id"
                    name="period_id"
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                    <option value="">Pilih Periode Gelombang (Khusus Magang)</option>
                    @foreach ($periods as $prd)
                        <option value="{{ $prd->id }}" {{ old('period_id', $registration->period_id ?? '') == $prd->id ? 'selected' : '' }}>
                            {{ $prd->name }} {{ $prd->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                <p id="period_unlimited_hint" class="hidden mt-1 text-xs text-emerald-700 font-medium">
                    Layanan non-magang (Penelitian, Penkum, Pengadilan Semu) tidak terikat gelombang periode.
                </p>
                @error('period_id')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Kategori Pengajuan -->
            <div>
                <x-ui.label for="category_id" required>Kategori Pengajuan</x-ui.label>
                <select
                    id="category_id"
                    name="category_id"
                    required
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                    <option value="">Pilih Kategori Layanan</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" data-slug="{{ $cat->slug }}" data-abstract="{{ $cat->has_abstract ? '1' : '0' }}" data-has-whitelist="{{ $cat->studyPrograms->isNotEmpty() ? '1' : '0' }}" {{ old('category_id', $registration->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                <p id="category-program-hint" class="mt-1 text-xs text-slate-600">
                    Mahasiswa S1 mengikuti program Magang; Mahasiswa D3/D4 dan Siswa SMA/SMK mengikuti program PKL di kategori Non-Hukum.
                </p>
                <p id="krs-hukum-notice" class="hidden mt-1.5 rounded border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-900">
                    Syarat Khusus Magang Hukum: Wajib melengkapi berkas KRS Semester 5.
                </p>
                @error('category_id')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status Pendaftaran (Otomatis Sistem / Read-Only) -->
            <div class="sm:col-span-2 lg:col-span-1">
                <x-ui.label>Status Pendaftaran</x-ui.label>
                @php
                    $statusVariant = \App\Http\Controllers\Admin\RegistrationManagementController::STATUS_VARIANTS[$registration->status ?? ''] ?? 'secondary';
                    $statusLabel = $registration->statusLabel();
                @endphp
                <div class="mt-1 rounded-md border border-slate-200 bg-slate-50 px-3 py-2">
                    <x-ui.badge variant="{{ $statusVariant }}" class="text-xs font-semibold">
                        {{ $statusLabel }}
                    </x-ui.badge>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                        Status dikelola otomatis oleh sistem melalui alur verifikasi, penempatan, dan rotasi.
                    </p>
                </div>
            </div>

            <!-- Keterangan Tambahan -->
            <div class="sm:col-span-2 lg:col-span-3">
                <x-ui.label for="motivation">Keterangan Tambahan</x-ui.label>
                <textarea
                    id="motivation"
                    name="motivation"
                    rows="3"
                    maxlength="5000"
                    placeholder="Tuliskan keterangan tambahan atau informasi pendukung pengajuan..."
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >{{ old('motivation', $registration->motivation ?? '') }}</textarea>
                @error('motivation')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Catatan Admin -->
            <div class="sm:col-span-2 lg:col-span-3">
                <x-ui.label for="keterangan_admin">Catatan Admin</x-ui.label>
                <textarea
                    id="keterangan_admin"
                    name="keterangan_admin"
                    rows="2"
                    maxlength="2000"
                    placeholder="Catatan internal administrator terhadap pendaftar ini..."
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >{{ old('keterangan_admin', $registration->keterangan_admin ?? '') }}</textarea>
                @error('keterangan_admin')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </x-ui.card>

    <!-- Bagian 4: Detail Praktik / Kegiatan -->
    <x-ui.card class="p-5 sm:p-6 space-y-5">
        <div class="border-b border-slate-100 pb-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                <x-ui.icon name="file-text" class="h-4 w-4 text-[#0F3E2C]" />
                <span>4. Detail Teknis Praktik / Kegiatan Lapangan</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Lengkapi parameter teknis sesuai kategori (Magang/PKL atau Kegiatan Penelitian).</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- Program Studi Mitra (Untuk Magang/PKL) -->
            <div data-detail-group="practice">
                <x-ui.label for="study_program_id">Program Studi Mitra (Kejaksaan)</x-ui.label>
                <select
                    id="study_program_id"
                    name="study_program_id"
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                    <option value="">Pilih Program Studi Mitra</option>
                    @foreach ($studyPrograms as $sp)
                        <option value="{{ $sp->id }}" data-kategori="{{ $sp->kategori }}" data-jenjang="{{ $sp->jenjang }}" data-category-ids="{{ $sp->submissionCategories->pluck('id')->sort()->implode(',') }}" data-category-slugs="{{ $sp->submissionCategories->pluck('slug')->sort()->implode(',') }}" {{ old('study_program_id', $practice?->study_program_id) == $sp->id ? 'selected' : '' }}>
                            {{ $sp->name }} ({{ $sp->kategori === 'SMA_SMK' ? 'SMA/SMK' : ($sp->jenjang === 'DIPLOMA' ? 'D3/D4 Vokasi' : ($sp->kategori === 'NON_HUKUM' ? 'Non-Hukum D3 - S1' : 'Hukum S1')) }})
                        </option>
                    @endforeach
                </select>
                @error('study_program_id')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Jenis Program -->
            <div data-detail-group="practice">
                <x-ui.label for="jenis_program">Jenis Program</x-ui.label>
                <select
                    id="jenis_program"
                    name="jenis_program"
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                    <option value="MAGANG" {{ old('jenis_program', $practice?->jenis_program ?? 'MAGANG') === 'MAGANG' ? 'selected' : '' }}>
                        MAGANG (Mahasiswa S1)
                    </option>
                    <option value="PKL" {{ old('jenis_program', $practice?->jenis_program) === 'PKL' ? 'selected' : '' }}>
                        PKL (Mahasiswa D3/D4 &amp; Siswa SMA/SMK)
                    </option>
                </select>
                @error('jenis_program')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Skema Pengajuan (Individu) -->
            <div>
                <x-ui.label>Skema Pengajuan</x-ui.label>
                <div class="mt-1 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700">
                    Individu (1 Peserta)
                </div>
            </div>

            <!-- Tujuan Magang / PKL -->
            <div class="sm:col-span-2 lg:col-span-3" data-detail-group="practice">
                <x-ui.label for="tujuan">Tujuan Magang / PKL</x-ui.label>
                <textarea
                    id="tujuan"
                    name="tujuan"
                    rows="2"
                    maxlength="5000"
                    placeholder="Tujuan magang / PKL di Kejaksaan Negeri Sleman..."
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >{{ old('tujuan', $practice?->tujuan) }}</textarea>
                @error('tujuan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Jenis Kegiatan (Penelitian / Kegiatan Non-Magang) -->
            <div data-detail-group="activity">
                <x-ui.label for="jenis_kegiatan">Jenis Kegiatan Non-Magang</x-ui.label>
                <select
                    id="jenis_kegiatan"
                    name="jenis_kegiatan"
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >
                    <option value="">Bukan Kegiatan Non-Magang</option>
                    <option value="PENELITIAN" {{ old('jenis_kegiatan', $activity?->jenis_kegiatan ?? 'PENELITIAN') === 'PENELITIAN' ? 'selected' : '' }}>
                        Penelitian / Riset Mahasiswa
                    </option>
                    <option value="PENKUM_LUHKUM" {{ old('jenis_kegiatan', $activity?->jenis_kegiatan) === 'PENKUM_LUHKUM' ? 'selected' : '' }}>
                        Penerangan &amp; Penyuluhan Hukum (Penkum / Luhkum)
                    </option>
                    <option value="PENGADILAN_SEMU" {{ old('jenis_kegiatan', $activity?->jenis_kegiatan) === 'PENGADILAN_SEMU' ? 'selected' : '' }}>
                        Pendampingan Sidang Pengadilan Semu (Moot Court)
                    </option>
                </select>
            </div>

            <!-- Judul Kegiatan -->
            <div class="sm:col-span-2" data-detail-group="activity">
                <x-ui.label for="judul_kegiatan">Judul Kegiatan</x-ui.label>
                <x-ui.input
                    id="judul_kegiatan"
                    name="judul_kegiatan"
                    type="text"
                    maxlength="255"
                    placeholder="Contoh: Analisis Efektivitas Mediasi Penal dalam Kasus..."
                    value="{{ old('judul_kegiatan', $activity?->judul_kegiatan) }}"
                    class="mt-1"
                />
                @error('judul_kegiatan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tanggal Pelaksanaan -->
            <div data-detail-group="activity">
                <x-ui.label for="tanggal_pelaksanaan">Tanggal Pelaksanaan</x-ui.label>
                <x-ui.input
                    id="tanggal_pelaksanaan"
                    name="tanggal_pelaksanaan"
                    type="date"
                    value="{{ old('tanggal_pelaksanaan', $activity?->tanggal_pelaksanaan ? $activity->tanggal_pelaksanaan->format('Y-m-d') : '') }}"
                    class="mt-1"
                />
            </div>

            <!-- Deskripsi Kegiatan -->
            <div class="sm:col-span-2" data-detail-group="activity">
                <x-ui.label for="deskripsi_kegiatan">Deskripsi Kegiatan</x-ui.label>
                <textarea
                    id="deskripsi_kegiatan"
                    name="deskripsi_kegiatan"
                    rows="2"
                    maxlength="10000"
                    placeholder="Rincian teknis permohonan narasumber, wawancara data, atau pendampingan jaksa..."
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >{{ old('deskripsi_kegiatan', $activity?->deskripsi_kegiatan) }}</textarea>
                @error('deskripsi_kegiatan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Abstrak Penelitian -->
            <div class="sm:col-span-2 lg:col-span-3" data-detail-group="abstract">
                <x-ui.label for="research_abstract">Abstrak Penelitian</x-ui.label>
                <textarea
                    id="research_abstract"
                    name="research_abstract"
                    rows="3"
                    maxlength="10000"
                    placeholder="Ringkasan topik, rumusan masalah, atau rencana penelitian..."
                    class="mt-1 w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                >{{ old('research_abstract', $registration->research_abstract ?? '') }}</textarea>
                @error('research_abstract')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </x-ui.card>
</div>

<script>
    (function () {
        const categorySelect = document.getElementById('category_id');
        const categoryHint = document.getElementById('category-program-hint');
        const krsHukumNotice = document.getElementById('krs-hukum-notice');
        const applicantTypeSelect = document.getElementById('applicant_type');
        const facultyWrapper = document.getElementById('admin-faculty-wrapper');
        const facultySelect = document.getElementById('faculty');
        const studyProgramWrapper = document.getElementById('admin-study-program-wrapper');
        const studyProgramInput = document.getElementById('study_program');
        const semesterWrapper = document.getElementById('admin-semester-wrapper');
        const semesterInput = document.getElementById('semester');
        const studyProgramSelect = document.getElementById('study_program_id');
        const jenisProgramSelect = document.getElementById('jenis_program');
        const periodSelect = document.getElementById('period_id');
        const periodUnlimitedHint = document.getElementById('period_unlimited_hint');
        const jenisKegiatanSelect = document.getElementById('jenis_kegiatan');

        const practiceSlugs = ['magang-hukum', 'magang-pkl-non-hukum', 'magang-pkl', 'magang-reguler', 'pkl-smk'];
        const activitySlugs = ['penelitian', 'penelitian-riset', 'penkum-luhkum', 'pengadilan-semu'];

        function syncApplicantTypeAcademicVisibility() {
            const applicantType = applicantTypeSelect ? applicantTypeSelect.value : 'mahasiswa';
            const isMahasiswa = applicantType === 'mahasiswa';
            const isUmum = applicantType === 'umum';

            if (facultyWrapper) {
                facultyWrapper.classList.toggle('hidden', !isMahasiswa);
            }
            if (facultySelect) {
                facultySelect.disabled = !isMahasiswa;
                if (!isMahasiswa) {
                    facultySelect.value = '';
                }
            }

            if (studyProgramWrapper) {
                studyProgramWrapper.classList.toggle('hidden', isUmum);
            }
            if (studyProgramInput) {
                studyProgramInput.disabled = isUmum;
                studyProgramInput.required = !isUmum;
            }

            if (semesterWrapper) {
                semesterWrapper.classList.toggle('hidden', !isMahasiswa);
            }
            if (semesterInput) {
                semesterInput.disabled = !isMahasiswa;
                semesterInput.required = isMahasiswa;
            }
        }

        function detectDiplomaSelection() {
            if (studyProgramSelect) {
                const selectedSp = studyProgramSelect.options[studyProgramSelect.selectedIndex];
                if (selectedSp && selectedSp.value && selectedSp.dataset.jenjang === 'DIPLOMA') {
                    return true;
                }
            }
            const prodiText = studyProgramInput ? studyProgramInput.value : '';
            return /\b(d\s?-?\s?[1-4]|diploma|sarjana terapan)\b/i.test(prodiText);
        }

        function syncCategoryAndStudyProgramFields() {
            if (!categorySelect) return;

            const selectedOption = categorySelect.options[categorySelect.selectedIndex];
            const slug = selectedOption ? (selectedOption.dataset.slug || '') : '';
            const isActivity = activitySlugs.includes(slug);
            const isPractice = practiceSlugs.includes(slug) || (!isActivity && slug !== '');
            const hasAbstract = selectedOption?.dataset.abstract === '1' || slug === 'penelitian';

            if (categoryHint) {
                if (slug === 'magang-hukum') {
                    categoryHint.textContent = 'Khusus Mahasiswa S1 Hukum (Program MAGANG, didampingi Jaksa Pembimbing). Wajib melengkapi berkas KRS Semester 5.';
                } else if (slug === 'magang-pkl-non-hukum') {
                    categoryHint.textContent = 'Mahasiswa S1 Non-Hukum (MAGANG) serta Mahasiswa D3/D4 & Siswa SMA/SMK (PKL): rotasi manual antar bidang tanpa Jaksa Pembimbing.';
                } else if (slug === 'penelitian') {
                    categoryHint.textContent = 'Layanan penelitian akademik, pengambilan data perkara, wawancara narasumber, dan skripsi/tesis (Buka sepanjang tahun, non-kuota).';
                } else if (slug === 'penkum-luhkum') {
                    categoryHint.textContent = 'Layanan penerangan hukum dan penyuluhan hukum kejaksaan (Buka sepanjang tahun, non-kuota).';
                } else if (slug === 'pengadilan-semu') {
                    categoryHint.textContent = 'Layanan bimbingan teknis dan simulasi persidangan semu Moot Court FH (Buka sepanjang tahun, non-kuota).';
                } else {
                    categoryHint.textContent = 'Layanan kegiatan non-magang Kejaksaan Negeri Sleman (Buka sepanjang tahun, non-kuota).';
                }
            }

            if (krsHukumNotice) {
                krsHukumNotice.classList.toggle('hidden', slug !== 'magang-hukum');
            }

            if (periodSelect) {
                periodSelect.required = isPractice;
                if (!isPractice) {
                    periodSelect.value = '';
                }
            }
            if (periodUnlimitedHint) {
                periodUnlimitedHint.classList.toggle('hidden', !isActivity);
            }

            if (jenisKegiatanSelect && isActivity) {
                if (slug === 'penelitian') {
                    jenisKegiatanSelect.value = 'PENELITIAN';
                } else if (slug === 'penkum-luhkum') {
                    jenisKegiatanSelect.value = 'PENKUM_LUHKUM';
                } else if (slug === 'pengadilan-semu') {
                    jenisKegiatanSelect.value = 'PENGADILAN_SEMU';
                }
            }

            document.querySelectorAll('[data-detail-group="practice"]').forEach(function (el) {
                el.classList.toggle('hidden', isActivity);
            });
            document.querySelectorAll('[data-detail-group="activity"]').forEach(function (el) {
                el.classList.toggle('hidden', isPractice && !isActivity);
            });
            document.querySelectorAll('[data-detail-group="abstract"]').forEach(function (el) {
                el.classList.toggle('hidden', !hasAbstract);
            });

            if (applicantTypeSelect) {
                const smkOption = applicantTypeSelect.querySelector('option[value="siswa_smk"]');
                const umumOption = applicantTypeSelect.querySelector('option[value="umum"]');
                if (slug === 'magang-hukum') {
                    if (smkOption) smkOption.disabled = true;
                    if (umumOption) umumOption.disabled = true;
                    if (applicantTypeSelect.value !== 'mahasiswa') {
                        applicantTypeSelect.value = 'mahasiswa';
                    }
                } else if (slug === 'magang-pkl-non-hukum') {
                    if (smkOption) smkOption.disabled = false;
                    if (umumOption) umumOption.disabled = true;
                    if (applicantTypeSelect.value === 'umum') {
                        applicantTypeSelect.value = 'mahasiswa';
                    }
                } else {
                    if (smkOption) smkOption.disabled = false;
                    if (umumOption) umumOption.disabled = false;
                }
            }

            syncApplicantTypeAcademicVisibility();

            if (studyProgramSelect) {
                const selectedCategoryId = String(categorySelect.value || '');
                const hasWhitelist = selectedOption && selectedOption.dataset.hasWhitelist === '1';
                const applicantType = applicantTypeSelect ? applicantTypeSelect.value : 'mahasiswa';

                Array.from(studyProgramSelect.options).forEach(function (opt) {
                    if (!opt.value) {
                        opt.hidden = false;
                        opt.disabled = false;
                        return;
                    }
                    const kategori = (opt.dataset.kategori || '').toUpperCase();
                    const jenjang = (opt.dataset.jenjang || 'S1').toUpperCase();
                    const connectedCategoryIds = (opt.dataset.categoryIds || '').split(',').filter(Boolean);

                    let allowed = true;
                    if (hasWhitelist && selectedCategoryId !== '') {
                        allowed = connectedCategoryIds.includes(selectedCategoryId);
                    }

                    if (allowed && slug === 'magang-hukum') {
                        allowed = (!hasWhitelist ? kategori === 'HUKUM' : true) && jenjang !== 'DIPLOMA';
                    } else if (allowed && slug === 'magang-pkl-non-hukum') {
                        if (applicantType === 'siswa_smk') {
                            allowed = kategori === 'SMA_SMK';
                        } else {
                            allowed = kategori !== 'SMA_SMK' && (!hasWhitelist ? (kategori === 'NON_HUKUM' || jenjang === 'DIPLOMA') : true);
                        }
                    }

                    opt.hidden = !allowed;
                    opt.disabled = !allowed;
                });

                const currentOpt = studyProgramSelect.options[studyProgramSelect.selectedIndex];
                if (currentOpt && currentOpt.disabled) {
                    studyProgramSelect.value = '';
                }
            }

            if (jenisProgramSelect) {
                const magangOption = jenisProgramSelect.querySelector('option[value="MAGANG"]');
                const pklOption = jenisProgramSelect.querySelector('option[value="PKL"]');
                const applicantType = applicantTypeSelect ? applicantTypeSelect.value : 'mahasiswa';
                const isDiploma = detectDiplomaSelection();

                if (slug === 'magang-hukum') {
                    if (magangOption) magangOption.disabled = false;
                    if (pklOption) pklOption.disabled = true;
                    jenisProgramSelect.value = 'MAGANG';
                } else if (slug === 'magang-pkl-non-hukum') {
                    const mustUsePkl = applicantType === 'siswa_smk' || isDiploma;
                    if (magangOption) magangOption.disabled = mustUsePkl;
                    if (pklOption) pklOption.disabled = false;
                    if (mustUsePkl) {
                        jenisProgramSelect.value = 'PKL';
                    } else if (!['MAGANG', 'PKL'].includes(jenisProgramSelect.value)) {
                        jenisProgramSelect.value = 'MAGANG';
                    }
                } else {
                    if (magangOption) magangOption.disabled = false;
                    if (pklOption) pklOption.disabled = false;
                }
            }
        }

        if (categorySelect) {
            categorySelect.addEventListener('change', syncCategoryAndStudyProgramFields);
        }
        if (applicantTypeSelect) {
            applicantTypeSelect.addEventListener('change', syncCategoryAndStudyProgramFields);
        }
        if (studyProgramSelect) {
            studyProgramSelect.addEventListener('change', syncCategoryAndStudyProgramFields);
        }
        if (studyProgramInput) {
            studyProgramInput.addEventListener('input', syncCategoryAndStudyProgramFields);
        }
        syncCategoryAndStudyProgramFields();
    })();
</script>