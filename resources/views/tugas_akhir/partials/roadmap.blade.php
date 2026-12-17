@props(['steps' => []])

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body py-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0 text-uppercase text-muted" style="letter-spacing: .04em;">
                <i class="ti ti-route me-1 text-primary"></i> Roadmap Progres
            </h6>
            <div class="d-flex gap-3 small">
                <span><span class="badge rounded-pill bg-success">&nbsp;</span> Selesai</span>
                <span><span class="badge rounded-pill bg-primary">&nbsp;</span> Sedang Berjalan</span>
                <span><span class="badge rounded-pill bg-secondary-subtle text-secondary">&nbsp;</span> Belum Dimulai</span>
            </div>
        </div>
        <div class="ta-roadmap-wrapper overflow-auto pb-2">
            <div class="d-flex align-items-start justify-content-between position-relative" style="min-width: 720px;">
                @foreach($steps as $idx => $step)
                    @php
                        $isDone = $step['status'] === 'done';
                        $isActive = $step['status'] === 'active';
                    @endphp
                    <div class="flex-fill text-center position-relative px-2">
                        @if(!$loop->last)
                            <div class="position-absolute top-0 start-50 w-100"
                                 style="height: 3px; margin-top: 18px; z-index: 0; background: {{ $isDone ? '#198754' : '#dee2e6' }};"></div>
                        @endif
                        <div class="position-relative d-inline-flex align-items-center justify-content-center rounded-circle fw-bold shadow-sm
                            {{ $isDone ? 'bg-success text-white' : ($isActive ? 'bg-primary text-white ring-active' : 'bg-light text-secondary border') }}"
                             style="width: 38px; height: 38px; z-index: 1;">
                            @if($isDone)
                                <i class="ti ti-check fs-5"></i>
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </div>
                        <div class="mt-2 fw-semibold small {{ $isDone ? 'text-success' : ($isActive ? 'text-primary' : 'text-muted') }}">
                            {{ $step['title'] }}
                        </div>
                        <div class="text-muted" style="font-size: 11px;">{{ $step['subtitle'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
