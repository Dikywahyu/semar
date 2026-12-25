<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper(str_replace('-', ' ', $type)) }} - Sidang TA</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        body { font: 12.5px "Times New Roman", Times, serif; margin: 0; background: #e9ecef; color: #111; line-height: 1.5; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .document-page { position: relative; width: 210mm; min-height: 297mm; margin: 20px auto; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,.15); overflow: hidden; }
        .document-kop { position: absolute; top: 0; left: 0; width: 210mm; height: 297mm; z-index: 1; pointer-events: none; }
        .document-content { position: relative; z-index: 2; padding: 50mm 22mm 18mm; }
        h1 { font-size: 15px; text-transform: uppercase; text-align: center; margin: 12px 0 4px; text-decoration: underline; }
        .sub { text-align: center; color: #444; margin-bottom: 14px; font-size: 12px; }
        table { border-collapse: collapse; width: 100%; margin: 12px 0; }
        th, td { border: 1px solid #333; padding: 6px 9px; text-align: left; }
        th { background: #f3f4f6; width: 30%; }
        .box { border: 1px solid #333; padding: 12px; min-height: 120px; margin: 12px 0; }
        .signatures { display: flex; justify-content: space-between; text-align: center; margin-top: 40px; }
        .signatures div { width: 32%; }
        .draft-note { background: #fff3cd; border: 1px solid #ffc107; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 11px; margin-bottom: 12px; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print, .draft-note { display: none; } body { background: #fff; } .document-page { width: 210mm; min-height: 297mm; margin: 0; box-shadow: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="position:fixed;z-index:9999;top:12px;right:12px;"><button onclick="window.print()">Cetak / Simpan PDF</button></div>
    <div class="draft-note">
        <strong>Catatan:</strong> Template resmi Sidang Tugas Akhir masih dalam proses finalisasi. Dokumen ini otomatis terisi biodata mahasiswa, Pembimbing 1, Pembimbing 2, dan Penguji.
    </div>

    @include('tugas_akhir.partials.print_page_open')

    @php
        $activeSessions = \App\Services\TugasAkhir\TaScheduleService::activeSessions();
        $sesi = $sidang->sesi_ujian ? ($activeSessions[$sidang->sesi_ujian]['label'] ?? '') : ($sidang->waktu_ujian ? substr($sidang->waktu_ujian, 0, 5) : '-');
    @endphp

    <h1>
        @switch($type)
            @case('sk') Surat Keputusan Sidang Tugas Akhir @break
            @case('berita-acara') Berita Acara Sidang Tugas Akhir @break
            @case('nilai-sidang') Lembar Nilai Sidang Tugas Akhir @break
            @case('nilai-luaran') Lembar Nilai Luaran Tugas Akhir @break
            @case('permintaan-revisi') Lembar Permintaan Revisi Tugas Akhir @break
            @case('pernyataan-kesediaan-revisi')
            @case('pernyataan-kesediaan') Surat Pernyataan Kesediaan Revisi Tugas Akhir @break
        @endswitch
    </h1>
    <div class="sub">
        Tahun Akademik: {{ $sidang->semester?->nama ?? '-' }}
        @if($sidang->nomor_sk) · Nomor SK: {{ $sidang->nomor_sk }} @endif
    </div>

    <table>
        <tr><th>Nama Mahasiswa</th><td>{{ $sidang->mahasiswa?->nama_mahasiswa ?? '-' }}</td></tr>
        <tr><th>NIM</th><td>{{ $sidang->mahasiswa?->nim ?? '-' }}</td></tr>
        <tr><th>Program Studi</th><td>{{ $sidang->mahasiswa?->nama_program_studi ?? 'Teknik Sipil' }}</td></tr>
        <tr><th>Judul Tugas Akhir</th><td>{{ $sidang->judul ?? '-' }}</td></tr>
        <tr><th>Pembimbing 1</th><td>{{ $sidang->p1?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Pembimbing 2</th><td>{{ $sidang->p2?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Penguji</th><td>{{ $sidang->penguji?->nama_dosen ?? '-' }}</td></tr>
        <tr><th>Jadwal & Ruangan</th><td>{{ $sidang->tanggal_ujian?->format('d-m-Y') ?? '-' }} · {{ $sesi }} {{ $sidang->ruangan_ujian ? '· ' . $sidang->ruangan_ujian : '' }}</td></tr>
    </table>

    @if(in_array($type, ['nilai-sidang', 'nilai-luaran', 'berita-acara'], true))
        @php
            $scoreList = $type === 'nilai-luaran' ? $sidang->penilaiansLuaran : $sidang->penilaiansUjian;
        @endphp
        <table>
            <thead><tr><th>Penilai</th><th>Nama Dosen</th><th>Nilai</th><th>Catatan</th></tr></thead>
            <tbody>
                @foreach(['P1' => ['Pembimbing 1', $sidang->p1?->nama_dosen], 'P2' => ['Pembimbing 2', $sidang->p2?->nama_dosen], 'PU' => ['Penguji', $sidang->penguji?->nama_dosen]] as $code => [$label, $nama])
                    @php $item = $scoreList->firstWhere('evaluator_role', $code); @endphp
                    <tr><td>{{ $label }}</td><td>{{ $nama ?? '-' }}</td><td>{{ $item?->nilai ?? '' }}</td><td>{{ $item?->catatan ?? '' }}</td></tr>
                @endforeach
                <tr><th colspan="2">Rata-rata</th><th colspan="2">{{ $scoreList->isNotEmpty() ? number_format((float) $scoreList->avg('nilai'), 2) : '' }}</th></tr>
            </tbody>
        </table>
    @elseif($type === 'permintaan-revisi')
        <div class="box">
            <strong>Daftar Permintaan Revisi Penguji / Pembimbing:</strong><br><br>
            1. __________________________________________________________________<br><br>
            2. __________________________________________________________________<br><br>
            3. __________________________________________________________________
        </div>
    @elseif(in_array($type, ['pernyataan-kesediaan', 'pernyataan-kesediaan-revisi'], true))
        <p>Yang bertanda tangan di bawah ini menyatakan bersedia menyelesaikan revisi Tugas Akhir sesuai saran Pembimbing 1, Pembimbing 2, dan Penguji dalam batas waktu yang telah ditetapkan.</p>
    @endif

    <div class="signatures">
        <div>Pembimbing 1<br><br><br><br><strong>{{ $sidang->p1?->nama_dosen ?? '..................' }}</strong></div>
        <div>Pembimbing 2<br><br><br><br><strong>{{ $sidang->p2?->nama_dosen ?? '..................' }}</strong></div>
        <div>Penguji<br><br><br><br><strong>{{ $sidang->penguji?->nama_dosen ?? '..................' }}</strong></div>
    </div>
    @include('tugas_akhir.partials.print_page_close')
</body>
</html>
