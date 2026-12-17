@if($ctx['can_act_as'])
    @if($ctx['is_acting_as'] && $ctx['mahasiswa'])
        <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4"
             style="background: linear-gradient(135deg, #fff3cd 0%, #ffe69c 100%); color: #664d03;">
            <div class="d-flex align-items-center gap-3">
                <span class="rounded-circle bg-warning text-dark d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                    <i class="ti ti-user-check fs-5"></i>
                </span>
                <div>
                    <div class="fw-bold">Mode Impersonate Aktif — Bertindak sebagai {{ $ctx['mahasiswa']->nama_mahasiswa }} ({{ $ctx['mahasiswa']->nim }})</div>
                    <div class="small">Setiap pengisian atau perubahan data yang Anda lakukan akan tercatat pada audit trail atas nama Anda ({{ $ctx['primary_role_label'] }}).</div>
                </div>
            </div>
            <form method="POST" action="{{ route('ta.act-as.clear') }}">
                @csrf
                <button type="submit" class="btn btn-dark btn-sm fw-semibold px-3">
                    <i class="ti ti-arrow-back-up me-1"></i> Kembali ke Tampilan Normal
                </button>
            </form>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body py-3">
            <form method="POST" action="{{ route('ta.act-as.switch') }}" class="row g-2 align-items-center">
                @csrf
                <div class="col-md-auto">
                    <span class="fw-semibold text-primary"><i class="ti ti-users-group me-1"></i> Bertindak Sebagai Mahasiswa:</span>
                </div>
                <div class="col-md-6">
                    <select name="mahasiswa_registrasi_id" class="form-select ta-select2" required>
                        <option value="">-- Pilih Mahasiswa ({{ $ctx['impersonatable_students']->count() }} tersedia) --</option>
                        @foreach($ctx['impersonatable_students'] as $mhs)
                            <option value="{{ $mhs->id_registrasi_mahasiswa }}"
                                @selected($ctx['mahasiswa']?->id_registrasi_mahasiswa === $mhs->id_registrasi_mahasiswa)>
                                {{ $mhs->nama_mahasiswa }} ({{ $mhs->nim }}) {{ $mhs->nama_program_studi ? '— ' . $mhs->nama_program_studi : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary btn-sm px-3">
                        <i class="ti ti-switch-horizontal me-1"></i> Aktifkan Mode Mahasiswa
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
