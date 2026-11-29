@extends('layouts.app')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    .pkl-page .select2-container--bootstrap-5 .select2-selection {
        border-color: #dce3ed;
        border-radius: 10px;
        min-height: 38px;
    }

    .pkl-page .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered {
        display: flex;
        flex-wrap: wrap;
        gap: .25rem;
        padding: .25rem .4rem;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(function () {
        $('.pkl-examiner-select').each(function () {
            $(this).select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: $(this).data('placeholder') || 'Pilih dosen penguji',
                closeOnSelect: false
            });
        });
    });
</script>
@endpush

@section('content')
<style>
    /* PKL dashboard — modern, responsive visual system */
    .pkl-page {
        --pkl-ink: #172033;
        --pkl-muted: #687386;
        --pkl-line: #e7ebf2;
        --pkl-primary: #3758d6;
        --pkl-surface: #ffffff;
        color: var(--pkl-ink);
        background: #f5f7fb;
        min-height: 100vh;
    }

    .pkl-page .pkl-hero {
        position: relative;
        overflow: hidden;
        isolation: isolate;
        background: linear-gradient(120deg, #172554 0%, #243b80 55%, #3758d6 100%) !important;
        border-radius: 22px !important;
        padding: clamp(1.35rem, 3vw, 2.25rem) !important;
        box-shadow: 0 14px 35px rgba(28, 47, 111, .15) !important;
    }

    .pkl-page .pkl-hero:after {
        content: "";
        position: absolute;
        width: 270px;
        height: 270px;
        border: 1px solid rgba(255, 255, 255, .13);
        border-radius: 50%;
        right: -75px;
        top: -130px;
        box-shadow: 0 0 0 28px rgba(255, 255, 255, .035), 0 0 0 58px rgba(255, 255, 255, .025);
        z-index: -1;
    }

    .pkl-page .pkl-hero h2 {
        font-size: clamp(1.35rem, 2.4vw, 1.9rem);
        letter-spacing: -.035em;
    }

    .pkl-page .pkl-hero p {
        max-width: 700px;
        line-height: 1.65;
        color: rgba(255, 255, 255, .76) !important;
    }

    .pkl-page .card {
        border: 1px solid rgba(226, 232, 240, .85) !important;
        border-radius: 18px !important;
        box-shadow: 0 5px 18px rgba(20, 33, 61, .045) !important;
        transition: box-shadow .2s ease, transform .2s ease;
    }

    .pkl-page .card .card {
        box-shadow: none !important;
    }

    .pkl-page .card h4,
    .pkl-page .card h5,
    .pkl-page .card h6 {
        letter-spacing: -.02em;
        color: #1e293b;
    }

    .pkl-page .form-label {
        color: #475569 !important;
        margin-bottom: .5rem;
    }

    .pkl-page .form-control,
    .pkl-page .input-group-text,
    .pkl-page .form-select {
        border-color: #dce3ed;
        border-radius: 10px;
        min-height: 44px;
        box-shadow: none;
    }

    /* File input: make the native chooser compact and visually consistent */
    .pkl-page input[type="file"].form-control {
        height: auto;
        min-height: 46px;
        padding: .35rem;
        overflow: hidden;
        font-size: .875rem;
        line-height: 1.5;
        background: #fff;
        border: 1px solid #dce3ed;
        border-radius: 10px;
        color: #64748b;
    }

    .pkl-page input[type="file"].form-control::file-selector-button {
        margin: -.35rem .75rem -.35rem -.35rem;
        padding: .72rem 1rem;
        border: 0;
        border-right: 1px solid #dce3ed;
        border-radius: 9px 0 0 9px;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        cursor: pointer;
        transition: background .18s ease;
    }

    .pkl-page input[type="file"].form-control::file-selector-button:hover {
        background: #e2e8f0;
    }

    .pkl-page .status-file-logbook,
    .pkl-page .status-file-kartu_bimbingan,
    .pkl-page [class^="status-file-"] {
        margin-top: .65rem !important;
        font-size: .85rem;
        line-height: 1.5;
    }

    .pkl-page [class^="status-file-"] a {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .3rem .65rem;
        border-radius: 7px;
        background: #eef4ff;
        color: #3156c9;
        font-weight: 600;
        text-decoration: none;
    }

    .pkl-page [class^="status-file-"] a:hover {
        background: #dfe9ff;
        text-decoration: underline;
    }

    .pkl-page textarea.form-control {
        min-height: auto;
    }

    .pkl-page .form-control:focus,
    .pkl-page .form-select:focus {
        border-color: #8ca1ff;
        box-shadow: 0 0 0 .22rem rgba(55, 88, 214, .11);
    }

    .pkl-page .input-group>.input-group-text {
        border-radius: 10px 0 0 10px;
    }

    .pkl-page .input-group>.form-control {
        border-radius: 0 10px 10px 0;
    }

    .pkl-page .btn {
        border-radius: 10px;
        transition: all .18s ease;
    }

    .pkl-page .btn-primary {
        background: #3758d6;
        border-color: #3758d6;
        box-shadow: 0 5px 12px rgba(55, 88, 214, .15);
    }

    .pkl-page .btn-primary:hover {
        background: #2948bf;
        border-color: #2948bf;
        transform: translateY(-1px);
    }

    .pkl-page .table> :not(caption)>*>* {
        padding: .8rem .5rem;
    }

    .pkl-page .table td:first-child {
        color: #718096 !important;
        font-size: .9rem;
    }

    .pkl-page .table td:last-child {
        overflow-wrap: anywhere;
    }

    .pkl-page .list-group-item {
        border-color: #edf0f5;
    }

    .pkl-page .badge {
        font-weight: 600;
        letter-spacing: .01em;
    }

    .pkl-page .timeline-roadmap {
        gap: 0;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
        padding-top: .25rem;
    }

    .pkl-page .timeline-roadmap:before {
        content: "";
        position: absolute;
        left: 6%;
        right: 6%;
        top: 23px;
        height: 2px;
        background: #e7ebf2;
        z-index: 0;
    }

    .pkl-page .timeline-roadmap>div {
        flex: 1 0 135px;
    }

    .pkl-page .timeline-roadmap .rounded-circle {
        width: 46px !important;
        height: 46px !important;
        border: 4px solid #fff;
        box-sizing: content-box;
        box-shadow: 0 0 0 1px #e7ebf2;
    }

    .pkl-page .timeline-roadmap .bg-primary {
        background: #3758d6 !important;
        box-shadow: 0 0 0 1px #cbd5ff, 0 5px 15px rgba(55, 88, 214, .2) !important;
    }

    .pkl-page .timeline-roadmap .bg-success {
        background: #159570 !important;
    }

    .pkl-page .timeline-roadmap .small {
        line-height: 1.45;
        max-width: 145px;
        margin-left: auto;
        margin-right: auto;
    }

    .pkl-page .border-start.border-4 {
        border-radius: 14px !important;
    }

    .pkl-page .modal-content {
        border-radius: 18px !important;
        overflow: hidden;
    }

    .pkl-page .modal-header,
    .pkl-page .modal-footer {
        background: #f8fafc !important;
    }

    @media (max-width: 767.98px) {
        .pkl-page {
            padding-left: .75rem;
            padding-right: .75rem;
        }

        .pkl-page .pkl-hero {
            border-radius: 17px !important;
        }

        .pkl-page .pkl-hero .d-flex {
            align-items: flex-start !important;
            gap: 1rem;
            flex-direction: column;
        }

        .pkl-page .pkl-hero .btn {
            align-self: flex-start;
        }

        .pkl-page .card.p-4 {
            padding: 1.15rem !important;
        }

        .pkl-page .timeline-roadmap {
            justify-content: flex-start !important;
        }

        .pkl-page .timeline-roadmap:before {
            left: 25px;
            right: auto;
            width: calc(100% - 50px);
        }

        .pkl-page .timeline-roadmap>div {
            flex: 0 0 135px;
        }

        .pkl-page .table td {
            display: block;
            width: 100% !important;
            padding: .35rem .25rem !important;
        }

        .pkl-page .table tr {
            display: block;
            padding: .55rem 0;
            border-bottom: 1px solid #edf0f5;
        }

        .pkl-page .table tr:last-child {
            border-bottom: 0;
        }

        .pkl-page .table td:last-child {
            padding-top: .15rem !important;
        }

        .pkl-page .table td:last-child:before {
            content: "";
        }

        .pkl-page #btnSelesaiPkl {
            white-space: normal;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .pkl-page .card,
        .pkl-page .btn {
            transition: none;
        }
    }
</style>

<div class="container-fluid py-4 min-vh-100 pkl-page">
    <!-- Header Banner -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm rounded-4 bg-gradient text-white p-4 pkl-hero" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="fw-bold mb-1 text-white"><i class="ti ti-briefcase me-2 text-white"></i>Portal Praktik Kerja Lapangan (PKL)</h2>
                        <p class="text-white-50 mb-0">Kelola tahapan magang, pantau roadmap progres secara real-time, dan unggah berkas dengan mudah.</p>
                    </div>
                    @if($pengajuan?->schedule_approved_at)
                    <p class="small text-muted">Terakhir diperbarui oleh {{ $pengajuan->scheduleApprover?->name ?? 'pengguna sistem' }} ({{ $pengajuan->scheduleApprover?->getRoleNames()->implode(', ') ?: 'aktor tidak tersedia' }}) pada {{ $pengajuan->schedule_approved_at->format('d M Y H:i') }}.</p>
                    @endif
                    @if($pengajuan && $pengajuan->status == 'Pengajuan & Verifikasi Admin')
                    <div>
                        @if($pengajuan->isVerifiedRejected())
                        <button type="button" class="btn btn-danger btn-sm fw-semibold px-3 py-2 rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#modalGantiInstansi">
                            <i class="ti ti-building-store me-1"></i> Cari & Ajukan Instansi Lain
                        </button>
                        @else
                        <button type="button" class="btn btn-outline-light btn-sm fw-semibold px-3 py-2 rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#modalEditPengajuan">
                            <i class="ti ti-edit me-1"></i> Edit Data Pengajuan
                        </button>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @if($isActingAsProfile)
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div><strong>Mode bertindak sebagai mahasiswa:</strong> {{ $mahasiswa->nama_mahasiswa }} ({{ $mahasiswa->nim }}). Aksi akan dicatat atas akun {{ auth()->user()->name }}.</div>
        <form method="GET" action="{{ route('pkl.mahasiswa.index') }}" class="d-flex gap-2">
            <select name="id_registrasi_mahasiswa" class="form-select form-select-sm" required>
                @foreach($availableProfiles as $profile)
                <option value="{{ $profile->id_registrasi_mahasiswa }}" @selected($profile->id_registrasi_mahasiswa === $mahasiswa->id_registrasi_mahasiswa)>{{ $profile->nama_mahasiswa }} ({{ $profile->nim }})</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-primary">Ganti Profil</button>
        </form>
    </div>
    @endif

    <div class="row">
        @if(!$pengajuan)
        <!-- ========================================== -->
        <!-- KONDISI 1: FORM PENGAJUAN PKL MANDIRI      -->
        <!-- ========================================== -->
        <div class="col-md-12">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                    <div class="bg-primary-subtle text-primary p-3 rounded-4 me-3 fs-4">
                        <i class="ti ti-file-text"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold text-slate-800 mb-1">Formulir Pengajuan PKL Mandiri</h4>
                        <p class="text-muted small mb-0">Silakan isi data instansi tempat Anda melaksanakan PKL beserta dokumen surat balasan/proposal pendukung.</p>
                    </div>
                </div>

                <form action="{{ route('pkl.mahasiswa.store') }}" method="POST" enctype="multipart/form-data" id="formPengajuanPkl">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold text-secondary small">Nama Instansi / Perusahaan <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="ti ti-building text-muted"></i></span>
                                <input type="text" name="nama_instansi" class="form-control border-start-0 ps-0" placeholder="Cth: PT. Telkom Indonesia, Tbk" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold text-secondary small">Bidang / Unit Kerja <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="ti ti-sitemap text-muted"></i></span>
                                <input type="text" name="unit_kerja" class="form-control border-start-0 ps-0" placeholder="Cth: Divisi Software Engineering" required>
                            </div>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label fw-semibold text-secondary small">Alamat Lengkap Instansi <span class="text-danger">*</span></label>
                            <textarea name="alamat_instansi" class="form-control" rows="2" placeholder="Cth: Jl. Raya Gubeng No. 46, Surabaya" required></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold text-secondary small">Rencana Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mulai" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold text-secondary small">Rencana Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_selesai" class="form-control" required>
                        </div>
                        @foreach([
                        'berkas_proposal' => ['Proposal ke Tempat PKL', '.pdf'],
                        'surat_jalan_pkl' => ['Surat Jalan PKL', '.pdf,.jpg,.jpeg,.png'],
                        'surat_balasan_instansi' => ['Surat Balasan Instansi', '.pdf,.jpg,.jpeg,.png'],
                        ] as $field => [$label, $accept])
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold text-secondary small">{{ $label }} <span class="text-danger">*</span></label>
                            <input type="file" name="{{ $field }}" class="form-control file-pengajuan-awal" data-field="{{ $field }}" accept="{{ $accept }}" required>
                            <small class="text-muted">Maksimum 2MB per berkas.</small>
                        </div>
                        @endforeach
                    </div>
                    <div class="mt-4 text-end">
                        <button type="submit" id="btnSubmitPengajuan" class="btn btn-primary fw-semibold px-4 py-2 rounded-3 shadow-sm">
                            <span class="btn-text"><i class="ti ti-send me-1"></i> Kirim Pengajuan PKL</span>
                            <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @else
        <!-- ========================================== -->
        <!-- KONDISI 2: DASHBOARD & ROADMAP PROGRES     -->
        <!-- ========================================== -->

        @php
        $statusList = [
        'Pengajuan & Verifikasi Admin',
        'Pelaksanaan PKL & Bimbingan',
        'Verifikasi Berkas Admin',
        'Dijadwalkan Ujian',
        'Ujian Seminar & Penilaian',
        'Revisi Laporan',
        'Selesai'
        ];

        $currentStatus =$pengajuan->status;
        $currentIndex = array_search($currentStatus,$statusList);
        if ($currentIndex === false)$currentIndex = 0;
        @endphp

        <!-- Modal Edit Pengajuan -->
        @if($pengajuan->status == 'Pengajuan & Verifikasi Admin')
        <div class="modal fade" id="modalEditPengajuan" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header border-bottom px-4 bg-light">
                        <h5 class="modal-title fw-bold text-slate-800">Edit Data Pengajuan PKL</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('pkl.mahasiswa.update', $pengajuan->id) }}" method="POST" enctype="multipart/form-data" id="formEditPengajuan">
                        @csrf
                        @method('PUT')
                        <div class="modal-body p-4 text-start">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Nama Instansi / Perusahaan</label>
                                    <input type="text" name="nama_instansi" class="form-control" value="{{ $pengajuan->nama_instansi }}" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Bidang / Unit Kerja</label>
                                    <input type="text" name="unit_kerja" class="form-control" value="{{ $pengajuan->unit_kerja }}" required>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label fw-semibold small">Alamat Lengkap Instansi</label>
                                    <textarea name="alamat_instansi" class="form-control" rows="2" required>{{ $pengajuan->alamat_instansi }}</textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Rencana Tanggal Mulai</label>
                                    <input type="date" name="tanggal_mulai" class="form-control" value="{{ $pengajuan->tanggal_mulai?->format('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Rencana Tanggal Selesai</label>
                                    <input type="date" name="tanggal_selesai" class="form-control" value="{{ $pengajuan->tanggal_selesai?->format('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label fw-semibold small">Ganti Proposal PKL (Opsional, PDF max 5MB)</label>
                                    <input type="file" name="berkas_proposal" class="form-control" accept=".pdf">
                                    @if($pengajuan->berkas_proposal)
                                    <small class="text-muted d-mt-1">Proposal saat ini: <a href="{{ asset('storage/' . $pengajuan->berkas_proposal) }}" target="_blank">Lihat File</a></small>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-top px-4 py-3 bg-light">
                            <button type="button" class="btn btn-light border text-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Ajukan Instansi Lain (Jika Pengajuan Ditolak) -->
        <div class="modal fade" id="modalGantiInstansi" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header border-bottom px-4 bg-danger text-white">
                        <div>
                            <h5 class="modal-title fw-bold text-white"><i class="ti ti-building-store me-2"></i>Pengajuan Instansi / Tempat PKL Lain</h5>
                            <small class="text-white-50">Pengajuan ke instansi sebelumnya ditolak. Harap isi data tempat PKL baru yang telah Anda dapatkan.</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('pkl.mahasiswa.ganti-instansi', $pengajuan->id) }}" method="POST" enctype="multipart/form-data" id="formGantiInstansi">
                        @csrf
                        <div class="modal-body p-4 text-start">
                            @if($pengajuan->alasan_penolakan || $pengajuan->catatan_admin)
                            <div class="alert alert-danger border-danger-subtle d-flex align-items-start mb-4">
                                <i class="ti ti-alert-circle fs-4 me-2 flex-shrink-0 mt-1"></i>
                                <div>
                                    <strong class="d-block">Alasan Penolakan dari Admin / Kaprodi:</strong>
                                    <span style="white-space: pre-line;">{{ $pengajuan->alasan_penolakan ?? $pengajuan->catatan_admin }}</span>
                                </div>
                            </div>
                            @endif

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Nama Instansi / Perusahaan Baru <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_instansi" class="form-control" placeholder="Cth: PT. Baru Indonesia" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Bidang / Unit Kerja Baru <span class="text-danger">*</span></label>
                                    <input type="text" name="unit_kerja" class="form-control" placeholder="Cth: Divisi IT / Operasional" required>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label fw-semibold small">Alamat Lengkap Instansi Baru <span class="text-danger">*</span></label>
                                    <textarea name="alamat_instansi" class="form-control" rows="2" placeholder="Alamat lengkap instansi baru..." required></textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Rencana Tanggal Mulai <span class="text-danger">*</span></label>
                                    <input type="date" name="tanggal_mulai" class="form-control" value="{{ $pengajuan->tanggal_mulai?->format('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Rencana Tanggal Selesai <span class="text-danger">*</span></label>
                                    <input type="date" name="tanggal_selesai" class="form-control" value="{{ $pengajuan->tanggal_selesai?->format('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label fw-semibold small">Unggah Proposal PKL Baru (PDF max 2MB, Opsional)</label>
                                    <input type="file" name="berkas_proposal" class="form-control" accept=".pdf">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Unggah Surat Jalan PKL Baru (PDF/JPG, Opsional)</label>
                                    <input type="file" name="surat_jalan_pkl" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold small">Unggah Surat Balasan Instansi Baru (PDF/JPG, Opsional)</label>
                                    <input type="file" name="surat_balasan_instansi" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-top px-4 py-3 bg-light">
                            <button type="button" class="btn btn-light border text-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger fw-semibold px-4"><i class="ti ti-send me-1"></i> Kirim Pengajuan Instansi Baru</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        <!-- Roadmap Progres Visual Modern -->
        <div class="col-md-12 mb-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold text-slate-800 mb-4"><i class="ti ti-map-pins text-primary me-2"></i>Roadmap Progres Tahapan PKL</h5>

                <div class="timeline-roadmap d-flex justify-content-between position-relative overflow-x-auto pb-3 px-2">
                    @foreach($statusList as $index =>$step)
                    @php
                    $isPassed = $index <$currentIndex;
                        $isCurrent=$index==$currentIndex;

                        $badgeClass='bg-light text-muted border' ;$iconClass='ti ti-circle text-muted' ;
                        if ($isPassed) {
                        $badgeClass='bg-success text-white shadow-sm' ;$iconClass='ti ti-check text-white' ;
                        } elseif ($isCurrent) {
                        $badgeClass='bg-primary text-white shadow-lg animate-pulse' ;$iconClass='ti ti-loader text-white' ;
                        }
                        @endphp

                        <div class="text-center position-relative px-2" style="min-width: 150px; z-index: 2;">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center {{ $badgeClass }}" style="width: 45px; height: 45px; font-size: 1.2rem;">
                            <i class="{{ $iconClass }}"></i>
                        </div>
                        <div class="mt-2 small fw-bold {{ $isCurrent ? 'text-primary' : ($isPassed ? 'text-success' : 'text-muted') }}">
                            {{ $step }}
                        </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    @if($pengajuan->status === 'Pengajuan & Verifikasi Admin')
        @if($pengajuan->isVerifiedRejected())
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-danger text-white mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center">
                    <div class="bg-white text-danger p-3 rounded-circle me-3 fs-3">
                        <i class="ti ti-alert-triangle"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-white mb-1">Pengajuan Tempat PKL Ditolak oleh Admin / Kaprodi</h5>
                        <p class="text-white-50 mb-0">Pengajuan tempat PKL di <strong>{{ $pengajuan->nama_instansi }}</strong> tidak disetujui. Anda <strong>diwajibkan untuk mencari dan mengajukan instansi lain</strong>.</p>
                    </div>
                </div>
                <button type="button" class="btn btn-light text-danger fw-bold px-4 py-2 rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#modalGantiInstansi">
                    <i class="ti ti-building-store me-1"></i> Cari & Ajukan Instansi Lain
                </button>
            </div>
            @if($pengajuan->alasan_penolakan || $pengajuan->catatan_admin)
            <div class="mt-3 p-3 bg-white text-dark rounded-3 border-start border-4 border-warning shadow-sm">
                <span class="small fw-bold text-danger d-block mb-1"><i class="ti ti-message-dots me-1"></i> Alasan Penolakan dari Admin / Kaprodi:</span>
                <p class="mb-0 fw-medium" style="white-space: pre-line;">{{ $pengajuan->alasan_penolakan ?? $pengajuan->catatan_admin }}</p>
            </div>
            @endif
        </div>
        @elseif($pengajuan->isVerifiedApproved())
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-success-subtle border-start border-4 border-success mb-4">
            <div class="d-flex align-items-center">
                <div class="text-success p-2 rounded-circle me-3 fs-3">
                    <i class="ti ti-circle-check"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-success mb-1">Pengajuan Tempat PKL Telah Disetujui!</h5>
                    <p class="text-muted small mb-0">Instansi <strong>{{ $pengajuan->nama_instansi }}</strong> telah diverifikasi dan disetujui oleh Admin / Kaprodi. Silakan lanjutkan dengan <strong>memilih Dosen Pembimbing PKL</strong> di bawah ini.</p>
                </div>
            </div>
        </div>
        @else
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-warning-subtle border-start border-4 border-warning mb-4">
            <div class="d-flex align-items-center">
                <div class="text-warning-emphasis p-2 rounded-circle me-3 fs-3">
                    <i class="ti ti-clock-pause"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-warning-emphasis mb-1">Menunggu Verifikasi Tempat PKL oleh Admin / Kaprodi</h5>
                    <p class="text-muted small mb-0">Pengajuan tempat PKL di <strong>{{ $pengajuan->nama_instansi }}</strong> sedang ditinjau oleh Admin atau Koordinator Program Studi (Kaprodi). Anda baru dapat memilih dosen pembimbing setelah pengajuan ini disetujui.</p>
                </div>
            </div>
        </div>
        @endif
    @endif

    <!-- Informasi Instansi Card -->
    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <h5 class="fw-bold mb-3 text-slate-800"><i class="ti ti-info-circle text-info me-2"></i>Informasi Instansi & Status</h5>
        <table class="table table-borderless align-middle mb-0">
            <tr>
                <td class="text-muted w-25">Nama Instansi</td>
                <td class="fw-semibold text-dark">: {{ $pengajuan->nama_instansi }}</td>
            </tr>
            <tr>
                <td class="text-muted">Unit / Bidang</td>
                <td class="fw-semibold text-dark">: {{ $pengajuan->unit_kerja ?? '-' }}</td>
            </tr>
            <tr>
                <td class="text-muted">Alamat</td>
                <td class="fw-semibold text-dark">: {{ $pengajuan->alamat_instansi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="text-muted">Dosen Pembimbing</td>
                <td class="fw-semibold text-dark">: <span class="badge bg-info-subtle text-info px-2 py-1">{{ $pengajuan->dosenPembimbing->nama_dosen ?? 'Belum Diploting' }}</span></td>
            </tr>
            <tr>
                <td class="text-muted">Status Verifikasi Ajuan</td>
                <td>: 
                    @if($pengajuan->status === 'Pengajuan & Verifikasi Admin')
                        @if($pengajuan->isVerifiedRejected())
                            <span class="badge bg-danger text-white px-3 py-2 fw-bold"><i class="ti ti-x me-1"></i> Ditolak (Wajib Cari Instansi Lain)</span>
                        @elseif($pengajuan->isVerifiedApproved())
                            <span class="badge bg-success text-white px-3 py-2 fw-bold"><i class="ti ti-check me-1"></i> Disetujui Admin / Kaprodi</span>
                        @else
                            <span class="badge bg-warning text-dark px-3 py-2 fw-bold"><i class="ti ti-clock me-1"></i> Menunggu Verifikasi Admin / Kaprodi</span>
                        @endif
                    @else
                        <span class="badge bg-success-subtle text-success px-3 py-2 fw-bold"><i class="ti ti-check me-1"></i> Terverifikasi</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="text-muted">Tahapan Alur PKL</td>
                <td>: <span class="badge bg-primary-subtle text-primary px-3 py-2 fw-bold">{{ $pengajuan->status }}</span></td>
            </tr>
            @if($pengajuan->status === 'Selesai' && $pengajuan->nilai_akhir !== null)
            <tr>
                <td class="text-muted">Nilai Akhir</td>
                <td>: <span class="badge bg-success-subtle text-success fs-6 px-3 py-1">{{ number_format((float) $pengajuan->nilai_akhir, 2) }}</span></td>
            </tr>
            @endif
        </table>
    </div>


    <!-- Detail Informasi PKL & Aksi Interaktif -->
    <div class="col-md-8">
        @php
        $genericDocuments = $pengajuan->berkasSeminar->keyBy('jenis_berkas');
        $uploadDocument = function ($kind) use ($pengajuan) {
        return route('pkl.mahasiswa.upload-dokumen', $pengajuan->id);
        };
        $dokumenPendaftaranLengkap = filled($pengajuan->berkas_proposal)
            && collect(['surat_jalan_pkl', 'surat_balasan_instansi'])
                ->every(fn($kind) => filled($genericDocuments->get($kind)?->path_berkas));
        $berkasPendaftaran = [
            'proposal' => ['Proposal ke Tempat PKL', $pengajuan->berkas_proposal],
            'surat_jalan_pkl' => ['Surat Jalan PKL', $genericDocuments->get('surat_jalan_pkl')?->path_berkas],
            'surat_balasan_instansi' => ['Surat Balasan Instansi', $genericDocuments->get('surat_balasan_instansi')?->path_berkas],
        ];
        $arsipLabels = [
            'proposal' => 'Proposal ke Tempat PKL',
            'surat_jalan_pkl' => 'Surat Jalan PKL',
            'surat_balasan_instansi' => 'Surat Balasan Instansi',
            'berkas_bukti_survei' => 'Bukti Survei PKL',
            'berkas_surat_balasan' => 'Surat Balasan Instansi (Arsip Lama)',
            'berkas_logbook' => 'Logbook PKL',
            'draft_laporan' => 'Draft Laporan PKL',
            'kartu_konsultasi' => 'Kartu Konsultasi',
            'transkrip_sementara' => 'Transkrip Sementara',
            'krs' => 'Kartu Rencana Studi (KRS)',
            'lampiran_gambar_kerja' => 'Lampiran Gambar Kerja',
            'lampiran_rab' => 'Lampiran RAB',
            'berkas_nilai_pamong' => 'Lembar Penilaian Pamong',
            'berkas_persetujuan_pamong' => 'Surat Persetujuan Pamong',
            'formulir_pendaftaran_ujian' => 'Formulir Pendaftaran Ujian',
            'berita_acara_ujian' => 'Berita Acara Ujian',
            'formulir_nilai' => 'Formulir Nilai',
            'permohonan_revisi' => 'Formulir Permohonan Revisi',
            'laporan_final' => 'Laporan Final',
            'lampiran_teknis' => 'Lampiran Teknis (Gambar AutoCAD / RAB)',
            'rekap_nilai' => 'Rekap Nilai',
            'berkas_laporan_revisi' => 'Laporan Revisi',
            'berkas_lembar_pengesahan' => 'Lembar Pengesahan',
        ];
        $arsipDokumen = $genericDocuments
            ->filter(fn ($document) => filled($document->path_berkas))
            ->mapWithKeys(fn ($document) => [
                $document->jenis_berkas => [
                    'label' => $arsipLabels[$document->jenis_berkas] ?? ucfirst(str_replace('_', ' ', $document->jenis_berkas)),
                    'path' => $document->path_berkas,
                    'status' => $document->status_verifikasi ?: 'Belum diverifikasi',
                ],
            ]);
        foreach ([
            'berkas_proposal' => ['Proposal ke Tempat PKL', 'proposal'],
            'surat_jalan_pkl' => ['Surat Jalan PKL', 'surat_jalan_pkl'],
            'surat_balasan_instansi' => ['Surat Balasan Instansi', 'surat_balasan_instansi'],
            'berkas_bukti_survei' => ['Bukti Survei PKL', 'berkas_bukti_survei'],
            'berkas_surat_balasan' => ['Surat Balasan Instansi (Arsip Lama)', 'berkas_surat_balasan'],
            'berkas_logbook' => ['Logbook PKL', 'berkas_logbook'],
            'berkas_draft_laporan' => ['Draft Laporan PKL', 'draft_laporan'],
            'berkas_kartu_bimbingan' => ['Kartu Konsultasi', 'kartu_konsultasi'],
            'berkas_nilai_pamong' => ['Lembar Penilaian Pamong', 'berkas_nilai_pamong'],
            'berkas_persetujuan_pamong' => ['Surat Persetujuan Pamong', 'berkas_persetujuan_pamong'],
            'berkas_laporan_revisi' => ['Laporan Revisi', 'berkas_laporan_revisi'],
            'berkas_lembar_pengesahan' => ['Lembar Pengesahan', 'berkas_lembar_pengesahan'],
        ] as $field => [$label, $kind]) {
            if (filled($pengajuan->{$field}) && ! $arsipDokumen->has($kind)) {
                $arsipDokumen->put($kind, [
                    'label' => $label,
                    'path' => $pengajuan->{$field},
                    'status' => 'Tersimpan',
                ]);
            }
        }
        @endphp

        @if(in_array($pengajuan->status, ['Pengajuan & Verifikasi Admin', 'Pelaksanaan PKL & Bimbingan'], true))
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 border-start border-4 border-info">
            <h5 class="fw-bold mb-1"><i class="ti ti-file-certificate text-info me-2"></i>Dokumen Pendaftaran PKL · Semester 6</h5>
            <p class="text-muted small mb-3">Lengkapi berkas awal PKL. Proposal yang dikirim saat pengajuan tetap dapat diganti di sini.</p>
            <div class="row g-3">
                @foreach($berkasPendaftaran as $kind => [$label, $path])
                <div class="col-md-6">
                    <form action="{{ route('pkl.mahasiswa.upload-berkas-satuan', $pengajuan->id) }}" method="POST" enctype="multipart/form-data" class="border rounded-3 p-3 h-100 document-upload-form">
                        @csrf
                        <input type="hidden" name="field" value="{{ $kind === 'proposal' ? 'berkas_proposal' : $kind }}">
                        <label class="form-label fw-semibold small">{{ $label }}</label>
                        <input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            @if($path)
                            <a class="btn btn-sm btn-outline-primary fw-semibold" href="{{ url('pkl/view-file/' . $path) }}" target="_blank"><i class="ti ti-eye me-1"></i>Lihat Berkas</a>
                            @else
                            <span class="small text-muted">Belum diunggah</span>
                            @endif
                            <button class="btn btn-sm btn-outline-primary" type="submit">Upload</button>
                        </div>
                    </form>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($pengajuan->status === 'Pengajuan & Verifikasi Admin' && !$pengajuan->dosen_pembimbing_id)
            @if($pengajuan->isVerifiedRejected())
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 border-start border-4 border-danger">
                <h5 class="fw-bold mb-2 text-danger"><i class="ti ti-lock text-danger me-2"></i>Pilihan Dosen Pembimbing Dinonaktifkan</h5>
                <p class="text-danger fw-semibold small mb-2">Pengajuan ke instansi sebelumnya ditolak oleh Admin / Kaprodi.</p>
                <p class="text-muted small mb-3">Anda <strong>diwajibkan untuk mencari dan mengajukan instansi lain</strong> terlebih dahulu. Pemilihan dosen pembimbing baru dapat dilakukan setelah pengajuan instansi baru Anda diverifikasi dan disetujui.</p>
                <div>
                    <button type="button" class="btn btn-danger btn-sm fw-bold px-3 py-2 rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#modalGantiInstansi">
                        <i class="ti ti-building-store me-1"></i> Cari & Ajukan Instansi Lain Sekarang
                    </button>
                </div>
            </div>
            @elseif(!$pengajuan->isVerifiedApproved())
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 border-start border-4 border-secondary">
                <h5 class="fw-bold mb-2 text-secondary"><i class="ti ti-lock text-secondary me-2"></i>Pilih Dosen Pembimbing PKL (Terkunci)</h5>
                <p class="text-muted small mb-0">Pemilihan dosen pembimbing saat ini masih terkunci. Tempat PKL Anda di <strong>{{ $pengajuan->nama_instansi }}</strong> harus <strong>diverifikasi & disetujui terlebih dahulu oleh Admin atau Kaprodi</strong> sebelum Anda dapat memilih dosen pembimbing.</p>
            </div>
            @else
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 border-start border-4 border-success">
                <h5 class="fw-bold mb-2 text-success"><i class="ti ti-user-check text-success me-2"></i>Pilih Dosen Pembimbing PKL</h5>
                @if($dokumenPendaftaranLengkap)
                <p class="text-muted small">Tempat PKL telah diverifikasi & disetujui! Berkas pendaftaran lengkap. Pilih dosen pembimbing untuk memulai pelaksanaan PKL.</p>
                <form action="{{ route('pkl.mahasiswa.plot-pembimbing', $pengajuan->id) }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Dosen Pembimbing</label>
                        <select class="form-select" name="dosen_pembimbing_id" required>
                            <option value="">Pilih dosen pembimbing</option>
                            @foreach($dosensPembimbing as $dosenPilihan)
                            <option value="{{ $dosenPilihan->id_dosen }}">{{ $dosenPilihan->nama_dosen }}{{ $dosenPilihan->nidn ? ' · ' . $dosenPilihan->nidn : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><button class="btn btn-success w-100 fw-semibold" type="submit"><i class="ti ti-check me-1"></i> Pilih Pembimbing & Mulai PKL</button></div>
                </form>
                @else
                <p class="text-muted small mb-2">Tempat PKL telah disetujui! Lengkapi formulir dan unggah seluruh berkas pendaftaran sebelum memilih pembimbing.</p>
                <div class="small text-muted">Syarat: Proposal ke Tempat PKL, Surat Jalan PKL, dan Surat Balasan Instansi.</div>
                @endif
            </div>
            @endif
        @endif

        @if(in_array($pengajuan->status, ['Ujian Seminar & Penilaian', 'Revisi Laporan'], true))
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 border-start border-4 border-warning">
            <h5 class="fw-bold mb-1"><i class="ti ti-file-check text-warning me-2"></i>Dokumen Akhir PKL</h5>
            <p class="text-muted small">Unggah semua dokumen ujian dan hasil revisi. Kelulusan diterbitkan setelah ACC akhir pembimbing dan nilai pembimbing tersimpan.</p>
            <div class="row g-3">
                @foreach([
                'formulir_pendaftaran_ujian' => 'Formulir Pendaftaran Ujian',
                'berita_acara_ujian' => 'Berita Acara Ujian',
                'formulir_nilai' => 'Formulir Nilai',
                'permohonan_revisi' => 'Formulir Permohonan Revisi (Setelah Ujian)',
                'laporan_final' => 'Laporan Final',
                'lampiran_gambar_kerja' => 'Lampiran Gambar Kerja',
                'lampiran_rab' => 'Lampiran RAB',
                ] as $kind => $label)
                @php $doc = $genericDocuments->get($kind); @endphp
                <div class="col-md-6">
                    <form action="{{ route('pkl.mahasiswa.upload-berkas-satuan', $pengajuan->id) }}" method="POST" enctype="multipart/form-data" class="border rounded-3 p-3 h-100 document-upload-form">
                        @csrf
                        <input type="hidden" name="field" value="{{ $kind }}">
                        <label class="form-label fw-semibold small">{{ $label }}</label>
                        <input type="file" name="file" class="form-control form-control-sm" accept="{{ in_array($kind, ['lampiran_teknis', 'lampiran_gambar_kerja', 'lampiran_rab'], true) ? '.pdf,.jpg,.jpeg,.png,.dwg,.dxf,.xls,.xlsx,.csv,.zip' : '.pdf,.jpg,.jpeg,.png' }}" required>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="small {{ $doc ? ($doc->status_verifikasi === 'Valid' ? 'text-success' : ($doc->status_verifikasi === 'Ditolak' ? 'text-danger' : 'text-warning')) : 'text-muted' }}">
                                {{ $doc ? $doc->status_verifikasi : 'Belum diunggah' }}
                            </span>
                            <div class="d-flex gap-2">
                                @if($doc)<a class="btn btn-sm btn-primary fw-semibold shadow-sm" href="{{ url('pkl/view-file/' . $doc->path_berkas) }}" target="_blank" rel="noopener"><i class="ti ti-eye me-1"></i>Lihat berkas</a>@endif
                                <button class="btn btn-sm btn-outline-primary" type="submit">Upload</button>
                            </div>
                        </div>
                        @if($doc?->catatan_verifikator)<small class="text-danger d-block mt-1">Catatan: {{ $doc->catatan_verifikator }}</small>@endif
                    </form>
                </div>
                @endforeach
            </div>
            @php
                $berkasTahapAkhir = [
                    'formulir_pendaftaran_ujian',
                    'berita_acara_ujian',
                    'formulir_nilai',
                    'permohonan_revisi',
                    'laporan_final',
                    'lampiran_gambar_kerja',
                    'lampiran_rab',
                    'lampiran_teknis',
                ];
                $berkasLama = $arsipDokumen->reject(fn ($document, $kind) => in_array($kind, $berkasTahapAkhir, true));
            @endphp
            <div class="mt-4 border-top pt-4">
                <h6 class="fw-bold mb-3"><i class="ti ti-history text-secondary me-1"></i>Berkas Sebelumnya</h6>
                <div class="row g-2">
                    @forelse($berkasLama as $document)
                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-between gap-2 border rounded-3 p-3 h-100 bg-light">
                            <div>
                                <div class="fw-semibold small">{{ $document['label'] }}</div>
                                <span class="text-muted small">{{ $document['status'] }}</span>
                            </div>
                            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="{{ url('pkl/view-file/' . $document['path']) }}" target="_blank" rel="noopener">
                                <i class="ti ti-eye me-1"></i>Lihat
                            </a>
                        </div>
                    </div>
                    @empty
                    <div class="col-12"><p class="text-muted small mb-0">Belum ada berkas sebelumnya.</p></div>
                    @endforelse
                </div>
            </div>
            @if($pengajuan->final_approved_at)
            <div class="alert alert-success mt-3 mb-0">
                ACC Final oleh {{ $pengajuan->finalApprover?->name ?? 'Dosen Pembimbing' }} ({{ $pengajuan->finalApprover?->getRoleNames()->implode(', ') ?: 'Dosen Pembimbing' }})
                @if($pengajuan->final_approved_at) pada {{ $pengajuan->final_approved_at->format('d M Y H:i') }} @endif.
            </div>
            @endif

        </div>
        @endif

        @if($pengajuan->status === 'Selesai')
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 border-start border-4 border-success">
            <h5 class="fw-bold mb-1"><i class="ti ti-archive text-success me-2"></i>Arsip Seluruh Berkas PKL</h5>
            <p class="text-muted small mb-3">Seluruh berkas yang pernah diunggah selama proses PKL tersedia untuk dilihat atau diunduh.</p>
            <div class="row g-2">
                @forelse($arsipDokumen as $document)
                <div class="col-md-6">
                    <div class="d-flex align-items-center justify-content-between gap-2 border rounded-3 p-3 h-100">
                        <div>
                            <div class="fw-semibold small">{{ $document['label'] }}</div>
                            <span class="text-muted small">{{ $document['status'] }}</span>
                        </div>
                        <a class="btn btn-sm btn-outline-primary flex-shrink-0" href="{{ url('pkl/view-file/' . $document['path']) }}" target="_blank" rel="noopener">
                            <i class="ti ti-eye me-1"></i>Lihat
                        </a>
                    </div>
                </div>
                @empty
                <div class="col-12"><div class="alert alert-light border mb-0">Belum ada berkas yang tersimpan.</div></div>
                @endforelse
            </div>
        </div>
        @endif


        <!-- Aksi: Tandai PKL Selesai -->
        @if($pengajuan->status == 'Pelaksanaan PKL & Bimbingan')
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-gradient text-white mb-4" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold mb-1"><i class="ti ti-clock-check me-1"></i> Pelaksanaan PKL Berlangsung</h5>
                    <p class="small mb-0" style="color: black;">Jika masa magang di instansi sudah selesai, klik tombol di samping untuk lanjut ke pemberkasan seminar.</p>
                </div>
                <div>
                    <button type="button" class="btn btn-light text-success fw-bold px-4 py-2 rounded-pill shadow-sm" id="btnSelesaiPkl" data-id="{{ $pengajuan->id }}">
                        <i class="ti ti-circle-check me-1"></i> Tandai PKL Selesai
                    </button>
                </div>
            </div>
        </div>
        @endif

        <!-- Form Upload Revisi (Muncul otomatis saat tahap Ujian atau Revisi) -->

        <!-- Verifikasi berkas seminar: dokumen yang diminta sesuai alur terbaru -->
        @if(in_array($pengajuan->status, ['Verifikasi Berkas Admin', 'Dijadwalkan Ujian'], true))
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 border-start border-4 border-primary">
            <div class="d-flex align-items-center mb-3">
                <div class="bg-primary-subtle text-primary p-2 rounded-3 me-2">
                    <i class="ti ti-files fs-4"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0">Verifikasi Berkas Ujian</h5>
                    <p class="text-muted small mb-0">Berkas yang ditolak dapat diperbaiki dan diunggah ulang di tahap ini. Admin akan memverifikasi kembali semua berkas.</p>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-12">
                    <div class="p-3 rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-2 {{ $pengajuan->is_acc_seminar ? 'bg-success-subtle border-success-subtle' : 'bg-warning-subtle border-warning-subtle' }}">
                        <div>
                            <div class="fw-bold text-dark small"><i class="ti ti-check-check me-1 {{ $pengajuan->is_acc_seminar ? 'text-success' : 'text-warning-emphasis' }}"></i>Persetujuan (ACC) Pembimbing</div>
                            <div class="small text-muted">Menandakan berkas seminar telah disetujui oleh Dosen Pembimbing, Kaprodi, atau Admin.</div>
                        </div>
                        <div>
                            @if($pengajuan->is_acc_seminar)
                                <span class="badge bg-success text-white px-3 py-2 rounded-pill fw-semibold">
                                    <i class="ti ti-circle-check me-1"></i>Sudah di-ACC oleh {{ $pengajuan->seminarApprover?->name ?? 'Dosen Pembimbing' }} ({{ $pengajuan->seminarApprover?->getRoleNames()->implode(', ') ?: 'Dosen' }}) · {{ $pengajuan->acc_seminar_at?->format('d M Y H:i') }}
                                </span>
                            @else
                                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-semibold">
                                    <i class="ti ti-clock me-1"></i>Menunggu ACC Pembimbing
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                @php
                $berkasList = [
                'berkas_proposal' => ['label' => 'Proposal ke Tempat PKL', 'value' => $pengajuan->berkas_proposal],
                'surat_jalan_pkl' => ['label' => 'Surat Jalan PKL', 'value' => $genericDocuments->get('surat_jalan_pkl')?->path_berkas],
                'surat_balasan_instansi' => ['label' => 'Surat Balasan Instansi', 'value' => $genericDocuments->get('surat_balasan_instansi')?->path_berkas],
                'berkas_draft_laporan' => ['label' => 'Draft Laporan PKL', 'value' => $pengajuan->berkas_draft_laporan],
                'berkas_kartu_bimbingan' => ['label' => 'Kartu Konsultasi / Bimbingan', 'value' => $pengajuan->berkas_kartu_bimbingan],
                'transkrip_sementara' => ['label' => 'Transkrip Sementara', 'value' => $genericDocuments->get('transkrip_sementara')?->path_berkas],
                'krs' => ['label' => 'Kartu Rencana Studi (KRS)', 'value' => $genericDocuments->get('krs')?->path_berkas],
                'lampiran_gambar_kerja' => ['label' => 'Lampiran Gambar Kerja', 'value' => $genericDocuments->get('lampiran_gambar_kerja')?->path_berkas],
                'lampiran_rab' => ['label' => 'Lampiran RAB', 'value' => $genericDocuments->get('lampiran_rab')?->path_berkas],
                ];
                @endphp

                @foreach($berkasList as $field => $data)
                <div class="col-md-12 border-bottom pb-3">
                    <label class="form-label fw-semibold small text-dark">{{ $data['label'] }} <span class="text-danger">*</span></label>
                    <div class="input-group input-group-sm">
                        <form action="{{ route('pkl.mahasiswa.upload-berkas-satuan', $pengajuan->id) }}" method="POST" enctype="multipart/form-data" class="input-group input-group-sm document-upload-form">
                            @csrf
                            <input type="hidden" name="field" value="{{ $field }}">
                            <input type="file" name="file" class="form-control" accept="{{ in_array($field, ['lampiran_gambar_kerja', 'lampiran_rab'], true) ? '.pdf,.jpg,.jpeg,.png,.dwg,.dxf,.xls,.xlsx,.csv,.zip' : '.pdf,.jpg,.jpeg,.png' }}" required>
                            <button class="btn btn-primary px-3" type="submit"><i class="ti ti-upload me-1"></i> Upload</button>
                        </form>
                    </div>
                    <div class="mt-1 status-file-{{ $field }}">
                        @if($data['value'])
                        @php
                        // $data['value'] langsung berisi path dari database: "uploads/pkl/seminar_.../file.jpg"
                        $fileRouteUrl = $data['value'] ? url('pkl/view-file/' . $data['value']) : '#';
                        @endphp
                        <div class="mt-2"><a class="btn btn-sm btn-primary fw-semibold shadow-sm" href="{{ $fileRouteUrl }}" target="_blank" rel="noopener"><i class="ti ti-eye me-1"></i>Lihat berkas</a></div>
                        @else
                        <small class="text-muted fst-italic">Belum ada file diunggah.</small>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <!-- Sidebar Informasi Dosen Penguji & Catatan Admin -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
            <h6 class="fw-bold mb-3 text-slate-800"><i class="ti ti-calendar-event text-primary me-2"></i>Jadwal & Dewan Penguji Seminar</h6>

            <!-- Informasi Waktu & Tempat Ujian -->
            @if($pengajuan->tanggal_seminar)
            @php
            // Mapping hari dan bulan ke bahasa Indonesia agar akurat di server manapun
            $days = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
            ];
            $months = [
            'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
            'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
            'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
            'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
            ];

            $dt = \Carbon\Carbon::parse($pengajuan->tanggal_seminar);
            $namaHari = $days[$dt->format('l')] ?? $dt->format('l');
            $namaBulan = $months[$dt->format('F')] ?? $dt->format('F');
            $formattedDate = $dt->format('d') . ' ' . $namaBulan . ' ' . $dt->format('Y - H:i');
            @endphp

            <div class="p-3 mb-3 bg-primary-subtle rounded-3 border border-primary-subtle">
                <div class="d-flex align-items-center mb-2">
                    <i class="ti ti-calendar text-primary fs-5 me-2"></i>
                    <span class="fw-bold text-dark">{{ $namaHari }}<br>{{ $formattedDate }} WIB</span>
                </div>
                <div class="d-flex align-items-center text-secondary small">
                    <i class="ti ti-map-pin fs-5 me-2"></i>
                    <span class="text-danger">Lokasi / Ruangan: <strong class="text-dark">{{ $pengajuan->ruangan_seminar ?? 'Belum ditentukan' }}</strong></span>
                </div>
            </div>
            @else
            <div class="alert alert-light border text-muted small py-2 px-3 mb-3">
                <i class="ti ti-info-circle me-1"></i> Jadwal seminar belum ditetapkan. Isi tanggal dan ruangan di bawah.
            </div>
            @endif

            @if($pengajuan->status === 'Dijadwalkan Ujian')
            <form action="{{ route('pkl.mahasiswa.usulkan-jadwal', $pengajuan->id) }}" method="POST" class="border rounded-3 p-3 mb-4 bg-light">
                @csrf
                <h6 class="fw-bold small mb-3">{{ $pengajuan->tanggal_seminar ? 'Ubah Waktu & Lokasi Ujian' : 'Tetapkan Waktu & Lokasi Ujian' }}</h6>
                <label class="form-label small">Tanggal dan waktu ujian</label>
                <input type="datetime-local" name="tanggal_seminar" value="{{ $pengajuan->tanggal_seminar?->format('Y-m-d\TH:i') ?? $pengajuan->usulan_tanggal_seminar?->format('Y-m-d\TH:i') }}" class="form-control form-control-sm mb-2" min="{{ now()->addHour()->format('Y-m-d\TH:i') }}" required>
                <label class="form-label small">Ruang ujian</label>
                <input type="text" name="ruangan_seminar" value="{{ $pengajuan->ruangan_seminar ?? $pengajuan->usulan_ruangan_seminar }}" class="form-control form-control-sm mb-2" maxlength="255" placeholder="Contoh: Ruang Sidang 2 / tautan konferensi" required>
                
                <div class="mb-2 p-2 bg-white rounded border">
                    <label class="form-label small fw-semibold text-secondary d-block mb-1">Dewan Penguji (Ditetapkan Sistem/Admin):</label>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse($pengajuan->dosenPenguji as $penguji)
                        <span class="badge bg-light text-dark border">
                            <i class="ti ti-user-check me-1 text-primary"></i>{{ $penguji->nama_dosen }} ({{ $penguji->pivot->peran ?? 'Penguji' }})
                        </span>
                        @empty
                        <span class="text-muted small fst-italic">Penguji mengikuti dosen pembimbing atau ditetapkan admin.</span>
                        @endforelse
                    </div>
                </div>

                <label class="form-label small">Catatan (opsional)</label>
                <textarea name="catatan_usulan_jadwal" class="form-control form-control-sm mb-2" rows="2" placeholder="Alasan atau waktu alternatif">{{ $pengajuan->catatan_usulan_jadwal }}</textarea>
                <small class="text-muted d-block mb-2">Waktu dan lokasi ujian langsung diperbarui setelah disimpan.</small>
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">{{ $pengajuan->tanggal_seminar ? 'Simpan Perubahan Jadwal' : 'Tetapkan Jadwal Ujian' }}</button>
            </form>
            @endif
            @if($pengajuan->tanggal_seminar && $pengajuan->ruangan_seminar)
            <div class="border rounded-3 p-3 mb-3 bg-light">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label small fw-bold mb-0">
                        <i class="ti ti-file-certificate text-primary me-1"></i> Nomor Surat Undangan
                    </label>
                    @if(!empty($pengajuan->nomor_surat))
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-monospace" style="font-size: 10px;">
                        {{ $pengajuan->nomor_surat }}
                    </span>
                    @endif
                </div>
                <div class="input-group input-group-sm mb-2">
                    <input type="text" id="mhsPklNomorSurat" class="form-control" value="{{ $pengajuan->nomor_surat ?? '' }}" placeholder="Contoh: 012/TB-FTT/DL-120/09/2026">
                    <button class="btn btn-primary" type="button" id="btnSavePklNomorSurat" onclick="saveMhsPklNomorSurat({{ $pengajuan->id }})">
                        <i class="ti ti-device-floppy me-1"></i> Simpan
                    </button>
                </div>
                <a href="{{ route('pkl.invitation', $pengajuan->id) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm w-100">
                    <i class="ti ti-printer me-1"></i> Cetak Undangan Ujian PKL
                </a>
            </div>
            @endif
            <!-- Daftar Dewan Penguji -->
            <h6 class="fw-bold mb-2 text-slate-700 small text-uppercase tracking-wider">Daftar Penguji</h6>
            <ul class="list-group list-group-flush">
                @forelse($pengajuan->dosenPenguji as $penguji)
                <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center border-0">
                    <div>
                        <div class="fw-semibold text-dark small">{{ $penguji->gelar_depan }}{{ $penguji->nama_dosen }}{{ $penguji->gelar_belakang }}</div>
                        <span class="badge bg-light text-secondary border small">{{ $penguji->pivot->peran ?? 'Penguji' }}</span>
                    </div>
                </li>
                @empty
                <li class="list-group-item px-0 text-muted small fst-italic border-0">Dewan penguji belum ditentukan.</li>
                @endforelse
            </ul>
        </div>

        @if($pengajuan->catatan_admin)
        <div class="card border-0 shadow-lg rounded-4 p-4 mb-4 position-relative overflow-hidden" style="background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%); border-left: 6px solid #e53e3e !important;">
            <div class="position-absolute top-0 end-0 p-3 opacity-10">
                <i class="ti ti-alert-triangle text-danger" style="font-size: 5rem;"></i>
            </div>
            <div class="d-flex align-items-start position-relative z-1">

                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h5 class="fw-bold text-danger mb-0">Catatan & Penolakan </h5>
                    </div>

                    <div class="p-3 bg-white rounded-3 border border-danger-subtle shadow-sm mb-3" style="max-height: 250px; overflow-y: auto;">
                        <p class="text-dark fw-medium mb-0" style="white-space: pre-line;">{{ $pengajuan->catatan_admin }}</p>
                    </div>

                    @if($pengajuan->status === 'Pengajuan & Verifikasi Admin')
                    <div class="text-end">
                        <button type="button" class="btn btn-danger fw-semibold px-4 py-2 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalGantiInstansi">
                            <i class="ti ti-building-store me-1"></i> Cari & Ajukan Instansi Lain Sekarang
                        </button>
                    </div>
                    @else
                    <div class="text-end">
                        <button type="button" class="btn btn-danger fw-semibold px-4 py-2 rounded-3 shadow-sm btn-ajukan-ulang" data-id="{{ $pengajuan->id }}">
                            <i class="ti ti-send me-1"></i> Saya Sudah Memperbaiki & Ajukan Ulang
                        </button>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        @push('scripts')
        <script>
            // Handler Tombol Ajukan Ulang Revisi
            $(document).on('click', '.btn-ajukan-ulang', function() {
                let id = $(this).data('id');

                Swal.fire({
                    title: 'Ajukan Ulang Berkas?',
                    text: "Pastikan Anda telah mengunggah file perbaikan yang sesuai sebelum mengirimkannya kembali ke admin.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Kirim Sekarang',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#e53e3e'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('pkl/mahasiswa/ajukan-ulang-revisi') }}/" + id,
                            type: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function(res) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: res.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => location.reload());
                            },
                            error: function(xhr) {
                                let msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                                Swal.fire('Gagal', msg, 'error');
                            }
                        });
                    }
                });
            });
        </script>
        @endpush
        @endif
    </div>
    @endif
