@extends('layouts.app')

@section('title', 'Master Bidang Keahlian (Kompre)')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Master Bidang Keahlian (Kompre)</h3>
                <span class="badge bg-dark text-white rounded-pill" style="color: #ffffff !important;">Panel Dosen &amp; Admin</span>
            </div>
            <div class="text-muted small">Kelola daftar kelompok bidang keahlian yang tampil di pengajuan Sempro &amp; ujian komprehensif.</div>
        </div>
    </div>

    @include('tugas_akhir.partials.alerts')

    @include('tugas_akhir.partials.stat_widgets', ['widgets' => [
        ['label' => 'Total Bidang', 'value' => $stats['total'], 'sublabel' => 'Terdaftar di Master', 'icon' => 'ti ti-tags', 'gradient' => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)'],
        ['label' => 'Bidang Aktif', 'value' => $stats['aktif'], 'sublabel' => 'Tampil di Pilihan Sempro', 'icon' => 'ti ti-check', 'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)'],
        ['label' => 'Nonaktif', 'value' => $stats['nonaktif'], 'sublabel' => 'Disembunyikan Sementara', 'icon' => 'ti ti-eye-off', 'gradient' => 'linear-gradient(135deg, #64748b 0%, #94a3b8 100%)'],
    ]])

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="fw-bold mb-0"><i class="ti ti-tags me-2 text-primary"></i>Daftar Kelompok Bidang Keahlian</h5>
        </div>
        <div class="card-body px-4 pb-4">
            <form method="POST" action="{{ route('ta.master.bidang.store') }}" class="row g-2 mb-4">
                @csrf
                <div class="col-md-2">
                    <input type="text" name="kode" class="form-control form-control-sm" placeholder="Kode (STR)">
                </div>
                <div class="col-md-6">
                    <input type="text" name="nama_bidang" class="form-control form-control-sm" placeholder="Nama Bidang Keahlian (mis. Struktur, Keairan, Geoteknik...)" required>
                </div>
                <div class="col-md-2 d-flex align-items-center">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="aktif" value="1" id="bidangAktifNew" checked>
                        <label class="form-check-label small" for="bidangAktifNew">Aktif</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Tambah Bidang</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Bidang Keahlian</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bidangs as $idx => $b)
                            <tr>
                                <td class="small text-muted">{{ $idx + 1 }}</td>
                                <td class="small text-muted">{{ $b->kode ?: '-' }}</td>
                                <td class="fw-semibold">{{ $b->nama_bidang }}</td>
                                <td>
                                    <span class="badge {{ $b->aktif ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                        {{ $b->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editBidangModal{{ $b->id }}">Edit</button>
                                        <form method="POST" action="{{ route('ta.master.bidang.destroy', $b) }}" onsubmit="return confirm('Hapus bidang keahlian {{ $b->nama_bidang }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="editBidangModal{{ $b->id }}" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <form method="POST" action="{{ route('ta.master.bidang.update', $b) }}" class="modal-content">
                                        @csrf @method('PUT')
                                        <div class="modal-header">
                                            <h6 class="modal-title fw-bold">Edit Bidang Keahlian</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body row g-3">
                                            <div class="col-4">
                                                <label class="form-label small">Kode</label>
                                                <input type="text" name="kode" class="form-control" value="{{ $b->kode }}">
                                            </div>
                                            <div class="col-8">
                                                <label class="form-label small">Nama Bidang Keahlian</label>
                                                <input type="text" name="nama_bidang" class="form-control" value="{{ $b->nama_bidang }}" required>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input" name="aktif" value="1" id="bidangAktif{{ $b->id }}" @checked($b->aktif)>
                                                    <label class="form-check-label" for="bidangAktif{{ $b->id }}">Aktif (Tampil di Pilihan Mahasiswa)</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted small py-4">Belum ada bidang keahlian terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
