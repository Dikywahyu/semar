<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper(str_replace('-', ' ', $type)) }} - Sempro</title>
    <style>
        body { font: 13px Arial, sans-serif; max-width: 820px; margin: 28px auto; color: #222; line-height: 1.55; }
        h1 { font-size: 17px; text-transform: uppercase; text-align: center; margin-bottom: 4px; }
        .sub { text-align: center; color: #555; margin-bottom: 18px; }
        table { border-collapse: collapse; width: 100%; margin: 14px 0; }
        th, td { border: 1px solid #444; padding: 7px 10px; text-align: left; }
        th { background: #f3f4f6; width: 30%; }
        .signatures { display: flex; justify-content: space-between; text-align: center; margin-top: 48px; }
        .signatures div { width: 30%; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { margin: 8px; } }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()">Cetak / Simpan PDF</button></div>

    <h1>
        @switch($type)
            @case('sk') Surat Keputusan Pembimbing & Penguji Seminar Proposal @break
            @case('undangan') Undangan Ujian Seminar Proposal @break
            @case('ba-sempro') Berita Acara Pelaksanaan Seminar Proposal @break
            @case('ba-komprehensif') Berita Acara Ujian Komprehensif @break
        @endswitch
    </h1>
    <div class="sub">
        Tahun Akademik: {{ $sempro->semester?->nama ?? '-' }}
        @if($sempro->nomor_sk) · Nomor: {{ $sempro->nomor_sk }} @endif
    </div>

    <table>
        <tr><th>Nama Mahasiswa</th><td>{{ $sempro->mahasiswa?->nama_mahasiswa ?? '-' }}</td></tr>
        <tr><th>NIM</th><td>{{ $sempro->mahasiswa?->nim ?? '-' }}</td></tr>
        <tr><th>Program Studi</th><td>{{ $sempro->mahasiswa?->nama_program_studi ?? '-' }}</td></tr>
        <tr><th>Tema Keahlian</th><td>{{ $sempro->tema_keahlian }}</td></tr>
        <tr><th>Judul Proposal</th><td>{{ $sempro->judul ?? '-' }}</td></tr>
        <tr><th>Pembimbing 1 (P1)</th><td>{{ $sempro->p1?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Pembimbing 2 (P2)</th><td>{{ $sempro->p2?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Penguji (PU)</th><td>{{ $sempro->penguji?->nama_dosen ?? '-' }}</td></tr>
        @if($type !== 'sk')
            <tr><th>Tanggal & Waktu Ujian</th><td>{{ $sempro->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $sempro->waktu_ujian ? substr($sempro->waktu_ujian, 0, 5) : '' }}</td></tr>
            <tr><th>Ruangan Ujian</th><td>{{ $sempro->ruangan_ujian ?? '-' }}</td></tr>
        @endif
    </table>

    @if(in_array($type, ['ba-sempro', 'ba-komprehensif'], true))
        @php
            $scores = $type === 'ba-komprehensif' ? $sempro->penilaiansKomprehensif : $sempro->penilaiansPelaksanaan;
            $avg = $scores->isNotEmpty() ? number_format((float) $scores->avg('nilai'), 2) : 'Belum lengkap';
        @endphp
        <table>
            <thead>
                <tr><th>Penilai</th><th>Nilai</th><th>Catatan</th></tr>
            </thead>
            <tbody>
                @foreach(['P1' => 'Pembimbing 1', 'P2' => 'Pembimbing 2', 'PU' => 'Penguji'] as $code => $label)
                    @php $item = $scores->firstWhere('evaluator_role', $code); @endphp
                    <tr>
                        <td>{{ $label }}</td>
                        <td>{{ $item?->nilai ?? '-' }}</td>
                        <td>{{ $item?->catatan ?? '-' }}</td>
                    </tr>
                @endforeach
                <tr><th>Rata-rata</th><th colspan="2">{{ $avg }}</th></tr>
            </tbody>
        </table>
    @elseif($type === 'undangan')
        <p>Dengan hormat, mengharap kehadiran Bapak/Ibu Dosen Pembimbing dan Penguji pada pelaksanaan Ujian Seminar Proposal sesuai jadwal dan ruangan tersebut di atas.</p>
    @else
        <p>Surat Keputusan ini ditetapkan sebagai dasar pelaksanaan pembimbingan dan ujian Seminar Proposal pada semester aktif.</p>
    @endif

    <div class="signatures">
        <div>Pembimbing 1<br><br><br><br><strong>{{ $sempro->p1?->nama_dosen ?? '..................' }}</strong></div>
        <div>Pembimbing 2<br><br><br><br><strong>{{ $sempro->p2?->nama_dosen ?? '..................' }}</strong></div>
        <div>Penguji<br><br><br><br><strong>{{ $sempro->penguji?->nama_dosen ?? '..................' }}</strong></div>
    </div>
</body>
</html>
