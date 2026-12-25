@props(['number' => 1, 'step' => ['title' => '', 'subtitle' => '', 'status' => 'pending']])

@php
    $status = $step['status'] ?? 'pending';
    $isDone = $status === 'done';
    $isActive = $status === 'active';
@endphp

<div class="d-flex align-items-center justify-content-between gap-2 mb-2 px-1">
    <div class="d-flex align-items-center gap-2">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold shadow-sm
            {{ $isDone ? 'bg-success text-white' : ($isActive ? 'bg-primary text-white' : 'bg-light text-secondary border') }}"
              style="width: 30px; height: 30px; font-size: 13px;">
            @if($isDone)
                <i class="ti ti-check"></i>
            @else
                {{ $number }}
            @endif
        </span>
        <div>
            <span class="fw-bold small {{ $isDone ? 'text-success' : ($isActive ? 'text-primary' : 'text-dark') }}">
                Langkah {{ $number }}: {{ $step['title'] }}
            </span>
            @if(!empty($step['subtitle']))
                <span class="text-muted small d-none d-sm-inline"> — {{ $step['subtitle'] }}</span>
            @endif
        </div>
    </div>
    <span class="badge rounded-pill {{ $isDone ? 'bg-success-subtle text-success' : ($isActive ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary') }}">
        {{ $isDone ? 'Selesai' : ($isActive ? 'Sedang Berjalan' : 'Belum Dimulai') }}
    </span>
</div>
