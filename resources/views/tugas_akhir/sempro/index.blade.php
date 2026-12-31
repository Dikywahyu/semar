@extends('layouts.app')

@section('title', 'Seminar Proposal (Sempro)')

@include('tugas_akhir.partials.select2_datatable_scripts')
@include('tugas_akhir.partials.wizard_scripts')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Seminar Proposal (Sempro)</h3>
                <span class="badge {{ $viewMode === 'student' ? 'bg-info text-white' : ($isDosenView ? 'bg-primary text-white' : 'bg-dark text-white') }} rounded-pill" style="color: #ffffff !important;">
                    {{ $viewMode === 'student' ? 'Tampilan Mahasiswa' : ($isDosenView ? 'Panel Dosen (Bimbingan & Ujian)' : 'Panel Admin & Kaprodi') }}
                </span>
            </div>
            <div class="text-muted">Semester Aktif: <strong>{{ $ctx['semester']?->nama ?? 'Belum ditetapkan' }}</strong></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($isManager)
                @if($viewMode === 'student')
                    <a href="{{ route('ta.sempro.admin') }}" class="btn btn-sm btn-outline-dark">
                        <i class="ti ti-layout-dashboard me-1"></i> Buka Panel {{ $isStaffAdmin ? 'Admin & Kaprodi' : 'Dosen' }}
                    </a>
                @else
                    @if($isStaffAdmin)
                        @if($isDosenView)
                            <a href="{{ route('ta.sempro.admin') }}" class="btn btn-sm btn-outline-dark">
                                <i class="ti ti-table me-1"></i> Mode Admin &amp; Kaprodi
                            </a>
                        @else
                            <a href="{{ route('ta.sempro.admin', ['panel' => 'dosen']) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-cards me-1"></i> Mode Kartu Dosen
                            </a>
                        @endif
                    @endif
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
                    ['title' => 'Berkas & ACC', 'subtitle' => '6 Berkas & ACC P1/P2', 'done' => false],
                    ['title' => 'Jadwal & Ruangan', 'subtitle' => '5 Sesi & 3 Ruang', 'done' => false],
                    ['title' => 'Penilaian Ujian', 'subtitle' => 'Sempro & Kompre', 'done' => false],
                    ['title' => 'Berkas Pasca-Sempro', 'subtitle' => '5 Berkas Hasil', 'done' => false],
                    ['title' => 'Selesai Sempro', 'subtitle' => 'Validasi Admin & Nilai', 'done' => false],
                ]);
                $defaultStep = collect($steps)->search(fn ($s) => $s['status'] === 'active');
                if ($defaultStep === false) { $defaultStep = count($steps) - 1; }
            @endphp

            @include('tugas_akhir.partials.roadmap', [
                'steps' => $steps,
                'title' => 'Progres Seminar Proposal (Sempro)',
                'subtitle' => 'Klik langkah pada alur untuk fokus mengisi tahap tersebut; ringkasan informasi tampil pada widget di bawah',
                'wizardId' => 'semproWizard',
            ])

            @if(!$mySempro)
                @include('tugas_akhir.partials.step_header', ['number' => 1, 'step' => $steps[0]])
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4">
                        <h5 class="fw-bold mb-0"><i class="ti ti-file-plus me-2 text-primary"></i>Pengajuan Judul, Tema & Dospem 1</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form method="POST" action="{{ route('ta.sempro.proposal.store') }}" class="row g-3">
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tema Keahlian</label>
                                <input type="text" name="tema_keahlian" list="temaKeahlianList" class="form-control" placeholder="Mis. Struktur, Keairan, Manajemen Konstruksi..." required>
                                <datalist id="temaKeahlianList">
                                    @foreach(\App\Services\TugasAkhir\TaScheduleService::activeKompreFields() as $fld)
                                        <option value="{{ $fld }}">
                                    @endforeach
                                </datalist>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Judul Proposal</label>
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
                                    <i class="ti ti-send me-1"></i> Ajukan Judul
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                {{-- WIDGET INFORMASI RINGKAS (BERWARNA, BERORNAMEN & ANIMASI) --}}
                @php
                    $semproActions = [];
                    if ($mySempro->p2_id && $mySempro->penguji_id) {
                        $semproActions[] = ['label' => 'Cetak SK', 'url' => route('ta.sempro.print', [$mySempro, 'sk'])];
                    }
                    if ($mySempro->undangan_terbit_at) {
                        $semproActions[] = ['label' => 'Undangan', 'url' => route('ta.sempro.print', [$mySempro, 'undangan'])];
                    }
                @endphp
                @include('tugas_akhir.partials.student_info_widgets', ['cards' => [
                    [
                        'title' => 'Status & Judul',
                        'gradient' => 'linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%)',
                        'icon' => 'ti ti-file-description',
                        'badge' => strtoupper(str_replace('_', ' ', $mySempro->status)),
                        'delete_route' => route('ta.sempro.destroy', $mySempro),
                        'delete_confirm' => 'Yakin ingin menghapus ajuan Sempro ini? Semua berkas terunggah akan ikut terhapus.',
                        'lines' => [
                            ['text' => $mySempro->tema_keahlian, 'bold' => true],
                            ['text' => $mySempro->judul ?? 'Judul belum diisi', 'truncate' => true, 'title' => $mySempro->judul],
                        ],
                    ],
                    [
                        'title' => 'Pembimbing & Penguji',
                        'gradient' => 'linear-gradient(135deg, #0284c7 0%, #06b6d4 100%)',
                        'icon' => 'ti ti-users',
                        'lines' => [
                            ['text' => 'P1: ' . ($mySempro->p1?->nama_dosen ?? '-')],
                            ['text' => 'P2: ' . ($mySempro->p2?->nama_dosen ?? 'Menunggu Kaprodi')],
                            ['text' => 'PU: ' . ($mySempro->penguji?->nama_dosen ?? 'Menunggu Kaprodi')],
                            ['text' => 'SK: ' . ($mySempro->nomor_sk ?? '-')],
                        ],
                    ],
                    [
                        'title' => 'Jadwal & Ruangan',
                        'gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)',
                        'icon' => 'ti ti-calendar-event',
                        'lines' => [
                            ['text' => $mySempro->tanggal_ujian?->format('d-m-Y') ?? 'Belum dijadwalkan', 'bold' => true],
                            ['text' => $mySempro->sesi_ujian ? (\App\Services\TugasAkhir\TaScheduleService::activeSessions()[$mySempro->sesi_ujian]['label'] ?? '') : '-'],
                            ['text' => 'Ruang: ' . ($mySempro->ruangan_ujian ?? '-'), 'bold' => true],
                        ],
                    ],
                    [
                        'title' => 'Cetak & Nilai Resmi',
                        'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)',
                        'icon' => 'ti ti-award',
                        'lines' => $mySempro->status === 'selesai'
                            ? [
                                ['text' => 'Sempro: ' . number_format((float)$mySempro->penilaiansPelaksanaan->avg('nilai'), 2), 'bold' => true],
                                ['text' => 'Kompre: ' . number_format((float)$mySempro->penilaiansKomprehensif->avg('nilai'), 2), 'bold' => true],
                            ]
                            : [
                                ['text' => 'Nilai tampil setelah validasi Admin'],
                            ],
                        'actions' => $semproActions,
                    ],
                ]])

                {{-- AREA FORM FOKUS PER TAHAP --}}
                <div data-wizard-id="semproWizard" data-default-step="{{ $defaultStep }}">
                    {{-- Step 1: Pengajuan & P1 --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semproWizard" data-step-index="0">
                        @include('tugas_akhir.partials.step_header', ['number' => 1, 'step' => $steps[0]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2 text-success"><i class="ti ti-circle-check me-1"></i> Pengajuan Judul & P1 Sudah Tersimpan</h6>
                                <p class="small text-muted mb-3">Tema: <strong>{{ $mySempro->tema_keahlian }}</strong> · Pembimbing 1: <strong>{{ $mySempro->p1?->nama_dosen ?? '-' }}</strong></p>
                                <button type="button" class="btn btn-sm btn-primary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="1">Lanjut →</button>
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Plotting & SK --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semproWizard" data-step-index="1">
                        @include('tugas_akhir.partials.step_header', ['number' => 2, 'step' => $steps[1]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2"><i class="ti ti-users me-1 text-primary"></i> Plotting Pembimbing 2, Penguji & SK (Oleh Kaprodi)</h6>
                                <p class="small text-muted mb-3">
                                    P2: <strong>{{ $mySempro->p2?->nama_dosen ?? 'Menunggu Kaprodi' }}</strong> ·
                                    Penguji: <strong>{{ $mySempro->penguji?->nama_dosen ?? 'Menunggu Kaprodi' }}</strong> ·
                                    Nomor SK: <strong>{{ $mySempro->nomor_sk ?? '-' }}</strong>
                                </p>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="0">← Kembali</button>
                                    @if($mySempro->p2_id && $mySempro->penguji_id)
                                        <a href="{{ route('ta.sempro.print', [$mySempro, 'sk']) }}" target="_blank" class="btn btn-sm btn-outline-primary">Cetak SK Sempro</a>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-primary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="2">Lanjut →</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: 6 Berkas Pendaftaran & ACC P1/P2 --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semproWizard" data-step-index="2">
                        @include('tugas_akhir.partials.step_header', ['number' => 3, 'step' => $steps[2]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-upload me-1 text-primary"></i> Form Upload 6 Berkas Pendaftaran Sempro</h6>
                                <form method="POST" action="{{ route('ta.sempro.consultation.upload', $mySempro) }}" enctype="multipart/form-data" class="row g-3">
                                    @csrf
                                    <div class="col-md-7">
                                        <label class="form-label small fw-semibold mb-1">Judul Proposal</label>
                                        <input type="text" name="judul" class="form-control form-control-sm" value="{{ old('judul', $mySempro->judul) }}" placeholder="Judul Proposal">
                                    </div>
                                    <div class="col-md-5">
                                        @php
                                            $selectedBidang = old('bidang_keahlian_kompre', $mySempro->bidang_keahlian_kompre ?: $mySempro->tema_keahlian);
                                        @endphp
                                        <label class="form-label small fw-semibold mb-1">Kelompok Bidang Keahlian (Kompre)</label>
                                        <select name="bidang_keahlian_kompre" class="form-select form-select-sm">
                                            <option value="">-- Pilih Bidang --</option>
                                            @foreach(\App\Services\TugasAkhir\TaScheduleService::activeKompreFields() as $fld)
                                                <option value="{{ $fld }}" @selected(strcasecmp((string) $selectedBidang, $fld) === 0)>{{ $fld }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @php
                                        $docReviews = is_array($mySempro->berkas_reviews) ? $mySempro->berkas_reviews : [];
                                        $regDocs = [
                                            'kartu_konsultasi' => ['Kartu Konsultasi', $mySempro->kartu_konsultasi_path, '.pdf,.jpg,.jpeg,.png', 'kartu_konsultasi_path'],
                                            'transkrip' => ['Transkrip Akademik', $mySempro->transkrip_path, '.pdf,.jpg,.jpeg,.png', 'transkrip_path'],
                                            'draft_proposal' => ['Draft Proposal (PDF)', $mySempro->draft_proposal_path, '.pdf', 'draft_proposal_path'],
                                            'krs' => ['KRS', $mySempro->krs_path, '.pdf,.jpg,.jpeg,.png', 'krs_path'],
                                            'cek_plagiasi' => ['Cek Plagiasi', $mySempro->cek_plagiasi_path, '.pdf,.jpg,.jpeg,.png', 'cek_plagiasi_path'],
                                            'bukti_pembayaran' => ['Bukti Pembayaran', $mySempro->bukti_pembayaran_path, '.pdf,.jpg,.jpeg,.png', 'bukti_pembayaran_path'],
                                        ];
                                    @endphp
                                    @foreach($regDocs as $field => [$label, $pathVal, $accept, $revKey])
                                        @php $rev = $docReviews[$revKey] ?? null; @endphp
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">{{ $label }}</label>
                                            <input type="file" name="{{ $field }}" class="form-control form-control-sm" accept="{{ $accept }}">
                                            @if($pathVal)
                                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                    <a class="small" href="{{ route('ta.file', ['path' => $pathVal]) }}" target="_blank">Lihat File</a>
                                                    @if(($rev['status'] ?? null) === 'acc')
                                                        <span class="badge bg-success-subtle text-success" style="font-size:10px;">ACC</span>
                                                    @elseif(($rev['status'] ?? null) === 'tolak')
                                                        <span class="badge bg-danger-subtle text-danger" style="font-size:10px;">Ditolak</span>
                                                    @endif
                                                </div>
                                                @if(($rev['status'] ?? null) === 'tolak' && !empty($rev['catatan']))
                                                    <div class="small text-danger mt-1"><i class="ti ti-alert-circle me-1"></i>{{ $rev['catatan'] }}</div>
                                                @endif
                                            @else
                                                <span class="small text-muted">Belum ada</span>
                                            @endif
                                        </div>
                                    @endforeach
                                    <div class="col-12 d-flex justify-content-between align-items-center pt-2 border-top">
                                        <div class="small text-muted">
                                            ACC P1: {!! $mySempro->acc_konsultasi_p1 ? '<span class="text-success fw-bold">ACC</span>' : '<span class="text-warning">Menunggu</span>' !!}
                                            · ACC P2: {!! $mySempro->acc_konsultasi_p2 ? '<span class="text-success fw-bold">ACC</span>' : '<span class="text-warning">Menunggu</span>' !!}
                                        </div>
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="1">← Kembali</button>
                                            <button type="submit" class="btn btn-sm btn-primary">Simpan Berkas Pendaftaran</button>
                                            <button type="button" class="btn btn-sm btn-outline-primary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="3">Lanjut →</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Step 4: Jadwal & Ruangan --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semproWizard" data-step-index="3">
                        @include('tugas_akhir.partials.step_header', ['number' => 4, 'step' => $steps[3]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-calendar-event me-1 text-primary"></i> Form Pilih Jadwal & Ruangan Sempro</h6>
                                <form method="POST" action="{{ route('ta.sempro.schedule.propose', $mySempro) }}" class="row g-3 align-items-end">
                                    @csrf
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Tanggal Ujian</label>
                                        <input type="date" name="tanggal_ujian" class="form-control form-control-sm" value="{{ $mySempro->tanggal_ujian?->format('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Sesi (Per Jam)</label>
                                        <select name="sesi_ujian" class="form-select form-select-sm" required>
                                            <option value="">-- Pilih Sesi --</option>
                                            @foreach(\App\Services\TugasAkhir\TaScheduleService::activeSessions() as $sKey => $sInfo)
                                                <option value="{{ $sKey }}" @selected($mySempro->sesi_ujian === $sKey)>{{ $sInfo['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Ruangan</label>
                                        <select name="ruangan_ujian" class="form-select form-select-sm" required>
                                            @foreach(\App\Services\TugasAkhir\TaScheduleService::activeRooms() as $rm)
                                                <option value="{{ $rm }}" @selected($mySempro->ruangan_ujian === $rm)>{{ $rm }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 d-flex justify-content-between align-items-center pt-2 border-top">
                                        @if($mySempro->undangan_terbit_at)
                                            <a href="{{ route('ta.sempro.print', [$mySempro, 'undangan']) }}" target="_blank" class="btn btn-sm btn-outline-info">Cetak Undangan Ujian</a>
                                        @else
                                            <span class="small text-muted">Pilih jadwal setelah ACC P1 & P2</span>
                                        @endif
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="2">← Kembali</button>
                                            <button type="submit" class="btn btn-sm btn-primary">Pilih Jadwal & Ruangan</button>
                                            <button type="button" class="btn btn-sm btn-outline-primary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="4">Lanjut →</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Step 5: Penilaian Ujian & Download 5 Template --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semproWizard" data-step-index="4">
                        @include('tugas_akhir.partials.step_header', ['number' => 5, 'step' => $steps[4]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2"><i class="ti ti-printer me-1 text-info"></i> Download 5 Template Formulir (Biodata Terisi Otomatis)</h6>
                                <p class="small text-muted mb-3">Gunakan formulir di bawah saat pelaksanaan ujian Sempro & Komprehensif. Dosen P1, P2, dan Penguji menginput nilai melalui panel dosen.</p>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <a href="{{ route('ta.sempro.print', [$mySempro, 'penilaian-sempro']) }}" target="_blank" class="btn btn-sm btn-outline-dark">1. Penilaian Sempro</a>
                                    <a href="{{ route('ta.sempro.print', [$mySempro, 'ba-sempro']) }}" target="_blank" class="btn btn-sm btn-outline-dark">2. BA Sempro</a>
                                    <a href="{{ route('ta.sempro.print', [$mySempro, 'kesepakatan-sempro']) }}" target="_blank" class="btn btn-sm btn-outline-dark">3. Kesepakatan Bersama</a>
                                    <a href="{{ route('ta.sempro.print', [$mySempro, 'nilai-kompre']) }}" target="_blank" class="btn btn-sm btn-outline-dark">4. Nilai Kompre</a>
                                    <a href="{{ route('ta.sempro.print', [$mySempro, 'ba-komprehensif']) }}" target="_blank" class="btn btn-sm btn-outline-dark">5. BA Kompre</a>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="3">← Kembali</button>
                                    <button type="button" class="btn btn-sm btn-primary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="5">Lanjut →</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step 6: Upload 5 Berkas Pasca-Sempro --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semproWizard" data-step-index="5">
                        @include('tugas_akhir.partials.step_header', ['number' => 6, 'step' => $steps[5]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-files me-1 text-success"></i> Form Upload 5 Berkas Pasca-Sempro</h6>
                                <form method="POST" action="{{ route('ta.sempro.final.upload', $mySempro) }}" enctype="multipart/form-data" class="row g-3">
                                    @csrf
                                    @php
                                        $postDocs = [
                                            'penilaian_pelaksanaan' => ['1. Penilaian Pelaksanaan', $mySempro->penilaian_pelaksanaan_path],
                                            'berita_acara_sempro' => ['2. Berita Acara Sempro', $mySempro->berita_acara_sempro_path],
                                            'kesepakatan_bersama' => ['3. Kesepakatan Bersama', $mySempro->kesepakatan_bersama_path],
                                            'nilai_kompre' => ['4. Nilai Komprehensif', $mySempro->nilai_kompre_path],
                                            'berita_acara_kompre' => ['5. BA Komprehensif', $mySempro->berita_acara_kompre_path],
                                        ];
                                    @endphp
                                    @foreach($postDocs as $field => [$label, $pathVal])
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">{{ $label }}</label>
                                            <input type="file" name="{{ $field }}" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                            @if($pathVal)
                                                <a class="small" href="{{ route('ta.file', ['path' => $pathVal]) }}" target="_blank">File terunggah</a>
                                            @endif
                                        </div>
                                    @endforeach
                                    <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
                                        <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="4">← Kembali</button>
                                        <button type="submit" class="btn btn-sm btn-success">Upload Berkas Pasca-Sempro</button>
                                        <button type="button" class="btn btn-sm btn-outline-primary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="6">Lanjut →</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Step 7: Selesai & Nilai Resmi --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semproWizard" data-step-index="6">
                        @include('tugas_akhir.partials.step_header', ['number' => 7, 'step' => $steps[6]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2"><i class="ti ti-award me-1 text-success"></i> Status Validasi Admin & Nilai Resmi</h6>
                                @if($mySempro->status === 'selesai')
                                    <div class="alert alert-success mb-0">
                                        <strong>Sempro Selesai!</strong>
                                        Rata-rata Sempro: <strong>{{ number_format((float)$mySempro->penilaiansPelaksanaan->avg('nilai'), 2) }}</strong>
                                        ({{ \App\Services\TugasAkhir\TaScheduleService::convertScore((float)$mySempro->penilaiansPelaksanaan->avg('nilai'))['huruf'] }}) ·
                                        Rata-rata Kompre: <strong>{{ number_format((float)$mySempro->penilaiansKomprehensif->avg('nilai'), 2) }}</strong>
                                        ({{ \App\Services\TugasAkhir\TaScheduleService::convertScore((float)$mySempro->penilaiansKomprehensif->avg('nilai'))['huruf'] }})
                                    </div>
                                @else
                                    <div class="alert alert-secondary mb-3">Menunggu validasi Admin dan kelengkapan nilai dari P1, P2, dan Penguji.</div>
                                @endif
                                <div class="mt-3">
                                    <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semproWizard" data-target-step="5">← Kembali</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            @endif
        @endif

        {{-- ================= DASHBOARD ADMIN / KAPRODI / DOSEN ================= --}}
        @if($viewMode === 'admin' && $isManager)
            @if($isDosenView)
                @if($isStaffAdmin)
                    <div class="card border-0 shadow-sm rounded-4 mb-3 bg-primary-subtle bg-opacity-25">
                        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="small fw-semibold text-primary-emphasis">
                                <i class="ti ti-eye me-1"></i> Mode Pratinjau Tampilan Dosen (Admin / Kaprodi)
                            </div>
                            <form method="GET" action="{{ route('ta.sempro.admin') }}" class="d-flex align-items-center gap-2" style="min-width: 300px;">
                                <input type="hidden" name="panel" value="dosen">
                                <select name="dosen_id" class="form-select form-select-sm ta-select2 ta-select2-submit">
                                    <option value="">-- Semua Mahasiswa (Pratinjau Umum) --</option>
                                    @foreach($allLecturers as $dsn)
                                        <option value="{{ $dsn->id_dosen }}" @selected($previewDosenId === $dsn->id_dosen)>
                                            Lihat sebagai: {{ $dsn->nama_dosen }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                    </div>
                @endif
                @include('tugas_akhir.partials.roadmap_summary', [
                    'steps' => $roadmapSummary,
                    'title' => 'Roadmap Seminar Proposal — Mahasiswa Anda',
                    'totalStudents' => $stats['total'],
                    'statusFilter' => $statusFilter,
                ])
                @include('tugas_akhir.sempro.dosen_cards')
            @else
                @include('tugas_akhir.partials.roadmap_summary', [
                    'steps' => $roadmapSummary,
                    'title' => 'Roadmap Seminar Proposal — Seluruh Mahasiswa',
                    'totalStudents' => $stats['total'],
                    'statusFilter' => $statusFilter,
                ])

            {{-- Import Excel Plotting P2 & Penguji (Rekap Kuota & Override dipisah ke menu Kuota & Beban Dosen) --}}
            @if(auth()->user()->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi']))
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h6 class="fw-bold mb-1"><i class="ti ti-upload me-1 text-primary"></i> Import Excel Plotting P2 & Penguji</h6>
                            <p class="small text-muted mb-0">Kolom: <code>sempro_id</code> (atau <code>nim</code>), <code>p2_id</code> / <code>p2_nidn</code>, <code>penguji_id</code> / <code>penguji_nidn</code>.</p>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <form method="POST" action="{{ route('ta.sempro.import') }}" enctype="multipart/form-data" class="d-flex gap-2">
                                @csrf
                                <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                                <button type="submit" class="btn btn-sm btn-primary">Import</button>
                            </form>
                            <a href="{{ route('ta.sempro.import.template') }}" class="btn btn-sm btn-outline-success">
                                <i class="ti ti-download me-1"></i> Download Template
                            </a>
                            <a href="{{ route('ta.quota.index') }}" class="btn btn-sm btn-outline-dark">
                                <i class="ti ti-users me-1"></i> Lihat Kuota & Beban Dosen
                            </a>
                        </div>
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
                                <option value="">Semua Tahap Roadmap</option>
                                @foreach($roadmapSummary as $stepIdx => $step)
                                    <option value="step:{{ $stepIdx }}" @selected($statusFilter === 'step:' . $stepIdx)>
                                        {{ $stepIdx + 1 }}. {{ $step['title'] }} ({{ $step['count'] }})
                                    </option>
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
                        <table class="table table-hover align-middle ta-datatable w-100">
                            <thead>
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>Tema & Judul</th>
                                    <th>Panel (P1 / P2 / PU)</th>
                                    <th>Status & Jadwal</th>
                                    <th>Nilai</th>
                                    <th class="text-end">Aksi</th>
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
                                            @php
                                                $nextModalId = (! $row->p2_id || ! $row->penguji_id)
                                                    ? '#plotModal' . $row->id
                                                    : match ($row->status) {
                                                        'pengajuan_awal', 'menunggu_plotting' => '#plotModal' . $row->id,
                                                        'sk_terbit', 'menunggu_acc_konsultasi' => '#filesModal' . $row->id,
                                                        'siap_jadwal' => '#roomModal' . $row->id,
                                                        'terjadwal', 'pasca_ujian' => '#scoreModal' . $row->id,
                                                        default => '#filesModal' . $row->id,
                                                    };
                                            @endphp
                                            <span role="button"
                                                  tabindex="0"
                                                  data-bs-toggle="modal"
                                                  data-bs-target="{{ $nextModalId }}"
                                                  title="Klik untuk lanjut ke proses berikutnya"
                                                  class="badge {{ $row->status === 'selesai' ? 'bg-success' : 'bg-primary' }}"
                                                  style="cursor: pointer;">
                                                {{ strtoupper(str_replace('_', ' ', $row->status)) }}
                                                <i class="ti ti-arrow-right ms-1"></i>
                                            </span>
                                            <div class="small text-muted mt-1">
                                                Konsul: P1 {{ $row->acc_konsultasi_p1 ? '✅' : '⏳' }} · P2 {{ $row->acc_konsultasi_p2 ? '✅' : '⏳' }}
                                            </div>
                                            <div class="small text-muted">
                                                {{ $row->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $row->ruangan_ujian ? '· ' . $row->ruangan_ujian : '' }}
                                            </div>
                                        </td>
                                        <td class="small">
                                            <div>Sempro: <strong>{{ $row->penilaiansPelaksanaan->isNotEmpty() ? number_format((float)$row->penilaiansPelaksanaan->avg('nilai'), 2) : '-' }}</strong></div>
                                            <div>Kompre: <strong>{{ $row->penilaiansKomprehensif->isNotEmpty() ? number_format((float)$row->penilaiansKomprehensif->avg('nilai'), 2) : '-' }}</strong></div>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#filesModal{{ $row->id }}">
                                                    <i class="ti ti-folders me-1"></i>Berkas
                                                </button>
                                                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown">Kelola</button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'BAAK', 'Akademik', 'KPS', 'Kaprodi']))
                                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#plotModal{{ $row->id }}"><i class="ti ti-users me-1 text-primary"></i> Plotting P1/P2/PU</button></li>
                                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#roomModal{{ $row->id }}"><i class="ti ti-calendar me-1 text-info"></i> Jadwal & Ruangan</button></li>
                                                    @endif
                                                    @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id], true) || auth()->user()->hasRole('Super Admin'))
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.sempro.consultation.approve', $row) }}" class="ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Konsultasi untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="ti ti-check me-1 text-success"></i> ACC Konsultasi</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id, $row->penguji_id], true) || auth()->user()->hasRole('Super Admin'))
                                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#scoreModal{{ $row->id }}"><i class="ti ti-award me-1 text-warning"></i> Input Nilai</button></li>
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.sempro.final.approve', $row) }}" class="ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Akhir Sempro untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="ti ti-circle-check me-1 text-success"></i> ACC Akhir</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'BAAK', 'Akademik', 'KPS', 'Kaprodi']))
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.sempro.admin.finish', $row) }}" class="ta-ajax-form">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item fw-semibold"><i class="ti ti-shield-check me-1 text-dark"></i> Validasi & Selesai</button>
                                                            </form>
                                                        </li>
                                                        <li>
                                                            <button type="button" class="dropdown-item btn-ta-revert-status"
                                                                    data-action="{{ route('ta.sempro.status.revert', $row) }}"
                                                                    data-student="{{ $row->mahasiswa?->nama_mahasiswa }}"
                                                                    data-current="{{ $row->status }}">
                                                                <i class="ti ti-rotate-2 me-1 text-warning"></i> Ubah / Kembalikan Tahap
                                                            </button>
                                                        </li>
                                                    @endif
                                                    @if(auth()->user()->hasRole('Super Admin'))
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.sempro.destroy', $row) }}" class="ta-ajax-form" data-confirm="Hapus ajuan Sempro {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                                                @csrf @method('DELETE')
                                                                <button type="submit" class="dropdown-item text-danger"><i class="ti ti-trash me-1"></i> Hapus Ajuan</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                </ul>
                                                <button type="button" class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">Cetak</button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li><a class="dropdown-item" href="{{ route('ta.sempro.print', [$row, 'sk']) }}" target="_blank">SK Sempro</a></li>
                                                    @if($row->undangan_terbit_at)
                                                        <li><a class="dropdown-item" href="{{ route('ta.sempro.print', [$row, 'undangan']) }}" target="_blank">Undangan Ujian</a></li>
                                                    @endif
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sempro.print', [$row, 'penilaian-sempro']) }}" target="_blank">1. Penilaian Sempro</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sempro.print', [$row, 'ba-sempro']) }}" target="_blank">2. BA Sempro</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sempro.print', [$row, 'kesepakatan-sempro']) }}" target="_blank">3. Kesepakatan Bersama</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sempro.print', [$row, 'nilai-kompre']) }}" target="_blank">4. Nilai Kompre</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sempro.print', [$row, 'ba-komprehensif']) }}" target="_blank">5. BA Kompre</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            {{-- MODALS RENDERED OUTSIDE TABLE (SHARED ADMIN & DOSEN) --}}
            @foreach($applications as $row)
                        {{-- Modal Semua Berkas Mahasiswa --}}
                        <div class="modal fade" id="filesModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h6 class="modal-title fw-bold">Seluruh Berkas Sempro — {{ $row->mahasiswa?->nama_mahasiswa }}</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        @include('tugas_akhir.partials.doc_review_table', [
                                            'record' => $row,
                                            'reviewRoute' => route('ta.sempro.doc.review', $row),
                                            'docs' => [
                                                'kartu_konsultasi_path' => ['Kartu Konsultasi', $row->kartu_konsultasi_path],
                                                'transkrip_path' => ['Transkrip Akademik', $row->transkrip_path],
                                                'draft_proposal_path' => ['Draft Proposal', $row->draft_proposal_path],
                                                'krs_path' => ['KRS', $row->krs_path],
                                                'cek_plagiasi_path' => ['Cek Plagiasi', $row->cek_plagiasi_path],
                                                'bukti_pembayaran_path' => ['Bukti Pembayaran', $row->bukti_pembayaran_path],
                                                'penilaian_pelaksanaan_path' => ['Pasca: Penilaian Pelaksanaan', $row->penilaian_pelaksanaan_path],
                                                'berita_acara_sempro_path' => ['Pasca: Berita Acara Sempro', $row->berita_acara_sempro_path],
                                                'kesepakatan_bersama_path' => ['Pasca: Kesepakatan Bersama', $row->kesepakatan_bersama_path],
                                                'nilai_kompre_path' => ['Pasca: Nilai Komprehensif', $row->nilai_kompre_path],
                                                'berita_acara_kompre_path' => ['Pasca: BA Komprehensif', $row->berita_acara_kompre_path],
                                            ],
                                        ])
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Modal Plotting (P1, P2, PU dapat diubah Admin & Kaprodi) --}}
                        <div class="modal fade" id="plotModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('ta.sempro.panel', $row) }}" class="modal-content ta-ajax-form">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title fw-bold">Plotting Panel Sempro — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body row g-3">
                                        <div class="col-12">
                                            <label class="form-label small fw-semibold">Pembimbing 1 (P1)</label>
                                            <select name="p1_id" class="form-select" required>
                                                <option value="">Pilih P1...</option>
                                                @foreach($allLecturers as $d)
                                                    <option value="{{ $d->id_dosen }}" @selected($row->p1_id === $d->id_dosen)>{{ $d->nama_dosen }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-semibold">Pembimbing 2 (P2)</label>
                                            <select name="p2_id" class="form-select" required>
                                                <option value="">Pilih P2...</option>
                                                @foreach($allLecturers as $d)
                                                    <option value="{{ $d->id_dosen }}" @selected($row->p2_id === $d->id_dosen)>{{ $d->nama_dosen }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-semibold">Penguji (PU)</label>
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
                                <form method="POST" action="{{ route('ta.sempro.schedule.room', $row) }}" class="modal-content ta-ajax-form">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title fw-bold">Jadwal & Ruangan Sempro — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body row g-3">
                                        <div class="col-12">
                                            <label class="form-label small">Tanggal Ujian</label>
                                            <input type="date" name="tanggal_ujian" class="form-control" value="{{ $row->tanggal_ujian?->format('Y-m-d') ?? $row->tanggal_ujian_usulan?->format('Y-m-d') }}" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Sesi (Per Jam)</label>
                                            <select name="sesi_ujian" class="form-select" required>
                                                @foreach(\App\Services\TugasAkhir\TaScheduleService::activeSessions() as $sKey => $sInfo)
                                                    <option value="{{ $sKey }}" @selected($row->sesi_ujian === $sKey)>{{ $sInfo['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Ruangan Ujian</label>
                                            <select name="ruangan_ujian" class="form-select" required>
                                                @foreach(\App\Services\TugasAkhir\TaScheduleService::activeRooms() as $rm)
                                                    <option value="{{ $rm }}" @selected($row->ruangan_ujian === $rm)>{{ $rm }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-info text-white">Simpan & Terbitkan Undangan</button></div>
                                </form>
                            </div>
                        </div>

                        {{-- Modal Nilai --}}
                        @php
                            $modalDosenId = $isDosenView ? ($previewDosenId ?? $ctx['dosen']?->id_dosen) : null;
                            $lockedRole = null;
                            if ($modalDosenId) {
                                if ($row->p1_id === $modalDosenId) $lockedRole = 'P1';
                                elseif ($row->p2_id === $modalDosenId) $lockedRole = 'P2';
                                elseif ($row->penguji_id === $modalDosenId) $lockedRole = 'PU';
                            }
                            $lockedRoleLabel = match ($lockedRole) {
                                'P1' => 'Pembimbing 1 (P1)',
                                'P2' => 'Pembimbing 2 (P2)',
                                'PU' => 'Penguji (PU)',
                                default => null,
                            };
                        @endphp
                        <div class="modal fade" id="scoreModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('ta.sempro.scores.store', $row) }}" class="modal-content ta-ajax-form">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title fw-bold">Input Nilai Sempro & Komprehensif — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body row g-3">
                                        @if($isDosenView && $lockedRole)
                                            <div class="col-12">
                                                <label class="form-label small">Sebagai Penilai</label>
                                                <input type="text" class="form-control bg-light fw-semibold" value="{{ $lockedRoleLabel }}" readonly>
                                                <input type="hidden" name="evaluator_role" value="{{ $lockedRole }}">
                                            </div>
                                        @elseif(auth()->user()->hasRole('Super Admin') || $isStaffAdmin)
                                            <div class="col-12">
                                                <label class="form-label small">Sebagai Penilai</label>
                                                <select name="evaluator_role" class="form-select"><option value="P1">Pembimbing 1 (P1)</option><option value="P2">Pembimbing 2 (P2)</option><option value="PU">Penguji (PU)</option></select>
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
            @include('tugas_akhir.partials.revert_status_modal', ['statuses' => [
                'pengajuan_awal' => 'Pengajuan Awal',
                'menunggu_plotting' => 'Menunggu Plotting (P2 & Penguji)',
                'sk_terbit' => 'SK Terbit',
                'menunggu_acc_konsultasi' => 'Menunggu ACC Konsultasi',
                'siap_jadwal' => 'Siap Jadwal',
                'terjadwal' => 'Terjadwal',
                'pasca_ujian' => 'Pasca Ujian',
                'selesai' => 'Selesai Sempro',
            ]])
        @endif
    @endif
</div>
@endsection
