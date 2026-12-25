@props(['steps' => [], 'title' => 'Progres Tugas Akhir', 'subtitle' => 'Klik langkah pada alur di bawah untuk fokus pada tahap yang sedang dikerjakan', 'wizardId' => 'taWizard'])

@php
    $totalSteps = count($steps);
    $doneCount = collect($steps)->where('status', 'done')->count();
    $percent = $totalSteps > 0 ? (int) round(($doneCount / $totalSteps) * 100) : 0;
@endphp

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    {{-- Header Wizard Berwarna & Berornamen --}}
    <div class="position-relative text-white px-4 py-3"
         style="background: linear-gradient(135deg, #312e81 0%, #4f46e5 50%, #0ea5e9 100%);">
        <svg class="position-absolute end-0 top-0 opacity-25" width="220" height="120" viewBox="0 0 220 120" fill="none" style="pointer-events:none;">
            <circle cx="185" cy="18" r="65" fill="white" fill-opacity="0.22"/>
            <circle cx="145" cy="95" r="38" fill="white" fill-opacity="0.14"/>
        </svg>
        <i class="ti ti-route position-absolute opacity-25" style="font-size: 4rem; right: 18px; bottom: -6px; pointer-events:none;"></i>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 position-relative">
            <div>
                <h6 class="fw-bold mb-0 text-white"><i class="ti ti-sparkles me-1"></i> {{ $title }}</h6>
                <div class="small opacity-75">{{ $subtitle }}</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-white text-primary fw-bold rounded-pill px-3 py-2 shadow-sm">
                    {{ $doneCount }} / {{ $totalSteps }} Selesai ({{ $percent }}%)
                </span>
            </div>
        </div>
        <div class="progress mt-2 bg-white bg-opacity-25" style="height: 6px; border-radius: 999px;">
            <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $percent }}%; border-radius: 999px;"></div>
        </div>
    </div>

    {{-- Body Form Wizard Horizontal --}}
    <div class="card-body py-4 px-3 px-md-4 bg-white">
        <div class="overflow-auto pb-2">
            <div class="d-flex align-items-start justify-content-between position-relative" style="min-width: 760px;">
                @foreach($steps as $idx => $step)
                    @php
                        $isDone = ($step['status'] ?? '') === 'done';
                        $isActive = ($step['status'] ?? '') === 'active';
                        $circleStyle = $isDone
                            ? 'background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: #fff; box-shadow: 0 4px 12px rgba(16,185,129,.35);'
                            : ($isActive
                                ? 'background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #fff; box-shadow: 0 0 0 5px rgba(79,70,229,.18), 0 4px 12px rgba(37,99,235,.35);'
                                : 'background: #f1f5f9; color: #64748b; border: 2px solid #cbd5e1;');
                        $lineColor = $isDone ? 'linear-gradient(90deg, #10b981, #3b82f6)' : '#e2e8f0';
                    @endphp
                    <div class="flex-fill text-center position-relative px-2 wizard-step-trigger"
                         data-wizard-id="{{ $wizardId }}"
                         data-step-index="{{ $idx }}"
                         role="button"
                         style="cursor: pointer;">
                        @if(!$loop->last)
                            <div class="position-absolute top-0 start-50 w-100"
                                 style="height: 4px; margin-top: 20px; z-index: 0; background: {{ $lineColor }}; border-radius: 4px;"></div>
                        @endif
                        <div class="position-relative d-inline-flex align-items-center justify-content-center rounded-circle fw-bold"
                             style="width: 44px; height: 44px; z-index: 1; font-size: 15px; {{ $circleStyle }}">
                            @if($isDone)
                                <i class="ti ti-check fs-5"></i>
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </div>
                        <div class="mt-2 fw-bold small {{ $isDone ? 'text-success' : ($isActive ? 'text-primary' : 'text-secondary') }}">
                            {{ $step['title'] }}
                        </div>
                        <div class="text-muted" style="font-size: 11px;">{{ $step['subtitle'] ?? '' }}</div>
                        <div class="mt-1">
                            @if($isDone)
                                <span class="badge rounded-pill bg-success-subtle text-success" style="font-size: 10px;">Selesai</span>
                            @elseif($isActive)
                                <span class="badge rounded-pill bg-primary-subtle text-primary" style="font-size: 10px;">Aktif</span>
                            @else
                                <span class="badge rounded-pill bg-light text-muted border" style="font-size: 10px;">Menunggu</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
