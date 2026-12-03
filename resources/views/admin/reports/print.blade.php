<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekapitulasi Magang - Kejaksaan Negeri Sleman</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">
    <style>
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
            font-size: 11pt;
            line-height: 1.4;
        }

        .paper {
            background: #ffffff;
            max-width: 1020px;
            margin: 0 auto;
            padding: 36px 48px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
        }

        .no-print-bar {
            max-width: 1020px;
            margin: 0 auto 16px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
            padding: 12px 20px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 14px;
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
            margin-bottom: 20px;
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

        /* Meta filter */
        .meta-box {
            margin-bottom: 16px;
            font-size: 10pt;
            width: 100%;
        }

        .meta-box td {
            padding: 2px 6px;
            vertical-align: top;
        }

        /* Table */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-bottom: 24px;
        }

        table.data-table th, table.data-table td {
            border: 1px solid #333333;
            padding: 6px 8px;
            vertical-align: top;
        }

        table.data-table th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 9pt;
        }

        /* Signature block */
        .signature-block {
            margin-top: 28px;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }

        .signature-box {
            width: 320px;
            text-align: center;
            font-size: 11pt;
        }

        .signature-space {
            height: 75px;
        }

        @media print {
            body {
                background: none;
                padding: 0;
            }

            .paper {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            .no-print-bar {
                display: none !important;
            }

            table.data-table th {
                background-color: #f0f0f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <!-- Top Action Bar for Screen view -->
    <div class="no-print-bar">
        <div>
            <strong>Pratinjau Dokumen Cetak Resmi</strong>: Siap di-ekspor atau dicetak ke PDF (Kertas A4 / Folio)
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline">
                Kembali ke Menu Laporan
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                Cetak Dokumen Sekarang (Ctrl + P)
            </button>
        </div>
    </div>

    <!-- Official Paper Content -->
    <div class="paper">
        <!-- Kop Surat Resmi Kejaksaan -->
        <div class="kop-container">
            <div class="kop-logo">
                <svg viewBox="0 0 100 100" width="75" height="75" fill="none" stroke="#0F3E2C" stroke-width="3">
                    <circle cx="50" cy="50" r="45" stroke="#0F3E2C" stroke-width="4" fill="#0F3E2C" fill-opacity="0.05" />
                    <polygon points="50,15 80,30 80,70 50,88 20,70 20,30" stroke="#0F3E2C" stroke-width="3" fill="none" />
                    <line x1="50" y1="25" x2="50" y2="75" stroke="#b45309" stroke-width="4" />
                    <line x1="30" y1="40" x2="70" y2="40" stroke="#b45309" stroke-width="4" />
                </svg>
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

        <!-- Judul Laporan -->
        <div class="doc-title">
            <h3>Laporan Rekapitulasi Pendaftaran & Penempatan Magang</h3>
            <p>Nomor: B- /M.4.14/Cp.2/{{ now()->format('m/Y') }}</p>
        </div>

        <!-- Filter Parameters Reference -->
        <table class="meta-box">
            <tr>
                <td style="width: 140px; font-weight: bold;">Periode Magang</td>
                <td style="width: 10px;">:</td>
                <td>{{ $activePeriod }}</td>
                <td style="width: 140px; font-weight: bold;">Kategori Pengajuan</td>
                <td style="width: 10px;">:</td>
                <td>{{ $activeCategory }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Bidang Penempatan</td>
                <td>:</td>
                <td>{{ $activeDepartment }}</td>
                <td style="font-weight: bold;">Tanggal Diterbitkan</td>
                <td>:</td>
                <td>{{ now()->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Total Rekapitulasi</td>
                <td>:</td>
                <td colspan="4"><strong>{{ $registrations->count() }} Orang Pemohon</strong></td>
            </tr>
        </table>

        <!-- Rekapitulasi Table -->
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 25px;">No</th>
                    <th style="width: 100px;">No. Registrasi</th>
                    <th>Nama Lengkap</th>
                    <th>Asal Institusi / Kampus</th>
                    <th>Program Studi</th>
                    <th>Kategori</th>
                    <th>Jaksa Pembimbing / Bidang</th>
                    <th style="width: 80px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registrations as $i => $item)
                    @php
                        $activeRot = \App\Http\Controllers\Admin\ReportController::resolveDisplayRotation($item);
                        $jaksaMentor = $activeRot?->jaksa;
                    @endphp
                    <tr>
                        <td style="text-align: center;">{{ $i + 1 }}</td>
                        <td style="font-family: monospace; font-size: 9pt;">{{ $item->registration_number }}</td>
                        <td style="font-weight: bold;">{{ $item->user?->name ?? '-' }}</td>
                        <td>{{ $item->applicantProfile?->institution_name ?? '-' }}</td>
                        <td>{{ $item->applicantProfile?->study_program ?? '-' }}</td>
                        <td>{{ $item->category?->name ?? '-' }}</td>
                        <td>
                            @if ($jaksaMentor)
                                {{ $jaksaMentor->name }}<br>
                                <span style="font-size: 8pt; color: #4b5563;">({{ $activeRot?->departmentLabel() ?? $jaksaMentor->department_label }})</span>
                            @elseif ($activeRot && $activeRot->department)
                                Tanpa Jaksa Pembimbing<br>
                                <span style="font-size: 8pt; color: #4b5563;">({{ $activeRot->departmentLabel() }})</span>
                            @else
                                <span style="color: #6b7280; font-style: italic;">Belum Ditetapkan</span>
                            @endif
                        </td>
                        <td style="text-align: center; font-size: 8pt; font-weight: bold;">
                            {{ $item->statusLabel() }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 20px; font-style: italic;">
                            Tidak ada data pendaftaran yang sesuai kriteria laporan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Signature Block -->
        <div class="signature-block">
            <div class="signature-box">
                <p>Sleman, {{ now()->translatedFormat('d F Y') }}</p>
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