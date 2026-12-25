@props(['statuses' => []])

<div class="modal fade" id="taRevertStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="taRevertStatusForm" class="modal-content ta-ajax-form" data-confirm="Yakin ingin mengubah / mengembalikan tahapan status mahasiswa ini?">
            @csrf
            <div class="modal-header">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><i class="ti ti-rotate-2 me-1 text-warning"></i> Ubah / Kembalikan Tahap</h6>
                    <div class="small text-muted" id="taRevertStudentName">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="small text-muted mb-1">Status Saat Ini:</div>
                    <span class="badge bg-secondary-subtle text-dark" id="taRevertCurrentStatus">-</span>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Kembalikan / Pindahkan ke Tahap</label>
                    <select name="target_status" id="taRevertTargetSelect" class="form-select" required>
                        @foreach($statuses as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Gunakan ini untuk mengembalikan status mahasiswa ke tahap sebelumnya tanpa perlu edit database manual.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning btn-sm fw-semibold">Simpan Perubahan Tahap</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-ta-revert-status');
    if (!btn) return;
    document.getElementById('taRevertStatusForm').action = btn.dataset.action;
    document.getElementById('taRevertStudentName').textContent = btn.dataset.student || '-';
    document.getElementById('taRevertCurrentStatus').textContent = (btn.dataset.current || '-').toUpperCase().replaceAll('_', ' ');
    document.getElementById('taRevertTargetSelect').value = btn.dataset.current || '';
    new bootstrap.Modal(document.getElementById('taRevertStatusModal')).show();
});
</script>
@endpush
