<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>
        @if($type === 'berita-acara')
            Berita Acara Ujian Capstone Design - {{ $group->leader?->name }}
        @elseif($type === 'kesepakatan')
            Kesepakatan Bersama Capstone Design - {{ $group->leader?->name }}
        @elseif($type === 'penilaian')
            Penilaian Pelaksanaan Capstone Design - {{ $group->leader?->name }}
        @else
            Surat Keputusan Pembimbing Capstone Design - {{ $group->leader?->name }}
        @endif
    </title>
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
            font-size: 11pt;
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
            max-width: 270px;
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
        .doc-title {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            text-decoration: underline;
            margin: 6px 0 14px 0;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .meta-table td {
            vertical-align: top;
            padding: 2px 0;
            font-size: 10.5pt;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 12px 0;
        }
        .data-table th, .data-table td {
            border: 1px solid #222;
            padding: 4px 6px;
            font-size: 9.5pt;
            vertical-align: middle;
        }
        .data-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .conversion-table {
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        .conversion-table td, .conversion-table th {
            border: 1px solid #333;
            padding: 2px 5px;
            text-align: center;
        }
        .conversion-table th {
            background: #f8fafc;
        }
        .revision-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }
        .revision-table td {
            border: 1px solid #333;
            height: 23px;
            font-size: 10pt;
            padding: 2px 6px;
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
        $allMembers = collect([$group->leader])->merge(
            $group->members->where('status', 'accepted')->pluck('student')
        )->filter()->unique('id');

        $dosensPenilai = collect();
        if ($group->supervisor) {
            $dosensPenilai->push([
                'id' => 'pembimbing',
                'role' => 'pembimbing',
                'label' => 'Dosen Pembimbing: ' . $group->supervisor->nama_dosen,
                'peran' => 'Dosen Pembimbing',
                'dosen' => $group->supervisor
            ]);
        }
        if ($group->examiner) {
            $dosensPenilai->push([
                'id' => 'penguji',
                'role' => 'penguji',
                'label' => 'Dosen Penguji: ' . $group->examiner->nama_dosen,
                'peran' => 'Dosen Penguji',
                'dosen' => $group->examiner
            ]);
        }
        if ($dosensPenilai->isEmpty()) {
            $dosensPenilai->push([
                'id' => 'penilai',
                'role' => 'pembimbing',
                'label' => 'Dosen Penilai',
                'peran' => 'Dosen Penilai',
                'dosen' => null
            ]);
        }

        // Hitung total lembar
        if ($type === 'penilaian') {
            $totalLembar = $dosensPenilai->count() * $allMembers->count();
        } elseif (in_array($type, ['berita-acara', 'kesepakatan'], true)) {
            $totalLembar = $allMembers->count();
        } else {
            $totalLembar = 1;
        }
    @endphp

    <!-- Toolbar Atas (No-Print) -->
    <div class="toolbar">
        <div class="toolbar-group">
            <button onclick="window.history.back()" class="btn-tool btn-secondary-tool">
                <i class="bi bi-arrow-left"></i> Kembali
            </button>
            <span style="font-weight: 600; color: #cbd5e1;">
                | 
                @if($type === 'berita-acara')
                    Berita Acara Ujian Capstone
                @elseif($type === 'kesepakatan')
                    Kesepakatan Bersama Capstone
                @elseif($type === 'penilaian')
                    Penilaian Pelaksanaan Capstone
                @else
                    Surat Keputusan Pembimbing Capstone
                @endif
                <span class="text-white-50 ms-1">({{ $totalLembar }} Lembar)</span>
            </span>
        </div>
        <div class="toolbar-group">
            @if($totalLembar > 1)
            <select class="select-sheet" onchange="filterSheet(this.value)">
                <option value="all">Tampilkan Semua ({{ $totalLembar }} Lembar)</option>
                @if($type === 'penilaian')
                    @foreach($dosensPenilai as $dItem)
                        <optgroup label="{{ $dItem['peran'] }}: {{ $dItem['dosen']?->nama_dosen ?? '-' }}">
                            @foreach($allMembers as $mItem)
                                <option value="sheet-{{ $dItem['id'] }}-{{ $mItem->id }}">
                                    {{ $dItem['peran'] }} → {{ $mItem->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                @else
                    @foreach($allMembers as $mIdx => $mItem)
                        <option value="sheet-mhs-{{ $mItem->id }}">
                            Lembar {{ $mIdx + 1 }}: {{ $mItem->name }} ({{ $mItem->nim ?? $mItem->identifier_number ?? '-' }})
                        </option>
                    @endforeach
                @endif
            </select>
            @endif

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

    <!-- Halaman Dokumen A4 -->
    <div class="print-page-wrapper">

        {{-- ======================================================== --}}
        {{-- 1. BERITA ACARA UJIAN CAPSTONE DESIGN (1 LEMBAR PER MAHASISWA) --}}
        {{-- ======================================================== --}}
        @if($type === 'berita-acara')
            @foreach($allMembers as $mIdx => $mhs)
            <div class="page" data-sheet="sheet-mhs-{{ $mhs->id }}">
                <img src="{{ asset('kop.jpg') }}" class="kop-image" alt="Kop Surat FTT UNITRI">

                <div class="content-layer">
                    <div class="doc-title">BERITA ACARA UJIAN CAPSTONE DESIGN</div>

                    <div style="text-align: center; font-size: 10pt; margin-top: -10px; margin-bottom: 12px;">
                        Nomor: <span class="dispNomorSurat">{{ $group->nomor_surat ?: '.../TB- FTT /DL-120 /' . date('m/Y') }}</span>
                    </div>

                    <p style="text-align: justify; margin: 6px 0; text-indent: 28px; font-size: 10.5pt;">
                        Pada hari ini <strong>{{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('l') : '.....................' }}</strong>, 
                        Tanggal <strong>{{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('d') : '......' }}</strong> 
                        Bulan <strong>{{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('F') : '........................' }}</strong> 
                        Tahun <strong>{{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('Y') : '............' }}</strong>, 
                        bertempat di Fakultas Teknik dan Teknologi Universitas Tribhuwana Tunggadewi Malang telah diselenggarakan Ujian Capstone Design bagi mahasiswa Program Studi Teknik Sipil:
                    </p>

                    <table class="meta-table" style="margin-left: 15px; width: 96%; margin-top: 6px;">
                        <tr>
                            <td style="width: 140px;">1. Nama Mahasiswa</td>
                            <td style="width: 12px;">:</td>
                            <td><strong>{{ $mhs->name }}</strong></td>
                        </tr>
                        <tr>
                            <td>2. NIM</td>
                            <td>:</td>
                            <td><strong>{{ $mhs->nim ?? $mhs->identifier_number ?? '-' }}</strong></td>
                        </tr>
                        <tr>
                            <td>3. Program Studi</td>
                            <td>:</td>
                            <td>Teknik Sipil</td>
                        </tr>
                        <tr>
                            <td>4. Bidang Keahlian</td>
                            <td>:</td>
                            <td>{{ $group->expertise?->name ?? 'Teknik Sipil' }}</td>
                        </tr>
                        <tr>
                            <td>5. Judul Proyek</td>
                            <td>:</td>
                            <td style="text-align: justify;"><strong>{{ $group->title ?: '-' }}</strong></td>
                        </tr>
                        @if($group->project_location)
                        <tr>
                            <td>&nbsp;&nbsp;&nbsp;&nbsp;Lokasi Proyek</td>
                            <td>:</td>
                            <td>{{ $group->project_location }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td>6. Waktu & Tempat Ujian</td>
                            <td>:</td>
                            <td>
                                {{ $group->exam_time ? \Carbon\Carbon::parse($group->exam_time)->format('H:i') . ' WIB' : '-' }} / Ruang: {{ $group->exam_room ?: '-' }}
                            </td>
                        </tr>
                    </table>

                    <div style="border: 1px solid #111; padding: 6px 12px; margin: 10px 0; background: #fafafa; font-size: 10.5pt;">
                        Berdasarkan hasil evaluasi dan penilaian dari Tim Penguji, maka mahasiswa yang bersangkutan dinyatakan:
                        <div style="text-align: center; margin: 8px 0; font-size: 12pt; font-weight: bold; letter-spacing: 1px;">
                            L U L U S &nbsp;/&nbsp; T I D A K &nbsp; L U L U S *)
                        </div>
                        <div style="display: flex; justify-content: space-around; font-size: 10.5pt; font-weight: bold;">
                            <span>Nilai Angka : ................</span>
                            <span>Nilai Huruf : ................</span>
                        </div>
                    </div>

                    <!-- Bawah: Konversi Nilai di Kiri & Tim Penguji di Kanan -->
                    <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
                        <tr>
                            <td style="width: 45%; vertical-align: top;">
                                <div style="font-size: 8.5pt; font-weight: bold; margin-bottom: 3px;">TABEL KONVERSI NILAI:</div>
                                <table class="conversion-table" style="width: 90%;">
                                    <tr><th>Nilai Angka</th><th>Huruf</th><th>Bobot</th></tr>
                                    <tr><td>> 80 - 100</td><td>A</td><td>4.00</td></tr>
                                    <tr><td>75 - 79</td><td>B+</td><td>3.50</td></tr>
                                    <tr><td>70 - 74</td><td>B</td><td>3.00</td></tr>
                                    <tr><td>65 - 69</td><td>C+</td><td>2.50</td></tr>
                                    <tr><td>55 - 64</td><td>C</td><td>2.00</td></tr>
                                    <tr><td>40 - 54</td><td>D</td><td>1.00</td></tr>
                                    <tr><td>< 40</td><td>E</td><td>0.00</td></tr>
                                </table>
                                <div style="font-size: 8pt; margin-top: 4px; font-style: italic;">*) Coret yang tidak perlu</div>
                            </td>
                            <td style="width: 55%; vertical-align: top; text-align: left; padding-left: 20px;">
                                <div style="font-size: 10.5pt;">
                                    Malang, {{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                                    <strong>Tim Penguji Ujian Capstone Design:</strong>
                                    <table style="width: 100%; margin-top: 6px; font-size: 9.5pt; border-collapse: collapse;">
                                        <tr>
                                            <td style="vertical-align: bottom; height: 38px;">1. Dosen Pembimbing</td>
                                            <td style="vertical-align: bottom; width: 140px; text-align: center;">( .................................. )</td>
                                        </tr>
                                        <tr>
                                            <td colspan="2" style="font-size: 8.5pt; color: #333; padding-left: 14px;">{{ $group->supervisor?->nama_dosen }}</td>
                                        </tr>
                                        <tr>
                                            <td style="vertical-align: bottom; height: 38px;">2. Dosen Penguji</td>
                                            <td style="vertical-align: bottom; width: 110px; text-align: center;">( .................................. )</td>
                                        </tr>
                                        <tr>
                                            <td colspan="2" style="font-size: 8.5pt; color: #333; padding-left: 14px;">{{ $group->examiner?->nama_dosen }}</td>
                                        </tr>
                                    </table>

                                    <div style="margin-top: 12px; text-align: center;">
                                        Mengetahui,<br>
                                        Koordinator Capstone Design<br>
                                        <br><br><br>
                                        <strong><u>{{ $group->expertise?->coordinator?->nama_dosen ?? 'H. R. Bambang S., S.T., M.T.' }}</u></strong><br>
                                        NIDN. {{ $group->expertise?->coordinator?->nidn ?? '................................' }}
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            @endforeach

        {{-- ======================================================== --}}
        {{-- 2. KESEPAKATAN BERSAMA CAPSTONE (1 LEMBAR PER MAHASISWA)  --}}
        {{-- ======================================================== --}}
        @elseif($type === 'kesepakatan')
            @foreach($allMembers as $mIdx => $mhs)
            <div class="page" data-sheet="sheet-mhs-{{ $mhs->id }}">
                <img src="{{ asset('kop.jpg') }}" class="kop-image" alt="Kop Surat FTT UNITRI">

                <div class="content-layer">
                    <div class="doc-title">KESEPAKATAN BERSAMA CAPSTONE DESIGN</div>

                    <table class="meta-table" style="margin-top: 4px;">
                        <tr>
                            <td style="width: 140px;">Nama Mahasiswa</td>
                            <td style="width: 12px;">:</td>
                            <td><strong>{{ $mhs->name }}</strong></td>
                        </tr>
                        <tr>
                            <td>NIM</td>
                            <td>:</td>
                            <td><strong>{{ $mhs->nim ?? $mhs->identifier_number ?? '-' }}</strong></td>
                        </tr>
                        <tr>
                            <td>Program Studi</td>
                            <td>:</td>
                            <td>Teknik Sipil - Fakultas Teknik dan Teknologi</td>
                        </tr>
                        <tr>
                            <td>Bidang Keahlian</td>
                            <td>:</td>
                            <td>{{ $group->expertise?->name ?? 'Teknik Sipil' }}</td>
                        </tr>
                        <tr>
                            <td>Judul Capstone Design</td>
                            <td>:</td>
                            <td style="text-align: justify;"><strong>{{ $group->title ?: '-' }}</strong></td>
                        </tr>
                        <tr>
                            <td>Dosen Pembimbing</td>
                            <td>:</td>
                            <td>{{ $group->supervisor?->nama_dosen ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Dosen Penguji</td>
                            <td>:</td>
                            <td>{{ $group->examiner?->nama_dosen ?? '-' }}</td>
                        </tr>
                    </table>

                    <div style="font-size: 10pt; font-weight: bold; margin-top: 6px; margin-bottom: 4px;">
                        CATATAN / MASUKAN / PERBAIKAN TIM PENGUJI:
                    </div>

                    <table class="revision-table">
                        @for($i = 1; $i <= 11; $i++)
                        <tr>
                            <td style="width: 28px; text-align: center; vertical-align: middle;">{{ $i }}.</td>
                            <td></td>
                        </tr>
                        @endfor
                    </table>

                    <p style="font-size: 10pt; text-align: justify; margin: 6px 0;">
                        Dengan ini Mahasiswa dan Tim Penguji bersepakat bahwa perbaikan/revisi laporan Capstone Design tersebut wajib diselesaikan selambat-lambatnya pada: <strong>........................................................</strong>
                    </p>

                    <div style="font-size: 10pt; font-weight: bold; margin-top: 8px; margin-bottom: 4px;">
                        LEMBAR PENGESAHAN REVISI OLEH TIM PENGUJI:
                    </div>

                    <table class="data-table" style="margin-top: 4px;">
                        <thead>
                            <tr>
                                <th style="width: 32px;">NO</th>
                                <th>NAMA DOSEN</th>
                                <th style="width: 130px;">STATUS</th>
                                <th style="width: 120px;">TGL SELESAI REVISI</th>
                                <th style="width: 110px;">TANDA TANGAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="text-align: center;">1</td>
                                <td>{{ $group->supervisor?->nama_dosen }}</td>
                                <td style="text-align: center;">Dosen Pembimbing</td>
                                <td style="text-align: center;">.........................</td>
                                <td style="height: 38px;"></td>
                            </tr>
                            <tr>
                                <td style="text-align: center;">2</td>
                                <td>{{ $group->examiner?->nama_dosen }}</td>
                                <td style="text-align: center;">Dosen Penguji</td>
                                <td style="text-align: center;">.........................</td>
                                <td style="height: 38px;"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach

        {{-- ======================================================== --}}
        {{-- 3. PENILAIAN PELAKSANAAN CAPSTONE DESIGN                 --}}
        {{-- (1 DOSEN MEMILIKI LEMBAR MASING-MASING UNTUK TIAP MHS)   --}}
        {{-- ======================================================== --}}
        @elseif($type === 'penilaian')
            @foreach($dosensPenilai as $dItem)
                @foreach($allMembers as $mIdx => $mhs)
                <div class="page" data-sheet="sheet-{{ $dItem['id'] }}-{{ $mhs->id }}">
                    <img src="{{ asset('kop.jpg') }}" class="kop-image" alt="Kop Surat FTT UNITRI">

                    <div class="content-layer">
                        <div class="doc-title">PENILAIAN PELAKSANAAN CAPSTONE DESIGN</div>

                        <table class="meta-table" style="margin-top: 4px;">
                            <tr>
                                <td style="width: 140px;">Nama Mahasiswa</td>
                                <td style="width: 12px;">:</td>
                                <td><strong>{{ $mhs->name }}</strong></td>
                            </tr>
                            <tr>
                                <td>NIM</td>
                                <td>:</td>
                                <td><strong>{{ $mhs->nim ?? $mhs->identifier_number ?? '-' }}</strong></td>
                            </tr>
                            <tr>
                                <td>Program Studi</td>
                                <td>:</td>
                                <td>Teknik Sipil - Fakultas Teknik dan Teknologi</td>
                            </tr>
                            <tr>
                                <td>Bidang Keahlian</td>
                                <td>:</td>
                                <td>{{ $group->expertise?->name ?? 'Teknik Sipil' }}</td>
                            </tr>
                            <tr>
                                <td>Judul Capstone Design</td>
                                <td>:</td>
                                <td style="text-align: justify;"><strong>{{ $group->title ?: '-' }}</strong></td>
                            </tr>
                            @if($group->project_location)
                            <tr>
                                <td>Lokasi Proyek</td>
                                <td>:</td>
                                <td>{{ $group->project_location }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td>Dosen Penilai</td>
                                <td>:</td>
                                <td><strong>{{ $dItem['dosen']?->nama_dosen ?? 'Dosen Penilai' }}</strong> ({{ $dItem['peran'] }})</td>
                            </tr>
                        </table>

                        <table class="data-table" style="margin-top: 8px;">
                            <thead>
                                <tr>
                                    <th style="width: 32px;">NO</th>
                                    <th>KOMPONEN PENILAIAN</th>
                                    <th style="width: 80px;">BOBOT (%)</th>
                                    <th style="width: 95px;">NILAI (0-100)</th>
                                    <th style="width: 110px;">NILAI X BOBOT</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $dosenRole = $dItem['role'] ?? ($dItem['id'] === 'pembimbing' ? 'pembimbing' : 'penguji');
                                    $filteredComponents = isset($components) ? $components->where('category', $dosenRole)->values() : collect();
                                    $totalBobot = $filteredComponents->sum('percentage');
                                @endphp
                                @if($filteredComponents->count() > 0)
                                    @foreach($filteredComponents as $cIdx => $comp)
                                    <tr>
                                        <td style="text-align: center;">{{ $cIdx + 1 }}</td>
                                        <td>{{ $comp->name }}</td>
                                        <td style="text-align: center;">{{ (float)($comp->percentage ?? $comp->weight ?? 0) }}%</td>
                                        <td style="text-align: center;"></td>
                                        <td style="text-align: center;"></td>
                                    </tr>
                                    @endforeach
                                @else
                                    @if($dosenRole === 'pembimbing')
                                        <tr>
                                            <td style="text-align: center;">1</td>
                                            <td>Usaha untuk mencari bahan / konsultasi proyek</td>
                                            <td style="text-align: center;">20%</td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td style="text-align: center;">2</td>
                                            <td>Frekuensi asistensi / konsultasi berkala</td>
                                            <td style="text-align: center;">10%</td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td style="text-align: center;">3</td>
                                            <td>Pemahaman materi dan penyelesaian tugas capstone design</td>
                                            <td style="text-align: center;">60%</td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td style="text-align: center;">4</td>
                                            <td>Kualitas penyusunan laporan akhir capstone design</td>
                                            <td style="text-align: center;">10%</td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                    @else
                                        <tr>
                                            <td style="text-align: center;">1</td>
                                            <td>Presentasi dan Penguasaan Materi Capstone Design</td>
                                            <td style="text-align: center;">40%</td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td style="text-align: center;">2</td>
                                            <td>Kualitas Produk / Desain dan Gambar Kerja</td>
                                            <td style="text-align: center;">40%</td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td style="text-align: center;">3</td>
                                            <td>Kemampuan Argumentasi dan Tanggapan terhadap Pertanyaan</td>
                                            <td style="text-align: center;">20%</td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                    @endif
                                @endif
                                <tr style="font-weight: bold; background-color: #fafafa;">
                                    <td colspan="2" style="text-align: center;">TOTAL NILAI AKHIR (MAKS. 100)</td>
                                    <td style="text-align: center;">{{ $filteredComponents->count() > 0 ? (float)$totalBobot : 100 }}%</td>
                                    <td></td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Bawah: Konversi Nilai di Kiri & TTD Dosen Penilai di Kanan -->
                        <table style="width: 100%; margin-top: 14px; border-collapse: collapse;">
                            <tr>
                                <td style="width: 45%; vertical-align: top;">
                                    <div style="font-size: 8.5pt; font-weight: bold; margin-bottom: 3px;">TABEL KONVERSI NILAI:</div>
                                    <table class="conversion-table" style="width: 90%;">
                                        <tr><th>Nilai Angka</th><th>Huruf</th><th>Bobot</th></tr>
                                        <tr><td>> 80 - 100</td><td>A</td><td>4.00</td></tr>
                                        <tr><td>75 - 79</td><td>B+</td><td>3.50</td></tr>
                                        <tr><td>70 - 74</td><td>B</td><td>3.00</td></tr>
                                        <tr><td>65 - 69</td><td>C+</td><td>2.50</td></tr>
                                        <tr><td>55 - 64</td><td>C</td><td>2.00</td></tr>
                                        <tr><td>40 - 54</td><td>D</td><td>1.00</td></tr>
                                        <tr><td>< 40</td><td>E</td><td>0.00</td></tr>
                                    </table>
                                </td>
                                <td style="width: 55%; vertical-align: top; text-align: left; padding-left: 20px;">
                                    <div style="font-size: 10.5pt;">
                                        Malang, {{ $group->exam_date ? \Carbon\Carbon::parse($group->exam_date)->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                                        {{ $dItem['peran'] }},<br>
                                        <br><br><br><br>
                                        <strong><u>{{ $dItem['dosen']?->nama_dosen ?? '( .............................................................. )' }}</u></strong><br>
                                        NIDN. {{ $dItem['dosen']?->nidn ?? '.....................................................' }}
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                @endforeach
            @endforeach

        {{-- ======================================================== --}}
        {{-- 4. SURAT KEPUTUSAN (SK) PEMBIMBING                       --}}
        {{-- ======================================================== --}}
        @else
            <div class="page" data-sheet="sheet-sk">
                <img src="{{ asset('kop.jpg') }}" class="kop-image" alt="Kop Surat FTT UNITRI">

                <div class="content-layer">
                    <div class="doc-title">SURAT KEPUTUSAN DEKAN FAKULTAS TEKNIK DAN TEKNOLOGI</div>
                    <div style="text-align: center; font-size: 10pt; margin-top: -10px; margin-bottom: 14px;">
                        Nomor: <span class="dispNomorSurat">{{ $group->nomor_surat ?: '.../TB- FTT /DL-120 /' . date('m/Y') }}</span>
                    </div>

                    <p style="text-align: center; font-weight: bold; margin-bottom: 12px;">
                        TENTANG<br>
                        PENETAPAN DOSEN PEMBIMBING DAN PENGUJI CAPSTONE DESIGN<br>
                        PROGRAM STUDI TEKNIK SIPIL TAHUN AKADEMIK {{ date('Y') }}/{{ date('Y')+1 }}
                    </p>

                    <p style="text-align: justify; text-indent: 28px; margin: 6px 0;">
                        Menetapkan susunan kelompok, dosen pembimbing, dan dosen penguji Capstone Design sebagai berikut:
                    </p>

                    <table class="meta-table" style="margin-left: 15px; width: 96%; margin-top: 8px;">
                        <tr>
                            <td style="width: 140px;">Nama Kelompok / Ketua</td>
                            <td style="width: 12px;">:</td>
                            <td><strong>{{ $group->leader?->name }} (NIM. {{ $group->leader?->nim ?? $group->leader?->identifier_number ?? '-' }})</strong></td>
                        </tr>
                        <tr>
                            <td>Anggota Kelompok</td>
                            <td>:</td>
                            <td>
                                @foreach($group->members->where('status', 'accepted') as $idx => $member)
                                    {{ $idx + 1 }}. {{ $member->student?->name }} (NIM. {{ $member->student?->nim ?? $member->student?->identifier_number ?? '-' }})@if(!$loop->last)<br>@endif
                                @endforeach
                            </td>
                        </tr>
                        <tr>
                            <td>Bidang Keahlian</td>
                            <td>:</td>
                            <td>{{ $group->expertise?->name ?? 'Teknik Sipil' }}</td>
                        </tr>
                        <tr>
                            <td>Judul Proyek</td>
                            <td>:</td>
                            <td style="text-align: justify;"><strong>{{ $group->title ?: '-' }}</strong></td>
                        </tr>
                        @if($group->project_location)
                        <tr>
                            <td>Lokasi Proyek</td>
                            <td>:</td>
                            <td>{{ $group->project_location }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td>Dosen Pembimbing</td>
                            <td>:</td>
                            <td><strong>{{ $group->supervisor?->nama_dosen ?? '-' }}</strong></td>
                        </tr>
                        <tr>
                            <td>Dosen Penguji</td>
                            <td>:</td>
                            <td><strong>{{ $group->examiner?->nama_dosen ?? '-' }}</strong></td>
                        </tr>
                    </table>

                    <div style="margin-top: 40px; float: right; width: 240px; font-size: 10.5pt;">
                        Ditetapkan di: Malang<br>
                        Pada tanggal: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                        Dekan Fakultas Teknik dan Teknologi,<br>
                        <br><br><br>
                        <strong><u>Dr. Ir. H. R. Bambang S., M.T.</u></strong><br>
                        NIP. 196508121992031002
                    </div>
                    <div style="clear: both;"></div>
                </div>
            </div>
        @endif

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