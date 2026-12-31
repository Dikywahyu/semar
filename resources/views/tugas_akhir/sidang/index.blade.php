@extends('layouts.app')

@section('title', 'Sidang Tugas Akhir / Skripsi')

@include('tugas_akhir.partials.select2_datatable_scripts')
@include('tugas_akhir.partials.wizard_scripts')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Sidang Tugas Akhir / Skripsi</h3>
                <span class="badge {{ $viewMode === 'student' ? 'bg-info text-white' : ($isDosenView ? 'bg-primary text-white' : 'bg-dark text-white') }} rounded-pill" style="color: #ffffff !important;">
                    {{ $viewMode === 'student' ? 'Tampilan Mahasiswa' : ($isDosenView ? 'Panel Dosen (Bimbingan & Ujian)' : 'Panel Admin & Kaprodi') }}
                </span>
            </div>
            <div class="text-muted">Semester Aktif: <strong>{{ $ctx['semester']?->nama ?? 'Belum ditetapkan' }}</strong></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($isManager)
                @if($viewMode === 'student')
                    <a href="{{ route('ta.sidang.admin') }}" class="btn btn-sm btn-outline-dark">
                        <i class="ti ti-layout-dashboard me-1"></i> Buka Panel {{ $isStaffAdmin ? 'Admin & Kaprodi' : 'Dosen' }}
                    </a>
                @else
                    @if($isStaffAdmin)
                        @if($isDosenView)
                            <a href="{{ route('ta.sidang.admin') }}" class="btn btn-sm btn-outline-dark">
                                <i class="ti ti-table me-1"></i> Mode Admin &amp; Kaprodi
                            </a>
                        @else
                            <a href="{{ route('ta.sidang.admin', ['panel' => 'dosen']) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-cards me-1"></i> Mode Kartu Dosen
                            </a>
                        @endif
                    @endif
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
                    ['title' => 'Berkas Pendaftaran', 'subtitle' => '9 Wajib + Artikel Opsional', 'done' => false],
                    ['title' => 'Verifikasi & Jadwal', 'subtitle' => 'Super Admin (Tersinkron)', 'done' => false],
                    ['title' => 'Berkas Pasca-Sidang', 'subtitle' => '5 Berkas Hasil Sidang', 'done' => false],
                    ['title' => 'Nilai Ujian & Luaran', 'subtitle' => 'P1, P2 & Penguji', 'done' => false],
                    ['title' => 'Status LULUS', 'subtitle' => 'Penetapan Super Admin', 'done' => false],
                ]);
                $defaultStep = collect($steps)->search(fn ($s) => $s['status'] === 'active');
                if ($defaultStep === false) { $defaultStep = count($steps) - 1; }
            @endphp

            @include('tugas_akhir.partials.roadmap', [
                'steps' => $steps,
                'title' => 'Progres Sidang Tugas Akhir',
                'subtitle' => 'Klik langkah pada alur untuk fokus mengisi tahap tersebut; ringkasan informasi tampil pada widget di bawah',
                'wizardId' => 'sidangWizard',
            ])

            @if($mySidang)
                {{-- WIDGET INFORMASI RINGKAS (BERWARNA, BERORNAMEN & ANIMASI) --}}
                @include('tugas_akhir.partials.student_info_widgets', ['cards' => [
                    [
                        'title' => 'Status & Judul',
                        'gradient' => 'linear-gradient(135deg, #3730a3 0%, #4f46e5 100%)',
                        'icon' => 'ti ti-school',
                        'badge' => strtoupper(str_replace('_', ' ', $mySidang->status)),
                        'delete_route' => route('ta.sidang.destroy', $mySidang),
                        'delete_confirm' => 'Hapus ajuan Sidang TA ini beserta seluruh berkasnya?',
                        'lines' => [
                            ['text' => $mySidang->judul ?? '-', 'bold' => true, 'truncate' => true, 'title' => $mySidang->judul],
                        ],
                    ],
                    [
                        'title' => 'Panel Sidang TA',
                        'gradient' => 'linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%)',
                        'icon' => 'ti ti-users',
                        'lines' => [
                            ['text' => 'P1: ' . ($mySidang->p1?->nama_dosen ?? '-')],
                            ['text' => 'P2: ' . ($mySidang->p2?->nama_dosen ?? '-')],
                            ['text' => 'PU: ' . ($mySidang->penguji?->nama_dosen ?? '-')],
                        ],
                    ],
                    [
                        'title' => 'Jadwal & Ruangan',
                        'gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)',
                        'icon' => 'ti ti-calendar-check',
                        'lines' => [
                            ['text' => $mySidang->tanggal_ujian?->format('d-m-Y') ?? 'Belum dijadwalkan', 'bold' => true],
                            ['text' => $mySidang->sesi_ujian ? (\App\Services\TugasAkhir\TaScheduleService::activeSessions()[$mySidang->sesi_ujian]['label'] ?? '') : '-'],
                            ['text' => 'Ruang: ' . ($mySidang->ruangan_ujian ?? '-'), 'bold' => true],
                        ],
                    ],
                    [
                        'title' => 'Nilai Ujian & Luaran',
                        'gradient' => 'linear-gradient(135deg, #047857 0%, #10b981 100%)',
                        'icon' => 'ti ti-trophy',
                        'lines' => [
                            ['text' => 'Ujian: ' . ($mySidang->penilaiansUjian->isNotEmpty() ? number_format((float)$mySidang->penilaiansUjian->avg('nilai'), 2) : '-'), 'bold' => true],
                            ['text' => 'Luaran: ' . ($mySidang->penilaiansLuaran->isNotEmpty() ? number_format((float)$mySidang->penilaiansLuaran->avg('nilai'), 2) : '-'), 'bold' => true],
                            ['text' => 'Verifikasi Admin: ' . ($mySidang->verifikasi_admin ? 'Sudah' : 'Menunggu')],
                        ],
                    ],
                ]])
            @endif

            <div data-wizard-id="sidangWizard" data-default-step="{{ $mySidang ? $defaultStep : 0 }}">
                {{-- Step 1: Berkas Pendaftaran --}}
                <div class="wizard-step-pane d-none" data-wizard-id="sidangWizard" data-step-index="0">
                    @include('tugas_akhir.partials.step_header', ['number' => 1, 'step' => $steps[0]])
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3"><i class="ti ti-file-upload me-2 text-primary"></i>Form Upload Berkas Pendaftaran Sidang Akhir</h6>
                            <form method="POST" action="{{ route('ta.sidang.initial.store') }}" enctype="multipart/form-data" class="row g-3">
                                @csrf
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Judul Tugas Akhir / Skripsi</label>
                                    <input type="text" name="judul" class="form-control form-control-sm" value="{{ old('judul', $mySidang?->judul) }}" required>
                                </div>
                                @php
                                    $sidangRegDocs = [
                                        'bukti_pembayaran' => ['Bukti Pembayaran', $mySidang?->bukti_pembayaran_path, '.pdf,.jpg,.jpeg,.png'],
                                        'ktp' => ['KTP', $mySidang?->ktp_path, '.pdf,.jpg,.jpeg,.png'],
                                        'ijazah_legalisir' => ['Ijazah Legalisir', $mySidang?->ijazah_legalisir_path, '.pdf,.jpg,.jpeg,.png'],
                                        'transkrip' => ['Transkrip', $mySidang?->transkrip_path, '.pdf,.jpg,.jpeg,.png'],
                                        'krs' => ['KRS', $mySidang?->krs_path, '.pdf,.jpg,.jpeg,.png'],
                                        'kartu_konsultasi' => ['Kartu Konsultasi', $mySidang?->kartu_konsultasi_path, '.pdf,.jpg,.jpeg,.png'],
                                        'sertifikat_toefl' => ['Sertifikat TOEFL', $mySidang?->sertifikat_toefl_path, '.pdf,.jpg,.jpeg,.png'],
                                        'sertifikat_komputer' => ['Sertifikat Kompetensi Komputer', $mySidang?->sertifikat_komputer_path, '.pdf,.jpg,.jpeg,.png'],
                                        'draft_ta' => ['Draft Laporan TA (PDF)', $mySidang?->draft_ta_path, '.pdf'],
                                        'bukti_artikel' => ['Bukti Submit Jurnal/Prosiding (Opsional)', $mySidang?->bukti_artikel_path, '.pdf,.jpg,.jpeg,.png'],
                                        'ss_semhas' => ['SS Hasil Semhas (Opsional)', $mySidang?->ss_semhas_path, '.pdf,.jpg,.jpeg,.png'],
                                    ];
                                @endphp
                                @foreach($sidangRegDocs as $field => [$label, $pathVal, $accept])
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1">{{ $label }}</label>
                                        <input type="file" name="{{ $field }}" class="form-control form-control-sm" accept="{{ $accept }}">
                                        @if($pathVal)<a class="small" href="{{ route('ta.file', ['path' => $pathVal]) }}" target="_blank">Lihat File</a>@else<span class="small text-muted">Belum ada</span>@endif
                                    </div>
                                @endforeach
                                <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Berkas Pendaftaran</button>
                                    @if($mySidang)
                                        <button type="button" class="btn btn-sm btn-outline-primary wizard-nav-btn" data-wizard-id="sidangWizard" data-target-step="1">Lanjut →</button>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                @if($mySidang)
                    {{-- Step 2: Verifikasi, Jadwal & Template --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="sidangWizard" data-step-index="1">
                        @include('tugas_akhir.partials.step_header', ['number' => 2, 'step' => $steps[1]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-2"><i class="ti ti-template me-1 text-info"></i> Verifikasi Jadwal & Download Template Otomatis</h6>
                                <p class="small text-muted mb-3">
                                    Verifikasi Admin: <strong>{{ $mySidang->verifikasi_admin ? 'Terverifikasi' : 'Menunggu' }}</strong> ·
                                    Jadwal: <strong>{{ $mySidang->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $mySidang->ruangan_ujian ? '· ' . $mySidang->ruangan_ujian : '' }}</strong>
                                </p>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'berita-acara']) }}" target="_blank" class="btn btn-sm btn-outline-primary">1. Berita Acara</a>
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'nilai-sidang']) }}" target="_blank" class="btn btn-sm btn-outline-success">2. Nilai Sidang</a>
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'nilai-luaran']) }}" target="_blank" class="btn btn-sm btn-outline-info">3. Nilai Luaran</a>
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'permintaan-revisi']) }}" target="_blank" class="btn btn-sm btn-outline-warning">4. Permintaan Revisi</a>
                                    <a href="{{ route('ta.sidang.template', [$mySidang, 'pernyataan-kesediaan-revisi']) }}" target="_blank" class="btn btn-sm btn-outline-dark">5. Pernyataan Kesediaan Revisi</a>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="sidangWizard" data-target-step="0">← Kembali</button>
                                    <button type="button" class="btn btn-sm btn-primary wizard-nav-btn" data-wizard-id="sidangWizard" data-target-step="2">Lanjut →</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: Upload 5 Berkas Pasca-Sidang --}}
                    <div class="wizard-step-pane d-none" data-wizard-id="sidangWizard" data-step-index="2">
                        @include('tugas_akhir.partials.step_header', ['number' => 3, 'step' => $steps[2]])
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3"><i class="ti ti-certificate me-1 text-success"></i> Form Upload 5 Berkas Pasca-Sidang</h6>
                                <form method="POST" action="{{ route('ta.sidang.final.upload', $mySidang) }}" enctype="multipart/form-data" class="row g-3">
                                    @csrf
                                    @php
                                        $sidangPostDocs = [
                                            'berita_acara' => ['1. Berita Acara', $mySidang->berita_acara_path],
                                            'nilai_sidang' => ['2. Nilai Sidang', $mySidang->nilai_sidang_path],
                                            'nilai_luaran' => ['3. Nilai Luaran', $mySidang->nilai_luaran_path],
                                            'permintaan_revisi' => ['4. Permintaan Revisi', $mySidang->permintaan_revisi_path],
                                            'pernyataan_kesediaan_revisi' => ['5. Pernyataan Kesediaan Revisi', $mySidang->pernyataan_kesediaan_revisi_path],
                                            'final_ta_pdf' => ['Final TA PDF (Opsional)', $mySidang->final_ta_pdf_path],
                                        ];
                                    @endphp
                                    @foreach($sidangPostDocs as $field => [$label, $pathVal])
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">{{ $label }}</label>
                                            <input type="file" name="{{ $field }}" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                            @if($pathVal)<a class="small" href="{{ route('ta.file', ['path' => $pathVal]) }}" target="_blank">File terunggah</a>@endif
                                        </div>
                                    @endforeach
                                    <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
                                        <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="sidangWizard" data-target-step="1">← Kembali</button>
                                        <button type="submit" class="btn btn-sm btn-success">Upload Berkas Pasca-Sidang</button>
                                        <button type="button" class="btn btn-sm btn-outline-primary wizard-nav-btn" data-wizard-id="sidangWizard" data-target-step="3">Lanjut →</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Step 4 & 5: Nilai & Status LULUS --}}
                    @foreach([3 => 'Nilai Ujian & Luaran (P1, P2, Penguji)', 4 => 'Penetapan Status LULUS'] as $sIdx => $sTitle)
                        <div class="wizard-step-pane d-none" data-wizard-id="sidangWizard" data-step-index="{{ $sIdx }}">
                            @include('tugas_akhir.partials.step_header', ['number' => $sIdx + 1, 'step' => $steps[$sIdx]])
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-body p-4">
                                    <h6 class="fw-bold mb-3"><i class="ti ti-trophy me-1 text-success"></i> {{ $sTitle }}</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6"><div class="p-3 rounded-3 bg-light text-center"><div class="small text-muted">Rata-rata Nilai Ujian</div><div class="fw-bold fs-4">{{ $mySidang->penilaiansUjian->isNotEmpty() ? number_format((float)$mySidang->penilaiansUjian->avg('nilai'), 2) : '-' }}</div></div></div>
                                        <div class="col-6"><div class="p-3 rounded-3 bg-light text-center"><div class="small text-muted">Rata-rata Nilai Luaran</div><div class="fw-bold fs-4">{{ $mySidang->penilaiansLuaran->isNotEmpty() ? number_format((float)$mySidang->penilaiansLuaran->avg('nilai'), 2) : '-' }}</div></div></div>
                                    </div>
                                    <div class="alert {{ $mySidang->status === 'lulus' ? 'alert-success' : 'alert-secondary' }} mb-3">
                                        Status Saat Ini: <strong>{{ strtoupper(str_replace('_', ' ', $mySidang->status)) }}</strong>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary wizard-nav-btn" data-wizard-id="sidangWizard" data-target-step="{{ $sIdx - 1 }}">← Kembali</button>
                                        @if($sIdx < 4)
                                            <button type="button" class="btn btn-sm btn-primary wizard-nav-btn" data-wizard-id="sidangWizard" data-target-step="{{ $sIdx + 1 }}">Lanjut →</button>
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

        {{-- ================= DASHBOARD ADMIN / KAPRODI / DOSEN ================= --}}
        @if($viewMode === 'admin' && $isManager)
            @if($isDosenView)
                @if($isStaffAdmin)
                    <div class="card border-0 shadow-sm rounded-4 mb-3 bg-primary-subtle bg-opacity-25">
                        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="small fw-semibold text-primary-emphasis">
                                <i class="ti ti-eye me-1"></i> Mode Pratinjau Tampilan Dosen (Admin / Kaprodi)
                            </div>
                            <form method="GET" action="{{ route('ta.sidang.admin') }}" class="d-flex align-items-center gap-2" style="min-width: 300px;">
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
                    'title' => 'Roadmap Sidang Tugas Akhir — Mahasiswa Anda',
                    'totalStudents' => $stats['total'],
                    'statusFilter' => $statusFilter,
                ])
                @include('tugas_akhir.sidang.dosen_cards')
            @else
                @include('tugas_akhir.partials.roadmap_summary', [
                    'steps' => $roadmapSummary,
                    'title' => 'Roadmap Sidang Tugas Akhir — Seluruh Mahasiswa',
                    'totalStudents' => $stats['total'],
                    'statusFilter' => $statusFilter,
                ])

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="fw-bold mb-0">Daftar Pengajuan Sidang Tugas Akhir</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="GET" action="{{ route('ta.sidang.admin') }}" class="d-flex gap-2">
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
                        <table class="table table-hover align-middle ta-datatable w-100">
                            <thead>
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>Judul</th>
                                    <th>Panel (P1 / P2 / PU)</th>
                                    <th>Status & Jadwal</th>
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
                                            <div><strong>PU:</strong> {{ $row->penguji?->nama_dosen ?? '-' }}</div>
                                        </td>
                                        <td class="small">
                                            @php
                                                $nextModalId = match ($row->status) {
                                                    'pengajuan_awal', 'menunggu_acc_pembimbing', 'menunggu_verifikasi_admin' => '#adminSidangModal' . $row->id,
                                                    'siap_ujian', 'pasca_ujian' => '#scoreSidangModal' . $row->id,
                                                    default => '#filesSidangModal' . $row->id,
                                                };
                                            @endphp
                                            <span role="button"
                                                  tabindex="0"
                                                  data-bs-toggle="modal"
                                                  data-bs-target="{{ $nextModalId }}"
                                                  title="Klik untuk lanjut ke proses berikutnya"
                                                  class="badge {{ $row->status === 'selesai' || $row->status === 'lulus' ? 'bg-success' : 'bg-primary' }}"
                                                  style="cursor: pointer;">
                                                {{ $row->status === 'selesai' ? 'SELESAI SIDANG/SKRIPSI' : strtoupper(str_replace('_', ' ', $row->status)) }}
                                                <i class="ti ti-arrow-right ms-1"></i>
                                            </span>
                                            <div class="text-muted mt-1">{{ $row->tanggal_ujian?->format('d-m-Y') ?? '-' }} {{ $row->ruangan_ujian ? '· '.$row->ruangan_ujian : '' }}</div>
                                        </td>
                                        <td class="fw-bold">{{ $row->penilaians->isNotEmpty() ? number_format((float)$row->penilaians->avg('nilai'), 2) : '-' }}</td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#filesSidangModal{{ $row->id }}">
                                                    <i class="ti ti-folders me-1"></i>Berkas
                                                </button>
                                                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown">Kelola</button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id], true) || auth()->user()->hasRole('Super Admin'))
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.sidang.initial.approve', $row) }}" class="ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Awal Sidang TA untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="ti ti-check me-1 text-success"></i> ACC Awal</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'BAAK', 'Akademik', 'KPS', 'Kaprodi']))
                                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#adminSidangModal{{ $row->id }}"><i class="ti ti-calendar me-1 text-primary"></i> Verifikasi & Jadwal</button></li>
                                                        <li>
                                                            <button type="button" class="dropdown-item btn-ta-revert-status"
                                                                    data-action="{{ route('ta.sidang.status.revert', $row) }}"
                                                                    data-student="{{ $row->mahasiswa?->nama_mahasiswa }}"
                                                                    data-current="{{ $row->status }}">
                                                                <i class="ti ti-rotate-2 me-1 text-warning"></i> Ubah / Kembalikan Tahap
                                                            </button>
                                                        </li>
                                                    @endif
                                                    @if($ctx['dosen'] && in_array($ctx['dosen']->id_dosen, [$row->p1_id, $row->p2_id, $row->penguji_id], true) || auth()->user()->hasRole('Super Admin'))
                                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#scoreSidangModal{{ $row->id }}"><i class="ti ti-award me-1 text-warning"></i> Input Nilai</button></li>
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.sidang.final.approve', $row) }}" class="ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Akhir Sidang TA untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="ti ti-circle-check me-1 text-success"></i> ACC Akhir</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    @if(auth()->user()->hasRole('Super Admin'))
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form method="POST" action="{{ route('ta.sidang.destroy', $row) }}" class="ta-ajax-form" data-confirm="Hapus ajuan Sidang TA {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                                                @csrf @method('DELETE')
                                                                <button type="submit" class="dropdown-item text-danger"><i class="ti ti-trash me-1"></i> Hapus Ajuan</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                </ul>
                                                <button type="button" class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">Cetak</button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'sk']) }}" target="_blank">SK Sidang TA</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'berita-acara']) }}" target="_blank">1. Berita Acara</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'nilai-sidang']) }}" target="_blank">2. Nilai Sidang</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'nilai-luaran']) }}" target="_blank">3. Nilai Luaran</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'permintaan-revisi']) }}" target="_blank">4. Permintaan Revisi</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'pernyataan-kesediaan-revisi']) }}" target="_blank">5. Pernyataan Kesediaan Revisi</a></li>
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
                        {{-- Modal Semua Berkas Sidang TA --}}
                        <div class="modal fade" id="filesSidangModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h6 class="modal-title fw-bold">Seluruh Berkas Sidang TA — {{ $row->mahasiswa?->nama_mahasiswa }}</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        @include('tugas_akhir.partials.doc_review_table', [
                                            'record' => $row,
                                            'reviewRoute' => route('ta.sidang.doc.review', $row),
                                            'docs' => [
                                                'bukti_pembayaran_path' => ['Bukti Pembayaran', $row->bukti_pembayaran_path],
                                                'ktp_path' => ['KTP', $row->ktp_path],
                                                'ijazah_legalisir_path' => ['Ijazah Legalisir', $row->ijazah_legalisir_path],
                                                'transkrip_path' => ['Transkrip', $row->transkrip_path],
                                                'krs_path' => ['KRS', $row->krs_path],
                                                'kartu_konsultasi_path' => ['Kartu Konsultasi', $row->kartu_konsultasi_path],
                                                'sertifikat_toefl_path' => ['Sertifikat TOEFL', $row->sertifikat_toefl_path],
                                                'sertifikat_komputer_path' => ['Sertifikat Kompetensi Komputer', $row->sertifikat_komputer_path],
                                                'draft_ta_path' => ['Draft Laporan TA', $row->draft_ta_path],
                                                'bukti_artikel_path' => ['Bukti Submit Artikel (Opsional)', $row->bukti_artikel_path],
                                                'ss_semhas_path' => ['SS Hasil Semhas (Opsional)', $row->ss_semhas_path],
                                                'berita_acara_path' => ['Pasca: Berita Acara', $row->berita_acara_path],
                                                'nilai_sidang_path' => ['Pasca: Nilai Sidang', $row->nilai_sidang_path],
                                                'nilai_luaran_path' => ['Pasca: Nilai Luaran', $row->nilai_luaran_path],
                                                'permintaan_revisi_path' => ['Pasca: Permintaan Revisi', $row->permintaan_revisi_path],
                                                'pernyataan_kesediaan_revisi_path' => ['Pasca: Pernyataan Kesediaan Revisi', $row->pernyataan_kesediaan_revisi_path],
                                                'final_ta_pdf_path' => ['Final TA PDF (Opsional)', $row->final_ta_pdf_path],
                                            ],
                                        ])
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Modal Admin Verifikasi & Jadwal (Update SK + Set Siap Ujian) --}}
                        <div class="modal fade" id="adminSidangModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('ta.sidang.admin.verify-schedule', $row) }}" class="modal-content ta-ajax-form">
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
                                            <label class="form-label small">Sesi</label>
                                            <select name="sesi_ujian" class="form-select form-select-sm" required>
                                                @foreach(\App\Services\TugasAkhir\TaScheduleService::activeSessions() as $sKey => $sInfo)
                                                    <option value="{{ $sKey }}" @selected($row->sesi_ujian === $sKey)>{{ $sInfo['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label small">Ruangan</label>
                                            <select name="ruangan_ujian" class="form-select form-select-sm" required>
                                                @foreach(\App\Services\TugasAkhir\TaScheduleService::activeRooms() as $rm)
                                                    <option value="{{ $rm }}" @selected($row->ruangan_ujian === $rm)>{{ $rm }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-primary">Verifikasi & Set Siap Ujian</button></div>
                                </form>
                            </div>
                        </div>

                        {{-- Modal Nilai Sidang TA (Ujian & Luaran -> LULUS) --}}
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
                        <div class="modal fade" id="scoreSidangModal{{ $row->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form method="POST" action="{{ route('ta.sidang.scores.store', $row) }}" class="modal-content ta-ajax-form">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title fw-bold">Input Nilai Ujian & Luaran Sidang TA — {{ $row->mahasiswa?->nama_mahasiswa }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body row g-3">
                                        @if($isDosenView && $lockedRole)
                                            <div class="col-12">
                                                <label class="form-label small">Sebagai Penilai</label>
                                                <input type="text" class="form-control bg-light fw-semibold" value="{{ $lockedRoleLabel }}" readonly>
                                                <input type="hidden" name="evaluator_role" value="{{ $lockedRole }}">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small">Nilai Ujian Sidang TA</label>
                                                <input type="number" step="0.01" min="0" max="100" name="nilai" class="form-control" required>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small">Nilai Luaran</label>
                                                <input type="number" step="0.01" min="0" max="100" name="nilai_luaran" class="form-control">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label small">Catatan</label>
                                                <textarea name="catatan" class="form-control" rows="2"></textarea>
                                            </div>
                                        @elseif(auth()->user()->hasRole('Super Admin'))
                                            <div class="col-md-4"><label class="form-label small">Nilai Ujian P1</label><input type="number" step="0.01" min="0" max="100" name="ujian_p1" class="form-control form-control-sm"></div>
                                            <div class="col-md-4"><label class="form-label small">Nilai Ujian P2</label><input type="number" step="0.01" min="0" max="100" name="ujian_p2" class="form-control form-control-sm"></div>
                                            <div class="col-md-4"><label class="form-label small">Nilai Ujian PU</label><input type="number" step="0.01" min="0" max="100" name="ujian_pu" class="form-control form-control-sm"></div>
                                            <div class="col-md-4"><label class="form-label small">Nilai Luaran P1</label><input type="number" step="0.01" min="0" max="100" name="luaran_p1" class="form-control form-control-sm"></div>
                                            <div class="col-md-4"><label class="form-label small">Nilai Luaran P2</label><input type="number" step="0.01" min="0" max="100" name="luaran_p2" class="form-control form-control-sm"></div>
                                            <div class="col-md-4"><label class="form-label small">Nilai Luaran PU</label><input type="number" step="0.01" min="0" max="100" name="luaran_pu" class="form-control form-control-sm"></div>
                                            <div class="col-12 form-check ms-2">
                                                <input type="checkbox" class="form-check-input" name="set_lulus" value="1" id="taLulus{{ $row->id }}" @checked($row->status === 'lulus')>
                                                <label class="form-check-label small fw-bold text-success" for="taLulus{{ $row->id }}">Tetapkan Status Mahasiswa: LULUS</label>
                                            </div>
                                        @else
                                            <div class="col-6">
                                                <label class="form-label small">Nilai Ujian Sidang TA</label>
                                                <input type="number" step="0.01" min="0" max="100" name="nilai" class="form-control" required>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small">Nilai Luaran</label>
                                                <input type="number" step="0.01" min="0" max="100" name="nilai_luaran" class="form-control">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label small">Catatan</label>
                                                <textarea name="catatan" class="form-control" rows="2"></textarea>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-warning">Simpan Nilai</button></div>
                                </form>
                            </div>
                        </div>
                    @endforeach
            @include('tugas_akhir.partials.revert_status_modal', ['statuses' => [
                'pengajuan_awal' => 'Pengajuan Awal',
                'menunggu_acc_pembimbing' => 'Menunggu ACC Pembimbing',
                'menunggu_verifikasi_admin' => 'Menunggu Verifikasi Admin',
                'siap_ujian' => 'Siap Ujian',
                'pasca_ujian' => 'Pasca Ujian',
                'selesai' => 'Selesai Sidang/Skripsi',
                'lulus' => 'LULUS',
            ]])
        @endif
    @endif
</div>
@endsection
