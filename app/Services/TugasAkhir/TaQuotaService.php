<?php

namespace App\Services\TugasAkhir;

use App\Models\Dosen\Dosen;
use App\Models\Semester;
use App\Models\TugasAkhir\TaDosenQuota;
use App\Models\TugasAkhir\TaSemhas;
use App\Models\TugasAkhir\TaSempro;
use App\Models\TugasAkhir\TaSidang;
use Illuminate\Support\Collection;

class TaQuotaService
{
    public const DEFAULT_P1_LIMIT = 10;

    public function getMaxP1Quota(string $dosenId, ?int $semesterId): int
    {
        if (! $semesterId) {
            return self::DEFAULT_P1_LIMIT;
        }

        $override = TaDosenQuota::query()
            ->where('semester_id', $semesterId)
            ->where('dosen_id', $dosenId)
            ->first();

        return $override ? (int) $override->max_p1_quota : self::DEFAULT_P1_LIMIT;
    }

    public function getActiveP1Count(string $dosenId, ?int $semesterId): int
    {
        if (! $semesterId) {
            return 0;
        }

        return TaSempro::query()
            ->where('semester_id', $semesterId)
            ->where('p1_id', $dosenId)
            ->where('status', '!=', 'withdrawn')
            ->count();
    }

    public function hasAvailableP1Quota(string $dosenId, ?int $semesterId): bool
    {
        return $this->getActiveP1Count($dosenId, $semesterId) < $this->getMaxP1Quota($dosenId, $semesterId);
    }

    /**
     * Lecturers eligible for student P1 selection (only those below their P1 quota).
     *
     * @return Collection<int, Dosen>
     */
    public function getAvailableP1Lecturers(?Semester $semester): Collection
    {
        if (! $semester) {
            return collect();
        }

        $counts = TaSempro::query()
            ->where('semester_id', $semester->id)
            ->whereNotNull('p1_id')
            ->where('status', '!=', 'withdrawn')
            ->selectRaw('p1_id, count(*) as total')
            ->groupBy('p1_id')
            ->pluck('total', 'p1_id');

        $overrides = TaDosenQuota::query()
            ->where('semester_id', $semester->id)
            ->pluck('max_p1_quota', 'dosen_id');

        return Dosen::query()
            ->where('aktif', true)
            ->orderBy('nama_dosen')
            ->get()
            ->map(function (Dosen $dosen) use ($counts, $overrides) {
                $used = (int) ($counts[$dosen->id_dosen] ?? 0);
                $max = (int) ($overrides[$dosen->id_dosen] ?? self::DEFAULT_P1_LIMIT);
                $dosen->setAttribute('active_p1_count', $used);
                $dosen->setAttribute('max_p1_quota', $max);

                return $dosen;
            })
            ->filter(fn (Dosen $dosen) => $dosen->active_p1_count < $dosen->max_p1_quota)
            ->values();
    }

    /**
     * Full lecturer workload & quota recap for Kaprodi/Admin.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getLecturerLoads(?Semester $semester): Collection
    {
        $lecturers = Dosen::query()->where('aktif', true)->orderBy('nama_dosen')->get();
        if (! $semester) {
            return $lecturers->map(fn (Dosen $d) => [
                'dosen' => $d,
                'p1_sempro' => 0,
                'max_p1_quota' => self::DEFAULT_P1_LIMIT,
                'p2_sempro' => 0,
                'penguji_sempro' => 0,
                'bimbingan_semhas' => 0,
                'bimbingan_sidang' => 0,
                'penguji_sidang' => 0,
            ]);
        }

        $semproP1 = TaSempro::query()->where('semester_id', $semester->id)->whereNotNull('p1_id')
            ->selectRaw('p1_id, count(*) as total')->groupBy('p1_id')->pluck('total', 'p1_id');
        $semproP2 = TaSempro::query()->where('semester_id', $semester->id)->whereNotNull('p2_id')
            ->selectRaw('p2_id, count(*) as total')->groupBy('p2_id')->pluck('total', 'p2_id');
        $semproPu = TaSempro::query()->where('semester_id', $semester->id)->whereNotNull('penguji_id')
            ->selectRaw('penguji_id, count(*) as total')->groupBy('penguji_id')->pluck('total', 'penguji_id');

        $semhasP1 = TaSemhas::query()->where('semester_id', $semester->id)->whereNotNull('p1_id')
            ->selectRaw('p1_id, count(*) as total')->groupBy('p1_id')->pluck('total', 'p1_id');
        $semhasP2 = TaSemhas::query()->where('semester_id', $semester->id)->whereNotNull('p2_id')
            ->selectRaw('p2_id, count(*) as total')->groupBy('p2_id')->pluck('total', 'p2_id');

        $sidangP1 = TaSidang::query()->where('semester_id', $semester->id)->whereNotNull('p1_id')
            ->selectRaw('p1_id, count(*) as total')->groupBy('p1_id')->pluck('total', 'p1_id');
        $sidangP2 = TaSidang::query()->where('semester_id', $semester->id)->whereNotNull('p2_id')
            ->selectRaw('p2_id, count(*) as total')->groupBy('p2_id')->pluck('total', 'p2_id');
        $sidangPu = TaSidang::query()->where('semester_id', $semester->id)->whereNotNull('penguji_id')
            ->selectRaw('penguji_id, count(*) as total')->groupBy('penguji_id')->pluck('total', 'penguji_id');

        $overrides = TaDosenQuota::query()->where('semester_id', $semester->id)
            ->pluck('max_p1_quota', 'dosen_id');

        return $lecturers->map(function (Dosen $d) use (
            $semproP1, $semproP2, $semproPu,
            $semhasP1, $semhasP2,
            $sidangP1, $sidangP2, $sidangPu,
            $overrides
        ) {
            $id = $d->id_dosen;

            return [
                'dosen' => $d,
                'p1_sempro' => (int) ($semproP1[$id] ?? 0),
                'max_p1_quota' => (int) ($overrides[$id] ?? self::DEFAULT_P1_LIMIT),
                'p2_sempro' => (int) ($semproP2[$id] ?? 0),
                'penguji_sempro' => (int) ($semproPu[$id] ?? 0),
                'bimbingan_semhas' => (int) ($semhasP1[$id] ?? 0) + (int) ($semhasP2[$id] ?? 0),
                'bimbingan_sidang' => (int) ($sidangP1[$id] ?? 0) + (int) ($sidangP2[$id] ?? 0),
                'penguji_sidang' => (int) ($sidangPu[$id] ?? 0),
            ];
        });
    }

    public function overrideQuota(string $dosenId, int $semesterId, int $maxQuota, ?string $notes, ?int $updatedBy): TaDosenQuota
    {
        return TaDosenQuota::query()->updateOrCreate(
            ['semester_id' => $semesterId, 'dosen_id' => $dosenId],
            [
                'max_p1_quota' => $maxQuota,
                'notes' => $notes,
                'updated_by' => $updatedBy,
            ]
        );
    }
}
