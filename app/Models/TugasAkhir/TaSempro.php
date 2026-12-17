<?php

namespace App\Models\TugasAkhir;

use App\Models\Dosen\Dosen;
use App\Models\Mahasiswa\MahasiswaRegistrasi;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaSempro extends Model
{
    protected $table = 'ta_sempros';

    protected $guarded = ['id'];

    protected $casts = [
        'sk_terbit_at' => 'datetime',
        'acc_konsultasi_p1' => 'boolean',
        'acc_konsultasi_p1_at' => 'datetime',
        'acc_konsultasi_p2' => 'boolean',
        'acc_konsultasi_p2_at' => 'datetime',
        'tanggal_ujian_usulan' => 'date',
        'tanggal_ujian' => 'date',
        'undangan_terbit_at' => 'datetime',
        'acc_akhir_p1' => 'boolean',
        'acc_akhir_p1_at' => 'datetime',
        'acc_akhir_p2' => 'boolean',
        'acc_akhir_p2_at' => 'datetime',
        'acc_akhir_pu' => 'boolean',
        'acc_akhir_pu_at' => 'datetime',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(MahasiswaRegistrasi::class, 'mahasiswa_registrasi_id', 'id_registrasi_mahasiswa');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    public function penilaiansPelaksanaan(): HasMany
    {
        return $this->hasMany(TaPenilaian::class, 'stage_record_id')
            ->where('stage', 'sempro_pelaksanaan');
    }

    public function penilaiansKomprehensif(): HasMany
    {
        return $this->hasMany(TaPenilaian::class, 'stage_record_id')
            ->where('stage', 'sempro_komprehensif');
    }

    public function isConsultationApproved(): bool
    {
        return $this->acc_konsultasi_p1 && $this->acc_konsultasi_p2;
    }

    public function isFinalApproved(): bool
    {
        return $this->acc_akhir_p1 && $this->acc_akhir_p2 && $this->acc_akhir_pu;
    }

    /**
     * Build horizontal roadmap stepper state for Sempro.
     *
     * @return array<int, array{title: string, subtitle: string, status: string}>
     */
    public function roadmapSteps(): array
    {
        $hasProposal = filled($this->p1_id) && filled($this->tema_keahlian);
        $hasPanel = filled($this->p2_id) && filled($this->penguji_id);
        $hasConsult = filled($this->kartu_konsultasi_path) && $this->isConsultationApproved();
        $hasSchedule = filled($this->tanggal_ujian) && filled($this->ruangan_ujian);
        $hasScores = $this->penilaiansPelaksanaan()->count() >= 3 && $this->penilaiansKomprehensif()->count() >= 3;
        $hasFinalDocs = filled($this->kesepakatan_bersama_path)
            && filled($this->draft_final_path)
            && filled($this->kartu_puas_path);
        $isFinished = $this->status === 'selesai' && $this->isFinalApproved();

        $steps = [
            ['title' => 'Pengajuan & P1', 'subtitle' => 'Tema & Dospem 1', 'done' => $hasProposal],
            ['title' => 'Plotting & SK', 'subtitle' => 'P2, Penguji & SK', 'done' => $hasPanel],
            ['title' => 'Kartu Konsultasi', 'subtitle' => 'Upload & ACC P1/P2', 'done' => $hasConsult],
            ['title' => 'Jadwal & Undangan', 'subtitle' => 'Tanggal & Ruangan', 'done' => $hasSchedule],
            ['title' => 'Penilaian Ujian', 'subtitle' => 'Sempro & Kompre', 'done' => $hasScores],
            ['title' => 'Berkas Akhir', 'subtitle' => 'Kesepakatan, Draft, Kartu Puas', 'done' => $hasFinalDocs],
            ['title' => 'Selesai Sempro', 'subtitle' => 'ACC P1, P2, PU', 'done' => $isFinished],
        ];

        return self::resolveStepStates($steps);
    }

    /**
     * @param  array<int, array{title: string, subtitle: string, done: bool}>  $raw
     * @return array<int, array{title: string, subtitle: string, status: string}>
     */
    public static function resolveStepStates(array $raw): array
    {
        $activeAssigned = false;
        $result = [];
        foreach ($raw as $step) {
            if ($step['done']) {
                $status = 'done';
            } elseif (! $activeAssigned) {
                $status = 'active';
                $activeAssigned = true;
            } else {
                $status = 'pending';
            }
            $result[] = [
                'title' => $step['title'],
                'subtitle' => $step['subtitle'],
                'status' => $status,
            ];
        }

        return $result;
    }
}
