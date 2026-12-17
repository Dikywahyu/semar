<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper(str_replace('-', ' ', $type)) }} - Sidang TA</title>
    <style>
        body { font: 13px Arial, sans-serif; max-width: 820px; margin: 28px auto; color: #222; line-height: 1.55; }
        h1 { font-size: 17px; text-transform: uppercase; text-align: center; margin-bottom: 4px; }
        .sub { text-align: center; color: #555; margin-bottom: 18px; }
        table { border-collapse: collapse; width: 100%; margin: 14px 0; }
        th, td { border: 1px solid #444; padding: 7px 10px; text-align: left; }
        th { background: #f3f4f6; width: 30%; }
        .box { border: 1px solid #444; padding: 14px; min-height: 120px; margin: 14px 0; }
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
            @case('sk') Surat Keputusan Sidang Tugas Akhir @break
            @case('berita-acara') Berita Acara Sidang Tugas Akhir @break
            @case('nilai-sidang') Lembar Nilai Sidang Tugas Akhir @break
            @case('permintaan-revisi') Lembar Permintaan Revisi Tugas Akhir @break
            @case('pernyataan-kesediaan') Surat Pernyataan Kesediaan Menguji / Membimbing Tugas Akhir @break
        @endswitch
    </h1>
    <div class="sub">
        Tahun Akademik: {{ $sidang->semester?->nama ?? '-' }}
        @if($sidang->nomor_sk) · Nomor SK: {{ $sidang->nomor_sk }} @endif
    </div>

    <table>
        <tr><th>Nama Mahasiswa</th><td>{{ $sidang->mahasiswa?->nama_mahasiswa ?? '-' }}</td></tr>
        <tr><th>NIM</th><td>{{ $sidang->mahasiswa?->nim ?? '-' }}</td></tr>
        <tr><th>Program Studi</th><td>{{ $sidang->mahasiswa?->nama_program_studi ?? '-' }}</td></tr>
        <tr><th>Judul Tugas Akhir</th><td>{{ $sidang->judul ?? '-' }}</td></tr>
        <tr><th>Pembimbing 1</th><td>{{ $sidang->p1?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Pembimbing 2</th><td>{{ $sidang->p2?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Penguji</th><td>{{ $sidang->penguji?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Jadwal & Ruangan</th><td>{{ $sidang->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $sidang->waktu_ujian ? substr($sidang->waktu_ujian, 0, 5) : '' }} {{ $sidang->ruangan_ujian ? '— ' . $sidang->ruangan_ujian : '' }}</td></tr>
    </table>

    @if($type === 'nilai-sidang' || $type === 'berita-acara')
        <table>
            <thead><tr><th>Penilai</th><th>Nama Dosen</th><th>Nilai</th><th>Catatan</th></tr></thead>
            <tbody>
                @foreach(['P1' => ['Pembimbing 1', $sidang->p1?->nama_dosen], 'P2' => ['Pembimbing 2', $sidang->p2?->nama_dosen], 'PU' => ['Penguji', $sidang->penguji?->nama_dosen]] as $code => [$label, $nama])
                    @php $item = $sidang->penilaians->firstWhere('evaluator_role', $code); @endphp
                    <tr><td>{{ $label }}</td><td>{{ $nama ?? '-' }}</td><td>{{ $item?->nilai ?? '-' }}</td><td>{{ $item?->catatan ?? '-' }}</td></tr>
                @endforeach
                <tr><th colspan="2">Rata-rata</th><th colspan="2">{{ $sidang->penilaians->isNotEmpty() ? number_format((float) $sidang->penilaians->avg('nilai'), 2) : '-' }}</th></tr>
            </tbody>
        </table>
    @elseif($type === 'permintaan-revisi')
        <div class="box">
            <strong>Daftar Permintaan Revisi Penguji / Pembimbing:</strong><br><br>
            1. __________________________________________________________________<br><br>
            2. __________________________________________________________________<br><br>
            3. __________________________________________________________________
        </div>
    @elseif($type === 'pernyataan-kesediaan')
        <p>Yang bertanda tangan di bawah ini menyatakan bersedia melaksanakan proses pembimbingan dan pengujian Sidang Tugas Akhir mahasiswa tersebut di atas sesuai jadwal yang telah ditetapkan.</p>
    @endif

    <div class="signatures">
        <div>Pembimbing 1<br><br><br><br><strong>{{ $sidang->p1?->nama_dosen ?? '..................' }}</strong></div>
        <div>Pembimbing 2<br><br><br><br><strong>{{ $sidang->p2?->nama_dosen ?? '..................' }}</strong></div>
        <div>Penguji<br><br><br><br><strong>{{ $sidang->penguji?->nama_dosen ?? '..................' }}</strong></div>
    </div>
</body>
</html>
