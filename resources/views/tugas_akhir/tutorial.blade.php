@extends('layouts.app')

@section('title', 'Tutorial & Panduan Tugas Akhir')

@section('content')
<div class="container-fluid py-4">
    {{-- Hero Header & Search Bar --}}
    <div class="card border-0 shadow-sm rounded-4 text-white position-relative overflow-hidden mb-4"
         style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 60%, #0ea5e9 100%);">
        <svg class="position-absolute end-0 top-0 opacity-25" width="260" height="220" viewBox="0 0 260 220" fill="none" style="pointer-events:none;">
            <circle cx="210" cy="40" r="95" fill="white" fill-opacity="0.18"/>
            <circle cx="230" cy="170" r="65" fill="white" fill-opacity="0.12"/>
        </svg>
        <div class="card-body p-4 p-lg-5 position-relative">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge bg-white text-primary fw-semibold px-3 py-2 rounded-pill mb-3">
                        <i class="ti ti-book-2 me-1"></i> Pusat Panduan Modul Tugas Akhir
                    </span>
                    <h2 class="fw-bold mb-2">Tutorial & Alur Tugas Akhir</h2>
                    <p class="mb-0 opacity-90">
                        Panduan lengkap langkah demi langkah untuk <strong>Sempro</strong>, <strong>Semhas</strong>, <strong>Sidang TA</strong>, fitur <strong>Bertindak Sebagai Mahasiswa (Act As)</strong>, serta <strong>Import/Export</strong>.
                    </p>
                </div>
                <div class="col-lg-5">
                    <div class="bg-white rounded-4 p-2 shadow-sm">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-0 text-primary">
                                <i class="ti ti-search fs-5"></i>
                            </span>
                            <input type="text" id="tutorialSearch" class="form-control border-0 shadow-none"
                                   placeholder="Cari topik: mis. kuota, SK, kartu puas, act as, import...">
                            <button type="button" id="clearSearchBtn" class="btn btn-light btn-sm rounded-3 d-none">
                                <i class="ti ti-x"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3" id="roleFilterGroup">
                        <button type="button" class="btn btn-sm btn-light fw-semibold role-pill active" data-role="all">Semua Role</button>
                        <button type="button" class="btn btn-sm btn-outline-light role-pill" data-role="mahasiswa">Mahasiswa</button>
                        <button type="button" class="btn btn-sm btn-outline-light role-pill" data-role="dosen">Dosen P1/P2/PU</button>
                        <button type="button" class="btn btn-sm btn-outline-light role-pill" data-role="kaprodi">Kaprodi & Koordinator</button>
                        <button type="button" class="btn btn-sm btn-outline-light role-pill" data-role="admin">Admin & Super Admin</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Pintasan Cepat ke 3 Menu --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="{{ route('ta.sempro.index') }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 hover-lift">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width:46px;height:46px;">
                        <i class="ti ti-file-text fs-4"></i>
                    </span>
                    <div>
                        <div class="fw-bold text-dark">1. Menu Seminar Proposal</div>
                        <div class="small text-muted">Pengajuan P1, Plotting, Konsultasi & SK</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('ta.semhas.index') }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 hover-lift">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <span class="rounded-3 bg-info-subtle text-info d-inline-flex align-items-center justify-content-center" style="width:46px;height:46px;">
                        <i class="ti ti-presentation fs-4"></i>
                    </span>
                    <div>
                        <div class="fw-bold text-dark">2. Menu Seminar Hasil</div>
                        <div class="small text-muted">Syarat CD/Sempro, Draft Bab 1-5 & Bukti</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('ta.sidang.index') }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 hover-lift">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <span class="rounded-3 bg-success-subtle text-success d-inline-flex align-items-center justify-content-center" style="width:46px;height:46px;">
                        <i class="ti ti-school fs-4"></i>
                    </span>
                    <div>
                        <div class="fw-bold text-dark">3. Menu Sidang Tugas Akhir</div>
                        <div class="small text-muted">Template Otomatis, Sidang & Final PDF</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- Counter Hasil Pencarian --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="small text-muted">Menampilkan <strong id="visibleCount">0</strong> panduan</div>
    </div>

    {{-- Empty State --}}
    <div id="emptyState" class="card border-0 shadow-sm rounded-4 p-5 text-center d-none mb-4">
        <i class="ti ti-search-off fs-1 text-muted mb-2"></i>
        <h5 class="fw-bold">Topik tidak ditemukan</h5>
        <p class="text-muted small mb-3">Coba kata kunci lain seperti <code>sempro</code>, <code>kuota</code>, <code>act as</code>, <code>kartu puas</code>, atau <code>template</code>.</p>
        <div>
            <button type="button" id="resetEmptyBtn" class="btn btn-primary btn-sm px-4">Reset Pencarian</button>
        </div>
    </div>

    {{-- Daftar Kartu Tutorial --}}
    <div class="row g-4" id="tutorialGrid">
        {{-- 1. Sempro --}}
        <div class="col-lg-6 tutorial-card" data-roles="mahasiswa dosen kaprodi admin" data-keywords="sempro seminar proposal tema p1 kuota 10 sk plotting p2 penguji import excel kartu konsultasi ruangan undangan berita acara komprehensif kartu puas">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">Menu 1 · Sempro</span>
                        <span class="small text-muted">7 Langkah Roadmap</span>
                    </div>
                    <h5 class="fw-bold mb-3">Alur Lengkap Seminar Proposal (Sempro)</h5>
                    <ol class="ps-3 mb-0 small lh-lg">
                        <li><strong>Tahap Awal (Mahasiswa):</strong> Isi <em>Tema Keahlian</em> & pilih <strong>1 Dospem (P1)</strong>. Dosen dengan kuota penuh (≥ 10) otomatis disembunyikan.</li>
                        <li><strong>Plotting & SK (Kaprodi / Super Admin):</strong> Tetapkan <strong>P2</strong> & <strong>Penguji (PU)</strong> manual atau lewat <strong>Import Excel</strong>, lalu cetak <strong>SK Sempro (PDF)</strong>.</li>
                        <li><strong>Pra-Ujian (Mahasiswa & P1/P2):</strong> Upload <strong>Kartu Konsultasi (Bab 1–3)</strong> → tunggu <strong>ACC P1 & P2</strong> → input usulan tanggal ujian.</li>
                        <li><strong>Penjadwalan (Admin):</strong> Tetapkan tanggal, waktu & <strong>Ruangan Ujian</strong> → sistem menerbitkan <strong>Undangan Ujian Sempro (PDF)</strong>.</li>
                        <li><strong>Pasca-Ujian (P1, P2, PU & Mahasiswa):</strong> Dosen input <strong>Nilai Pelaksanaan Sempro</strong> & <strong>Nilai Komprehensif</strong> (cetak BA Sempro & BA Kompre). Mahasiswa upload <strong>Kesepakatan Bersama</strong>, <strong>Draft Final</strong>, dan <strong>Kartu Puas</strong>.</li>
                        <li><strong>Selesai:</strong> Setelah <strong>ACC Akhir P1, P2, dan PU</strong>, status otomatis menjadi <strong>Selesai Sempro</strong> di view Kaprodi.</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- 2. Semhas --}}
        <div class="col-lg-6 tutorial-card" data-roles="mahasiswa dosen kaprodi admin" data-keywords="semhas seminar hasil capstone design cd kelulusan sempro koordinator kaprodi p1 p2 berbeda draft bab 1-5 daftar hadir saran rekomendasi berita acara bukti penyelesaian super admin nilai">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-info-subtle text-info rounded-pill px-3 py-2">Menu 2 · Semhas</span>
                        <span class="small text-muted">6 Langkah Roadmap</span>
                    </div>
                    <h5 class="fw-bold mb-3">Alur Lengkap Seminar Hasil (Semhas)</h5>
                    <ol class="ps-3 mb-0 small lh-lg">
                        <li><strong>Syarat Awal (Mahasiswa):</strong> Upload screenshot status <strong>Capstone Design (CD)</strong> & <strong>Kelulusan Sempro</strong>.</li>
                        <li><strong>Verifikasi & Penetapan P1/P2 (Koordinator & Kaprodi):</strong> Verifikasi berkas dan tetapkan ulang <strong>P1 & P2</strong> (default menarik dari Sempro, namun bisa diubah).</li>
                        <li><strong>Pendaftaran Semhas (Mahasiswa & P1/P2):</strong> Upload <strong>Draft Semhas (Bab 1–5)</strong> PDF → tunggu <strong>ACC Draft P1 & P2</strong>.</li>
                        <li><strong>Pasca-Ujian (Dosen & Admin):</strong> Input/generate <strong>Penilaian Semhas</strong>, <strong>Daftar Hadir</strong>, <strong>Saran & Rekomendasi</strong>, serta <strong>Berita Acara</strong>.</li>
                        <li><strong>ACC Akhir & Nilai:</strong> Setelah di-ACC oleh <strong>P1, P2, dan Kaprodi</strong>, mahasiswa dapat <strong>langsung melihat nilainya</strong> di halaman Semhas.</li>
                        <li><strong>Bukti Penyelesaian (Khusus Super Admin):</strong> Hanya <strong>Super Admin</strong> yang dapat menerbitkan <strong>Bukti Penyelesaian Semhas</strong>.</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- 3. Sidang TA --}}
        <div class="col-lg-6 tutorial-card" data-roles="mahasiswa dosen kaprodi admin" data-keywords="sidang tugas akhir skripsi artikel jurnal prosiding draft ta acc admin sk siap ujian template otomatis berita acara nilai sidang permintaan revisi pernyataan kesediaan luaran final pdf lembar pengesahan kartu puas">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">Menu 3 · Sidang TA</span>
                        <span class="small text-muted">5 Langkah Roadmap</span>
                    </div>
                    <h5 class="fw-bold mb-3">Alur Lengkap Sidang Tugas Akhir / Skripsi</h5>
                    <ol class="ps-3 mb-0 small lh-lg">
                        <li><strong>Tahap Awal (Mahasiswa):</strong> Upload <strong>Screenshot Hasil Semhas</strong>, <strong>Bukti Submit Artikel Ilmiah</strong>, dan <strong>Draft Tugas Akhir (PDF)</strong>.</li>
                        <li><strong>ACC Awal (P1 & P2):</strong> Pembimbing 1 & 2 menyetujui berkas awal.</li>
                        <li><strong>Verifikasi & Jadwal (Admin):</strong> Perbarui judul/dosen jika ada perubahan (SK mengikuti perubahan), tetapkan jadwal & ruangan → status menjadi <strong>Siap Ujian</strong>.</li>
                        <li><strong>Download Template Otomatis:</strong> Sistem menyediakan 4 template terisi otomatis: <em>Berita Acara</em>, <em>Nilai Sidang TA</em>, <em>Permintaan Revisi</em>, dan <em>Pernyataan Kesediaan TA</em>.</li>
                        <li><strong>Penyelesaian (Mahasiswa & P1/P2/PU):</strong> Upload <strong>Luaran Hasil TA</strong>, <strong>Final TA (PDF bertanda tangan penguji)</strong>, dan <strong>Kartu Puas</strong>. Setelah ACC P1, P2, dan PU → status menjadi <strong>Selesai Sidang/Skripsi</strong>.</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- 4. Mode Act As / Impersonate --}}
        <div class="col-lg-6 tutorial-card" data-roles="dosen kaprodi admin" data-keywords="act as impersonate bertindak sebagai mahasiswa bimbingan kaprodi super admin belum punya akun audit trail acted_by">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2">Fitur Khusus · Act As</span>
                        <span class="small text-muted">Audit Trail Aktif</span>
                    </div>
                    <h5 class="fw-bold mb-3">Cara Menggunakan Mode "Bertindak Sebagai Mahasiswa"</h5>
                    <ul class="ps-3 mb-0 small lh-lg">
                        <li><strong>Dosen Pembimbing (P1 / P2):</strong> Pada bagian atas halaman Sempro/Semhas/Sidang TA, pilih mahasiswa bimbingan Anda di dropdown <em>Bertindak Sebagai Mahasiswa</em> lalu klik <strong>Aktifkan Mode Mahasiswa</strong>.</li>
                        <li><strong>Kaprodi & Super Admin:</strong> Dapat memilih <strong>mahasiswa mana pun</strong> dari data master mahasiswa, <strong>meskipun mahasiswa tersebut belum terhubung ke akun login manapun</strong>.</li>
                        <li><strong>Banner Indikator:</strong> Saat aktif, banner kuning akan muncul menampilkan nama & NIM mahasiswa. Klik <strong>Kembali ke Tampilan Normal</strong> kapan saja untuk keluar.</li>
                        <li><strong>Audit Trail:</strong> Setiap pengisian atau unggahan berkas atas nama mahasiswa otomatis mencatat <code>updated_by</code>, <code>acted_by</code>, dan role pelaksana.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- 5. Kuota, Override & Import/Export --}}
        <div class="col-lg-6 tutorial-card" data-roles="kaprodi admin" data-keywords="kuota bimbingan 10 override super admin import excel export pdf filter rekap beban dosen">
            <div class="card-body p-4 card border-0 shadow-sm rounded-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2">Administrasi & Data</span>
                    <span class="small text-muted">Excel & PDF</span>
                </div>
                <h5 class="fw-bold mb-3">Kuota Dosen, Import Massal & Export Data</h5>
                <ul class="ps-3 mb-0 small lh-lg">
                    <li><strong>Kuota Maksimal 10 P1:</strong> Sistem otomatis menyembunyikan dosen dengan 10 bimbingan aktif dari pilihan mahasiswa.</li>
                    <li><strong>Override Kuota (Super Admin):</strong> Gunakan kartu <em>Override Kuota P1 Dosen</em> di halaman Sempro untuk menambah/mengubah batas kuota dosen tertentu.</li>
                    <li><strong>Import Excel Plotting Sempro:</strong> Unggah file <code>.xlsx/.xls/.csv</code> dengan kolom <code>sempro_id</code> (atau <code>nim</code>), <code>p2_id</code>/<code>p2_nidn</code>, dan <code>penguji_id</code>/<code>penguji_nidn</code>.</li>
                    <li><strong>Export Mengikuti Filter:</strong> Setiap tabel di Sempro, Semhas, Sidang TA, serta Rekap Kuota Dosen memiliki tombol <strong>Export Excel</strong> dan <strong>Export PDF</strong> yang mengikuti filter status & pencarian aktif.</li>
                </ul>
            </div>
        </div>

        {{-- 6. FAQ & Troubleshooting --}}
        <div class="col-lg-6 tutorial-card" data-roles="mahasiswa dosen kaprodi admin" data-keywords="faq masalah upload file pdf ukuran storage link symlink error gagal">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">FAQ & Bantuan</span>
                        <span class="small text-muted">Troubleshooting</span>
                    </div>
                    <h5 class="fw-bold mb-3">Pertanyaan Umum & Solusi Cepat</h5>
                    <ul class="ps-3 mb-0 small lh-lg">
                        <li><strong>File tidak terbuka tanpa <code>storage:link</code>?</strong> Semua tautan berkas di modul Tugas Akhir menggunakan route terautentikasi <code>/ta/file</code>, sehingga berkas tetap dapat diakses tanpa perlu symlink.</li>
                        <li><strong>Format & Ukuran Upload:</strong> Dokumen draft/final menggunakan format <code>.pdf</code> (maks 15–25 MB sesuai tahap), sedangkan kartu konsultasi, screenshot, & kartu puas mendukung <code>.pdf, .jpg, .jpeg, .png</code> (maks 5 MB).</li>
                        <li><strong>Dosen P1 & P2 Semhas berbeda dari Sempro?</strong> Koordinator/Kaprodi dapat langsung mengganti P1/P2 pada modal <em>Verifikasi & P1/P2</em> di menu Semhas.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('tutorialSearch');
    const clearBtn = document.getElementById('clearSearchBtn');
    const resetEmptyBtn = document.getElementById('resetEmptyBtn');
    const rolePills = document.querySelectorAll('.role-pill');
    const cards = document.querySelectorAll('.tutorial-card');
    const visibleCountEl = document.getElementById('visibleCount');
    const emptyState = document.getElementById('emptyState');

    let activeRole = 'all';

    function applyFilter() {
        const query = (searchInput.value || '').trim().toLowerCase();
        clearBtn.classList.toggle('d-none', query === '');

        let shown = 0;
        cards.forEach(card => {
            const roles = (card.dataset.roles || '').split(' ');
            const keywords = (card.dataset.keywords || '').toLowerCase();
            const text = card.textContent.toLowerCase();

            const matchRole = activeRole === 'all' || roles.includes(activeRole);
            const matchQuery = query === '' || keywords.includes(query) || text.includes(query);

            const visible = matchRole && matchQuery;
            card.classList.toggle('d-none', !visible);
            if (visible) shown++;
        });

        visibleCountEl.textContent = shown;
        emptyState.classList.toggle('d-none', shown > 0);
    }

    rolePills.forEach(pill => {
        pill.addEventListener('click', function () {
            rolePills.forEach(p => {
                p.classList.remove('active', 'btn-light', 'text-dark');
                p.classList.add('btn-outline-light');
            });
            this.classList.add('active', 'btn-light');
            this.classList.remove('btn-outline-light');
            activeRole = this.dataset.role;
            applyFilter();
        });
    });

    searchInput.addEventListener('input', applyFilter);

    function resetAll() {
        searchInput.value = '';
        activeRole = 'all';
        rolePills[0].click();
    }

    clearBtn.addEventListener('click', () => {
        searchInput.value = '';
        applyFilter();
        searchInput.focus();
    });

    resetEmptyBtn.addEventListener('click', resetAll);

    applyFilter();
});
</script>
@endpush
@endsection
