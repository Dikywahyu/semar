@extends('layouts.app')

@section('title', 'Seminar Proposal (Sempro)')

@include('tugas_akhir.partials.select2_datatable_scripts')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Seminar Proposal (Sempro)</h3>
                <span class="badge {{ $viewMode === 'student' ? 'bg-info-subtle text-info' : 'bg-dark-subtle text-dark' }} rounded-pill">
                    {{ $viewMode === 'student' ? 'Tampilan Mahasiswa' : 'Panel Dosen & Admin' }}
                </span>
            </div>
            <div class="text-muted">Semester Aktif: <strong>{{ $ctx['semester']?->nama ?? 'Belum ditetapkan' }}</strong></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($isManager)
                @if($viewMode === 'student')
                    <a href="{{ route('ta.sempro.admin') }}" class="btn btn-sm btn-outline-dark">
                        <i class="ti ti-layout-dashboard me-1"></i> Buka Panel Dosen & Admin
                    </a>
                @else
                    <a href="{{ route('ta.sempro.student') }}" class="btn btn-sm btn-outline-info">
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
                $steps = $mySempro ? $mySempro->roadmapSteps() : \App\Models\TugasAkhir\TaSempro::resolveStepStates([
                    ['title' => 'Pengajuan & P1', 'subtitle' => 'Tema & Dospem 1', 'done' => false],
                    ['title' => 'Plotting & SK', 'subtitle' => 'P2, Penguji & SK', 'done' => false],
                    ['title' => 'Kartu Konsultasi', 'subtitle' => 'Upload & ACC P1/P2', 'done' => false],
                    ['title' => 'Jadwal & Undangan', 'subtitle' => 'Tanggal & Ruangan', 'done' => false],
                    ['title' => 'Penilaian Ujian', 'subtitle' => 'Sempro & Kompre', 'done' => false],
                    ['title' => 'Berkas Akhir', 'subtitle' => 'Kesepakatan, Draft, Kartu Puas', 'done' => false],
                    ['title' => 'Selesai Sempro', 'subtitle' => 'ACC P1, P2, PU', 'done' => false],
                ]);
            @endphp

            @include('tugas_akhir.partials.roadmap', ['steps' => $steps])

            @if(!$mySempro)
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4">
                        <h5 class="fw-bold mb-0"><i class="ti ti-file-plus me-2 text-primary"></i>Tahap Awal: Pengajuan Tema & Dospem 1</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form method="POST" action="{{ route('ta.sempro.proposal.store') }}" class="row g-3">
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tema Keahlian</label>
                                <input type="text" name="tema_keahlian" class="form-control" placeholder="Mis. AI, Jaringan, RPL..." required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Rencana Judul (Opsional)</label>
                                <input type="text" name="judul" class="form-control" placeholder="Judul awal proposal...">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Pilih Pembimbing 1 (Kuota Maks 10)</label>
                                <select name="p1_id" class="form-select ta-select2" required>
                                    <option value="">-- Pilih Dosen Pembimbing 1 --</option>
                                    @foreach($availableP1 as $dosen)
                                        <option value="{{ $dosen->id_dosen }}">
                                            {{ $dosen->nama_dosen }} ({{ $dosen->active_p1_count }}/{{ $dosen->max_p1_quota }})
                                        </option>
                                    @endforeach
                                </select>
                                @if($availableP1->isEmpty())
                                    <small class="text-danger">Semua dosen telah mencapai batas kuota bimbingan.</small>
                                @endif
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary" @disabled($availableP1->isEmpty())>
                                    <i class="ti ti-send me-1"></i> Ajukan Sempro
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <div class="row g-4 mb-4">
                    {{-- Info Panel & SK --}}
                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <span class="badge bg-primary-subtle text-primary mb-2">{{ strtoupper(str_replace('_', ' ', $mySempro->status)) }}</span>
                                        <h5 class="fw-bold mb-1">{{ $mySempro->tema_keahlian }}</h5>
                                        <div class="text-muted small">{{ $mySempro->judul ?? 'Judul belum diisi' }}</div>
                                    </div>
                                </div>
                                <hr>
                                <ul class="list-unstyled small mb-3">
                                    <li class="mb-2"><strong>Pembimbing 1 (P1):</strong> {{ $mySempro->p1?->nama_dosen ?? '-' }}</li>
                                    <li class="mb-2"><strong>Pembimbing 2 (P2):</strong> {{ $mySempro->p2?->nama_dosen ?? 'Menunggu plotting Kaprodi' }}</li>
                                    <li class="mb-2"><strong>Penguji (PU):</strong> {{ $mySempro->penguji?->nama_dosen ?? 'Menunggu plotting Kaprodi' }}</li>
                                    <li class="mb-2"><strong>Nomor SK:</strong> {{ $mySempro->nomor_sk ?? '-' }}</li>
                                    <li class="mb-2"><strong>Jadwal Ujian:</strong> {{ $mySempro->tanggal_ujian?->format('d-m-Y') ?? ($mySempro->tanggal_ujian_usulan?->format('d-m-Y') . ' (Usulan)') }} {{ $mySempro->waktu_ujian ? substr($mySempro->waktu_ujian, 0, 5) : '' }}</li>
                                    <li><strong>Ruangan:</strong> {{ $mySempro->ruangan_ujian ?? 'Belum ditetapkan Admin' }}</li>
                                </ul>

                                @if($mySempro->acted_by)
                                    <div class="alert alert-light border small py-2 mb-3">
                                        <i class="ti ti-history me-1"></i> Terakhir dikelola atas nama mahasiswa oleh <strong>{{ $mySempro->actor?->name }}</strong> ({{ $mySempro->acted_as_role }})
                                    </div>
                                @endif

                                <div class="d-flex flex-wrap gap-2">
                                    @if($mySempro->p2_id && $mySempro->penguji_id)
                                        <a href="{{ route('ta.sempro.print', [$mySempro, 'sk']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="ti ti-file-text me-1"></i> Cetak SK Sempro (PDF)
                                        </a>
                                    @endif
                                    @if($mySempro->undangan_terbit_at)
                                        <a href="{{ route('ta.sempro.print', [$mySempro, 'undangan']) }}" target="_blank" class="btn btn-sm btn-outline-info">
                                            <i class="ti ti-mail me-1"></i> Undangan Sempro (PDF)
                                        </a>
                                    @endif
                                    @if($mySempro->penilaiansPelaksanaan->isNotEmpty())
                                        <a href="{{ route('ta.sempro.print', [$mySempro, 'ba-sempro']) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                            <i class="ti ti-printer me-1"></i> BA Sempro
                                        </a>
                                    @endif
                                    @if($mySempro->penilaiansKomprehensif->isNotEmpty())
                                        <a href="{{ route('ta.sempro.print', [$mySempro, 'ba-komprehensif']) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                                            <i class="ti ti-printer me-1"></i> BA Komprehensif
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Pra-Ujian & Pasca-Ujian Uploads --}}
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm rounded-4 mb-3">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-upload me-1 text-primary"></i> Tahap 2 (Pra-Ujian): Kartu Konsultasi & Usulan Jadwal</h6>
                                <form method="POST" action="{{ route('ta.sempro.consultation.upload', $mySempro) }}" enctype="multipart/form-data" class="row g-2 mb-3">
                                    @csrf
                                    <div class="col-md-5">
                                        <input type="text" name="judul" class="form-control form-control-sm" value="{{ old('judul', $mySempro->judul) }}" placeholder="Judul Proposal">
                                    </div>
                                    <div class="col-md-5">
                                        <input type="file" name="kartu_konsultasi" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-sm btn-primary w-100">Upload</button>
                                    </div>
                                    <div class="col-12 small text-muted">
                                        Kartu Konsultasi (Bab 1-3, PDF/JPG/PNG maks 5MB):
                                        @if($mySempro->kartu_konsultasi_path)
                                            <a href="{{ route('ta.file', ['path' => $mySempro->kartu_konsultasi_path]) }}" target="_blank">Lihat File</a>
                                        @else
                                            Belum diunggah
                                        @endif
                                        · ACC P1: {!! $mySempro->acc_konsultasi_p1 ? '<span class="text-success fw-bold">ACC</span>' : '<span class="text-warning">Menunggu</span>' !!}
                                        · ACC P2: {!! $mySempro->acc_konsultasi_p2 ? '<span class="text-success fw-bold">ACC</span>' : '<span class="text-warning">Menunggu</span>' !!}
                                    </div>
                                </form>

                                <form method="POST" action="{{ route('ta.sempro.schedule.propose', $mySempro) }}" class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-md-5">
                                        <label class="form-label small mb-1">Usulan Tanggal Ujian (Koordinasi P1, P2, PU)</label>
                                        <input type="date" name="tanggal_ujian_usulan" class="form-control form-control-sm" value="{{ $mySempro->tanggal_ujian_usulan?->format('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Usulan Jam</label>
                                        <input type="time" name="waktu_ujian_usulan" class="form-control form-control-sm" value="{{ $mySempro->waktu_ujian_usulan ? substr($mySempro->waktu_ujian_usulan, 0, 5) : '' }}">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-sm btn-outline-primary w-100">Simpan Usulan Jadwal</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-files me-1 text-success"></i> Tahap 3 (Pasca-Ujian): Berkas Akhir Sempro</h6>
                                <form method="POST" action="{{ route('ta.sempro.final.upload', $mySempro) }}" enctype="multipart/form-data" class="row g-2">
                                    @csrf
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Kesepakatan Bersama</label>
                                        <input type="file" name="kesepakatan_bersama" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                        @if($mySempro->kesepakatan_bersama_path)
                                            <a class="small" href="{{ route('ta.file', ['path' => $mySempro->kesepakatan_bersama_path]) }}" target="_blank">File terunggah</a>
                                        @endif
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Draft Final Sempro (PDF)</label>
                                        <input type="file" name="draft_final" class="form-control form-control-sm" accept=".pdf">
                                        @if($mySempro->draft_final_path)
                                            <a class="small" href="{{ route('ta.file', ['path' => $mySempro->draft_final_path]) }}" target="_blank">File terunggah</a>
                                        @endif
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Kartu Puas Penyerahan</label>
                                        <input type="file" name="kartu_puas" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                        @if($mySempro->kartu_puas_path)
                                            <a class="small" href="{{ route('ta.file', ['path' => $mySempro->kartu_puas_path]) }}" target="_blank">File terunggah</a>
                                        @endif
                                    </div>
                                    <div class="col-12 mt-2 d-flex justify-content-between align-items-center">
                                        <div class="small">
                                            ACC Akhir:
                                            P1 {!! $mySempro->acc_akhir_p1 ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                            P2 {!! $mySempro->acc_akhir_p2 ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                            PU {!! $mySempro->acc_akhir_pu ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-success">Upload Berkas Akhir</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            @endif
        @endif

        {{-- ================= DASHBOARD ADMIN / KAPRODI / DOSEN ================= --}}
        @if($viewMode === 'admin' && $isManager)
            @include('tugas_akhir.partials.stat_widgets', ['widgets' => [
                ['label' => 'Total Pengajuan', 'value' => $stats['total'], 'sublabel' => 'Sempro Semester Aktif', 'icon' => 'ti ti-file-description', 'gradient' => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)'],
                ['label' => 'Menunggu Plotting', 'value' => $stats['menunggu_plotting'], 'sublabel' => 'Butuh P2 & Penguji', 'icon' => 'ti ti-users-plus', 'gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'],
                ['label' => 'Proses & Terjadwal', 'value' => $stats['siap_terjadwal'], 'sublabel' => 'Pra-Ujian / Ujian', 'icon' => 'ti ti-calendar-event', 'gradient' => 'linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%)'],
                ['label' => 'Selesai Sempro', 'value' => $stats['selesai'], 'sublabel' => 'ACC Lengkap P1, P2, PU', 'icon' => 'ti ti-circle-check', 'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)'],
            ]])

            {{-- Rekap Kuota & Beban Dosen + Override Super Admin + Import Excel --}}
            @if(auth()->user()->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi', 'Admin', 'BAAK', 'Akademik']))
                <div class="row g-4 mb-4">
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold mb-0">Rekap Kuota & Beban Dosen</h5>
                                <a href="{{ route('ta.sempro.export.quota') }}" class="btn btn-sm btn-outline-success">
                                    <i class="ti ti-file-spreadsheet me-1"></i> Export Kuota Excel
                                </a>
                            </div>
                            <div class="card-body px-4 pb-4">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle ta-datatable">
                                        <thead>
                                            <tr>
                                                <th>Dosen</th>
                                                <th>Kuota P1</th>
                                                <th>P2 Sempro</th>
                                                <th>Penguji Sempro</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($lecturerLoads as $load)
                                                <tr>
                                                    <td>{{ $load['dosen']->nama_dosen }}</td>
                                                    <td>
                                                        <span class="badge {{ $load['p1_sempro'] >= $load['max_p1_quota'] ? 'bg-danger' : 'bg-primary-subtle text-primary' }}">
                                                            {{ $load['p1_sempro'] }} / {{ $load['max_p1_quota'] }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $load['p2_sempro'] }}</td>
                                                    <td>{{ $load['penguji_sempro'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        @if(auth()->user()->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi']))
                            <div class="card border-0 shadow-sm rounded-4 mb-3">
                                <div class="card-body p-4">
                                    <h6 class="fw-bold mb-2"><i class="ti ti-upload me-1 text-primary"></i> Import Excel Plotting P2 & Penguji</h6>
                                    <p class="small text-muted mb-2">Kolom: <code>sempro_id</code> (atau <code>nim</code>), <code>p2_id</code> / <code>p2_nidn</code>, <code>penguji_id</code> / <code>penguji_nidn</code>.</p>
                                    <form method="POST" action="{{ route('ta.sempro.import') }}" enctype="multipart/form-data" class="d-flex gap-2">
                                        @csrf
                                        <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                                        <button type="submit" class="btn btn-sm btn-primary">Import</button>
                                    </form>
                                </div>
                            </div>
                        @endif

                        @if(auth()->user()->hasRole('Super Admin'))
                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-body p-4">
                                    <h6 class="fw-bold mb-2"><i class="ti ti-adjustments me-1 text-warning"></i> Override Kuota P1 Dosen (Super Admin)</h6>
                                    <form method="POST" action="{{ route('ta.sempro.quota.override') }}" class="row g-2">
                                        @csrf
                                        <div class="col-md-7">
                                            <select name="dosen_id" class="form-select form-select-sm ta-select2" required>
                                                <option value="">Pilih Dosen...</option>
                                                @foreach($allLecturers as $d)
                                                    <option value="{{ $d->id_dosen }}">{{ $d->nama_dosen }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="number" name="max_p1_quota" class="form-control form-control-sm" min="1" max="50" value="12" required>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-sm btn-warning w-100">Simpan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Tabel Utama Sempro --}}
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="fw-bold mb-0">Daftar Pengajuan Seminar Proposal</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="GET" action="{{ route('ta.sempro.admin') }}" class="d-flex gap-2">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                @foreach(['pengajuan_awal','menunggu_plotting','sk_terbit','menunggu_acc_konsultasi','siap_jadwal','terjadwal','pasca_ujian','selesai'] as $st)
                                    <option value="{{ $st }}" @selected($statusFilter === $st)>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="search" class="form-control form-control-sm" value="{{ $searchFilter }}" placeholder="Cari NIM / Nama / Tema...">
                            <button class="btn btn-sm btn-outline-secondary">Filter</button>
                        </form>
                        <a href="{{ route('ta.sempro.export.excel', request()->query()) }}" class="btn btn-sm btn-success">
                            <i class="ti ti-file-spreadsheet me-1"></i> Export Excel
                        </a>
                        <a href="{{ route('ta.sempro.export.pdf', request()->query()) }}" target="_blank" class="btn btn-sm btn-danger">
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
                                    <th>Tema & Judul</th>
                                    <th>Panel (P1 / P2 / PU)</th>
                                    <th>Status & Jadwal</th>
                                    <th>Nilai (Sempro / Kompre)</th>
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
                                        <td>
                                            <div class="fw-semibold">{{ $row->tema_keahlian }}</div>
                                            <div class="small text-muted">{{ $row->judul ?? '-' }}</div>
                                        </td>
                                        <td class="small">
                                            <div><strong>P1:</strong> {{ $row->p1?->nama_dosen ?? '-' }}</div>
                                            <div><strong>P2:</strong> {{ $row->p2?->nama_dosen ?? '-' }}</div>
                                            <div><strong>PU:</strong> {{ $row->penguji?->nama_dosen ?? '-' }}</div>
                                        </td>
                                        <td>
                                            <span class="badge {{ $row->status === 'selesai' ? 'bg-success' : 'bg-primary' }}">
                                                {{ strtoupper(str_replace('_', ' ', $row->status)) }}
                                            </span>
                                            <div class="small text-muted mt-1">
                                                {{ $row->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $row->ruangan_ujian ? '· ' . $row->ruangan_ujian : '' }}
                                            </div>
                                        </td>
                                        <td class="small">
                                            <div>Sempro: <strong>{{ $row->penilaiansPelaksanaan->isNotEmpty() ? number_format((float)$row->penilaiansPelaksanaan->avg('nilai'), 2) : '-' }}</strong></div>
                                            <div>Kompre: <strong>{{ $row->penilaiansKomprehensif->isNotEmpty() ? number_format((float)$row->penilaiansKomprehensif->avg('nilai'), 2) : '-' }}</strong></div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @if(auth()->user()->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi']))
                                                    <button class="btn btn-xs btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#plotModal{{ $row->id }}">Plotting</button>
                                                @endif
                                                @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'BAAK', 'Akademik', 'KPS', 'Kaprodi']))
                                                    <button class="btn btn-xs btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#roomModal{{ $row->id }}">Jadwal/Ruang</button>
                                                @endif
                                                @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id], true) || auth()->user()->hasRole('Super Admin'))
                                                    <form method="POST" action="{{ route('ta.sempro.consultation.approve', $row) }}">
                                                        @csrf
                                                        <button class="btn btn-sm btn-outline-success">ACC Konsultasi</button>
                                                    </form>
                                                @endif
                                                @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id, $row->penguji_id], true) || auth()->user()->hasRole('Super Admin'))
                                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#scoreModal{{ $row->id }}">Nilai</button>
                                                    <form method="POST" action="{{ route('ta.sempro.final.approve', $row) }}">
                                                        @csrf
                                                        <button class="btn btn-sm btn-success">ACC Akhir</button>
                                                    </form>
                                                @endif
                                                <a href="{{ route('ta.sempro.print', [$row, 'sk']) }}" target="_blank" class="btn btn-sm btn-light">SK</a>
                                                @if($row->undangan_terbit_at)
                                                    <a href="{{ route('ta.sempro.print', [$row, 'undangan']) }}" target="_blank" class="btn btn-sm btn-light">Undangan</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- Modal Plotting --}}
                                    <div class="modal fade" id="plotModal{{ $row->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.sempro.panel', $row) }}" class="modal-content">
                                                @csrf
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Plotting Panel Sempro — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    <div class="col-12">
                                                        <label class="form-label small">Pembimbing 2 (P2)</label>
                                                        <select name="p2_id" class="form-select" required>
                                                            <option value="">Pilih P2...</option>
                                                            @foreach($allLecturers as $d)
                                                                <option value="{{ $d->id_dosen }}" @selected($row->p2_id === $d->id_dosen)>{{ $d->nama_dosen }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label small">Penguji (PU)</label>
                                                        <select name="penguji_id" class="form-select" required>
                                                            <option value="">Pilih Penguji...</option>
                                                            @foreach($allLecturers as $d)
                                                                <option value="{{ $d->id_dosen }}" @selected($row->penguji_id === $d->id_dosen)>{{ $d->nama_dosen }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label small">Nomor SK (Opsional, otomatis jika kosong)</label>
                                                        <input type="text" name="nomor_sk" class="form-control" value="{{ $row->nomor_sk }}">
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan & Terbitkan SK</button></div>
                                            </form>
                                        </div>
                                    </div>

                                    {{-- Modal Ruangan & Jadwal --}}
                                    <div class="modal fade" id="roomModal{{ $row->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.sempro.schedule.room', $row) }}" class="modal-content">
                                                @csrf
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Jadwal & Ruangan Sempro — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    <div class="col-6">
                                                        <label class="form-label small">Tanggal Ujian</label>
                                                        <input type="date" name="tanggal_ujian" class="form-control" value="{{ $row->tanggal_ujian?->format('Y-m-d') ?? $row->tanggal_ujian_usulan?->format('Y-m-d') }}" required>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small">Waktu</label>
                                                        <input type="time" name="waktu_ujian" class="form-control" value="{{ $row->waktu_ujian ? substr($row->waktu_ujian,0,5) : ($row->waktu_ujian_usulan ? substr($row->waktu_ujian_usulan,0,5) : '09:00') }}" required>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label small">Ruangan Ujian</label>
                                                        <input type="text" name="ruangan_ujian" class="form-control" value="{{ $row->ruangan_ujian }}" placeholder="Mis. Ruang Sidang 1" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-info text-white">Simpan & Terbitkan Undangan</button></div>
                                            </form>
                                        </div>
                                    </div>

                                    {{-- Modal Nilai --}}
                                    <div class="modal fade" id="scoreModal{{ $row->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.sempro.scores.store', $row) }}" class="modal-content">
                                                @csrf
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Input Nilai Sempro & Komprehensif — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    @if(auth()->user()->hasRole('Super Admin'))
                                                        <div class="col-12">
                                                            <label class="form-label small">Sebagai Penilai</label>
                                                            <select name="evaluator_role" class="form-select"><option value="P1">P1</option><option value="P2">P2</option><option value="PU">PU</option></select>
                                                        </div>
                                                    @endif
                                                    <div class="col-6">
                                                        <label class="form-label small">Nilai Pelaksanaan Sempro</label>
                                                        <input type="number" step="0.01" min="0" max="100" name="nilai_pelaksanaan" class="form-control" required>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small">Nilai Komprehensif</label>
                                                        <input type="number" step="0.01" min="0" max="100" name="nilai_komprehensif" class="form-control" required>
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
