<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper(str_replace('-', ' ', $type)) }} - Semhas</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        body { font: 13px "Times New Roman", Times, serif; margin: 0; background: #e9ecef; color: #222; line-height: 1.55; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .document-page { position: relative; width: 210mm; min-height: 297mm; margin: 20px auto; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,.15); overflow: hidden; }
        .document-kop { position: absolute; top: 0; left: 0; width: 210mm; height: 297mm; z-index: 1; pointer-events: none; }
        .document-content { position: relative; z-index: 2; padding: 50mm 22mm 18mm; }
        h1 { font-size: 17px; text-transform: uppercase; text-align: center; margin-bottom: 4px; }
        .sub { text-align: center; color: #555; margin-bottom: 18px; }
        table { border-collapse: collapse; width: 100%; margin: 14px 0; }
        th, td { border: 1px solid #444; padding: 7px 10px; text-align: left; }
        th { background: #f3f4f6; width: 30%; }
        .box { border: 1px solid #444; padding: 12px; min-height: 90px; margin: 12px 0; }
        .signatures { display: flex; justify-content: space-between; text-align: center; margin-top: 48px; }
        .signatures div { width: 30%; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { background: #fff; } .document-page { width: 210mm; min-height: 297mm; margin: 0; box-shadow: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="position:fixed;z-index:9999;top:12px;right:12px;"><button onclick="window.print()">Cetak / Simpan PDF</button></div>
    @include('tugas_akhir.partials.print_page_open')

    <h1>
        @switch($type)
            @case('penilaian') Penilaian Seminar Hasil @break
            @case('daftar-hadir') Daftar Hadir Seminar Hasil @break
            @case('saran-rekomendasi') Saran dan Rekomendasi Seminar Hasil @break
            @case('berita-acara') Berita Acara Seminar Hasil @break
            @case('bukti-selesai') Bukti Penyelesaian Seminar Hasil @break
        @endswitch
    </h1>
    <div class="sub">Tahun Akademik: {{ $semhas->semester?->nama ?? '-' }}</div>

    <table>
        <tr><th>Nama Mahasiswa</th><td>{{ $semhas->mahasiswa?->nama_mahasiswa ?? '-' }}</td></tr>
        <tr><th>NIM</th><td>{{ $semhas->mahasiswa?->nim ?? '-' }}</td></tr>
        <tr><th>Judul</th><td>{{ $semhas->judul ?? '-' }}</td></tr>
        <tr><th>Pembimbing 1</th><td>{{ $semhas->p1?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Pembimbing 2</th><td>{{ $semhas->p2?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Tanggal / Ruangan</th><td>{{ $semhas->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $semhas->ruangan_ujian ? '/ ' . $semhas->ruangan_ujian : '' }}</td></tr>
    </table>

    @if(in_array($type, ['penilaian', 'berita-acara', 'bukti-selesai'], true))
        <table>
            <thead><tr><th>Penilai</th><th>Nilai</th><th>Catatan</th></tr></thead>
            <tbody>
                @foreach(['P1' => 'Pembimbing 1', 'P2' => 'Pembimbing 2'] as $code => $label)
                    @php $item = $semhas->penilaians->firstWhere('evaluator_role', $code); @endphp
                    <tr><td>{{ $label }}</td><td>{{ $item?->nilai ?? '-' }}</td><td>{{ $item?->catatan ?? '-' }}</td></tr>
                @endforeach
                <tr><th>Rata-rata Nilai Semhas</th><th colspan="2">{{ $semhas->averageScore() ?? '-' }}</th></tr>
            </tbody>
        </table>
    @endif

    @if(in_array($type, ['saran-rekomendasi', 'berita-acara'], true))
        <div class="box">
            <strong>Saran & Rekomendasi:</strong><br>
            {!! nl2br(e($semhas->saran_rekomendasi ?? 'Belum ada catatan saran/rekomendasi.')) !!}
        </div>
    @endif

    @if($type === 'daftar-hadir')
        <table>
            <thead><tr><th>No</th><th>Nama Peserta / Dosen</th><th>Peran</th><th>Tanda Tangan</th></tr></thead>
            <tbody>
                <tr><td>1</td><td>{{ $semhas->p1?->nama_dosen ?? '-' }}</td><td>Pembimbing 1</td><td></td></tr>
                <tr><td>2</td><td>{{ $semhas->p2?->nama_dosen ?? '-' }}</td><td>Pembimbing 2</td><td></td></tr>
                <tr><td>3</td><td>{{ $semhas->mahasiswa?->nama_mahasiswa ?? '-' }}</td><td>Mahasiswa Penyaji</td><td></td></tr>
                @for($i = 4; $i <= 8; $i++)
                    <tr><td>{{ $i }}</td><td></td><td>Peserta</td><td></td></tr>
                @endfor
            </tbody>
        </table>
    @endif

    @if($type === 'bukti-selesai')
        <p><strong>Dinyatakan SELESAI Seminar Hasil</strong> pada {{ $semhas->bukti_selesai_terbit_at?->format('d-m-Y H:i') ?? '-' }} (diterbitkan oleh Super Admin).</p>
    @endif

    <div class="signatures">
        <div>Pembimbing 1<br><br><br><br><strong>{{ $semhas->p1?->nama_dosen ?? '..................' }}</strong></div>
        <div>Pembimbing 2<br><br><br><br><strong>{{ $semhas->p2?->nama_dosen ?? '..................' }}</strong></div>
        <div>Kaprodi<br><br><br><br><strong>(____________________)</strong></div>
    </div>
    @include('tugas_akhir.partials.print_page_close')
</body>
</html>
