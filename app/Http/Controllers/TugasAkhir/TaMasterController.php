<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Http\Controllers\Controller;
use App\Models\TugasAkhir\TaRuangan;
use App\Models\TugasAkhir\TaSesi;
use App\Services\TugasAkhir\TaContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaMasterController extends Controller
{
    public function __construct(private readonly TaContextService $context)
    {
    }

    public function index(Request $request)
    {
        abort_unless($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user()), 403);

        $ruangans = TaRuangan::query()->orderBy('nama_ruangan')->get();
        $sesis = TaSesi::query()->orderBy('urutan')->get();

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
        ]);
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
}
