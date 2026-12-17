<?php

namespace App\Exports\TugasAkhir;

use App\Models\Semester;
use App\Services\TugasAkhir\TaQuotaService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TaDosenQuotaExport implements FromCollection, WithHeadings
{
    public function __construct(
        private readonly ?Semester $semester,
        private readonly TaQuotaService $quotaService
    ) {
    }

    public function collection(): Collection
    {
        return $this->quotaService->getLecturerLoads($this->semester)->map(function (array $row) {
            return [
                'id_dosen' => $row['dosen']->id_dosen,
                'nidn' => $row['dosen']->nidn,
                'nama_dosen' => $row['dosen']->nama_dosen,
                'p1_sempro' => $row['p1_sempro'],
                'max_p1_quota' => $row['max_p1_quota'],
                'p2_sempro' => $row['p2_sempro'],
                'penguji_sempro' => $row['penguji_sempro'],
                'bimbingan_semhas' => $row['bimbingan_semhas'],
                'bimbingan_sidang' => $row['bimbingan_sidang'],
                'penguji_sidang' => $row['penguji_sidang'],
            ];
        });
    }

    public function headings(): array
    {
        return [
            'id_dosen',
            'nidn',
            'nama_dosen',
            'p1_sempro',
            'max_p1_quota',
            'p2_sempro',
            'penguji_sempro',
            'bimbingan_semhas',
            'bimbingan_sidang',
            'penguji_sidang',
        ];
    }
}
