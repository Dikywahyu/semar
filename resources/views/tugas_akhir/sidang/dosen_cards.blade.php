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
                            <option value="pembimbing">Sebagai Pembimbing (P1/P2)</option>
                            <option value="penguji">Sebagai Penguji (PU)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="dosenActionFilter" class="form-select form-select-sm">
                            <option value="">Semua Status Tugas</option>
                            <option value="acc">Perlu ACC Anda</option>
                            <option value="score">Belum Anda Nilai</option>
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
                    $isPU = $dosenId && $row->penguji_id === $dosenId;
                    $roleKeys = [];
                    if ($isP1 || $isP2) $roleKeys[] = 'pembimbing';
                    if ($isPU) $roleKeys[] = 'penguji';

                    $myRoleCode = $isP1 ? 'P1' : ($isP2 ? 'P2' : ($isPU ? 'PU' : null));
                    $myAwalDone = ($isP1 && $row->acc_awal_p1) || ($isP2 && $row->acc_awal_p2);
                    $myAkhirDone = ($isP1 && $row->acc_akhir_p1) || ($isP2 && $row->acc_akhir_p2) || ($isPU && $row->acc_akhir_pu);
                    $needAwal = ($isP1 && !$row->acc_awal_p1) || ($isP2 && !$row->acc_awal_p2);
                    $needAkhir = in_array($row->status, ['siap_ujian', 'pasca_ujian'], true) && (
                        ($isP1 && !$row->acc_akhir_p1) || ($isP2 && !$row->acc_akhir_p2) || ($isPU && !$row->acc_akhir_pu)
                    );
                    $needAcc = $needAwal || $needAkhir;

                    $hasScore = $myRoleCode ? $row->penilaians->contains('evaluator_role', $myRoleCode) : false;
                    $needScore = $row->tanggal_ujian && !$hasScore;
                    $sesiInfo = $activeSessions[$row->sesi_ujian] ?? null;
                @endphp
                <div class="col-md-6 dosen-student-card"
                     data-roles="{{ implode(',', $roleKeys) }}"
                     data-need-acc="{{ $needAcc ? '1' : '0' }}"
                     data-need-score="{{ $needScore ? '1' : '0' }}"
                     data-scheduled="{{ $row->tanggal_ujian ? '1' : '0' }}"
                     data-search="{{ $row->mahasiswa?->nama_mahasiswa }} {{ $row->mahasiswa?->nim }} {{ $row->judul }}">
                    <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-4 {{ $isPU ? 'border-warning' : 'border-success' }}">
                        <div class="card-body p-3 d-flex flex-column gap-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark text-truncate" title="{{ $row->mahasiswa?->nama_mahasiswa }}">{{ $row->mahasiswa?->nama_mahasiswa ?? '-' }}</div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1" style="font-size: 11px;">
                                        <span class="text-muted">{{ $row->mahasiswa?->nim ?? '-' }}</span>
                                        @if($isP1) <span class="badge bg-primary-subtle text-primary">P1</span> @endif
                                        @if($isP2) <span class="badge bg-info-subtle text-info-emphasis">P2</span> @endif
                                        @if($isPU) <span class="badge bg-warning-subtle text-warning-emphasis">Penguji</span> @endif
                                    </div>
                                </div>
                                <span class="badge bg-success-subtle text-success flex-shrink-0" style="font-size: 10px;">{{ strtoupper(str_replace('_', ' ', $row->status)) }}</span>
                            </div>

                            <div class="small fw-semibold text-dark text-truncate" title="{{ $row->judul }}">{{ $row->judul ?: 'Judul belum diisi' }}</div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 px-2 py-1 rounded-2 {{ $row->tanggal_ujian ? 'bg-success-subtle text-success-emphasis' : 'bg-light text-muted' }}" style="font-size: 11.5px;">
                                <span>
                                    <i class="ti ti-calendar-clock me-1"></i>
                                    @if($row->tanggal_ujian)
                                        {{ $row->tanggal_ujian->format('d M Y') }} • {{ $sesiInfo['start'] ?? ($row->waktu_ujian ? substr($row->waktu_ujian, 0, 5) : '-') }}
                                    @else
                                        Belum dijadwalkan
                                    @endif
                                </span>
                                <span class="fw-semibold"><i class="ti ti-door me-1"></i>{{ $row->ruangan_ujian ?: '-' }}</span>
                            </div>

                            <div class="d-flex flex-wrap gap-1" style="font-size: 11px;">
                                <span class="badge {{ $row->acc_awal_p1 && $row->acc_awal_p2 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    Awal: P1 {{ $row->acc_awal_p1 ? '✓' : '•' }} / P2 {{ $row->acc_awal_p2 ? '✓' : '•' }}
                                </span>
                                <span class="badge {{ $hasScore ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                    Nilai: {{ $hasScore ? 'Sudah' : 'Belum' }}
                                </span>
                            </div>

                            <div class="mt-auto pt-2 border-top d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 btn-dosen-detail"
                                        data-nama="{{ $row->mahasiswa?->nama_mahasiswa }}"
                                        data-nim="{{ $row->mahasiswa?->nim }}"
                                        data-status="{{ strtoupper(str_replace('_', ' ', $row->status)) }}"
                                        data-judul="{{ $row->judul ?: 'Judul belum diisi' }}"
                                        data-jadwal="{{ $row->tanggal_ujian ? $row->tanggal_ujian->format('d M Y') . ' • ' . ($sesiInfo['label'] ?? ($row->waktu_ujian ? substr($row->waktu_ujian, 0, 5) : '-')) : 'Belum dijadwalkan' }}"
                                        data-ruangan="{{ $row->ruangan_ujian ?: 'Belum ditetapkan' }}"
                                        data-p1="{{ $row->p1?->nama_dosen ?? '-' }}"
                                        data-p2="{{ $row->p2?->nama_dosen ?? '-' }}"
                                        data-pu="{{ $row->penguji?->nama_dosen ?? '-' }}"
                                        data-sk="{{ $row->nomor_sk ?: '-' }}">
                                    <i class="ti ti-eye me-1"></i>Detail
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-info py-1 px-2" data-bs-toggle="modal" data-bs-target="#filesSidangModal{{ $row->id }}">
                                    <i class="ti ti-folder me-1"></i>Berkas
                                </button>
                                @if($isP1 || $isP2)
                                    @if($myAwalDone)
                                        <form method="POST" action="{{ route('ta.sidang.initial.approve', $row) }}" class="d-inline ta-ajax-form" data-confirm="Batalkan ACC Awal Sidang TA untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                            @csrf
                                            <input type="hidden" name="target_role" value="{{ $myRoleCode }}">
                                            <input type="hidden" name="cancel" value="1">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Batalkan ACC Awal">
                                                <i class="ti ti-rotate-2 me-1"></i>Batal ACC Awal
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('ta.sidang.initial.approve', $row) }}" class="d-inline ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Awal Sidang TA untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                            @csrf
                                            <input type="hidden" name="target_role" value="{{ $myRoleCode }}">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                ACC Awal
                                            </button>
                                        </form>
                                    @endif
                                @endif
                                <button type="button" class="btn btn-sm {{ $needScore ? 'btn-warning' : 'btn-outline-warning' }}" data-bs-toggle="modal" data-bs-target="#scoreSidangModal{{ $row->id }}">
                                    <i class="ti ti-edit me-1"></i>Nilai
                                </button>
                                @if($isP1 || $isP2 || $isPU)
                                    @if($myAkhirDone)
                                        <form method="POST" action="{{ route('ta.sidang.final.approve', $row) }}" class="d-inline ta-ajax-form" data-confirm="Batalkan ACC Akhir Sidang TA untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                            @csrf
                                            <input type="hidden" name="target_role" value="{{ $myRoleCode }}">
                                            <input type="hidden" name="cancel" value="1">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Batalkan ACC Akhir">
                                                <i class="ti ti-rotate-2 me-1"></i>Batal ACC Akhir
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('ta.sidang.final.approve', $row) }}" class="d-inline ta-ajax-form" data-confirm="Yakin ingin melakukan ACC Akhir Sidang TA untuk {{ $row->mahasiswa?->nama_mahasiswa }}?">
                                            @csrf
                                            <input type="hidden" name="target_role" value="{{ $myRoleCode }}">
                                            <button type="submit" class="btn btn-sm {{ $needAkhir ? 'btn-primary' : 'btn-outline-primary' }}">
                                                ACC Akhir
                                            </button>
                                        </form>
                                    @endif
                                @endif
                                <div class="dropdown d-inline">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Template</button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'berita-acara']) }}" target="_blank">1. Berita Acara</a></li>
                                        <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'nilai-sidang']) }}" target="_blank">2. Nilai Sidang TA</a></li>
                                        <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'nilai-luaran']) }}" target="_blank">3. Nilai Luaran</a></li>
                                        <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'permintaan-revisi']) }}" target="_blank">4. Permintaan Revisi</a></li>
                                        <li><a class="dropdown-item" href="{{ route('ta.sidang.template', [$row, 'pernyataan-kesediaan-revisi']) }}" target="_blank">5. Pernyataan Kesediaan Revisi</a></li>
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
            Tidak ada mahasiswa bimbingan atau ujian yang sesuai dengan filter.
        </div>
    </div>

    <div class="col-lg-4">
        @include('tugas_akhir.partials.dosen_reminder_panel', ['stageTitle' => 'Sidang TA'])
    </div>
</div>

@include('tugas_akhir.partials.dosen_cards_script')
