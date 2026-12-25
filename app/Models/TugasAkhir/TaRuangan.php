<?php

namespace App\Models\TugasAkhir;

use Illuminate\Database\Eloquent\Model;

class TaRuangan extends Model
{
    protected $table = 'ta_ruangans';

    protected $guarded = ['id'];

    protected $casts = [
        'kapasitas' => 'integer',
        'aktif' => 'boolean',
    ];
}
