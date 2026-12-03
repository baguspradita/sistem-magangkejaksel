<x-admin-layout title="Telaah Verifikasi - {{ $registration->registration_number }}" breadcrumb="Verifikasi Berkas">
    @php
        $applicant = $registration->applicantProfile ?? $registration->user?->applicantProfile;
        $category = $registration->category;
        $period = $registration->period;
        $documents = $registration->documents;

        $totalDocs = $documents->count();
        $sahCount = $documents->where('status', 'sah')->count();
        $rejectedCount = $documents->where('status', 'ditolak')->count();
        $pendingCount = $documents->where('status', 'pending')->count();

        $allSah = $totalDocs > 0 && $sahCount === $totalDocs;
        $hasRejected = $rejectedCount > 0;
        $requiresKrsSemester5 = $registration->requiresKrsSemester5();
        $krsDocument = $requiresKrsSemester5 ? $registration->krsSemester5Document() : null;
        $hasVerifiedKrsSemester5 = ! $requiresKrsSemester5 || $registration->hasVerifiedKrsSemester5();
        $canApprove = $allSah && $hasVerifiedKrsSemester5;

        $statusVariant = match ($registration->status) {
            'diajukan' => 'info',
            'perlu_perbaikan' => 'warning',
            'terverifikasi' => 'success',
            'disetujui' => 'default',
            'ditolak' => 'destructive',
            default => 'secondary',
        };

        $statusLabel = $registration->statusLabel();

        $isVerificationLocked = $isVerificationLocked ?? $registration->isVerificationLocked();
        $isReuploadSubmission = $registration->isReuploadSubmission();
        $reuploadedDocumentsCount = $isReuploadSubmission ? $registration->reuploadedDocumentsCount() : 0;
    @endphp

    <div class="space-y-6 max-w-7xl mx-auto pb-16">
        <!-- Top Navigation / Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="flex items-center gap-3">
                <x-ui.button as="a" href="{{ route('admin.verifications.index') }}" variant="outline" size="icon" aria-label="Kembali ke daftar verifikasi" class="min-h-11 min-w-11 sm:min-h-9 sm:min-w-9 sm:h-9 sm:w-9 p-0">
                    <x-ui.icon name="chevron-left" class="h-4 w-4" />
                </x-ui.button>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl font-bold tracking-tight text-slate-900 font-mono">
                            {{ $registration->registration_number }}
                        </h1>
                        <x-ui.badge :variant="$statusVariant">
                            {{ $statusLabel }}
                        </x-ui.badge>
                        @if ($isReuploadSubmission)
                            <span class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800">
                                <x-ui.icon name="refresh" class="h-3 w-3 shrink-0" />
                                <span>Revisi Diunggah</span>
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Diajukan pada {{ $registration->submitted_at ? $registration->submitted_at->translatedFormat('d F Y, H:i') . ' WIB' : '-' }}
                        &bull; {{ $category?->name ?? 'Kategori Magang' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if ($registration->documents->isNotEmpty())
                    <x-ui.button
                        as="a"
                        href="{{ route('admin.verifications.stream-pdf', $registration) }}"
                        target="_blank"
                        variant="default"
                        size="sm"
                        class="gap-1.5 bg-[#0F3E2C] hover:bg-[#0b2f21] text-white shadow-xs"
                    >
                        <x-ui.icon name="file-text" class="h-4 w-4" />
                        <span>Streaming Dokumen PDF Gabungan</span>
                    </x-ui.button>
                @endif
                <x-ui.button as="a" href="{{ route('admin.verifications.index') }}" variant="ghost" size="sm">
                    Kembali ke Daftar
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
            <div class="rounded-lg border border-slate-200 bg-white p-4 text-slate-800 shadow-2xs">
                <p class="font-semibold text-xs text-rose-700 mb-1">Terdapat kesalahan pengisian data verifikasi:</p>
                <ul class="list-disc list-inside text-xs text-slate-600 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($registration->keterangan_admin)
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-slate-800 shadow-2xs">
                <div class="flex items-center gap-2 font-semibold text-xs uppercase tracking-wider mb-1 text-slate-600">
                    <x-ui.icon name="alert-triangle" class="h-4 w-4 text-amber-600" />
                    <span>Catatan Admin</span>
                </div>
                <div class="text-xs whitespace-pre-line text-slate-800 font-mono">
                    {{ $registration->keterangan_admin }}
                </div>
            </div>
        @endif

        @if ($isVerificationLocked)
            @if ($registration->status === 'disetujui')
                <div class="rounded-xl border border-emerald-200/90 bg-emerald-50/60 p-4 sm:p-5 text-slate-800 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="rounded-full bg-emerald-100 p-2 text-[#0F3E2C] shrink-0 mt-0.5">
                            <x-ui.icon name="check" class="h-4 w-4" />
                        </div>
                        <div class="flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-bold text-[#0F3E2C]">Pengajuan Telah Disetujui</h2>
                                <span class="inline-flex items-center rounded-full border border-emerald-200/90 bg-white/90 px-2.5 py-0.5 text-xs font-medium text-[#0F3E2C]">
                                    Berkas Diterima &amp; Selesai Diverifikasi
                                </span>
                            </div>
                            <p class="text-xs text-slate-700 leading-relaxed">
                                Pengajuan ini telah disetujui oleh Admin secara resmi. Seluruh berkas persyaratan telah diverifikasi dan pengajuan siap melanjutkan ke tahap penempatan.
                            </p>
                        </div>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('admin.placements.index'))
                        <x-ui.button
                            as="a"
                            href="{{ route('admin.placements.index') }}"
                            variant="outline"
                            size="sm"
                            class="border-emerald-200 bg-white text-[#0F3E2C] hover:bg-emerald-50 hover:text-[#0b2f21] shrink-0"
                        >
                            <span>Buka Menu Penempatan</span>
                            <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                        </x-ui.button>
                    @endif
                </div>
            @elseif ($registration->status === 'ditolak')
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4 sm:p-5 text-slate-800 shadow-2xs flex items-start gap-3.5">
                    <div class="rounded-full bg-rose-100 p-2 text-rose-700 shrink-0 mt-0.5">
                        <x-ui.icon name="x" class="h-4 w-4" />
                    </div>
                    <div class="flex-1 space-y-1">
                        <h2 class="text-sm font-bold text-rose-900">Pengajuan Ditolak</h2>
                        <p class="text-xs text-rose-800/90 leading-relaxed">
                            Pengajuan ini telah ditolak oleh Admin. Catatan dan alasan penolakan telah disampaikan kepada pemohon.
                        </p>
                    </div>
                </div>
            @elseif ($registration->status === 'draft')
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5 text-slate-800 shadow-2xs flex items-start gap-3.5">
                    <div class="rounded-full bg-slate-200/80 p-2 text-slate-600 shrink-0 mt-0.5">
                        <x-ui.icon name="file-text" class="h-4 w-4" />
                    </div>
                    <div class="flex-1 space-y-1">
                        <h2 class="text-sm font-bold text-slate-900">Draf Pengajuan</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Pengajuan ini masih berupa draf dan belum diajukan secara resmi oleh pemohon.
                        </p>
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/80 p-4 sm:p-5 text-slate-800 shadow-2xs flex items-start gap-3.5">
                    <div class="rounded-full bg-emerald-100/80 p-2 text-[#0F3E2C] shrink-0 mt-0.5">
                        <x-ui.icon name="check-circle" class="h-4 w-4" />
                    </div>
                    <div class="flex-1 space-y-1">
                        <h2 class="text-sm font-bold text-slate-900">Status Pengajuan: {{ $statusLabel }}</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Pengajuan ini saat ini berada pada tahap <strong>{{ $statusLabel }}</strong>. Seluruh berkas persyaratan telah selesai diverifikasi dan tercatat dalam sistem.
                        </p>
                    </div>
                </div>
            @endif
        @elseif ($registration->status === 'terverifikasi')
            <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-4 text-slate-800 shadow-2xs flex items-start gap-3">
                <div class="rounded-full bg-emerald-100 p-2 text-[#0F3E2C] shrink-0 mt-0.5">
                    <x-ui.icon name="check" class="h-4 w-4" />
                </div>
                <div class="flex-1 space-y-1">
                    <span class="text-xs font-bold text-[#0F3E2C] tracking-wide uppercase">Menunggu Keputusan Akhir Admin</span>
                    <p class="text-xs text-slate-700 leading-relaxed">
                        Pengajuan berstatus Terverifikasi. Sebagai Admin, Anda dapat langsung menyetujui pengajuan (<strong>Setujui Pengajuan</strong>) agar siap masuk penempatan atau menolak pengajuan jika diperlukan.
                    </p>
                </div>
            </div>
        @endif

        @if ($isReuploadSubmission)
            <!-- Alert Banner Berkas Revisi Diunggah Ulang -->
            <div class="rounded-lg border border-sky-300 bg-sky-50/90 p-4 text-sky-950 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="rounded-full bg-sky-100 p-2 text-sky-700 shrink-0 mt-0.5">
                        <x-ui.icon name="refresh" class="h-4 w-4" />
                    </div>
                    <div class="flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-sky-950 tracking-wide uppercase">Berkas Revisi Baru Diunggah Ulang</span>
                            <span class="inline-flex items-center rounded-full border border-sky-300 bg-white px-2 py-0.5 text-xs font-semibold text-sky-800">
                                {{ $reuploadedDocumentsCount }} Berkas
                            </span>
                        </div>
                        <p class="text-xs text-sky-900 leading-relaxed">
                            Pengajuan ini memiliki berkas perbaikan yang baru diunggah ulang oleh pemohon. Periksa berkas bertanda 'Diunggah Ulang'.
                        </p>
                    </div>
                </div>
                <a
                    href="#berkas-persyaratan-pemohon"
                    class="inline-flex min-h-11 sm:min-h-0 items-center justify-center gap-1.5 rounded-md border border-sky-300 bg-white px-3 py-1.5 text-xs font-semibold text-sky-800 hover:bg-sky-100 shrink-0 transition-colors"
                >
                    <span>Lihat Daftar Berkas</span>
                    <x-ui.icon name="chevron-down" class="h-3.5 w-3.5" />
                </a>
            </div>
        @endif

        <!-- Bento Grid Informasi Pemohon (Layar 11 Mockup) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <!-- 1. Kartu Profil Pemohon -->
            <x-ui.card class="flex flex-col">
                <x-ui.card-header class="pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="rounded-md bg-slate-100 p-1.5 text-slate-700">
                            <x-ui.icon name="user" class="h-4 w-4" />
                        </div>
                        <x-ui.card-title class="text-sm font-semibold">Profil Pemohon</x-ui.card-title>
                    </div>
                </x-ui.card-header>
                <x-ui.card-content class="pt-4 text-xs space-y-3 flex-1">
                    <div>
                        <span class="text-slate-600 block text-xs">Nama Lengkap</span>
                        <span class="font-medium text-sm text-slate-900">{{ $registration->user?->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-600 block text-xs">Jenis Pemohon</span>
                        <span class="inline-block rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-700">
                            {{ match ($applicant?->applicant_type) {
                                'siswa_smk' => 'Siswa SMK',
                                'mahasiswa' => 'Mahasiswa',
                                'umum' => 'Umum',
                                default => '-',
                            } }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <span class="text-slate-600 block text-xs">Nomor Telepon</span>
                            <span class="text-slate-800">{{ $registration->user?->phone_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-600 block text-xs">Email</span>
                            <span class="text-slate-800 break-all">{{ $registration->user?->email ?? '-' }}</span>
                        </div>
                    </div>
                    <div>
                        <span class="text-slate-600 block text-xs">Alamat Domisili</span>
                        <span class="text-slate-700">{{ $applicant?->address ?? '-' }}</span>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            <!-- 2. Kartu Pendidikan -->
            <x-ui.card class="flex flex-col">
                <x-ui.card-header class="pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="rounded-md bg-slate-100 p-1.5 text-slate-700">
                            <x-ui.icon name="graduation-cap" class="h-4 w-4" />
                        </div>
                        <x-ui.card-title class="text-sm font-semibold">Institusi & Pendidikan</x-ui.card-title>
                    </div>
                </x-ui.card-header>
                <x-ui.card-content class="pt-4 text-xs space-y-3 flex-1">
                    <div>
                        <span class="text-slate-600 block text-xs">Asal Kampus / Sekolah</span>
                        <span class="font-medium text-sm text-slate-900">{{ $applicant?->institution_name ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <span class="text-slate-600 block text-xs">NIM / NISN</span>
                            <span class="font-mono text-slate-800">{{ $applicant?->nim_nisn ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-600 block text-xs">Fakultas</span>
                            <span class="text-slate-800">{{ $applicant?->faculty ?? '-' }}</span>
                        </div>
                    </div>
                    <div>
                        <span class="text-slate-600 block text-xs">Program Studi / Jurusan</span>
                        <span class="text-slate-800 font-medium">{{ $applicant?->study_program ?? '-' }}</span>
                    </div>
                    <div class="border-t border-slate-100 pt-2">
                        <span class="text-slate-600 block text-xs">Semester</span>
                        <span class="font-medium text-slate-800">
                            {{ $applicant?->semester ? 'Semester ' . $applicant->semester : '-' }}
                        </span>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            <!-- 3. Kartu Rencana Magang -->
            <x-ui.card class="flex flex-col md:col-span-2 lg:col-span-1">
                <x-ui.card-header class="pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="rounded-md bg-slate-100 p-1.5 text-slate-700">
                            <x-ui.icon name="calendar" class="h-4 w-4" />
                        </div>
                        <x-ui.card-title class="text-sm font-semibold">Rencana Magang</x-ui.card-title>
                    </div>
                </x-ui.card-header>
                <x-ui.card-content class="pt-4 text-xs space-y-3 flex-1">
                    <div>
                        <span class="text-slate-600 block text-xs">Periode Gelombang</span>
                        <span class="font-medium text-slate-900">{{ $period?->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-600 block text-xs">Kategori Pengajuan</span>
                        <span class="font-medium text-[#0F3E2C]">{{ $category?->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-600 block text-xs">Rentang Pelaksanaan</span>
                        <span class="text-slate-800 font-medium">
                            @if ($period && $period->internship_start_date && $period->internship_end_date)
                                {{ $period->internship_start_date->translatedFormat('d M Y') }} s.d. {{ $period->internship_end_date->translatedFormat('d M Y') }}
                            @else
                                Sesuai ketetapan Kejaksaan
                            @endif
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 border-t border-slate-100 pt-2">
                        <div>
                            <span class="text-slate-600 block text-xs">No Surat Pengantar</span>
                            <span class="font-mono text-slate-800">{{ $registration->cover_letter_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-600 block text-xs">Tgl Surat</span>
                            <span class="text-slate-800">
                                {{ $registration->cover_letter_date ? $registration->cover_letter_date->translatedFormat('d M Y') : '-' }}
                            </span>
                        </div>
                    </div>
                    @if ($registration->motivation)
                        <div class="border-t border-slate-100 pt-2">
                            <span class="text-slate-600 block text-xs mb-1">Keterangan Tambahan</span>
                            <p class="text-slate-700 italic bg-slate-50 p-2.5 rounded-lg border border-slate-200/50">
                                &ldquo;{{ $registration->motivation }}&rdquo;
                            </p>
                        </div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>
        </div>

        <!-- Kartu Khusus Blueprint Kejaksaan: Detail Praktik Magang/PKL (Aturan Bisnis No. 7) -->
        @if ($registration->practiceDetail)
            <x-ui.card class="border border-slate-200/90 shadow-2xs">
                <x-ui.card-header class="pb-3 border-b border-slate-100 flex flex-row items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="rounded-md bg-slate-100 text-slate-700 p-1.5">
                            <x-ui.icon name="briefcase" class="h-4 w-4" />
                        </div>
                        <div>
                            <x-ui.card-title class="text-sm font-bold text-slate-900">Detail Praktik Magang/PKL</x-ui.card-title>
                            <x-ui.card-description class="text-xs">
                                Informasi detail penugasan praktik {{ $registration->practiceDetail->jenis_program }} Kejaksaan Negeri Sleman
                            </x-ui.card-description>
                        </div>
                    </div>
                    <x-ui.badge variant="secondary" class="font-semibold">
                        {{ $registration->practiceDetail->jenis_program }}
                    </x-ui.badge>
                </x-ui.card-header>
                <x-ui.card-content class="pt-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <span class="text-slate-600 block text-xs">Asal Instansi</span>
                            <span class="font-semibold text-slate-800 text-xs">{{ $registration->practiceDetail->asal_instansi }}</span>
                        </div>
                        <div>
                            <span class="text-slate-600 block text-xs">Program Studi</span>
                            <span class="font-semibold text-slate-800 text-xs">
                                {{ $registration->practiceDetail->study_program ?? $registration->practiceDetail->studyProgram?->name ?? '-' }}
                                @if ($registration->practiceDetail->study_program_category || $registration->practiceDetail->studyProgram?->kategori)
                                    <span class="inline-block ml-1 text-xs font-mono px-1 rounded bg-slate-100 text-slate-600">
                                        {{ $registration->practiceDetail->quotaCategory() }}
                                    </span>
                                @endif
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-600 block text-xs">Semester</span>
                            <span class="font-semibold text-slate-800 text-xs">
                                {{ $registration->practiceDetail->semester ? 'Semester ' . $registration->practiceDetail->semester : '-' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-600 block text-xs">Jumlah Peserta</span>
                            <span class="font-bold text-slate-900 text-sm font-mono">
                                {{ $registration->practiceDetail->jumlah_peserta }} Orang
                            </span>
                        </div>
                    </div>
                    @if ($registration->practiceDetail->tujuan)
                        <div class="mt-4 pt-3 border-t border-slate-100">
                            <span class="text-slate-600 block text-xs mb-1">Tujuan Magang / PKL</span>
                            <p class="text-slate-700 bg-slate-50 p-2.5 rounded-lg border border-slate-200/50">
                                {{ $registration->practiceDetail->tujuan }}
                            </p>
                        </div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>
        @endif

        <!-- Kartu Khusus Blueprint Kejaksaan: Detail Kegiatan (Aturan Bisnis No. 7) -->
        @if ($registration->activityDetail)
            <x-ui.card class="border border-slate-200/90 shadow-2xs">
                <x-ui.card-header class="pb-3 border-b border-slate-100 flex flex-row items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="rounded-md bg-slate-100 text-slate-700 p-1.5">
                            <x-ui.icon name="activity" class="h-4 w-4" />
                        </div>
                        <div>
                            <x-ui.card-title class="text-sm font-bold text-slate-900">Detail Kegiatan</x-ui.card-title>
                            <x-ui.card-description class="text-xs">
                                Informasi detail pengajuan kegiatan Kejaksaan Negeri Sleman
                            </x-ui.card-description>
                        </div>
                    </div>
                    <x-ui.badge variant="secondary" class="font-semibold">
                        {{ $registration->activityDetail->jenis_kegiatan }}
                    </x-ui.badge>
                </x-ui.card-header>
                <x-ui.card-content class="pt-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="sm:col-span-2">
                            <span class="text-slate-600 block text-xs">Judul Kegiatan</span>
                            <span class="font-semibold text-slate-900 text-xs">{{ $registration->activityDetail->judul_kegiatan }}</span>
                        </div>
                        <div>
                            <span class="text-slate-600 block text-xs">Asal Instansi</span>
                            <span class="font-semibold text-slate-800 text-xs">{{ $registration->activityDetail->asal_instansi }}</span>
                        </div>
                        <div>
                            <span class="text-slate-600 block text-xs">Jumlah Peserta</span>
                            <span class="font-bold text-slate-900 text-sm font-mono">
                                {{ $registration->activityDetail->jumlah_peserta }} Orang
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3 pt-3 border-t border-slate-100">
                        <div>
                            @if ($registration->activityDetail->tanggal_mulai && $registration->activityDetail->tanggal_selesai)
                                <span class="text-slate-600 block text-xs">Tanggal Mulai &amp; Selesai Penelitian</span>
                                <span class="font-medium text-slate-800 text-xs">
                                    {{ $registration->activityDetail->tanggal_mulai->translatedFormat('d F Y') }} &ndash; {{ $registration->activityDetail->tanggal_selesai->translatedFormat('d F Y') }}
                                </span>
                            @else
                                <span class="text-slate-600 block text-xs">Tanggal Pelaksanaan</span>
                                <span class="font-medium text-slate-800 text-xs">
                                    {{ $registration->activityDetail->tanggal_pelaksanaan ? $registration->activityDetail->tanggal_pelaksanaan->translatedFormat('d F Y') : '-' }}
                                </span>
                            @endif
                        </div>
                        @if ($registration->activityDetail->deskripsi_kegiatan)
                            <div>
                                <span class="text-slate-600 block text-xs mb-1">Deskripsi Kegiatan</span>
                                <p class="text-slate-700 bg-slate-50 p-2.5 rounded-lg border border-slate-200/50">
                                    {{ $registration->activityDetail->deskripsi_kegiatan }}
                                </p>
                            </div>
                        @endif
                    </div>
                </x-ui.card-content>
            </x-ui.card>
        @endif

        {{-- 4. Kartu Abstrak Penelitian (Kondisional: Jika Kategori has_abstract = true atau abstrak terisi) --}}
        @if ($category?->has_abstract || ! empty($registration->research_abstract))
            <x-ui.card class="border border-slate-200/90 shadow-2xs">
                <x-ui.card-header class="pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="rounded-md bg-slate-100 text-slate-700 p-1.5">
                            <x-ui.icon name="file-text" class="h-4 w-4" />
                        </div>
                        <div>
                            <x-ui.card-title class="text-sm font-semibold">Abstrak Penelitian</x-ui.card-title>
                            <x-ui.card-description class="text-xs">
                                Wajib untuk kategori Penelitian/Riset Skripsi
                            </x-ui.card-description>
                        </div>
                    </div>
                </x-ui.card-header>
                <x-ui.card-content class="pt-4">
                    <div class="bg-slate-50 p-4 rounded-lg border border-slate-200/60 text-sm leading-relaxed text-slate-800 whitespace-pre-line">
                        {{ $registration->research_abstract ?: 'Tidak ada teks proposal/abstrak penelitian yang dicantumkan.' }}
                    </div>
                </x-ui.card-content>
            </x-ui.card>
        @endif

        <!-- 5. Kartu Utama: Berkas Persyaratan & Verifikasi Granular -->
        <x-ui.card id="berkas-persyaratan-pemohon">
            <x-ui.card-header class="border-b border-slate-200">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <div class="rounded-md bg-[#0F3E2C] text-white p-2">
                            <x-ui.icon name="file-check" class="h-5 w-5" />
                        </div>
                        <div>
                            <x-ui.card-title class="text-base font-bold">Berkas Persyaratan Pemohon</x-ui.card-title>
                            <x-ui.card-description class="text-xs">
                                Tinjau setiap berkas secara cermat. Berikan keputusan Diterima atau Ditolak dengan catatan keterangan.
                            </x-ui.card-description>
                        </div>
                    </div>

                    <!-- Progress Summary Badge -->
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($isReuploadSubmission)
                            <span class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800">
                                <x-ui.icon name="refresh" class="h-3 w-3 shrink-0" />
                                <span>{{ $reuploadedDocumentsCount }} Diunggah Ulang</span>
                            </span>
                        @endif
                        <span class="text-xs font-medium text-slate-600">Kemajuan Verifikasi:</span>
                        <x-ui.badge :variant="$allSah ? 'success' : ($hasRejected ? 'destructive' : 'warning')">
                            {{ $sahCount }} / {{ $totalDocs }} Berkas Diterima
                        </x-ui.badge>
                    </div>
                </div>
            </x-ui.card-header>

            @if ($requiresKrsSemester5)
                @php
                    $krsStatusLabel = match (true) {
                        $krsDocument === null => 'Belum Diunggah',
                        $krsDocument->status === 'sah' => 'Lengkap & Diterima',
                        $krsDocument->status === 'ditolak' => 'Ditolak (Perlu Revisi)',
                        default => 'Menunggu Telaah',
                    };
                    $krsStatusVariant = match (true) {
                        $krsDocument === null || $krsDocument->status === 'ditolak' => 'destructive',
                        $krsDocument->status === 'sah' => 'success',
                        default => 'warning',
                    };
                    $krsBoxClasses = $krsDocument?->status === 'sah'
                        ? 'border-emerald-200 bg-emerald-50/60'
                        : 'border-amber-200 bg-amber-50/70';
                @endphp
                <div class="mx-6 mt-5 rounded-lg border {{ $krsBoxClasses }} p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 text-xs font-bold text-slate-900">
                            <x-ui.icon name="{{ $krsDocument?->status === 'sah' ? 'check' : 'alert-triangle' }}" class="h-4 w-4 {{ $krsDocument?->status === 'sah' ? 'text-emerald-700' : 'text-amber-700' }}" />
                            <span>Syarat Khusus Mahasiswa Hukum: Berkas KRS Semester 5</span>
                        </div>
                        <p class="text-xs text-slate-600">
                            @if ($krsDocument === null)
                                Berkas KRS Semester 5 belum diunggah. Mahasiswa Magang Hukum wajib melengkapi dan memverifikasi (Diterima) berkas KRS Semester 5 sebelum pengajuan dapat disetujui.
                            @elseif ($krsDocument->status === 'sah')
                                Berkas KRS Semester 5 telah diunggah dan terverifikasi Diterima.
                            @elseif ($krsDocument->status === 'ditolak')
                                Berkas KRS Semester 5 ditolak dan wajib diperbarui oleh pemohon agar pengajuan dapat disetujui.
                            @else
                                Berkas KRS Semester 5 sudah diunggah dan menunggu keputusan Diterima dari Admin.
                            @endif
                        </p>
                    </div>
                    <x-ui.badge :variant="$krsStatusVariant" class="shrink-0">
                        {{ $krsStatusLabel }}
                    </x-ui.badge>
                </div>
            @endif

            @if ($isVerificationLocked)
                <x-ui.card-content class="p-6 space-y-4">
                    @forelse ($documents as $doc)
                        @php
                            $docVariant = match ($doc->status) {
                                'sah' => 'success',
                                'ditolak' => 'destructive',
                                default => 'warning',
                            };

                            $docLabel = $doc->statusLabel();

                            $isReuploaded = $doc->isReuploaded();
                            $docCardClasses = $isReuploaded
                                ? 'rounded-xl border border-sky-400 bg-sky-50/50 ring-1 ring-sky-300 p-4 sm:p-5 space-y-4 transition-colors'
                                : 'rounded-xl border border-slate-200 bg-white p-4 sm:p-5 space-y-4 transition-colors';
                        @endphp

                        <div class="{{ $docCardClasses }}">
                            <!-- Header Row Berkas -->
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-bold text-slate-900">
                                            {{ $doc->documentType?->name ?? 'Dokumen Pendukung' }}
                                        </h3>
                                        <x-ui.badge :variant="$docVariant">
                                            {{ $docLabel }}
                                        </x-ui.badge>
                                        @if ($isReuploaded)
                                            <span class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800">
                                                <x-ui.icon name="refresh" class="h-3 w-3 shrink-0" />
                                                <span>Diunggah Ulang</span>
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                        <span class="font-mono text-slate-700">{{ $doc->original_name }}</span>
                                        @if ($doc->file_size_kb)
                                            <span>&bull; {{ $doc->file_size_kb }} KB</span>
                                        @endif
                                        @if ($doc->file_extension)
                                            <span class="uppercase font-semibold text-xs bg-slate-100 px-1.5 py-0.5 rounded text-slate-600">
                                                {{ $doc->file_extension }}
                                            </span>
                                        @endif
                                        @if ($isReuploaded && $doc->updated_at)
                                            <span class="font-medium text-sky-700" title="{{ $doc->updated_at->translatedFormat('d M Y, H:i') }} WIB">
                                                &bull; Diperbarui {{ $doc->updated_at->diffForHumans() }}
                                            </span>
                                        @endif
                                        @if ($doc->verified_at && $doc->verifiedBy)
                                            <span>&bull; Diverifikasi oleh <strong class="text-slate-700">{{ $doc->verifiedBy->name }}</strong> pada {{ $doc->verified_at->translatedFormat('d M Y, H:i') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Tombol Streaming / Pratinjau Dokumen -->
                                <div>
                                    <x-ui.button
                                        as="a"
                                        href="{{ route('admin.documents.stream', $doc) }}"
                                        target="_blank"
                                        variant="outline"
                                        size="sm"
                                        class="gap-1.5"
                                    >
                                        <x-ui.icon name="eye" class="h-3.5 w-3.5" />
                                        <span>Lihat Berkas</span>
                                    </x-ui.button>
                                </div>
                            </div>

                            <!-- Tampilan Read-Only Status & Catatan Berkas -->
                            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-4 space-y-2.5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-semibold text-slate-700">Status Keputusan:</span>
                                        <x-ui.badge :variant="$docVariant">
                                            {{ $docLabel }}
                                        </x-ui.badge>
                                    </div>
                                    @if ($doc->verified_at && $doc->verifiedBy)
                                        <span class="text-xs text-slate-600">
                                            Diverifikasi oleh <span class="font-medium text-slate-700">{{ $doc->verifiedBy->name }}</span> pada {{ $doc->verified_at->translatedFormat('d M Y, H:i') }} WIB
                                        </span>
                                    @endif
                                </div>
                                @if ($doc->keterangan)
                                    <div class="text-xs text-slate-700 bg-white rounded border border-slate-200/80 p-2.5">
                                        <span class="font-semibold text-slate-600 block mb-0.5">Catatan Verifikasi:</span>
                                        <p class="whitespace-pre-line text-slate-800">{{ $doc->keterangan }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-600 text-sm">
                            Pemohon ini belum mengunggah dokumen persyaratan apapun.
                        </div>
                    @endforelse
                </x-ui.card-content>
            @elseif ($documents->isEmpty())
                <x-ui.card-content class="p-6">
                    <div class="py-8 text-center text-slate-600 text-sm">
                        Pemohon ini belum mengunggah dokumen persyaratan apapun.
                    </div>
                </x-ui.card-content>
            @else
                <form id="form-bulk-verify" method="POST" action="{{ route('admin.verifications.documents.bulk', $registration) }}">
                    @csrf
                    <x-ui.card-content class="p-6 space-y-4">
                        @foreach ($documents as $doc)
                            @php
                                $docVariant = match ($doc->status) {
                                    'sah' => 'success',
                                    'ditolak' => 'destructive',
                                    default => 'warning',
                                };

                                $docLabel = $doc->statusLabel();

                                $isReuploaded = $doc->isReuploaded();
                                $docCardClasses = $isReuploaded
                                    ? 'rounded-xl border border-sky-400 bg-sky-50/50 ring-1 ring-sky-300 p-4 sm:p-5 space-y-4 transition-colors'
                                    : 'rounded-xl border border-slate-200 bg-white p-4 sm:p-5 space-y-4 transition-colors';
                            @endphp

                            <div class="{{ $docCardClasses }}">
                                <!-- Header Row Berkas -->
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-bold text-slate-900">
                                                {{ $doc->documentType?->name ?? 'Dokumen Pendukung' }}
                                            </h3>
                                            <x-ui.badge :variant="$docVariant">
                                                {{ $docLabel }}
                                            </x-ui.badge>
                                            @if ($isReuploaded)
                                                <span class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800">
                                                    <x-ui.icon name="refresh" class="h-3 w-3 shrink-0" />
                                                    <span>Diunggah Ulang</span>
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                            <span class="font-mono text-slate-700">{{ $doc->original_name }}</span>
                                            @if ($doc->file_size_kb)
                                                <span>&bull; {{ $doc->file_size_kb }} KB</span>
                                            @endif
                                            @if ($doc->file_extension)
                                                <span class="uppercase font-semibold text-xs bg-slate-100 px-1.5 py-0.5 rounded text-slate-600">
                                                    {{ $doc->file_extension }}
                                                </span>
                                            @endif
                                            @if ($isReuploaded && $doc->updated_at)
                                                <span class="font-medium text-sky-700" title="{{ $doc->updated_at->translatedFormat('d M Y, H:i') }} WIB">
                                                    &bull; Diperbarui {{ $doc->updated_at->diffForHumans() }}
                                                </span>
                                            @endif
                                            @if ($doc->verified_at && $doc->verifiedBy)
                                                <span>&bull; Diverifikasi oleh <strong class="text-slate-700">{{ $doc->verifiedBy->name }}</strong> pada {{ $doc->verified_at->translatedFormat('d M Y, H:i') }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Tombol Streaming / Pratinjau Dokumen -->
                                    <div>
                                        <x-ui.button
                                            as="a"
                                            href="{{ route('admin.documents.stream', $doc) }}"
                                            target="_blank"
                                            variant="outline"
                                            size="sm"
                                            class="gap-1.5"
                                        >
                                            <x-ui.icon name="eye" class="h-3.5 w-3.5" />
                                            <span>Lihat Berkas</span>
                                        </x-ui.button>
                                    </div>
                                </div>

                                <!-- Kontrol Verifikasi Dokumen -->
                                <div class="rounded-lg border p-4 space-y-3 {{ $isReuploaded ? 'border-sky-200 bg-white/80' : 'border-slate-200 bg-slate-50/50' }}">
                                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
                                        <!-- Status Choice (Diterima / Ditolak) -->
                                        <div class="lg:col-span-3 space-y-1.5">
                                            <span class="block text-xs font-semibold text-slate-700">Keputusan Berkas:</span>
                                            <div class="flex items-center gap-3 pt-1">
                                                <label class="inline-flex min-h-11 sm:min-h-0 items-center gap-1.5 text-xs font-medium cursor-pointer text-emerald-800">
                                                    <input
                                                        type="radio"
                                                        name="documents[{{ $doc->id }}][status]"
                                                        value="sah"
                                                        {{ old("documents.{$doc->id}.status", $doc->status) === 'sah' ? 'checked' : '' }}
                                                        class="doc-status-radio text-emerald-600 focus:ring-emerald-500 h-4 w-4"
                                                        data-doc-id="{{ $doc->id }}"
                                                    />
                                                    <span>Diterima</span>
                                                </label>

                                                <label class="inline-flex min-h-11 sm:min-h-0 items-center gap-1.5 text-xs font-medium cursor-pointer text-rose-800">
                                                    <input
                                                        type="radio"
                                                        name="documents[{{ $doc->id }}][status]"
                                                        value="ditolak"
                                                        {{ old("documents.{$doc->id}.status", $doc->status) === 'ditolak' ? 'checked' : '' }}
                                                        class="doc-status-radio text-rose-600 focus:ring-rose-500 h-4 w-4"
                                                        data-doc-id="{{ $doc->id }}"
                                                    />
                                                    <span>Ditolak</span>
                                                </label>
                                            </div>
                                        </div>

                                        <!-- Input Keterangan -->
                                        <div class="lg:col-span-9 space-y-1">
                                            <x-ui.label for="keterangan-{{ $doc->id }}" class="text-xs font-semibold text-slate-700">
                                                Keterangan
                                                <span class="text-slate-600 font-normal text-xs">(Wajib diisi jika status Ditolak)</span>
                                            </x-ui.label>
                                            <input
                                                type="text"
                                                id="keterangan-{{ $doc->id }}"
                                                name="documents[{{ $doc->id }}][keterangan]"
                                                maxlength="1000"
                                                value="{{ old("documents.{$doc->id}.keterangan", $doc->keterangan) }}"
                                                placeholder="Contoh: Format scan blur, lampirkan stempel basah asli kampus..."
                                                class="w-full rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C] @error("documents.{$doc->id}.keterangan") border-rose-500 focus:border-rose-500 focus:ring-rose-500 @enderror"
                                            />
                                            @error("documents.{$doc->id}.keterangan")
                                                <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </x-ui.card-content>

                    {{-- Footer Bar: Simpan Verifikasi Massal --}}
                    <x-ui.card-footer class="border-t border-slate-200 bg-slate-50/50 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p class="text-xs text-slate-500">
                            Pilih keputusan untuk setiap berkas di atas, lalu simpan seluruh keputusan verifikasi sekaligus.
                        </p>
                        <x-ui.button type="submit" variant="default" size="default">
                            Simpan Verifikasi
                        </x-ui.button>
                    </x-ui.card-footer>
                </form>
            @endif
        </x-ui.card>

        <!-- Footer Aksi Terintegrasi (Layar 11 Mockup) -->
        <x-ui.card class="p-6 bg-white border border-slate-200/90 shadow-2xs">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                @if ($isVerificationLocked)
                    @php
                        $isApprovedStatus = $registration->status === 'disetujui';
                        $canJumpToPlacement = $isApprovedStatus && \Illuminate\Support\Facades\Route::has('admin.placements.index');
                        $footerDotClass = match (true) {
                            $isApprovedStatus || in_array($registration->status, ['penempatan', 'aktif', 'berlangsung', 'selesai'], true) => 'bg-emerald-600',
                            $registration->status === 'ditolak' => 'bg-rose-600',
                            default => 'bg-slate-400',
                        };
                    @endphp
                    <!-- Status Ringkas Pengajuan -->
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full {{ $footerDotClass }}"></span>
                            @if ($isApprovedStatus)
                                <span>Siap untuk Proses Penempatan</span>
                            @elseif ($registration->status === 'ditolak')
                                <span>Proses Verifikasi Berakhir</span>
                            @elseif ($registration->status === 'draft')
                                <span>Menunggu Pengajuan Pemohon</span>
                            @else
                                <span>Tahap Aktif: {{ $statusLabel }}</span>
                            @endif
                        </h3>
                        <p class="text-xs text-slate-600">
                            @if ($isApprovedStatus)
                                Berkas telah lengkap dan disetujui. Lanjutkan pengaturan penempatan melalui menu Penempatan.
                            @elseif ($registration->status === 'ditolak')
                                Gunakan tombol di samping untuk kembali meninjau antrean verifikasi lainnya.
                            @elseif ($registration->status === 'draft')
                                Aksi verifikasi baru tersedia setelah pemohon mengirimkan pengajuan resmi.
                            @else
                                Seluruh berkas telah tuntas diverifikasi; pengelolaan lanjutan berada di menu operasional terkait.
                            @endif
                        </p>
                    </div>

                    <!-- Tombol Navigasi -->
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.button as="a" href="{{ route('admin.verifications.index') }}" variant="{{ $canJumpToPlacement ? 'outline' : 'default' }}" size="default">
                            Kembali ke Daftar
                        </x-ui.button>
                        @if ($canJumpToPlacement)
                            <x-ui.button as="a" href="{{ route('admin.placements.index') }}" variant="default" size="default">
                                <span>Buka Menu Penempatan</span>
                                <x-ui.icon name="arrow-right" class="h-4 w-4" />
                            </x-ui.button>
                        @endif
                    </div>
                @else
                    <!-- Status Ringkas -->
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            @if ($canApprove)
                                <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                <span>Seluruh Berkas Diterima: Siap Disetujui Admin</span>
                            @elseif ($allSah && $requiresKrsSemester5 && ! $hasVerifiedKrsSemester5)
                                <span class="h-2 w-2 rounded-full bg-rose-600"></span>
                                <span>Syarat Khusus Magang Hukum Belum Lengkap (KRS Semester 5)</span>
                            @elseif ($hasRejected)
                                <span class="h-2 w-2 rounded-full bg-rose-600"></span>
                                <span>Terdapat Berkas Ditolak Yang Perlu Diperbaiki</span>
                            @else
                                <span class="h-2 w-2 rounded-full bg-amber-600"></span>
                                <span>Menunggu Pemeriksaan Lengkap</span>
                            @endif
                        </h3>
                        <p class="text-xs text-slate-600">
                            @if ($canApprove)
                                Semua {{ $totalDocs }} berkas telah berstatus Diterima. Admin dapat langsung menyetujui pengajuan ini sekarang.
                            @elseif ($allSah && $requiresKrsSemester5 && ! $hasVerifiedKrsSemester5)
                                Seluruh berkas terunggah sudah Diterima, namun Mahasiswa Magang Hukum wajib melengkapi dan memverifikasi (Diterima) berkas KRS Semester 5 sebelum pengajuan dapat disetujui.
                            @elseif ($hasRejected)
                                Terdapat {{ $rejectedCount }} berkas ditolak. Tekan &ldquo;Minta Perbaikan&rdquo; agar pemohon merevisi berkas terkait, atau tolak pengajuan.
                            @else
                                Terdapat {{ $pendingCount }} berkas belum diverifikasi. Harap telaah seluruh berkas terlebih dahulu sebelum menyetujui pengajuan.
                            @endif
                        </p>
                    </div>

                    <!-- Tombol Aksi Bersama Admin -->
                    <div class="flex flex-wrap items-center gap-3">
                        <!-- Tombol Tolak Pengajuan -->
                        <x-ui.button
                            type="button"
                            variant="outline"
                            size="default"
                            onclick="window.openDialog('dialog-reject-registration')"
                            class="border-rose-200 text-rose-700 hover:bg-rose-50 hover:text-rose-800 cursor-pointer"
                        >
                            <x-ui.icon name="x" class="h-4 w-4 mr-1.5" />
                            <span>Tolak Pengajuan</span>
                        </x-ui.button>

                        <!-- Form / Tombol Minta Perbaikan -->
                        <form id="form-request-revision" method="POST" action="{{ route('admin.verifications.request-revision', $registration) }}">
                            @csrf
                            <x-ui.button
                                type="button"
                                variant="outline"
                                size="default"
                                :disabled="! $hasRejected"
                                class="{{ ! $hasRejected ? 'opacity-50 cursor-not-allowed' : 'border-slate-200 text-slate-700 hover:bg-slate-100 cursor-pointer' }}"
                                onclick="confirmAction('#form-request-revision', {
                                    title: 'Minta Perbaikan Berkas',
                                    message: 'Apakah Anda yakin ingin meminta perbaikan berkas kepada pemohon? Status akan berubah menjadi Perlu Perbaikan.',
                                    confirmText: 'Minta Perbaikan',
                                    variant: 'warning'
                                })"
                            >
                                <x-ui.icon name="alert-triangle" class="h-4 w-4 mr-1.5" />
                                <span>Minta Perbaikan</span>
                            </x-ui.button>
                        </form>

                        <!-- Form / Tombol Setujui Pengajuan (Admin) -->
                        <form id="form-approve-registration" method="POST" action="{{ route('admin.verifications.approve', $registration) }}">
                            @csrf
                            <x-ui.button
                                type="button"
                                variant="default"
                                size="default"
                                :disabled="! $canApprove"
                                class="{{ ! $canApprove ? 'opacity-50 cursor-not-allowed' : 'shadow-xs px-6 cursor-pointer' }}"
                                onclick="confirmAction('#form-approve-registration', {
                                    title: 'Setujui Pengajuan',
                                    message: 'Setujui pengajuan permohonan ini oleh Admin? Seluruh berkas telah diterima dan status akan berubah menjadi Disetujui.',
                                    confirmText: 'Ya, Setujui Pengajuan',
                                    variant: 'primary'
                                })"
                            >
                                <x-ui.icon name="check" class="h-4 w-4 mr-1.5" />
                                <span>Setujui Pengajuan</span>
                            </x-ui.button>
                        </form>
                    </div>

                    <!-- Modal Konfirmasi Tolak Pengajuan oleh Admin -->
                    <x-ui.dialog
                        id="dialog-reject-registration"
                        title="Tolak Pengajuan: {{ $registration->registration_number }}"
                        description="Berikan alasan penolakan yang jelas kepada pemohon. Status pengajuan akan diubah menjadi Ditolak oleh Admin."
                    >
                        <form id="form-reject-registration" method="POST" action="{{ route('admin.verifications.reject', $registration) }}" class="space-y-4">
                            @csrf
                            <div class="space-y-1.5">
                                <x-ui.label for="reject_keterangan_admin" :required="true">Alasan Penolakan (Catatan Admin)</x-ui.label>
                                <textarea
                                    id="reject_keterangan_admin"
                                    name="keterangan_admin"
                                    rows="3"
                                    maxlength="2000"
                                    required
                                    placeholder="Tuliskan alasan penolakan pengajuan secara objektif..."
                                    class="w-full rounded-md border border-slate-200 bg-white py-2 px-3 text-sm focus:border-[#0F3E2C] focus:outline-none focus:ring-1 focus:ring-[#0F3E2C]"
                                >{{ old('keterangan_admin') }}</textarea>
                            </div>
                            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                                <x-ui.button type="button" variant="outline" size="sm" onclick="window.closeDialog('dialog-reject-registration')">
                                    Batal
                                </x-ui.button>
                                <x-ui.button type="submit" variant="destructive" size="sm">
                                    Konfirmasi Penolakan
                                </x-ui.button>
                            </div>
                        </form>
                    </x-ui.dialog>
                @endif
            </div>
        </x-ui.card>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const rejectNotes = document.getElementById('reject_keterangan_admin');
            if (rejectNotes) {
                const syncRejectNotesValidity = function () {
                    if (rejectNotes.value !== '' && rejectNotes.value.trim() === '') {
                        rejectNotes.setCustomValidity('Alasan penolakan tidak boleh hanya berisi spasi.');
                    } else {
                        rejectNotes.setCustomValidity('');
                    }
                };
                syncRejectNotesValidity();
                rejectNotes.addEventListener('input', syncRejectNotesValidity);
            }

            const form = document.getElementById('form-bulk-verify');
            if (!form) return;

            function syncKeteranganValidation(docId) {
                if (!docId) return;
                const input = document.getElementById('keterangan-' + docId);
                if (!input) return;

                const checkedRadio = form.querySelector('input[name="documents[' + docId + '][status]"]:checked');
                const isRejected = Boolean(checkedRadio && checkedRadio.value === 'ditolak');
                input.required = isRejected;

                if (isRejected && input.value !== '' && input.value.trim() === '') {
                    input.setCustomValidity('Keterangan penolakan wajib diisi dan tidak boleh hanya berisi spasi.');
                } else {
                    input.setCustomValidity('');
                }
            }

            const docIds = new Set();
            form.querySelectorAll('.doc-status-radio').forEach(function (radio) {
                if (radio.dataset.docId) {
                    docIds.add(radio.dataset.docId);
                }
                radio.addEventListener('change', function () {
                    syncKeteranganValidation(this.dataset.docId);
                });
            });

            docIds.forEach(function (docId) {
                syncKeteranganValidation(docId);
                const input = document.getElementById('keterangan-' + docId);
                if (input) {
                    input.addEventListener('input', function () {
                        syncKeteranganValidation(docId);
                    });
                }
            });

            form.addEventListener('submit', function () {
                docIds.forEach(syncKeteranganValidation);
            });
        });
    </script>
    @endpush
</x-admin-layout>

