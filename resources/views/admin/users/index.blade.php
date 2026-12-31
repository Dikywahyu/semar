@extends('layouts.app')

@section('title', 'Monitoring User')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
<style>
    #user_table_advanced thead th {
        background: #f8fafc;
        color: #334155;
        font-weight: 700;
        font-size: 12.5px;
        text-transform: uppercase;
        letter-spacing: .03em;
        border-bottom: 2px solid #e2e8f0;
    }
    #user_table_advanced tbody tr {
        transition: background-color .15s ease;
    }
    #user_table_advanced tbody tr:hover {
        background-color: #f8fafc !important;
    }
    table.dataTable.dtr-inline.collapsed > tbody > tr > td.dtr-control::before,
    table.dataTable.dtr-inline.collapsed > tbody > tr > th.dtr-control::before {
        background-color: #eef2ff !important;
        color: #4f46e5 !important;
        border: 1.5px solid #c7d2fe !important;
        border-radius: 50% !important;
        width: 22px !important;
        height: 22px !important;
        line-height: 19px !important;
        font-weight: 700 !important;
        font-size: 14px !important;
        box-shadow: 0 2px 6px rgba(79, 70, 229, 0.15) !important;
        content: '+' !important;
        text-align: center !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
    }
    table.dataTable.dtr-inline.collapsed > tbody > tr.dtr-expanded > td.dtr-control::before,
    table.dataTable.dtr-inline.collapsed > tbody > tr.dtr-expanded > th.dtr-control::before {
        background-color: #4f46e5 !important;
        color: #ffffff !important;
        border-color: #4f46e5 !important;
        content: '−' !important;
    }
    table.dataTable > tbody > tr.child td.child {
        padding: 12px 16px !important;
        background: #f8fafc !important;
    }
    .dtr-modern-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 10px;
    }
    .dtr-modern-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px 12px;
    }
    .dtr-modern-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 3px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    {{-- Breadcrumb tetap sama --}}
    <div class="card bg-info-subtle shadow-none position-relative overflow-hidden mb-4">
        <div class="card-body px-4 py-3">
            <div class="row align-items-center">
                <div class="col-9">
                    <h4 class="fw-semibold mb-8">Monitoring User</h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a class="text-muted text-decoration-none" href="../dashboard">Home</a></li>
                            <li class="breadcrumb-item" aria-current="page">Monitoring User</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-3 text-center">
                    <img src="{{ asset('dist/assets/images/breadcrumb/ChatBc.png') }}" alt="" class="img-fluid mb-n4" />
                </div>
            </div>
        </div>
    </div>

    {{-- Widget Statistik Monitoring User --}}
    <div class="row g-3 mb-4">
        @php
            $userWidgets = [
                ['id' => 'widgetTotalUsers', 'label' => 'Total Pengguna', 'sub' => 'Terdaftar di Sistem', 'icon' => 'ti ti-users', 'grad' => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)'],
                ['id' => 'widgetOnlineUsers', 'label' => 'Sedang Online', 'sub' => 'Aktif < 5 Menit Terakhir', 'icon' => 'ti ti-wifi', 'grad' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)'],
                ['id' => 'widgetActiveUsers', 'label' => 'Akun Aktif', 'sub' => 'Dapat Login ke Sistem', 'icon' => 'ti ti-user-check', 'grad' => 'linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%)'],
                ['id' => 'widgetDosenAdminUsers', 'label' => 'Dosen & Admin', 'sub' => 'Role Pengelola & Pengajar', 'icon' => 'ti ti-shield-check', 'grad' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'],
            ];
        @endphp
        @foreach($userWidgets as $w)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm text-white position-relative overflow-hidden h-100"
                     style="background: {{ $w['grad'] }}; border-radius: 14px;">
                    <svg class="position-absolute end-0 top-0 opacity-25" width="140" height="140" viewBox="0 0 140 140" fill="none" style="pointer-events:none;">
                        <circle cx="115" cy="25" r="55" fill="white" fill-opacity="0.22"/>
                        <circle cx="95" cy="105" r="35" fill="white" fill-opacity="0.14"/>
                    </svg>
                    <i class="{{ $w['icon'] }} position-absolute opacity-25" style="font-size: 4.2rem; right: 14px; bottom: -10px; pointer-events:none;"></i>
                    <div class="card-body position-relative p-3">
                        <div class="text-uppercase fw-semibold small opacity-75 mb-1">{{ $w['label'] }}</div>
                        <div class="fs-7 fw-bold lh-1 mb-1" id="{{ $w['id'] }}">0</div>
                        <div class="small opacity-75">{{ $w['sub'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="datatables">
        <div class="card">
            <div class="card-body">
                <div class="mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h4 class="card-title mb-0 me-2">Monitoring User</h4>
                        <div class="btn-group btn-group-sm" role="group" id="userLoginFilterGroup">
                            <button type="button" class="btn btn-primary active" data-filter="all">Semua</button>
                            <button type="button" class="btn btn-outline-primary" data-filter="has_login">Sudah Ada Login</button>
                            <button type="button" class="btn btn-outline-warning" data-filter="system_no_login">
                                Akun Sistem (Belum ada Login) <span class="badge bg-warning text-dark ms-1" id="badgeSystemNoLogin">0</span>
                            </button>
                        </div>
                    </div>
                    <button id="btn-reload-table" class="btn btn-primary btn-light-info d-flex align-items-center gap-2">
                        <i class="ti ti-refresh fs-4"></i> <span class="d-none d-md-block">Reload Data</span>
                    </button>
                </div>

                <div>
                    <table id="user_table_advanced" class="table table-striped table-bordered dt-responsive nowrap align-middle w-100">
                        <thead>
                            <tr>
                                <th class="all">Pengguna</th> {{-- 'all' berarti selalu tampil --}}
                                <th class="min-tablet">Role</th>
                                <th class="min-tablet">Status</th>
                                <th class="none">Aktivitas Terakhir</th> {{-- 'none' otomatis masuk ke child row (hidden di mobile) --}}
                                <th class="all">Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script>
    // Fungsi Salin Global yang sudah diperbaiki
    function copyToClipboard(btn) {
        const copyText = document.getElementById("copyPwd");
        if (!copyText) return;

        navigator.clipboard.writeText(copyText.value).then(() => {
            Swal.showValidationMessage('Berhasil disalin!');
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="ti ti-check"></i>';
            btn.classList.replace('btn-outline-primary', 'btn-success');
            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.classList.replace('btn-success', 'btn-outline-primary');
            }, 2000);
        });
    }

    $(document).ready(function() {
        var table = $('#user_table_advanced').DataTable({
            responsive: {
                details: {
                    type: 'inline',
                    renderer: function (api, rowIdx, columns) {
                        const visibleCols = columns.filter(col => col.hidden);
                        if (!visibleCols.length) return false;
                        const items = visibleCols.map(col => `
                            <div class="dtr-modern-item">
                                <div class="dtr-modern-label">${col.title}</div>
                                <div class="small">${col.data || '-'}</div>
                            </div>
                        `).join('');
                        return `<div class="dtr-modern-grid">${items}</div>`;
                    }
                }
            },
            processing: true,
            // Menentukan jumlah default saat pertama kali dimuat
            pageLength: 10,
            // Pilihan jumlah data yang bisa dipilih user
            lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "Semua"]
            ],
            ajax: {
                url: "{{ route('admin.users.index') }}",
                type: "GET",
            },
            // Update DOM agar tombol Filter Kolom dan Dropdown Jumlah Data tampil berdampingan
            dom: '<"d-flex flex-wrap justify-content-between align-items-center mb-3"Bf>rt<"d-flex flex-wrap justify-content-between align-items-center mt-3"ip>',
            buttons: [{
                    extend: 'pageLength', // Tombol untuk memilih jumlah data
                    className: 'btn btn-outline-secondary btn-sm shadow-none me-2',
                },
                {
                    extend: 'colvis', // Tombol filter kolom yang tadi
                    text: '<i class="ti ti-layout-columns me-1"></i> Kolom',
                    className: 'btn btn-outline-secondary btn-sm shadow-none',
                }
            ],
            columns: [{
                    data: null,
                    responsivePriority: 1, // Prioritas utama tampil
                    render: function(data) {
                        let avatar = data.avatar ? data.avatar : `https://ui-avatars.com/api/?name=${encodeURIComponent(data.name)}&background=0085db&color=fff`;
                        let loginInfo = '';
                        const safeEmail = !data.is_system_email && data.email ? data.email : '';
                        if (data.identifier_number) {
                            loginInfo += `<span class="badge bg-primary-subtle text-primary fw-semibold me-1" style="font-size: 11px;">Login: ${data.identifier_number}</span>`;
                        }
                        if (safeEmail) {
                            loginInfo += `<span class="fw-normal fs-2 text-muted">${safeEmail}</span>`;
                        } else if (!data.identifier_number) {
                            const rolesAttr = encodeURIComponent(JSON.stringify(Array.isArray(data.role) ? data.role : []));
                            loginInfo += `<span class="badge bg-warning-subtle text-warning-emphasis" style="font-size: 11px;">Akun Sistem (Belum ada Login)</span>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-set-credentials" style="font-size: 11px;"
                                    data-id="${data.hashid}" data-name="${data.name}" data-identifier="${data.identifier_number || ''}" data-email="${safeEmail}" data-roles="${rolesAttr}">
                                    <i class="ti ti-key me-1"></i>Set Login &amp; Password
                                </button>`;
                        }
                        return `
                        <div class="d-flex align-items-center">
                            <img src="${avatar}" class="rounded-circle me-3" width="35" height="35" />
                            <div>
                                <h6 class="fs-3 fw-semibold mb-1">${data.name}</h6>
                                <div class="d-flex flex-wrap align-items-center gap-1">${loginInfo}</div>
                            </div>
                        </div>`;
                    }
                },
                {
                    data: 'role',
                    responsivePriority: 3,
                    render: function(role) {
                        // 1. Pengaman jika data role kosong atau null
                        if (!role) {
                            return `<span class="badge bg-secondary-subtle text-secondary fw-semibold fs-2 text-uppercase">User</span>`;
                        }
                        
                        // 2. Pastikan berbentuk array
                        let rolesArray = Array.isArray(role) ? role : [role];
                        
                        // 3. Kumpulan variasi warna badge yang tersedia di tema Modernize Bapak (Selain danger)
                        let randomColors = ['primary', 'success', 'warning', 'info'];
                        
                        // 4. Lakukan looping untuk membuat badge
                        let badges = rolesArray.map(function(singleRole) {
                            let checkRole = singleRole.trim();
                            let color;
                
                            // Tetap kunci Super Admin dan Admin di warna merah (danger)
                            if (checkRole === 'Super Admin' || checkRole === 'Admin') {
                                color = 'danger';
                            } else {
                                // Trik cerdas: Ambil index warna berdasarkan total nilai karakter kode teks (Hashing Sederhana)
                                // Ini membuat warna role "Dosen" akan selalu sama (misal: Hijau), tapi berbeda dengan "Karyawan" (misal: Ungu)
                                let charCodeSum = 0;
                                for (let i = 0; i < checkRole.length; i++) {
                                    charCodeSum += checkRole.charCodeAt(i);
                                }
                                let colorIndex = charCodeSum % randomColors.length;
                                color = randomColors[colorIndex];
                            }
                
                            return `<span class="badge bg-${color}-subtle text-${color} fw-semibold fs-2 text-uppercase me-1 mb-1">${singleRole}</span>`;
                        });
                        
                        // 5. Gabungkan semua badge
                        return badges.join('');
                    }
                },
                {
                    data: 'is_online',
                    responsivePriority: 4,
                    render: function(isOnline) {
                        return isOnline ?
                            `<span class="badge bg-success-subtle text-success fw-semibold fs-2">Online</span>` :
                            `<span class="badge bg-light text-muted fw-semibold fs-2">Offline</span>`;
                    }
                },
                {
                    data: 'last_seen',
                    visible: true
                }, // Ini akan masuk ke child row di HP karena class 'none' di header
                {
                    data: null,
                    responsivePriority: 2, // Aksi harus selalu tampil
                    orderable: false,
                    render: function(data) {
                        return `
                        <div class="dropdown dropstart">
                            <a href="javascript:void(0)" class="text-muted" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="ti ti-dots-vertical fs-6"></i>
                            </a>
                            <ul class="dropdown-menu">
                                <li><button class="dropdown-item d-flex align-items-center gap-3 btn-manage-role" data-id="${data.hashid}" data-name="${data.name}"><i class="fs-4 ti ti-lock"></i> Role</button></li>
                                <li>
                                    <button class="dropdown-item d-flex align-items-center gap-3 btn-manage-permission" data-id="${data.hashid}" data-name="${data.name}">
                                        <i class="fs-4 ti ti-lock-access"></i> Izin Khusus
                                    </button>
                                </li>
                                <li>
                                    <button class="dropdown-item d-flex align-items-center gap-3 btn-show-logs" 
                                            data-id="${data.hashid}" 
                                            data-name="${data.name}">
                                        <i class="fs-4 ti ti-history"></i> Log Aktivitas
                                    </button>
                                </li>
                                <li>
                                    <button class="dropdown-item d-flex align-items-center gap-3 btn-set-credentials"
                                            data-id="${data.hashid}"
                                            data-name="${data.name}"
                                            data-identifier="${data.identifier_number || ''}"
                                            data-email="${!data.is_system_email && data.email ? data.email : ''}"
                                            data-roles="${encodeURIComponent(JSON.stringify(Array.isArray(data.role) ? data.role : []))}">
                                        <i class="fs-4 ti ti-user-cog text-primary"></i> Atur Login, Password &amp; Role
                                    </button>
                                </li>
                                <li><button class="dropdown-item d-flex align-items-center gap-3 btn-show-credential" data-id="${data.hashid}" data-name="${data.name}"><i class="fs-4 ti ti-eye"></i> Password</button></li>
                                <li><button class="dropdown-item d-flex align-items-center gap-3 btn-reset-password" data-id="${data.hashid}"><i class="fs-4 ti ti-key"></i> Reset</button></li><li><hr class="dropdown-divider"></li><li><button class="dropdown-item d-flex align-items-center gap-3 btn-toggle-user" data-id="${data.hashid}" data-name="${data.name}" data-active="${data.active}"><i class="fs-4 ti ti-user-off"></i> ${data.active ? 'Nonaktifkan' : 'Aktifkan'}</button></li><li><button class="dropdown-item d-flex align-items-center gap-3 text-danger btn-delete-user" data-id="${data.hashid}" data-name="${data.name}"><i class="fs-4 ti ti-trash"></i> Hapus User</button></li>
                            </ul>
                        </div>`;
                    }
                }
            ],
            language: {
                search: "",
                searchPlaceholder: "Cari...",
                lengthMenu: "_MENU_",
            }
        });

        $(document).on('click', '.btn-toggle-user', function() {
            const hashid = $(this).data('id'), name = $(this).data('name'), active = String($(this).data('active')) === 'true';
            Swal.fire({ title: active ? 'Nonaktifkan user?' : 'Aktifkan user?', text: name, icon: 'warning', showCancelButton: true, confirmButtonText: active ? 'Ya, nonaktifkan' : 'Ya, aktifkan', cancelButtonText: 'Batal' }).then(result => {
                if (!result.isConfirmed) return;
                $.post(`/admin/users/${hashid}/toggle-active`, { _token: '{{ csrf_token() }}' }).done(response => { table.ajax.reload(null, false); Swal.fire('Berhasil', response.message, 'success'); }).fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Status user gagal diubah.', 'error'));
            });
        });
        $(document).on('click', '.btn-delete-user', function() {
            const hashid = $(this).data('id'); const name = $(this).data('name');
            Swal.fire({ title: 'Hapus user?', text: `User ${name} akan dihapus permanen.`, icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#d33' }).then(result => {
                if (!result.isConfirmed) return;
                $.ajax({ url: `/admin/users/${hashid}`, method: 'POST', data: { _method: 'DELETE', _token: '{{ csrf_token() }}' } }).done(response => { table.ajax.reload(null, false); Swal.fire('Terhapus', response.message, 'success'); }).fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'User tidak dapat dihapus.', 'error'));
            });
        });
        $(document).on('click', '.btn-show-logs', function() {
            let hashid = $(this).data('id');
            let name = $(this).data('name');

            Swal.fire({
                title: `Log Aktivitas: ${name}`,
                html: `
            <div class="table-responsive text-start">
                <table id="table_user_logs" class="table table-bordered table-striped w-100" style="font-size: 12px;">
                    <thead>
                        <tr>
                            <th>Waktu</th> 
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>`,
                width: '800px',
                showConfirmButton: true,
                confirmButtonText: 'Tutup',
                didOpen: () => {
                    // Inisialisasi DataTable di dalam modal
                    // Di dalam bagian didOpen: () => { ... }
                    $('#table_user_logs').DataTable({
                        processing: true,
                        serverSide: false,
                        ajax: {
                            url: `/admin/users/${hashid}/logs`,
                            dataSrc: 'logs'
                        },
                        autoWidth: false, // Matikan autowidth agar pengaturan kita diprioritaskan
                        columns: [{
                                data: 'created_at',
                                width: '15%'
                            },
                            {
                                data: 'properties',
                                width: '40%', // Kolom detail
                                render: function(data) {
                                    return `<div style="white-space: normal; font-size: 11px; max-height: 100px; overflow-y: auto;">${data}</div>`;
                                }
                            }
                        ],
                        order: [
                            [0, 'desc']
                        ],
                        language: {
                            search: "Cari:",
                            lengthMenu: "_MENU_",
                            info: "_TOTAL_ log"
                        },
                        pageLength: 5,
                        lengthMenu: [5, 10, 20]
                    });
                }
            });
        });

        $(document).on('click', '.btn-manage-permission', function() {
            let hashid = $(this).data('id');
            let name = $(this).data('name');

            // Tampilkan loading sebentar
            Swal.fire({
                title: 'Memuat...',
                didOpen: () => Swal.showLoading()
            });

            $.get(`/admin/users/${hashid}/permissions`, function(res) {
                let permOptions = '';
                let uniquePerms = [];

                res.all_permissions.forEach(perm => {
                    if (!uniquePerms.includes(perm.name)) {
                        uniquePerms.push(perm.name);

                        // Cek apakah user punya izin ini secara langsung
                        let checked = res.user_permissions.includes(perm.name) ? 'checked' : '';

                        permOptions += `
                <div class="form-check text-start mb-2">
                    <input class="form-check-input perm-checkbox" type="checkbox" 
                           value="${perm.name}" id="perm_${perm.id}" ${checked}>
                    <label class="form-check-label d-flex justify-content-between align-items-center w-100" for="perm_${perm.id}">
                        <span>${perm.name}</span>
                    </label>
                </div>`;
                    }
                });

                Swal.fire({
                    title: 'Izin Khusus: ' + name,
                    html: `
                <p class="text-muted fs-2 mb-3 text-start">Izin ini diberikan langsung ke individu (melampaui Role).</p>
                <div class="p-3 border rounded bg-light-subtle" style="max-height: 300px; overflow-y: auto;">
                    ${permOptions.length > 0 ? permOptions : '<span class="text-muted">Tidak ada data izin.</span>'}
                </div>`,
                    showCancelButton: true,
                    confirmButtonText: 'Simpan Izin',
                    preConfirm: () => {
                        let selectedPerms = [];
                        $('.perm-checkbox:checked').each(function() {
                            selectedPerms.push($(this).val());
                        });
                        return selectedPerms;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post(`/admin/users/${hashid}/permissions`, {
                            _token: "{{ csrf_token() }}",
                            permissions: result.value
                        }).done(() => {
                            Swal.fire('Berhasil', 'Izin khusus ' + name + ' diperbarui', 'success');
                        }).fail((xhr) => {
                            Swal.fire('Gagal', xhr.responseJSON.message || 'Gagal update izin', 'error');
                        });
                    }
                });
            });
        });

        // Event: Kelola Role
        $(document).on('click', '.btn-manage-role', function() {
            let hashid = $(this).data('id');
            let name = $(this).data('name');

            $.get(`/admin/users/${hashid}/roles`, function(res) {
                let roleOptions = '';
                let uniqueRoles = [];

                res.all_roles.forEach(role => {
                    // FILTER: Jika nama role belum pernah dimasukkan ke uniqueRoles
                    if (!uniqueRoles.includes(role.name)) {
                        uniqueRoles.push(role.name); // Tandai nama role sebagai sudah ada

                        let checked = res.user_roles.includes(role.name) ? 'checked' : '';

                        roleOptions += `
                        <div class="form-check text-start mb-2">
                            <input class="form-check-input role-checkbox" type="checkbox" 
                                value="${role.name}" 
                                id="role_${role.id}" 
                                ${checked}>
                            <label class="form-check-label d-flex justify-content-between align-items-center w-100" for="role_${role.id}">
                                <span>${role.name}</span>
                                </label>
                        </div>`;
                    }
                });

                Swal.fire({
                    title: 'Kelola Role: ' + name,
                    html: `<div class="p-3 border rounded bg-light-subtle" style="max-height: 300px; overflow-y: auto;">${roleOptions}</div>`,
                    showCancelButton: true,
                    confirmButtonText: 'Simpan Perubahan',
                    cancelButtonText: 'Batal',
                    preConfirm: () => {
                        let selectedRoles = [];
                        $('.role-checkbox:checked').each(function() {
                            selectedRoles.push($(this).val());
                        });
                        return selectedRoles;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post(`/admin/users/${hashid}/roles`, {
                                _token: "{{ csrf_token() }}",
                                roles: result.value
                            })
                            .done(() => {
                                Swal.fire({
                                    title: 'Berhasil!',
                                    text: 'Akses role ' + name + ' telah diperbarui.',
                                    icon: 'success',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                                // Reload tabel otomatis agar kolom Role terupdate
                                $('#user_table_advanced').DataTable().ajax.reload(null, false);
                            })
                            .fail((xhr) => {
                                Swal.fire('Gagal', xhr.responseJSON.message || 'Terjadi kesalahan sistem', 'error');
                            });
                    }
                });
            });
        });

        // Event: Lihat Password
        $(document).on('click', '.btn-show-credential', function() {
            let hashid = $(this).data('id');
            let name = $(this).data('name');

            Swal.fire({
                title: 'Memuat...',
                didOpen: () => Swal.showLoading()
            });

            $.get(`/admin/users/${hashid}/credential`, function(res) {
                Swal.fire({
                    title: 'Kredensial',
                    html: `
                        <div class="text-start">
                            <p class="mb-1">User: <b>${name}</b></p>
                            <div class="input-group">
                                <input type="text" class="form-control" value="${res.plain_password}" id="copyPwd" readonly>
                                <button class="btn btn-outline-primary" type="button" onclick="copyToClipboard(this)">Salin</button>
                            </div>
                        </div>`,
                    showConfirmButton: false
                });
            });
        });

        // Event: Reset Password
        $(document).on('click', '.btn-reset-password', function() {
            let hashid = $(this).data('id');
            Swal.fire({
                title: 'Reset Password?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Reset!',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.post(`/admin/users/${hashid}/reset-password`, {
                            _token: "{{ csrf_token() }}"
                        })
                        .fail(xhr => Swal.showValidationMessage('Gagal: ' + xhr.responseJSON.message));
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Password Baru',
                        html: `<code class="fs-7 fw-bold">${result.value.new_password}</code>`,
                        icon: 'success'
                    });
                }
            });
        });

        let loginFilterMode = 'all';
        $.fn.dataTable.ext.search.push(function (settings, searchData, index, rowData) {
            if (settings.nTable.id !== 'user_table_advanced' || !rowData) return true;
            const hasLogin = Boolean(rowData.identifier_number) || !Boolean(rowData.is_system_email);
            if (loginFilterMode === 'has_login') return hasLogin;
            if (loginFilterMode === 'system_no_login') return !hasLogin;
            return true;
        });

        $('#userLoginFilterGroup').on('click', 'button', function () {
            const btn = $(this);
            loginFilterMode = btn.data('filter');
            $('#userLoginFilterGroup button').each(function () {
                const b = $(this);
                const isSystem = b.data('filter') === 'system_no_login';
                b.removeClass('btn-primary btn-warning active').addClass(isSystem ? 'btn-outline-warning' : 'btn-outline-primary');
            });
            const isSystem = loginFilterMode === 'system_no_login';
            btn.removeClass('btn-outline-primary btn-outline-warning').addClass((isSystem ? 'btn-warning' : 'btn-primary') + ' active');
            table.draw();
        });

        table.on('xhr.dt', function (e, settings, json) {
            const rows = (json && Array.isArray(json.data)) ? json.data : [];
            const total = rows.length;
            const online = rows.filter(r => Boolean(r.is_online)).length;
            const active = rows.filter(r => Boolean(r.active)).length;
            const dosenAdmin = rows.filter(r => {
                const roles = Array.isArray(r.role) ? r.role : (r.role ? [r.role] : []);
                return roles.some(role => /admin|kaprodi|kps|dosen|koordinator|guru besar/i.test(String(role)));
            }).length;
            const systemNoLogin = rows.filter(r => !Boolean(r.identifier_number) && Boolean(r.is_system_email)).length;

            $('#widgetTotalUsers').text(total);
            $('#widgetOnlineUsers').text(online);
            $('#widgetActiveUsers').text(active);
            $('#widgetDosenAdminUsers').text(dosenAdmin);
            $('#badgeSystemNoLogin').text(systemNoLogin);
        });

        $('#btn-reload-table').on('click', function() {
            table.ajax.reload(null, false);
        });

        // Modal Set Login, Password & Role
        $(document).on('click', '.btn-set-credentials', function () {
            const btn = $(this);
            $('#scHashid').val(btn.data('id'));
            $('#scUserName').text(btn.data('name'));
            $('#scIdentifier').val(btn.data('identifier') || '');
            $('#scEmail').val(btn.data('email') || '');
            $('#scPassword').val('');
            let currentRoles = [];
            try {
                currentRoles = JSON.parse(decodeURIComponent(btn.attr('data-roles') || '%5B%5D'));
            } catch (err) {
                currentRoles = [];
            }
            $('.sc-role-checkbox').each(function () {
                $(this).prop('checked', currentRoles.includes($(this).val()));
            });
            new bootstrap.Modal(document.getElementById('setCredentialsModal')).show();
        });

        $('#btnGenRandomPwd').on('click', function () {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
            let pwd = '';
            for (let i = 0; i < 10; i++) pwd += chars[Math.floor(Math.random() * chars.length)];
            $('#scPassword').val(pwd).attr('type', 'text');
        });

        $('#setCredentialsForm').on('submit', function (e) {
            e.preventDefault();
            const hashid = $('#scHashid').val();
            const submitBtn = $('#scSubmitBtn');
            submitBtn.prop('disabled', true).text('Menyimpan...');
            const selectedRoles = $('.sc-role-checkbox:checked').map(function () { return $(this).val(); }).get();

            $.ajax({
                url: `/admin/users/${hashid}/credentials`,
                method: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    identifier_number: $('#scIdentifier').val(),
                    email: $('#scEmail').val(),
                    password: $('#scPassword').val(),
                    roles: selectedRoles,
                },
                success: function (res) {
                    bootstrap.Modal.getInstance(document.getElementById('setCredentialsModal'))?.hide();
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1800, showConfirmButton: false });
                },
                error: function (xhr) {
                    let msg = xhr.responseJSON?.message || 'Gagal memperbarui kredensial.';
                    if (xhr.responseJSON?.errors) {
                        msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    }
                    Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
                },
                complete: function () {
                    submitBtn.prop('disabled', false).text('Simpan Kredensial');
                }
            });
        });
    });
