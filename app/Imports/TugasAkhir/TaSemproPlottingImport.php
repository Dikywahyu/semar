<?php

namespace App\Imports\TugasAkhir;

use App\Models\Dosen\Dosen;
use App\Models\TugasAkhir\TaSempro;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TaSemproPlottingImport implements ToCollection, WithHeadingRow
{
    public function __construct(
        private readonly ?int $semesterId,
        private readonly ?int $userId = null
    ) {
    }

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;
                $data = $row->toArray();

                $sempro = null;
                if (! empty($data['sempro_id'])) {
                    $sempro = TaSempro::query()->lockForUpdate()->find($data['sempro_id']);
                } elseif (! empty($data['nim']) && $this->semesterId) {
                    $sempro = TaSempro::query()
                        ->lockForUpdate()
                        ->where('semester_id', $this->semesterId)
                        ->whereHas('mahasiswa', fn ($q) => $q->where('nim', trim((string) $data['nim'])))
                        ->first();
                }

                if (! $sempro) {
                    throw ValidationException::withMessages([
                        'file' => "Data Sempro tidak ditemukan pada baris {$rowNumber} (isi sempro_id atau nim).",
                    ]);
                }

                $p2Id = $this->resolveDosenId($data['p2_id'] ?? null, $data['p2_nidn'] ?? null, 'P2', $rowNumber);
                $pengujiId = $this->resolveDosenId($data['penguji_id'] ?? null, $data['penguji_nidn'] ?? null, 'Penguji', $rowNumber);

                $finalP2 = $p2Id ?? $sempro->p2_id;
                $finalPu = $pengujiId ?? $sempro->penguji_id;

                if ($finalP2 && $finalP2 === $sempro->p1_id) {
                    throw ValidationException::withMessages([
                        'file' => "Pembimbing 2 tidak boleh sama dengan Pembimbing 1 pada baris {$rowNumber}.",
                    ]);
                }

                if ($finalPu && in_array($finalPu, [$sempro->p1_id, $finalP2], true)) {
                    throw ValidationException::withMessages([
                        'file' => "Penguji harus berbeda dengan Pembimbing 1 dan Pembimbing 2 pada baris {$rowNumber}.",
                    ]);
                }

                $updates = [
                    'p2_id' => $finalP2,
                    'penguji_id' => $finalPu,
                    'updated_by' => $this->userId,
                ];

                if ($finalP2 && $finalPu && $sempro->status === 'pengajuan_awal') {
                    $updates['status'] = 'sk_terbit';
                    $updates['sk_terbit_at'] = $sempro->sk_terbit_at ?? now();
                }

                $sempro->update($updates);
            }
        });
    }

    private function resolveDosenId(?string $id, ?string $nidn, string $label, int $rowNumber): ?string
    {
        if (filled($id)) {
            $exists = Dosen::query()->where('id_dosen', trim($id))->where('aktif', true)->exists();
            if (! $exists) {
                throw ValidationException::withMessages([
                    'file' => "ID Dosen {$label} '{$id}' tidak ditemukan atau nonaktif pada baris {$rowNumber}.",
                ]);
            }

            return trim($id);
        }

        if (filled($nidn)) {
            $dosen = Dosen::query()->where('nidn', trim($nidn))->where('aktif', true)->first();
            if (! $dosen) {
                throw ValidationException::withMessages([
                    'file' => "NIDN Dosen {$label} '{$nidn}' tidak ditemukan atau nonaktif pada baris {$rowNumber}.",
                ]);
            }

            return $dosen->id_dosen;
        }

        return null;
    }
}
