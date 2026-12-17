@props(['widgets' => []])

<div class="row g-3 mb-4">
    @foreach($widgets as $w)
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 text-white position-relative overflow-hidden h-100"
                 style="background: {{ $w['gradient'] }};">
                {{-- Ornamen Geometris SVG di Sudut --}}
                <svg class="position-absolute end-0 top-0 opacity-25" width="130" height="130" viewBox="0 0 130 130" fill="none" style="pointer-events:none;">
                    <circle cx="105" cy="25" r="55" fill="white" fill-opacity="0.22"/>
                    <circle cx="120" cy="85" r="35" fill="white" fill-opacity="0.14"/>
                </svg>
                {{-- Ikon Background Transparan Besar --}}
                <i class="{{ $w['icon'] }} position-absolute opacity-25"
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
