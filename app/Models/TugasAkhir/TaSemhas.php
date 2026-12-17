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

    /**
     * @return array<int, array{title: string, subtitle: string, status: string}>
     */
    public function roadmapSteps(): array
    {
        $hasSyarat = filled($this->ss_capstone_path) && filled($this->ss_sempro_path);
        $isVerified = $this->isVerified() && filled($this->p1_id) && filled($this->p2_id);
        $hasDraft = filled($this->draft_semhas_path) && $this->isDraftApproved();
        $hasScores = $this->penilaians()->count() >= 2;
        $isFinalAcc = $this->isFinalApproved();
        $isFinished = $this->status === 'selesai' && filled($this->bukti_selesai_terbit_at);

        $steps = [
            ['title' => 'Upload Syarat', 'subtitle' => 'SS Capstone & Sempro', 'done' => $hasSyarat],
            ['title' => 'Verifikasi & P1/P2', 'subtitle' => 'Koordinator & Kaprodi', 'done' => $isVerified],
            ['title' => 'Draft Semhas', 'subtitle' => 'Bab 1-5 & ACC P1/P2', 'done' => $hasDraft],
            ['title' => 'Pelaksanaan & Nilai', 'subtitle' => 'Nilai, Hadir, Saran', 'done' => $hasScores],
            ['title' => 'ACC Akhir', 'subtitle' => 'P1, P2 & Kaprodi', 'done' => $isFinalAcc],
            ['title' => 'Bukti Selesai', 'subtitle' => 'Terbit oleh Super Admin', 'done' => $isFinished],
        ];

        return TaSempro::resolveStepStates($steps);
    }
}
