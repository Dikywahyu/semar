<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        body { font-family: "Times New Roman", Times, serif; font-size: 12px; color: #222; margin: 0; background: #e9ecef; }
        .document-page { position: relative; width: 210mm; min-height: 297mm; margin: 20px auto; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,.15); overflow: hidden; }
        .document-kop { position: absolute; top: 0; left: 0; width: 210mm; height: 297mm; z-index: 1; pointer-events: none; }
        .document-content { position: relative; z-index: 2; padding: 50mm 22mm 18mm; }
        h2 { margin: 0 0 4px; font-size: 16px; }
        .meta { color: #555; margin-bottom: 14px; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #444; padding: 6px 8px; text-align: left; }
        th { background: #f1f3f5; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print { display: none; } body { background: #fff; } .document-page { width: 210mm; min-height: 297mm; margin: 0; box-shadow: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="position:fixed;z-index:9999;top:12px;right:12px;">
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
    @include('tugas_akhir.partials.print_page_open')
    <h2>{{ $title }}</h2>
    <div class="meta">Semester: {{ $semester?->nama ?? '-' }} | Dicetak: {{ now()->format('d-m-Y H:i') }}</div>
    <table>
        <thead>
            <tr>
                @foreach($headings as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) }}" style="text-align:center;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
    @include('tugas_akhir.partials.print_page_close')
</body>
</html>
