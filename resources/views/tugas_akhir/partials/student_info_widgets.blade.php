@props(['cards' => []])

@once
@push('styles')
<style>
.ta-student-widget {
    transition: transform .25s cubic-bezier(.22, 1, .36, 1), box-shadow .25s ease;
}
.ta-student-widget:hover {
    transform: translateY(-5px);
    box-shadow: 0 14px 28px rgba(15, 23, 42, .18) !important;
}
.ta-student-widget .ta-widget-icon {
    transition: transform .35s ease, opacity .35s ease;
}
.ta-student-widget:hover .ta-widget-icon {
    transform: scale(1.14) rotate(-8deg);
    opacity: .34 !important;
}
@keyframes taPulseSoft {
    0%, 100% { transform: scale(1); opacity: .22; }
    50% { transform: scale(1.06); opacity: .30; }
}
.ta-ornament-orb {
    animation: taPulseSoft 4.5s ease-in-out infinite;
}
</style>
@endpush
@endonce

<div class="row g-3 mb-4">
    @foreach($cards as $card)
        <div class="col-md-6 col-xl-3">
            <div class="card ta-student-widget border-0 shadow-sm rounded-4 text-white position-relative overflow-hidden h-100"
                 style="background: {{ $card['gradient'] }};">
                {{-- Ornamen SVG Geometri & Gelombang --}}
                <svg class="position-absolute end-0 top-0 ta-ornament-orb" width="150" height="150" viewBox="0 0 150 150" fill="none" style="pointer-events:none;">
                    <circle cx="122" cy="24" r="56" fill="white" fill-opacity="0.22"/>
                    <circle cx="90" cy="8" r="24" fill="white" fill-opacity="0.14"/>
                    <path d="M0 140C42 115 95 148 150 118V150H0Z" fill="white" fill-opacity="0.12"/>
                </svg>
                {{-- Ikon Background Transparan --}}
                <i class="{{ $card['icon'] }} ta-widget-icon position-absolute opacity-25"
                   style="font-size: 4.2rem; right: 12px; bottom: 6px; pointer-events:none;"></i>

                <div class="card-body position-relative p-3 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="small fw-semibold text-uppercase opacity-75" style="letter-spacing: .04em;">{{ $card['title'] }}</span>
                            @if(!empty($card['delete_route']))
                                <form method="POST" action="{{ $card['delete_route'] }}" onsubmit="return confirm('{{ $card['delete_confirm'] ?? 'Yakin ingin menghapus ajuan ini?' }}')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light text-danger rounded-pill py-0 px-2 fw-semibold shadow-sm" title="Hapus Ajuan" style="font-size: 11px;">
                                        <i class="ti ti-trash me-1"></i>Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                        @if(!empty($card['badge']))
                            <span class="badge bg-white bg-opacity-25 text-white rounded-pill mb-2 px-2 py-1" style="font-size: 11px;">
                                {{ $card['badge'] }}
                            </span>
                        @endif
                        @foreach($card['lines'] ?? [] as $line)
                            <div class="small {{ $line['bold'] ?? false ? 'fw-bold' : 'opacity-90' }} {{ $line['truncate'] ?? false ? 'text-truncate' : '' }}"
                                 @if(!empty($line['title'])) title="{{ $line['title'] }}" @endif>
                                {{ $line['text'] }}
                            </div>
                        @endforeach
                    </div>

                    @if(!empty($card['actions']))
                        <div class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top border-white border-opacity-25">
                            @foreach($card['actions'] as $act)
                                <a href="{{ $act['url'] }}" target="_blank" class="btn btn-sm btn-light text-dark fw-semibold rounded-pill py-0 px-2" style="font-size: 11px;">
                                    {{ $act['label'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
