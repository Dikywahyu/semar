@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.getElementById('dosenRoleFilter');
    const actionSelect = document.getElementById('dosenActionFilter');
    const searchInput = document.getElementById('dosenCardSearch');
    const cards = Array.from(document.querySelectorAll('.dosen-student-card'));
    const countEl = document.getElementById('dosenCardCount');
    const emptyEl = document.getElementById('dosenCardEmpty');

    if (!cards.length && !emptyEl) return;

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
    applyFilter();
});
</script>
@endpush
