@props([
    'steps' => [],
    'title' => 'Roadmap & Distribusi Mahasiswa',
    'subtitle' => 'Jumlah mahasiswa yang sedang berada pada masing-masing tahapan proses',
    'totalStudents' => 0,
    'statusFilter' => null,
])

@php
    $stepPalettes = [
        ['grad' => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)', 'glow' => 'rgba(79,70,229,0.28)', 'text' => '#4338ca', 'bg' => '#eef2ff'],
        ['grad' => 'linear-gradient(135deg, #0284c7 0%, #38bdf8 100%)', 'glow' => 'rgba(2,132,199,0.28)', 'text' => '#0369a1', 'bg' => '#e0f2fe'],
        ['grad' => 'linear-gradient(135deg, #7c3aed 0%, #a855f7 100%)', 'glow' => 'rgba(124,58,237,0.28)', 'text' => '#6d28d9', 'bg' => '#f3e8ff'],
        ['grad' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)', 'glow' => 'rgba(217,119,6,0.28)', 'text' => '#b45309', 'bg' => '#fef3c7'],
        ['grad' => 'linear-gradient(135deg, #0891b2 0%, #06b6d4 100%)', 'glow' => 'rgba(8,145,178,0.28)', 'text' => '#0e7490', 'bg' => '#cffafe'],
        ['grad' => 'linear-gradient(135deg, #db2777 0%, #f43f5e 100%)', 'glow' => 'rgba(219,39,119,0.28)', 'text' => '#be185d', 'bg' => '#fce7f3'],
    ];
    $finalPalette = ['grad' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)', 'glow' => 'rgba(16,185,129,0.32)', 'text' => '#047857', 'bg' => '#d1fae5'];
    $completedCount = !empty($steps) ? (int) ($steps[count($steps) - 1]['count'] ?? 0) : 0;
    $completionRate = $totalStudents > 0 ? (int) round(($completedCount / $totalStudents) * 100) : 0;
@endphp

<style>
    @keyframes taRoadmapFloat {
        0%, 100% { transform: translateY(0px) scale(1); }
        50% { transform: translateY(-6px) scale(1.03); }
    }
    @keyframes taRoadmapPulse {
        0%, 100% { box-shadow: 0 0 0 0 var(--step-glow, rgba(79,70,229,0.35)), 0 6px 14px var(--step-glow, rgba(79,70,229,0.25)); }
        50% { box-shadow: 0 0 0 7px rgba(255,255,255,0), 0 8px 18px var(--step-glow, rgba(79,70,229,0.35)); }
    }
    @keyframes taRoadmapFlow {
        0% { background-position: 0% 50%; }
        100% { background-position: 200% 50%; }
    }
    .ta-roadmap-card {
        border: 0;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
    }
    .ta-roadmap-orb {
        animation: taRoadmapFloat 6s ease-in-out infinite;
    }
    .ta-roadmap-step {
        transition: transform .22s cubic-bezier(.22,1,.36,1);
    }
    .ta-roadmap-step:hover {
        transform: translateY(-4px);
    }
    .ta-roadmap-circle-active {
        animation: taRoadmapPulse 2.4s ease-in-out infinite;
    }
    .ta-roadmap-line-active {
        background-size: 200% 100%;
        animation: taRoadmapFlow 3s linear infinite;
    }
</style>

