@php
    $dosenId = $previewDosenId ?? $ctx['dosen']?->id_dosen;
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-3">
                        <select id="dosenRoleFilter" class="form-select form-select-sm">
                            <option value="">Semua Peran</option>
                            <option value="pembimbing">Pembimbing 1 / 2</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="dosenActionFilter" class="form-select form-select-sm">
                            <option value="">Semua Status Tugas</option>
                            <option value="acc">Perlu ACC Anda</option>
                            <option value="score">Belum Ada Nilai</option>
                            <option value="scheduled">Sudah Terjadwal</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="ti ti-search"></i></span>
                            <input type="text" id="dosenCardSearch" class="form-control" placeholder="Cari mahasiswa, NIM, judul...">
                        </div>
                    </div>
                    <div class="col-md-2 text-md-end">
                        <span class="badge bg-primary-subtle text-primary px-2 py-2" id="dosenCardCount">{{ $applications->count() }} Mahasiswa</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3" id="dosenCardGrid">
            @foreach($applications as $row)
                @php
                    $isP1 = $dosenId && $row->p1_id === $dosenId;
                    $isP2 = $dosenId && $row->p2_id === $dosenId;
                    $myRoleCode = $isP1 ? 'P1' : ($isP2 ? 'P2' : null);
                    $myDraftDone = ($isP1 && $row->acc_draft_p1) || ($isP2 && $row->acc_draft_p2);
                    $myAkhirDone = ($isP1 && $row->acc_akhir_p1) || ($isP2 && $row->acc_akhir_p2);

                    $needDraft = ($isP1 && !$row->acc_draft_p1) || ($isP2 && !$row->acc_draft_p2);
                    $needAkhir = in_array($row->status, ['siap_ujian', 'pasca_ujian'], true) && (
                        ($isP1 && !$row->acc_akhir_p1) || ($isP2 && !$row->acc_akhir_p2)
                    );
                    $needAcc = $needDraft || $needAkhir;

                    $hasScore = $myRoleCode ? $row->penilaians->contains('evaluator_role', $myRoleCode) : false;
                    $needScore = $row->tanggal_ujian && !$hasScore;
                    $sesiInfo = $activeSessions[$row->sesi_ujian] ?? null;
                @endphp
                <div class="col-md-6 dosen-student-card"
                     data-roles="pembimbing"
                     data-need-acc="{{ $needAcc ? '1' : '0' }}"
                     data-need-score="{{ $needScore ? '1' : '0' }}"
                     data-scheduled="{{ $row->tanggal_ujian ? '1' : '0' }}"
                     data-search="{{ $row->mahasiswa?->nama_mahasiswa }} {{ $row->mahasiswa?->nim }} {{ $row->judul }}">
                    <div class="card border-0 shadow-sm rounded-4 h-100 border-top border-4 border-info">
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark">{{ $row->mahasiswa?->nama_mahasiswa ?? '-' }}</h6>
                                    <div class="small text-muted">{{ $row->mahasiswa?->nim ?? '-' }}</div>
                                </div>
                                <span class="badge bg-info-subtle text-info-emphasis">{{ strtoupper(str_replace('_', ' ', $row->status)) }}</span>
                            </div>

                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @if($isP1) <span class="badge bg-primary-subtle text-primary">Pembimbing 1</span> @endif
                                @if($isP2) <span class="badge bg-info-subtle text-info-emphasis">Pembimbing 2</span> @endif
                            </div>

                            <div class="p-2 bg-light rounded-3 mb-2">
                                <div class="small fw-semibold text-dark">{{ $row->judul ?: 'Judul belum diisi' }}</div>
                            </div>

                            <div class="p-2 rounded-3 mb-2 border {{ $row->tanggal_ujian ? 'border-success-subtle bg-success-subtle bg-opacity-10' : 'border-light bg-light' }}">
                                <div class="small fw-bold {{ $row->tanggal_ujian ? 'text-success-emphasis' : 'text-muted' }}">
                                    <i class="ti ti-calendar-clock me-1"></i>
                                    @if($row->tanggal_ujian)
                                        {{ $row->tanggal_ujian->format('d M Y') }} • {{ $sesiInfo['label'] ?? ($row->waktu_ujian ? substr($row->waktu_ujian, 0, 5) : '-') }}
                                    @else
                                        Jadwal Ujian: Belum dijadwalkan
                                    @endif
                                </div>
                                <div class="small {{ $row->ruangan_ujian ? 'text-dark fw-semibold' : 'text-muted' }}">
                                    <i class="ti ti-door me-1"></i>Ruangan: {{ $row->ruangan_ujian ?: 'Belum ditetapkan' }}
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 small mb-3">
                                <span class="badge {{ $row->acc_draft_p1 && $row->acc_draft_p2 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    ACC Draft: P1 {{ $row->acc_draft_p1 ? '✓' : '•' }} / P2 {{ $row->acc_draft_p2 ? '✓' : '•' }}
                                </span>
                                <span class="badge {{ $hasScore ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                    Nilai Anda: {{ $hasScore ? 'Sudah' : 'Belum' }}
                                </span>
                            </div>

                            <div class="mt-auto pt-2 border-top d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#filesSemhasModal{{ $row->id }}">
                                    <i class="ti ti-folder me-1"></i>Berkas
                                </button>
                                @if($isP1 || $isP2)
                                    @if($myDraftDone)
                                        <form method="POST" action="{{ route('ta.semhas.draft.approve', $row) }}" class="d-inline ta-ajax-form" data-confirm="Batalkan ACC Draft Semhas untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                            @csrf
                                            <input type="hidden" name="target_role" value="{{ $myRoleCode }}">
                                            <input type="hidden" name="cancel" value="1">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Batalkan ACC Draft">
                                                <i class="ti ti-rotate-2 me-1"></i>Batal ACC Draft
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('ta.semhas.draft.approve', $row) }}" class="d-inline ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Draft Semhas untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                            @csrf
                                            <input type="hidden" name="target_role" value="{{ $myRoleCode }}">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                ACC Draft
                                            </button>
                                        </form>
                                    @endif

                                    @if($myAkhirDone)
                                        <form method="POST" action="{{ route('ta.semhas.final.approve', $row) }}" class="d-inline ta-ajax-form" data-confirm="Batalkan ACC Akhir Semhas untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                            @csrf
                                            <input type="hidden" name="target_role" value="{{ $myRoleCode }}">
                                            <input type="hidden" name="cancel" value="1">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Batalkan ACC Akhir">
                                                <i class="ti ti-rotate-2 me-1"></i>Batal ACC Akhir
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('ta.semhas.final.approve', $row) }}" class="d-inline ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Akhir Semhas untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                            @csrf
                                            <input type="hidden" name="target_role" value="{{ $myRoleCode }}">
                                            <button type="submit" class="btn btn-sm {{ $needAkhir ? 'btn-primary' : 'btn-outline-primary' }}">
                                                ACC Akhir
                                            </button>
                                        </form>
                                    @endif
                                @endif
                                <div class="dropdown d-inline">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Cetak</button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="{{ route('ta.semhas.print', [$row, 'penilaian']) }}" target="_blank">Penilaian Semhas</a></li>
                                        <li><a class="dropdown-item" href="{{ route('ta.semhas.print', [$row, 'daftar-hadir']) }}" target="_blank">Daftar Hadir</a></li>
                                        <li><a class="dropdown-item" href="{{ route('ta.semhas.print', [$row, 'saran-rekomendasi']) }}" target="_blank">Saran &amp; Rekomendasi</a></li>
                                        <li><a class="dropdown-item" href="{{ route('ta.semhas.print', [$row, 'berita-acara']) }}" target="_blank">Berita Acara</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="dosenCardEmpty" class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted" style="{{ $applications->isEmpty() ? '' : 'display:none;' }}">
            <i class="ti ti-users-minus fs-1 d-block mb-2 opacity-50"></i>
            Tidak ada mahasiswa bimbingan yang sesuai dengan filter.
        </div>
    </div>

    <div class="col-lg-4">
        @include('tugas_akhir.partials.dosen_reminder_panel', ['stageTitle' => 'Semhas'])
    </div>
</div>

@include('tugas_akhir.partials.dosen_cards_script')
