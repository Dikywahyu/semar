@extends('layouts.app')

@section('title', 'Rekap Kuota & Beban Dosen')

@include('tugas_akhir.partials.select2_datatable_scripts')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0">Rekap Kuota & Beban Dosen</h3>
                <span class="badge bg-dark text-white rounded-pill" style="color: #ffffff !important;">Panel Dosen & Admin</span>
            </div>
            <div class="text-muted">Semester Aktif: <strong>{{ $ctx['semester']?->nama ?? 'Belum ditetapkan' }}</strong></div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('ta.quota.export.excel') }}" class="btn btn-sm btn-success">
                <i class="ti ti-file-spreadsheet me-1"></i> Export Excel
            </a>
            <a href="{{ route('ta.quota.export.pdf') }}" target="_blank" class="btn btn-sm btn-danger">
                <i class="ti ti-file-type-pdf me-1"></i> Export PDF
            </a>
        </div>
    </div>

    @include('tugas_akhir.partials.alerts')

    @include('tugas_akhir.partials.stat_widgets', ['widgets' => [
        ['label' => 'Dosen Aktif', 'value' => $stats['total_dosen'], 'sublabel' => 'Terdaftar di Master Dosen', 'icon' => 'ti ti-users', 'gradient' => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)'],
        ['label' => 'Total Bimbingan P1', 'value' => $stats['total_p1'], 'sublabel' => 'Sempro Semester Aktif', 'icon' => 'ti ti-user-check', 'gradient' => 'linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%)'],
        ['label' => 'Kuota P1 Penuh', 'value' => $stats['kuota_penuh'], 'sublabel' => 'Dosen Mencapai Batas', 'icon' => 'ti ti-alert-triangle', 'gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'],
        ['label' => 'Total Pengujian', 'value' => $stats['total_pengujian'], 'sublabel' => 'Sempro & Sidang TA', 'icon' => 'ti ti-clipboard-check', 'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)'],
    ]])

    @if(auth()->user()->hasRole('Super Admin'))
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="ti ti-adjustments me-1 text-warning"></i> Override Kuota P1 Dosen (Khusus Super Admin)</h6>
                <form method="POST" action="{{ route('ta.quota.override') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Pilih Dosen</label>
                        <select name="dosen_id" class="form-select form-select-sm ta-select2" required>
                            <option value="">Pilih Dosen...</option>
                            @foreach($allLecturers as $d)
                                <option value="{{ $d->id_dosen }}">{{ $d->nama_dosen }} ({{ $d->nidn ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Batas Kuota P1</label>
                        <input type="number" name="max_p1_quota" class="form-control form-control-sm" min="1" max="50" value="12" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Catatan (Opsional)</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Alasan override kuota...">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-warning w-100 fw-semibold">Simpan Kuota</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-transparent border-0 pt-4 px-4">
            <h5 class="fw-bold mb-0">Tabel Kuota Pembimbing & Beban Penguji Dosen</h5>
        </div>
        <div class="card-body px-4 pb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle ta-datatable">
                    <thead>
                        <tr>
                            <th>NIDN</th>
                            <th>Nama Dosen</th>
                            <th>Kuota P1 Sempro</th>
                            <th>P2 Sempro</th>
                            <th>Penguji Sempro</th>
                            <th>Bimbingan Semhas</th>
                            <th>Bimbingan Sidang TA</th>
                            <th>Penguji Sidang TA</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lecturerLoads as $row)
                            @php $isFull = $row['p1_sempro'] >= $row['max_p1_quota']; @endphp
                            <tr>
                                <td class="small text-muted">{{ $row['dosen']->nidn ?? '-' }}</td>
                                <td class="fw-semibold">{{ $row['dosen']->nama_dosen }}</td>
                                <td>
                                    <span class="badge {{ $isFull ? 'bg-danger' : 'bg-primary-subtle text-primary' }}">
                                        {{ $row['p1_sempro'] }} / {{ $row['max_p1_quota'] }}
                                    </span>
                                </td>
                                <td>{{ $row['p2_sempro'] }}</td>
                                <td>{{ $row['penguji_sempro'] }}</td>
                                <td>{{ $row['bimbingan_semhas'] }}</td>
                                <td>{{ $row['bimbingan_sidang'] }}</td>
                                <td>{{ $row['penguji_sidang'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
