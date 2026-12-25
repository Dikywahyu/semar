<div class="card border-0 shadow-sm rounded-4 sticky-lg-top" style="top: 84px;">
    <div class="card-header border-0 pt-4 px-4 pb-2 bg-transparent d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-0">
                <i class="ti ti-bell-ringing me-2 text-warning"></i>Pengingat Jadwal &amp; Ruangan
            </h5>
            <div class="text-muted small">Jadwal ujian {{ $stageTitle ?? 'TA' }} yang melibatkan Anda</div>
        </div>
        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">
            {{ $dosenReminders->count() }} Jadwal
        </span>
    </div>
    <div class="card-body px-4 pb-4" style="max-height: 540px; overflow-y: auto;">
        @forelse($dosenReminders as $rem)
            <div class="p-3 rounded-3 mb-2 border {{ $rem['is_today'] ? 'border-danger bg-danger-subtle' : ($rem['is_past'] ? 'border-light bg-light opacity-75' : 'border-primary-subtle bg-primary-subtle bg-opacity-10') }}">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                    <span class="fw-bold small text-dark">
                        <i class="ti ti-calendar-event me-1"></i>{{ $rem['tanggal'] }}
                    </span>
                    @if($rem['is_today'])
                        <span class="badge bg-danger text-white">Hari Ini</span>
                    @elseif($rem['days_diff'] === 1)
                        <span class="badge bg-warning text-dark">Besok (H-1)</span>
                    @elseif($rem['days_diff'] > 1)
                        <span class="badge bg-primary text-white">H-{{ $rem['days_diff'] }}</span>
                    @else
                        <span class="badge bg-secondary text-white">Selesai Jadwal</span>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2 small mb-2">
                    <span class="badge bg-white text-dark border">
                        <i class="ti ti-clock me-1 text-primary"></i>{{ $rem['sesi'] }}
                    </span>
                    <span class="badge bg-white text-dark border">
                        <i class="ti ti-door me-1 text-success"></i>{{ $rem['ruangan'] }}
                    </span>
                </div>
                <div class="fw-semibold text-dark small">{{ $rem['mahasiswa'] }}</div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="text-muted" style="font-size: 11px;">NIM: {{ $rem['nim'] }}</span>
                    <span class="badge bg-dark text-white" style="font-size: 10px;">{{ $rem['peran'] }}</span>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-4">
                <i class="ti ti-calendar-off fs-1 d-block mb-2 opacity-50"></i>
                <div class="small">Belum ada jadwal ujian {{ $stageTitle ?? '' }} yang terjadwal untuk Anda.</div>
            </div>
        @endforelse
    </div>
</div>
