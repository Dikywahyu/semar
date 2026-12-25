<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper(str_replace('-', ' ', $type)) }} - Sempro</title>
    <style>
        body { font: 12.5px "Times New Roman", Times, serif; max-width: 820px; margin: 24px auto; color: #111; line-height: 1.45; }
        .sheet { margin-bottom: 36px; }
        .sheet.page-break { page-break-after: always; }
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 16px; }
        .kop .yayasan { font-size: 11px; font-weight: bold; letter-spacing: .04em; text-transform: uppercase; }
        .kop .univ { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .kop .fak { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .kop .prodi { font-size: 12px; font-weight: bold; text-transform: uppercase; }
        h1 { font-size: 14.5px; text-transform: uppercase; text-align: center; margin: 12px 0 6px; text-decoration: underline; }
        .sub { text-align: center; font-size: 12px; margin-bottom: 14px; }
        table.bio { width: 100%; border-collapse: collapse; margin: 8px 0 12px; }
        table.bio td { padding: 3px 6px; vertical-align: top; }
        table.bio td.lbl { width: 24%; font-weight: bold; }
        table.bio td.sep { width: 2%; }
        table.grid { border-collapse: collapse; width: 100%; margin: 10px 0 14px; }
        table.grid th, table.grid td { border: 1px solid #222; padding: 6px 8px; text-align: left; }
        table.grid th { background: #f3f4f6; text-align: center; }
        table.konversi { border-collapse: collapse; width: 55%; margin-top: 14px; font-size: 11px; }
        table.konversi th, table.konversi td { border: 1px solid #333; padding: 3px 6px; text-align: center; }
        .signatures { display: flex; justify-content: space-between; text-align: center; margin-top: 32px; }
        .signatures div { width: 32%; }
        .right-sign { text-align: right; margin-top: 24px; }
        .right-sign .inner { display: inline-block; text-align: center; min-width: 240px; }
        .no-print { margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font-family: Arial, sans-serif; font-size: 12px; }
        .no-print a, .no-print button { padding: 5px 10px; border: 1px solid #ccc; background: #f8f9fa; color: #222; text-decoration: none; border-radius: 4px; cursor: pointer; }
        .no-print a.active { background: #0d6efd; color: #fff; border-color: #0d6efd; }
        @media print { .no-print { display: none; } body { margin: 8px 16px; } .sheet { margin-bottom: 0; } }
    </style>
</head>
<body>
    @php
        $activeSessions = \App\Services\TugasAkhir\TaScheduleService::activeSessions();
        $sesiLabel = $activeSessions[$sempro->sesi_ujian]['start'] ?? ($sempro->waktu_ujian ? substr($sempro->waktu_ujian, 0, 5) : '-');
        $sesiEnd = $activeSessions[$sempro->sesi_ujian]['end'] ?? '';
        $waktuTeks = $sesiEnd ? "{$sesiLabel} – {$sesiEnd} WIB" : $sesiLabel;
        $prodiName = $sempro->mahasiswa?->nama_program_studi ?: 'Teknik Sipil';
        $pelaksanaanScores = $sempro->penilaiansPelaksanaan;
        $kompreScores = $sempro->penilaiansKomprehensif;
        $avgSempro = $pelaksanaanScores->isNotEmpty() ? round((float) $pelaksanaanScores->avg('nilai'), 2) : null;
        $avgKompre = $kompreScores->isNotEmpty() ? round((float) $kompreScores->avg('nilai'), 2) : null;
        $convSempro = \App\Services\TugasAkhir\TaScheduleService::convertScore($avgSempro);
        $convKompre = \App\Services\TugasAkhir\TaScheduleService::convertScore($avgKompre);

        $allEvaluators = [
            'p1' => ['role' => 'Pembimbing I', 'name' => $sempro->p1?->nama_dosen ?? '........................'],
            'p2' => ['role' => 'Pembimbing II', 'name' => $sempro->p2?->nama_dosen ?? '........................'],
            'pu' => ['role' => 'Penguji', 'name' => $sempro->penguji?->nama_dosen ?? '........................'],
        ];
        $penilaiKey = strtolower((string) ($penilai ?? ''));
        $targetEvaluators = array_key_exists($penilaiKey, $allEvaluators)
            ? [$penilaiKey => $allEvaluators[$penilaiKey]]
            : $allEvaluators;
        $isMultiSheet = in_array($type, ['penilaian-sempro', 'nilai-kompre'], true);
    @endphp

    <div class="no-print">
        <button onclick="window.print()"><strong>Cetak / Simpan PDF</strong></button>
        @if($isMultiSheet)
            <span>Pilih Lembar:</span>
            <a href="{{ route('ta.sempro.print', [$sempro, $type]) }}" class="{{ $penilaiKey === '' ? 'active' : '' }}">Semua (3 Lembar Terpisah)</a>
            <a href="{{ route('ta.sempro.print', [$sempro, $type, 'penilai' => 'p1']) }}" class="{{ $penilaiKey === 'p1' ? 'active' : '' }}">Lembar Pembimbing I</a>
            <a href="{{ route('ta.sempro.print', [$sempro, $type, 'penilai' => 'p2']) }}" class="{{ $penilaiKey === 'p2' ? 'active' : '' }}">Lembar Pembimbing II</a>
            <a href="{{ route('ta.sempro.print', [$sempro, $type, 'penilai' => 'pu']) }}" class="{{ $penilaiKey === 'pu' ? 'active' : '' }}">Lembar Penguji</a>
        @endif
    </div>

    @if($isMultiSheet)
        @foreach($targetEvaluators as $evalInfo)
            <div class="sheet {{ !$loop->last ? 'page-break' : '' }}">
                <div class="kop">
                    <div class="yayasan">YAYASAN BINA PATRIA NUSANTARA</div>
                    <div class="univ">UNIVERSITAS TRIBHUWANA TUNGGADEWI MALANG</div>
                    <div class="fak">FAKULTAS TEKNIK DAN TEKNOLOGI</div>
                    <div class="prodi">PROGRAM STUDI TEKNIK SIPIL</div>
                </div>

                <h1>
                    {{ $type === 'penilaian-sempro' ? 'PENILAIAN PELAKSANAAN SEMINAR PROPOSAL' : 'NILAI KOMPREHENSIF' }}
                </h1>

                @if($type === 'penilaian-sempro')
                    <p>Berdasarkan hasil Seminar Proposal yang telah dilaksanakan oleh mahasiswa tersebut di bawah ini:</p>
                @endif

                <table class="bio">
                    <tr><td class="lbl">Nama</td><td class="sep">:</td><td>{{ $sempro->mahasiswa?->nama_mahasiswa ?? '-' }}</td></tr>
                    <tr><td class="lbl">NIM</td><td class="sep">:</td><td>{{ $sempro->mahasiswa?->nim ?? '-' }}</td></tr>
                    <tr><td class="lbl">Program Studi</td><td class="sep">:</td><td>{{ $prodiName }}</td></tr>
                    <tr><td class="lbl">Judul</td><td class="sep">:</td><td>{{ $sempro->judul ?? $sempro->tema_keahlian }}</td></tr>
                </table>

                @if($type === 'penilaian-sempro')
                    <p>maka dapat dilakukan penilaian sebagai berikut:</p>
                    <table class="grid">
                        <thead><tr><th style="width:8%;">No.</th><th>Komponen</th><th style="width:22%;">Nilai Akhir</th></tr></thead>
                        <tbody>
                            <tr><td style="text-align:center;">1.</td><td>Penulisan Makalah</td><td></td></tr>
                            <tr><td style="text-align:center;">2.</td><td>Presentasi Makalah</td><td></td></tr>
                            <tr><td style="text-align:center;">3.</td><td>Menjawab Pertanyaan</td><td></td></tr>
                            <tr><th colspan="2">Rata – rata nilai</th><td></td></tr>
                        </tbody>
                    </table>
                    <p>Demikian untuk diketahui oleh pihak-pihak terkait dan digunakan dengan sebaik-baiknya.</p>
                @else
                    <p><strong>Kelompok Bidang Keahlian:</strong> *Struktur / Keairan / Manajemen Konstruksi / Kons. Jalan Raya / Tanah dan Bahan Material
                        @if($sempro->bidang_keahlian_kompre) (Dipilih: <strong>{{ $sempro->bidang_keahlian_kompre }}</strong>) @endif
                    </p>
                    <table class="grid">
                        <thead><tr><th style="width:8%;">No.</th><th>Penilaian</th><th style="width:15%;">Angka</th><th style="width:15%;">Huruf</th></tr></thead>
                        <tbody>
                            <tr><td style="text-align:center;">1.</td><td>Konsep Dasar</td><td></td><td></td></tr>
                            <tr><td style="text-align:center;">2.</td><td>Persamaan-persamaan, Formula atau rumus-rumus</td><td></td><td></td></tr>
                            <tr><td style="text-align:center;">3.</td><td>Aplikasi Konsep Dasar dan Rumus, serta pemecahan masalah</td><td></td><td></td></tr>
                            <tr><td style="text-align:center;">4.</td><td>Aplikasi pada Perencanaan dan atau Penelitian</td><td></td><td></td></tr>
                            <tr><th colspan="2">TOTAL RATA-RATA</th><td></td><td></td></tr>
                        </tbody>
                    </table>
                @endif

                <div class="right-sign">
                    <div class="inner">
                        Malang, ………………………<br>
                        {{ $evalInfo['role'] }},<br><br><br><br>
                        <strong>{{ $evalInfo['name'] }}</strong>
                    </div>
                </div>

                <table class="konversi">
                    <thead><tr><th>Nilai Angka</th><th>Nilai Huruf</th><th>Bobot</th></tr></thead>
                    <tbody>
                        <tr><td>&gt;80–100</td><td>A</td><td>4,0</td></tr>
                        <tr><td>&gt;75–80</td><td>B+</td><td>3,5</td></tr>
                        <tr><td>&gt;69–75</td><td>B</td><td>3,0</td></tr>
                        <tr><td>&gt;60–69</td><td>C+</td><td>2,5</td></tr>
                        <tr><td>&gt;55–60</td><td>C</td><td>2,0</td></tr>
                        <tr><td>&gt;50–55</td><td>D+</td><td>1,5</td></tr>
                        <tr><td>&gt;44–49</td><td>D</td><td>1,0</td></tr>
                        <tr><td>0–44</td><td>E</td><td>0</td></tr>
                    </tbody>
                </table>
            </div>
        @endforeach
    @else
        <div class="sheet">
            <div class="kop">
                <div class="yayasan">YAYASAN BINA PATRIA NUSANTARA</div>
                <div class="univ">UNIVERSITAS TRIBHUWANA TUNGGADEWI MALANG</div>
                <div class="fak">FAKULTAS TEKNIK DAN TEKNOLOGI</div>
                <div class="prodi">PROGRAM STUDI TEKNIK SIPIL</div>
            </div>

            <h1>
                @switch($type)
                    @case('sk') SURAT KEPUTUSAN PEMBIMBING DAN PENGUJI SEMINAR PROPOSAL @break
                    @case('undangan') UNDANGAN UJIAN SEMINAR PROPOSAL @break
                    @case('ba-sempro') BERITA ACARA SEMINAR PROPOSAL @break
                    @case('kesepakatan-sempro') KESEPAKATAN BERSAMA SEMINAR PROPOSAL @break
                    @case('ba-komprehensif') BERITA ACARA KOMPREHENSIF @break
                @endswitch
            </h1>
            @if($sempro->nomor_sk && in_array($type, ['sk', 'undangan'], true))
                <div class="sub">Nomor: {{ $sempro->nomor_sk }} · Tahun Akademik {{ $sempro->semester?->nama ?? '-' }}</div>
            @endif

            @if($type === 'ba-sempro')
                <p>Penyelenggaraan Seminar Proposal dari Mahasiswa:</p>
            @elseif($type === 'ba-komprehensif')
                <p>Penyelenggaraan Komprehensif dari Mahasiswa:</p>
            @endif

            <table class="bio">
                <tr><td class="lbl">Nama</td><td class="sep">:</td><td>{{ $sempro->mahasiswa?->nama_mahasiswa ?? '-' }}</td></tr>
                <tr><td class="lbl">NIM</td><td class="sep">:</td><td>{{ $sempro->mahasiswa?->nim ?? '-' }}</td></tr>
                <tr><td class="lbl">Program Studi</td><td class="sep">:</td><td>{{ $prodiName }}</td></tr>
                <tr><td class="lbl">Judul</td><td class="sep">:</td><td>{{ $sempro->judul ?? $sempro->tema_keahlian }}</td></tr>
                <tr><td class="lbl">Pembimbing 1</td><td class="sep">:</td><td>{{ $sempro->p1?->nama_dosen ?? '-' }}</td></tr>
                <tr><td class="lbl">Pembimbing 2</td><td class="sep">:</td><td>{{ $sempro->p2?->nama_dosen ?? '-' }}</td></tr>
                <tr><td class="lbl">Penguji</td><td class="sep">:</td><td>{{ $sempro->penguji?->nama_dosen ?? '-' }}</td></tr>
                @if(in_array($type, ['undangan', 'ba-sempro', 'ba-komprehensif'], true))
                    <tr><td class="lbl">Hari / Tanggal</td><td class="sep">:</td><td>{{ $sempro->tanggal_ujian?->format('d-m-Y') ?? '-' }}</td></tr>
                    <tr><td class="lbl">Pukul</td><td class="sep">:</td><td>{{ $waktuTeks }}</td></tr>
                    <tr><td class="lbl">Ruang</td><td class="sep">:</td><td>{{ $sempro->ruangan_ujian ?? '-' }}</td></tr>
                @endif
            </table>

            @if($type === 'ba-sempro')
                <p>dengan hasil mahasiswa tersebut di atas dinyatakan <strong>LULUS / TIDAK LULUS *)</strong></p>
                <p><strong>NILAI :</strong> {{ $avgSempro !== null ? "{$avgSempro} ({$convSempro['huruf']})" : '........................' }} <em>(rata-rata nilai Penguji, Pembimbing I dan Pembimbing II)</em></p>
                <p>Demikian berita acara ini dibuat untuk digunakan dengan sebaik-baiknya.</p>
                <div class="right-sign">
                    <div class="inner">
                        Malang, ……………………..<br>
                        Pembimbing I,<br><br><br><br>
                        <strong>{{ $sempro->p1?->nama_dosen ?? '........................' }}</strong>
                    </div>
                </div>
            @elseif($type === 'kesepakatan-sempro')
                <table class="grid">
                    <thead><tr><th style="width:8%;">No</th><th>Catatan Kesepakatan / Masukan Seminar Proposal</th></tr></thead>
                    <tbody>
                        @for($i = 1; $i <= 10; $i++)
                            <tr><td style="text-align:center;height:22px;">{{ $i }}.</td><td></td></tr>
                        @endfor
                    </tbody>
                </table>
                <div style="text-align:right;margin-bottom:8px;">Malang, ……………………</div>
                <div class="signatures">
                    <div>Pembimbing I<br><br><br><br><strong>{{ $sempro->p1?->nama_dosen ?? '..................' }}</strong></div>
                    <div>Pembimbing II<br><br><br><br><strong>{{ $sempro->p2?->nama_dosen ?? '..................' }}</strong></div>
                    <div>Penguji,<br><br><br><br><strong>{{ $sempro->penguji?->nama_dosen ?? '..................' }}</strong></div>
                </div>
                <table class="grid" style="margin-top:20px;">
                    <thead><tr><th style="width:8%;">NO</th><th>Nama Dosen</th><th style="width:26%;">Tanggal Selesai Revisi</th><th style="width:24%;">Tanda Tangan</th></tr></thead>
                    <tbody>
                        <tr><td style="text-align:center;height:28px;">1.</td><td>{{ $sempro->p1?->nama_dosen }}</td><td></td><td></td></tr>
                        <tr><td style="text-align:center;height:28px;">2.</td><td>{{ $sempro->p2?->nama_dosen }}</td><td></td><td></td></tr>
                        <tr><td style="text-align:center;height:28px;">3.</td><td>{{ $sempro->penguji?->nama_dosen }}</td><td></td><td></td></tr>
                    </tbody>
                </table>
            @elseif($type === 'ba-komprehensif')
                <p>Dinyatakan <strong>LULUS</strong> dengan nilai <strong>{{ $avgKompre !== null ? "{$avgKompre} ({$convKompre['huruf']})" : '________' }}</strong> / <strong>TIDAK LULUS</strong> Komprehensif sebagai salah satu syarat kelulusan menempuh Strata – 1 Program Studi Teknik Sipil Fakultas Teknik dan Teknologi Universitas Tribhuwana Tunggadewi Malang.</p>
                <p>Demikian berita acara ini dibuat untuk digunakan dengan sebaik-baiknya.</p>
                <div class="right-sign">
                    <div class="inner">
                        Malang, ……………………..<br>
                        Pembimbing I,<br><br><br><br>
                        <strong>{{ $sempro->p1?->nama_dosen ?? '........................' }}</strong>
                    </div>
                </div>
            @elseif($type === 'undangan')
                <p>Dengan hormat, mengharap kehadiran Bapak/Ibu Dosen Pembimbing dan Penguji pada pelaksanaan Ujian Seminar Proposal sesuai jadwal dan ruangan tersebut di atas.</p>
                <div class="signatures">
                    <div>Pembimbing 1<br><br><br><br><strong>{{ $sempro->p1?->nama_dosen ?? '..................' }}</strong></div>
                    <div>Pembimbing 2<br><br><br><br><strong>{{ $sempro->p2?->nama_dosen ?? '..................' }}</strong></div>
                    <div>Penguji<br><br><br><br><strong>{{ $sempro->penguji?->nama_dosen ?? '..................' }}</strong></div>
                </div>
            @else
                <p>Surat Keputusan ini ditetapkan sebagai dasar pelaksanaan pembimbingan dan ujian Seminar Proposal pada semester aktif.</p>
                <div class="signatures">
                    <div>Pembimbing 1<br><br><br><br><strong>{{ $sempro->p1?->nama_dosen ?? '..................' }}</strong></div>
                    <div>Pembimbing 2<br><br><br><br><strong>{{ $sempro->p2?->nama_dosen ?? '..................' }}</strong></div>
                    <div>Penguji<br><br><br><br><strong>{{ $sempro->penguji?->nama_dosen ?? '..................' }}</strong></div>
                </div>
            @endif

            @if(in_array($type, ['ba-sempro', 'ba-komprehensif'], true))
                <table class="konversi">
                    <thead><tr><th>Nilai Angka</th><th>Nilai Huruf</th><th>Bobot</th></tr></thead>
                    <tbody>
                        <tr><td>&gt;80–100</td><td>A</td><td>4,0</td></tr>
                        <tr><td>&gt;75–80</td><td>B+</td><td>3,5</td></tr>
                        <tr><td>&gt;69–75</td><td>B</td><td>3,0</td></tr>
                        <tr><td>&gt;60–69</td><td>C+</td><td>2,5</td></tr>
                        <tr><td>&gt;55–60</td><td>C</td><td>2,0</td></tr>
                        <tr><td>&gt;50–55</td><td>D+</td><td>1,5</td></tr>
                        <tr><td>&gt;44–49</td><td>D</td><td>1,0</td></tr>
                        <tr><td>0–44</td><td>E</td><td>0</td></tr>
                    </tbody>
                </table>
            @endif
        </div>
    @endif
</body>
</html>
