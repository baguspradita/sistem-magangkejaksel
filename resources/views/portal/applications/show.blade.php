<x-portal-layout title="Detail Pengajuan">
    @php
        $variant = match ($registration->status) {
            'disetujui', 'berlangsung', 'selesai' => 'success',
            'ditolak' => 'destructive',
            'perlu_perbaikan' => 'warning',
            default => 'info',
        };
        $statusLabel = $registration->statusLabel();
        $statusColor = match ($registration->status) {
            'disetujui', 'berlangsung', 'selesai' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
            'ditolak' => 'bg-rose-50 border-rose-200 text-rose-900',
            'perlu_perbaikan' => 'bg-amber-50 border-amber-200 text-amber-900',
            default => 'bg-sky-50 border-sky-200 text-sky-900',
        };
    @endphp

    {{-- Header --}}
    <section class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('portal.applications.index') }}" class="inline-flex min-h-11 sm:min-h-9 shrink-0 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 transition-colors">
                <x-ui.icon name="chevron-left" class="h-3.5 w-3.5" />
                Riwayat
            </a>
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-slate-950">{{ $registration->category?->name ?? 'Detail Pengajuan' }}</h1>
                <p class="mt-0.5 text-xs text-slate-600">
                    <span class="font-medium text-slate-700">{{ $registration->registration_number }}</span>
                    <span aria-hidden="true"> · </span>
                    {{ $registration->submitted_at?->copy()->locale('id')->translatedFormat('d F Y') ?? '-' }}
                </p>
            </div>
        </div>
        @if ($registration->status === 'perlu_perbaikan')
            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-amber-300 bg-amber-100 px-3 py-1.5 text-xs font-bold text-amber-900">
                <x-ui.icon name="alert-triangle" class="h-3.5 w-3.5 shrink-0 text-amber-700" />
                Perlu Perbaikan (Unggah Ulang Berkas)
            </span>
        @else
            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold {{ $statusColor }}">
                {{ $statusLabel }}
            </span>
        @endif
    </section>

    @if ($registration->status === 'perlu_perbaikan')
        <div class="mb-6 rounded-lg border-2 border-amber-300 bg-amber-50 p-4 text-amber-950 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="rounded-full bg-amber-100 p-2 text-amber-800 shrink-0">
                    <x-ui.icon name="alert-triangle" class="h-6 w-6" />
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-bold text-amber-900">Perhatian: Berkas Pengajuan Memerlukan Perbaikan</h2>
                    <p class="mt-1 text-xs text-amber-800">
                        Admin verifikator telah mengembalikan berkas pengajuan ini. Silakan periksa dokumen berstatus <strong>Ditolak</strong> pada daftar di bawah ini, baca catatan perbaikan, lalu unggah berkas yang baru agar pengajuan dapat diverifikasi kembali.
                    </p>
                    @if ($registration->keterangan_admin)
                        <div class="mt-3 rounded-md border border-amber-200 bg-white p-3 text-xs text-slate-800">
                            <p class="font-bold text-amber-950 mb-1">Catatan Admin:</p>
                            <p class="whitespace-pre-line text-slate-700">{{ $registration->keterangan_admin }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Timeline pengajuan (dipindah ke atas) --}}
    <section class="mb-6" aria-labelledby="timeline-heading">
        <x-ui.card>
            <div class="p-5">
                <h2 id="timeline-heading" class="mb-4 font-semibold text-slate-900">Timeline pengajuan</h2>
                <div class="space-y-4">
                    {{-- Status: Pengajuan Dikirim --}}
                    <div class="flex items-start gap-3.5">
                        <div class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[#0F3E2C]">
                            <x-ui.icon name="check" class="h-3 w-3" strokeWidth="3" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">Pengajuan dikirim</p>
                            <p class="mt-0.5 text-xs text-slate-600">{{ $registration->submitted_at?->copy()->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}</p>
                        </div>
                    </div>

                    {{-- Status selanjutnya dari riwayat notifikasi --}}
                    @foreach ($registration->statusNotifications as $notification)
                        <div class="flex items-start gap-3.5 border-t border-slate-100 pt-3">
                            <div class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">
                                <span class="h-2 w-2 rounded-full bg-slate-500" aria-hidden="true"></span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-900">{{ $notification->title }}</p>
                                <p class="mt-0.5 whitespace-pre-line text-sm text-slate-600">{{ $notification->message }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $notification->created_at?->copy()->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-ui.card>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <div class="p-5">
                <h2 class="mb-4 font-semibold text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="file-text" class="h-4 w-4 text-[#0F3E2C]" />
                    Informasi Pengajuan
                </h2>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                        <dt class="text-xs font-medium text-slate-600">Jenis layanan</dt>
                        <dd class="min-w-0 break-words font-semibold text-slate-900">{{ $registration->category?->name ?? '-' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                        <dt class="text-xs font-medium text-slate-600">Periode</dt>
                        <dd class="min-w-0 break-words text-slate-800">@if ($registration->period){{ $registration->period->name }}@else<span class="sr-only">Sepanjang Tahun (Tanpa Batasan Periode)</span><span aria-hidden="true">Sepanjang Tahun</span>@endif</dd>
                    </div>
                    @if ($registration->period || $registration->isPractice())
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                            <dt class="text-xs font-medium text-slate-600">Jadwal pelaksanaan program</dt>
                            <dd class="min-w-0 break-words text-slate-800">{{ $registration->period?->formattedInternshipSchedule('d F Y') ?? 'Jadwal pelaksanaan belum ditentukan' }}</dd>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                        <dt class="text-xs font-medium text-slate-600">Tanggal pengajuan</dt>
                        <dd class="min-w-0 break-words text-slate-800">{{ $registration->submitted_at?->copy()->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}</dd>
                    </div>
                    @if ($registration->practiceDetail)
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                            <dt class="text-xs font-medium text-slate-600">Program studi / jurusan</dt>
                            <dd class="min-w-0 break-words text-slate-800">{{ $registration->practiceDetail->study_program ?? $registration->practiceDetail->studyProgram?->name ?? '-' }}</dd>
                        </div>
                        @if ($registration->practiceDetail->faculty)
                            <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                                <dt class="text-xs font-medium text-slate-600">Fakultas</dt>
                                <dd class="min-w-0 break-words text-slate-800">{{ $registration->practiceDetail->faculty }}</dd>
                            </div>
                        @endif
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                            <dt class="text-xs font-medium text-slate-600">Jenis program</dt>
                            <dd class="min-w-0 break-words text-slate-800">{{ $registration->practiceDetail->jenis_program }}</dd>
                        </div>
                        @if ($registration->practiceDetail->semester)
                            <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                                <dt class="text-xs font-medium text-slate-600">Semester</dt>
                                <dd class="min-w-0 break-words text-slate-800">Semester {{ $registration->practiceDetail->semester }}</dd>
                            </div>
                        @endif
                        @if ($registration->practiceDetail->tujuan)
                            <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                                <dt class="text-xs font-medium text-slate-600">Tujuan Magang / PKL</dt>
                                <dd class="min-w-0 break-words whitespace-pre-line leading-relaxed text-slate-800">{{ $registration->practiceDetail->tujuan }}</dd>
                            </div>
                        @endif
                    @elseif ($registration->activityDetail)
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                            <dt class="text-xs font-medium text-slate-600">Judul Kegiatan</dt>
                            <dd class="min-w-0 break-words font-medium text-slate-900">{{ $registration->activityDetail->judul_kegiatan }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                            <dt class="text-xs font-medium text-slate-600">Deskripsi Kegiatan</dt>
                            <dd class="min-w-0 break-words whitespace-pre-line leading-relaxed text-slate-800">{{ $registration->activityDetail->deskripsi_kegiatan }}</dd>
                        </div>
                        @if ($registration->activityDetail->tanggal_mulai && $registration->activityDetail->tanggal_selesai)
                            <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                                <dt class="text-xs font-medium text-slate-600">Tanggal mulai</dt>
                                <dd class="min-w-0 break-words text-slate-800">{{ $registration->activityDetail->tanggal_mulai->copy()->locale('id')->translatedFormat('d F Y') }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                                <dt class="text-xs font-medium text-slate-600">Tanggal selesai</dt>
                                <dd class="min-w-0 break-words text-slate-800">{{ $registration->activityDetail->tanggal_selesai->copy()->locale('id')->translatedFormat('d F Y') }}</dd>
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                                <dt class="text-xs font-medium text-slate-600">Tanggal Pelaksanaan</dt>
                                <dd class="min-w-0 break-words text-slate-800">{{ $registration->activityDetail->tanggal_pelaksanaan?->copy()->locale('id')->translatedFormat('d F Y') ?? '-' }}</dd>
                            </div>
                        @endif
                    @endif
                    @if ($registration->motivation)
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                            <dt class="text-xs font-medium text-slate-600">Keterangan Tambahan</dt>
                            <dd class="min-w-0 break-words whitespace-pre-line leading-relaxed text-slate-800">{{ $registration->motivation }}</dd>
                        </div>
                    @endif
                    @if ($registration->research_abstract)
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[170px_1fr] sm:gap-4">
                            <dt class="text-xs font-medium text-slate-600">Abstrak Penelitian</dt>
                            <dd class="min-w-0 break-words whitespace-pre-line leading-relaxed text-slate-800">{{ $registration->research_abstract }}</dd>
                        </div>
                    @endif
                </dl>
                @if ($registration->keterangan_admin)
                    <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 p-3.5">
                        <p class="text-xs font-semibold text-amber-900">Catatan Admin</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-amber-900 leading-relaxed">{{ $registration->keterangan_admin }}</p>
                    </div>
                @endif
                @if ($registration->activeRotation)
                    <div class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 p-3.5">
                        <p class="text-xs font-semibold text-emerald-900 mb-1">Penugasan</p>
                        @if ($registration->activeRotation->jaksa)
                            <p class="text-sm font-medium text-emerald-900">{{ $registration->activeRotation->jaksa->name }}</p>
                            <p class="mt-0.5 text-xs text-emerald-800">{{ $registration->activeRotation->departmentLabel() ?? $registration->activeRotation->jaksa->department_label }}</p>
                        @elseif ($registration->activeRotation->department)
                            <p class="text-sm font-semibold text-emerald-900">{{ $registration->activeRotation->departmentLabel() }}</p>
                            <p class="mt-0.5 text-xs text-emerald-800">Penempatan Bidang Kerja · Non-Hukum &amp; SMA/SMK</p>
                        @else
                            <p class="text-sm text-emerald-800">Penempatan belum ditentukan</p>
                        @endif
                    </div>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card id="dokumen-persyaratan">
            <div class="p-5 space-y-4">
                <h2 class="mb-4 font-semibold text-slate-900 flex items-center gap-2">
                    <x-ui.icon name="folder" class="h-4 w-4 text-[#0F3E2C]" />
                    Dokumen Persyaratan Terunggah
                </h2>
                @if (session('reuploaded_document_name'))
                    <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-3.5 text-xs text-emerald-900">
                        <p class="font-bold text-emerald-950">Berkas perbaikan berhasil diunggah!</p>
                        <p class="mt-0.5">File terbaru: <strong>{{ session('reuploaded_document_name') }}</strong>. Saat ini berstatus menunggu verifikasi ulang oleh admin.</p>
                    </div>
                @endif
                @php
                    $hasRejectedDocs = $registration->documents->contains('status', 'ditolak');
                @endphp
                @forelse ($registration->documents as $document)
                    @php
                        $documentTypeName = $document->documentType?->name ?? 'Dokumen';
                        $canReplacePendingRevision = $registration->status === 'perlu_perbaikan'
                            && ! $hasRejectedDocs
                            && $document->status === 'pending'
                            && ! $document->isReuploaded();
                        $canReplace = ($document->status === 'ditolak' && in_array($registration->status, ['perlu_perbaikan', 'diajukan'], true))
                            || $canReplacePendingRevision;
                        $replaceAccept = $document->documentType?->acceptAttribute() ?? '';
                        $replaceExtensions = $document->documentType?->formattedAllowedExtensions() ?? '';
                    @endphp
                    @if ($document->status === 'ditolak' || $canReplacePendingRevision)
                        <div class="rounded-lg border {{ $document->status === 'ditolak' ? 'border-rose-300 bg-rose-50/70' : 'border-amber-300 bg-amber-50/70' }} p-4 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0 flex-1 overflow-hidden">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-bold text-slate-900">{{ $documentTypeName }}</p>
                                        @if ($document->status === 'ditolak')
                                            <span class="rounded bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-800 border border-rose-300">Ditolak</span>
                                        @else
                                            <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-900 border border-amber-300">Perlu Perbaikan</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 truncate text-xs text-slate-600" title="{{ $document->original_name }}">Berkas saat ini: {{ $document->original_name }}</p>
                                </div>
                                <a
                                    href="{{ route('portal.applications.documents.download', [$registration, $document]) }}"
                                    aria-label="Unduh berkas lama {{ $documentTypeName }}"
                                    class="inline-flex min-h-11 sm:min-h-8 shrink-0 items-center rounded text-xs font-semibold text-slate-700 hover:text-slate-950 underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1"
                                >
                                    Unduh berkas lama
                                </a>
                            </div>

                            @if ($document->keterangan)
                                <div class="rounded bg-white/90 p-2.5 border border-rose-200 text-xs text-rose-900">
                                    <strong class="font-semibold">Alasan penolakan / Catatan perbaikan:</strong>
                                    <p class="mt-0.5 whitespace-pre-line text-rose-800">{{ $document->keterangan }}</p>
                                </div>
                            @endif

                            @if ($canReplace)
                                <div class="space-y-2 pt-1">
                                    <form method="POST" action="{{ route('portal.applications.documents.replace', [$registration, $document]) }}" enctype="multipart/form-data" data-replace-upload-form="{{ $document->id }}">
                                        @csrf
                                        <p class="text-xs font-semibold text-slate-700 mb-1.5">Pilih berkas pengganti:</p>
                                        <label id="replace-box-{{ $document->id }}" for="replace-document-{{ $document->id }}" class="flex min-h-11 sm:min-h-9 w-full min-w-0 cursor-pointer items-center gap-2 overflow-hidden rounded-md border border-slate-300 bg-slate-100 px-3 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-200 focus-within:ring-2 focus-within:ring-[#0F3E2C] focus-within:ring-offset-1">
                                            <x-ui.icon name="file" class="h-4 w-4 shrink-0 text-slate-600" />
                                            <span id="replace-label-{{ $document->id }}" class="min-w-0 flex-1 truncate text-slate-600 italic">Belum ada berkas dipilih</span>
                                            <input id="replace-document-{{ $document->id }}" name="document" type="file" required @if ($replaceAccept !== '') accept="{{ $replaceAccept }}" @endif class="sr-only"
                                                data-max-kb="{{ $document->documentType?->max_size_kb ?? 0 }}"
                                                data-allowed-extensions="{{ implode(',', $document->documentType?->normalizedAllowedExtensions() ?? []) }}"
                                                data-file-label-target="#replace-label-{{ $document->id }}"
                                                data-file-error-target="#replace-error-{{ $document->id }}"
                                                data-replace-input="{{ $document->id }}">
                                        </label>

                                        {{-- Progress Upload Bar --}}
                                        <div id="replace-progress-box-{{ $document->id }}" class="mt-2 hidden rounded-md border border-emerald-200 bg-white p-3 space-y-2">
                                            <div class="flex items-center justify-between gap-2 text-xs">
                                                <div class="flex items-center gap-2 min-w-0 flex-1 overflow-hidden">
                                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded bg-emerald-100 text-emerald-700">
                                                        <x-ui.icon name="file-text" class="h-3.5 w-3.5" />
                                                    </span>
                                                    <div class="min-w-0 flex-1 overflow-hidden">
                                                        <p id="replace-file-name-{{ $document->id }}" class="truncate font-semibold text-slate-900"></p>
                                                    </div>
                                                </div>
                                                <span id="replace-progress-percent-{{ $document->id }}" class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">0%</span>
                                            </div>
                                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                                <div id="replace-progress-bar-{{ $document->id }}" class="h-full rounded-full bg-emerald-600 transition-all duration-200" style="width: 0%"></div>
                                            </div>
                                            <p id="replace-progress-status-{{ $document->id }}" class="text-xs text-emerald-800 font-medium">Sedang mengunggah berkas perbaikan...</p>
                                        </div>

                                        <p id="replace-error-{{ $document->id }}" data-file-error role="alert" class="mt-1 hidden text-xs text-rose-700"></p>
                                        @if ($document->documentType)
                                            <p class="mt-1 text-xs text-slate-600">Maksimal {{ $document->documentType->formattedMaxSize() }}@if ($replaceExtensions !== '') · {{ $replaceExtensions }}@endif</p>
                                        @endif
                                        @error('document')
                                            <p class="text-xs text-rose-700">{{ $message }}</p>
                                        @enderror
                                        <x-ui.button type="submit" id="replace-submit-{{ $document->id }}" size="sm" class="mt-2 w-full sm:min-h-9 text-xs font-semibold">
                                            <span>Unggah Berkas Perbaikan</span>
                                        </x-ui.button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @else
                        @php
                            $isReuploaded = ($document->status === 'pending'
                                && $document->updated_at
                                && $document->created_at
                                && $document->updated_at->gt($document->created_at))
                                || (int) session('reuploaded_document_id') === (int) $document->id;
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 {{ $isReuploaded ? 'rounded-lg border border-emerald-300 bg-emerald-50/70 p-4' : 'border-b border-slate-100 pb-3 last:border-0 last:pb-0' }}">
                            <div class="min-w-0 flex-1 overflow-hidden">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $documentTypeName }}</p>
                                    @if ($isReuploaded)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 border border-emerald-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                            Perbaikan Berhasil Diunggah
                                        </span>
                                    @elseif ($document->status === 'sah')
                                        <span class="rounded bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 border border-emerald-200">{{ $document->statusLabel() }}</span>
                                    @else
                                        <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 border border-slate-200">{{ $document->statusLabel() }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 break-words text-xs text-slate-600"><span class="font-medium text-slate-600">{{ $isReuploaded ? 'Berkas terbaru:' : 'Nama berkas:' }}</span> {{ $document->original_name }} · @if ($isReuploaded)<span class="font-semibold text-emerald-800">Menunggu verifikasi ulang oleh admin</span>@else{{ $document->statusLabel() }}@endif</p>
                                @if ($document->keterangan)
                                    <p class="mt-1 whitespace-pre-line text-xs text-slate-600">{{ $document->keterangan }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <a
                                    href="{{ route('portal.applications.documents.download', [$registration, $document]) }}"
                                    aria-label="Unduh {{ $documentTypeName }}"
                                    class="inline-flex min-h-11 sm:min-h-9 items-center rounded text-sm font-semibold text-[#0F3E2C] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-1"
                                >
                                    Unduh
                                </a>
                            </div>
                        </div>
                    @endif
                @empty
                    <p class="text-sm text-slate-600">Tidak ada dokumen terunggah.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>

    @if ($registration->status === 'perlu_perbaikan' || $registration->documents->contains(fn ($doc) => $doc->status === 'ditolak' && in_array($registration->status, ['perlu_perbaikan', 'diajukan'], true)))
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-replace-input]').forEach((input) => {
                const docId = input.dataset.replaceInput;
                const label = document.getElementById(`replace-label-${docId}`);
                const progressBox = document.getElementById(`replace-progress-box-${docId}`);
                const errorEl = document.getElementById(`replace-error-${docId}`);

                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];

                    if (!file) {
                        if (label) {
                            label.textContent = 'Belum ada berkas dipilih';
                            label.classList.add('italic', 'text-slate-600');
                            label.classList.remove('text-slate-500', 'text-slate-900');
                        }
                        if (progressBox) progressBox.classList.add('hidden');
                        return;
                    }

                    if (errorEl) {
                        errorEl.textContent = '';
                        errorEl.classList.add('hidden');
                    }

                    if (label) {
                        label.textContent = file.name;
                        label.classList.remove('italic', 'text-slate-500', 'text-slate-600');
                        label.classList.add('text-slate-900');
                    }
                    if (progressBox) progressBox.classList.add('hidden');
                });
            });

            document.querySelectorAll('[data-replace-upload-form]').forEach((form) => {
                const docId = form.dataset.replaceUploadForm;
                const input = document.getElementById(`replace-document-${docId}`);
                const submitBtn = document.getElementById(`replace-submit-${docId}`);
                const progressBox = document.getElementById(`replace-progress-box-${docId}`);
                const fileNameEl = document.getElementById(`replace-file-name-${docId}`);
                const percentEl = document.getElementById(`replace-progress-percent-${docId}`);
                const barEl = document.getElementById(`replace-progress-bar-${docId}`);
                const statusEl = document.getElementById(`replace-progress-status-${docId}`);
                const errorEl = document.getElementById(`replace-error-${docId}`);

                const restoreSubmitButton = () => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<span>Unggah Berkas Perbaikan</span>';
                    }
                };

                const resetUploadProgress = () => {
                    if (progressBox) progressBox.classList.add('hidden');
                    if (barEl) barEl.style.width = '0%';
                    if (percentEl) percentEl.textContent = '0%';
                    if (statusEl) statusEl.textContent = 'Sedang mengunggah berkas perbaikan...';
                };

                form.addEventListener('submit', (e) => {
                    const file = input?.files && input.files[0];
                    if (!file) {
                        e.preventDefault();
                        if (errorEl) {
                            errorEl.textContent = 'Silakan pilih berkas pengganti terlebih dahulu.';
                            errorEl.classList.remove('hidden');
                        }
                        return;
                    }

                    e.preventDefault();
                    if (errorEl) {
                        errorEl.textContent = '';
                        errorEl.classList.add('hidden');
                    }
                    if (fileNameEl) fileNameEl.textContent = file.name;
                    if (progressBox) progressBox.classList.remove('hidden');
                    if (barEl) barEl.style.width = '5%';
                    if (percentEl) percentEl.textContent = '0%';
                    if (statusEl) statusEl.textContent = 'Sedang mengunggah berkas perbaikan...';
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span><span>Mengunggah...</span>';
                    }

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', form.action, true);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                    xhr.upload.onprogress = (event) => {
                        if (event.lengthComputable && barEl && percentEl) {
                            const pct = Math.min(99, Math.round((event.loaded / event.total) * 100));
                            barEl.style.width = `${pct}%`;
                            percentEl.textContent = `${pct}%`;
                        }
                    };

                    xhr.onload = () => {
                        let data = {};
                        try {
                            data = JSON.parse(xhr.responseText || '{}');
                        } catch (_) {}

                        if (xhr.status >= 200 && xhr.status < 300) {
                            if (barEl) barEl.style.width = '100%';
                            if (percentEl) percentEl.textContent = '100%';
                            if (statusEl) statusEl.textContent = 'Upload selesai! Memuat status terbaru...';
                            window.location.href = data.redirect || window.location.href;
                            return;
                        }

                        restoreSubmitButton();
                        resetUploadProgress();
                        const msg = data?.errors?.document?.[0] || data?.message || 'Gagal mengunggah berkas. Pastikan format dan ukuran berkas sesuai.';
                        if (errorEl) {
                            errorEl.textContent = msg;
                            errorEl.classList.remove('hidden');
                        }
                    };

                    xhr.onerror = () => {
                        restoreSubmitButton();
                        resetUploadProgress();
                        if (errorEl) {
                            errorEl.textContent = 'Koneksi terputus saat mengunggah berkas. Silakan coba lagi.';
                            errorEl.classList.remove('hidden');
                        }
                    };

                    xhr.send(new FormData(form));
                });
            });
        });
    </script>
    @endif

</x-portal-layout>
