<?php

namespace App\Exports\TugasAkhir;

use App\Models\TugasAkhir\TaSemhas;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TaSemhasExport implements FromCollection, WithHeadings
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

        return TaSemhas::query()
            ->with(['mahasiswa', 'p1', 'p2', 'penilaians'])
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
            ->map(function (TaSemhas $row) {
                $avg = $row->penilaians->isNotEmpty()
                    ? number_format((float) $row->penilaians->avg('nilai'), 2)
                    : '-';

                return [
                    'semhas_id' => $row->id,
                    'nim' => $row->mahasiswa?->nim,
                    'nama_mahasiswa' => $row->mahasiswa?->nama_mahasiswa,
                    'judul' => $row->judul,
                    'p1_nama' => $row->p1?->nama_dosen,
                    'p2_nama' => $row->p2?->nama_dosen,
                    'verifikasi_koordinator' => $row->verifikasi_koordinator ? 'Ya' : 'Belum',
                    'verifikasi_kaprodi' => $row->verifikasi_kaprodi ? 'Ya' : 'Belum',
                    'acc_draft_p1' => $row->acc_draft_p1 ? 'Ya' : 'Belum',
                    'acc_draft_p2' => $row->acc_draft_p2 ? 'Ya' : 'Belum',
                    'rata_nilai_semhas' => $avg,
                    'bukti_selesai_terbit' => $row->bukti_selesai_terbit_at ? $row->bukti_selesai_terbit_at->format('Y-m-d H:i') : 'Belum',
                    'status' => $row->status,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'semhas_id',
            'nim',
            'nama_mahasiswa',
            'judul',
            'p1_nama',
            'p2_nama',
            'verifikasi_koordinator',
            'verifikasi_kaprodi',
            'acc_draft_p1',
            'acc_draft_p2',
            'rata_nilai_semhas',
            'bukti_selesai_terbit',
            'status',
        ];
    }
}
