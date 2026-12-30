<?php

namespace App\Models\TugasAkhir;

use App\Models\Dosen\Dosen;
use App\Models\Mahasiswa\MahasiswaRegistrasi;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaSidang extends Model
{
    protected $table = 'ta_sidangs';

    protected $guarded = ['id'];

    protected $casts = [
        'acc_awal_p1' => 'boolean',
        'acc_awal_p1_at' => 'datetime',
        'acc_awal_p2' => 'boolean',
        'acc_awal_p2_at' => 'datetime',
        'verifikasi_admin' => 'boolean',
        'verifikasi_admin_at' => 'datetime',
        'tanggal_ujian' => 'date',
        'acc_akhir_p1' => 'boolean',
        'acc_akhir_p1_at' => 'datetime',
        'acc_akhir_p2' => 'boolean',
        'acc_akhir_p2_at' => 'datetime',
        'acc_akhir_pu' => 'boolean',
        'acc_akhir_pu_at' => 'datetime',
        'sesi_ujian' => 'integer',
        'berkas_reviews' => 'array',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(MahasiswaRegistrasi::class, 'mahasiswa_registrasi_id', 'id_registrasi_mahasiswa');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function semhas(): BelongsTo
    {
        return $this->belongsTo(TaSemhas::class, 'ta_semhas_id');
    }

    public function p1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'p1_id', 'id_dosen');
    }

    public function p2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'p2_id', 'id_dosen');
    }

    public function penguji(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'penguji_id', 'id_dosen');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(TaPenilaian::class, 'stage_record_id')
            ->whereIn('stage', ['sidang_ta', 'sidang_ta_ujian', 'sidang_ta_luaran']);
    }

    public function penilaiansUjian(): HasMany
    {
        return $this->hasMany(TaPenilaian::class, 'stage_record_id')
            ->where('stage', 'sidang_ta_ujian');
    }

    public function penilaiansLuaran(): HasMany
    {
        return $this->hasMany(TaPenilaian::class, 'stage_record_id')
            ->where('stage', 'sidang_ta_luaran');
    }

    public function hasAllRegistrationDocs(): bool
    {
        return filled($this->bukti_pembayaran_path)
            && filled($this->ktp_path)
            && filled($this->ijazah_legalisir_path)
            && filled($this->transkrip_path)
            && filled($this->krs_path)
            && filled($this->kartu_konsultasi_path)
            && filled($this->sertifikat_toefl_path)
            && filled($this->sertifikat_komputer_path)
            && filled($this->draft_ta_path);
    }

    public function hasAllPostSidangDocs(): bool
    {
        return filled($this->berita_acara_path)
            && filled($this->nilai_sidang_path)
            && filled($this->nilai_luaran_path)
            && filled($this->permintaan_revisi_path)
            && filled($this->pernyataan_kesediaan_revisi_path);
    }

    public function isInitialApproved(): bool
    {
        return $this->acc_awal_p1 && $this->acc_awal_p2;
    }

    public function isFinalApproved(): bool
    {
        return $this->acc_akhir_p1 && $this->acc_akhir_p2 && $this->acc_akhir_pu;
    }

    /**
     * @return array<int, array{title: string, subtitle: string, status: string}>
     */
    public function roadmapSteps(): array
    {
        $hasSyarat = $this->hasAllRegistrationDocs();
        $hasSchedule = $this->verifikasi_admin && filled($this->tanggal_ujian) && filled($this->ruangan_ujian);
        $hasFinalDocs = $this->hasAllPostSidangDocs();
        $hasScores = $this->penilaiansUjian()->count() >= 3 && $this->penilaiansLuaran()->count() >= 3;
        $isFinished = $this->status === 'lulus' || $this->status === 'selesai';

        $steps = [
            ['title' => 'Berkas Pendaftaran', 'subtitle' => '9 Wajib + Artikel Opsional', 'done' => $hasSyarat],
            ['title' => 'Verifikasi & Jadwal', 'subtitle' => 'Super Admin (Tersinkron)', 'done' => $hasSchedule],
            ['title' => 'Berkas Pasca-Sidang', 'subtitle' => '5 Berkas Hasil Sidang', 'done' => $hasFinalDocs],
            ['title' => 'Nilai Ujian & Luaran', 'subtitle' => 'P1, P2 & Penguji', 'done' => $hasScores],
            ['title' => 'Status LULUS', 'subtitle' => 'Penetapan Super Admin', 'done' => $isFinished],
        ];

        return TaSempro::resolveStepStates($steps);
    }
}
