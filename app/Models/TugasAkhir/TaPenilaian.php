<?php

namespace App\Models\TugasAkhir;

use App\Models\Dosen\Dosen;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaPenilaian extends Model
{
    protected $table = 'ta_penilaians';

    protected $guarded = ['id'];

    protected $casts = [
        'nilai' => 'decimal:2',
    ];

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'evaluator_id', 'id_dosen');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
