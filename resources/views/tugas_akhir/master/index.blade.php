@extends('layouts.app')

@section('title', 'Master Ruangan & Sesi Ujian TA')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Master Ruangan & Sesi Ujian</h3>
                <span class="badge bg-dark text-white rounded-pill" style="color: #ffffff !important;">Panel Dosen & Admin</span>
            </div>
            <div class="text-muted small">Kelola ruangan & slot sesi agar 1 ruangan tidak dipakai 2 mahasiswa di waktu yang sama across Sempro, Semhas, & Sidang TA.</div>
        </div>
    </div>

    @include('tugas_akhir.partials.alerts')

    @include('tugas_akhir.partials.stat_widgets', ['widgets' => [
        ['label' => 'Total Ruangan', 'value' => $stats['total_ruangan'], 'sublabel' => 'Terdaftar di Master', 'icon' => 'ti ti-door', 'gradient' => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)'],
        ['label' => 'Ruangan Aktif', 'value' => $stats['ruangan_aktif'], 'sublabel' => 'Siap Dipilih Jadwal', 'icon' => 'ti ti-check', 'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)'],
        ['label' => 'Total Sesi', 'value' => $stats['total_sesi'], 'sublabel' => 'Slot Waktu Ujian', 'icon' => 'ti ti-clock', 'gradient' => 'linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%)'],
        ['label' => 'Sesi Aktif', 'value' => $stats['sesi_aktif'], 'sublabel' => 'Tampil di Penjadwalan', 'icon' => 'ti ti-calendar-time', 'gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'],
    ]])

    {{-- INTERACTIVE KANBAN PENGGUNAAN RUANGAN --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="fw-bold mb-1">
                        <i class="ti ti-layout-kanban me-2 text-primary"></i>Kanban Penggunaan Ruangan Ujian
                    </h5>
                    <div class="text-muted small">
                        Pantau keterisian ruangan lintas Sempro, Semhas, & Sidang TA.
                        @if($canMoveKanban)
                            <span class="text-primary fw-semibold">Seret &amp; lepas (drag &amp; drop) kartu ke slot kosong untuk memindahkan ruangan/sesi.</span>
                        @endif
                    </div>
                </div>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-primary" id="kanbanModeDateBtn" data-mode="date">
                        <i class="ti ti-calendar-event me-1"></i>Per Tanggal (Slot Sesi)
                    </button>
                    <button type="button" class="btn btn-outline-primary" id="kanbanModeAllBtn" data-mode="all">
                        <i class="ti ti-list-details me-1"></i>Semua Jadwal
                    </button>
                </div>
            </div>

            <div class="row g-2 align-items-center mt-3">
                <div class="col-md-3" id="kanbanDateWrap">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="ti ti-calendar"></i></span>
                        <input type="date" id="kanbanDateInput" class="form-control" value="{{ now()->toDateString() }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select id="kanbanStageFilter" class="form-select form-select-sm">
                        <option value="">Semua Tahap (Sempro / Semhas / Sidang)</option>
                        <option value="sempro">Sempro</option>
                        <option value="semhas">Semhas</option>
                        <option value="sidang">Sidang TA</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="ti ti-search"></i></span>
                        <input type="text" id="kanbanSearchInput" class="form-control" placeholder="Cari nama mahasiswa, NIM, judul, atau dosen...">
                    </div>
                </div>
                <div class="col-md-2 d-flex justify-content-md-end gap-2">
                    <span class="badge bg-primary-subtle text-primary px-2 py-2" id="kanbanSummaryBadge">0 Terjadwal</span>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mt-2" id="kanbanQuickDates">
                <span class="small text-muted">Cepat:</span>
                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 small quick-date-btn" data-date="{{ now()->toDateString() }}">Hari Ini</button>
                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 small quick-date-btn" data-date="{{ now()->addDay()->toDateString() }}">Besok</button>
            </div>
        </div>

        <div class="card-body px-4 pb-4">
            <div class="d-flex flex-wrap gap-3 mb-3 small">
                <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#4f46e5;"></span> Sempro</span>
                <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#059669;"></span> Semhas</span>
                <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#d97706;"></span> Sidang TA</span>
                <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block border" style="width:10px;height:10px;background:#f8fafc;"></span> Slot Kosong</span>
            </div>

            <div id="kanbanBoard" class="d-flex gap-3 overflow-auto pb-2" style="min-height: 320px;"></div>
        </div>
    </div>

    <div class="row g-4">
        {{-- MASTER RUANGAN --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="ti ti-door me-2 text-primary"></i>Master Ruangan</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <form method="POST" action="{{ route('ta.master.ruangan.store') }}" class="row g-2 mb-4">
                        @csrf
                        <div class="col-md-3">
                            <input type="text" name="kode_ruangan" class="form-control form-control-sm" placeholder="Kode (R4)">
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="nama_ruangan" class="form-control form-control-sm" placeholder="Nama Ruangan" required>
                        </div>
                        <div class="col-md-2">
                            <input type="number" name="kapasitas" class="form-control form-control-sm" min="1" placeholder="Kap.">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Tambah</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Ruangan</th>
                                    <th>Kap.</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ruangans as $r)
                                    <tr>
                                        <td class="small text-muted">{{ $r->kode_ruangan ?? '-' }}</td>
                                        <td class="fw-semibold">{{ $r->nama_ruangan }}</td>
                                        <td class="small">{{ $r->kapasitas ?? '-' }}</td>
                                        <td>
                                            <span class="badge {{ $r->aktif ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $r->aktif ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRoomModal{{ $r->id }}">Edit</button>
                                            <form method="POST" action="{{ route('ta.master.ruangan.destroy', $r) }}" onsubmit="return confirm('Hapus ruangan {{ $r->nama_ruangan }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>

                                    <div class="modal fade" id="editRoomModal{{ $r->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.master.ruangan.update', $r) }}" class="modal-content">
                                                @csrf @method('PUT')
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Edit Ruangan</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    <div class="col-4"><label class="form-label small">Kode</label><input type="text" name="kode_ruangan" class="form-control" value="{{ $r->kode_ruangan }}"></div>
                                                    <div class="col-8"><label class="form-label small">Nama Ruangan</label><input type="text" name="nama_ruangan" class="form-control" value="{{ $r->nama_ruangan }}" required></div>
                                                    <div class="col-6"><label class="form-label small">Kapasitas</label><input type="number" name="kapasitas" class="form-control" value="{{ $r->kapasitas }}"></div>
                                                    <div class="col-6 d-flex align-items-end">
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input" name="aktif" value="1" id="roomAktif{{ $r->id }}" @checked($r->aktif)>
                                                            <label class="form-check-label" for="roomAktif{{ $r->id }}">Aktif</label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
                                            </form>
                                        </div>
                                    </div>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted small py-3">Belum ada ruangan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- MASTER SESI --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="ti ti-clock me-2 text-info"></i>Master Sesi Ujian</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <form method="POST" action="{{ route('ta.master.sesi.store') }}" class="row g-2 mb-4">
                        @csrf
                        <div class="col-md-2">
                            <input type="number" name="urutan" class="form-control form-control-sm" min="1" max="24" placeholder="No." required>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="nama_sesi" class="form-control form-control-sm" placeholder="Sesi 6" required>
                        </div>
                        <div class="col-md-2">
                            <input type="time" name="jam_mulai" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <input type="time" name="jam_selesai" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-info text-white w-100">Tambah</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Urutan</th>
                                    <th>Nama Sesi</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sesis as $s)
                                    <tr>
                                        <td class="small">{{ $s->urutan }}</td>
                                        <td class="fw-semibold">{{ $s->nama_sesi }}</td>
                                        <td class="small">{{ substr($s->jam_mulai, 0, 5) }} – {{ substr($s->jam_selesai, 0, 5) }}</td>
                                        <td>
                                            <span class="badge {{ $s->aktif ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $s->aktif ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSesiModal{{ $s->id }}">Edit</button>
                                            <form method="POST" action="{{ route('ta.master.sesi.destroy', $s) }}" onsubmit="return confirm('Hapus {{ $s->nama_sesi }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>

                                    <div class="modal fade" id="editSesiModal{{ $s->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('ta.master.sesi.update', $s) }}" class="modal-content">
                                                @csrf @method('PUT')
                                                <div class="modal-header"><h6 class="modal-title fw-bold">Edit Sesi Ujian</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-3">
                                                    <div class="col-4"><label class="form-label small">Urutan</label><input type="number" name="urutan" class="form-control" min="1" max="24" value="{{ $s->urutan }}" required></div>
                                                    <div class="col-8"><label class="form-label small">Nama Sesi</label><input type="text" name="nama_sesi" class="form-control" value="{{ $s->nama_sesi }}" required></div>
                                                    <div class="col-6"><label class="form-label small">Jam Mulai</label><input type="time" name="jam_mulai" class="form-control" value="{{ substr($s->jam_mulai, 0, 5) }}" required></div>
                                                    <div class="col-6"><label class="form-label small">Jam Selesai</label><input type="time" name="jam_selesai" class="form-control" value="{{ substr($s->jam_selesai, 0, 5) }}" required></div>
                                                    <div class="col-12">
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input" name="aktif" value="1" id="sesiAktif{{ $s->id }}" @checked($s->aktif)>
                                                            <label class="form-check-label" for="sesiAktif{{ $s->id }}">Aktif</label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" class="btn btn-info text-white">Simpan</button></div>
                                            </form>
                                        </div>
                                    </div>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted small py-3">Belum ada sesi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL DETAIL JADWAL KANBAN --}}
<div class="modal fade" id="kanbanDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge mb-1" id="kdStageBadge">-</span>
                    <h5 class="modal-title fw-bold" id="kdMahasiswa">-</h5>
                    <div class="small text-muted" id="kdNim">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="p-3 bg-light rounded-3 mb-3">
                    <div class="small text-muted mb-1">Judul / Tema</div>
                    <div class="fw-semibold" id="kdJudul">-</div>
                </div>
                <div class="row g-2 small">
                    <div class="col-6">
                        <div class="text-muted">Tanggal &amp; Sesi</div>
                        <div class="fw-semibold" id="kdJadwal">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Ruangan</div>
                        <div class="fw-semibold" id="kdRuangan">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Pembimbing 1</div>
                        <div class="fw-semibold" id="kdP1">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Pembimbing 2</div>
                        <div class="fw-semibold" id="kdP2">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Penguji</div>
                        <div class="fw-semibold" id="kdPu">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Status</div>
                        <div class="fw-semibold" id="kdStatus">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="kdAdminLink" class="btn btn-primary btn-sm">Buka Kelola Tahap</a>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .kanban-col {
        min-width: 300px;
        max-width: 320px;
        flex: 1 0 300px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        display: flex;
        flex-direction: column;
    }
    .kanban-col-header {
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        border-radius: 14px 14px 0 0;
    }
    .kanban-col-body {
        padding: 10px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .kanban-slot-empty {
        border: 1.5px dashed #cbd5e1;
        border-radius: 10px;
        padding: 10px 12px;
        background: rgba(255, 255, 255, 0.7);
        transition: all .15s ease;
    }
    .kanban-slot-empty.drag-over {
        border-color: #4f46e5;
        background: #eef2ff;
        transform: scale(1.01);
    }
    .kanban-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #4f46e5;
        border-radius: 10px;
        padding: 10px 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
        cursor: pointer;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .kanban-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(15, 23, 42, .08);
    }
    .kanban-card.stage-sempro { border-left-color: #4f46e5; }
    .kanban-card.stage-semhas { border-left-color: #059669; }
    .kanban-card.stage-sidang { border-left-color: #d97706; }
    .kanban-card.dragging { opacity: .5; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rooms = @json($ruangans->where('aktif', true)->values()->map(fn($r) => [
        'nama' => $r->nama_ruangan,
        'kode' => $r->kode_ruangan,
        'kapasitas' => $r->kapasitas,
    ]));
    const sessions = @json($activeSessions);
    let bookings = @json($kanbanBookings);
    const canMove = @json($canMoveKanban);
    const moveUrl = @json(route('ta.master.kanban.move'));
    const csrfToken = @json(csrf_token());

    let mode = 'date'; // 'date' | 'all'
    let dragPayload = null;

    const boardEl = document.getElementById('kanbanBoard');
    const dateInput = document.getElementById('kanbanDateInput');
    const dateWrap = document.getElementById('kanbanDateWrap');
    const stageFilter = document.getElementById('kanbanStageFilter');
    const searchInput = document.getElementById('kanbanSearchInput');
    const summaryBadge = document.getElementById('kanbanSummaryBadge');
    const modeDateBtn = document.getElementById('kanbanModeDateBtn');
    const modeAllBtn = document.getElementById('kanbanModeAllBtn');
    const quickDatesEl = document.getElementById('kanbanQuickDates');

    // Populate quick date pills for dates that already have bookings
    const bookedDates = [...new Set(bookings.map(b => b.tanggal).filter(Boolean))].sort().slice(0, 5);
    bookedDates.forEach(d => {
        if (!quickDatesEl.querySelector(`[data-date="${d}"]`)) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-xs btn-outline-primary py-0 px-2 small quick-date-btn';
            btn.dataset.date = d;
            btn.textContent = d;
            quickDatesEl.appendChild(btn);
        }
    });

    quickDatesEl.addEventListener('click', function (e) {
        const btn = e.target.closest('.quick-date-btn');
        if (!btn) return;
        dateInput.value = btn.dataset.date;
        if (mode !== 'date') setMode('date');
        renderKanban();
    });

    function setMode(nextMode) {
        mode = nextMode;
        dateWrap.style.display = mode === 'date' ? '' : 'none';
        quickDatesEl.style.display = mode === 'date' ? 'flex' : 'none';
        modeDateBtn.className = mode === 'date' ? 'btn btn-primary' : 'btn btn-outline-primary';
        modeAllBtn.className = mode === 'all' ? 'btn btn-primary' : 'btn btn-outline-primary';
        renderKanban();
    }

    modeDateBtn.addEventListener('click', () => setMode('date'));
    modeAllBtn.addEventListener('click', () => setMode('all'));
    dateInput.addEventListener('change', renderKanban);
    stageFilter.addEventListener('change', renderKanban);
    searchInput.addEventListener('input', renderKanban);

    function stageBadgeClass(stage) {
        if (stage === 'sempro') return 'bg-primary-subtle text-primary';
        if (stage === 'semhas') return 'bg-success-subtle text-success';
        return 'bg-warning-subtle text-warning-emphasis';
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[s]));
    }

    function openDetailModal(item) {
        const badge = document.getElementById('kdStageBadge');
        badge.className = 'badge mb-1 ' + stageBadgeClass(item.stage);
        badge.textContent = item.stage_label;
        document.getElementById('kdMahasiswa').textContent = item.mahasiswa_nama;
        document.getElementById('kdNim').textContent = 'NIM: ' + item.mahasiswa_nim;
        document.getElementById('kdJudul').textContent = item.judul;
        document.getElementById('kdJadwal').textContent = `${item.tanggal_label} • Sesi ${item.sesi} (${item.waktu})`;
        document.getElementById('kdRuangan').textContent = item.ruangan;
        document.getElementById('kdP1').textContent = item.p1;
        document.getElementById('kdP2').textContent = item.p2;
        document.getElementById('kdPu').textContent = item.pu;
        document.getElementById('kdStatus').textContent = item.status;
        document.getElementById('kdAdminLink').href = item.admin_url;
        new bootstrap.Modal(document.getElementById('kanbanDetailModal')).show();
    }

    function createBookingCard(item, showDate = false) {
        const card = document.createElement('div');
        card.className = `kanban-card stage-${item.stage}`;
        if (canMove) {
            card.draggable = true;
            card.addEventListener('dragstart', (e) => {
                dragPayload = item;
                card.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
            });
            card.addEventListener('dragend', () => {
                card.classList.remove('dragging');
            });
        }
        const sesiObj = sessions.find(s => Number(s.sesi) === Number(item.sesi));
        const sesiText = sesiObj ? sesiObj.label : `Sesi ${item.sesi} (${item.waktu})`;

        card.innerHTML = `
            <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                <span class="badge ${stageBadgeClass(item.stage)}">${escapeHtml(item.stage_label)}</span>
                <span class="small text-muted fw-semibold">${showDate ? escapeHtml(item.tanggal_label) + ' • ' : ''}${escapeHtml(sesiText)}</span>
            </div>
            <div class="fw-bold text-dark small">${escapeHtml(item.mahasiswa_nama)}</div>
            <div class="text-muted" style="font-size:11px;">${escapeHtml(item.mahasiswa_nim)}</div>
            <div class="text-truncate small text-secondary mt-1" title="${escapeHtml(item.judul)}">${escapeHtml(item.judul)}</div>
            <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top" style="font-size:11px;">
                <span class="text-muted text-truncate" style="max-width:65%;">P1: ${escapeHtml(item.p1)}</span>
                <span class="badge bg-light text-dark border">${escapeHtml(item.status)}</span>
            </div>
        `;
        card.addEventListener('click', () => openDetailModal(item));
        return card;
    }

    function handleDrop(targetRoom, targetSesi, targetDate) {
        if (!canMove || !dragPayload) return;
        const item = dragPayload;
        dragPayload = null;
        if (item.ruangan === targetRoom && Number(item.sesi) === Number(targetSesi) && item.tanggal === targetDate) {
            return;
        }

        const confirmMove = () => {
            fetch(moveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    stage: item.stage,
                    id: item.id,
                    tanggal: targetDate,
                    sesi: targetSesi,
                    ruangan: targetRoom,
                }),
            })
            .then(async res => {
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Gagal memindahkan jadwal.');
                return data;
            })
            .then(data => {
                bookings = data.bookings;
                renderKanban();
                if (window.Swal) {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 1800, showConfirmButton: false });
                }
            })
            .catch(err => {
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Bentrok / Gagal', text: err.message });
                } else {
                    alert(err.message);
                }
            });
        };

        if (window.Swal) {
            Swal.fire({
                icon: 'question',
                title: 'Pindahkan Jadwal Ujian?',
                html: `Pindahkan <b>${escapeHtml(item.mahasiswa_nama)}</b> (${escapeHtml(item.stage_label)}) ke <b>${escapeHtml(targetRoom)}</b>, <b>Sesi ${targetSesi}</b> (${escapeHtml(targetDate)})?`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Pindahkan',
                cancelButtonText: 'Batal',
            }).then(r => { if (r.isConfirmed) confirmMove(); });
        } else if (confirm(`Pindahkan jadwal ${item.mahasiswa_nama} ke ${targetRoom} Sesi ${targetSesi}?`)) {
            confirmMove();
        }
    }

    function renderKanban() {
        const selectedDate = dateInput.value;
        const selectedStage = stageFilter.value;
        const query = searchInput.value.trim().toLowerCase();

        const filtered = bookings.filter(b => {
            if (mode === 'date' && selectedDate && b.tanggal !== selectedDate) return false;
            if (selectedStage && b.stage !== selectedStage) return false;
            if (query) {
                const haystack = `${b.mahasiswa_nama} ${b.mahasiswa_nim} ${b.judul} ${b.p1} ${b.p2} ${b.pu} ${b.ruangan}`.toLowerCase();
                if (!haystack.includes(query)) return false;
            }
            return true;
        });

        summaryBadge.textContent = `${filtered.length} Terjadwal`;

        // Merge master rooms + any room in filtered bookings
        const roomMap = new Map();
        rooms.forEach(r => roomMap.set(r.nama, r));
        filtered.forEach(b => {
            if (b.ruangan && !roomMap.has(b.ruangan)) {
                roomMap.set(b.ruangan, { nama: b.ruangan, kode: null, kapasitas: null });
            }
        });

        boardEl.innerHTML = '';

        if (roomMap.size === 0) {
            boardEl.innerHTML = '<div class="text-center text-muted w-100 py-5">Belum ada ruangan aktif terdaftar.</div>';
            return;
        }

        roomMap.forEach(room => {
            const roomItems = filtered.filter(b => b.ruangan === room.nama);
            const col = document.createElement('div');
            col.className = 'kanban-col';

            const occupancyText = mode === 'date'
                ? `${roomItems.length} / ${sessions.length} Sesi`
                : `${roomItems.length} Jadwal`;
            const occupancyClass = roomItems.length > 0 ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary';

            col.innerHTML = `
                <div class="kanban-col-header d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-bold text-dark"><i class="ti ti-door me-1 text-primary"></i>${escapeHtml(room.nama)}</div>
                        <div class="text-muted" style="font-size:11px;">
                            ${room.kode ? 'Kode: ' + escapeHtml(room.kode) : 'Master Ruangan'}
                            ${room.kapasitas ? ' • Kap. ' + room.kapasitas : ''}
                        </div>
                    </div>
                    <span class="badge ${occupancyClass}">${occupancyText}</span>
                </div>
                <div class="kanban-col-body"></div>
            `;

            const body = col.querySelector('.kanban-col-body');

            if (mode === 'date') {
                sessions.forEach(sesi => {
                    const slotItems = roomItems.filter(b => Number(b.sesi) === Number(sesi.sesi));
                    if (slotItems.length > 0) {
                        slotItems.forEach(item => body.appendChild(createBookingCard(item, false)));
                    } else {
                        const empty = document.createElement('div');
                        empty.className = 'kanban-slot-empty';
                        empty.innerHTML = `
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-semibold text-secondary">${escapeHtml(sesi.label)}</span>
                                <span class="badge bg-light text-muted border">Kosong</span>
                            </div>
                        `;
                        if (canMove) {
                            empty.addEventListener('dragover', e => {
                                e.preventDefault();
                                empty.classList.add('drag-over');
                            });
                            empty.addEventListener('dragleave', () => empty.classList.remove('drag-over'));
                            empty.addEventListener('drop', e => {
                                e.preventDefault();
                                empty.classList.remove('drag-over');
                                handleDrop(room.nama, sesi.sesi, selectedDate);
                            });
                        }
                        body.appendChild(empty);
                    }
                });
            } else {
                if (roomItems.length === 0) {
                    body.innerHTML = '<div class="text-center text-muted small py-4">Tidak ada jadwal di ruangan ini.</div>';
                } else {
                    roomItems.forEach(item => body.appendChild(createBookingCard(item, true)));
                }
            }

            boardEl.appendChild(col);
        });
    }

    renderKanban();
});
</script>
@endpush
@endsection
