<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Http\Controllers\Controller;
use App\Models\TugasAkhir\TaBidangKeahlian;
use App\Models\TugasAkhir\TaRuangan;
use App\Models\TugasAkhir\TaSemhas;
use App\Models\TugasAkhir\TaSempro;
use App\Models\TugasAkhir\TaSesi;
use App\Models\TugasAkhir\TaSidang;
use App\Services\TugasAkhir\TaContextService;
use App\Services\TugasAkhir\TaScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaMasterController extends Controller
{
    public function __construct(
        private readonly TaContextService $context,
        private readonly TaScheduleService $schedule
    ) {
    }

    public function index(Request $request)
    {
        abort_unless($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user()), 403);

        $ruangans = TaRuangan::query()->orderBy('nama_ruangan')->get();
        $sesis = TaSesi::query()->orderBy('urutan')->get();
        $kanbanBookings = $this->buildKanbanBookings();
        $activeSessions = array_values(TaScheduleService::activeSessions());
        $kanbanRooms = $ruangans->where('aktif', true)->values()->map(static fn (TaRuangan $r) => [
            'nama' => $r->nama_ruangan,
            'kode' => $r->kode_ruangan,
            'kapasitas' => $r->kapasitas,
        ])->all();

        $stats = [
            'total_ruangan' => $ruangans->count(),
            'ruangan_aktif' => $ruangans->where('aktif', true)->count(),
            'total_sesi' => $sesis->count(),
            'sesi_aktif' => $sesis->where('aktif', true)->count(),
        ];

        return view('tugas_akhir.master.index', [
            'ruangans' => $ruangans,
            'sesis' => $sesis,
            'stats' => $stats,
            'kanbanRooms' => $kanbanRooms,
            'kanbanBookings' => $kanbanBookings,
            'activeSessions' => $activeSessions,
            'canMoveKanban' => $this->context->isAdmin($request->user()),
        ]);
    }

    public function moveBooking(Request $request): JsonResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'stage' => ['required', Rule::in(['sempro', 'semhas', 'sidang'])],
            'id' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'sesi' => ['required', 'integer', 'min:1', 'max:24'],
            'ruangan' => ['required', 'string', 'max:120'],
        ]);

        $conflict = $this->schedule->checkConflict(
            $validated['tanggal'],
            (int) $validated['sesi'],
            $validated['ruangan'],
            $validated['stage'],
            (int) $validated['id']
        );

        if ($conflict['conflict']) {
            return response()->json([
                'message' => "Bentrok jadwal! Ruangan {$validated['ruangan']} pada sesi {$validated['sesi']} tanggal {$validated['tanggal']} sudah terisi oleh {$conflict['student']} ({$conflict['stage']}).",
            ], 422);
        }

        $model = match ($validated['stage']) {
            'sempro' => TaSempro::query()->findOrFail($validated['id']),
            'semhas' => TaSemhas::query()->findOrFail($validated['id']),
            'sidang' => TaSidang::query()->findOrFail($validated['id']),
        };

        $model->update([
            'tanggal_ujian' => $validated['tanggal'],
            'sesi_ujian' => (int) $validated['sesi'],
            'waktu_ujian' => $this->schedule->sessionStart((int) $validated['sesi']),
            'ruangan_ujian' => $validated['ruangan'],
            'acted_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Jadwal ruangan & sesi berhasil dipindahkan.',
            'bookings' => $this->buildKanbanBookings(),
        ]);
    }

    private function buildKanbanBookings(): array
    {
        $items = [];

        $sempros = TaSempro::query()
            ->with(['mahasiswa', 'p1', 'p2', 'penguji'])
            ->whereNotNull('tanggal_ujian')
            ->whereNotNull('ruangan_ujian')
            ->orderBy('tanggal_ujian')
            ->orderBy('sesi_ujian')
            ->get();

        foreach ($sempros as $row) {
            $items[] = [
                'uid' => 'sempro-' . $row->id,
                'id' => $row->id,
                'stage' => 'sempro',
                'stage_label' => 'Sempro',
                'tanggal' => $row->tanggal_ujian?->format('Y-m-d'),
                'tanggal_label' => $row->tanggal_ujian?->format('d M Y') ?? '-',
                'sesi' => (int) ($row->sesi_ujian ?: 1),
                'waktu' => $row->waktu_ujian ? substr((string) $row->waktu_ujian, 0, 5) : '-',
                'ruangan' => $row->ruangan_ujian,
                'mahasiswa_nama' => $row->mahasiswa?->nama_mahasiswa ?? '-',
                'mahasiswa_nim' => $row->mahasiswa?->nim ?? '-',
                'judul' => $row->judul ?: ($row->tema_keahlian ?: '-'),
                'p1' => $row->p1?->nama_dosen ?? '-',
                'p2' => $row->p2?->nama_dosen ?? '-',
                'pu' => $row->penguji?->nama_dosen ?? '-',
                'status' => strtoupper(str_replace('_', ' ', (string) $row->status)),
                'admin_url' => route('ta.sempro.admin'),
            ];
        }

        $semhass = TaSemhas::query()
            ->with(['mahasiswa', 'p1', 'p2'])
            ->whereNotNull('tanggal_ujian')
            ->whereNotNull('ruangan_ujian')
            ->orderBy('tanggal_ujian')
            ->orderBy('sesi_ujian')
            ->get();

        foreach ($semhass as $row) {
            $items[] = [
                'uid' => 'semhas-' . $row->id,
                'id' => $row->id,
                'stage' => 'semhas',
                'stage_label' => 'Semhas',
                'tanggal' => $row->tanggal_ujian?->format('Y-m-d'),
                'tanggal_label' => $row->tanggal_ujian?->format('d M Y') ?? '-',
                'sesi' => (int) ($row->sesi_ujian ?: 1),
                'waktu' => $row->waktu_ujian ? substr((string) $row->waktu_ujian, 0, 5) : '-',
                'ruangan' => $row->ruangan_ujian,
                'mahasiswa_nama' => $row->mahasiswa?->nama_mahasiswa ?? '-',
                'mahasiswa_nim' => $row->mahasiswa?->nim ?? '-',
                'judul' => $row->judul ?: '-',
                'p1' => $row->p1?->nama_dosen ?? '-',
                'p2' => $row->p2?->nama_dosen ?? '-',
                'pu' => '-',
                'status' => strtoupper(str_replace('_', ' ', (string) $row->status)),
                'admin_url' => route('ta.semhas.admin'),
            ];
        }

        $sidangs = TaSidang::query()
            ->with(['mahasiswa', 'p1', 'p2', 'penguji'])
            ->whereNotNull('tanggal_ujian')
            ->whereNotNull('ruangan_ujian')
            ->orderBy('tanggal_ujian')
            ->orderBy('sesi_ujian')
            ->get();

        foreach ($sidangs as $row) {
            $items[] = [
                'uid' => 'sidang-' . $row->id,
                'id' => $row->id,
                'stage' => 'sidang',
                'stage_label' => 'Sidang TA',
                'tanggal' => $row->tanggal_ujian?->format('Y-m-d'),
                'tanggal_label' => $row->tanggal_ujian?->format('d M Y') ?? '-',
                'sesi' => (int) ($row->sesi_ujian ?: 1),
                'waktu' => $row->waktu_ujian ? substr((string) $row->waktu_ujian, 0, 5) : '-',
                'ruangan' => $row->ruangan_ujian,
                'mahasiswa_nama' => $row->mahasiswa?->nama_mahasiswa ?? '-',
                'mahasiswa_nim' => $row->mahasiswa?->nim ?? '-',
                'judul' => $row->judul ?: '-',
                'p1' => $row->p1?->nama_dosen ?? '-',
                'p2' => $row->p2?->nama_dosen ?? '-',
                'pu' => $row->penguji?->nama_dosen ?? '-',
                'status' => strtoupper(str_replace('_', ' ', (string) $row->status)),
                'admin_url' => route('ta.sidang.admin'),
            ];
        }

        usort($items, static fn (array $a, array $b) => [$a['tanggal'], $a['sesi']] <=> [$b['tanggal'], $b['sesi']]);

        return $items;
    }

    public function storeRuangan(Request $request): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'kode_ruangan' => ['nullable', 'string', 'max:30'],
            'nama_ruangan' => ['required', 'string', 'max:120', 'unique:ta_ruangans,nama_ruangan'],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:500'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        TaRuangan::query()->create([
            'kode_ruangan' => $validated['kode_ruangan'] ?? null,
            'nama_ruangan' => $validated['nama_ruangan'],
            'kapasitas' => $validated['kapasitas'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'Master ruangan berhasil ditambahkan.');
    }

    public function updateRuangan(Request $request, TaRuangan $ruangan): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'kode_ruangan' => ['nullable', 'string', 'max:30'],
            'nama_ruangan' => ['required', 'string', 'max:120', Rule::unique('ta_ruangans', 'nama_ruangan')->ignore($ruangan->id)],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:500'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $ruangan->update([
            'kode_ruangan' => $validated['kode_ruangan'] ?? null,
            'nama_ruangan' => $validated['nama_ruangan'],
            'kapasitas' => $validated['kapasitas'] ?? null,
            'aktif' => $request->boolean('aktif'),
        ]);

        return back()->with('success', 'Data ruangan berhasil diperbarui.');
    }

    public function destroyRuangan(Request $request, TaRuangan $ruangan): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);
        $ruangan->delete();

        return back()->with('success', 'Ruangan berhasil dihapus.');
    }

    public function storeSesi(Request $request): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'urutan' => ['required', 'integer', 'min:1', 'max:24', 'unique:ta_sesis,urutan'],
            'nama_sesi' => ['required', 'string', 'max:80'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        TaSesi::query()->create([
            'urutan' => (int) $validated['urutan'],
            'nama_sesi' => $validated['nama_sesi'],
            'jam_mulai' => $validated['jam_mulai'] . ':00',
            'jam_selesai' => $validated['jam_selesai'] . ':00',
            'aktif' => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'Master sesi ujian berhasil ditambahkan.');
    }

    public function updateSesi(Request $request, TaSesi $sesi): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'urutan' => ['required', 'integer', 'min:1', 'max:24', Rule::unique('ta_sesis', 'urutan')->ignore($sesi->id)],
            'nama_sesi' => ['required', 'string', 'max:80'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $sesi->update([
            'urutan' => (int) $validated['urutan'],
            'nama_sesi' => $validated['nama_sesi'],
            'jam_mulai' => $validated['jam_mulai'] . ':00',
            'jam_selesai' => $validated['jam_selesai'] . ':00',
            'aktif' => $request->boolean('aktif'),
        ]);

        return back()->with('success', 'Data sesi ujian berhasil diperbarui.');
    }

    public function destroySesi(Request $request, TaSesi $sesi): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);
        $sesi->delete();

        return back()->with('success', 'Sesi ujian berhasil dihapus.');
    }

    public function bidangIndex(Request $request)
    {
        abort_unless($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user()), 403);

        $bidangs = TaBidangKeahlian::query()->orderBy('nama_bidang')->get();

        return view('tugas_akhir.master.bidang', [
            'bidangs' => $bidangs,
            'stats' => [
                'total' => $bidangs->count(),
                'aktif' => $bidangs->where('aktif', true)->count(),
                'nonaktif' => $bidangs->where('aktif', false)->count(),
            ],
        ]);
    }

    public function storeBidang(Request $request): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'kode' => ['nullable', 'string', 'max:30'],
            'nama_bidang' => ['required', 'string', 'max:120', 'unique:ta_bidang_keahlians,nama_bidang'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        TaBidangKeahlian::query()->create([
            'kode' => $validated['kode'] ?? null,
            'nama_bidang' => $validated['nama_bidang'],
            'aktif' => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'Kelompok bidang keahlian berhasil ditambahkan.');
    }

    public function updateBidang(Request $request, TaBidangKeahlian $bidang): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'kode' => ['nullable', 'string', 'max:30'],
            'nama_bidang' => ['required', 'string', 'max:120', Rule::unique('ta_bidang_keahlians', 'nama_bidang')->ignore($bidang->id)],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $bidang->update([
            'kode' => $validated['kode'] ?? null,
            'nama_bidang' => $validated['nama_bidang'],
            'aktif' => $request->boolean('aktif'),
        ]);

        return back()->with('success', 'Data bidang keahlian berhasil diperbarui.');
    }

    public function destroyBidang(Request $request, TaBidangKeahlian $bidang): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);
        $bidang->delete();

        return back()->with('success', 'Bidang keahlian berhasil dihapus.');
    }
}
