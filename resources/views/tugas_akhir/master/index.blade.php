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
@endsection
