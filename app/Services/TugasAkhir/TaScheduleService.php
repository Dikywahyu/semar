<?php

namespace App\Services\TugasAkhir;

use App\Models\TugasAkhir\TaSemhas;
use App\Models\TugasAkhir\TaSempro;
use App\Models\TugasAkhir\TaSidang;

class TaScheduleService
{
    public const ROOMS = [
        'Ruang 1',
        'Ruang 2',
        'Ruang 3',
    ];

    /**
     * 5 Exam Sessions per day (12:00-13:00 is break; 11:30-12:00 is unscheduled gap).
     *
     * @return array<int, array{sesi: int, label: string, start: string, end: string}>
     */
    public const SESSIONS = [
        1 => ['sesi' => 1, 'label' => 'Sesi 1 (08.30–09.30)', 'start' => '08:30', 'end' => '09:30'],
        2 => ['sesi' => 2, 'label' => 'Sesi 2 (09.30–10.30)', 'start' => '09:30', 'end' => '10:30'],
        3 => ['sesi' => 3, 'label' => 'Sesi 3 (10.30–11.30)', 'start' => '10:30', 'end' => '11:30'],
        4 => ['sesi' => 4, 'label' => 'Sesi 4 (13.00–14.00)', 'start' => '13:00', 'end' => '14:00'],
        5 => ['sesi' => 5, 'label' => 'Sesi 5 (14.00–15.00)', 'start' => '14:00', 'end' => '15:00'],
    ];

    public const KOMPRE_FIELDS = [
        'Struktur',
        'Keairan',
        'Manajemen Konstruksi',
        'Kons. Jalan Raya',
        'Tanah dan Bahan Material',
    ];

    public function sessionStart(int $sesi): ?string
    {
        return self::SESSIONS[$sesi]['start'] ?? null;
    }

    public function sessionLabel(?int $sesi): string
    {
        return $sesi && isset(self::SESSIONS[$sesi])
            ? self::SESSIONS[$sesi]['label']
            : '-';
    }

    /**
     * Check if a given date + session + room is already booked across Sempro, Semhas, and Sidang TA.
     *
     * @return array{conflict: bool, stage?: string, student?: string}
     */
    public function checkConflict(string $date, int $sesi, string $room, ?string $excludeStage = null, ?int $excludeId = null): array
    {
        $sempro = TaSempro::query()
            ->with('mahasiswa')
            ->whereDate('tanggal_ujian', $date)
            ->where('sesi_ujian', $sesi)
            ->where('ruangan_ujian', $room)
            ->when($excludeStage === 'sempro' && $excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->first();

        if ($sempro) {
            return [
                'conflict' => true,
                'stage' => 'Sempro',
                'student' => $sempro->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa lain',
            ];
        }

        $semhas = TaSemhas::query()
            ->with('mahasiswa')
            ->whereDate('tanggal_ujian', $date)
            ->where('sesi_ujian', $sesi)
            ->where('ruangan_ujian', $room)
            ->when($excludeStage === 'semhas' && $excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->first();

        if ($semhas) {
            return [
                'conflict' => true,
                'stage' => 'Semhas',
                'student' => $semhas->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa lain',
            ];
        }

        $sidang = TaSidang::query()
            ->with('mahasiswa')
            ->whereDate('tanggal_ujian', $date)
            ->where('sesi_ujian', $sesi)
            ->where('ruangan_ujian', $room)
            ->when($excludeStage === 'sidang' && $excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->first();

        if ($sidang) {
            return [
                'conflict' => true,
                'stage' => 'Sidang TA',
                'student' => $sidang->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa lain',
            ];
        }

        return ['conflict' => false];
    }

    /**
     * Convert numeric score (0-100) to official letter grade and weight.
     *
     * @return array{huruf: string, bobot: string}
     */
    public static function convertScore(?float $score): array
    {
        if ($score === null) {
            return ['huruf' => '-', 'bobot' => '-'];
        }

        return match (true) {
            $score > 80 => ['huruf' => 'A', 'bobot' => '4,0'],
            $score > 75 => ['huruf' => 'B+', 'bobot' => '3,5'],
            $score > 69 => ['huruf' => 'B', 'bobot' => '3,0'],
            $score > 60 => ['huruf' => 'C+', 'bobot' => '2,5'],
            $score > 55 => ['huruf' => 'C', 'bobot' => '2,0'],
            $score > 50 => ['huruf' => 'D+', 'bobot' => '1,5'],
            $score > 44 => ['huruf' => 'D', 'bobot' => '1,0'],
            default => ['huruf' => 'E', 'bobot' => '0'],
        };
    }
}
