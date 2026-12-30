@props(['record', 'docs' => [], 'reviewRoute'])

@php
    $reviews = is_array($record->berkas_reviews) ? $record->berkas_reviews : [];
@endphp

<table class="table table-sm align-middle mb-0">
    <thead>
        <tr>
            <th>Berkas</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @foreach($docs as $docKey => $docInfo)
            @php
                $docLabel = $docInfo[0];
                $docPath = $docInfo[1];
                $rev = $reviews[$docKey] ?? null;
                $revStatus = $rev['status'] ?? null;
            @endphp
            <tr>
                <td class="small fw-semibold">{{ $docLabel }}</td>
                <td>
                    @if(!$docPath)
                        <span class="badge bg-secondary-subtle text-secondary">Belum Ada</span>
                    @elseif($revStatus === 'acc')
                        <span class="badge bg-success-subtle text-success">ACC</span>
                        @if(!empty($rev['reviewed_by_name']))
                            <div class="text-muted" style="font-size: 11px;">oleh {{ $rev['reviewed_by_name'] }}</div>
                        @endif
                    @elseif($revStatus === 'tolak')
                        <span class="badge bg-danger-subtle text-danger">Ditolak</span>
                        @if(!empty($rev['catatan']))
                            <div class="text-danger small mt-1"><i class="ti ti-alert-circle me-1"></i>{{ $rev['catatan'] }}</div>
                        @endif
                    @else
                        <span class="badge bg-info-subtle text-info-emphasis">Menunggu Review</span>
                    @endif
                </td>
                <td class="text-end">
                    @if($docPath)
                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                            <a href="{{ route('ta.file', ['path' => $docPath]) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Lihat</a>
                            <form method="POST" action="{{ $reviewRoute }}" class="d-inline ta-ajax-form" data-confirm="ACC berkas {{ $docLabel }}?">
                                @csrf
                                <input type="hidden" name="doc_key" value="{{ $docKey }}">
                                <input type="hidden" name="decision" value="acc">
                                <button type="submit" class="btn btn-sm {{ $revStatus === 'acc' ? 'btn-success' : 'btn-outline-success' }} py-0 px-2">ACC</button>
                            </form>
                            <button type="button"
                                    class="btn btn-sm {{ $revStatus === 'tolak' ? 'btn-danger' : 'btn-outline-danger' }} py-0 px-2 btn-ta-reject-doc"
                                    data-action="{{ $reviewRoute }}"
                                    data-doc-key="{{ $docKey }}"
                                    data-doc-label="{{ $docLabel }}">
                                Tolak
                            </button>
                        </div>
                    @else
                        <span class="text-muted small">-</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
