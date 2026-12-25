{{-- Shared Detail Modal for Dosen Student Cards --}}
<div class="modal fade" id="dosenDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge bg-primary-subtle text-primary mb-1" id="ddStatus">-</span>
                    <h5 class="modal-title fw-bold" id="ddNama">-</h5>
                    <div class="small text-muted" id="ddNim">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="p-3 bg-light rounded-3 mb-3">
                    <div class="small text-muted mb-1" id="ddTemaWrap">Tema: <strong id="ddTema">-</strong></div>
                    <div class="small text-muted mb-1">Judul Lengkap</div>
                    <div class="fw-semibold text-dark" id="ddJudul">-</div>
                </div>
                <div class="row g-2 small">
                    <div class="col-6">
                        <div class="text-muted">Jadwal Ujian</div>
                        <div class="fw-semibold" id="ddJadwal">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Ruangan</div>
                        <div class="fw-semibold" id="ddRuangan">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Pembimbing 1</div>
                        <div class="fw-semibold" id="ddP1">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Pembimbing 2</div>
                        <div class="fw-semibold" id="ddP2">-</div>
                    </div>
                    <div class="col-6" id="ddPuWrap">
                        <div class="text-muted">Penguji</div>
                        <div class="fw-semibold" id="ddPu">-</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Nomor SK</div>
                        <div class="fw-semibold" id="ddSk">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.getElementById('dosenRoleFilter');
    const actionSelect = document.getElementById('dosenActionFilter');
    const searchInput = document.getElementById('dosenCardSearch');
    const cards = Array.from(document.querySelectorAll('.dosen-student-card'));
    const countEl = document.getElementById('dosenCardCount');
    const emptyEl = document.getElementById('dosenCardEmpty');

    function applyFilter() {
        const role = roleSelect ? roleSelect.value : '';
        const action = actionSelect ? actionSelect.value : '';
        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visible = 0;

        cards.forEach(card => {
            const roles = (card.dataset.roles || '').split(',');
            const needAcc = card.dataset.needAcc === '1';
            const needScore = card.dataset.needScore === '1';
            const scheduled = card.dataset.scheduled === '1';
            const hay = (card.dataset.search || '').toLowerCase();

            let ok = true;
            if (role && !roles.includes(role)) ok = false;
            if (action === 'acc' && !needAcc) ok = false;
            if (action === 'score' && !needScore) ok = false;
            if (action === 'scheduled' && !scheduled) ok = false;
            if (q && !hay.includes(q)) ok = false;

            card.style.display = ok ? '' : 'none';
            if (ok) visible++;
        });

        if (countEl) countEl.textContent = visible + ' Mahasiswa';
        if (emptyEl) emptyEl.style.display = visible === 0 ? '' : 'none';
    }

    if (roleSelect) roleSelect.addEventListener('change', applyFilter);
    if (actionSelect) actionSelect.addEventListener('change', applyFilter);
    if (searchInput) searchInput.addEventListener('input', applyFilter);
    if (cards.length || emptyEl) applyFilter();

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-dosen-detail');
        if (!btn) return;
        document.getElementById('ddStatus').textContent = btn.dataset.status || '-';
        document.getElementById('ddNama').textContent = btn.dataset.nama || '-';
        document.getElementById('ddNim').textContent = 'NIM: ' + (btn.dataset.nim || '-');
        const temaWrap = document.getElementById('ddTemaWrap');
        if (btn.dataset.tema) {
            temaWrap.style.display = '';
            document.getElementById('ddTema').textContent = btn.dataset.tema;
        } else {
            temaWrap.style.display = 'none';
        }
        document.getElementById('ddJudul').textContent = btn.dataset.judul || '-';
        document.getElementById('ddJadwal').textContent = btn.dataset.jadwal || 'Belum dijadwalkan';
        document.getElementById('ddRuangan').textContent = btn.dataset.ruangan || '-';
        document.getElementById('ddP1').textContent = btn.dataset.p1 || '-';
        document.getElementById('ddP2').textContent = btn.dataset.p2 || '-';
        const puWrap = document.getElementById('ddPuWrap');
        if (btn.dataset.pu !== undefined && btn.dataset.pu !== '') {
            puWrap.style.display = '';
            document.getElementById('ddPu').textContent = btn.dataset.pu;
        } else {
            puWrap.style.display = 'none';
        }
        document.getElementById('ddSk').textContent = btn.dataset.sk || '-';
        new bootstrap.Modal(document.getElementById('dosenDetailModal')).show();
    });
});
</script>
@endpush
