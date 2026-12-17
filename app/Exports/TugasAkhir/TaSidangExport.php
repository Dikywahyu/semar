<?php

namespace App\Exports\TugasAkhir;

use App\Models\TugasAkhir\TaSidang;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TaSidangExport implements FromCollection, WithHeadings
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

        return TaSidang::query()
            ->with(['mahasiswa', 'p1', 'p2', 'penguji', 'penilaians'])
            ->where('semester_id', $this->semesterId)
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('judul', 'like', $term)
                        ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama_mahasiswa', 'like', $term)->orWhere('nim', 'like', $term));
                });
            })
            ->orderBy('id')
            ->get()
            ->map(function (TaSidang $row) {
                $avg = $row->penilaians->isNotEmpty()
                    ? number_format((float) $row->penilaians->avg('nilai'), 2)
                    : '-';

                return [
                    'sidang_id' => $row->id,
                    'nim' => $row->mahasiswa?->nim,
                    'nama_mahasiswa' => $row->mahasiswa?->nama_mahasiswa,
                    'judul' => $row->judul,
                    'p1_nama' => $row->p1?->nama_dosen,
                    'p2_nama' => $row->p2?->nama_dosen,
                    'penguji_nama' => $row->penguji?->nama_dosen,
                    'tanggal_ujian' => $row->tanggal_ujian?->format('Y-m-d'),
                    'ruangan_ujian' => $row->ruangan_ujian,
                    'rata_nilai_sidang' => $avg,
                    'status' => $row->status,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'sidang_id',
            'nim',
            'nama_mahasiswa',
            'judul',
            'p1_nama',
            'p2_nama',
            'penguji_nama',
            'tanggal_ujian',
            'ruangan_ujian',
            'rata_nilai_sidang',
            'status',
        ];
    }
}
