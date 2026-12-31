@extends('layouts.app')

@section('title', 'Seminar Hasil (Semhas)')

@include('tugas_akhir.partials.select2_datatable_scripts')
@include('tugas_akhir.partials.wizard_scripts')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Seminar Hasil (Semhas)</h3>
                <span class="badge {{ $viewMode === 'student' ? 'bg-info text-white' : ($isDosenView ? 'bg-primary text-white' : 'bg-dark text-white') }} rounded-pill" style="color: #ffffff !important;">
                    {{ $viewMode === 'student' ? 'Tampilan Mahasiswa' : ($isDosenView ? 'Panel Dosen (Bimbingan)' : 'Panel Admin & Kaprodi') }}
                </span>
            </div>
            <div class="text-muted">Semester Aktif: <strong>{{ $ctx['semester']?->nama ?? 'Belum ditetapkan' }}</strong> · <span class="small">P1 & P2 dapat berbeda dari SK Sempro</span></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($isManager)
                @if($viewMode === 'student')
                    <a href="{{ route('ta.semhas.admin') }}" class="btn btn-sm btn-outline-dark">
                        <i class="ti ti-layout-dashboard me-1"></i> Buka Panel {{ $isStaffAdmin ? 'Admin & Kaprodi' : 'Dosen' }}
                    </a>
                @else
                    @if($isStaffAdmin)
                        @if($isDosenView)
                            <a href="{{ route('ta.semhas.admin') }}" class="btn btn-sm btn-outline-dark">
                                <i class="ti ti-table me-1"></i> Mode Admin &amp; Kaprodi
                            </a>
                        @else
                            <a href="{{ route('ta.semhas.admin', ['panel' => 'dosen']) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-cards me-1"></i> Mode Kartu Dosen
                            </a>
                        @endif
                    @endif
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
                    ['title' => 'Berkas Pendaftaran', 'subtitle' => '7 Berkas Semhas', 'done' => false],
                    ['title' => 'Validasi Super Admin', 'subtitle' => 'Verifikasi & P1/P2', 'done' => false],
                    ['title' => 'Jadwal Tersinkron', 'subtitle' => '5 Sesi & 3 Ruang', 'done' => false],
                    ['title' => 'Berkas Pasca-Semhas', 'subtitle' => '5 Berkas Hasil', 'done' => false],
                    ['title' => 'Nilai P1 & P2', 'subtitle' => 'Input Super Admin', 'done' => false],
                    ['title' => 'Selesai Semhas', 'subtitle' => 'Status & Rekap Nilai', 'done' => false],
                ]);
                $defaultStep = collect($steps)->search(fn ($s) => $s['status'] === 'active');
                if ($defaultStep === false) { $defaultStep = count($steps) - 1; }
            @endphp

            @include('tugas_akhir.partials.roadmap', [
                'steps' => $steps,
                'title' => 'Progres Seminar Hasil (Semhas)',
                'subtitle' => 'Klik langkah pada alur untuk fokus mengisi tahap tersebut; ringkasan informasi tampil pada widget di bawah',
                'wizardId' => 'semhasWizard',
            ])

            @if($mySemhas)
                {{-- WIDGET INFORMASI RINGKAS (BERWARNA, BERORNAMEN & ANIMASI) --}}
                @include('tugas_akhir.partials.student_info_widgets', ['cards' => [
                    [
                        'title' => 'Status & Judul',
                        'gradient' => 'linear-gradient(135deg, #4338ca 0%, #6366f1 100%)',
                        'icon' => 'ti ti-presentation',
                        'badge' => strtoupper(str_replace('_', ' ', $mySemhas->status)),
                        'delete_route' => route('ta.semhas.destroy', $mySemhas),
                        'delete_confirm' => 'Hapus ajuan Semhas ini beserta seluruh berkasnya?',
                        'lines' => [
                            ['text' => $mySemhas->judul ?? '-', 'bold' => true, 'truncate' => true, 'title' => $mySemhas->judul],
                        ],
                    ],
                    [
                        'title' => 'Pembimbing Semhas',
                        'gradient' => 'linear-gradient(135deg, #0891b2 0%, #06b6d4 100%)',
                        'icon' => 'ti ti-users',
                        'lines' => [
                            ['text' => 'P1: ' . ($mySemhas->p1?->nama_dosen ?? '-')],
                            ['text' => 'P2: ' . ($mySemhas->p2?->nama_dosen ?? '-')],
                            ['text' => 'Verifikasi: ' . ($mySemhas->isVerified() ? 'Sudah' : 'Menunggu')],
                        ],
                    ],
                    [
                        'title' => 'Jadwal & Ruangan',
                        'gradient' => 'linear-gradient(135deg, #ea580c 0%, #f59e0b 100%)',
                        'icon' => 'ti ti-calendar-event',
                        'lines' => [
                            ['text' => $mySemhas->tanggal_ujian?->format('d-m-Y') ?? 'Belum dijadwalkan', 'bold' => true],
                            ['text' => $mySemhas->sesi_ujian ? (\App\Services\TugasAkhir\TaScheduleService::activeSessions()[$mySemhas->sesi_ujian]['label'] ?? '') : '-'],
                            ['text' => 'Ruang: ' . ($mySemhas->ruangan_ujian ?? '-'), 'bold' => true],
                        ],
                    ],
                    [
                        'title' => 'Nilai P1 & P2',
                        'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)',
                        'icon' => 'ti ti-award',
                        'lines' => [
                            ['text' => 'P1: ' . ($mySemhas->penilaians->firstWhere('evaluator_role', 'P1')?->nilai ?? '-') . ' · P2: ' . ($mySemhas->penilaians->firstWhere('evaluator_role', 'P2')?->nilai ?? '-')],
                            ['text' => 'Rata-rata: ' . ($mySemhas->averageScore() ?? '-'), 'bold' => true],
                        ],
                    ],
                ]])
            @endif

            <div data-wizard-id="semhasWizard" data-default-step="{{ $mySemhas ? $defaultStep : 0 }}">
                {{-- Step 1: 7 Berkas Pendaftaran --}}
                <div class="wizard-step-pane d-none" data-wizard-id="semhasWizard" data-step-index="0">
                    @include('tugas_akhir.partials.step_header', ['number' => 1, 'step' => $steps[0]])
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3"><i class="ti ti-upload me-2 text-primary"></i>Form Upload 7 Berkas Pendaftaran Semhas</h6>
                            <form method="POST" action="{{ route('ta.semhas.requirements.store') }}" enctype="multipart/form-data" class="row g-3">
                                @csrf
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Judul Tugas Akhir / Semhas</label>
                                    <input type="text" name="judul" class="form-control form-control-sm" value="{{ old('judul', $mySemhas?->judul ?? $defaultSempro?->judul) }}" required>
                                </div>
                                @php
                                    $semhasRegDocs = [
                                        'kartu_konsultasi' => ['Kartu Konsultasi', $mySemhas?->kartu_konsultasi_path, '.pdf,.jpg,.jpeg,.png'],
                                        'transkrip' => ['Transkrip Akademik', $mySemhas?->transkrip_path, '.pdf,.jpg,.jpeg,.png'],
                                        'draft_semhas' => ['Draft Semhas (PDF)', $mySemhas?->draft_semhas_path, '.pdf'],
                                        'krs' => ['KRS', $mySemhas?->krs_path, '.pdf,.jpg,.jpeg,.png'],
                                        'bukti_pembayaran' => ['Bukti Pembayaran', $mySemhas?->bukti_pembayaran_path, '.pdf,.jpg,.jpeg,.png'],
                                        'ss_capstone' => ['SS Status Capstone', $mySemhas?->ss_capstone_path, '.pdf,.jpg,.jpeg,.png'],
                                        'ss_sempro' => ['SS Status Ujian Sempro', $mySemhas?->ss_sempro_path, '.pdf,.jpg,.jpeg,.png'],
                                    ];
                                @endphp
                                @foreach($semhasRegDocs as $field => [$label, $pathVal, $accept])
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1">{{ $label }}</label>
                                        <input type="file" name="{{ $field }}" class="form-control form-control-sm" accept="{{ $accept }}">
                                        @if($pathVal)
                                            <a class="small" href="{{ route('ta.file', ['path' => $pathVal]) }}" target="_blank">Lihat File</a>
                                        @else
                                            <span class="small text-muted">Belum ada</span>
                                        @endif
                                    </div>
                                @endforeach
                                <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Berkas Pendaftaran</button>
                                    @if($mySemhas)
                                        <button type="button" class="btn btn-sm btn-outline-primary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="1">Lanjut →</button>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                @if($mySemhas)
                    {{-- Step 2: Validasi Super Admin --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semhasWizard" data-step-index="1">
                        @include('tugas_akhir.partials.step_header', ['number' => 2, 'step' => $steps[1]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2"><i class="ti ti-shield-check me-1 text-primary"></i> Status Validasi & Penetapan P1/P2</h6>
                                <p class="small text-muted mb-3">
                                    Verifikasi Koordinator: <strong>{{ $mySemhas->verifikasi_koordinator ? 'Sudah' : 'Menunggu' }}</strong> ·
                                    Verifikasi Kaprodi: <strong>{{ $mySemhas->verifikasi_kaprodi ? 'Sudah' : 'Menunggu' }}</strong> ·
                                    P1: <strong>{{ $mySemhas->p1?->nama_dosen ?? '-' }}</strong> ·
                                    P2: <strong>{{ $mySemhas->p2?->nama_dosen ?? '-' }}</strong>
                                </p>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="0">← Kembali</button>
                                    <button type="button" class="btn btn-sm btn-primary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="2">Lanjut →</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: Jadwal Tersinkron --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semhasWizard" data-step-index="2">
                        @include('tugas_akhir.partials.step_header', ['number' => 3, 'step' => $steps[2]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2"><i class="ti ti-calendar me-1 text-info"></i> Jadwal Ujian Semhas (Ditetapkan Super Admin)</h6>
                                <p class="small text-muted mb-3">
                                    Tanggal: <strong>{{ $mySemhas->tanggal_ujian?->format('d-m-Y') ?? 'Belum dijadwalkan' }}</strong> ·
                                    Sesi: <strong>{{ $mySemhas->sesi_ujian ? (\App\Services\TugasAkhir\TaScheduleService::activeSessions()[$mySemhas->sesi_ujian]['label'] ?? '') : '-' }}</strong> ·
                                    Ruangan: <strong>{{ $mySemhas->ruangan_ujian ?? '-' }}</strong>
                                </p>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="1">← Kembali</button>
                                    <a href="{{ route('ta.semhas.print', [$mySemhas, 'penilaian']) }}" target="_blank" class="btn btn-sm btn-outline-primary">Cetak Penilaian</a>
                                    <a href="{{ route('ta.semhas.print', [$mySemhas, 'daftar-hadir']) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Cetak Daftar Hadir</a>
                                    <a href="{{ route('ta.semhas.print', [$mySemhas, 'saran-rekomendasi']) }}" target="_blank" class="btn btn-sm btn-outline-info">Cetak Saran & Rekomendasi</a>
                                    <a href="{{ route('ta.semhas.print', [$mySemhas, 'berita-acara']) }}" target="_blank" class="btn btn-sm btn-outline-dark">Cetak Berita Acara</a>
                                    <button type="button" class="btn btn-sm btn-primary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="3">Lanjut →</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step 4: Upload 5 Berkas Pasca-Semhas --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="semhasWizard" data-step-index="3">
                        @include('tugas_akhir.partials.step_header', ['number' => 4, 'step' => $steps[3]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-files me-1 text-primary"></i> Form Upload 5 Berkas Pasca-Semhas</h6>
                                <form method="POST" action="{{ route('ta.semhas.post-exam.upload', $mySemhas) }}" enctype="multipart/form-data" class="row g-3">
                                    @csrf
                                    @php
                                        $semhasPostDocs = [
                                            'form_pendaftaran' => ['1. Formulir Pendaftaran Semhas', $mySemhas->form_pendaftaran_path],
                                            'berita_acara' => ['2. Berita Acara Ujian Semhas', $mySemhas->berita_acara_path],
                                            'penilaian_semhas' => ['3. Penilaian Seminar Hasil', $mySemhas->penilaian_semhas_path],
                                            'saran_rekomendasi_file' => ['4. Saran & Rekomendasi', $mySemhas->saran_rekomendasi_path],
                                            'daftar_hadir' => ['5. Daftar Hadir Semhas', $mySemhas->daftar_hadir_path],
                                        ];
                                    @endphp
                                    @foreach($semhasPostDocs as $field => [$label, $pathVal])
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">{{ $label }}</label>
                                            <input type="file" name="{{ $field }}" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                            @if($pathVal)
                                                <a class="small" href="{{ route('ta.file', ['path' => $pathVal]) }}" target="_blank">File terunggah</a>
                                            @endif
                                        </div>
                                    @endforeach
                                    <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
                                        <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="2">← Kembali</button>
                                        <button type="submit" class="btn btn-sm btn-primary">Upload Berkas Pasca-Semhas</button>
                                        <button type="button" class="btn btn-sm btn-outline-primary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="4">Lanjut →</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Step 5 & 6: Nilai & Selesai --}}
                    @foreach([4 => 'Nilai P1 & P2 (Input Super Admin)', 5 => 'Status Selesai & Bukti Penyelesaian'] as $sIdx => $sTitle)
                        <div class="wizard-step-pane d-none" data-wizard-id="semhasWizard" data-step-index="{{ $sIdx }}">
                            @include('tugas_akhir.partials.step_header', ['number' => $sIdx + 1, 'step' => $steps[$sIdx]])
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-body p-4">
                                    <h6 class="fw-bold mb-3"><i class="ti ti-award me-1 text-success"></i> {{ $sTitle }}</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-4"><div class="p-2 rounded-3 bg-light text-center"><div class="small text-muted">Nilai P1</div><div class="fw-bold fs-5">{{ $mySemhas->penilaians->firstWhere('evaluator_role', 'P1')?->nilai ?? '-' }}</div></div></div>
                                        <div class="col-4"><div class="p-2 rounded-3 bg-light text-center"><div class="small text-muted">Nilai P2</div><div class="fw-bold fs-5">{{ $mySemhas->penilaians->firstWhere('evaluator_role', 'P2')?->nilai ?? '-' }}</div></div></div>
                                        <div class="col-4"><div class="p-2 rounded-3 bg-primary-subtle text-center"><div class="small text-primary">Rata-rata</div><div class="fw-bold fs-5 text-primary">{{ $mySemhas->averageScore() ?? '-' }}</div></div></div>
                                    </div>
                                    @if($mySemhas->bukti_selesai_terbit_at)
                                        <a href="{{ route('ta.semhas.print', [$mySemhas, 'bukti-selesai']) }}" target="_blank" class="btn btn-sm btn-success mb-2">
                                            <i class="ti ti-certificate me-1"></i> Cetak Bukti Penyelesaian Semhas
                                        </a>
                                    @endif
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="{{ $sIdx - 1 }}">← Kembali</button>
                                        @if($sIdx < 5)
                                            <button type="button" class="btn btn-sm btn-primary wizard-nav-btn" data-wizard-id="semhasWizard" data-target-step="{{ $sIdx + 1 }}">Lanjut →</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
            @endif
        @endif

        {{-- ================= DASHBOARD ADMIN / KOORDINATOR / KAPRODI / DOSEN ================= --}}
        @if($viewMode === 'admin' && $isManager)
            @if($isDosenView)
                @if($isStaffAdmin)
                    <div class="card border-0 shadow-sm rounded-4 mb-3 bg-primary-subtle bg-opacity-25">
                        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="small fw-semibold text-primary-emphasis">
                                <i class="ti ti-eye me-1"></i> Mode Pratinjau Tampilan Dosen (Admin / Kaprodi)
                            </div>
                            <form method="GET" action="{{ route('ta.semhas.admin') }}" class="d-flex align-items-center gap-2" style="min-width: 300px;">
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
                    'title' => 'Roadmap Seminar Hasil — Mahasiswa Anda',
                    'totalStudents' => $stats['total'],
                    'statusFilter' => $statusFilter,
                ])
                @include('tugas_akhir.semhas.dosen_cards')
            @else
                @include('tugas_akhir.partials.roadmap_summary', [
                    'steps' => $roadmapSummary,
                    'title' => 'Roadmap Seminar Hasil — Seluruh Mahasiswa',
                    'totalStudents' => $stats['total'],
                    'statusFilter' => $statusFilter,
                ])

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="fw-bold mb-0">Daftar Pengajuan Seminar Hasil</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="GET" action="{{ route('ta.semhas.admin') }}" class="d-flex gap-2">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Tahap Roadmap</option>
                                @foreach($roadmapSummary as $stepIdx => $step)
                                    <option value="step:{{ $stepIdx }}" @selected($statusFilter === 'step:' . $stepIdx)>
                                        {{ $stepIdx + 1 }}. {{ $step['title'] }} ({{ $step['count'] }})
                                    </option>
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
                        <table class="table table-hover align-middle ta-datatable w-100">
                            <thead>
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>Judul</th>
                                    <th>P1 & P2 Semhas</th>
                                    <th>Verifikasi & ACC</th>
                                    <th>Rata Nilai</th>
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
                                        <td>{{ $row->judul ?? '-' }}</td>
                                        <td class="small">
                                            <div><strong>P1:</strong> {{ $row->p1?->nama_dosen ?? '-' }}</div>
                                            <div><strong>P2:</strong> {{ $row->p2?->nama_dosen ?? '-' }}</div>
                                        </td>
                                        <td class="small">
                                            @php
                                                $nextModalId = match ($row->status) {
                                                    'pengajuan_syarat' => '#verifyModal' . $row->id,
                                                    'terverifikasi', 'menunggu_acc_draft' => '#filesSemhasModal' . $row->id,
                                                    'siap_ujian' => '#scheduleSemhasModal' . $row->id,
                                                    'pasca_ujian' => '#postExamModal' . $row->id,
                                                    default => '#filesSemhasModal' . $row->id,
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
                                            <div class="mt-1">Koor: {{ $row->verifikasi_koordinator ? '✅' : '⏳' }} · Kaprodi: {{ $row->verifikasi_kaprodi ? '✅' : '⏳' }}</div>
                                            <div>Draft P1: {{ $row->acc_draft_p1 ? '✅' : '⏳' }} · P2: {{ $row->acc_draft_p2 ? '✅' : '⏳' }}</div>
                                        </td>
                                        <td class="fw-bold">{{ $row->averageScore() ?? '-' }}</td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#filesSemhasModal{{ $row->id }}">
                                                    <i class="ti ti-folders me-1"></i>Berkas
                                                </button>
                                                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown">Kelola</button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    @if(auth()->user()->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi', 'Koordinator Skripsi', 'Koordinator TA', 'Koordinator Skripsi/TA']))
                                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#verifyModal{{ $row->id }}"><i class="ti ti-users me-1 text-primary"></i> Verifikasi & P1/P2</button></li>
                                                    @endif
                                                    @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin']))
                                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#scheduleSemhasModal{{ $row->id }}"><i class="ti ti-calendar me-1 text-info"></i> Jadwal & Ruangan</button></li>
                                                    @endif
                                                    @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'BAAK', 'Akademik', 'KPS', 'Kaprodi']))
                                                        <li>
                                                            <button type="button" class="dropdown-item btn-ta-revert-status"
                                                                    data-action="{{ route('ta.semhas.status.revert', $row) }}"
                                                                    data-student="{{ $row->mahasiswa?->nama_mahasiswa }}"
                                                                    data-current="{{ $row->status }}">
                                                                <i class="ti ti-rotate-2 me-1 text-warning"></i> Ubah / Kembalikan Tahap
                                                            </button>
                                                        </li>
                                                    @endif
                                                    <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#postExamModal{{ $row->id }}"><i class="ti ti-award me-1 text-warning"></i> Nilai P1/P2 & Selesai</button></li>
                                                    @if(auth()->user()->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi']) || ($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id], true)))
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.semhas.final.approve', $row) }}" class="ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Akhir Semhas untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="ti ti-circle-check me-1 text-success"></i> ACC Akhir</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    @if(auth()->user()->hasRole('Super Admin'))
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.semhas.completion.issue', $row) }}" class="ta-ajax-form">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item fw-semibold"><i class="ti ti-certificate me-1 text-dark"></i> Terbitkan Bukti Selesai</button>
                                                            </form>
                                                        </li>
                                                        @if($row->bukti_selesai_terbit_at)
                                                            <li><a class="dropdown-item" href="{{ route('ta.semhas.print', [$row, 'bukti-selesai']) }}" target="_blank"><i class="ti ti-printer me-1"></i> Cetak Bukti Selesai</a></li>
                                                        @endif
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.semhas.destroy', $row) }}" class="ta-ajax-form" data-confirm="Hapus ajuan Semhas {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                                                @csrf @method('DELETE')
                                                                <button type="submit" class="dropdown-item text-danger"><i class="ti ti-trash me-1"></i> Hapus Ajuan</button>
                                                            </form>
                                                        </li>
                                                    @endif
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
                        {{-- Modal Semua Berkas Semhas --}}
                        <div class="modal fade" id="filesSemhasModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h6 class="modal-title fw-bold">Seluruh Berkas Semhas — {{ $row->mahasiswa?->nama_mahasiswa }}</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        @include('tugas_akhir.partials.doc_review_table', [
                                            'record' => $row,
                                            'reviewRoute' => route('ta.semhas.doc.review', $row),
                                            'docs' => [
                                                'kartu_konsultasi_path' => ['Kartu Konsultasi', $row->kartu_konsultasi_path],
                                                'transkrip_path' => ['Transkrip Akademik', $row->transkrip_path],
                                                'draft_semhas_path' => ['Draft Semhas', $row->draft_semhas_path],
                                                'krs_path' => ['KRS', $row->krs_path],
                                                'bukti_pembayaran_path' => ['Bukti Pembayaran', $row->bukti_pembayaran_path],
                                                'ss_capstone_path' => ['SS Status Capstone', $row->ss_capstone_path],
                                                'ss_sempro_path' => ['SS Status Sempro', $row->ss_sempro_path],
                                                'form_pendaftaran_path' => ['Pasca: Form Pendaftaran Semhas', $row->form_pendaftaran_path],
                                                'berita_acara_path' => ['Pasca: Berita Acara Semhas', $row->berita_acara_path],
                                                'penilaian_semhas_path' => ['Pasca: Penilaian Semhas', $row->penilaian_semhas_path],
                                                'saran_rekomendasi_path' => ['Pasca: Saran & Rekomendasi', $row->saran_rekomendasi_path],
                                                'daftar_hadir_path' => ['Pasca: Daftar Hadir Semhas', $row->daftar_hadir_path],
                                            ],
                                        ])
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Modal Verifikasi & P1/P2 Editable --}}
                        <div class="modal fade" id="verifyModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('ta.semhas.verify', $row) }}" class="modal-content ta-ajax-form">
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

                        {{-- Modal Jadwal Tersinkron Super Admin --}}
                        <div class="modal fade" id="scheduleSemhasModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('ta.semhas.schedule', $row) }}" class="modal-content ta-ajax-form">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title fw-bold">Jadwal & Ruangan Semhas (Tersinkron Sempro)</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body row g-3">
                                        <div class="col-12">
                                            <label class="form-label small">Tanggal Ujian</label>
                                            <input type="date" name="tanggal_ujian" class="form-control" value="{{ $row->tanggal_ujian?->format('Y-m-d') }}" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Sesi</label>
                                            <select name="sesi_ujian" class="form-select" required>
                                                @foreach(\App\Services\TugasAkhir\TaScheduleService::activeSessions() as $sKey => $sInfo)
                                                    <option value="{{ $sKey }}" @selected($row->sesi_ujian === $sKey)>{{ $sInfo['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Ruangan</label>
                                            <select name="ruangan_ujian" class="form-select" required>
                                                @foreach(\App\Services\TugasAkhir\TaScheduleService::activeRooms() as $rm)
                                                    <option value="{{ $rm }}" @selected($row->ruangan_ujian === $rm)>{{ $rm }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-info text-white">Simpan Jadwal</button></div>
                                </form>
                            </div>
                        </div>

                        {{-- Modal Nilai & Pasca Ujian (Hanya P1 & P2) --}}
                        <div class="modal fade" id="postExamModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('ta.semhas.post-exam.store', $row) }}" enctype="multipart/form-data" class="modal-content ta-ajax-form">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title fw-bold">Input Nilai Semhas (P1 & P2) — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body row g-3">
                                        @if(auth()->user()->hasRole('Super Admin'))
                                            <div class="col-6">
                                                <label class="form-label small">Nilai Pembimbing 1 (P1)</label>
                                                <input type="number" step="0.01" min="0" max="100" name="nilai_p1" class="form-control" value="{{ $row->penilaians->firstWhere('evaluator_role', 'P1')?->nilai }}">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small">Nilai Pembimbing 2 (P2)</label>
                                                <input type="number" step="0.01" min="0" max="100" name="nilai_p2" class="form-control" value="{{ $row->penilaians->firstWhere('evaluator_role', 'P2')?->nilai }}">
                                            </div>
                                            <div class="col-12 form-check ms-2">
                                                <input type="checkbox" class="form-check-input" name="set_selesai" value="1" id="semhasDone{{ $row->id }}" @checked($row->status === 'selesai')>
                                                <label class="form-check-label small fw-semibold" for="semhasDone{{ $row->id }}">Ubah status menjadi Selesai</label>
                                            </div>
                                        @else
                                            <div class="col-12">
                                                <label class="form-label small">Nilai Semhas</label>
                                                <input type="number" step="0.01" min="0" max="100" name="nilai" class="form-control">
                                            </div>
                                        @endif
                                        <div class="col-12">
                                            <label class="form-label small">Saran & Rekomendasi</label>
                                            <textarea name="saran_rekomendasi" class="form-control" rows="2">{{ $row->saran_rekomendasi }}</textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-warning">Simpan Nilai & Status</button></div>
                                </form>
                            </div>
                        </div>
                    @endforeach
            @include('tugas_akhir.partials.revert_status_modal', ['statuses' => [
                'pengajuan_syarat' => 'Pengajuan Syarat (Verifikasi)',
                'terverifikasi' => 'Terverifikasi',
                'menunggu_acc_draft' => 'Menunggu ACC Draft',
                'siap_ujian' => 'Siap Ujian',
                'pasca_ujian' => 'Pasca Ujian',
                'selesai' => 'Selesai Semhas',
            ]])
        @endif
    @endif
</div>
@endsection
