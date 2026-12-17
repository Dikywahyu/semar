<?php

namespace App\Exports\TugasAkhir;

use App\Models\TugasAkhir\TaSempro;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TaSemproPlottingTemplateExport implements FromCollection, WithHeadings
{
    public function __construct(private readonly ?int $semesterId)
    {
    }

    public function collection(): Collection
    {
        if (! $this->semesterId) {
            return collect();
        }

        return TaSempro::query()
            ->with(['mahasiswa', 'p1', 'p2', 'penguji'])
            ->where('semester_id', $this->semesterId)
            ->orderBy('id')
            ->get()
            ->map(fn (TaSempro $row) => [
                'sempro_id' => $row->id,
                'nim' => $row->mahasiswa?->nim,
                'nama_mahasiswa' => $row->mahasiswa?->nama_mahasiswa,
                'p1_nama' => $row->p1?->nama_dosen,
                'p2_id' => $row->p2_id,
                'p2_nidn' => $row->p2?->nidn,
                'penguji_id' => $row->penguji_id,
                'penguji_nidn' => $row->penguji?->nidn,
            ]);
    }

    public function headings(): array
    {
        return [
            'sempro_id',
            'nim',
            'nama_mahasiswa',
            'p1_nama',
            'p2_id',
            'p2_nidn',
            'penguji_id',
            'penguji_nidn',
        ];
    }
}
