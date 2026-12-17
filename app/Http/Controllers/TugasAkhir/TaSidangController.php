<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Exports\TugasAkhir\TaSidangExport;
use App\Http\Controllers\Controller;
use App\Models\Dosen\Dosen;
use App\Models\TugasAkhir\TaPenilaian;
use App\Models\TugasAkhir\TaSemhas;
use App\Models\TugasAkhir\TaSempro;
use App\Models\TugasAkhir\TaSidang;
use App\Services\TugasAkhir\TaContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaSidangController extends Controller
{
    public function __construct(private readonly TaContextService $context)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isManager = $this->context->isAdmin($user)
            || $this->context->isKaprodi($user)
            || $this->context->isKoordinator($user)
            || $this->context->isDosen($user);

        return redirect()->route($isManager ? 'ta.sidang.admin' : 'ta.sidang.student');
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

        $mySidang = null;
        if ($viewMode === 'student' && $ctx['mahasiswa'] && $semester) {
            $mySidang = TaSidang::query()
                ->with(['mahasiswa', 'p1', 'p2', 'penguji', 'penilaians.evaluator', 'actor'])
                ->where('semester_id', $semester->id)
                ->where('mahasiswa_registrasi_id', $ctx['mahasiswa']->id_registrasi_mahasiswa)
                ->first();
        }

        $isManager = $this->context->isAdmin($user)
            || $this->context->isKaprodi($user)
            || $this->context->isKoordinator($user)
            || $this->context->isDosen($user);

        $statusFilter = $request->query('status');
        $searchFilter = $request->query('search');
        $applications = collect();
        $stats = [
            'total' => 0,
            'menunggu_acc' => 0,
            'siap_ujian' => 0,
            'selesai' => 0,
        ];
        $allLecturers = Dosen::query()->where('aktif', true)->orderBy('nama_dosen')->get();

        if ($viewMode === 'admin' && $isManager && $semester) {
            $baseQuery = TaSidang::query()->where('semester_id', $semester->id);

            if (! $this->context->isAdmin($user) && ! $this->context->isKaprodi($user) && $ctx['dosen']) {
                $dosenId = $ctx['dosen']->id_dosen;
                $baseQuery->where(fn ($q) => $q->where('p1_id', $dosenId)->orWhere('p2_id', $dosenId)->orWhere('penguji_id', $dosenId));
            }

            $allForStats = (clone $baseQuery)->get();
            $stats = [
                'total' => $allForStats->count(),
                'menunggu_acc' => $allForStats->whereIn('status', ['pengajuan_awal', 'menunggu_acc_pembimbing', 'menunggu_verifikasi_admin'])->count(),
                'siap_ujian' => $allForStats->whereIn('status', ['siap_ujian', 'pasca_ujian'])->count(),
                'selesai' => $allForStats->where('status', 'selesai')->count(),
            ];

            $applications = (clone $baseQuery)
                ->with(['mahasiswa', 'p1', 'p2', 'penguji', 'penilaians', 'actor'])
                ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
                ->when($searchFilter, function ($q) use ($searchFilter) {
                    $term = '%' . $searchFilter . '%';
                    $q->where(function ($sub) use ($term) {
                        $sub->where('judul', 'like', $term)
                            ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama_mahasiswa', 'like', $term)->orWhere('nim', 'like', $term));
                    });
                })
                ->latest()
                ->get();
        }

        return view('tugas_akhir.sidang.index', [
            'viewMode' => $viewMode,
            'ctx' => $ctx,
            'mySidang' => $mySidang,
            'isManager' => $isManager,
            'applications' => $applications,
            'stats' => $stats,
            'allLecturers' => $allLecturers,
            'statusFilter' => $statusFilter,
            'searchFilter' => $searchFilter,
        ]);
    }

    public function storeInitial(Request $request): RedirectResponse
    {
        $ctx = $this->context->resolve($request);
        $semester = $ctx['semester'];
        abort_unless($semester && $ctx['mahasiswa'], 403, 'Profil mahasiswa atau semester aktif tidak ditemukan.');

        $request->validate([
            'judul' => ['required', 'string', 'max:500'],
            'ss_semhas' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bukti_artikel' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'draft_ta' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $semhas = TaSemhas::query()
            ->where('semester_id', $semester->id)
            ->where('mahasiswa_registrasi_id', $ctx['mahasiswa']->id_registrasi_mahasiswa)
            ->first();
        $sempro = TaSempro::query()
            ->where('semester_id', $semester->id)
            ->where('mahasiswa_registrasi_id', $ctx['mahasiswa']->id_registrasi_mahasiswa)
            ->first();

        $sidang = TaSidang::query()->firstOrNew([
            'semester_id' => $semester->id,
            'mahasiswa_registrasi_id' => $ctx['mahasiswa']->id_registrasi_mahasiswa,
        ]);

        $isNew = ! $sidang->exists;
        if ($isNew) {
            $sidang->ta_semhas_id = $semhas?->id;
            $sidang->p1_id = $semhas?->p1_id ?? $sempro?->p1_id;
            $sidang->p2_id = $semhas?->p2_id ?? $sempro?->p2_id;
            $sidang->penguji_id = $sempro?->penguji_id;
            $sidang->status = 'menunggu_acc_pembimbing';
        }
        $sidang->save();

        $dir = "tugas-akhir/sidang/{$sidang->id}";
        $ssSemhas = $this->context->storeFile($request->file('ss_semhas'), $dir, $sidang->ss_semhas_path);
        $buktiArtikel = $this->context->storeFile($request->file('bukti_artikel'), $dir, $sidang->bukti_artikel_path);
        $draftTa = $this->context->storeFile($request->file('draft_ta'), $dir, $sidang->draft_ta_path);

        $sidang->update(array_merge([
            'judul' => $request->input('judul'),
            'ss_semhas_path' => $ssSemhas,
            'bukti_artikel_path' => $buktiArtikel,
            'draft_ta_path' => $draftTa,
        ], $this->context->auditFields($request, $isNew)));

        return back()->with('success', 'Berkas awal Sidang Tugas Akhir berhasil diunggah.');
    }

    public function approveInitial(Request $request, TaSidang $sidang): RedirectResponse
    {
        $role = $this->resolvePanelRole($request, $sidang, ['P1', 'P2']);

        $updates = ['updated_by' => $request->user()->id];
        if ($role === 'P1' || $this->context->isSuperAdmin($request->user())) {
            $updates['acc_awal_p1'] = true;
            $updates['acc_awal_p1_at'] = now();
            $updates['acc_awal_p1_by'] = $request->user()->id;
        }
        if ($role === 'P2' || $this->context->isSuperAdmin($request->user())) {
            $updates['acc_awal_p2'] = true;
            $updates['acc_awal_p2_at'] = now();
            $updates['acc_awal_p2_by'] = $request->user()->id;
        }

        $sidang->update($updates);
        $sidang->refresh();

        if ($sidang->isInitialApproved() && in_array($sidang->status, ['pengajuan_awal', 'menunggu_acc_pembimbing'], true)) {
            $sidang->update(['status' => 'menunggu_verifikasi_admin']);
        }

        return back()->with('success', 'ACC Awal Sidang TA berhasil dicatat.');
    }

    public function adminVerifyAndSchedule(Request $request, TaSidang $sidang): RedirectResponse
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:500'],
            'p1_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'p2_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'penguji_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'nomor_sk' => ['nullable', 'string', 'max:120'],
            'tanggal_ujian' => ['required', 'date'],
            'waktu_ujian' => ['required', 'date_format:H:i'],
            'ruangan_ujian' => ['required', 'string', 'max:120'],
        ]);

        if ($validated['p1_id'] === $validated['p2_id'] || in_array($validated['penguji_id'], [$validated['p1_id'], $validated['p2_id']], true)) {
            return back()->with('error', 'P1, P2, dan Penguji harus merupakan dosen yang berbeda.');
        }

        $sidang->update([
            'judul' => $validated['judul'],
            'p1_id' => $validated['p1_id'],
            'p2_id' => $validated['p2_id'],
            'penguji_id' => $validated['penguji_id'],
            'nomor_sk' => $validated['nomor_sk'] ?: ($sidang->nomor_sk ?: 'SK-TA/' . date('Y') . '/' . str_pad((string) $sidang->id, 4, '0', STR_PAD_LEFT)),
            'verifikasi_admin' => true,
            'verifikasi_admin_at' => now(),
            'verifikasi_admin_by' => $request->user()->id,
            'tanggal_ujian' => $validated['tanggal_ujian'],
            'waktu_ujian' => $validated['waktu_ujian'],
            'ruangan_ujian' => $validated['ruangan_ujian'],
            'status' => 'siap_ujian',
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Data SK diperbarui, jadwal & ruangan ditetapkan. Status: Siap Ujian.');
    }

    public function storeScore(Request $request, TaSidang $sidang): RedirectResponse
    {
        $role = $this->resolvePanelRole($request, $sidang, ['P1', 'P2', 'PU']);

        $validated = $request->validate([
            'nilai' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $evaluatorId = match ($role) {
            'P1' => $sidang->p1_id,
            'P2' => $sidang->p2_id,
            'PU' => $sidang->penguji_id,
            default => null,
        };

        TaPenilaian::query()->updateOrCreate(
            [
                'stage' => 'sidang_ta',
                'stage_record_id' => $sidang->id,
                'evaluator_role' => $role,
            ],
            [
                'evaluator_id' => $evaluatorId,
                'nilai' => $validated['nilai'],
                'catatan' => $validated['catatan'] ?? null,
                'updated_by' => $request->user()->id,
            ]
        );

        if ($sidang->status === 'siap_ujian') {
            $sidang->update(['status' => 'pasca_ujian', 'updated_by' => $request->user()->id]);
        }

        return back()->with('success', "Nilai Sidang TA ({$role}) berhasil disimpan.");
    }

    public function uploadFinalDocs(Request $request, TaSidang $sidang): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $sidang->mahasiswa_registrasi_id);

        $request->validate([
            'luaran_ta' => ['nullable', 'file', 'mimes:pdf,zip,jpg,jpeg,png', 'max:15360'],
            'final_ta_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:25600'],
            'kartu_puas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $updates = $this->context->auditFields($request);
        $dir = "tugas-akhir/sidang/{$sidang->id}";

        if ($request->hasFile('luaran_ta')) {
            $updates['luaran_ta_path'] = $this->context->storeFile($request->file('luaran_ta'), $dir, $sidang->luaran_ta_path);
        }
        if ($request->hasFile('final_ta_pdf')) {
            $updates['final_ta_pdf_path'] = $this->context->storeFile($request->file('final_ta_pdf'), $dir, $sidang->final_ta_pdf_path);
        }
        if ($request->hasFile('kartu_puas')) {
            $updates['kartu_puas_path'] = $this->context->storeFile($request->file('kartu_puas'), $dir, $sidang->kartu_puas_path);
        }

        if ($sidang->status === 'siap_ujian') {
            $updates['status'] = 'pasca_ujian';
        }

        $sidang->update($updates);

        return back()->with('success', 'Berkas penyelesaian Sidang Tugas Akhir berhasil diunggah.');
    }

    public function approveFinal(Request $request, TaSidang $sidang): RedirectResponse
    {
        $role = $this->resolvePanelRole($request, $sidang, ['P1', 'P2', 'PU']);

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

        $sidang->update($updates);
        $sidang->refresh();

        if ($sidang->isFinalApproved()) {
            $sidang->update(['status' => 'selesai']);
        }

        return back()->with('success', 'ACC Akhir Sidang TA berhasil disimpan.');
    }

    public function downloadTemplate(Request $request, TaSidang $sidang, string $type)
    {
        abort_unless(in_array($type, ['berita-acara', 'nilai-sidang', 'permintaan-revisi', 'pernyataan-kesediaan', 'sk'], true), 404);
        $sidang->load(['mahasiswa', 'semester', 'p1', 'p2', 'penguji', 'penilaians.evaluator']);

        return view('tugas_akhir.sidang.print', [
            'sidang' => $sidang,
            'type' => $type,
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $semester = $this->context->activeSemester();

        return Excel::download(
            new TaSidangExport($semester?->id, $request->query('status'), $request->query('search')),
            'rekap-sidang-ta-' . date('Ymd-His') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $semester = $this->context->activeSemester();
        $rows = (new TaSidangExport($semester?->id, $request->query('status'), $request->query('search')))->collection();

        return view('tugas_akhir.partials.export_pdf', [
            'title' => 'Rekap Sidang Tugas Akhir / Skripsi',
            'semester' => $semester,
            'headings' => ['ID', 'NIM', 'Mahasiswa', 'Judul', 'P1', 'P2', 'Penguji', 'Tanggal/Ruang', 'Rata Nilai', 'Status'],
            'rows' => $rows->map(fn ($r) => [
                $r['sidang_id'], $r['nim'], $r['nama_mahasiswa'], $r['judul'],
                $r['p1_nama'], $r['p2_nama'], $r['penguji_nama'],
                trim(($r['tanggal_ujian'] ?? '-') . ' ' . ($r['ruangan_ujian'] ?? '')),
                $r['rata_nilai_sidang'], $r['status'],
            ]),
        ]);
    }

    private function authorizeStudentOrActAs(Request $request, string $mahasiswaId): void
    {
        $ctx = $this->context->resolve($request);
        if ($ctx['mahasiswa'] && $ctx['mahasiswa']->id_registrasi_mahasiswa === $mahasiswaId) {
            return;
        }
        abort(403, 'Anda tidak memiliki akses untuk mengelola data mahasiswa ini.');
    }

    private function resolvePanelRole(Request $request, TaSidang $sidang, array $allowed): string
    {
        if ($this->context->isSuperAdmin($request->user())) {
            return $request->input('evaluator_role', $allowed[0]);
        }

        $dosen = $this->context->dosenForUser($request->user());
        abort_unless($dosen, 403, 'Profil dosen tidak ditemukan.');

        if (in_array('P1', $allowed, true) && $sidang->p1_id === $dosen->id_dosen) {
            return 'P1';
        }
        if (in_array('P2', $allowed, true) && $sidang->p2_id === $dosen->id_dosen) {
            return 'P2';
        }
        if (in_array('PU', $allowed, true) && $sidang->penguji_id === $dosen->id_dosen) {
            return 'PU';
        }

        abort(403, 'Anda bukan panel dosen yang berwenang pada tahap ini.');
    }
}
