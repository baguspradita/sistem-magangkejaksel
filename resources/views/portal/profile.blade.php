<x-portal-layout title="Profil Pemohon">
    <div class="space-y-6">
        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-950">Profil Pemohon</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola data akun, identitas pribadi, dan informasi akademik Anda untuk pengajuan layanan.</p>
            </div>
            <div>
                @if ($isProfileComplete)
                    <x-ui.badge variant="success" class="gap-1.5 px-3 py-1 text-xs">
                        <x-ui.icon name="check-circle" class="h-3.5 w-3.5" />
                        Profil Lengkap
                    </x-ui.badge>
                @else
                    <x-ui.badge variant="warning" class="gap-1.5 px-3 py-1 text-xs">
                        <x-ui.icon name="alert-triangle" class="h-3.5 w-3.5" />
                        Profil Belum Lengkap
                    </x-ui.badge>
                @endif
            </div>
        </section>

        @if (! $isProfileComplete)
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-sm text-amber-900">
                <x-ui.icon name="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
                <div>
                    <p class="font-semibold">Biodata akademik Anda belum dilengkapi.</p>
                    <p class="mt-0.5 text-xs text-amber-800">Untuk layanan Penkum/Luhkum dan Pengadilan Semu Anda dapat langsung mengajukan layanan. Jika berencana mengajukan Magang / PKL atau Penelitian, lengkapi jenjang pendidikan, asal institusi, NIM/NISN, program studi/jurusan, serta semester (khusus mahasiswa).</p>
                </div>
            </div>
        @endif

        @php
            $profile = $user->applicantProfile;
            $currentJenjang = old('jenjang_pendidikan', $profile?->jenjang_pendidikan ?? '');
            $isCurrentSiswa = in_array($currentJenjang, \App\Models\ApplicantProfile::JENJANG_SISWA, true);
            $isCurrentMahasiswa = in_array($currentJenjang, \App\Models\ApplicantProfile::JENJANG_MAHASISWA, true);
            $isCurrentUmum = blank($currentJenjang);
            $currentFaculty = old('faculty', $profile?->faculty ?? '');
            $currentStudyProgram = old('study_program', $profile?->study_program ?? '');
            $currentGender = match (old('gender', $profile?->gender)) {
                'L', 'Laki-laki' => 'Laki-laki',
                'P', 'Perempuan' => 'Perempuan',
                default => old('gender', $profile?->gender ?? ''),
            };
            $facultiesCollection = collect($faculties ?? []);
            $hasMissingFacultyOption = filled($currentFaculty)
                && ! $isCurrentSiswa
                && ! $facultiesCollection->contains($currentFaculty);
        @endphp

        <x-ui.card>
            <form method="POST" action="{{ route('portal.profile.update') }}" class="space-y-6 p-6">
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <div role="alert" class="flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50/90 p-3 text-xs font-medium text-rose-900">
                        <x-ui.icon name="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                        <div class="flex-1 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Bagian 1: Data Akun & Kontak -->
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Data Akun &amp; Kontak</h2>
                    <p class="mt-0.5 text-xs text-slate-600">Informasi utama akun untuk masuk portal dan menerima pemberitahuan.</p>
                    <div class="mt-4 grid gap-5 sm:grid-cols-3">
                        <div class="space-y-1.5">
                            <x-ui.label for="name" required>Nama lengkap</x-ui.label>
                            <x-ui.input id="name" name="name" maxlength="255" value="{{ old('name', $user->name) }}" required autocomplete="name" :error="$errors->first('name')" :aria-invalid="$errors->has('name') ? 'true' : null" :aria-describedby="$errors->has('name') ? 'name-error' : null" />
                            @error('name')<p id="name-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1.5">
                            <x-ui.label for="email" required>Alamat email</x-ui.label>
                            <x-ui.input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $user->email) }}" required autocomplete="email" :error="$errors->first('email')" :aria-invalid="$errors->has('email') ? 'true' : null" :aria-describedby="$errors->has('email') ? 'email-error' : null" />
                            @error('email')<p id="email-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1.5">
                            <x-ui.label for="phone_number" required>Nomor WhatsApp</x-ui.label>
                            <x-ui.input id="phone_number" name="phone_number" type="tel" inputmode="tel" data-input-guard="phone" maxlength="15" pattern="^(\+62|62|0)8[0-9]{7,12}$" value="{{ old('phone_number', $user->phone_number) }}" required autocomplete="tel" :error="$errors->first('phone_number')" :aria-invalid="$errors->has('phone_number') ? 'true' : null" :aria-describedby="$errors->has('phone_number') ? 'phone_number-error' : null" />
                            @error('phone_number')<p id="phone_number-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Informasi Pendaftar & Akademik -->
                <div class="border-t border-slate-100 pt-6">
                    <h2 class="text-base font-semibold text-slate-900">Informasi Pendaftar &amp; Akademik</h2>
                    <p class="mt-0.5 text-xs text-slate-600">Identitas asal institusi dan program studi/jurusan yang digunakan saat pengajuan layanan.</p>

                    <div id="profile-education-fields" class="mt-4 grid gap-5 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <x-ui.label for="jenjang_pendidikan">Jenjang Pendidikan</x-ui.label>
                            <x-ui.select id="jenjang_pendidikan" name="jenjang_pendidikan" :error="$errors->first('jenjang_pendidikan')" :aria-invalid="$errors->has('jenjang_pendidikan') ? 'true' : null" :aria-describedby="$errors->has('jenjang_pendidikan') ? 'jenjang_pendidikan-error' : null">
                                <option value="" @selected($currentJenjang === '')>Belum ditentukan (Umum / Non-Akademik)</option>
                                <option value="S1" @selected($currentJenjang === 'S1')>S1 (Strata 1 / Sarjana)</option>
                                <option value="D4" @selected($currentJenjang === 'D4')>D4 (Diploma 4 / Sarjana Terapan)</option>
                                <option value="D3" @selected($currentJenjang === 'D3')>D3 (Diploma 3)</option>
                                <option value="SMK" @selected($currentJenjang === 'SMK')>SMK (Sekolah Menengah Kejuruan)</option>
                                <option value="SMA" @selected($currentJenjang === 'SMA')>SMA (Sekolah Menengah Atas)</option>
                            </x-ui.select>
                            @error('jenjang_pendidikan')<p id="jenjang_pendidikan-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>

                        <div id="institution-wrapper" class="space-y-1.5">
                            <x-ui.label for="institution_name"><span id="label-institution">{{ $isCurrentSiswa ? 'Nama Sekolah' : ($isCurrentUmum ? 'Asal Instansi / Sekolah / Lembaga' : 'Nama Universitas / Kampus') }}</span><span id="institution-required-mark" class="text-rose-600 {{ $isCurrentUmum ? 'hidden' : '' }}"> *</span></x-ui.label>
                            <x-ui.input id="institution_name" name="institution_name" maxlength="255" value="{{ old('institution_name', $profile?->institution_name) }}" :required="! $isCurrentUmum" placeholder="Contoh: Universitas Gadjah Mada / SMKN 1 Sleman" :error="$errors->first('institution_name')" :aria-invalid="$errors->has('institution_name') ? 'true' : null" :aria-describedby="$errors->has('institution_name') ? 'institution_name-error' : null" />
                            @error('institution_name')<p id="institution_name-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>

                        <div id="nim-nisn-wrapper" class="space-y-1.5 {{ $isCurrentUmum ? 'hidden' : '' }}">
                            <x-ui.label for="nim_nisn"><span id="label-nim-nisn">{{ $isCurrentSiswa ? 'NISN' : 'NIM' }}</span><span class="text-rose-600"> *</span></x-ui.label>
                            <x-ui.input id="nim_nisn" name="nim_nisn" data-input-guard="nim-nisn" maxlength="50" pattern="[A-Za-z0-9/.-]+" value="{{ old('nim_nisn', $profile?->nim_nisn) }}" :disabled="$isCurrentUmum" :required="! $isCurrentUmum" :error="$errors->first('nim_nisn')" :aria-invalid="$errors->has('nim_nisn') ? 'true' : null" :aria-describedby="$errors->has('nim_nisn') ? 'nim_nisn-error' : null" />
                            @error('nim_nisn')<p id="nim_nisn-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>

                        <div id="faculty-wrapper" class="space-y-1.5 {{ ($isCurrentSiswa || $isCurrentUmum) ? 'hidden' : '' }}">
                            <x-ui.label for="faculty">Fakultas</x-ui.label>
                            <x-ui.select id="faculty" name="faculty" :disabled="$isCurrentSiswa || $isCurrentUmum" :error="$errors->first('faculty')" :aria-invalid="$errors->has('faculty') ? 'true' : null" :aria-describedby="$errors->has('faculty') ? 'faculty-error' : null">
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

                        <div id="study-program-wrapper" class="space-y-1.5 {{ $isCurrentUmum ? 'hidden' : '' }}">
                            <x-ui.label for="study_program"><span id="label-study-program">{{ $isCurrentSiswa ? 'Jurusan' : 'Program Studi' }}</span><span class="text-rose-600"> *</span></x-ui.label>
                            <x-ui.input
                                id="study_program"
                                name="study_program"
                                type="text"
                                maxlength="255"
                                value="{{ $currentStudyProgram }}"
                                placeholder="{{ $isCurrentSiswa ? 'Contoh: Multimedia / Akuntansi' : 'Contoh: Ilmu Hukum / Ekonomi Syariah' }}"
                                :disabled="$isCurrentUmum"
                                :required="! $isCurrentUmum"
                                :error="$errors->first('study_program')"
                                :aria-invalid="$errors->has('study_program') ? 'true' : null"
                                :aria-describedby="$errors->has('study_program') ? 'study_program-error' : null"
                            />
                            @error('study_program')<p id="study_program-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>

                        <div id="semester-wrapper" class="space-y-1.5 {{ ! $isCurrentMahasiswa ? 'hidden' : '' }}">
                            <x-ui.label for="semester" required>Semester saat ini</x-ui.label>
                            <x-ui.input id="semester" name="semester" type="number" inputmode="numeric" data-input-guard="integer" step="1" min="1" max="14" value="{{ old('semester', $profile?->semester) }}" placeholder="1-14" :disabled="! $isCurrentMahasiswa" :required="$isCurrentMahasiswa" :error="$errors->first('semester')" :aria-invalid="$errors->has('semester') ? 'true' : null" :aria-describedby="$errors->has('semester') ? 'semester-hint semester-error' : 'semester-hint'" />
                            <p id="semester-hint" class="text-xs text-slate-600">Wajib diisi bagi mahasiswa (S1 / D3 / D4).</p>
                            @error('semester')<p id="semester-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <!-- Bagian 3: Data Pribadi -->
                <div class="border-t border-slate-100 pt-6">
                    <h2 class="text-base font-semibold text-slate-900">Data Pribadi</h2>
                    <p class="mt-0.5 text-xs text-slate-600">Kelengkapan identitas sesuai KTP atau kartu pelajar.</p>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <div class="space-y-1.5 sm:col-span-2">
                            <x-ui.label for="gender" required>Jenis Kelamin</x-ui.label>
                            <x-ui.select id="gender" name="gender" required :error="$errors->first('gender')" :aria-invalid="$errors->has('gender') ? 'true' : null" :aria-describedby="$errors->has('gender') ? 'gender-error' : null">
                                <option value="">Pilih jenis kelamin</option>
                                <option value="Laki-laki" @selected($currentGender === 'Laki-laki')>Laki-laki</option>
                                <option value="Perempuan" @selected($currentGender === 'Perempuan')>Perempuan</option>
                            </x-ui.select>
                            @error('gender')<p id="gender-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>

                        <div class="space-y-1.5">
                            <x-ui.label for="birth_place" required>Tempat Lahir</x-ui.label>
                            <x-ui.input id="birth_place" name="birth_place" maxlength="255" value="{{ old('birth_place', $profile?->birth_place) }}" required :error="$errors->first('birth_place')" :aria-invalid="$errors->has('birth_place') ? 'true' : null" :aria-describedby="$errors->has('birth_place') ? 'birth_place-error' : null" />
                            @error('birth_place')<p id="birth_place-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>

                        <div class="space-y-1.5">
                            <x-ui.label for="birth_date" required>Tanggal Lahir</x-ui.label>
                            <x-ui.input id="birth_date" name="birth_date" type="date" min="1900-01-01" max="{{ now()->subDay()->toDateString() }}" value="{{ old('birth_date', $profile?->birth_date?->format('Y-m-d')) }}" required :error="$errors->first('birth_date')" :aria-invalid="$errors->has('birth_date') ? 'true' : null" :aria-describedby="$errors->has('birth_date') ? 'birth_date-error' : null" />
                            @error('birth_date')<p id="birth_date-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <x-ui.label for="address" required>Alamat Lengkap Domisili</x-ui.label>
                            <x-ui.textarea id="address" name="address" rows="3" maxlength="1000" required placeholder="Alamat tempat tinggal saat ini" :error="$errors->first('address')" :aria-invalid="$errors->has('address') ? 'true' : null" :aria-describedby="$errors->has('address') ? 'address-error' : null">{{ old('address', $profile?->address) }}</x-ui.textarea>
                            @error('address')<p id="address-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <!-- Bagian 4: Ubah Kata Sandi -->
                <div class="border-t border-slate-100 pt-6">
                    <h2 class="text-base font-semibold text-slate-900">Ubah Kata Sandi</h2>
                    <p class="mt-1 text-xs text-slate-600">Kosongkan jika tidak ingin mengganti kata sandi.</p>
                    <div class="mt-4 grid gap-5 sm:grid-cols-3">
                        <div class="space-y-1.5">
                            <x-ui.label for="current_password">Kata sandi saat ini</x-ui.label>
                            <div class="relative">
                                <x-ui.input
                                    id="current_password"
                                    name="current_password"
                                    type="password"
                                    autocomplete="current-password"
                                    :error="$errors->first('current_password')"
                                    :aria-invalid="$errors->has('current_password') ? 'true' : null"
                                    :aria-describedby="$errors->has('current_password') ? 'current_password-error' : null"
                                    class="pr-10 max-sm:pr-12"
                                />
                                <button
                                    type="button"
                                    data-password-toggle="current_password"
                                    aria-label="Tampilkan kata sandi saat ini"
                                    aria-pressed="false"
                                    aria-controls="current_password"
                                    title="Tampilkan kata sandi saat ini"
                                    class="absolute inset-y-0 right-0 flex min-w-11 items-center justify-center rounded-r-md text-slate-600 transition-colors hover:text-slate-900 focus:outline-none focus-visible:text-[#0F3E2C] focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1 cursor-pointer"
                                >
                                    <x-ui.icon name="eye" data-password-icon="eye" class="h-4 w-4" />
                                    <x-ui.icon name="eye-off" data-password-icon="eye-off" class="h-4 w-4 hidden" />
                                </button>
                            </div>
                            @error('current_password')<p id="current_password-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1.5">
                            <x-ui.label for="password">Kata sandi baru</x-ui.label>
                            <div class="relative">
                                <x-ui.input
                                    id="password"
                                    name="password"
                                    type="password"
                                    minlength="8"
                                    maxlength="255"
                                    autocomplete="new-password"
                                    :error="$errors->first('password')"
                                    :aria-invalid="$errors->has('password') ? 'true' : null"
                                    :aria-describedby="$errors->has('password') ? 'password-error' : null"
                                    class="pr-10 max-sm:pr-12"
                                />
                                <button
                                    type="button"
                                    data-password-toggle="password"
                                    aria-label="Tampilkan kata sandi baru"
                                    aria-pressed="false"
                                    aria-controls="password"
                                    title="Tampilkan kata sandi baru"
                                    class="absolute inset-y-0 right-0 flex min-w-11 items-center justify-center rounded-r-md text-slate-600 transition-colors hover:text-slate-900 focus:outline-none focus-visible:text-[#0F3E2C] focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1 cursor-pointer"
                                >
                                    <x-ui.icon name="eye" data-password-icon="eye" class="h-4 w-4" />
                                    <x-ui.icon name="eye-off" data-password-icon="eye-off" class="h-4 w-4 hidden" />
                                </button>
                            </div>
                            @error('password')<p id="password-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1.5">
                            <x-ui.label for="password_confirmation">Konfirmasi kata sandi</x-ui.label>
                            <div class="relative">
                                <x-ui.input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    minlength="8"
                                    maxlength="255"
                                    autocomplete="new-password"
                                    :error="$errors->first('password_confirmation')"
                                    :aria-invalid="$errors->has('password_confirmation') ? 'true' : null"
                                    :aria-describedby="$errors->has('password_confirmation') ? 'password_confirmation-error' : null"
                                    class="pr-10 max-sm:pr-12"
                                />
                                <button
                                    type="button"
                                    data-password-toggle="password_confirmation"
                                    aria-label="Tampilkan konfirmasi kata sandi"
                                    aria-pressed="false"
                                    aria-controls="password_confirmation"
                                    title="Tampilkan konfirmasi kata sandi"
                                    class="absolute inset-y-0 right-0 flex min-w-11 items-center justify-center rounded-r-md text-slate-600 transition-colors hover:text-slate-900 focus:outline-none focus-visible:text-[#0F3E2C] focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1 cursor-pointer"
                                >
                                    <x-ui.icon name="eye" data-password-icon="eye" class="h-4 w-4" />
                                    <x-ui.icon name="eye-off" data-password-icon="eye-off" class="h-4 w-4 hidden" />
                                </button>
                            </div>
                            @error('password_confirmation')<p id="password_confirmation-error" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                    <x-ui.button as="a" href="{{ route('portal.index') }}" variant="outline">Kembali ke Beranda</x-ui.button>
                    <x-ui.button type="submit">Simpan perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const jenjangSelect = document.getElementById('jenjang_pendidikan');
                const institutionInput = document.getElementById('institution_name');
                const institutionRequiredMark = document.getElementById('institution-required-mark');
                const nimNisnWrapper = document.getElementById('nim-nisn-wrapper');
                const nimNisnInput = document.getElementById('nim_nisn');
                const facultyWrapper = document.getElementById('faculty-wrapper');
                const facultySelect = document.getElementById('faculty');
                const studyProgramWrapper = document.getElementById('study-program-wrapper');
                const studyProgramInput = document.getElementById('study_program');
                const semesterWrapper = document.getElementById('semester-wrapper');
                const semesterInput = document.getElementById('semester');
                const labelInstitution = document.getElementById('label-institution');
                const labelNimNisn = document.getElementById('label-nim-nisn');
                const labelStudyProgram = document.getElementById('label-study-program');

                if (!jenjangSelect || !facultySelect || !studyProgramInput) {
                    return;
                }

                const siswaLevels = ['SMA', 'SMK'];
                const mahasiswaLevels = ['S1', 'D3', 'D4'];

                const syncAcademicVisibility = () => {
                    const jenjang = jenjangSelect.value;
                    const isSiswa = siswaLevels.includes(jenjang);
                    const isMahasiswa = mahasiswaLevels.includes(jenjang);
                    const isUmum = !isSiswa && !isMahasiswa;

                    if (institutionInput) {
                        institutionInput.required = !isUmum;
                    }
                    if (institutionRequiredMark) {
                        institutionRequiredMark.classList.toggle('hidden', isUmum);
                    }

                    if (nimNisnWrapper) {
                        nimNisnWrapper.classList.toggle('hidden', isUmum);
                    }
                    if (nimNisnInput) {
                        nimNisnInput.disabled = isUmum;
                        nimNisnInput.required = !isUmum;
                    }

                    if (facultyWrapper) {
                        facultyWrapper.classList.toggle('hidden', !isMahasiswa);
                    }
                    facultySelect.disabled = !isMahasiswa;
                    if (!isMahasiswa) {
                        facultySelect.value = '';
                    }

                    if (studyProgramWrapper) {
                        studyProgramWrapper.classList.toggle('hidden', isUmum);
                    }
                    studyProgramInput.disabled = isUmum;
                    studyProgramInput.required = !isUmum;
                    studyProgramInput.placeholder = isSiswa
                        ? 'Contoh: Multimedia / Akuntansi'
                        : 'Contoh: Ilmu Hukum / Ekonomi Syariah';

                    if (semesterWrapper) {
                        semesterWrapper.classList.toggle('hidden', !isMahasiswa);
                    }
                    if (semesterInput) {
                        semesterInput.disabled = !isMahasiswa;
                        semesterInput.required = isMahasiswa;
                    }

                    if (labelInstitution) {
                        labelInstitution.textContent = isSiswa
                            ? 'Nama Sekolah'
                            : (isUmum ? 'Asal Instansi / Sekolah / Lembaga' : 'Nama Universitas / Kampus');
                    }
                    if (labelNimNisn) {
                        labelNimNisn.textContent = isSiswa ? 'NISN' : 'NIM';
                    }
                    if (labelStudyProgram) {
                        labelStudyProgram.textContent = isSiswa ? 'Jurusan' : 'Program Studi';
                    }
                };

                jenjangSelect.addEventListener('change', syncAcademicVisibility);
                syncAcademicVisibility();
            });
        </script>
        <x-ui.password-toggle-script />
    @endpush
</x-portal-layout>
