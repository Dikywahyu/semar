<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Nilai PKL - Praktek Kerja Lapangan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
            background-color: #f8fafc;
            margin: 0;
            padding: 24px;
            font-size: 13px;
        }
        .container {
            max-width: 1300px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.07), 0 2px 4px -2px rgba(0,0,0,0.05);
        }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .header-bar h1 {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 4px 0;
            color: #0f172a;
        }
        .header-bar p {
            margin: 0;
            font-size: 12px;
            color: #64748b;
        }
        .actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
            transition: all 0.15s ease-in-out;
        }
        .btn-outline {
            background: #fff;
            border-color: #cbd5e1;
            color: #475569;
        }
        .btn-outline:hover {
            background: #f1f5f9;
            color: #1e293b;
        }
        .btn-success {
            background: #16a34a;
            color: #fff;
        }
        .btn-success:hover {
            background: #15803d;
        }
        .btn-primary {
            background: #2563eb;
            color: #fff;
        }
        .btn-primary:hover {
            background: #1d4ed8;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 12px;
        }
        th, td {
            border: 1px solid #e2e8f0;
            padding: 8px 10px;
            text-align: left;
            vertical-align: middle;
        }
        th {
            background: #f1f5f9;
            color: #334155;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        tbody tr:hover {
            background-color: #f8fafc;
        }
        .text-center {
            text-align: center;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-success {
            background-color: #dcfce7;
            color: #15803d;
        }
        .badge-warning {
            background-color: #fef9c3;
            color: #a16207;
        }
        .badge-secondary {
            background-color: #f1f5f9;
            color: #475569;
        }
        .badge-grade {
            font-weight: 700;
            font-size: 11.5px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
                margin: 0;
                font-size: 10pt;
            }
            .container {
                max-width: 100%;
                box-shadow: none;
                padding: 0;
            }
            .actions {
                display: none !important;
            }
            th, td {
                padding: 5px 6px;
                font-size: 9pt;
            }
            th {
                background: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <div>
                <h1>Rekapitulasi Nilai Praktek Kerja Lapangan (PKL)</h1>
                <p>Data lengkap pengajuan, pembimbing, penguji, dan perolehan nilai akhir mahasiswa.</p>
            </div>
            <div class="actions">
                <a href="{{ route('pkl.admin.dashboard') }}" class="btn btn-outline">
                    <i class="bi bi-arrow-left"></i> Dashboard PKL
                </a>
                <a href="{{ route('pkl.admin.rekap-nilai.export', request()->query()) }}" class="btn btn-success">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer"></i> Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 38px;">No</th>
                    <th style="width: 95px;">NIM</th>
                    <th style="width: 170px;">Nama Mahasiswa</th>
                    <th style="width: 160px;">Instansi / Lokasi PKL</th>
                    <th style="width: 180px;">Dosen Pembimbing</th>
                    <th style="width: 180px;">Dosen Penguji</th>
                    <th class="text-center" style="width: 75px;">Semester</th>
                    <th class="text-center" style="width: 80px;">Nilai Akhir</th>
                    <th class="text-center" style="width: 60px;">Huruf</th>
                    <th class="text-center" style="width: 110px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($submissions as $index => $pengajuan)
                    @php
                        $score = $pengajuan->nilai_rekap;
                        $letter = $score === null 
                            ? ($pengajuan->nilai_huruf ?? '-') 
                            : match(true) { 
                                $score >= 80 => 'A', 
                                $score >= 75 => 'B+', 
                                $score >= 70 => 'B', 
                                $score >= 65 => 'C+', 
                                $score >= 60 => 'C', 
                                $score >= 50 => 'D', 
                                default => 'E' 
                            };
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td><strong>{{ $pengajuan->mahasiswaRegistrasi?->nim ?? '-' }}</strong></td>
                        <td>{{ $pengajuan->mahasiswaRegistrasi?->nama_mahasiswa ?? '-' }}</td>
                        <td>{{ $pengajuan->nama_instansi }}</td>
                        <td>
                            @if($pengajuan->dosenPembimbing)
                                <span>{{ $pengajuan->dosenPembimbing->nama_dosen }}</span>
                            @else
                                <span style="color: #94a3b8; font-style: italic;">Belum diplot</span>
                            @endif
                        </td>
                        <td>
                            @if($pengajuan->dosenPenguji && $pengajuan->dosenPenguji->count() > 0)
                                <span>{{ $pengajuan->dosenPenguji->pluck('nama_dosen')->join(', ') }}</span>
                            @else
                                <span style="color: #94a3b8; font-style: italic;">Belum diplot</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $pengajuan->id_semester ?? '-' }}</td>
                        <td class="text-center">
                            <strong>{{ $score === null ? '-' : number_format($score, 2) }}</strong>
                        </td>
                        <td class="text-center">
                            <span class="badge-grade {{ in_array($letter, ['A', 'B+', 'B']) ? 'text-success' : '' }}">
                                {{ $letter }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $pengajuan->status === 'selesai' ? 'badge-success' : 'badge-secondary' }}">
                                {{ ucfirst(str_replace('_', ' ', $pengajuan->status)) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 24px; color: #64748b;">
                            Belum ada data pengajuan PKL untuk kriteria filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>