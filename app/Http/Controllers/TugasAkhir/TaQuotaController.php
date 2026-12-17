<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Exports\TugasAkhir\TaDosenQuotaExport;
use App\Http\Controllers\Controller;
use App\Models\Dosen\Dosen;
use App\Services\TugasAkhir\TaContextService;
use App\Services\TugasAkhir\TaQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaQuotaController extends Controller
{
    public function __construct(
        private readonly TaContextService $context,
        private readonly TaQuotaService $quota
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isManager = $this->context->isAdmin($user)
            || $this->context->isKaprodi($user)
            || $this->context->isKoordinator($user)
            || $this->context->isDosen($user);
        abort_unless($isManager, 403);

        $ctx = $this->context->resolve($request);
        $semester = $ctx['semester'];
        $lecturerLoads = $this->quota->getLecturerLoads($semester);
        $allLecturers = Dosen::query()->where('aktif', true)->orderBy('nama_dosen')->get();

        $stats = [
            'total_dosen' => $lecturerLoads->count(),
            'total_p1' => $lecturerLoads->sum('p1_sempro'),
            'kuota_penuh' => $lecturerLoads->filter(fn ($row) => $row['p1_sempro'] >= $row['max_p1_quota'])->count(),
            'total_pengujian' => $lecturerLoads->sum(fn ($row) => $row['penguji_sempro'] + $row['penguji_sidang']),
        ];

        return view('tugas_akhir.quota.index', [
            'ctx' => $ctx,
            'stats' => $stats,
            'lecturerLoads' => $lecturerLoads,
            'allLecturers' => $allLecturers,
        ]);
    }

    public function override(Request $request): RedirectResponse
    {
        abort_unless($this->context->isSuperAdmin($request->user()), 403);
        $semester = $this->context->activeSemester();
        abort_unless($semester, 422);

        $validated = $request->validate([
            'dosen_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'max_p1_quota' => ['required', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $this->quota->overrideQuota(
            $validated['dosen_id'],
            $semester->id,
            (int) $validated['max_p1_quota'],
            $validated['notes'] ?? null,
            $request->user()->id
        );

        return back()->with('success', 'Kuota P1 dosen berhasil diperbarui.');
    }

    public function exportExcel(): BinaryFileResponse
    {
        $semester = $this->context->activeSemester();

        return Excel::download(
            new TaDosenQuotaExport($semester, $this->quota),
            'rekap-kuota-beban-dosen-' . date('Ymd-His') . '.xlsx'
        );
    }

    public function exportPdf()
    {
        $semester = $this->context->activeSemester();
        $rows = (new TaDosenQuotaExport($semester, $this->quota))->collection();

        return view('tugas_akhir.partials.export_pdf', [
            'title' => 'Rekap Kuota & Beban Dosen Tugas Akhir',
            'semester' => $semester,
            'headings' => ['NIDN', 'Nama Dosen', 'P1 Sempro', 'Kuota Maks', 'P2 Sempro', 'PU Sempro', 'Bimb. Semhas', 'Bimb. Sidang', 'PU Sidang'],
            'rows' => $rows->map(fn ($r) => [
                $r['nidn'], $r['nama_dosen'], $r['p1_sempro'], $r['max_p1_quota'],
                $r['p2_sempro'], $r['penguji_sempro'], $r['bimbingan_semhas'],
                $r['bimbingan_sidang'], $r['penguji_sidang'],
            ]),
        ]);
    }
}
