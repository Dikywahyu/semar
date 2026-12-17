@extends('layouts.app')

@section('title', 'Seminar Hasil (Semhas)')

@include('tugas_akhir.partials.select2_datatable_scripts')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Seminar Hasil (Semhas)</h3>
                <span class="badge {{ $viewMode === 'student' ? 'bg-info text-white' : 'bg-dark text-white' }} rounded-pill" style="color: #ffffff !important;">
                    {{ $viewMode === 'student' ? 'Tampilan Mahasiswa' : 'Panel Dosen & Admin' }}
                </span>
            </div>
            <div class="text-muted">Semester Aktif: <strong>{{ $ctx['semester']?->nama ?? 'Belum ditetapkan' }}</strong> · <span class="small">P1 & P2 dapat berbeda dari SK Sempro</span></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($isManager)
                @if($viewMode === 'student')
                    <a href="{{ route('ta.semhas.admin') }}" class="btn btn-sm btn-outline-dark">
                        <i class="ti ti-layout-dashboard me-1"></i> Buka Panel Dosen & Admin
                    </a>
                @else
                    <a href="{{ route('ta.semhas.student') }}" class="btn btn-sm btn-outline-info">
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
                $steps = $mySemhas ? $mySemhas->roadmapSteps() : \App\Models\TugasAkhir\TaSempro::resolveStepStates([
                    ['title' => 'Upload Syarat', 'subtitle' => 'SS Capstone & Sempro', 'done' => false],
                    ['title' => 'Verifikasi & P1/P2', 'subtitle' => 'Koordinator & Kaprodi', 'done' => false],
                    ['title' => 'Draft Semhas', 'subtitle' => 'Bab 1-5 & ACC P1/P2', 'done' => false],
                    ['title' => 'Pelaksanaan & Nilai', 'subtitle' => 'Nilai, Hadir, Saran', 'done' => false],
                    ['title' => 'ACC Akhir', 'subtitle' => 'P1, P2 & Kaprodi', 'done' => false],
                    ['title' => 'Bukti Selesai', 'subtitle' => 'Terbit oleh Super Admin', 'done' => false],
                ]);
            @endphp

            @include('tugas_akhir.partials.roadmap', ['steps' => $steps])

            <div class="row g-4 mb-4">
                {{-- Tahap Awal: Upload Syarat --}}
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-3"><i class="ti ti-upload me-2 text-primary"></i>Tahap Awal: Upload Syarat Semhas</h5>
                            <form method="POST" action="{{ route('ta.semhas.requirements.store') }}" enctype="multipart/form-data" class="row g-3">
                                @csrf
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Judul Tugas Akhir / Semhas</label>
                                    <input type="text" name="judul" class="form-control" value="{{ old('judul', $mySemhas?->judul ?? $defaultSempro?->judul) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Screenshot Status Capstone Design (CD)</label>
                                    <input type="file" name="ss_capstone" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                                    @if($mySemhas?->ss_capstone_path)
                                        <a class="small" href="{{ route('ta.file', ['path' => $mySemhas->ss_capstone_path]) }}" target="_blank">Lihat SS Capstone</a>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Screenshot Kelulusan Sempro</label>
                                    <input type="file" name="ss_sempro" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                                    @if($mySemhas?->ss_sempro_path)
                                        <a class="small" href="{{ route('ta.file', ['path' => $mySemhas->ss_sempro_path]) }}" target="_blank">Lihat SS Sempro</a>
                                    @endif
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan / Perbarui Syarat</button>
                                </div>
                            </form>

                            @if($mySemhas)
                                <hr>
                                <div class="small">
                                    <div><strong>Verifikasi Koordinator:</strong> {!! $mySemhas->verifikasi_koordinator ? '<span class="text-success fw-bold">Terverifikasi</span>' : '<span class="text-warning">Menunggu</span>' !!}</div>
                                    <div><strong>Verifikasi Kaprodi:</strong> {!! $mySemhas->verifikasi_kaprodi ? '<span class="text-success fw-bold">Terverifikasi</span>' : '<span class="text-warning">Menunggu</span>' !!}</div>
                                    <div><strong>P1 Semhas:</strong> {{ $mySemhas->p1?->nama_dosen ?? '-' }}</div>
                                    <div><strong>P2 Semhas:</strong> {{ $mySemhas->p2?->nama_dosen ?? '-' }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Pendaftaran Draft & Nilai Semhas --}}
                <div class="col-lg-6">
                    @if($mySemhas)
                        <div class="card border-0 shadow-sm rounded-4 mb-3">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-file-type-pdf me-1 text-danger"></i> Pendaftaran Semhas: Draft (Bab 1–5)</h6>
                                <form method="POST" action="{{ route('ta.semhas.draft.upload', $mySemhas) }}" enctype="multipart/form-data" class="d-flex gap-2 mb-2">
                                    @csrf
                                    <input type="file" name="draft_semhas" class="form-control form-control-sm" accept=".pdf" required>
                                    <button type="submit" class="btn btn-sm btn-primary">Upload PDF</button>
                                </form>
                                <div class="small text-muted">
                                    @if($mySemhas->draft_semhas_path)
                                        <a href="{{ route('ta.file', ['path' => $mySemhas->draft_semhas_path]) }}" target="_blank">Lihat Draft Semhas</a> ·
                                    @endif
                                    ACC P1: {!! $mySemhas->acc_draft_p1 ? '<span class="text-success fw-bold">ACC</span>' : '<span class="text-warning">Menunggu</span>' !!} ·
                                    ACC P2: {!! $mySemhas->acc_draft_p2 ? '<span class="text-success fw-bold">ACC</span>' : '<span class="text-warning">Menunggu</span>' !!}
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2"><i class="ti ti-award me-1 text-success"></i> Nilai Seminar Hasil & Dokumen</h6>
                                <div class="row g-2 mb-3">
                                    <div class="col-4">
                                        <div class="p-2 rounded-3 bg-light text-center">
                                            <div class="small text-muted">Nilai P1</div>
                                            <div class="fw-bold fs-5">{{ $mySemhas->penilaians->firstWhere('evaluator_role', 'P1')?->nilai ?? '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 rounded-3 bg-light text-center">
                                            <div class="small text-muted">Nilai P2</div>
                                            <div class="fw-bold fs-5">{{ $mySemhas->penilaians->firstWhere('evaluator_role', 'P2')?->nilai ?? '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 rounded-3 bg-primary-subtle text-center">
                                            <div class="small text-primary">Rata-rata</div>
                                            <div class="fw-bold fs-5 text-primary">{{ $mySemhas->averageScore() ?? '-' }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="small mb-3">
                                    ACC Akhir:
                                    P1 {!! $mySemhas->acc_akhir_p1 ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                    P2 {!! $mySemhas->acc_akhir_p2 ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                    Kaprodi {!! $mySemhas->acc_akhir_kaprodi ? '<span class="badge bg-success">ACC</span>' : '<span class="badge bg-secondary">Belum</span>' !!}
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('ta.semhas.print', [$mySemhas, 'penilaian']) }}" target="_blank" class="btn btn-sm btn-outline-primary">Penilaian</a>
                                    <a href="{{ route('ta.semhas.print', [$mySemhas, 'daftar-hadir']) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Daftar Hadir</a>
                                    <a href="{{ route('ta.semhas.print', [$mySemhas, 'saran-rekomendasi']) }}" target="_blank" class="btn btn-sm btn-outline-info">Saran & Rekomendasi</a>
                                    <a href="{{ route('ta.semhas.print', [$mySemhas, 'berita-acara']) }}" target="_blank" class="btn btn-sm btn-outline-dark">Berita Acara</a>
                                    @if($mySemhas->bukti_selesai_terbit_at)
                                        <a href="{{ route('ta.semhas.print', [$mySemhas, 'bukti-selesai']) }}" target="_blank" class="btn btn-sm btn-success">
                                            <i class="ti ti-certificate me-1"></i> Bukti Penyelesaian Semhas
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            @endif
        @endif

        {{-- ================= DASHBOARD ADMIN / KOORDINATOR / KAPRODI / DOSEN ================= --}}
        @if($viewMode === 'admin' && $isManager)
            @include('tugas_akhir.partials.stat_widgets', ['widgets' => [
                ['label' => 'Total Pengajuan', 'value' => $stats['total'], 'sublabel' => 'Semhas Semester Aktif', 'icon' => 'ti ti-presentation', 'gradient' => 'linear-gradient(135deg, #4338ca 0%, #6366f1 100%)'],
                ['label' => 'Menunggu Verifikasi', 'value' => $stats['menunggu_verifikasi'], 'sublabel' => 'Koordinator & Kaprodi', 'icon' => 'ti ti-checklist', 'gradient' => 'linear-gradient(135deg, #ea580c 0%, #f59e0b 100%)'],
                ['label' => 'Draft & Ujian', 'value' => $stats['proses_draft_ujian'], 'sublabel' => 'ACC Draft / Pasca-Ujian', 'icon' => 'ti ti-file-analytics', 'gradient' => 'linear-gradient(135deg, #0891b2 0%, #06b6d4 100%)'],
                ['label' => 'Selesai Semhas', 'value' => $stats['selesai'], 'sublabel' => 'Bukti Terbit Super Admin', 'icon' => 'ti ti-certificate', 'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)'],
            ]])

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="fw-bold mb-0">Daftar Pengajuan Seminar Hasil</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="GET" action="{{ route('ta.semhas.admin') }}" class="d-flex gap-2">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                @foreach(['pengajuan_syarat','terverifikasi','menunggu_acc_draft','siap_ujian','pasca_ujian','selesai'] as $st)
                                    <option value="{{ $st }}" @selected($statusFilter === $st)>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="search" class="form-control form-control-sm" value="{{ $searchFilter }}" placeholder="Cari NIM / Nama / Judul...">
                            <button class="btn btn-sm btn-outline-secondary">Filter</button>
                        </form>
                        <a href="{{ route('ta.semhas.export.excel', request()->query()) }}" class="btn btn-sm btn-success">
                            <i class="ti ti-file-spreadsheet me-1"></i> Export Excel
                        </a>
                        <a href="{{ route('ta.semhas.export.pdf', request()->query()) }}" target="_blank" class="btn btn-sm btn-danger">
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
                                    <th>P1 & P2 Semhas</th>
                                    <th>Verifikasi & ACC</th>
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
                                        </td>
                                        <td class="small">
                                            <span class="badge {{ $row->status === 'selesai' ? 'bg-success' : 'bg-primary' }}">{{ strtoupper(str_replace('_', ' ', $row->status)) }}</span>
                                            <div class="mt-1">Koor: {{ $row->verifikasi_koordinator ? '✅' : '⏳' }} · Kaprodi: {{ $row->verifikasi_kaprodi ? '✅' : '⏳' }}</div>
                                            <div>Draft P1: {{ $row->acc_draft_p1 ? '✅' : '⏳' }} · P2: {{ $row->acc_draft_p2 ? '✅' : '⏳' }}</div>
                                        </td>
                                        <td class="fw-bold">{{ $row->averageScore() ?? '-' }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @if(auth()->user()->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi', 'Koordinator Skripsi', 'Koordinator TA', 'Koordinator Skripsi/TA']))
                                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#verifyModal{{ $row->id }}">Verifikasi & P1/P2</button>
                                                @endif
                                                @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id], true) || auth()->user()->hasRole('Super Admin'))
                                                    <form method="POST" action="{{ route('ta.semhas.draft.approve', $row) }}">
                                                        @csrf
                                                        <button class="btn btn-sm btn-outline-success">ACC Draft</button>
                                                    </form>
                                                @endif
                                                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#postExamModal{{ $row->id }}">Nilai & Pasca-Ujian</button>
                                                @if(auth()->user()->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi']) || ($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id], true)))
                                                    <form method="POST" action="{{ route('ta.semhas.final.approve', $row) }}">
                                                        @csrf
                                                        <button class="btn btn-sm btn-success">ACC Akhir</button>
                                                    </form>
                                                @endif
                                                @if(auth()->user()->hasRole('Super Admin'))
                                                    <form method="POST" action="{{ route('ta.semhas.completion.issue', $row) }}">
                                                        @csrf
                                                        <button class="btn btn-sm btn-dark">Terbitkan Bukti Selesai</button>
                                                    </form>
                                                    @if($row->bukti_selesai_terbit_at)
                                                        <a href="{{ route('ta.semhas.print', [$row, 'bukti-selesai']) }}" target="_blank" class="btn btn-sm btn-outline-dark">Cetak Bukti</a>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- Modal Verifikasi & P1/P2 Editable --}}
                                    <div class="modal fade" id="verifyModal{{ $row->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.semhas.verify', $row) }}" class="modal-content">
                                                @csrf
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Verifikasi & Penetapan P1/P2 Semhas</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    <div class="col-12">
                                                        <label class="form-label small">Pembimbing 1 (Editable)</label>
                                                        <select name="p1_id" class="form-select" required>
                                                            @foreach($allLecturers as $d)
                                                                <option value="{{ $d->id_dosen }}" @selected(($row->p1_id ?? $row->sempro?->p1_id) === $d->id_dosen)>{{ $d->nama_dosen }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label small">Pembimbing 2 (Editable)</label>
                                                        <select name="p2_id" class="form-select" required>
                                                            @foreach($allLecturers as $d)
                                                                <option value="{{ $d->id_dosen }}" @selected(($row->p2_id ?? $row->sempro?->p2_id) === $d->id_dosen)>{{ $d->nama_dosen }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-6 form-check ms-2">
                                                        <input type="checkbox" class="form-check-input" name="verifikasi_koordinator" value="1" id="vk{{ $row->id }}" @checked($row->verifikasi_koordinator)>
                                                        <label class="form-check-label small" for="vk{{ $row->id }}">Verifikasi Koordinator</label>
                                                    </div>
                                                    <div class="col-5 form-check">
                                                        <input type="checkbox" class="form-check-input" name="verifikasi_kaprodi" value="1" id="vkap{{ $row->id }}" @checked($row->verifikasi_kaprodi)>
                                                        <label class="form-check-label small" for="vkap{{ $row->id }}">Verifikasi Kaprodi</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan Verifikasi</button></div>
                                            </form>
                                        </div>
                                    </div>

                                    {{-- Modal Nilai & Pasca Ujian --}}
                                    <div class="modal fade" id="postExamModal{{ $row->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.semhas.post-exam.store', $row) }}" enctype="multipart/form-data" class="modal-content">
                                                @csrf
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Penilaian, Daftar Hadir & Saran Semhas</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    @if(auth()->user()->hasRole('Super Admin'))
                                                        <div class="col-6">
                                                            <label class="form-label small">Penilai</label>
                                                            <select name="evaluator_role" class="form-select"><option value="P1">P1</option><option value="P2">P2</option></select>
                                                        </div>
                                                    @endif
                                                    <div class="col-6">
                                                        <label class="form-label small">Nilai Semhas</label>
                                                        <input type="number" step="0.01" min="0" max="100" name="nilai" class="form-control">
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label small">Saran & Rekomendasi</label>
                                                        <textarea name="saran_rekomendasi" class="form-control" rows="3">{{ $row->saran_rekomendasi }}</textarea>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label small">Upload Daftar Hadir (PDF/JPG/PNG)</label>
                                                        <input type="file" name="daftar_hadir" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-warning">Simpan Data Pasca-Ujian</button></div>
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
