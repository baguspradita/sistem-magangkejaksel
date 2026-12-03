<x-portal-layout title="Ajukan Layanan">
    <section class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-950">Ajukan Layanan</h1>
        <p class="mt-1 text-sm text-slate-600">Pilih jenis layanan, lengkapi rincian kegiatan, dan unggah dokumen persyaratan.</p>
    </section>

    @php
        $applicantProfile = $applicantProfile ?? $user->applicantProfile;
        $facultiesCollection = collect($faculties ?? []);
        $facultyCategoriesMap = $facultyCategories ?? [];
        $resolvedJenjang = old('jenjang_pendidikan', $resolvedJenjang ?? $jenjangPendidikan ?? $applicantProfile?->jenjang_pendidikan ?? '');
        $isSiswaProfile = in_array($resolvedJenjang, \App\Models\ApplicantProfile::JENJANG_SISWA, true)
            || ($resolvedJenjang === '' && $applicantProfile?->applicant_type === 'siswa_smk');
        $isMahasiswaProfile = in_array($resolvedJenjang, \App\Models\ApplicantProfile::JENJANG_MAHASISWA, true);
        $currentFaculty = old('faculty', $applicantProfile?->faculty ?? '');
        $hasMissingFacultyOption = filled($currentFaculty)
            && ! $isSiswaProfile
            && ! $facultiesCollection->contains($currentFaculty);
    @endphp

    @if ($internshipState === 'accepted')
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Anda sudah diterima pada program magang / PKL aktif. Pengajuan magang terpisah tidak dapat diajukan kembali; kategori gabungan magang dan penelitian atau layanan non-magang tetap dapat dipilih jika tersedia dan diizinkan.
        </div>
    @elseif ($internshipState === 'in_process')
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Anda masih memiliki pengajuan magang aktif yang sedang diproses verifikasi. Pengajuan magang terpisah tidak dapat diajukan kembali; kategori gabungan magang dan penelitian atau layanan non-magang dapat dipilih jika tersedia dan diizinkan.
        </div>
    @endif

    <x-ui.card class="mb-6">
        <div class="p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold text-slate-900">Data Profil Pemohon</h2>
                <a href="{{ route('portal.profile') }}" class="inline-flex min-h-11 sm:min-h-8 items-center text-xs font-semibold text-[#0F3E2C] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1 rounded">Ubah Profil</a>
            </div>
            <p class="mt-0.5 text-xs text-slate-600">Data pribadi akun ini digunakan otomatis pada pengajuan layanan Anda.</p>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div class="min-w-0"><dt class="text-xs text-slate-600">Nama</dt><dd class="mt-0.5 min-w-0 break-words font-medium">{{ $user->name }}</dd></div>
                <div class="min-w-0"><dt class="text-xs text-slate-600">Email / WhatsApp</dt><dd class="mt-0.5 min-w-0 break-words font-medium">{{ $user->email }} · {{ $user->phone_number }}</dd></div>
                @if ($applicantProfile?->birth_place || $applicantProfile?->address)
                    <div class="min-w-0"><dt class="text-xs text-slate-600">Domisili</dt><dd class="mt-0.5 min-w-0 break-words font-medium">{{ $applicantProfile?->address ?? '-' }}</dd></div>
                @endif
            </dl>
        </div>
    </x-ui.card>

    @if ($categories->isEmpty())
        <x-ui.card>
            <div class="p-6">
                <h2 class="font-semibold text-slate-900">Jenis layanan belum tersedia</h2>
                <p class="mt-1 text-sm text-slate-600">Belum ada kategori layanan aktif. Silakan hubungi administrator agar layanan dapat dikonfigurasi.</p>
            </div>
        </x-ui.card>
    @else
        @php
            $activeCategoryIds = $activeCategoryIds ?? [];
            $categoryQuotaFullStatus = $categoryQuotaFullStatus ?? [];
            $activeActivityNames = $categories->filter(fn ($cat) => ! $cat->isPractice() && ($activeCategoryIds[$cat->id] ?? false))->pluck('name');
            $availableCategoriesCount = $categories->reject(function ($cat) use ($categoryQuotaFullStatus, $activeCategoryIds) {
                return ($categoryQuotaFullStatus[$cat->id] ?? false) || ($activeCategoryIds[$cat->id] ?? false);
            })->count();
        @endphp

        @if ($hasActiveInternship)
            <div id="active-internship-warning" class="mb-6 rounded-lg border border-sky-200 bg-sky-50 p-4 text-sm text-sky-950 shadow-2xs">
                <div class="flex items-center gap-2 font-semibold text-sky-900">
                    <x-ui.icon name="info" class="h-5 w-5 text-sky-700 shrink-0" />
                    Informasi Pengajuan Magang Aktif
                </div>
                <p class="mt-1 text-xs text-sky-800">
                    Anda sedang memiliki pengajuan magang yang aktif sehingga opsi layanan Magang ditiadakan dari menu pilihan. Anda tetap dapat mengajukan layanan lain seperti Penelitian, Penkum/Luhkum, atau Pendampingan Pengadilan Semu.
                </p>
            </div>
        @endif

        @if ($activeActivityNames->isNotEmpty())
            <div id="active-activity-warning" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950 shadow-2xs">
                <div class="flex items-center gap-2 font-semibold text-amber-900">
                    <x-ui.icon name="alert-triangle" class="h-5 w-5 text-amber-700 shrink-0" />
                    Layanan Dalam Masa Pelaksanaan
                </div>
                <p class="mt-1 text-xs text-amber-800">
                    Anda sedang memiliki pengajuan aktif untuk layanan <strong>{{ $activeActivityNames->implode(', ') }}</strong>. Opsi layanan tersebut ditiadakan sementara hingga masa pelaksanaan kegiatan selesai.
                </p>
            </div>
        @endif

        @if ($periods->isEmpty())
            <div id="no-period-warning" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Belum ada gelombang periode magang yang dibuka. Namun untuk layanan non-magang (Penelitian, Penkum/Luhkum, dan Pengadilan Semu), pendaftaran tetap dibuka sepanjang tahun tanpa batasan periode dan kuota.
            </div>
        @elseif (! empty($isLawQuotaFull) && ! empty($isNonLawQuotaFull) && ! $hasActiveInternship)
            <div id="quota-full-warning" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Kuota pendaftaran magang (Magang Hukum &amp; Magang/PKL Non-Hukum &amp; SMA/SMK) pada periode pendaftaran saat ini telah terpenuhi sehingga opsi layanan magang ditiadakan dari menu pilihan. Anda tetap dapat mengajukan layanan non-magang (Penelitian, Penkum/Luhkum, dan Pengadilan Semu) yang dibuka sepanjang tahun tanpa batasan kuota.
            </div>
        @elseif (! empty($isLawQuotaFull) && ! $hasActiveInternship)
            <div id="law-quota-full-warning" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Kuota pendaftaran Magang Hukum pada periode pendaftaran saat ini telah terpenuhi sehingga opsi Magang Hukum ditiadakan dari menu pilihan. Opsi magang lainnya dan layanan non-magang tetap dapat diajukan.
            </div>
        @elseif (! empty($isNonLawQuotaFull) && ! $hasActiveInternship)
            <div id="non-law-quota-full-warning" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Kuota pendaftaran Magang/PKL Non-Hukum &amp; SMA/SMK pada periode pendaftaran saat ini telah terpenuhi sehingga opsi Magang/PKL Non-Hukum &amp; SMA/SMK ditiadakan dari menu pilihan. Opsi magang lainnya dan layanan non-magang tetap dapat diajukan.
            </div>
        @endif

        @if ($availableCategoriesCount === 0)
            <x-ui.card>
                <div class="p-8 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-600 mb-3">
                        <x-ui.icon name="info" class="h-6 w-6" />
                    </div>
                    <h2 class="font-semibold text-slate-900 text-base">Tidak Ada Layanan Baru yang Dapat Diajukan</h2>
                    <p class="mt-1 text-xs text-slate-600 max-w-md mx-auto">Anda telah memiliki pengajuan aktif untuk seluruh layanan yang tersedia, atau kuota periode saat ini telah penuh. Silakan selesaikan masa kegiatan pengajuan aktif Anda terlebih dahulu.</p>
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        <x-ui.button href="{{ route('portal.applications.index') }}" variant="secondary" size="sm">Lihat Riwayat Pengajuan</x-ui.button>
                        <x-ui.button href="{{ route('portal.index') }}" size="sm">Kembali ke Beranda</x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        @else
            <form method="POST" action="{{ route('portal.applications.store') }}" enctype="multipart/form-data" class="space-y-6" onsubmit="return window.confirmAction(this, { title: 'Kirim pengajuan?', message: 'Pastikan data dan dokumen yang diunggah sudah benar.', confirmText: 'Kirim Pengajuan', variant: 'primary' })">
                @csrf

                @if ($errors->any())
                    <div role="alert" class="flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50/90 p-3 text-xs font-medium text-rose-900">
                        <x-ui.icon name="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                        <div class="flex-1 space-y-0.5">
                            <p class="font-semibold text-rose-950">Terdapat beberapa isian yang perlu diperbaiki:</p>
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <x-ui.card>
                    <div class="space-y-5 p-6">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Rincian Layanan &amp; Pengajuan</h2>
                            <p class="mt-1 text-sm text-slate-600">Pilih jenis layanan yang dibutuhkan dan lengkapi data yang diminta.</p>
                        </div>

                        <div>
                            <label for="category_id" class="mb-1.5 block text-sm font-medium text-slate-700">Jenis layanan <span class="text-rose-600">*</span></label>
                            <select
                                id="category_id"
                                name="category_id"
                                required
                                @if ($errors->has('category_id')) aria-invalid="true" aria-describedby="category_id-error" @endif
                                class="flex min-h-11 sm:min-h-9 w-full rounded-md border {{ $errors->has('category_id') ? 'border-rose-500 focus-visible:ring-rose-600 focus-visible:border-rose-500' : 'border-slate-400 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C]' }} bg-white px-3 text-sm text-slate-900 shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 cursor-pointer"
                            >
                                <option value="">Pilih layanan</option>
                                @foreach ($categories as $category)
                                    @php
                                        $selectedCategoryId = old('category_id', request()->query('category_id'));
                                        $isOldCategory = (string) $selectedCategoryId === (string) $category->id;
                                        $isQuotaFull = $categoryQuotaFullStatus[$category->id] ?? false;
                                        if ($isQuotaFull && ! $isOldCategory) {
                                            continue;
                                        }

                                        $hasActiveForCategory = $activeCategoryIds[$category->id] ?? false;
                                        if ($hasActiveForCategory && ! $isOldCategory) {
                                            continue;
                                        }

                                        $requiresAcademic = $category->isPractice() || $category->isPenelitian() || $category->has_abstract;
                                        $hardIneligibleReason = ($hasActiveInternship && $category->isPractice() && ! $category->has_abstract)
                                            ? 'Anda masih memiliki pengajuan magang aktif. Pengajuan magang terpisah tidak dapat diajukan kembali.'
                                            : '';
                                    @endphp
                                    <option value="{{ $category->id }}" data-slug="{{ $category->slug }}" data-practice="{{ $category->isPractice() ? '1' : '0' }}" data-penelitian="{{ $category->isPenelitian() ? '1' : '0' }}" data-abstract="{{ $category->has_abstract ? '1' : '0' }}" data-requires-period="{{ $category->requiresPeriod() ? '1' : '0' }}" data-unlimited-quota="{{ $category->isUnlimitedQuota() ? '1' : '0' }}" data-requires-academic="{{ $requiresAcademic ? '1' : '0' }}" data-ineligible-reason="{{ $hardIneligibleReason }}" @disabled($hasActiveInternship && $category->isPractice() && ! $category->has_abstract) @selected((string) $selectedCategoryId === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<p id="category_id-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                            <p id="category-eligibility-notice" role="status" aria-live="polite" class="mt-2 hidden rounded-md border px-3 py-2 text-xs"></p>
                        </div>

                    <div id="practice-program-info" class="hidden rounded-lg border border-slate-200 bg-slate-50/80 p-4">
                        <div data-program-info="magang-hukum" class="hidden">
                            <p class="text-sm font-semibold text-slate-900">Magang Hukum</p>
                            <p class="mt-1 text-xs text-slate-600">Maksimal 25 peserta per periode. Wajib mengunggah KRS Semester 5. Didampingi Jaksa Pembimbing.</p>
                        </div>
                        <div data-program-info="magang-pkl-non-hukum" class="hidden">
                            <div data-non-hukum-variant="s1" class="{{ ($resolvedJenjang === 'S1' || $resolvedJenjang === '') ? '' : 'hidden' }}">
                                <p class="text-sm font-semibold text-slate-900">Magang Non-Hukum</p>
                                <p class="mt-1 text-xs text-slate-600">Maksimal 25 peserta per periode. Penempatan bidang di Kejaksaan Negeri Sleman.</p>
                            </div>
                            <div data-non-hukum-variant="pkl" class="{{ ($resolvedJenjang !== '' && $resolvedJenjang !== 'S1') ? '' : 'hidden' }}">
                                <p class="text-sm font-semibold text-slate-900">Program PKL (Praktik Kerja Lapangan)</p>
                                <p class="mt-1 text-xs text-slate-600">Berdasarkan jenjang pendidikan Anda (<strong data-jenjang-label>{{ $resolvedJenjang ?: '-' }}</strong>), Anda otomatis terdaftar pada kategori <strong>Magang/PKL Non-Hukum &amp; SMA/SMK</strong> (maksimal 25 peserta per periode).</p>
                            </div>
                        </div>
                    </div>

                    {{-- Blok Asal Instansi saja (untuk Penkum/Luhkum & Pengadilan Semu) --}}
                    <div id="institution-only-field" class="hidden space-y-1.5">
                        <x-ui.label for="asal_instansi" required>Asal Instansi / Sekolah / Universitas / Lembaga</x-ui.label>
                        <x-ui.input
                            id="asal_instansi"
                            name="asal_instansi"
                            maxlength="255"
                            :value="old('asal_instansi', $applicantProfile?->institution_name)"
                            placeholder="Contoh: SMA Negeri 1 Sleman / FH UGM / Instansi Pemerintah"
                            :error="$errors->first('asal_instansi')"
                            :aria-invalid="$errors->has('asal_instansi') ? 'true' : null"
                            :aria-describedby="$errors->has('asal_instansi') ? 'asal_instansi-error' : null"
                        />
                        @error('asal_instansi')<p id="asal_instansi-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    {{-- Blok Biodata Akademis Inline (untuk Magang & Penelitian) --}}
                    <div id="academic-biodata-fields" class="hidden rounded-lg border border-slate-200 bg-slate-50/50 p-4 space-y-4">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">Biodata Akademis</h3>
                            <p class="mt-0.5 text-xs text-slate-600">Data akademis ini wajib diisi untuk layanan Magang/PKL atau Penelitian dan akan tersimpan otomatis ke profil Anda.</p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <x-ui.label for="jenjang_pendidikan" required>Jenjang Pendidikan</x-ui.label>
                                <x-ui.select id="jenjang_pendidikan" name="jenjang_pendidikan" :error="$errors->first('jenjang_pendidikan')" :aria-invalid="$errors->has('jenjang_pendidikan') ? 'true' : null" :aria-describedby="$errors->has('jenjang_pendidikan') ? 'jenjang_pendidikan-error' : null">
                                    <option value="">Pilih jenjang pendidikan</option>
                                    <option value="S1" @selected($resolvedJenjang === 'S1')>S1 (Strata 1 / Sarjana)</option>
                                    <option value="D4" @selected($resolvedJenjang === 'D4')>D4 (Diploma 4 / Sarjana Terapan)</option>
                                    <option value="D3" @selected($resolvedJenjang === 'D3')>D3 (Diploma 3)</option>
                                    <option value="SMK" @selected($resolvedJenjang === 'SMK')>SMK (Sekolah Menengah Kejuruan)</option>
                                    <option value="SMA" @selected($resolvedJenjang === 'SMA')>SMA (Sekolah Menengah Atas)</option>
                                </x-ui.select>
                                @error('jenjang_pendidikan')<p id="jenjang_pendidikan-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                            </div>

                            <div class="space-y-1.5">
                                <x-ui.label for="institution_name" required><span id="label-institution">{{ $isSiswaProfile ? 'Nama Sekolah' : 'Nama Universitas / Kampus' }}</span></x-ui.label>
                                <x-ui.input
                                    id="institution_name"
                                    name="institution_name"
                                    maxlength="255"
                                    :value="old('institution_name', $applicantProfile?->institution_name)"
                                    placeholder="Contoh: Universitas Gadjah Mada / SMKN 1 Sleman"
                                    :error="$errors->first('institution_name')"
                                    :aria-invalid="$errors->has('institution_name') ? 'true' : null"
                                    :aria-describedby="$errors->has('institution_name') ? 'institution_name-error' : null"
                                />
                                @error('institution_name')<p id="institution_name-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                            </div>

                            <div class="space-y-1.5">
                                <x-ui.label for="nim_nisn" required><span id="label-nim-nisn">{{ $isSiswaProfile ? 'NISN' : 'NIM' }}</span></x-ui.label>
                                <x-ui.input
                                    id="nim_nisn"
                                    name="nim_nisn"
                                    data-input-guard="nim-nisn"
                                    maxlength="50"
                                    pattern="[A-Za-z0-9/.-]+"
                                    :value="old('nim_nisn', $applicantProfile?->nim_nisn)"
                                    placeholder="Nomor induk mahasiswa / siswa"
                                    :error="$errors->first('nim_nisn')"
                                    :aria-invalid="$errors->has('nim_nisn') ? 'true' : null"
                                    :aria-describedby="$errors->has('nim_nisn') ? 'nim_nisn-error' : null"
                                />
                                @error('nim_nisn')<p id="nim_nisn-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                            </div>

                            <div id="faculty-wrapper" class="space-y-1.5 {{ $isSiswaProfile ? 'hidden' : '' }}">
                                <x-ui.label for="faculty">Fakultas</x-ui.label>
                                <x-ui.select id="faculty" name="faculty" :disabled="$isSiswaProfile" :error="$errors->first('faculty')" :aria-invalid="$errors->has('faculty') ? 'true' : null" :aria-describedby="$errors->has('faculty') ? 'faculty-error' : null">
                                    <option value="">Pilih fakultas</option>
                                    @if ($hasMissingFacultyOption)
                                        <option value="{{ $currentFaculty }}" selected>{{ $currentFaculty }}</option>
                                    @endif
                                    @foreach ($facultiesCollection as $faculty)
                                        <option value="{{ $faculty }}" @selected($currentFaculty === $faculty)>{{ $faculty }}</option>
                                    @endforeach
                                </x-ui.select>
                                @error('faculty')<p id="faculty-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                            </div>

                            <div class="space-y-1.5">
                                <x-ui.label for="study_program" required><span id="label-study-program">{{ $isSiswaProfile ? 'Jurusan' : 'Program Studi' }}</span></x-ui.label>
                                <x-ui.input
                                    id="study_program"
                                    name="study_program"
                                    type="text"
                                    maxlength="255"
                                    :value="old('study_program', $applicantProfile?->study_program)"
                                    placeholder="{{ $isSiswaProfile ? 'Contoh: Multimedia / Akuntansi' : 'Contoh: Ilmu Hukum / Ekonomi Syariah' }}"
                                    :error="$errors->first('study_program')"
                                    :aria-invalid="$errors->has('study_program') ? 'true' : null"
                                    :aria-describedby="$errors->has('study_program') ? 'study_program-error' : null"
                                />
                                @error('study_program')<p id="study_program-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                            </div>

                            <div id="semester-wrapper" class="space-y-1.5 {{ $isSiswaProfile ? 'hidden' : '' }}">
                                <x-ui.label for="semester" required>Semester saat ini</x-ui.label>
                                <x-ui.input
                                    id="semester"
                                    name="semester"
                                    type="number"
                                    inputmode="numeric"
                                    data-input-guard="integer"
                                    step="1"
                                    min="1"
                                    max="14"
                                    :value="old('semester', $applicantProfile?->semester)"
                                    placeholder="1-14"
                                    :disabled="$isSiswaProfile"
                                    :error="$errors->first('semester')"
                                    :aria-invalid="$errors->has('semester') ? 'true' : null"
                                    :aria-describedby="$errors->has('semester') ? 'semester-hint semester-error' : 'semester-hint'"
                                />
                                <p id="semester-hint" class="text-xs text-slate-600">Wajib diisi bagi mahasiswa (S1 / D3 / D4).</p>
                                @error('semester')<p id="semester-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <div id="period-container">
                        <label for="period_id" class="mb-1.5 block text-sm font-medium text-slate-700">Periode pendaftaran <span class="text-rose-600">*</span></label>
                        <select
                            id="period_id"
                            name="period_id"
                            required
                            @disabled($periods->isEmpty())
                            aria-describedby="{{ $errors->has('period_id') ? 'period_id-error quota-hint' : 'quota-hint' }}"
                            @if ($errors->has('period_id')) aria-invalid="true" @endif
                            class="flex min-h-11 sm:min-h-9 w-full rounded-md border {{ $errors->has('period_id') ? 'border-rose-500 focus-visible:ring-rose-600 focus-visible:border-rose-500' : 'border-slate-400 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C]' }} bg-white px-3 text-sm text-slate-900 shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
                        >
                            <option value="">Pilih periode</option>
                            @foreach ($periods as $period)
                                @php
                                    $registrationEndLabel = $period->registration_end_at?->copy()->locale('id')->translatedFormat('d M Y');
                                @endphp
                                <option value="{{ $period->id }}" data-law-capacity="{{ $periodQuotas[$period->id]['law_capacity'] }}" data-law-filled="{{ $periodQuotas[$period->id]['law_filled'] }}" data-law-remaining="{{ $periodQuotas[$period->id]['law_remaining'] }}" data-non-law-capacity="{{ $periodQuotas[$period->id]['non_law_capacity'] }}" data-non-law-filled="{{ $periodQuotas[$period->id]['non_law_filled'] }}" data-non-law-remaining="{{ $periodQuotas[$period->id]['non_law_remaining'] }}" data-category-quota="{{ json_encode($periodQuotas[$period->id]['categories']) }}" @selected(old('period_id', request('period_id')) == $period->id)>{{ $period->name }}@if ($registrationEndLabel) (pendaftaran s.d. {{ $registrationEndLabel }})@endif</option>
                            @endforeach
                        </select>
                        @error('period_id')<p id="period_id-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        <p id="quota-hint" class="mt-2 text-xs text-slate-600" aria-live="polite"></p>
                    </div>


                    <div id="practice-fields" data-program-category="{{ $studyProgramCategory }}" class="hidden space-y-5">
                        <div>
                            <label for="tujuan" class="mb-1.5 block text-sm font-medium text-slate-700">Tujuan Magang / PKL <span class="text-rose-600">*</span></label>
                            <textarea
                                id="tujuan"
                                name="tujuan"
                                rows="4"
                                maxlength="5000"
                                placeholder="Jelaskan tujuan atau kompetensi yang ingin dicapai selama kegiatan magang"
                                @if ($errors->has('tujuan')) aria-invalid="true" aria-describedby="tujuan-error" @endif
                                class="w-full rounded-md border {{ $errors->has('tujuan') ? 'border-rose-500 focus-visible:ring-rose-600 focus-visible:border-rose-500' : 'border-slate-400 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C]' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-xs transition-colors placeholder:text-slate-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                            >{{ old('tujuan') }}</textarea>
                            @error('tujuan')<p id="tujuan-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div id="activity-fields" class="hidden space-y-5">
                        <div>
                            <label for="judul_kegiatan" class="mb-1.5 block text-sm font-medium text-slate-700">Judul Kegiatan <span class="text-rose-600">*</span></label>
                            <x-ui.input id="judul_kegiatan" name="judul_kegiatan" maxlength="200" :value="old('judul_kegiatan')" placeholder="Contoh: Pengambilan Data Perkara Tindak Pidana Korupsi" :error="$errors->first('judul_kegiatan')" :aria-invalid="$errors->has('judul_kegiatan') ? 'true' : null" :aria-describedby="$errors->has('judul_kegiatan') ? 'judul_kegiatan-error' : null" />
                            @error('judul_kegiatan')<p id="judul_kegiatan-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="deskripsi_kegiatan" class="mb-1.5 block text-sm font-medium text-slate-700">Deskripsi Kegiatan <span class="text-rose-600">*</span></label>
                            <textarea
                                id="deskripsi_kegiatan"
                                name="deskripsi_kegiatan"
                                rows="4"
                                maxlength="10000"
                                placeholder="Rincian latar belakang, kebutuhan data, dan pihak yang ingin ditemui"
                                @if ($errors->has('deskripsi_kegiatan')) aria-invalid="true" aria-describedby="deskripsi_kegiatan-error" @endif
                                class="w-full rounded-md border {{ $errors->has('deskripsi_kegiatan') ? 'border-rose-500 focus-visible:ring-rose-600 focus-visible:border-rose-500' : 'border-slate-400 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C]' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-xs transition-colors placeholder:text-slate-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                            >{{ old('deskripsi_kegiatan') }}</textarea>
                            @error('deskripsi_kegiatan')<p id="deskripsi_kegiatan-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div id="tanggal-pelaksanaan-container">
                            <label for="tanggal_pelaksanaan" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Pelaksanaan <span class="text-rose-600">*</span></label>
                            <x-ui.input id="tanggal_pelaksanaan" name="tanggal_pelaksanaan" type="date" min="{{ now()->toDateString() }}" :value="old('tanggal_pelaksanaan')" :error="$errors->first('tanggal_pelaksanaan')" :aria-invalid="$errors->has('tanggal_pelaksanaan') ? 'true' : null" :aria-describedby="$errors->has('tanggal_pelaksanaan') ? 'tanggal_pelaksanaan-error' : null" />
                            @error('tanggal_pelaksanaan')<p id="tanggal_pelaksanaan-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div id="research-dates-container" class="hidden grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="tanggal_mulai" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Mulai Penelitian <span class="text-rose-600">*</span></label>
                                <x-ui.input id="tanggal_mulai" name="tanggal_mulai" type="date" min="{{ now()->toDateString() }}" :value="old('tanggal_mulai')" :error="$errors->first('tanggal_mulai')" :aria-invalid="$errors->has('tanggal_mulai') ? 'true' : null" :aria-describedby="$errors->has('tanggal_mulai') ? 'tanggal_mulai-error' : null" />
                                @error('tanggal_mulai')<p id="tanggal_mulai-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="tanggal_selesai" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Selesai Penelitian <span class="text-rose-600">*</span></label>
                                <x-ui.input id="tanggal_selesai" name="tanggal_selesai" type="date" min="{{ now()->toDateString() }}" data-date-min-from="#tanggal_mulai" :value="old('tanggal_selesai')" :error="$errors->first('tanggal_selesai')" :aria-invalid="$errors->has('tanggal_selesai') ? 'true' : null" :aria-describedby="$errors->has('tanggal_selesai') ? 'tanggal_selesai-error' : null" />
                                @error('tanggal_selesai')<p id="tanggal_selesai-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <div id="abstract-field" class="hidden">
                        <label for="research_abstract" class="mb-1.5 block text-sm font-medium text-slate-700">Abstrak Penelitian <span class="text-rose-600">*</span></label>
                        <textarea
                            id="research_abstract"
                            name="research_abstract"
                            rows="5"
                            maxlength="10000"
                            placeholder="Ringkasan abstrak rencana penelitian skripsi/tesis"
                            @if ($errors->has('research_abstract')) aria-invalid="true" aria-describedby="research_abstract-error" @endif
                            class="w-full rounded-md border {{ $errors->has('research_abstract') ? 'border-rose-500 focus-visible:ring-rose-600 focus-visible:border-rose-500' : 'border-slate-400 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C]' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-xs transition-colors placeholder:text-slate-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                        >{{ old('research_abstract') }}</textarea>
                        @error('research_abstract')<p id="research_abstract-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="keterangan" class="mb-1.5 block text-sm font-medium text-slate-700">Keterangan Tambahan (opsional)</label>
                        <textarea
                            id="keterangan"
                            name="keterangan"
                            rows="3"
                            maxlength="5000"
                            placeholder="Informasi pendukung lain"
                            @if ($errors->has('keterangan')) aria-invalid="true" aria-describedby="keterangan-error" @endif
                            class="w-full rounded-md border {{ $errors->has('keterangan') ? 'border-rose-500 focus-visible:ring-rose-600 focus-visible:border-rose-500' : 'border-slate-400 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C]' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-xs transition-colors placeholder:text-slate-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                        >{{ old('keterangan') }}</textarea>
                        @error('keterangan')<p id="keterangan-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="space-y-5 p-6">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Dokumen Persyaratan</h2>
                        <p class="mt-1 text-sm text-slate-600">Format dan ukuran maksimum mengikuti persyaratan layanan yang dipilih.</p>
                    </div>
                    @php
                        $documentTypesById = [];
                        $linkedCategoriesByDocId = [];
                        $requiredCategoryIdsByDocId = [];

                        foreach ($categories as $category) {
                            foreach ($category->documentTypes as $doc) {
                                $documentTypesById[$doc->id] ??= $doc;
                                $linkedCategoriesByDocId[$doc->id][$category->id] = $category;

                                if ((bool) $doc->pivot?->is_required === true) {
                                    $requiredCategoryIdsByDocId[$doc->id][$category->id] = $category->id;
                                }
                            }
                        }

                        $documentTypes = collect($documentTypesById)->sortBy('name')->values();
                    @endphp
                    @forelse ($documentTypes as $documentType)
                        @php
                            $linkedCategories = collect($linkedCategoriesByDocId[$documentType->id] ?? [])->values();
                            $categoryIds = $linkedCategories->pluck('id');
                            $requiredCategoryIds = collect($requiredCategoryIdsByDocId[$documentType->id] ?? [])->values();
                            $acceptAttr = $documentType->acceptAttribute();
                            $extensionsLabel = $documentType->formattedAllowedExtensions();
                        @endphp
                        <div data-document-field data-category-ids="{{ $categoryIds->implode(',') }}" data-required-category-ids="{{ $requiredCategoryIds->implode(',') }}" class="hidden min-w-0">
                            <span class="mb-1.5 block text-sm font-medium text-slate-700">
                                {{ $documentType->name }} <span data-required-marker class="hidden text-rose-600">*</span>
                            </span>
                            @foreach ($linkedCategories as $linkedCategory)
                                @php
                                    $categoryRequiredItems = $linkedCategory->requiredDocumentItems();
                                    $detailItems = $documentType->slug === \App\Models\DocumentType::SLUG_DOKUMEN_PERSYARATAN && ! empty($categoryRequiredItems)
                                        ? $categoryRequiredItems
                                        : $documentType->descriptionItems();
                                @endphp
                                @if (count($detailItems) > 1)
                                    <div data-document-category-detail="{{ $linkedCategory->id }}" class="mb-2.5 hidden rounded-md border border-slate-200/80 bg-slate-50/80 px-3 py-2 text-xs text-slate-600">
                                        <p class="mb-1 font-medium text-slate-700">Rincian berkas:</p>
                                        <ul class="list-disc space-y-0.5 pl-4">
                                            @foreach ($detailItems as $detailItem)
                                                <li>{{ $detailItem }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @elseif (count($detailItems) === 1)
                                    <p data-document-category-detail="{{ $linkedCategory->id }}" class="mb-2 hidden text-xs text-slate-500">{{ $detailItems[0] }}</p>
                                @endif
                            @endforeach
                            <label for="document-{{ $documentType->id }}" class="mt-1 flex min-h-11 sm:min-h-9 w-full min-w-0 cursor-pointer items-center gap-2 overflow-hidden rounded-md border border-slate-300 bg-slate-100 px-3 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-200 focus-within:ring-2 focus-within:ring-[#0F3E2C] focus-within:ring-offset-1">
                                <x-ui.icon name="file" class="h-4 w-4 shrink-0 text-slate-600" />
                                <span class="file-label-{{ $documentType->id }} min-w-0 flex-1 truncate text-slate-600 italic">Belum ada berkas dipilih</span>
                                <input id="document-{{ $documentType->id }}" name="documents[{{ $documentType->id }}]" type="file" @if ($acceptAttr !== '') accept="{{ $acceptAttr }}" @endif class="sr-only"
                                    data-max-kb="{{ $documentType->max_size_kb }}"
                                    data-allowed-extensions="{{ implode(',', $documentType->normalizedAllowedExtensions()) }}"
                                    data-file-label-target=".file-label-{{ $documentType->id }}"
                                    aria-describedby="{{ $errors->has("documents.{$documentType->id}") ? "document-{$documentType->id}-hint document-{$documentType->id}-error" : "document-{$documentType->id}-hint" }}"
                                    @if ($errors->has("documents.{$documentType->id}")) aria-invalid="true" @endif
                                    onchange="(function(el){var label=document.querySelector('.file-label-{{ $documentType->id }}');label.textContent=el.files[0]?el.files[0].name:'Belum ada berkas dipilih';label.classList.toggle('italic',!el.files[0]);label.classList.remove('text-slate-500');label.classList.toggle('text-slate-600',!el.files[0]);label.classList.toggle('text-slate-900',!!el.files[0]);})(this)">
                            </label>
                            <p id="document-{{ $documentType->id }}-hint" class="mt-1 text-xs text-slate-600">Maksimal {{ $documentType->formattedMaxSize() }}@if ($extensionsLabel !== '') · {{ $extensionsLabel }}@endif</p>
                            @error("documents.{$documentType->id}")<p id="document-{{ $documentType->id }}-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    @empty
                        <p class="text-sm text-slate-600">Persyaratan dokumen belum dikonfigurasi untuk layanan aktif.</p>
                    @endforelse
                </div>
            </x-ui.card>

            @error('documents')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
            <div class="flex flex-wrap justify-end gap-3">
                <x-ui.button as="a" href="{{ route('portal.index') }}" variant="outline">Kembali ke Beranda</x-ui.button>
                <x-ui.button id="submit-application" type="submit">Kirim Pengajuan</x-ui.button>
            </div>
        </form>
        @endif
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const category = document.getElementById('category_id');
            const period = document.getElementById('period_id');
            if (!category || !period) return;
            const periodContainer = document.getElementById('period-container');
            const quotaHint = document.getElementById('quota-hint');
            const categoryNotice = document.getElementById('category-eligibility-notice');
            const submitButton = document.getElementById('submit-application');
            const practiceProgramInfo = document.getElementById('practice-program-info');
            const practiceFields = document.getElementById('practice-fields');
            const activityFields = document.getElementById('activity-fields');
            const abstractField = document.getElementById('abstract-field');

            const academicFieldsBlock = document.getElementById('academic-biodata-fields');
            const institutionOnlyBlock = document.getElementById('institution-only-field');
            const asalInstansiInput = document.getElementById('asal_instansi');

            const jenjangSelect = document.getElementById('jenjang_pendidikan');
            const institutionInput = document.getElementById('institution_name');
            const nimNisnInput = document.getElementById('nim_nisn');
            const facultyWrapper = document.getElementById('faculty-wrapper');
            const facultySelect = document.getElementById('faculty');
            const studyProgramInput = document.getElementById('study_program');
            const semesterWrapper = document.getElementById('semester-wrapper');
            const semesterInput = document.getElementById('semester');
            const labelInstitution = document.getElementById('label-institution');
            const labelNimNisn = document.getElementById('label-nim-nisn');
            const labelStudyProgram = document.getElementById('label-study-program');

            const facultyCategories = @json($facultyCategoriesMap);
            const siswaLevels = ['SMA', 'SMK'];
            const mahasiswaLevels = ['S1', 'D3', 'D4'];

            const isDiplomaFromInput = () => {
                const jenjang = jenjangSelect ? jenjangSelect.value : '';
                if (['D3', 'D4'].includes(jenjang)) {
                    return true;
                }
                const prodiText = studyProgramInput ? studyProgramInput.value : '';
                return /\b(d\s?-?\s?[1-4]|diploma|sarjana terapan)\b/i.test(prodiText);
            };

            const detectStudyProgramCategory = () => {
                const jenjang = jenjangSelect ? jenjangSelect.value : '';
                if (siswaLevels.includes(jenjang)) {
                    return 'NON_HUKUM';
                }

                const prodiName = (studyProgramInput ? studyProgramInput.value : '').trim().toLowerCase();
                const facultyName = (facultySelect ? facultySelect.value : '').trim();
                const facultyLower = facultyName.toLowerCase();

                if (prodiName === '' && facultyLower === '') {
                    return '';
                }

                if (facultyName !== '' && Object.prototype.hasOwnProperty.call(facultyCategories, facultyName)) {
                    if (facultyCategories[facultyName] === 'HUKUM') {
                        return 'HUKUM';
                    }
                    if (!facultyLower.includes('syariah')) {
                        return 'NON_HUKUM';
                    }
                }

                if (facultyLower !== '') {
                    if (facultyLower.includes('hukum')) {
                        return 'HUKUM';
                    }
                    if (!facultyLower.includes('syariah')) {
                        return 'NON_HUKUM';
                    }
                }

                if (
                    prodiName.includes('hukum')
                    || prodiName.includes('ahwal')
                    || prodiName.includes('jinayah')
                    || prodiName.includes('siyasah')
                ) {
                    return 'HUKUM';
                }

                if (prodiName.includes('syariah')) {
                    const nonLawSyariah = [
                        'ekonomi',
                        'perbankan',
                        'akuntansi',
                        'manajemen',
                        'bisnis',
                        'asuransi',
                        'keuangan',
                        'pariwisata',
                    ];
                    if (nonLawSyariah.some((kw) => prodiName.includes(kw))) {
                        return 'NON_HUKUM';
                    }
                    return 'HUKUM';
                }

                return 'NON_HUKUM';
            };

            const syncAcademicFields = () => {
                const option = category.options[category.selectedIndex];
                const hasCategory = Boolean(option && option.value);
                const slug = option?.dataset.slug || '';
                const requiresAcademic = hasCategory && option.dataset.requiresAcademic === '1';

                if (institutionOnlyBlock) {
                    const showInstitutionOnly = hasCategory && !requiresAcademic;
                    institutionOnlyBlock.classList.toggle('hidden', !showInstitutionOnly);
                    if (asalInstansiInput) {
                        asalInstansiInput.disabled = !showInstitutionOnly;
                        asalInstansiInput.required = showInstitutionOnly;
                    }
                }

                if (academicFieldsBlock) {
                    academicFieldsBlock.classList.toggle('hidden', !requiresAcademic);
                }

                if (!requiresAcademic) {
                    [jenjangSelect, institutionInput, nimNisnInput, facultySelect, studyProgramInput, semesterInput].forEach((field) => {
                        if (field) {
                            field.disabled = true;
                            field.required = false;
                        }
                    });
                    if (semesterInput) {
                        semesterInput.min = '1';
                    }
                    return;
                }

                const jenjang = jenjangSelect ? jenjangSelect.value : '';
                const isSiswa = siswaLevels.includes(jenjang);
                const isMahasiswa = mahasiswaLevels.includes(jenjang);

                if (jenjangSelect) {
                    jenjangSelect.disabled = false;
                    jenjangSelect.required = true;
                }
                if (institutionInput) {
                    institutionInput.disabled = false;
                    institutionInput.required = true;
                }
                if (nimNisnInput) {
                    nimNisnInput.disabled = false;
                    nimNisnInput.required = true;
                }
                if (studyProgramInput) {
                    studyProgramInput.disabled = false;
                    studyProgramInput.required = true;
                    studyProgramInput.placeholder = isSiswa
                        ? 'Contoh: Multimedia / Akuntansi'
                        : 'Contoh: Ilmu Hukum / Ekonomi Syariah';
                }

                if (facultyWrapper) {
                    facultyWrapper.classList.toggle('hidden', isSiswa);
                }
                if (facultySelect) {
                    facultySelect.disabled = isSiswa;
                    facultySelect.required = false;
                    if (isSiswa) {
                        facultySelect.value = '';
                    }
                }

                if (semesterWrapper) {
                    semesterWrapper.classList.toggle('hidden', isSiswa);
                }
                if (semesterInput) {
                    semesterInput.disabled = isSiswa;
                    semesterInput.required = isMahasiswa;
                    semesterInput.min = slug === 'magang-hukum' ? '5' : '1';
                }

                if (labelInstitution) {
                    labelInstitution.textContent = isSiswa ? 'Nama Sekolah' : 'Nama Universitas / Kampus';
                }
                if (labelNimNisn) {
                    labelNimNisn.textContent = isSiswa ? 'NISN' : 'NIM';
                }
                if (labelStudyProgram) {
                    labelStudyProgram.textContent = isSiswa ? 'Jurusan' : 'Program Studi';
                }
            };

            const updatePracticeProgramInfo = () => {
                const option = category.options[category.selectedIndex];
                const slug = option?.dataset.slug || '';
                const isPractice = option?.dataset.practice === '1';
                const showProgramInfo = isPractice && (slug === 'magang-hukum' || slug === 'magang-pkl-non-hukum');

                if (!practiceProgramInfo) return;

                practiceProgramInfo.classList.toggle('hidden', !showProgramInfo);
                practiceProgramInfo.querySelectorAll('[data-program-info]').forEach((infoEl) => {
                    infoEl.classList.toggle('hidden', !showProgramInfo || infoEl.dataset.programInfo !== slug);
                });

                if (slug === 'magang-pkl-non-hukum') {
                    const jenjang = jenjangSelect ? jenjangSelect.value : '';
                    const isPkl = jenjang !== '' && jenjang !== 'S1';
                    const s1Variant = practiceProgramInfo.querySelector('[data-non-hukum-variant="s1"]');
                    const pklVariant = practiceProgramInfo.querySelector('[data-non-hukum-variant="pkl"]');
                    const jenjangLabel = practiceProgramInfo.querySelector('[data-jenjang-label]');

                    if (jenjangLabel) {
                        jenjangLabel.textContent = jenjang || '-';
                    }
                    if (s1Variant) {
                        s1Variant.classList.toggle('hidden', isPkl);
                    }
                    if (pklVariant) {
                        pklVariant.classList.toggle('hidden', !isPkl);
                    }
                }
            };

            const updateCategoryNotice = () => {
                if (!categoryNotice) return false;
                const option = category.options[category.selectedIndex];
                const slug = option?.dataset.slug || '';
                const hardIneligibleReason = (option?.dataset.ineligibleReason || '').trim();

                categoryNotice.className = 'mt-2 hidden rounded-md border px-3 py-2 text-xs';
                categoryNotice.textContent = '';

                if (!option || !option.value) {
                    return false;
                }

                if (hardIneligibleReason !== '') {
                    categoryNotice.textContent = hardIneligibleReason;
                    categoryNotice.classList.remove('hidden');
                    categoryNotice.classList.add('border-rose-200', 'bg-rose-50', 'text-rose-800');
                    return true;
                }

                const jenjang = jenjangSelect ? jenjangSelect.value : '';
                const isSiswa = siswaLevels.includes(jenjang);
                const isDiploma = isDiplomaFromInput();
                const detectedCategory = detectStudyProgramCategory();

                if (slug === 'magang-hukum') {
                    if (isSiswa || isDiploma || detectedCategory === 'NON_HUKUM') {
                        categoryNotice.textContent = 'Kategori Magang Hukum hanya diperuntukkan bagi Mahasiswa S1 rumpun Hukum.';
                        categoryNotice.classList.remove('hidden');
                        categoryNotice.classList.add('border-rose-200', 'bg-rose-50', 'text-rose-800');
                        return true;
                    }

                    const semesterVal = semesterInput && semesterInput.value !== '' ? parseInt(semesterInput.value, 10) : null;
                    if (semesterVal !== null && semesterVal < 5) {
                        categoryNotice.textContent = 'Kategori Magang Hukum mewajibkan mahasiswa S1 Hukum telah menempuh minimal semester 5.';
                        categoryNotice.classList.remove('hidden');
                        categoryNotice.classList.add('border-rose-200', 'bg-rose-50', 'text-rose-800');
                        return true;
                    }

                    categoryNotice.textContent = 'Khusus Mahasiswa S1 Hukum: Minimal semester 5 dan wajib melampirkan berkas KRS Semester 5.';
                    categoryNotice.classList.remove('hidden');
                    categoryNotice.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-900');
                } else if (slug === 'magang-pkl-non-hukum') {
                    if (detectedCategory === 'HUKUM' && !isSiswa && !isDiploma) {
                        categoryNotice.textContent = 'Program studi rumpun Hukum silakan memilih kategori Magang Hukum.';
                        categoryNotice.classList.remove('hidden');
                        categoryNotice.classList.add('border-rose-200', 'bg-rose-50', 'text-rose-800');
                        return true;
                    }

                    categoryNotice.textContent = 'Untuk Mahasiswa S1 Non-Hukum (Magang) serta Mahasiswa D3/D4 & Siswa SMA/SMK (PKL): Penempatan bidang oleh Admin tanpa Jaksa Pembimbing.';
                    categoryNotice.classList.remove('hidden');
                    categoryNotice.classList.add('border-slate-200', 'bg-slate-50', 'text-slate-700');
                } else if (slug === 'penelitian') {
                    categoryNotice.textContent = 'Layanan Penelitian / Riset Skripsi & Tesis: Dibuka sepanjang tahun tanpa batasan periode dan kuota.';
                    categoryNotice.classList.remove('hidden');
                    categoryNotice.classList.add('border-sky-200', 'bg-sky-50', 'text-sky-900');
                } else if (slug === 'penkum-luhkum') {
                    categoryNotice.textContent = 'Layanan Penerangan & Penyuluhan Hukum (Jaksa Masuk Sekolah, dsb.): Dibuka sepanjang tahun tanpa batasan periode dan kuota.';
                    categoryNotice.classList.remove('hidden');
                    categoryNotice.classList.add('border-sky-200', 'bg-sky-50', 'text-sky-900');
                } else if (slug === 'pengadilan-semu') {
                    categoryNotice.textContent = 'Layanan Pendampingan Sidang Peradilan Semu (Moot Court): Dibuka sepanjang tahun tanpa batasan periode dan kuota.';
                    categoryNotice.classList.remove('hidden');
                    categoryNotice.classList.add('border-sky-200', 'bg-sky-50', 'text-sky-900');
                }

                return false;
            };

            const updateFields = () => {
                const option = category.options[category.selectedIndex];
                const categoryId = category.value;
                const isPractice = option?.dataset.practice === '1';
                const isPenelitian = option?.dataset.penelitian === '1';

                syncAcademicFields();
                updatePracticeProgramInfo();

                practiceFields.classList.toggle('hidden', !isPractice);
                activityFields.classList.toggle('hidden', !categoryId || isPractice);
                const tanggalPelaksanaanContainer = document.getElementById('tanggal-pelaksanaan-container');
                const researchDatesContainer = document.getElementById('research-dates-container');
                if (tanggalPelaksanaanContainer) {
                    tanggalPelaksanaanContainer.classList.toggle('hidden', !categoryId || isPractice || isPenelitian);
                }
                if (researchDatesContainer) {
                    researchDatesContainer.classList.toggle('hidden', !categoryId || isPractice || !isPenelitian);
                }
                abstractField.classList.toggle('hidden', option?.dataset.abstract !== '1');
                document.getElementById('research_abstract').required = option?.dataset.abstract === '1';
                document.getElementById('tujuan').required = isPractice;
                document.getElementById('judul_kegiatan').required = !!categoryId && !isPractice;
                document.getElementById('deskripsi_kegiatan').required = !!categoryId && !isPractice;
                document.getElementById('tanggal_pelaksanaan').required = !!categoryId && !isPractice && !isPenelitian;
                const tanggalMulai = document.getElementById('tanggal_mulai');
                const tanggalSelesai = document.getElementById('tanggal_selesai');
                if (tanggalMulai) tanggalMulai.required = !!categoryId && !isPractice && isPenelitian;
                if (tanggalSelesai) tanggalSelesai.required = !!categoryId && !isPractice && isPenelitian;
                document.querySelectorAll('[data-document-field]').forEach((field) => {
                    const categoryIds = field.dataset.categoryIds.split(',');
                    const requiredIds = field.dataset.requiredCategoryIds.split(',').filter(Boolean);
                    const visible = categoryIds.includes(categoryId);
                    const input = field.querySelector('input[type="file"]');
                    field.classList.toggle('hidden', !visible);
                    field.querySelectorAll('[data-document-category-detail]').forEach((detailEl) => {
                        detailEl.classList.toggle('hidden', !visible || detailEl.dataset.documentCategoryDetail !== categoryId);
                    });
                    input.required = visible && requiredIds.includes(categoryId);
                    field.querySelector('[data-required-marker]').classList.toggle('hidden', !input.required);
                    if (!visible) input.value = '';
                });
            };

            const tanggalMulaiInput = document.getElementById('tanggal_mulai');
            const tanggalSelesaiInput = document.getElementById('tanggal_selesai');
            if (tanggalMulaiInput && tanggalSelesaiInput) {
                const syncResearchEndDateMin = () => {
                    const minDate = tanggalMulaiInput.value || '{{ now()->toDateString() }}';
                    tanggalSelesaiInput.min = minDate;
                    if (tanggalSelesaiInput.value && tanggalSelesaiInput.value < minDate) {
                        tanggalSelesaiInput.value = minDate;
                    }
                    if (typeof window.syncDateMin === 'function') {
                        window.syncDateMin(tanggalSelesaiInput);
                    }
                };
                tanggalMulaiInput.addEventListener('change', syncResearchEndDateMin);
                syncResearchEndDateMin();
            }

            const updateQuotaHint = () => {
                const isIneligible = updateCategoryNotice();
                const categoryOption = category.options[category.selectedIndex];
                const requiresPeriod = categoryOption?.dataset.requiresPeriod === '1';

                if (!categoryOption || !categoryOption.value) {
                    if (periodContainer) periodContainer.classList.remove('hidden');
                    if (period) {
                        period.disabled = period.options.length <= 1;
                        period.required = true;
                    }
                    quotaHint.textContent = '';
                    submitButton.disabled = period.options.length <= 1 || isIneligible;
                    return;
                }

                if (!requiresPeriod) {
                    if (periodContainer) periodContainer.classList.add('hidden');
                    if (period) {
                        period.required = false;
                        period.disabled = true;
                        period.value = '';
                    }
                    quotaHint.textContent = '';
                    submitButton.disabled = isIneligible;
                    return;
                }

                if (periodContainer) periodContainer.classList.remove('hidden');
                if (period) {
                    period.disabled = false;
                    period.required = true;
                }

                const periodOption = period.options[period.selectedIndex];
                if (!periodOption || !periodOption.value) {
                    quotaHint.textContent = '';
                    submitButton.disabled = period.options.length <= 1 || isIneligible;
                    return;
                }

                const slug = categoryOption.dataset.slug || '';
                const detectedCategory = detectStudyProgramCategory() || practiceFields.dataset.programCategory;
                const isLawProgram = slug === 'magang-hukum'
                    ? true
                    : (slug === 'magang-pkl-non-hukum' ? false : detectedCategory === 'HUKUM');
                const quotaKey = isLawProgram ? 'law' : 'nonLaw';

                // Periksa setiap periode dan nonaktifkan jika kuota magang kategori ini penuh
                Array.from(period.options).forEach((opt, idx) => {
                    if (idx === 0) return;
                    const rem = Number(opt.dataset[`${quotaKey}Remaining`]);
                    const isPeriodFull = rem <= 0;
                    opt.disabled = isPeriodFull;
                    const baseText = opt.textContent.replace(/ \(Kuota Penuh\)$/, '');
                    opt.textContent = isPeriodFull ? `${baseText} (Kuota Penuh)` : baseText;
                });

                const currentPeriodOption = period.options[period.selectedIndex];
                if (!currentPeriodOption || !currentPeriodOption.value) {
                    quotaHint.textContent = '';
                    submitButton.disabled = period.options.length <= 1 || isIneligible;
                    return;
                }

                const remaining = Number(currentPeriodOption.dataset[`${quotaKey}Remaining`]);
                const filled = currentPeriodOption.dataset[`${quotaKey}Filled`];
                const capacity = currentPeriodOption.dataset[`${quotaKey}Capacity`];
                const isFull = remaining <= 0;
                quotaHint.textContent = isFull
                    ? 'Perhatian: Kuota pendaftaran magang pada periode ini telah terpenuhi. Pendaftaran untuk periode ini dinonaktifkan.'
                    : `Pendaftar ${isLawProgram ? 'Magang Hukum' : 'Magang/PKL Non-Hukum & SMA/SMK'}: ${filled}/${capacity} (sisa ${remaining} slot).`;
                quotaHint.classList.toggle('text-rose-700', isFull);
                quotaHint.classList.toggle('text-slate-600', !isFull);
                submitButton.disabled = period.options.length <= 1 || isFull || isIneligible;
            };

            const handleAcademicInputChange = () => {
                syncAcademicFields();
                updatePracticeProgramInfo();
                updateQuotaHint();
            };

            category.addEventListener('change', () => {
                updateFields();
                updateQuotaHint();
            });
            period.addEventListener('change', updateQuotaHint);
            if (jenjangSelect) {
                jenjangSelect.addEventListener('change', handleAcademicInputChange);
            }
            if (facultySelect) {
                facultySelect.addEventListener('change', handleAcademicInputChange);
            }
            if (studyProgramInput) {
                studyProgramInput.addEventListener('input', handleAcademicInputChange);
            }
            if (semesterInput) {
                semesterInput.addEventListener('input', handleAcademicInputChange);
            }

            updateFields();
            updateQuotaHint();
        });
    </script>
</x-portal-layout>
