<?php

namespace App\Models\TugasAkhir;

use App\Models\Dosen\Dosen;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaDosenQuota extends Model
{
    protected $table = 'ta_dosen_quotas';

    protected $guarded = ['id'];

    protected $casts = [
        'max_p1_quota' => 'integer',
    ];

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id', 'id_dosen');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
