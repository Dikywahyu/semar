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
            ->where('stage', 'sidang_ta');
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
        $hasSyarat = filled($this->ss_semhas_path)
            && filled($this->bukti_artikel_path)
            && filled($this->draft_ta_path);
        $hasAccAwal = $this->isInitialApproved();
        $hasSchedule = $this->verifikasi_admin && filled($this->tanggal_ujian) && filled($this->ruangan_ujian);
        $hasFinalDocs = filled($this->luaran_ta_path)
            && filled($this->final_ta_pdf_path)
            && filled($this->kartu_puas_path);
        $isFinished = $this->status === 'selesai' && $this->isFinalApproved();

        $steps = [
            ['title' => 'Syarat & Draft TA', 'subtitle' => 'SS Semhas, Artikel, Draft', 'done' => $hasSyarat],
            ['title' => 'ACC Pembimbing', 'subtitle' => 'Persetujuan P1 & P2', 'done' => $hasAccAwal],
            ['title' => 'Verifikasi & Jadwal', 'subtitle' => 'Admin & Siap Ujian', 'done' => $hasSchedule],
            ['title' => 'Pelaksanaan & Berkas', 'subtitle' => 'Luaran, Final PDF, Kartu Puas', 'done' => $hasFinalDocs],
            ['title' => 'Selesai Sidang TA', 'subtitle' => 'ACC P1, P2 & Penguji', 'done' => $isFinished],
        ];

        return TaSempro::resolveStepStates($steps);
    }
}
