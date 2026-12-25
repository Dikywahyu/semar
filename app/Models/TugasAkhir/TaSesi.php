<?php

namespace App\Models\TugasAkhir;

use Illuminate\Database\Eloquent\Model;

class TaSesi extends Model
{
    protected $table = 'ta_sesis';

    protected $guarded = ['id'];

    protected $casts = [
        'urutan' => 'integer',
        'aktif' => 'boolean',
    ];

    public function getLabelAttribute(): string
    {
        $start = str_replace(':', '.', substr((string) $this->jam_mulai, 0, 5));
        $end = str_replace(':', '.', substr((string) $this->jam_selesai, 0, 5));

        return "{$this->nama_sesi} ({$start}–{$end})";
    }
}
