<x-admin-layout title="Detail Pendaftaran {{ $registration->registration_number }}" breadcrumb="Detail Pendaftaran">
    <div class="space-y-6">
        <!-- Top Navigation & Action Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between max-w-[calc(100vw-2rem)] sm:max-w-none">
            <div class="flex items-start sm:items-center gap-3 min-w-0">
                <x-ui.button
                    as="a"
                    href="{{ route('admin.registrations.index') }}"
                    variant="outline"
                    size="sm"
                    class="shrink-0 min-h-11 sm:min-h-8 focus-visible:ring-[#0F3E2C]! focus-visible:ring-offset-2"
                >
                    <x-ui.icon name="chevron-left" class="h-4 w-4" />
                    <span>Kembali</span>
                </x-ui.button>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                            {{ $registration->registration_number }}
                        </h1>
                        @php
                            $statusVariant = match ($registration->status) {
                                'diajukan' => 'info',
                                'perlu_perbaikan' => 'warning',
                                'terverifikasi' => 'info',
                                'disetujui' => 'default',
                                'penempatan' => 'default',
                                'berlangsung' => 'success',
                                'selesai' => 'secondary',
                                'ditolak' => 'destructive',
                                default => 'secondary',
                            };
                            $statusLabel = $registration->statusLabel();
                        @endphp
                        <x-ui.badge variant="{{ $statusVariant }}" class="text-xs font-semibold">
                            {{ $statusLabel }}
                        </x-ui.badge>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Didaftarkan: {{ $registration->created_at->format('d F Y H:i') }}
                        @if ($registration->submitted_at)
                            • Diajukan: {{ $registration->submitted_at->format('d F Y H:i') }}
                        @endif
                    </p>
                </div>
            </div>

            <!-- Quick Action Controls -->
            <div id="registration-action-bar" class="flex flex-wrap items-center gap-2 sm:shrink-0">
                <x-ui.button
                    as="a"
                    href="{{ route('admin.registrations.edit', $registration) }}"
                    variant="outline"
                    size="sm"
                    class="min-h-11 sm:min-h-8 focus-visible:ring-[#0F3E2C]! focus-visible:ring-offset-2"
                >
                    <x-ui.icon name="edit" class="h-4 w-4" />
                    <span>Edit Lengkap</span>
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

        @php
            $profile = $registration->applicantProfile ?? $registration->user?->applicantProfile;
        @endphp

        <!-- 360-Degree Cards Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 1. Identitas & Kontak Pemohon -->
            <x-ui.card class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="user" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Identitas & Kontak Pemohon</span>
                    </h2>
                    <span class="text-xs text-slate-600">Akun: {{ $registration->user?->role ?? 'pemohon' }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="sm:col-span-2">
                        <p class="text-slate-600 uppercase font-semibold text-xs">Nama Lengkap</p>
                        <p class="font-bold text-slate-900 mt-0.5 text-sm">{{ $registration->user?->name ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Alamat Email</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $registration->user?->email ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Nomor Telepon / WhatsApp</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $registration->user?->phone_number ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Jenis Kelamin</p>
                        <p class="font-medium text-slate-800 mt-0.5">
                            {{ ($profile?->gender === 'L' || $profile?->gender === 'Laki-laki') ? 'Laki-laki' : (($profile?->gender === 'P' || $profile?->gender === 'Perempuan') ? 'Perempuan' : ($profile?->gender ?? '-')) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Tempat, Tanggal Lahir</p>
                        <p class="font-medium text-slate-800 mt-0.5">
                            {{ $profile?->birth_place ?? '-' }}, {{ $profile?->birth_date ? $profile->birth_date->format('d M Y') : '-' }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-slate-600 uppercase font-semibold text-xs">Alamat Domisili</p>
                        <p class="font-medium text-slate-800 mt-0.5 leading-relaxed">{{ $profile?->address ?? '-' }}</p>
                    </div>
                </div>
            </x-ui.card>

            <!-- 2. Data Pendidikan & Institusi -->
            <x-ui.card class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="layers" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Data Pendidikan & Asal Institusi</span>
                    </h2>
                    <x-ui.badge variant="secondary" class="text-xs">
                        {{ match ($profile?->applicant_type) {
                            'siswa_smk' => 'Siswa SMK',
                            'mahasiswa' => 'Mahasiswa',
                            'umum' => 'Umum',
                            default => '-',
                        } }}
                    </x-ui.badge>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="sm:col-span-2">
                        <p class="text-slate-600 uppercase font-semibold text-xs">Nama Perguruan Tinggi / Sekolah</p>
                        <p class="font-bold text-slate-900 mt-0.5 text-sm">{{ $profile?->institution_name ?? ($registration->practiceDetail?->asal_instansi ?? ($registration->activityDetail?->asal_instansi ?? '-')) }}</p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">NIM / NISN</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $profile?->nim_nisn ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Fakultas</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $profile?->faculty ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Program Studi</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $profile?->study_program ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Semester</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $profile?->semester ? 'Semester '.$profile->semester : '-' }}</p>
                    </div>
                </div>
            </x-ui.card>

            <!-- 3. Detail Pendaftaran & Periode -->
            <x-ui.card class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="calendar" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Detail Gelombang & Administrasi</span>
                    </h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Gelombang Periode</p>
                        <p class="font-bold text-slate-900 mt-0.5">{{ $registration->period?->name ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-600 uppercase font-semibold text-xs">Kategori Layanan</p>
                        <p class="font-bold text-[#0F3E2C] mt-0.5">{{ $registration->category?->name ?? '-' }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-slate-600 uppercase font-semibold text-xs">Keterangan Tambahan</p>
                        <p class="font-medium text-slate-700 mt-0.5 leading-relaxed bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                            {{ $registration->motivation ?: 'Tidak ada keterangan tambahan yang dicantumkan.' }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-slate-600 uppercase font-semibold text-xs">Catatan Admin</p>
                        <p class="font-medium text-slate-700 mt-0.5 leading-relaxed bg-amber-50/60 p-2.5 rounded-lg border border-amber-100">
                            {{ $registration->keterangan_admin ?: 'Tidak ada catatan khusus dari admin.' }}
                        </p>
                    </div>
                </div>
            </x-ui.card>

            <!-- 4. Detail Teknis Praktik / Kegiatan -->
            <x-ui.card class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="file-text" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Detail Teknis Praktik / Kegiatan</span>
                    </h2>
                </div>

                @if ($registration->practiceDetail)
                    @php $p = $registration->practiceDetail; @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <p class="text-slate-600 uppercase font-semibold text-xs">Jenis Program</p>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-[#0F3E2C] border border-emerald-200">
                                {{ $p->jenis_program }}
                            </span>
                        </div>

                        <div>
                            <p class="text-slate-600 uppercase font-semibold text-xs">Jumlah Peserta</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $p->jumlah_peserta }} Orang</p>
                        </div>

                        <div class="sm:col-span-2">
                            <p class="text-slate-600 uppercase font-semibold text-xs">Program Studi Mitra</p>
                            <p class="font-semibold text-slate-900 mt-0.5">
                                {{ $p->studyProgram?->name ?? ($p->study_program ?: 'Non-spesifik') }}
                                @if ($p->studyProgram?->kategori)
                                    <span class="ml-1 text-xs text-slate-600 uppercase">({{ $p->studyProgram->kategori }})</span>
                                @endif
                            </p>
                        </div>

                        <div class="sm:col-span-2">
                            <p class="text-slate-600 uppercase font-semibold text-xs">Tujuan Magang / PKL</p>
                            <p class="font-medium text-slate-700 mt-0.5 leading-relaxed">{{ $p->tujuan ?: '-' }}</p>
                        </div>
                    </div>
                @elseif ($registration->activityDetail)
                    @php $a = $registration->activityDetail; @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <p class="text-slate-600 uppercase font-semibold text-xs">Jenis Kegiatan</p>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                                {{ $a->jenis_kegiatan }}
                            </span>
                        </div>

                        <div>
                            <p class="text-slate-600 uppercase font-semibold text-xs">Jumlah Peserta</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $a->jumlah_peserta }} Orang</p>
                        </div>

                        <div class="sm:col-span-2">
                            <p class="text-slate-600 uppercase font-semibold text-xs">Judul Kegiatan</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $a->judul_kegiatan }}</p>
                        </div>

                        @if ($a->tanggal_mulai && $a->tanggal_selesai)
                            <div>
                                <p class="text-slate-600 uppercase font-semibold text-xs">Tanggal Mulai</p>
                                <p class="font-medium text-slate-800 mt-0.5">{{ $a->tanggal_mulai->format('d M Y') }}</p>
                            </div>
                            <div>
                                <p class="text-slate-600 uppercase font-semibold text-xs">Tanggal Selesai</p>
                                <p class="font-medium text-slate-800 mt-0.5">{{ $a->tanggal_selesai->format('d M Y') }}</p>
                            </div>
                        @else
                            <div>
                                <p class="text-slate-600 uppercase font-semibold text-xs">Tanggal Pelaksanaan</p>
                                <p class="font-medium text-slate-800 mt-0.5">{{ $a->tanggal_pelaksanaan ? $a->tanggal_pelaksanaan->format('d M Y') : '-' }}</p>
                            </div>
                        @endif

                        <div class="sm:col-span-2">
                            <p class="text-slate-600 uppercase font-semibold text-xs">Deskripsi Kegiatan</p>
                            <p class="font-medium text-slate-700 mt-0.5 leading-relaxed">{{ $a->deskripsi_kegiatan ?: '-' }}</p>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-600 py-4 text-center">Data detail praktik/kegiatan belum ditambahkan.</p>
                @endif
            </x-ui.card>
        </div>

        <!-- 5. Berkas Persyaratan & Verifikasi -->
        <x-ui.card class="overflow-hidden">
            <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="file-check" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Berkas Persyaratan Dokumen ({{ $registration->documents->count() }})</span>
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">Seluruh dokumen yang diunggah pemohon beserta catatan verifikasinya.</p>
                </div>
                <x-ui.button as="a" href="{{ route('admin.verifications.show', $registration) }}" variant="outline" size="xs">
                    Kelola Verifikasi Berkas
                </x-ui.button>
            </div>

            @if ($registration->requiresKrsSemester5())
                @php
                    $krsDoc = $registration->krsSemester5Document();
                    $krsLabel = match (true) {
                        $krsDoc === null => 'Belum Diunggah',
                        $krsDoc->status === 'sah' => 'Lengkap & Diterima',
                        $krsDoc->status === 'ditolak' => 'Ditolak',
                        default => 'Menunggu Verifikasi',
                    };
                    $krsVariant = match (true) {
                        $krsDoc === null || $krsDoc->status === 'ditolak' => 'destructive',
                        $krsDoc->status === 'sah' => 'success',
                        default => 'warning',
                    };
                @endphp
                <div class="px-4 sm:px-6 py-3 bg-amber-50/70 border-b border-amber-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-medium text-amber-950">
                        Syarat Khusus Magang Hukum: Wajib melengkapi berkas KRS Semester 5.
                    </span>
                    <x-ui.badge variant="{{ $krsVariant }}" class="text-xs">
                        KRS Semester 5: {{ $krsLabel }}
                    </x-ui.badge>
                </div>
            @endif

            <x-ui.table>
                <x-ui.table-header>
                    <x-ui.table-row>
                        <x-ui.table-head>Jenis Dokumen</x-ui.table-head>
                        <x-ui.table-head>Nama File Asli</x-ui.table-head>
                        <x-ui.table-head class="text-center w-24">Ukuran</x-ui.table-head>
                        <x-ui.table-head class="text-center w-28">Status</x-ui.table-head>
                        <x-ui.table-head>Catatan Verifikator</x-ui.table-head>
                        <x-ui.table-head class="text-right w-28">Aksi</x-ui.table-head>
                    </x-ui.table-row>
                </x-ui.table-header>
                <x-ui.table-body>
                    @forelse ($registration->documents as $doc)
                        @php
                            $docVariant = match ($doc->status) {
                                'sah' => 'success',
                                'ditolak' => 'destructive',
                                default => 'warning',
                            };
                        @endphp
                        <x-ui.table-row class="hover:bg-slate-50/70">
                            <x-ui.table-cell class="font-semibold text-slate-900">
                                {{ $doc->documentType?->name ?? 'Dokumen Pendukung' }}
                            </x-ui.table-cell>
                            <x-ui.table-cell>
                                <span class="text-xs text-slate-700 truncate max-w-xs block" title="{{ $doc->original_name }}">
                                    {{ $doc->original_name }}
                                </span>
                            </x-ui.table-cell>
                            <x-ui.table-cell class="text-center text-xs text-slate-600">
                                {{ $doc->file_size_kb ? $doc->file_size_kb . ' KB' : '-' }}
                            </x-ui.table-cell>
                            <x-ui.table-cell class="text-center">
                                <x-ui.badge variant="{{ $docVariant }}" class="text-xs">
                                    {{ $doc->statusLabel() }}
                                </x-ui.badge>
                            </x-ui.table-cell>
                            <x-ui.table-cell class="text-xs text-slate-600">
                                {{ $doc->keterangan ?: '-' }}
                                @if ($doc->verifiedBy)
                                    <span class="block text-xs text-slate-600 mt-0.5">Oleh: {{ $doc->verifiedBy->name }}</span>
                                @endif
                            </x-ui.table-cell>
                            <x-ui.table-cell class="text-right">
                                <x-ui.button as="a" href="{{ route('admin.documents.stream', $doc) }}" target="_blank" variant="outline" size="xs">
                                    Lihat File
                                </x-ui.button>
                            </x-ui.table-cell>
                        </x-ui.table-row>
                    @empty
                        <x-ui.table-row>
                            <x-ui.table-cell colspan="6" class="text-center py-6 text-slate-600 text-xs">
                                Belum ada berkas dokumen persyaratan yang diunggah.
                            </x-ui.table-cell>
                        </x-ui.table-row>
                    @endforelse
                </x-ui.table-body>
            </x-ui.table>
        </x-ui.card>

        <!-- 6. Riwayat Penempatan & Rotasi Jaksa -->
        <x-ui.card class="overflow-hidden">
            <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="users" class="h-4 w-4 text-[#0F3E2C]" />
                        <span>Riwayat Penempatan & Rotasi Pembimbing</span>
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">Daftar penugasan Jaksa Pembimbing (Magang Hukum) atau penempatan Bidang / Subbagian (Magang/PKL Non-Hukum &amp; SMA/SMK).</p>
                </div>
                @if ($registration->isMagangPlacementEligible())
                    <x-ui.button as="a" href="{{ route('admin.placements.index') }}" variant="outline" size="xs">
                        Buka Matriks Penempatan
                    </x-ui.button>
                @endif
            </div>

            <x-ui.table>
                <x-ui.table-header>
                    <x-ui.table-row>
                        <x-ui.table-head class="w-28 text-center">Putaran</x-ui.table-head>
                        <x-ui.table-head>Jaksa Pembimbing</x-ui.table-head>
                        <x-ui.table-head>Seksi / Bidang</x-ui.table-head>
                        <x-ui.table-head>Rentang Pelaksanaan</x-ui.table-head>
                        <x-ui.table-head class="text-center w-28">Status</x-ui.table-head>
                        <x-ui.table-head>Ditugaskan Oleh</x-ui.table-head>
                    </x-ui.table-row>
                </x-ui.table-header>
                <x-ui.table-body>
                    @forelse ($registration->rotations as $rot)
                        @php
                            $rotVariant = match ($rot->status) {
                                'active' => 'success',
                                'completed' => 'secondary',
                                default => 'info',
                            };
                        @endphp
                        <x-ui.table-row class="hover:bg-slate-50/70">
                            <x-ui.table-cell class="text-center font-bold text-slate-700 whitespace-nowrap">
                                Putaran {{ $rot->rotation_round }}
                            </x-ui.table-cell>
                            <x-ui.table-cell>
                                @if ($rot->jaksa)
                                    <p class="font-semibold text-slate-900">{{ $rot->jaksa->name }}</p>
                                    <p class="text-xs text-slate-600">NIP: {{ $rot->jaksa->nip }}</p>
                                @else
                                    <p class="font-semibold text-slate-700">Tanpa Jaksa Pembimbing (Penempatan Bidang)</p>
                                    <p class="text-xs text-slate-600">Penempatan Bidang / Subbagian</p>
                                @endif
                            </x-ui.table-cell>
                            <x-ui.table-cell class="text-xs font-medium text-slate-700">
                                @php
                                    $rotDept = $rot->department ?? $rot->jaksa?->department;
                                @endphp
                                {{ $rot->departmentLabel() ?? strtoupper($rotDept ?? '-') }}
                            </x-ui.table-cell>
                            <x-ui.table-cell class="text-xs text-slate-600">
                                {{ $rot->start_date ? $rot->start_date->format('d/m/Y') : '-' }} s.d. {{ $rot->end_date ? $rot->end_date->format('d/m/Y') : '-' }}
                            </x-ui.table-cell>
                            <x-ui.table-cell class="text-center">
                                <x-ui.badge variant="{{ $rotVariant }}" class="text-xs">
                                    {{ $rot->statusLabel() }}
                                </x-ui.badge>
                            </x-ui.table-cell>
                            <x-ui.table-cell class="text-xs text-slate-600">
                                {{ $rot->assignedBy?->name ?? 'Sistem Otomatis' }}
                            </x-ui.table-cell>
                        </x-ui.table-row>
                    @empty
                        <x-ui.table-row>
                            <x-ui.table-cell colspan="6" class="text-center py-6 text-slate-600 text-xs">
                                Belum ada riwayat penugasan atau rotasi jaksa pembimbing untuk pendaftaran ini.
                            </x-ui.table-cell>
                        </x-ui.table-row>
                    @endforelse
                </x-ui.table-body>
            </x-ui.table>
        </x-ui.card>
    </div>
</x-admin-layout>