</div>
</div>
@endsection

@push('scripts')
<script>
    // Tombol Tandai PKL Selesai
    $(document).on('click', '#btnSelesaiPkl', function() {
        let id = $(this).data('id');

        Swal.fire({
            title: 'Nyatakan PKL Selesai?',
            text: "Pastikan seluruh kegiatan magang di instansi sudah benar-benar tuntas.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Selesai',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#059669'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('pkl/mahasiswa/selesai-pelaksanaan') }}/" + id,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            })
                            .then(() => location.reload());
                    },
                    error: function(xhr) {
                        let msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            }
        });
    });

    // AJAX Submit Pengajuan PKL Mandiri
    $(document).on('change', '#formPengajuanPkl input[type="file"]', function() {
        const maxBytes = 2 * 1024 * 1024;
        if (this.files[0] && this.files[0].size > maxBytes) {
            Swal.fire('Ukuran file terlalu besar', 'Ukuran maksimum setiap berkas adalah 2MB sesuai batas server.', 'warning');
            this.value = '';
        }
    });

    $(document).on('submit', '#formPengajuanPkl', function(e) {
        e.preventDefault();
        const formElement = this;
        const selectedFiles = Array.from(formElement.querySelectorAll('input[type="file"]')).filter(input => input.files.length);
        const maxBytes = 2 * 1024 * 1024;
        const oversizedFile = selectedFiles.find(input => input.files[0].size > maxBytes);
        if (oversizedFile) {
            Swal.fire('Ukuran file terlalu besar', 'Setiap file maksimal 2MB sesuai batas server. File: ' + oversizedFile.files[0].name, 'warning');
            return;
        }
        let form = $(formElement);
        let btn = $('#btnSubmitPengajuan');

        btn.prop('disabled', true);
        btn.find('.btn-text').text('Mengirim...');
        btn.find('.spinner-border').removeClass('d-none');

        let formData = new FormData(formElement);
        const selectedDocuments = selectedFiles.map(input => ({
            field: input.name,
            file: input.files[0]
        }));
        selectedFiles.forEach(input => formData.delete(input.name));

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: async function(res) {
                try {
                    for (const document of selectedDocuments) {
                        const data = new FormData();
                        data.append('_token', $('meta[name="csrf-token"]').attr('content'));
                        data.append('field', document.field);
                        data.append('file', document.file);
                        const uploadResponse = await $.ajax({
                            url: "{{ url('pkl/mahasiswa/upload-berkas-satuan') }}/" + res.data.id,
                            type: 'POST',
                            data,
                            contentType: false,
                            processData: false,
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            }
                        });
                    }
                    Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Pengajuan dan ' + selectedDocuments.length + ' dokumen berhasil dikirim.',
                            timer: 1600,
                            showConfirmButton: false
                        })
                        .then(() => location.reload());
                } catch (error) {
                    const message = error.responseJSON?.message || 'Pengajuan tersimpan, tetapi salah satu file belum berhasil diunggah. Lanjutkan upload berkas pada dashboard PKL.';
                    Swal.fire('Pengajuan tersimpan', message, 'warning').then(() => location.reload());
                }
            },
            error: function(xhr) {
                let msg = xhr.responseJSON?.message || 'Terjadi kesalahan saat mengirim pengajuan.';
                Swal.fire('Gagal', msg, 'error');
                btn.prop('disabled', false);
                btn.find('.btn-text').text('Kirim Pengajuan PKL');
                btn.find('.spinner-border').addClass('d-none');
            }
        });
    });

    $(document).on('submit', '.document-upload-form', function(e) {
        e.preventDefault();
        const form = $(this);
        const button = form.find('button[type="submit"]');
        const original = button.html();
        button.prop('disabled', true).text('Mengunggah...');
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1200,
                        showConfirmButton: false
                    })
                    .then(() => location.reload());
            },
            error: function(xhr) {
                Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal mengunggah berkas.', 'error');
                button.prop('disabled', false).html(original);
            }
        });
    });

    // AJAX Submit Edit Pengajuan
    $('#formEditPengajuan').on('submit', function(e) {
        e.preventDefault();
        let form = $(this);
        let formData = new FormData(this);
        formData.append('_method', 'PUT');

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
                $('#modalEditPengajuan').modal('hide');
                Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    })
                    .then(() => location.reload());
            },
            error: function(xhr) {
                let msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                Swal.fire('Gagal', msg, 'error');
            }
        });
    });

    // AJAX Upload Berkas Satuan (Seminar)
    $(document).on('click', '.btn-upload-satuan', function() {
        let field = $(this).data('field');
        let inputField = $('input[data-field="' + field + '"]')[0];
        let pengajuanId = inputField.dataset.id;

        if (inputField.files.length === 0) {
            Swal.fire('Peringatan', 'Pilih file dokumen terlebih dahulu.', 'warning');
            return;
        }

        let file = inputField.files[0];
        let formData = new FormData();
        formData.append('file', file);
        formData.append('field', field);

        let btn = $(this);
        let originalText = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: "{{ url('pkl/mahasiswa/upload-berkas-satuan') }}/" + pengajuanId,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
                btn.prop('disabled', false).html(originalText);
                $('.status-file-' + field).html(`
                    <small class="text-success fw-semibold"><i class="ti ti-circle-check"></i> Berhasil diunggah! ( <a href="${res.file_url}" target="_blank">Lihat Dokumen</a> )</small>
                `);
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: 'File berhasil diunggah',
                    timer: 1000,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalText);
                let msg = xhr.responseJSON?.message || 'Gagal mengunggah file.';
                Swal.fire('Gagal', msg, 'error');
            }
        });
    });

    // AJAX Upload Revisi
    $('#formUploadRevisi').on('submit', function(e) {
        e.preventDefault();
        let formData = new FormData(this);

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
                Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    })
                    .then(() => location.reload());
            },
            error: function(xhr) {
                Swal.fire('Gagal', 'Terjadi kesalahan saat mengunggah berkas.', 'error');
            }
        });
    });

    function saveMhsPklNomorSurat(pengajuanId) {
        const val = $('#mhsPklNomorSurat').val().trim();
        const btn = $('#btnSavePklNomorSurat');
        btn.prop('disabled', true).html('<i class="ti ti-loader ti-spin me-1"></i> Menyimpan...');

        $.ajax({
            url: "{{ url('pkl/undangan') }}/" + pengajuanId + "/nomor-surat",
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: { nomor_surat: val },
            success: function(res) {
                btn.prop('disabled', false).html('<i class="ti ti-device-floppy me-1"></i> Simpan');
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message || 'Nomor surat berhasil disimpan.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => location.reload());
            },
            error: function(err) {
                btn.prop('disabled', false).html('<i class="ti ti-device-floppy me-1"></i> Simpan');
                Swal.fire('Gagal', err.responseJSON?.message || 'Nomor surat gagal disimpan.', 'error');
            }
        });
    }
</script>
@endpush