<?php

namespace App\Models\TugasAkhir;

use Illuminate\Database\Eloquent\Model;

class TaBidangKeahlian extends Model
{
    protected $table = 'ta_bidang_keahlians';

    protected $guarded = ['id'];

    protected $casts = [
        'aktif' => 'boolean',
    ];
}
