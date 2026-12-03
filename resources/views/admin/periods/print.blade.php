@php
    $activeHistory = $history ?? null;
    $source = $activeHistory ?? $period;
    $regStart = $source->registration_start_at?->copy()->locale('id')->translatedFormat('d M Y H:i');
    $regEnd = $source->registration_end_at?->copy()->locale('id')->translatedFormat('d M Y H:i');

    if ($regStart && $regEnd) {
        $registrationSchedule = "{$regStart} s.d. {$regEnd}";
    } elseif ($regStart) {
        $registrationSchedule = "Mulai {$regStart}";
    } else {
        $registrationSchedule = $regEnd ? "s.d. {$regEnd}" : '-';
    }

    $internshipSchedule = $source->formattedInternshipSchedule('d M Y') ?? '-';
    $statusLabels = \App\Models\Registration::STATUS_LABELS;
    $printedDate = now()->copy()->locale('id')->translatedFormat('d F Y');
    $printedTimestamp = now()->copy()->locale('id')->translatedFormat('d M Y H:i');
    $totalCategoryRegistrations = collect($categoryStats)->sum('count');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Gelombang {{ $source->name }}{{ $activeHistory ? ' (Arsip ' . $activeHistory->label . ')' : '' }} - Kejaksaan Negeri Sleman</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 14mm;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: "Times New Roman", Times, serif;
        }

        body {
            background-color: #f3f4f6;
            color: #111827;
            padding: 24px;
            font-size: 10.5pt;
            line-height: 1.4;
        }

        .paper {
            background: #ffffff;
            max-width: 1140px;
            margin: 0 auto;
            padding: 32px 40px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
        }

        .no-print-bar {
            max-width: 1140px;
            margin: 0 auto 16px auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #ffffff;
            padding: 12px 20px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 14px;
        }

        .no-print-bar * {
            font-family: system-ui, -apple-system, sans-serif;
        }

        .btn {
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
        }

        .btn-primary {
            background-color: #0F3E2C;
            color: #ffffff;
        }

        .btn-outline {
            background-color: #ffffff;
            color: #374151;
            border: 1px solid #d1d5db;
        }

        /* Kop Surat Dinas Kejaksaan */
        .kop-container {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            text-align: center;
            margin-bottom: 8px;
        }

        .kop-logo {
            position: absolute;
            left: 0;
            top: 2px;
            width: 75px;
            height: 75px;
        }

        .kop-logo-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .kop-text h2 {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0;
            text-transform: uppercase;
        }

        .kop-text h3 {
            font-size: 13pt;
            font-weight: bold;
            margin: 2px 0;
            text-transform: uppercase;
        }

        .kop-text h1 {
            font-size: 16pt;
            font-weight: bold;
            margin: 2px 0;
            text-transform: uppercase;
        }

        .kop-text p {
            font-size: 9.5pt;
            margin: 2px 0 0 0;
        }

        .garis-kop {
            border-top: 3px solid #000;
            border-bottom: 1px solid #000;
            height: 4px;
            margin: 8px 0 16px 0;
        }

        /* Dokumen Title */
        .doc-title {
            text-align: center;
            margin-bottom: 16px;
        }

        .doc-title h3 {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .doc-title p {
            font-size: 10pt;
            font-style: italic;
        }

        /* Meta Gelombang */
        .meta-box {
            margin-bottom: 16px;
            font-size: 9.5pt;
            width: 100%;
            border-collapse: collapse;
        }

        .meta-box td {
            padding: 2px 6px;
            vertical-align: top;
        }

        /* Section Heading */
        .section-heading {
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }

        /* Summary Grid */
        .summary-grid {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 16px;
            margin-bottom: 18px;
            page-break-inside: avoid;
        }

        @media screen and (max-width: 768px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Table */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
            margin-bottom: 18px;
        }

        table.summary-table {
            margin-bottom: 0;
            font-size: 9pt;
        }

        table.data-table thead {
            display: table-header-group;
        }

        table.data-table tr {
            page-break-inside: avoid;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #333333;
            padding: 5px 7px;
            vertical-align: top;
        }

        table.data-table th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 8.2pt;
        }

        table.data-table tr.total-row td {
            background-color: #f9fafb;
            font-weight: bold;
        }

        .text-center {
            text-align: center;
        }

        .mono {
            font-family: "Courier New", Courier, monospace;
            font-size: 8.3pt;
        }

        .sub-text {
            display: block;
            font-size: 8pt;
            color: #4b5563;
            margin-top: 2px;
        }

        .muted-italic {
            color: #6b7280;
            font-style: italic;
        }

        /* Signature block */
        .signature-block {
            margin-top: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 24px;
            page-break-inside: avoid;
        }

        .print-footnote {
            font-size: 8.5pt;
            color: #4b5563;
            font-style: italic;
        }

        .signature-box {
            width: 320px;
            text-align: center;
            font-size: 10.5pt;
            margin-left: auto;
        }

        .signature-space {
            height: 70px;
        }

        @media print {
            body {
                background: none;
                padding: 0;
                font-size: 9.5pt;
            }

            .paper {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            .no-print-bar,
            .print\:hidden {
                display: none !important;
            }

            table.data-table th,
            table.data-table tr.total-row td {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            table.data-table th {
                background-color: #f0f0f0 !important;
            }
        }
    </style>
</head>
<body>
    <!-- Top Action Bar for Screen view -->
    <div class="no-print-bar print:hidden">
        <div>
            <strong>Pratinjau Dokumen Cetak Resmi</strong>: Rekapitulasi Gelombang (Kertas A4 Landscape)
        </div>
        <div style="display: flex; gap: 8px;">
            <button
                type="button"
                onclick="window.close(); setTimeout(function () { if (!window.closed) { window.location.href = '{{ route('admin.periods.index') }}'; } }, 150);"
                class="btn btn-outline"
            >
                Tutup
            </button>
            <button type="button" onclick="window.print()" class="btn btn-primary">
                Cetak / Simpan PDF (Ctrl + P)
            </button>
        </div>
    </div>

    <!-- Official Paper Content -->
    <div class="paper">
        <!-- Kop Surat Resmi Kejaksaan -->
        <div class="kop-container">
            <div class="kop-logo">
                <img src="{{ asset('assets/logo.png') }}" alt="Logo Kejaksaan Negeri Sleman" class="kop-logo-img">
            </div>
            <div class="kop-text">
                <h2>Kejaksaan Republik Indonesia</h2>
                <h3>Kejaksaan Tinggi Daerah Istimewa Yogyakarta</h3>
                <h1>Kejaksaan Negeri Sleman</h1>
                <p>Jl. Parasamya No. 6, Beran, Tridadi, Kec. Sleman, Kabupaten Sleman, D.I. Yogyakarta 55511</p>
                <p>Telepon: (0274) 868-456 | Situs Web: kejari-sleman.kejaksaan.go.id</p>
            </div>
        </div>

        <div class="garis-kop"></div>

        <!-- Judul Dokumen -->
        <div class="doc-title">
            <h3>Rekapitulasi Data Pendaftar &amp; Kuota Gelombang</h3>
            <p>
                {{ $source->name }}
                @if ($activeHistory)
                    &bull; Arsip ({{ $activeHistory->label }})
                @endif
                &bull; Nomor: B- /M.4.14/Cp.2/{{ now()->format('m/Y') }}
            </p>
        </div>

        <!-- Informasi Gelombang -->
        <table class="meta-box">
            <tr>
                <td style="width: 150px; font-weight: bold;">Nama Gelombang</td>
                <td style="width: 10px;">:</td>
                <td colspan="4">
                    <strong>{{ $source->name }}</strong>
                    @if ($activeHistory)
                        <span style="margin-left: 8px; font-size: 9pt; color: #374151;">[Arsip Siklus: {{ $activeHistory->label }}]</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Jadwal Pendaftaran</td>
                <td>:</td>
                <td>{{ $registrationSchedule }}</td>
                <td style="width: 175px; font-weight: bold;">Jadwal Pelaksanaan Magang</td>
                <td style="width: 10px;">:</td>
                <td>{{ $internshipSchedule }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Total Pendaftar Masuk</td>
                <td>:</td>
                <td><strong>{{ $registrations->count() }} Berkas</strong></td>
                <td style="font-weight: bold;">Tanggal Cetak</td>
                <td>:</td>
                <td>{{ $printedDate }}</td>
            </tr>
        </table>

        <!-- Ringkasan Alokasi Kuota Dual-Pool & Statistik Kategori -->
        <div class="summary-grid">
            <div>
                <div class="section-heading">Ringkasan Alokasi Kuota Dual-Pool</div>
                <table class="data-table summary-table">
                    <thead>
                        <tr>
                            <th style="text-align: left;">Pool Kuota</th>
                            <th style="width: 75px;">Kapasitas</th>
                            <th style="width: 65px;">Terisi</th>
                            <th style="width: 65px;">Sisa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Magang Hukum</strong></td>
                            <td class="text-center">{{ $quotaSummary['hukum']['capacity'] }}</td>
                            <td class="text-center">{{ $quotaSummary['hukum']['filled'] }}</td>
                            <td class="text-center">{{ $quotaSummary['hukum']['remaining'] }}</td>
                        </tr>
                        <tr>
                            <td><strong>Magang/PKL Non-Hukum &amp; SMA/SMK</strong></td>
                            <td class="text-center">{{ $quotaSummary['non_hukum']['capacity'] }}</td>
                            <td class="text-center">{{ $quotaSummary['non_hukum']['filled'] }}</td>
                            <td class="text-center">{{ $quotaSummary['non_hukum']['remaining'] }}</td>
                        </tr>
                        <tr class="total-row">
                            <td>Total Alokasi Kuota</td>
                            <td class="text-center">{{ $quotaSummary['total_capacity'] }}</td>
                            <td class="text-center">{{ $quotaSummary['total_filled'] }}</td>
                            <td class="text-center">{{ $quotaSummary['total_remaining'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <div class="section-heading">Ringkasan Pendaftar per Kategori Pengajuan</div>
                <table class="data-table summary-table">
                    <thead>
                        <tr>
                            <th style="text-align: left;">Kategori Pengajuan</th>
                            <th style="width: 110px;">Jumlah Pendaftar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categoryStats as $stat)
                            <tr>
                                <td>{{ $stat['name'] }}</td>
                                <td class="text-center">{{ $stat['count'] }} berkas</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center muted-italic">Belum ada data kategori pengajuan.</td>
                            </tr>
                        @endforelse
                        <tr class="total-row">
                            <td>Total Pendaftar</td>
                            <td class="text-center">{{ $totalCategoryRegistrations }} berkas</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Daftar Pendaftar Gelombang -->
        <div class="section-heading">Daftar Pendaftar Gelombang</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 95px;">No. Registrasi</th>
                    <th>Nama Pemohon</th>
                    <th style="width: 120px;">NIM / NISN</th>
                    <th>Asal Institusi &amp; Prodi</th>
                    <th style="width: 105px;">Kategori</th>
                    <th style="width: 55px;">Jumlah Peserta</th>
                    <th style="width: 82px;">Status</th>
                    <th>Bidang &amp; Jaksa Pembimbing</th>
                    <th style="width: 90px;">Tanggal Diajukan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registrations as $item)
                    @php
                        $profile = $item->applicantProfile;
                        $practiceDetail = $item->practiceDetail;
                        $nimNisn = filled($profile?->nim_nisn) && $profile->nim_nisn !== '-' ? $profile->nim_nisn : null;
                        $institution = filled($profile?->institution_name)
                            ? $profile->institution_name
                            : (filled($practiceDetail?->asal_instansi) ? $practiceDetail->asal_instansi : '-');
                        $studyProgram = filled($profile?->study_program)
                            ? $profile->study_program
                            : (filled($practiceDetail?->study_program) ? $practiceDetail->study_program : null);
                        $participantCount = max(1, (int) ($practiceDetail?->jumlah_peserta ?? 1));
                        $statusLabel = $statusLabels[$item->status] ?? $item->statusLabel();
                        $activeRot = $item->activeRotation
                            ?? $item->rotations
                                ->sort(fn ($a, $b): int => [$b->rotation_round, $b->id] <=> [$a->rotation_round, $a->id])
                                ->first();
                        $jaksaMentor = $activeRot?->jaksa;
                        $departmentLabel = $activeRot
                            ? ($activeRot->departmentLabel() ?? ($activeRot->department ?: null))
                            : null;
                        $submittedDate = $item->submitted_at
                            ? $item->submitted_at->copy()->locale('id')->translatedFormat('d M Y H:i')
                            : ($item->created_at ? $item->created_at->copy()->locale('id')->translatedFormat('d M Y H:i') : '-');
                    @endphp
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="mono">{{ $item->registration_number ?? '-' }}</td>
                        <td><strong>{{ $item->user?->name ?? '-' }}</strong></td>
                        <td class="mono">
                            @if ($nimNisn)
                                <div>NIM/NISN: {{ $nimNisn }}</div>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <div>{{ $institution }}</div>
                            @if ($studyProgram)
                                <span class="sub-text">{{ $studyProgram }}</span>
                            @endif
                        </td>
                        <td>{{ $item->category?->name ?? '-' }}</td>
                        <td class="text-center">{{ $participantCount }}</td>
                        <td class="text-center" style="font-size: 8pt; font-weight: bold; text-transform: uppercase;">
                            {{ $statusLabel }}
                        </td>
                        <td>
                            @if ($jaksaMentor)
                                <div>{{ $jaksaMentor->name }}</div>
                                <span class="sub-text">({{ $departmentLabel ?? $jaksaMentor->department_label }})</span>
                            @elseif ($activeRot && filled($activeRot->department))
                                <div>Tanpa Jaksa Pembimbing</div>
                                <span class="sub-text">({{ $departmentLabel }})</span>
                            @else
                                <span class="muted-italic">Belum Ditetapkan</span>
                            @endif
                        </td>
                        <td class="text-center" style="font-size: 8.2pt;">{{ $submittedDate }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 20px; font-style: italic; color: #4b5563;">
                            Belum ada pendaftar pada gelombang ini
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Signature Block -->
        <div class="signature-block">
            <div class="print-footnote">
                Dicetak pada {{ $printedTimestamp }} WIB | SIMAGANG Kejaksaan Negeri Sleman
            </div>
            <div class="signature-box">
                <p>Sleman, {{ $printedDate }}</p>
                <p><strong>An. KEPALA KEJAKSAAN NEGERI SLEMAN</strong></p>
                <p>Kepala Sub Bagian Pembinaan</p>
                <div class="signature-space"></div>
                <p><strong><u>SARASWATI DEWI, S.H., M.H.</u></strong></p>
                <p>Jaksa Madya / NIP. 19780512 200312 2 001</p>
            </div>
        </div>
    </div>
</body>
</html>