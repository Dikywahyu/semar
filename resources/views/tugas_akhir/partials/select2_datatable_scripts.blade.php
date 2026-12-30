@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet" />
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && $.fn.select2) {
        $('.ta-select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });
        $(document).on('change', '.ta-select2-submit', function () {
            if (this.form) this.form.submit();
        });
    }

    if (window.jQuery && $.fn.DataTable) {
        $('.ta-datatable').each(function () {
            if (!$.fn.DataTable.isDataTable(this)) {
                $(this).DataTable({
                    responsive: true,
                    pageLength: 10,
                    order: [],
                    language: {
                        search: 'Cari:',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                        zeroRecords: 'Tidak ada data yang cocok',
                        paginate: { next: '›', previous: '‹' }
                    }
                });
            }
        });
    }

    // Global AJAX submit handler for .ta-ajax-form with SweetAlert2 feedback
    document.addEventListener('submit', async function (e) {
        const form = e.target.closest('.ta-ajax-form');
        if (!form) return;
        e.preventDefault();

        const confirmMsg = form.getAttribute('data-confirm');
        if (confirmMsg) {
            const res = await Swal.fire({
                title: 'Konfirmasi',
                text: confirmMsg,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
            });
            if (!res.isConfirmed) return;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        const originalHtml = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
        }

        try {
            const response = await fetch(form.action, {
                method: (form.getAttribute('method') || 'POST').toUpperCase(),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: new FormData(form),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                let errMsg = data.message || 'Terjadi kesalahan saat menyimpan data.';
                if (data.errors) {
                    errMsg = Object.values(data.errors).flat().join('\n');
                }
                Swal.fire({ icon: 'error', title: 'Gagal', text: errMsg });
                return;
            }

            const openModal = form.closest('.modal');
            if (openModal && window.bootstrap) {
                const inst = bootstrap.Modal.getInstance(openModal);
                if (inst) inst.hide();
            }

            await Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: data.message || 'Data berhasil disimpan.',
                timer: 1400,
                showConfirmButton: false,
            });

            if (form.getAttribute('data-reload') !== 'false') {
                window.location.reload();
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Koneksi gagal. Silakan coba lagi.' });
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
            }
        }
    });

    // Reject Document handler with SweetAlert2 reason prompt
    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('.btn-ta-reject-doc');
        if (!btn) return;

        const { value: alasan, isConfirmed } = await Swal.fire({
            title: 'Tolak Berkas',
            text: `Masukkan alasan penolakan untuk berkas "${btn.dataset.docLabel}":`,
            input: 'textarea',
            inputPlaceholder: 'Contoh: Scan buram, tanda tangan pembimbing belum ada...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Tolak Berkas',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            inputValidator: (value) => {
                if (!value || !value.trim()) {
                    return 'Alasan penolakan wajib diisi!';
                }
            }
        });

        if (!isConfirmed) return;

        const formData = new FormData();
        formData.append('doc_key', btn.dataset.docKey);
        formData.append('decision', 'tolak');
        formData.append('catatan', alasan.trim());

        try {
            const response = await fetch(btn.dataset.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: formData,
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal menolak berkas.' });
                return;
            }
            await Swal.fire({ icon: 'success', title: 'Berkas Ditolak', text: data.message || 'Berkas berhasil ditolak.', timer: 1600, showConfirmButton: false });
            window.location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error Jaringan', text: 'Gagal menghubungi server.' });
        }
    });
});
</script>
@endpush
