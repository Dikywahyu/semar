@extends('layouts.app')

@section('title', 'Tutorial & Panduan Lengkap SEMAR')

@section('content')
<div class="container-fluid py-4">
    {{-- Hero Header & Live Search --}}
    <div class="card border-0 shadow-sm rounded-4 text-white position-relative overflow-hidden mb-4"
         style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 55%, #06b6d4 100%);">
        <svg class="position-absolute end-0 top-0 opacity-25" width="280" height="240" viewBox="0 0 280 240" fill="none" style="pointer-events:none;">
            <circle cx="230" cy="40" r="100" fill="white" fill-opacity="0.18"/>
            <circle cx="240" cy="185" r="70" fill="white" fill-opacity="0.12"/>
        </svg>
        <div class="card-body p-4 p-lg-5 position-relative">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge bg-white text-primary fw-semibold px-3 py-2 rounded-pill mb-3">
                        <i class="ti ti-book-2 me-1"></i> Pusat Panduan Seluruh Menu SEMAR
                    </span>
                    <h2 class="fw-bold mb-2">Tutorial & Alur Penggunaan Sistem</h2>
                    <p class="mb-0 opacity-90">
                        Panduan terpadu untuk semua menu: <strong>Tugas Akhir (Sempro, Semhas, Sidang TA, Kuota)</strong>, <strong>Capstone Design</strong>, <strong>PKL</strong>, <strong>Presensi & Kegiatan</strong>, serta <strong>Kolaborasi & Akun</strong>.
                    </p>
                </div>
                <div class="col-lg-5">
                    <div class="bg-white rounded-4 p-2 shadow-sm">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-0 text-primary">
                                <i class="ti ti-search fs-5"></i>
                            </span>
                            <input type="text" id="tutorialSearch" class="form-control border-0 shadow-none"
                                   placeholder="Cari topik: sempro, capstone, pkl, presensi, kuota, kanban...">
                            <button type="button" id="clearSearchBtn" class="btn btn-light btn-sm rounded-3 d-none">
                                <i class="ti ti-x"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3" id="roleFilterGroup">
                        <button type="button" class="btn btn-sm btn-light fw-semibold role-pill active" data-role="all">Semua Role</button>
                        <button type="button" class="btn btn-sm btn-outline-light role-pill" data-role="mahasiswa">Mahasiswa</button>
                        <button type="button" class="btn btn-sm btn-outline-light role-pill" data-role="dosen">Dosen</button>
                        <button type="button" class="btn btn-sm btn-outline-light role-pill" data-role="kaprodi">Kaprodi & Koordinator</button>
                        <button type="button" class="btn btn-sm btn-outline-light role-pill" data-role="admin">Admin & Super Admin</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Modul --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex flex-wrap gap-2" id="moduleFilterGroup">
            <button type="button" class="btn btn-sm btn-primary module-pill active" data-module="all">Semua Modul</button>
            <button type="button" class="btn btn-sm btn-outline-primary module-pill" data-module="ta">Tugas Akhir</button>
            <button type="button" class="btn btn-sm btn-outline-primary module-pill" data-module="capstone">Capstone Design</button>
            <button type="button" class="btn btn-sm btn-outline-primary module-pill" data-module="pkl">PKL</button>
            <button type="button" class="btn btn-sm btn-outline-primary module-pill" data-module="presensi">Presensi & Kegiatan</button>
            <button type="button" class="btn btn-sm btn-outline-primary module-pill" data-module="sistem">Kolaborasi & Akun</button>
        </div>
        <div class="small text-muted">Menampilkan <strong id="visibleCount">0</strong> panduan</div>
    </div>

    {{-- Empty State --}}
    <div id="emptyState" class="card border-0 shadow-sm rounded-4 p-5 text-center d-none mb-4">
        <i class="ti ti-search-off fs-1 text-muted mb-2"></i>
        <h5 class="fw-bold">Topik tidak ditemukan</h5>
        <p class="text-muted small mb-3">Coba kata kunci lain seperti <code>sempro</code>, <code>capstone</code>, <code>pkl</code>, <code>presensi</code>, <code>kuota</code>, atau <code>act as</code>.</p>
        <div>
            <button type="button" id="resetEmptyBtn" class="btn btn-primary btn-sm px-4">Reset Pencarian</button>
        </div>
    </div>

    {{-- Grid Panduan Semua Menu --}}
    <div class="row g-4" id="tutorialGrid">
        {{-- 1. Sempro --}}
        <div class="col-lg-6 tutorial-card" data-module="ta" data-roles="mahasiswa dosen kaprodi admin" data-keywords="sempro seminar proposal tema p1 kuota 10 sk plotting p2 penguji import excel kartu konsultasi ruangan undangan berita acara komprehensif kartu puas">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">Tugas Akhir · Sempro</span>
                        <a href="{{ route('ta.sempro.index') }}" class="small fw-semibold text-decoration-none">Buka Menu →</a>
                    </div>
                    <h5 class="fw-bold mb-3">Menu Seminar Proposal (Sempro)</h5>
                    <ol class="ps-3 mb-0 small lh-lg">
                        <li><strong>Mahasiswa:</strong> Ajukan <em>Tema Keahlian</em> & pilih <strong>P1</strong> (maks 10 bimbingan; dosen penuh disembunyikan).</li>
                        <li><strong>Kaprodi / Super Admin:</strong> Plotting <strong>P2 & Penguji</strong> (manual atau <strong>Import Excel</strong>) → cetak <strong>SK Sempro (PDF)</strong>.</li>
                        <li><strong>Pra-Ujian:</strong> Mahasiswa upload <strong>Kartu Konsultasi (Bab 1–3)</strong> → ACC P1 & P2 → usulkan tanggal ujian → Admin tentukan ruangan & terbitkan <strong>Undangan (PDF)</strong>.</li>
                        <li><strong>Pasca-Ujian:</strong> P1, P2, PU input nilai Sempro & Komprehensif (cetak BA). Mahasiswa upload <strong>Kesepakatan Bersama</strong>, <strong>Draft Final</strong>, & <strong>Kartu Puas</strong> → ACC P1/P2/PU → <strong>Selesai Sempro</strong>.</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- 2. Semhas --}}
        <div class="col-lg-6 tutorial-card" data-module="ta" data-roles="mahasiswa dosen kaprodi admin" data-keywords="semhas seminar hasil capstone design cd kelulusan sempro koordinator kaprodi p1 p2 berbeda draft bab 1-5 daftar hadir saran rekomendasi berita acara bukti penyelesaian super admin nilai">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-info-subtle text-info rounded-pill px-3 py-2">Tugas Akhir · Semhas</span>
                        <a href="{{ route('ta.semhas.index') }}" class="small fw-semibold text-decoration-none">Buka Menu →</a>
                    </div>
                    <h5 class="fw-bold mb-3">Menu Seminar Hasil (Semhas)</h5>
                    <ol class="ps-3 mb-0 small lh-lg">
                        <li><strong>Syarat Awal (Mahasiswa):</strong> Upload screenshot status <strong>Capstone Design (CD)</strong> & <strong>Kelulusan Sempro</strong>.</li>
                        <li><strong>Verifikasi & P1/P2 (Koordinator & Kaprodi):</strong> Verifikasi syarat & tetapkan ulang <strong>P1 & P2</strong> (bisa berbeda dari Sempro).</li>
                        <li><strong>Draft & Ujian:</strong> Mahasiswa upload <strong>Draft Semhas (Bab 1–5)</strong> → ACC P1 & P2 → input nilai, daftar hadir, saran & berita acara.</li>
                        <li><strong>Penyelesaian:</strong> Setelah ACC <strong>P1, P2, & Kaprodi</strong>, mahasiswa langsung melihat nilainya dan <strong>Super Admin</strong> menerbitkan <strong>Bukti Penyelesaian Semhas</strong>.</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- 3. Sidang TA --}}
        <div class="col-lg-6 tutorial-card" data-module="ta" data-roles="mahasiswa dosen kaprodi admin" data-keywords="sidang tugas akhir skripsi artikel jurnal prosiding draft ta acc admin sk siap ujian template otomatis berita acara nilai sidang permintaan revisi pernyataan kesediaan luaran final pdf lembar pengesahan kartu puas">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">Tugas Akhir · Sidang TA</span>
                        <a href="{{ route('ta.sidang.index') }}" class="small fw-semibold text-decoration-none">Buka Menu →</a>
                    </div>
                    <h5 class="fw-bold mb-3">Menu Sidang Tugas Akhir / Skripsi</h5>
                    <ol class="ps-3 mb-0 small lh-lg">
                        <li><strong>Tahap Awal:</strong> Mahasiswa upload <strong>SS Hasil Semhas</strong>, <strong>Bukti Submit Artikel</strong>, & <strong>Draft TA</strong> → ACC P1 & P2.</li>
                        <li><strong>Verifikasi Admin:</strong> Admin perbarui data SK jika ada perubahan, tentukan jadwal & ruangan → status <strong>Siap Ujian</strong>.</li>
                        <li><strong>4 Template Otomatis:</strong> Download <em>Berita Acara</em>, <em>Nilai Sidang TA</em>, <em>Permintaan Revisi</em>, & <em>Pernyataan Kesediaan TA</em> terisi dinamis.</li>
                        <li><strong>Selesai:</strong> Upload <strong>Luaran TA</strong>, <strong>Final TA PDF (TTD penguji)</strong>, & <strong>Kartu Puas</strong> → ACC P1, P2, PU → <strong>Selesai Sidang/Skripsi</strong>.</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- 4. Kuota Dosen & Mode Act As --}}
        <div class="col-lg-6 tutorial-card" data-module="ta" data-roles="dosen kaprodi admin" data-keywords="kuota beban dosen override super admin act as impersonate bertindak sebagai mahasiswa bimbingan audit trail">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2">Tugas Akhir · Kuota & Act As</span>
                        <a href="{{ route('ta.quota.index') }}" class="small fw-semibold text-decoration-none">Buka Kuota →</a>
                    </div>
                    <h5 class="fw-bold mb-3">Kuota & Beban Dosen + Mode "Act As"</h5>
                    <ul class="ps-3 mb-0 small lh-lg">
                        <li><strong>Kuota & Beban Dosen:</strong> Menu khusus untuk memantau beban P1, P2, dan Penguji di seluruh tahap + <strong>Override Kuota P1</strong> oleh Super Admin + Export Excel/PDF.</li>
                        <li><strong>Tampilan Mahasiswa vs Admin:</strong> Menu sidebar dipisah antara <em>TA — Mahasiswa</em> dan <em>TA — Dosen & Admin</em> agar dosen tidak bingung.</li>
                        <li><strong>Mode Act As:</strong> Pada menu <em>TA — Mahasiswa</em>, Dosen dapat bertindak sebagai bimbingannya, sedangkan Kaprodi & Super Admin dapat bertindak sebagai mahasiswa mana pun (walau belum punya akun) dengan audit trail otomatis.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- 5. Capstone Design --}}
        <div class="col-lg-6 tutorial-card" data-module="capstone" data-roles="mahasiswa dosen kaprodi admin" data-keywords="capstone design kelompok koordinator keahlian plotting penilaian undangan sidang">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-indigo-subtle text-primary rounded-pill px-3 py-2">Modul · Capstone Design</span>
                        <span class="small text-muted">Semester 6/7</span>
                    </div>
                    <h5 class="fw-bold mb-3">Alur Menu Capstone Design</h5>
                    <ul class="ps-3 mb-0 small lh-lg">
                        <li><strong>Capstone Mahasiswa:</strong> Membentuk kelompok, menerima/menolak undangan anggota, mengunggah berkas pelaksanaan & sidang, serta mengusulkan jadwal.</li>
                        <li><strong>Koordinator Capstone:</strong> Melakukan plotting dosen, lokasi proyek, serta persetujuan KPI/Koordinator.</li>
                        <li><strong>Penilaian Dosen & Monitoring:</strong> Input nilai kelompok oleh dosen, pengelolaan master keahlian, komponen nilai, ruangan sidang, serta rekap nilai.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- 6. PKL --}}
        <div class="col-lg-6 tutorial-card" data-module="pkl" data-roles="mahasiswa dosen kaprodi admin" data-keywords="pkl praktik kerja lapangan magang instansi bimbingan seminar penilaian master dosen mahasiswa">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-teal-subtle text-success rounded-pill px-3 py-2">Modul · PKL</span>
                        <span class="small text-muted">Kerja Praktik</span>
                    </div>
                    <h5 class="fw-bold mb-3">Alur Menu PKL (Praktik Kerja Lapangan)</h5>
                    <ul class="ps-3 mb-0 small lh-lg">
                        <li><strong>PKL Mahasiswa:</strong> Pengajuan instansi/lokasi PKL, unggah berkas tahap demi tahap (route map), log bimbingan, hingga berkas seminar PKL.</li>
                        <li><strong>PKL Dosen:</strong> Menanggapi bimbingan mahasiswa, memberi ACC seminar, dan menginput nilai komponen PKL.</li>
                        <li><strong>Monitoring PKL & Master Data:</strong> Verifikasi pengajuan oleh Admin/BAAK/Kaprodi, plotting penguji, serta impor/ekspor data master Dosen & Mahasiswa.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- 7. Presensi & Kegiatan --}}
        <div class="col-lg-6 tutorial-card" data-module="presensi" data-roles="mahasiswa dosen kaprodi admin" data-keywords="presensi kegiatan sesi qr code berita acara laporan digital tanda tangan approve export">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">Modul · Presensi & Kegiatan</span>
                        <span class="small text-muted">QR & Berita Acara</span>
                    </div>
                    <h5 class="fw-bold mb-3">Kegiatan, Presensi QR & Berita Acara</h5>
                    <ul class="ps-3 mb-0 small lh-lg">
                        <li><strong>Kegiatan & Sesi:</strong> Buat kegiatan dan sesi pertemuan, lalu tampilkan layar <strong>QR Code Presensi</strong> untuk dipindai peserta internal maupun tamu eksternal.</li>
                        <li><strong>Data Presensi:</strong> Pantau kehadiran secara real-time, lakukan input presensi manual jika perlu, dan ekspor rekap ke Excel/PDF.</li>
                        <li><strong>Berita Acara:</strong> Susun notulensi kegiatan, cetak dokumen PDF, serta lakukan pengesahan/verifikasi tanda tangan digital berbasis QR.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- 8. Kolaborasi, Utilitas & Akun --}}
        <div class="col-lg-6 tutorial-card" data-module="sistem" data-roles="mahasiswa dosen kaprodi admin" data-keywords="kanban board short link qr akun profil 2fa two factor authentication role permission storage">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2">Modul · Kolaborasi & Akun</span>
                        <span class="small text-muted">Utilitas & Keamanan</span>
                    </div>
                    <h5 class="fw-bold mb-3">Kanban, Short Link, Keamanan Akun & Storage</h5>
                    <ul class="ps-3 mb-0 small lh-lg">
                        <li><strong>Kanban Board:</strong> Kelola tugas tim dalam papan visual, atur tahap (stage), dan bagikan akses board ke anggota.</li>
                        <li><strong>Short Link & QR:</strong> Buat tautan pendek dan QR Code instan untuk keperluan akademik/kegiatan.</li>
                        <li><strong>Akun & Keamanan:</strong> Atur profil, aktifkan <em>Two-Factor Authentication (2FA)</em>, serta kelola User, Role, dan Permission (khusus Admin).</li>
                        <li><strong>Akses File Aman:</strong> Berkas Tugas Akhir dilayani langsung melalui route terautentikasi <code>/ta/file</code> tanpa memerlukan <code>storage:link</code>.</li>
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
    const modulePills = document.querySelectorAll('.module-pill');
    const cards = document.querySelectorAll('.tutorial-card');
    const visibleCountEl = document.getElementById('visibleCount');
    const emptyState = document.getElementById('emptyState');

    let activeRole = 'all';
    let activeModule = 'all';

    function applyFilter() {
        const query = (searchInput.value || '').trim().toLowerCase();
        clearBtn.classList.toggle('d-none', query === '');

        let shown = 0;
        cards.forEach(card => {
            const roles = (card.dataset.roles || '').split(' ');
            const mod = card.dataset.module || '';
            const keywords = (card.dataset.keywords || '').toLowerCase();
            const text = card.textContent.toLowerCase();

            const matchRole = activeRole === 'all' || roles.includes(activeRole);
            const matchModule = activeModule === 'all' || mod === activeModule;
            const matchQuery = query === '' || keywords.includes(query) || text.includes(query);

            const visible = matchRole && matchModule && matchQuery;
            card.classList.toggle('d-none', !visible);
            if (visible) shown++;
        });

        visibleCountEl.textContent = shown;
        emptyState.classList.toggle('d-none', shown > 0);
    }

    rolePills.forEach(pill => {
        pill.addEventListener('click', function () {
            rolePills.forEach(p => {
                p.classList.remove('active', 'btn-light');
                p.classList.add('btn-outline-light');
            });
            this.classList.add('active', 'btn-light');
            this.classList.remove('btn-outline-light');
            activeRole = this.dataset.role;
            applyFilter();
        });
    });

    modulePills.forEach(pill => {
        pill.addEventListener('click', function () {
            modulePills.forEach(p => {
                p.classList.remove('active', 'btn-primary');
                p.classList.add('btn-outline-primary');
            });
            this.classList.add('active', 'btn-primary');
            this.classList.remove('btn-outline-primary');
            activeModule = this.dataset.module;
            applyFilter();
        });
    });

    searchInput.addEventListener('input', applyFilter);

    function resetAll() {
        searchInput.value = '';
        activeRole = 'all';
        activeModule = 'all';
        rolePills[0].click();
        modulePills[0].click();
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
