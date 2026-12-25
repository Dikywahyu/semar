@props(['widgets' => []])

@once
@push('styles')
<style>
.ta-ornament-card {
    transition: transform .25s cubic-bezier(.22, 1, .36, 1), box-shadow .25s ease;
}
.ta-ornament-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 14px 28px rgba(15, 23, 42, .16) !important;
}
.ta-ornament-card .ta-bg-icon {
    transition: transform .35s ease, opacity .35s ease;
}
.ta-ornament-card:hover .ta-bg-icon {
    transform: scale(1.12) rotate(-6deg);
    opacity: .32 !important;
}
@keyframes taFloatSlow {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-6px); }
}
.ta-float-svg {
    animation: taFloatSlow 5s ease-in-out infinite;
}
</style>
@endpush
@endonce

<div class="row g-3 mb-4">
    @foreach($widgets as $w)
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card ta-ornament-card border-0 shadow-sm rounded-4 text-white position-relative overflow-hidden h-100"
                 style="background: {{ $w['gradient'] }};">
                {{-- Ornamen Geometris & Wave SVG --}}
                <svg class="position-absolute end-0 top-0 opacity-25 ta-float-svg" width="145" height="145" viewBox="0 0 145 145" fill="none" style="pointer-events:none;">
                    <circle cx="115" cy="25" r="58" fill="white" fill-opacity="0.22"/>
                    <circle cx="130" cy="95" r="36" fill="white" fill-opacity="0.14"/>
                    <path d="M10 135C45 110 85 145 145 115V145H10Z" fill="white" fill-opacity="0.12"/>
                </svg>
                {{-- Ikon Background Transparan Besar --}}
                <i class="{{ $w['icon'] }} ta-bg-icon position-absolute opacity-25"
                   style="font-size: 4.5rem; right: 14px; bottom: 8px; pointer-events:none;"></i>

                <div class="card-body position-relative p-4">
                    <div class="text-uppercase fw-semibold small opacity-75 mb-1">{{ $w['label'] }}</div>
                    <div class="display-6 fw-bold mb-1">{{ $w['value'] }}</div>
                    <div class="small opacity-75">{{ $w['sublabel'] ?? '' }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
