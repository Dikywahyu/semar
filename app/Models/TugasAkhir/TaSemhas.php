<?php

namespace App\Models\TugasAkhir;

use App\Models\Dosen\Dosen;
use App\Models\Mahasiswa\MahasiswaRegistrasi;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaSemhas extends Model
{
    protected $table = 'ta_semhas';

    protected $guarded = ['id'];

    protected $casts = [
        'verifikasi_koordinator' => 'boolean',
        'verifikasi_koordinator_at' => 'datetime',
        'verifikasi_kaprodi' => 'boolean',
        'verifikasi_kaprodi_at' => 'datetime',
        'acc_draft_p1' => 'boolean',
        'acc_draft_p1_at' => 'datetime',
        'acc_draft_p2' => 'boolean',
        'acc_draft_p2_at' => 'datetime',
        'tanggal_ujian' => 'date',
        'acc_akhir_p1' => 'boolean',
        'acc_akhir_p1_at' => 'datetime',
        'acc_akhir_p2' => 'boolean',
        'acc_akhir_p2_at' => 'datetime',
        'acc_akhir_kaprodi' => 'boolean',
        'acc_akhir_kaprodi_at' => 'datetime',
        'bukti_selesai_terbit_at' => 'datetime',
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

    public function sempro(): BelongsTo
    {
        return $this->belongsTo(TaSempro::class, 'ta_sempro_id');
    }

    public function p1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'p1_id', 'id_dosen');
    }

    public function p2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'p2_id', 'id_dosen');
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
            ->where('stage', 'semhas');
    }

    public function isVerified(): bool
    {
        return $this->verifikasi_koordinator && $this->verifikasi_kaprodi;
    }

    public function isDraftApproved(): bool
    {
        return $this->acc_draft_p1 && $this->acc_draft_p2;
    }

    public function isFinalApproved(): bool
    {
        return $this->acc_akhir_p1 && $this->acc_akhir_p2 && $this->acc_akhir_kaprodi;
    }

    public function averageScore(): ?float
    {
        $scores = $this->penilaians()->get();
        if ($scores->isEmpty()) {
            return null;
        }

        return round((float) $scores->avg('nilai'), 2);
    }

    public function hasAllRegistrationDocs(): bool
    {
        return filled($this->kartu_konsultasi_path)
            && filled($this->transkrip_path)
            && filled($this->draft_semhas_path)
            && filled($this->krs_path)
            && filled($this->bukti_pembayaran_path)
            && filled($this->ss_capstone_path)
            && filled($this->ss_sempro_path);
    }

    public function hasAllPostExamDocs(): bool
    {
        return filled($this->form_pendaftaran_path)
            && filled($this->berita_acara_path)
            && filled($this->penilaian_semhas_path)
            && filled($this->saran_rekomendasi_path)
            && filled($this->daftar_hadir_path);
    }

    /**
     * @return array<int, array{title: string, subtitle: string, status: string}>
     */
    public function roadmapSteps(): array
    {
        $hasSyarat = $this->hasAllRegistrationDocs();
        $isVerified = $this->isVerified() && filled($this->p1_id) && filled($this->p2_id);
        $hasSchedule = filled($this->tanggal_ujian) && filled($this->ruangan_ujian);
        $hasPostDocs = $this->hasAllPostExamDocs();
        $hasScores = $this->penilaians()->count() >= 2;
        $isFinished = $this->status === 'selesai';

        $steps = [
            ['title' => 'Berkas Pendaftaran', 'subtitle' => '7 Berkas Semhas', 'done' => $hasSyarat],
            ['title' => 'Validasi Super Admin', 'subtitle' => 'Verifikasi & P1/P2', 'done' => $isVerified],
            ['title' => 'Jadwal Tersinkron', 'subtitle' => '5 Sesi & 3 Ruang', 'done' => $hasSchedule],
            ['title' => 'Berkas Pasca-Semhas', 'subtitle' => '5 Berkas Hasil', 'done' => $hasPostDocs],
            ['title' => 'Nilai P1 & P2', 'subtitle' => 'Input Super Admin', 'done' => $hasScores],
            ['title' => 'Selesai Semhas', 'subtitle' => 'Status & Rekap Nilai', 'done' => $isFinished],
        ];

        return TaSempro::resolveStepStates($steps);
    }
}
