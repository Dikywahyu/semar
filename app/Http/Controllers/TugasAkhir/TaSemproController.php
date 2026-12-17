<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Exports\TugasAkhir\TaDosenQuotaExport;
use App\Exports\TugasAkhir\TaSemproExport;
use App\Exports\TugasAkhir\TaSemproPlottingTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\TugasAkhir\TaSemproPlottingImport;
use App\Models\Dosen\Dosen;
use App\Models\Mahasiswa\MahasiswaRegistrasi;
use App\Models\TugasAkhir\TaPenilaian;
use App\Models\TugasAkhir\TaSempro;
use App\Services\TugasAkhir\TaContextService;
use App\Services\TugasAkhir\TaQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaSemproController extends Controller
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

        return redirect()->route($isManager ? 'ta.sempro.admin' : 'ta.sempro.student');
    }

    public function studentIndex(Request $request)
    {
        return $this->renderView($request, 'student');
    }

    public function adminIndex(Request $request)
    {
        $user = $request->user();
        $isManager = $this->context->isAdmin($user)
            || $this->context->isKaprodi($user)
            || $this->context->isKoordinator($user)
            || $this->context->isDosen($user);
        abort_unless($isManager, 403);

        return $this->renderView($request, 'admin');
    }

    private function renderView(Request $request, string $viewMode)
    {
        $ctx = $this->context->resolve($request);
        $semester = $ctx['semester'];
        $user = $ctx['user'];

        $mySempro = null;
        if ($viewMode === 'student' && $ctx['mahasiswa'] && $semester) {
            $mySempro = TaSempro::query()
                ->with(['mahasiswa', 'p1', 'p2', 'penguji', 'penilaiansPelaksanaan.evaluator', 'penilaiansKomprehensif.evaluator', 'actor', 'updater'])
                ->where('semester_id', $semester->id)
                ->where('mahasiswa_registrasi_id', $ctx['mahasiswa']->id_registrasi_mahasiswa)
                ->first();
        }

        $availableP1 = $this->quota->getAvailableP1Lecturers($semester);

        $isManager = $this->context->isAdmin($user)
            || $this->context->isKaprodi($user)
            || $this->context->isKoordinator($user)
            || $this->context->isDosen($user);

        $statusFilter = $request->query('status');
        $searchFilter = $request->query('search');

        $applications = collect();
        $stats = [
            'total' => 0,
            'menunggu_plotting' => 0,
            'siap_terjadwal' => 0,
            'selesai' => 0,
        ];
        $lecturerLoads = collect();
        $allLecturers = Dosen::query()->where('aktif', true)->orderBy('nama_dosen')->get();
        $allStudents = collect();

        if ($viewMode === 'admin' && $isManager && $semester) {
            $baseQuery = TaSempro::query()->where('semester_id', $semester->id);

            // Dosen biasa (bukan Admin/Kaprodi) hanya melihat mahasiswa bimbingan/ujiannya
            if (! $this->context->isAdmin($user) && ! $this->context->isKaprodi($user) && $ctx['dosen']) {
                $dosenId = $ctx['dosen']->id_dosen;
                $baseQuery->where(fn ($q) => $q->where('p1_id', $dosenId)->orWhere('p2_id', $dosenId)->orWhere('penguji_id', $dosenId));
            }

            $allForStats = (clone $baseQuery)->get();
            $stats = [
                'total' => $allForStats->count(),
                'menunggu_plotting' => $allForStats->whereIn('status', ['pengajuan_awal', 'menunggu_plotting'])->count(),
                'siap_terjadwal' => $allForStats->whereIn('status', ['sk_terbit', 'menunggu_acc_konsultasi', 'siap_jadwal', 'terjadwal', 'pasca_ujian'])->count(),
                'selesai' => $allForStats->where('status', 'selesai')->count(),
            ];

            $applications = (clone $baseQuery)
                ->with(['mahasiswa', 'p1', 'p2', 'penguji', 'penilaiansPelaksanaan', 'penilaiansKomprehensif', 'actor'])
                ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
                ->when($searchFilter, function ($q) use ($searchFilter) {
                    $term = '%' . $searchFilter . '%';
                    $q->where(function ($sub) use ($term) {
                        $sub->where('tema_keahlian', 'like', $term)
                            ->orWhere('judul', 'like', $term)
                            ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama_mahasiswa', 'like', $term)->orWhere('nim', 'like', $term));
                    });
                })
                ->latest()
                ->get();

            $lecturerLoads = $this->quota->getLecturerLoads($semester);

            if ($this->context->isSuperAdmin($user) || $this->context->isKaprodi($user)) {
                $allStudents = MahasiswaRegistrasi::query()->orderBy('nama_mahasiswa')->get();
            }
        }

        return view('tugas_akhir.sempro.index', [
            'viewMode' => $viewMode,
            'ctx' => $ctx,
            'mySempro' => $mySempro,
            'availableP1' => $availableP1,
            'isManager' => $isManager,
            'applications' => $applications,
            'stats' => $stats,
            'lecturerLoads' => $lecturerLoads,
            'allLecturers' => $allLecturers,
            'allStudents' => $allStudents,
            'statusFilter' => $statusFilter,
            'searchFilter' => $searchFilter,
        ]);
    }

    public function storeProposal(Request $request): RedirectResponse
    {
        $ctx = $this->context->resolve($request);
        $semester = $ctx['semester'];
        abort_unless($semester && $ctx['mahasiswa'], 403, 'Profil mahasiswa atau semester aktif tidak ditemukan.');

        $validated = $request->validate([
            'tema_keahlian' => ['required', 'string', 'max:255'],
            'judul' => ['nullable', 'string', 'max:500'],
            'p1_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
        ]);

        $exists = TaSempro::query()
            ->where('semester_id', $semester->id)
            ->where('mahasiswa_registrasi_id', $ctx['mahasiswa']->id_registrasi_mahasiswa)
            ->exists();

        if ($exists) {
            return back()->with('error', 'Pengajuan Sempro untuk semester aktif sudah ada.');
        }

        if (! $this->context->isSuperAdmin($ctx['user']) && ! $this->quota->hasAvailableP1Quota($validated['p1_id'], $semester->id)) {
            return back()->with('error', 'Kuota Pembimbing 1 dosen tersebut sudah penuh.');
        }

        TaSempro::query()->create(array_merge([
            'mahasiswa_registrasi_id' => $ctx['mahasiswa']->id_registrasi_mahasiswa,
            'semester_id' => $semester->id,
            'tema_keahlian' => $validated['tema_keahlian'],
            'judul' => $validated['judul'] ?? null,
            'p1_id' => $validated['p1_id'],
            'status' => 'menunggu_plotting',
        ], $this->context->auditFields($request, true)));

        return back()->with('success', 'Pengajuan Sempro berhasil disimpan.');
    }

    public function plotPanel(Request $request, TaSempro $sempro): RedirectResponse
    {
        abort_unless($this->context->isKaprodi($request->user()) || $this->context->isSuperAdmin($request->user()), 403);

        $validated = $request->validate([
            'p1_id' => ['nullable', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'p2_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'penguji_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'nomor_sk' => ['nullable', 'string', 'max:120'],
        ]);

        $p1Id = $validated['p1_id'] ?? $sempro->p1_id;
        if ($validated['p2_id'] === $p1Id || in_array($validated['penguji_id'], [$p1Id, $validated['p2_id']], true)) {
            return back()->with('error', 'P1, P2, dan Penguji harus merupakan dosen yang berbeda.');
        }

        $sempro->update([
            'p1_id' => $p1Id,
            'p2_id' => $validated['p2_id'],
            'penguji_id' => $validated['penguji_id'],
            'nomor_sk' => $validated['nomor_sk'] ?: ($sempro->nomor_sk ?: 'SK-SEMPRO/' . date('Y') . '/' . str_pad((string) $sempro->id, 4, '0', STR_PAD_LEFT)),
            'sk_terbit_at' => $sempro->sk_terbit_at ?? now(),
            'status' => in_array($sempro->status, ['pengajuan_awal', 'menunggu_plotting'], true) ? 'sk_terbit' : $sempro->status,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Plotting P2, Penguji, dan SK Sempro berhasil disimpan.');
    }

    public function overrideQuota(Request $request): RedirectResponse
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

    public function importPlotting(Request $request): RedirectResponse
    {
        abort_unless($this->context->isKaprodi($request->user()) || $this->context->isSuperAdmin($request->user()), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $semester = $this->context->activeSemester();
        Excel::import(new TaSemproPlottingImport($semester?->id, $request->user()->id), $request->file('file'));

        return back()->with('success', 'Import plotting P2 dan Penguji Sempro berhasil.');
    }

    public function downloadPlottingTemplate(Request $request): BinaryFileResponse
    {
        abort_unless($this->context->isKaprodi($request->user()) || $this->context->isSuperAdmin($request->user()), 403);
        $semester = $this->context->activeSemester();

        return Excel::download(
            new TaSemproPlottingTemplateExport($semester?->id),
            'template-plotting-sempro-' . date('Ymd-His') . '.xlsx'
        );
    }

    public function uploadConsultation(Request $request, TaSempro $sempro): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $sempro->mahasiswa_registrasi_id);

        $request->validate([
            'kartu_konsultasi' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'judul' => ['nullable', 'string', 'max:500'],
        ]);

        $path = $this->context->storeFile($request->file('kartu_konsultasi'), "tugas-akhir/sempro/{$sempro->id}", $sempro->kartu_konsultasi_path);

        $sempro->update(array_merge([
            'kartu_konsultasi_path' => $path,
            'judul' => $request->input('judul') ?: $sempro->judul,
            'status' => 'menunggu_acc_konsultasi',
        ], $this->context->auditFields($request)));

        return back()->with('success', 'Kartu konsultasi (Bab 1-3) berhasil diunggah.');
    }

    public function approveConsultation(Request $request, TaSempro $sempro): RedirectResponse
    {
        $role = $this->resolvePanelRole($request, $sempro, ['P1', 'P2']);

        $updates = ['updated_by' => $request->user()->id];
        if ($role === 'P1' || $this->context->isSuperAdmin($request->user())) {
            $updates['acc_konsultasi_p1'] = true;
            $updates['acc_konsultasi_p1_at'] = now();
            $updates['acc_konsultasi_p1_by'] = $request->user()->id;
        }
        if ($role === 'P2' || $this->context->isSuperAdmin($request->user())) {
            $updates['acc_konsultasi_p2'] = true;
            $updates['acc_konsultasi_p2_at'] = now();
            $updates['acc_konsultasi_p2_by'] = $request->user()->id;
        }

        $sempro->update($updates);
        $sempro->refresh();

        if ($sempro->isConsultationApproved() && $sempro->status === 'menunggu_acc_konsultasi') {
            $sempro->update(['status' => 'siap_jadwal']);
        }

        return back()->with('success', 'ACC Kartu Konsultasi Sempro berhasil dicatat.');
    }

    public function proposeSchedule(Request $request, TaSempro $sempro): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $sempro->mahasiswa_registrasi_id);

        $validated = $request->validate([
            'tanggal_ujian_usulan' => ['required', 'date'],
            'waktu_ujian_usulan' => ['nullable', 'date_format:H:i'],
        ]);

        $sempro->update(array_merge([
            'tanggal_ujian_usulan' => $validated['tanggal_ujian_usulan'],
            'waktu_ujian_usulan' => $validated['waktu_ujian_usulan'] ?? null,
        ], $this->context->auditFields($request)));

        return back()->with('success', 'Usulan tanggal ujian Sempro berhasil disimpan.');
    }

    public function setScheduleRoom(Request $request, TaSempro $sempro): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'tanggal_ujian' => ['required', 'date'],
            'waktu_ujian' => ['required', 'date_format:H:i'],
            'ruangan_ujian' => ['required', 'string', 'max:120'],
        ]);

        $sempro->update([
            'tanggal_ujian' => $validated['tanggal_ujian'],
            'waktu_ujian' => $validated['waktu_ujian'],
            'ruangan_ujian' => $validated['ruangan_ujian'],
            'undangan_terbit_at' => now(),
            'status' => 'terjadwal',
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Ruangan & jadwal ujian Sempro ditetapkan. Undangan Ujian siap dicetak.');
    }

    public function storeScore(Request $request, TaSempro $sempro): RedirectResponse
    {
        $role = $this->resolvePanelRole($request, $sempro, ['P1', 'P2', 'PU']);

        $validated = $request->validate([
            'nilai_pelaksanaan' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_komprehensif' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $dosen = $this->context->dosenForUser($request->user());
        $evaluatorId = match ($role) {
            'P1' => $sempro->p1_id,
            'P2' => $sempro->p2_id,
            'PU' => $sempro->penguji_id,
            default => $dosen?->id_dosen,
        };

        foreach ([
            'sempro_pelaksanaan' => $validated['nilai_pelaksanaan'],
            'sempro_komprehensif' => $validated['nilai_komprehensif'],
        ] as $stage => $nilai) {
            TaPenilaian::query()->updateOrCreate(
                [
                    'stage' => $stage,
                    'stage_record_id' => $sempro->id,
                    'evaluator_role' => $role,
                ],
                [
                    'evaluator_id' => $evaluatorId,
                    'nilai' => $nilai,
                    'catatan' => $validated['catatan'] ?? null,
                    'updated_by' => $request->user()->id,
                ]
            );
        }

        if (in_array($sempro->status, ['terjadwal', 'siap_jadwal', 'sk_terbit'], true)) {
            $sempro->update(['status' => 'pasca_ujian', 'updated_by' => $request->user()->id]);
        }

        return back()->with('success', "Nilai Pelaksanaan Sempro & Komprehensif ({$role}) berhasil disimpan.");
    }

    public function uploadFinalDocs(Request $request, TaSempro $sempro): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $sempro->mahasiswa_registrasi_id);

        $request->validate([
            'kesepakatan_bersama' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'draft_final' => ['nullable', 'file', 'mimes:pdf', 'max:15360'],
            'kartu_puas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $updates = $this->context->auditFields($request);
        $dir = "tugas-akhir/sempro/{$sempro->id}";

        if ($request->hasFile('kesepakatan_bersama')) {
            $updates['kesepakatan_bersama_path'] = $this->context->storeFile($request->file('kesepakatan_bersama'), $dir, $sempro->kesepakatan_bersama_path);
        }
        if ($request->hasFile('draft_final')) {
            $updates['draft_final_path'] = $this->context->storeFile($request->file('draft_final'), $dir, $sempro->draft_final_path);
        }
        if ($request->hasFile('kartu_puas')) {
            $updates['kartu_puas_path'] = $this->context->storeFile($request->file('kartu_puas'), $dir, $sempro->kartu_puas_path);
        }

        $sempro->update($updates);

        return back()->with('success', 'Berkas pasca-ujian Sempro berhasil diunggah.');
    }

    public function approveFinal(Request $request, TaSempro $sempro): RedirectResponse
    {
        $role = $this->resolvePanelRole($request, $sempro, ['P1', 'P2', 'PU']);

        $updates = ['updated_by' => $request->user()->id];
        if ($role === 'P1' || $this->context->isSuperAdmin($request->user())) {
            $updates['acc_akhir_p1'] = true;
            $updates['acc_akhir_p1_at'] = now();
            $updates['acc_akhir_p1_by'] = $request->user()->id;
        }
        if ($role === 'P2' || $this->context->isSuperAdmin($request->user())) {
            $updates['acc_akhir_p2'] = true;
            $updates['acc_akhir_p2_at'] = now();
            $updates['acc_akhir_p2_by'] = $request->user()->id;
        }
        if ($role === 'PU' || $this->context->isSuperAdmin($request->user())) {
            $updates['acc_akhir_pu'] = true;
            $updates['acc_akhir_pu_at'] = now();
            $updates['acc_akhir_pu_by'] = $request->user()->id;
        }

        $sempro->update($updates);
        $sempro->refresh();

        if ($sempro->isFinalApproved()) {
            $sempro->update(['status' => 'selesai']);
        }

        return back()->with('success', 'ACC Akhir Sempro berhasil disimpan.');
    }

    public function printDocument(Request $request, TaSempro $sempro, string $type)
    {
        abort_unless(in_array($type, ['sk', 'undangan', 'ba-sempro', 'ba-komprehensif'], true), 404);
        $sempro->load(['mahasiswa', 'semester', 'p1', 'p2', 'penguji', 'penilaiansPelaksanaan', 'penilaiansKomprehensif']);

        return view('tugas_akhir.sempro.print', [
            'sempro' => $sempro,
            'type' => $type,
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $semester = $this->context->activeSemester();

        return Excel::download(
            new TaSemproExport($semester?->id, $request->query('status'), $request->query('search')),
            'rekap-sempro-' . date('Ymd-His') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $semester = $this->context->activeSemester();
        $rows = (new TaSemproExport($semester?->id, $request->query('status'), $request->query('search')))->collection();

        return view('tugas_akhir.partials.export_pdf', [
            'title' => 'Rekap Seminar Proposal (Sempro)',
            'semester' => $semester,
            'headings' => ['ID', 'NIM', 'Mahasiswa', 'Tema Keahlian', 'P1', 'P2', 'Penguji', 'Tanggal/Ruang', 'Nilai Sempro', 'Nilai Kompre', 'Status'],
            'rows' => $rows->map(fn ($r) => [
                $r['sempro_id'], $r['nim'], $r['nama_mahasiswa'], $r['tema_keahlian'],
                $r['p1_nama'], $r['p2_nama'], $r['penguji_nama'],
                trim(($r['tanggal_ujian'] ?? '-') . ' ' . ($r['ruangan_ujian'] ?? '')),
                $r['rata_nilai_sempro'], $r['rata_nilai_kompre'], $r['status'],
            ]),
        ]);
    }

    public function exportQuotaExcel(): BinaryFileResponse
    {
        $semester = $this->context->activeSemester();

        return Excel::download(
            new TaDosenQuotaExport($semester, $this->quota),
            'rekap-kuota-dosen-' . date('Ymd-His') . '.xlsx'
        );
    }

    private function authorizeStudentOrActAs(Request $request, string $mahasiswaId): void
    {
        $ctx = $this->context->resolve($request);
        if ($ctx['mahasiswa'] && $ctx['mahasiswa']->id_registrasi_mahasiswa === $mahasiswaId) {
            return;
        }
        abort(403, 'Anda tidak memiliki akses untuk mengelola data mahasiswa ini.');
    }

    private function resolvePanelRole(Request $request, TaSempro $sempro, array $allowed): string
    {
        if ($this->context->isSuperAdmin($request->user())) {
            return $request->input('evaluator_role', $allowed[0]);
        }

        $dosen = $this->context->dosenForUser($request->user());
        abort_unless($dosen, 403, 'Profil dosen tidak ditemukan.');

        if (in_array('P1', $allowed, true) && $sempro->p1_id === $dosen->id_dosen) {
            return 'P1';
        }
        if (in_array('P2', $allowed, true) && $sempro->p2_id === $dosen->id_dosen) {
            return 'P2';
        }
        if (in_array('PU', $allowed, true) && $sempro->penguji_id === $dosen->id_dosen) {
            return 'PU';
        }

        abort(403, 'Anda bukan panel dosen yang berwenang pada tahap ini.');
    }
}
