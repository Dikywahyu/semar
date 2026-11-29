<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Undangan Ujian PKL - {{ $pengajuan->mahasiswaRegistrasi?->nama_mahasiswa ?? 'Mahasiswa' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            background-color: #e9ecef;
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            color: #111;
            line-height: 1.35;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 54px;
            background: #1e293b;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            z-index: 9999;
            box-shadow: 0 2px 10px rgba(0,0,0,0.25);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
        }
        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-tool {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-primary-tool {
            background: #2563eb;
            color: #fff;
        }
        .btn-primary-tool:hover {
            background: #1d4ed8;
        }
        .btn-secondary-tool {
            background: #475569;
            color: #f1f5f9;
        }
        .btn-secondary-tool:hover {
            background: #334155;
        }
        .input-nomor {
            background: #334155;
            border: 1px solid #475569;
            color: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12.5px;
            width: 250px;
        }
        .input-nomor:focus {
            outline: none;
            border-color: #3b82f6;
            background: #1e293b;
        }
        .print-page-wrapper {
            padding-top: 70px;
            padding-bottom: 40px;
            display: flex;
            justify-content: center;
        }
        .page {
            position: relative;
            width: 210mm;
            height: 297mm;
            min-height: 297mm;
            background-color: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            overflow: hidden;
        }
        .kop-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 210mm;
            height: 297mm;
            z-index: 1;
            pointer-events: none;
        }
        .content-layer {
            position: relative;
            z-index: 2;
            padding-top: 45mm;
            padding-left: 24mm;
            padding-right: 22mm;
            padding-bottom: 18mm;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .meta-table td {
            vertical-align: top;
            padding: 1px 0;
            font-size: 11pt;
        }
        .info-table {
            width: 100%;
            margin: 10px 0 14px 0;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 2.5px 0;
            vertical-align: top;
            font-size: 11pt;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 0;
        }
        .data-table th, .data-table td {
            border: 1px solid #222;
            padding: 6px 8px;
            font-size: 10pt;
            vertical-align: middle;
        }
        .data-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .signature-section {
            width: 100%;
            margin-top: 28px;
        }
        .signature-box {
            float: right;
            width: 260px;
            text-align: left;
            font-size: 11pt;
            line-height: 1.3;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .print-page-wrapper {
                padding: 0;
                margin: 0;
                display: block;
            }
            .page {
                box-shadow: none;
                margin: 0;
                width: 210mm;
                height: 297mm;
                page-break-after: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <!-- Toolbar Atas (No-Print) -->
    <div class="toolbar">
        <div class="toolbar-group">
            <button onclick="window.history.back()" class="btn-tool btn-secondary-tool">
                <i class="bi bi-arrow-left"></i> Kembali
            </button>
            <span style="font-weight: 600; color: #cbd5e1;">| Undangan Ujian Praktik Kerja Lapangan (PKL)</span>
        </div>
        <div class="toolbar-group">
            <span style="color: #94a3b8; font-size: 12px;">No. Surat:</span>
            <input type="text" id="nomorSuratInput" class="input-nomor" value="{{ $pengajuan->nomor_surat ?? '' }}" placeholder="Contoh: 012/TB-FTT/DL-120/09/2026">
            <button onclick="saveNomorSurat()" id="btnSaveNomor" class="btn-tool btn-secondary-tool">
                <i class="bi bi-save"></i> Simpan
            </button>
            <button onclick="window.print()" class="btn-tool btn-primary-tool">
                <i class="bi bi-printer"></i> Cetak Dokumen
            </button>
        </div>
    </div>

    <!-- Halaman Dokumen A4 -->
    <div class="print-page-wrapper">
        <div class="page">
            <!-- Kop Surat Latar Belakang -->
            <img src="{{ asset('kop.jpg') }}" class="kop-image" alt="Kop Surat FTT UNITRI">

            <!-- Isi Surat -->
            <div class="content-layer">
                <table class="meta-table">
                    <tr>
                        <td style="width: 80px;">Nomor</td>
                        <td style="width: 15px;">:</td>
                        <td style="width: 320px;" id="dispNomorSurat">{{ $pengajuan->nomor_surat ?: '.../TB- FTT /DL-120 /' . date('m/Y') }}</td>
                        <td style="text-align: right;">Malang, {{ $pengajuan->tanggal_seminar ? \Carbon\Carbon::parse($pengajuan->tanggal_seminar)->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}</td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td>:</td>
                        <td>-</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Perihal</td>
                        <td>:</td>
                        <td><strong>Undangan Penguji Ujian PKL</strong></td>
                        <td></td>
                    </tr>
                </table>

                <div style="margin-top: 10px; margin-bottom: 12px;">
                    Kepada Yth.<br>
                    <strong>Bapak / Ibu Dosen Tim Penguji Ujian Praktik Kerja Lapangan (PKL):</strong><br>
                    1. {{ $pengajuan->dosenPembimbing?->nama_dosen ?? 'Dosen Pembimbing' }} (Dosen Pembimbing)<br>
                    @if($pengajuan->dosenPenguji && $pengajuan->dosenPenguji->count() > 0)
                        @foreach($pengajuan->dosenPenguji as $pIdx => $penguji)
                            {{ $pIdx + 2 }}. {{ $penguji->nama_dosen }} ({{ $penguji->pivot->peran ?? 'Dosen Penguji' }})<br>
                        @endforeach
                    @else
                        2. Dosen Penguji (Belum diplot)<br>
                    @endif
                    Fakultas Teknik dan Teknologi - Universitas Tribhuwana Tunggadewi<br>
                    di - <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<strong>T E M P A T</strong>
                </div>

                <p style="margin: 8px 0; text-align: justify; text-indent: 28px;">
                    Dengan hormat, sehubungan dengan pelaksanaan Ujian Praktik Kerja Lapangan (PKL) bagi Mahasiswa Program Studi Teknik Sipil Fakultas Teknik dan Teknologi Universitas Tribhuwana Tunggadewi Malang Semester {{ \Carbon\Carbon::now()->month >= 8 || \Carbon\Carbon::now()->month <= 1 ? 'Ganjil' : 'Genap' }} Tahun Akademik {{ date('Y') }}/{{ date('Y')+1 }}, maka dengan ini kami mengundang Bapak/Ibu Dosen untuk berkenan hadir sebagai Tim Penguji yang akan diselenggarakan pada:
                </p>

                <table class="info-table" style="margin-left: 20px; width: 95%;">
                    <tr>
                        <td style="width: 140px;">Hari / Tanggal</td>
                        <td style="width: 15px;">:</td>
                        <td><strong>{{ $pengajuan->tanggal_seminar ? \Carbon\Carbon::parse($pengajuan->tanggal_seminar)->translatedFormat('l, d F Y') : '......................................................' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Pukul</td>
                        <td>:</td>
                        <td><strong>{{ $pengajuan->tanggal_seminar ? \Carbon\Carbon::parse($pengajuan->tanggal_seminar)->format('H:i') . ' WIB - Selesai' : '......................................................' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Tempat / Ruang</td>
                        <td>:</td>
                        <td><strong>{{ $pengajuan->ruangan_seminar ?: '......................................................' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Acara</td>
                        <td>:</td>
                        <td><strong>Ujian Seminar Praktik Kerja Lapangan (PKL)</strong></td>
                    </tr>
                </table>

                <p style="margin: 8px 0;">Adapun data peserta ujian dan lokasi Praktik Kerja Lapangan adalah sebagai berikut:</p>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 35px;">No</th>
                            <th style="width: 180px;">Nama Mahasiswa</th>
                            <th style="width: 105px;">NIM</th>
                            <th style="width: 110px;">Program Studi</th>
                            <th>Instansi / Tempat PKL & Judul</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="text-align: center;">1</td>
                            <td><strong>{{ $pengajuan->mahasiswaRegistrasi?->nama_mahasiswa ?? '-' }}</strong></td>
                            <td style="text-align: center;">{{ $pengajuan->mahasiswaRegistrasi?->nim ?? '-' }}</td>
                            <td style="text-align: center;">Teknik Sipil</td>
                            <td style="vertical-align: middle;">
                                <strong>{{ $pengajuan->nama_instansi }}</strong>
                                @if($pengajuan->judul_laporan)
                                <div style="margin-top: 3px; font-size: 9pt; color: #333; font-style: italic;">
                                    Judul: {{ $pengajuan->judul_laporan }}
                                </div>
                                @endif
                                @if($pengajuan->lokasi_instansi)
                                <div style="margin-top: 2px; font-size: 8.5pt; color: #555;">
                                    Lokasi: {{ $pengajuan->lokasi_instansi }}
                                </div>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>

                <p style="margin: 10px 0; text-align: justify; text-indent: 28px;">
                    Mengingat pentingnya acara tersebut, kami mohon Bapak/Ibu Dosen dapat hadir tepat pada waktunya. Demikian undangan ini kami sampaikan, atas perhatian dan kerjasamanya kami ucapkan terima kasih.
                </p>

                <div class="signature-section">
                    <div class="signature-box">
                        Malang, {{ $pengajuan->tanggal_seminar ? \Carbon\Carbon::parse($pengajuan->tanggal_seminar)->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                        Koordinator PKL / Program Studi,<br>
                        <br><br><br><br>
                        <strong><u>{{ $pengajuan->dosenPembimbing?->nama_dosen ?? 'H. R. Bambang S., S.T., M.T.' }}</u></strong><br>
                        NIDN. {{ $pengajuan->dosenPembimbing?->nidn ?? '................................' }}
                    </div>
                    <div style="clear: both;"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function saveNomorSurat() {
            const input = document.getElementById('nomorSuratInput');
            const btn = document.getElementById('btnSaveNomor');
            const disp = document.getElementById('dispNomorSurat');
            const val = input.value.trim();

            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Menyimpan...';

            fetch("{{ route('pkl.nomor-surat', $pengajuan->id) }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    "Accept": "application/json"
                },
                body: JSON.stringify({ nomor_surat: val })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-save"></i> Simpan';
                if (data.status === 'success') {
                    if (disp) {
                        disp.textContent = val || '.../TB- FTT /DL-120 /{{ date("m/Y") }}';
                    }
                    alert('Nomor surat berhasil disimpan!');
                } else {
                    alert(data.message || 'Gagal menyimpan nomor surat.');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-save"></i> Simpan';
                alert('Terjadi kesalahan koneksi saat menyimpan nomor surat.');
            });
        }
    </script>
</body>
</html>