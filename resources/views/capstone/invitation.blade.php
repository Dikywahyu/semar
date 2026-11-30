<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Undangan Ujian Capstone Design - {{ $group->leader?->name }}</title>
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
        .select-sheet {
            background: #334155;
            border: 1px solid #475569;
            color: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12.5px;
            max-width: 250px;
        }
        .select-sheet:focus {
            outline: none;
            border-color: #3b82f6;
            background: #1e293b;
        }
        .input-nomor {
            background: #334155;
            border: 1px solid #475569;
            color: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12.5px;
            width: 220px;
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
            flex-direction: column;
            align-items: center;
            gap: 30px;
        }
        .page {
            position: relative;
            width: 210mm;
            height: 297mm;
            min-height: 297mm;
            background-color: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            overflow: hidden;
            page-break-after: always;
            page-break-inside: avoid;
            break-after: page;
        }
        .page:last-child {
            page-break-after: auto;
            break-after: auto;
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
            padding-top: 50mm;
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
            padding: 5px 6px;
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
            margin-top: 24px;
        }
        .signature-box {
            float: right;
            width: 250px;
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
                page-break-after: always;
                page-break-inside: avoid;
                break-after: page;
            }
            .page:last-child {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
</head>
<body>

    @php
        $invitationDosens = collect();
        if ($group->supervisor) {
            $invitationDosens->push([
                'id' => 'pembimbing',
                'label' => 'Dosen Pembimbing: ' . $group->supervisor->nama_dosen,
                'peran' => 'Dosen Pembimbing',
                'dosen' => $group->supervisor
            ]);
        }
        if ($group->examiner) {
            $invitationDosens->push([
                'id' => 'penguji',
                'label' => 'Dosen Penguji: ' . $group->examiner->nama_dosen,
                'peran' => 'Dosen Penguji',
                'dosen' => $group->examiner
            ]);
        }
        if ($invitationDosens->isEmpty()) {
            $invitationDosens->push([
                'id' => 'umum',
                'label' => 'Tim Penguji Capstone',
                'peran' => 'Tim Penguji',
                'dosen' => null
            ]);
        }

        $allMembers = collect([$group->leader])->merge(
            $group->members->where('status', 'accepted')->pluck('student')
        )->filter()->unique('id');
        $totalRows = $allMembers->count();
    @endphp

    <!-- Toolbar Atas (No-Print) -->
    <div class="toolbar">
        <div class="toolbar-group">
            <button onclick="window.history.back()" class="btn-tool btn-secondary-tool">
                <i class="bi bi-arrow-left"></i> Kembali
            </button>
            <span style="font-weight: 600; color: #cbd5e1;">| Undangan Ujian Capstone Design</span>
        </div>
        <div class="toolbar-group">
            <select class="select-sheet" onchange="filterSheet(this.value)">
                <option value="all">Tampilkan Semua ({{ $invitationDosens->count() }} Lembar)</option>
                @foreach($invitationDosens as $dItem)
                    <option value="{{ $dItem['id'] }}">{{ $dItem['label'] }}</option>
                @endforeach
            </select>
            <span style="color: #94a3b8; font-size: 12px;">No. Surat:</span>
            <input type="text" id="nomorSuratInput" class="input-nomor" value="{{ $group->nomor_surat ?? '' }}" placeholder="Contoh: 012/TB-FTT/DL-120/09/2026">
            <button onclick="saveNomorSurat()" id="btnSaveNomor" class="btn-tool btn-secondary-tool">
                <i class="bi bi-save"></i> Simpan
            </button>
            <button onclick="window.print()" class="btn-tool btn-primary-tool">
                <i class="bi bi-printer"></i> Cetak Dokumen
            </button>
        </div>
    </div>

    <!-- Halaman Dokumen A4 (Per Dosen Penerima Undangan) -->
    <div class="print-page-wrapper">
        @foreach($invitationDosens as $invIdx => $invItem)
        <div class="page" data-sheet="{{ $invItem['id'] }}">
            <!-- Kop Surat Latar Belakang -->
            <img src="{{ asset('kop.jpg') }}" class="kop-image" alt="Kop Surat FTT UNITRI">

            <!-- Isi Surat -->
            <div class="content-layer">
                <table class="meta-table">
                    <tr>
                        <td style="width: 80px;">Nomor</td>
                        <td style="width: 15px;">:</td>
                        <td style="width: 320px;" class="dispNomorSurat">{{ $group->nomor_surat ?: '.../TB- FTT /DL-120 /' . date('m/Y') }}</td>
                        <td style="text-align: right;">Malang, {{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}</td>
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
                        <td><strong>Undangan Penguji Capstone Design</strong></td>
                        <td></td>
                    </tr>
                </table>

                <div style="margin-top: 10px; margin-bottom: 12px;">
                    Kepada Yth.<br>
                    <strong>{{ $invItem['peran'] }} Capstone Design:</strong><br>
                    <strong>{{ $invItem['dosen']?->nama_dosen ?? 'Bapak / Ibu Dosen Tim Penguji' }}</strong><br>
                    Fakultas Teknik dan Teknologi - Universitas Tribhuwana Tunggadewi<br>
                    di - <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<strong>T E M P A T</strong>
                </div>

                <p style="margin: 8px 0; text-align: justify; text-indent: 28px;">
                    Dengan hormat, sehubungan dengan pelaksanaan Ujian Capstone Design bagi Mahasiswa Program Studi Teknik Sipil Fakultas Teknik dan Teknologi Universitas Tribhuwana Tunggadewi Malang Semester {{ \Carbon\Carbon::now()->month >= 8 || \Carbon\Carbon::now()->month <= 1 ? 'Ganjil' : 'Genap' }} Tahun Akademik {{ date('Y') }}/{{ date('Y')+1 }}, maka dengan ini kami mengundang Bapak/Ibu Dosen untuk berkenan hadir sebagai {{ $invItem['peran'] }} yang akan diselenggarakan pada:
                </p>

                <table class="info-table" style="margin-left: 20px; width: 95%;">
                    <tr>
                        <td style="width: 140px;">Hari / Tanggal</td>
                        <td style="width: 15px;">:</td>
                        <td><strong>{{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('l, d F Y') : '......................................................' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Pukul</td>
                        <td>:</td>
                        <td><strong>{{ $group->exam_time ? \Carbon\Carbon::parse($group->exam_time)->format('H:i') . ' WIB - Selesai' : '......................................................' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Tempat / Ruang</td>
                        <td>:</td>
                        <td><strong>{{ $group->exam_room ?: '......................................................' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Acara</td>
                        <td>:</td>
                        <td><strong>Ujian Sidang Akhir Capstone Design</strong></td>
                    </tr>
                </table>

                <p style="margin: 8px 0;">Adapun peserta ujian dan judul proyek Capstone Design adalah sebagai berikut:</p>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 32px;">No</th>
                            <th style="width: 160px;">Nama Mahasiswa</th>
                            <th style="width: 95px;">NIM</th>
                            <th style="width: 100px;">Program Studi</th>
                            <th>Judul Proyek Capstone Design</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allMembers as $idx => $mhs)
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td><strong>{{ $mhs->name }}</strong></td>
                            <td style="text-align: center;">{{ $mhs->nim ?? $mhs->identifier_number ?? '-' }}</td>
                            <td style="text-align: center;">Teknik Sipil</td>
                            @if($idx === 0)
                            <td rowspan="{{ $totalRows }}" style="vertical-align: middle; font-size: 9.5pt; text-align: justify;">
                                {{ $group->title ?: 'Judul Proyek Capstone Design belum ditetapkan' }}
                                @if($group->project_location)
                                <div style="margin-top: 4px; font-style: italic; color: #444;">
                                    Lokasi: {{ $group->project_location }}
                                </div>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <p style="margin: 10px 0; text-align: justify; text-indent: 28px;">
                    Mengingat pentingnya acara tersebut, kami mohon Bapak/Ibu Dosen dapat hadir tepat pada waktunya. Demikian undangan ini kami sampaikan, atas perhatian dan kerjasamanya kami ucapkan terima kasih.
                </p>

                <div class="signature-section">
                    <div class="signature-box">
                        Malang, {{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                        Koordinator Capstone Design,<br>
                        <br><br><br><br>
                        <strong><u>{{ $group->expertise?->coordinator?->nama_dosen ?? 'H. R. Bambang S., S.T., M.T.' }}</u></strong><br>
                        NIDN. {{ $group->expertise?->coordinator?->nidn ?? '................................' }}
                    </div>
                    <div style="clear: both;"></div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <script>
        function filterSheet(sheetId) {
            const pages = document.querySelectorAll('.page');
            pages.forEach(p => {
                if (!sheetId || sheetId === 'all' || p.dataset.sheet === sheetId) {
                    p.style.display = 'block';
                } else {
                    p.style.display = 'none';
                }
            });
        }

        function saveNomorSurat() {
            const input = document.getElementById('nomorSuratInput');
            const btn = document.getElementById('btnSaveNomor');
            const disps = document.querySelectorAll('.dispNomorSurat');
            const val = input.value.trim();

            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Menyimpan...';

            fetch("{{ route('capstone.admin.groups.nomor-surat', $group->id) }}", {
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
                    disps.forEach(d => {
                        d.textContent = val || '.../TB- FTT /DL-120 /{{ date("m/Y") }}';
                    });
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