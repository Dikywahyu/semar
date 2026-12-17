@extends('layouts.app')

@section('title', 'Sidang Tugas Akhir / Skripsi')

@include('tugas_akhir.partials.select2_datatable_scripts')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Sidang Tugas Akhir / Skripsi</h3>
                <span class="badge {{ $viewMode === 'student' ? 'bg-info text-white' : 'bg-dark text-white' }} rounded-pill" style="color: #ffffff !important;">
                    {{ $viewMode === 'student' ? 'Tampilan Mahasiswa' : 'Panel Dosen & Admin' }}
                </span>
            </div>
            <div class="text-muted">Semester Aktif: <strong>{{ $ctx['semester']?->nama ?? 'Belum ditetapkan' }}</strong></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($isManager)
                @if($viewMode === 'student')
                    <a href="{{ route('ta.sidang.admin') }}" class="btn btn-sm btn-outline-dark">
                        <i class="ti ti-layout-dashboard me-1"></i> Buka Panel Dosen & Admin
                    </a>
                @else
                    <a href="{{ route('ta.sidang.student') }}" class="btn btn-sm btn-outline-info">
                        <i class="ti ti-user me-1"></i> Tampilan Mahasiswa (Act As)
                    </a>
                @endif
            @endif
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                <i class="ti ti-shield-check me-1"></i> Role: {{ $ctx['primary_role_label'] }}
            </span>
        </div>
    </div>

    @include('tugas_akhir.partials.alerts')
    @if($viewMode === 'student')
        @include('tugas_akhir.partials.act_as_banner')
    @endif

    @if(!$ctx['semester'])
        <div class="alert alert-warning rounded-4">Semester aktif belum ditetapkan oleh admin.</div>
    @else
        {{-- ================= WORKSPACE MAHASISWA / MODE ACT AS ================= --}}
        @if($viewMode === 'student')
            @if(!$ctx['mahasiswa'])
                <div class="alert alert-info rounded-4">
                    <i class="ti ti-info-circle me-1"></i> Pilih mahasiswa pada dropdown <strong>Bertindak Sebagai Mahasiswa</strong> di atas untuk membuka tampilan mahasiswa.
                </div>
            @else
            @php
                $steps = $mySidang ? $mySidang->roadmapSteps() : \App\Models\TugasAkhir\TaSempro::resolveStepStates([
                    ['title' => 'Syarat & Draft TA', 'subtitle' => 'SS Semhas, Artikel, Draft', 'done' => false],
                    ['title' => 'ACC Pembimbing', 'subtitle' => 'Persetujuan P1 & P2', 'done' => false],
                    ['title' => 'Verifikasi & Jadwal', 'subtitle' => 'Admin & Siap Ujian', 'done' => false],
                    ['title' => 'Pelaksanaan & Berkas', 'subtitle' => 'Luaran, Final PDF, Kartu Puas', 'done' => false],
                    ['title' => 'Selesai Sidang TA', 'subtitle' => 'ACC P1, P2 & Penguji', 'done' => false],
                ]);
            @endphp

            @include('tugas_akhir.partials.roadmap', ['steps' => $steps])

            <div class="row g-4 mb-4">
                {{-- Tahap Awal --}}
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-3"><i class="ti ti-file-upload me-2 text-primary"></i>Tahap Awal: Persyaratan Sidang TA</h5>
                            <form method="POST" action="{{ route('ta.sidang.initial.store') }}" enctype="multipart/form-data" class="row g-3">
                                @csrf
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Judul Tugas Akhir / Skripsi</label>
                                    <input type="text" name="judul" class="form-control" value="{{ old('judul', $mySidang?->judul) }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">SS Hasil Semhas</label>
                                    <input type="file" name="ss_semhas" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                                    @if($mySidang?->ss_semhas_path)<a class="small" href="{{ route('ta.file', ['path' => $mySidang->ss_semhas_path]) }}" target="_blank">Lihat File</a>@endif
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Bukti Submit Artikel</label>
                                    <input type="file" name="bukti_artikel" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                                    @if($mySidang?->bukti_artikel_path)<a class="small" href="{{ route('ta.file', ['path' => $mySidang->bukti_artikel_path]) }}" target="_blank">Lihat File</a>@endif
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Draft Tugas Akhir (PDF)</label>
                                    <input type="file" name="draft_ta" class="form-control form-control-sm" accept=".pdf" required>
                                    @if($mySidang?->draft_ta_path)<a class="small" href="{{ route('ta.file', ['path' => $mySidang->draft_ta_path]) }}" target="_blank">Lihat File</a>@endif
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Berkas Awal</button>
                                </div>
                            </form>

                            @if($mySidang)
                                <hr>
                                <div class="small">
                                    <div><strong>Status:</strong> <span class="badge bg-primary">{{ strtoupper(str_replace('_', ' ', $mySidang->status)) }}</span></div>
                                    <div class="mt-1"><strong>ACC Awal:</strong> P1 {{ $mySidang->acc_awal_p1 ? '✅' : '⏳' }} · P2 {{ $mySidang->acc_awal_p2 ? '✅' : '⏳' }} · Verifikasi Admin {{ $mySidang->verifikasi_admin ? '✅' : '⏳' }}</div>
                                    <div><strong>Panel:</strong> P1: {{ $mySidang->p1?->nama_dosen ?? '-' }} | P2: {{ $mySidang->p2?->nama_dosen ?? '-' }} | PU: {{ $mySidang->penguji?->nama_dosen ?? '-' }}</div>
                                    <div><strong>Jadwal & Ruang:</strong> {{ $mySidang->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $mySidang->ruangan_ujian ? '· ' . $mySidang->ruangan_ujian : '' }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Template Otomatis & Berkas Penyelesaian --}}
                <div class="col-lg-6">
                    @if($mySidang)
                        <div class="card border-0 shadow-sm rounded-4 mb-3">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2"><i class="ti ti-template me-1 text-info"></i> Download Template Otomatis (Data Dinamis)</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'berita-acara']) }}" target="_blank" class="btn btn-sm btn-outline-primary">1. Berita Acara</a>
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'nilai-sidang']) }}" target="_blank" class="btn btn-sm btn-outline-success">2. Nilai Sidang TA</a>
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'permintaan-revisi']) }}" target="_blank" class="btn btn-sm btn-outline-warning">3. Permintaan Revisi</a>
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'pernyataan-kesediaan']) }}" target="_blank" class="btn btn-sm btn-outline-dark">4. Pernyataan Kesediaan TA</a>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-certificate me-1 text-success"></i> Tahap 2: Upload Penyelesaian Sidang TA</h6>
                                <form method="POST" action="{{ route('ta.sidang.final.upload', $mySidang) }}" enctype="multipart/form-data" class="row g-2">
                                    @csrf
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Luaran Hasil TA</label>
                                        <input type="file" name="luaran_ta" class="form-control form-control-sm" accept=".pdf,.zip,.jpg,.jpeg,.png">
                                        @if($mySidang->luaran_ta_path)<a class="small" href="{{ route('ta.file', ['path' => $mySidang->luaran_ta_path]) }}" target="_blank">File terunggah</a>@endif
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Final TA (PDF TTD Penguji)</label>
                                        <input type="file" name="final_ta_pdf" class="form-control form-control-sm" accept=".pdf">
                                        @if($mySidang->final_ta_pdf_path)<a class="small" href="{{ route('ta.file', ['path' => $mySidang->final_ta_pdf_path]) }}" target="_blank">File terunggah</a>@endif
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Kartu Puas Penyerahan</label>
                                        <input type="file" name="kartu_puas" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                        @if($mySidang->kartu_puas_path)<a class="small" href="{{ route('ta.file', ['path' => $mySidang->kartu_puas_path]) }}" target="_blank">File terunggah</a>@endif
                                    </div>
                                    <div class="col-12 mt-2 d-flex justify-content-between align-items-center">
                                        <div class="small">
                                            ACC Akhir:
                                            P1 {!! $mySidang->acc_akhir_p1 ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                            P2 {!! $mySidang->acc_akhir_p2 ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                            PU {!! $mySidang->acc_akhir_pu ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-success">Upload Penyelesaian</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            @endif
        @endif

        {{-- ================= DASHBOARD ADMIN / KAPRODI / DOSEN ================= --}}
        @if($viewMode === 'admin' && $isManager)
            @include('tugas_akhir.partials.stat_widgets', ['widgets' => [
                ['label' => 'Total Pengajuan TA', 'value' => $stats['total'], 'sublabel' => 'Sidang TA Semester Aktif', 'icon' => 'ti ti-school', 'gradient' => 'linear-gradient(135deg, #3730a3 0%, #4f46e5 100%)'],
                ['label' => 'Menunggu ACC / Verifikasi', 'value' => $stats['menunggu_acc'], 'sublabel' => 'Pembimbing & Admin', 'icon' => 'ti ti-hourglass-high', 'gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'],
                ['label' => 'Siap Ujian / Sidang', 'value' => $stats['siap_ujian'], 'sublabel' => 'Terjadwal & Pelaksanaan', 'icon' => 'ti ti-calendar-check', 'gradient' => 'linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%)'],
                ['label' => 'Selesai Sidang/Skripsi', 'value' => $stats['selesai'], 'sublabel' => 'ACC Lengkap P1, P2, PU', 'icon' => 'ti ti-trophy', 'gradient' => 'linear-gradient(135deg, #047857 0%, #10b981 100%)'],
            ]])

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="fw-bold mb-0">Daftar Pengajuan Sidang Tugas Akhir</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="GET" action="{{ route('ta.sidang.admin') }}" class="d-flex gap-2">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                @foreach(['pengajuan_awal','menunggu_acc_pembimbing','menunggu_verifikasi_admin','siap_ujian','pasca_ujian','selesai'] as $st)
                                    <option value="{{ $st }}" @selected($statusFilter === $st)>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="search" class="form-control form-control-sm" value="{{ $searchFilter }}" placeholder="Cari NIM / Nama / Judul...">
                            <button class="btn btn-sm btn-outline-secondary">Filter</button>
                        </form>
                        <a href="{{ route('ta.sidang.export.excel', request()->query()) }}" class="btn btn-sm btn-success">
                            <i class="ti ti-file-spreadsheet me-1"></i> Export Excel
                        </a>
                        <a href="{{ route('ta.sidang.export.pdf', request()->query()) }}" target="_blank" class="btn btn-sm btn-danger">
                            <i class="ti ti-file-type-pdf me-1"></i> Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle ta-datatable">
                            <thead>
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>Judul</th>
                                    <th>Panel (P1 / P2 / PU)</th>
                                    <th>Status & Jadwal</th>
                                    <th>Rata Nilai</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($applications as $row)
                                    <tr>
                                        <td>
                                            <div class="fw-bold">{{ $row->mahasiswa?->nama_mahasiswa }}</div>
                                            <div class="small text-muted">{{ $row->mahasiswa?->nim }}</div>
                                        </td>
                                        <td>{{ $row->judul ?? '-' }}</td>
                                        <td class="small">
                                            <div><strong>P1:</strong> {{ $row->p1?->nama_dosen ?? '-' }}</div>
                                            <div><strong>P2:</strong> {{ $row->p2?->nama_dosen ?? '-' }}</div>
                                            <div><strong>PU:</strong> {{ $row->penguji?->nama_dosen ?? '-' }}</div>
                                        </td>
                                        <td class="small">
                                            <span class="badge {{ $row->status === 'selesai' ? 'bg-success' : 'bg-primary' }}">
                                                {{ $row->status === 'selesai' ? 'SELESAI SIDANG/SKRIPSI' : strtoupper(str_replace('_', ' ', $row->status)) }}
                                            </span>
                                            <div class="text-muted mt-1">{{ $row->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $row->ruangan_ujian ? '· '.$row->ruangan_ujian : '' }}</div>
                                        </td>
                                        <td class="fw-bold">{{ $row->penilaians->isNotEmpty() ? number_format((float)$row->penilaians->avg('nilai'), 2) : '-' }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id], true) || auth()->user()->hasRole('Super Admin'))
                                                    <form method="POST" action="{{ route('ta.sidang.initial.approve', $row) }}">
                                                        @csrf
                                                        <button class="btn btn-sm btn-outline-success">ACC Awal</button>
                                                    </form>
                                                @endif
                                                @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'BAAK', 'Akademik', 'KPS', 'Kaprodi']))
                                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#adminSidangModal{{ $row->id }}">Verifikasi & Jadwal</button>
                                                @endif
                                                @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id, $row->penguji_id], true) || auth()->user()->hasRole('Super Admin'))
                                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#scoreSidangModal{{ $row->id }}">Nilai</button>
                                                    <form method="POST" action="{{ route('ta.sidang.final.approve', $row) }}">
                                                        @csrf
                                                        <button class="btn btn-sm btn-success">ACC Akhir</button>
                                                    </form>
                                                @endif
                                                <a href="{{ route('ta.sidang.template', [$row, 'berita-acara']) }}" target="_blank" class="btn btn-sm btn-light">BA</a>
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- Modal Admin Verifikasi & Jadwal (Update SK + Set Siap Ujian) --}}
                                    <div class="modal fade" id="adminSidangModal{{ $row->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.sidang.admin.verify-schedule', $row) }}" class="modal-content">
                                                @csrf
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Verifikasi SK & Jadwal Sidang TA</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    <div class="col-12">
                                                        <label class="form-label small">Judul (Final untuk SK)</label>
                                                        <input type="text" name="judul" class="form-control" value="{{ $row->judul }}" required>
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small">P1</label>
                                                        <select name="p1_id" class="form-select form-select-sm" required>
                                                            @foreach($allLecturers as $d)<option value="{{ $d->id_dosen }}" @selected($row->p1_id === $d->id_dosen)>{{ $d->nama_dosen }}</option>@endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small">P2</label>
                                                        <select name="p2_id" class="form-select form-select-sm" required>
                                                            @foreach($allLecturers as $d)<option value="{{ $d->id_dosen }}" @selected($row->p2_id === $d->id_dosen)>{{ $d->nama_dosen }}</option>@endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small">Penguji</label>
                                                        <select name="penguji_id" class="form-select form-select-sm" required>
                                                            @foreach($allLecturers as $d)<option value="{{ $d->id_dosen }}" @selected($row->penguji_id === $d->id_dosen)>{{ $d->nama_dosen }}</option>@endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small">Tanggal</label>
                                                        <input type="date" name="tanggal_ujian" class="form-control form-control-sm" value="{{ $row->tanggal_ujian?->format('Y-m-d') }}" required>
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small">Waktu</label>
                                                        <input type="time" name="waktu_ujian" class="form-control form-control-sm" value="{{ $row->waktu_ujian ? substr($row->waktu_ujian,0,5) : '09:00' }}" required>
                                                    </div>
                                                    <div class="col-4">
                                                        <label class="form-label small">Ruangan</label>
                                                        <input type="text" name="ruangan_ujian" class="form-control form-control-sm" value="{{ $row->ruangan_ujian }}" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-primary">Verifikasi & Set Siap Ujian</button></div>
                                            </form>
                                        </div>
                                    </div>

                                    {{-- Modal Nilai Sidang TA --}}
                                    <div class="modal fade" id="scoreSidangModal{{ $row->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.sidang.scores.store', $row) }}" class="modal-content">
                                                @csrf
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Input Nilai Sidang TA — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    @if(auth()->user()->hasRole('Super Admin'))
                                                        <div class="col-12">
                                                            <label class="form-label small">Penilai</label>
                                                            <select name="evaluator_role" class="form-select"><option value="P1">P1</option><option value="P2">P2</option><option value="PU">PU</option></select>
                                                        </div>
                                                    @endif
                                                    <div class="col-12">
                                                        <label class="form-label small">Nilai Sidang Tugas Akhir</label>
                                                        <input type="number" step="0.01" min="0" max="100" name="nilai" class="form-control" required>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label small">Catatan</label>
                                                        <textarea name="catatan" class="form-control" rows="2"></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-warning">Simpan Nilai</button></div>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection
