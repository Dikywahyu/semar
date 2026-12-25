@if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.Swal) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: @json(session('success')), timer: 2200, showConfirmButton: false });
            }
        });
    </script>
@endif

@if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.Swal) {
                Swal.fire({ icon: 'error', title: 'Gagal', text: @json(session('error')) });
            }
        });
    </script>
@endif

@if($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.Swal) {
                Swal.fire({ icon: 'error', title: 'Validasi Gagal', text: @json(implode("\n", $errors->all())) });
            }
        });
    </script>
@endif
