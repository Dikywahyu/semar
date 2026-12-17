<?php

namespace App\Exports\TugasAkhir;

use App\Models\TugasAkhir\TaSempro;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TaSemproExport implements FromCollection, WithHeadings
{
    public function __construct(
        private readonly ?int $semesterId,
        private readonly ?string $status = null,
        private readonly ?string $search = null
    ) {
    }

    public function collection(): Collection
    {
        if (! $this->semesterId) {
            return collect();
        }

        return TaSempro::query()
            ->with(['mahasiswa', 'p1', 'p2', 'penguji', 'penilaiansPelaksanaan', 'penilaiansKomprehensif'])
            ->where('semester_id', $this->semesterId)
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('tema_keahlian', 'like', $term)
                        ->orWhere('judul', 'like', $term)
                        ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama_mahasiswa', 'like', $term)->orWhere('nim', 'like', $term));
                });
            })
            ->orderBy('id')
            ->get()
            ->map(function (TaSempro $row) {
                $avgSempro = $row->penilaiansPelaksanaan->isNotEmpty()
                    ? number_format((float) $row->penilaiansPelaksanaan->avg('nilai'), 2)
                    : '-';
                $avgKompre = $row->penilaiansKomprehensif->isNotEmpty()
                    ? number_format((float) $row->penilaiansKomprehensif->avg('nilai'), 2)
                    : '-';

                return [
                    'sempro_id' => $row->id,
                    'nim' => $row->mahasiswa?->nim,
                    'nama_mahasiswa' => $row->mahasiswa?->nama_mahasiswa,
                    'tema_keahlian' => $row->tema_keahlian,
                    'judul' => $row->judul,
                    'p1_id' => $row->p1_id,
                    'p1_nama' => $row->p1?->nama_dosen,
                    'p2_id' => $row->p2_id,
                    'p2_nama' => $row->p2?->nama_dosen,
                    'penguji_id' => $row->penguji_id,
                    'penguji_nama' => $row->penguji?->nama_dosen,
                    'tanggal_ujian' => $row->tanggal_ujian?->format('Y-m-d'),
                    'ruangan_ujian' => $row->ruangan_ujian,
                    'rata_nilai_sempro' => $avgSempro,
                    'rata_nilai_kompre' => $avgKompre,
                    'status' => $row->status,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'sempro_id',
            'nim',
            'nama_mahasiswa',
            'tema_keahlian',
            'judul',
            'p1_id',
            'p1_nama',
            'p2_id',
            'p2_nama',
            'penguji_id',
            'penguji_nama',
            'tanggal_ujian',
            'ruangan_ujian',
            'rata_nilai_sempro',
            'rata_nilai_kompre',
            'status',
        ];
    }
}