</script>

{{-- Modal Atur Login & Password --}}
<div class="modal fade" id="setCredentialsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="setCredentialsForm" class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold"><i class="ti ti-user-cog me-2 text-primary"></i>Atur Login &amp; Password</h5>
                    <div class="small text-muted" id="scUserName">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3">
                <input type="hidden" id="scHashid">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username / NIM / NIDN</label>
                    <input type="text" id="scIdentifier" class="form-control" placeholder="Contoh: 2023520088 atau 0712345678">
                    <div class="form-text">Dapat digunakan langsung untuk login di halaman masuk.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email (Opsional)</label>
                    <input type="email" id="scEmail" class="form-control" placeholder="nama@unitri.ac.id">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Baru (Opsional)</label>
                    <div class="input-group">
                        <input type="password" id="scPassword" class="form-control" placeholder="Minimal 6 karakter (kosongkan jika tidak diubah)">
                        <button type="button" id="btnGenRandomPwd" class="btn btn-outline-secondary btn-sm">Buat Acak</button>
                    </div>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-semibold">Tetapkan Role</label>
                    @php
                        $allModalRoles = \Spatie\Permission\Models\Role::query()->orderBy('name')->pluck('name');
                    @endphp
                    <div class="border rounded-3 p-2 bg-light" style="max-height: 150px; overflow-y: auto;">
                        <div class="row g-1">
                            @foreach($allModalRoles as $roleName)
                                <div class="col-6">
                                    <div class="form-check">
                                        <input class="form-check-input sc-role-checkbox" type="checkbox" value="{{ $roleName }}" id="scRole_{{ md5($roleName) }}">
                                        <label class="form-check-label small" for="scRole_{{ md5($roleName) }}">{{ $roleName }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="scSubmitBtn" class="btn btn-primary btn-sm">Simpan Kredensial</button>
            </div>
        </form>
    </div>
</div>
@endpush
@endsection