<div class="card ta-roadmap-card rounded-4 overflow-hidden mb-4">
    {{-- Header Berwarna, Berornamen & Beranimasi --}}
    <div class="position-relative text-white px-4 py-3 overflow-hidden"
         style="background: linear-gradient(125deg, #1e1b4b 0%, #4338ca 42%, #0284c7 80%, #0d9488 100%);">
        {{-- Ornamen SVG Geometris & Wave --}}
        <svg class="position-absolute end-0 top-0 h-100 ta-roadmap-orb" width="320" viewBox="0 0 320 130" fill="none" style="pointer-events:none; opacity: .28;">
            <circle cx="265" cy="22" r="72" fill="white" fill-opacity="0.22"/>
            <circle cx="210" cy="105" r="46" fill="white" fill-opacity="0.16"/>
            <circle cx="145" cy="24" r="22" fill="white" fill-opacity="0.15"/>
            <path d="M0 110 C 80 70, 160 130, 320 75 L 320 130 L 0 130 Z" fill="white" fill-opacity="0.12"/>
        </svg>
        <i class="ti ti-route position-absolute opacity-25" style="font-size: 4.5rem; right: 20px; bottom: -10px; pointer-events:none;"></i>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 position-relative">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 30px; height: 30px; background: rgba(255,255,255,0.18);">
                        <i class="ti ti-sparkles text-warning"></i>
                    </span>
                    <h6 class="fw-bold mb-0 text-white">{{ $title }}</h6>
                </div>
                <div class="small text-white-50 mt-1" style="color: rgba(255,255,255,0.85) !important;">{{ $subtitle }}</div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge text-white rounded-pill px-3 py-2" style="background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3); color: #ffffff !important;">
                    <i class="ti ti-circle-check me-1 text-warning"></i>Selesai: {{ $completedCount }} ({{ $completionRate }}%)
                </span>
                <span class="badge bg-white text-primary fw-bold rounded-pill px-3 py-2 shadow-sm">
                    <i class="ti ti-users me-1"></i>Total: {{ $totalStudents }} Mahasiswa
                </span>
            </div>
        </div>

        <div class="progress mt-3" style="height: 6px; border-radius: 999px; background: rgba(255,255,255,0.22);">
            <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $completionRate }}%; border-radius: 999px; transition: width .6s ease;"></div>
        </div>
    </div>

    {{-- Body Horizontal Stepper Berwarna --}}
    <div class="card-body py-4 px-3 px-md-4 position-relative" style="background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);">
        <div class="overflow-auto pb-2">
            <div class="d-flex align-items-start justify-content-between position-relative" style="min-width: 780px;">
                @foreach($steps as $idx => $step)
                    @php
                        $count = (int) ($step['count'] ?? 0);
                        $isLast = $loop->last;
                        $hasStudents = $count > 0;
                        $palette = $isLast ? $finalPalette : $stepPalettes[$idx % count($stepPalettes)];
                        $circleStyle = $hasStudents
                            ? "background: {$palette['grad']}; color: #fff; --step-glow: {$palette['glow']};"
                            : 'background: #f1f5f9; color: #94a3b8; border: 2px dashed #cbd5e1;';
                        $nextPalette = ($idx + 1 === count($steps) - 1) ? $finalPalette : $stepPalettes[($idx + 1) % count($stepPalettes)];
                        $lineStyle = $hasStudents
                            ? "background: linear-gradient(90deg, {$palette['text']}, {$nextPalette['text']}, {$palette['text']});"
                            : 'background: #e2e8f0;';
                        $stepVal = 'step:' . $idx;
                        $isFiltered = ($statusFilter ?? '') === $stepVal;
                        $stepUrl = $isFiltered
                            ? request()->fullUrlWithQuery(['status' => null])
                            : request()->fullUrlWithQuery(['status' => $stepVal]);
                    @endphp
                    <a href="{{ $stepUrl }}"
                       title="{{ $isFiltered ? 'Klik untuk tampilkan semua tahap' : 'Filter mahasiswa di tahap ' . $step['title'] }}"
                       class="flex-fill text-center position-relative px-2 ta-roadmap-step text-decoration-none {{ $isFiltered ? 'rounded-3 py-1' : '' }}"
                       style="{{ $isFiltered ? 'background: ' . $palette['bg'] . '; outline: 2px solid ' . $palette['text'] . ';' : '' }}">
                        @if(!$loop->last)
                            <div class="position-absolute top-0 start-50 w-100 {{ $hasStudents ? 'ta-roadmap-line-active' : '' }}"
                                 style="height: 4px; margin-top: 22px; z-index: 0; border-radius: 4px; {{ $lineStyle }}"></div>
                        @endif

                        <div class="position-relative d-inline-flex align-items-center justify-content-center rounded-circle fw-bold {{ $hasStudents ? 'ta-roadmap-circle-active' : '' }}"
                             style="width: 48px; height: 48px; z-index: 1; font-size: 15px; {{ $circleStyle }}">
                            @if($isLast && $hasStudents)
                                <i class="ti ti-trophy fs-5"></i>
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </div>

                        <div class="mt-2 fw-bold small" style="color: {{ $hasStudents ? $palette['text'] : '#64748b' }};">
                            {{ $step['title'] }}
                        </div>
                        <div class="text-muted" style="font-size: 11px;">{{ $step['subtitle'] ?? '' }}</div>

                        <div class="mt-2">
                            @if($hasStudents)
                                <span class="badge rounded-pill fw-semibold px-2 py-1 shadow-sm"
                                      style="font-size: 11px; background: {{ $palette['bg'] }}; color: {{ $palette['text'] }}; border: 1px solid {{ $palette['glow'] }};">
                                    {{ $count }} Mahasiswa
                                </span>
                            @else
                                <span class="badge rounded-pill bg-light text-muted border px-2 py-1" style="font-size: 11px;">
                                    0 Mahasiswa
                                </span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
