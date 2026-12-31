<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Exports\TugasAkhir\TaDosenQuotaExport;
use App\Exports\TugasAkhir\TaSemproExport;
use App\Exports\TugasAkhir\TaSemproPlottingTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\TugasAkhir\Concerns\HasTaResponse;
use App\Imports\TugasAkhir\TaSemproPlottingImport;
use App\Models\Dosen\Dosen;
use App\Models\Mahasiswa\MahasiswaRegistrasi;
use App\Models\TugasAkhir\TaPenilaian;
use App\Models\TugasAkhir\TaSempro;
use App\Services\TugasAkhir\TaContextService;
use App\Services\TugasAkhir\TaQuotaService;
use App\Services\TugasAkhir\TaScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaSemproController extends Controller
{
    use HasTaResponse;
    public function __construct(
        private readonly TaContextService $context,
        private readonly TaQuotaService $quota,
        private readonly TaScheduleService $schedule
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

        $isStaffAdmin = $this->context->isAdmin($user)
            || $this->context->isKaprodi($user)
            || $this->context->isKoordinator($user);
        $isManager = $isStaffAdmin || $this->context->isDosen($user);
        $isDosenView = $viewMode === 'admin' && (
            (! $isStaffAdmin && $this->context->isDosen($user))
            || ($isStaffAdmin && $request->query('panel') === 'dosen')
        );
        $previewDosenId = $isStaffAdmin
            ? ($request->query('dosen_id') ?: $ctx['dosen']?->id_dosen)
            : $ctx['dosen']?->id_dosen;

        $statusFilter = $request->query('status');
        $searchFilter = $request->query('search');

        $applications = collect();
        $stats = [
            'total' => 0,
            'menunggu_plotting' => 0,
            'siap_terjadwal' => 0,
            'selesai' => 0,
        ];
        $dosenWidgets = [];
        $dosenReminders = collect();
        $roadmapSummary = [];
        $lecturerLoads = collect();
        $allLecturers = Dosen::query()->where('aktif', true)->orderBy('nama_dosen')->get();
        $allStudents = collect();

        if ($viewMode === 'admin' && $isManager && $semester) {
            $baseQuery = TaSempro::query()->where('semester_id', $semester->id);

            // Dosen (atau Admin/Kaprodi yang memilih dosen tertentu) hanya melihat mahasiswa bimbingan/ujiannya
            if ($isDosenView && $previewDosenId) {
                $baseQuery->where(fn ($q) => $q->where('p1_id', $previewDosenId)->orWhere('p2_id', $previewDosenId)->orWhere('penguji_id', $previewDosenId));
            } elseif (! $isStaffAdmin && $ctx['dosen']) {
                $dosenId = $ctx['dosen']->id_dosen;
                $baseQuery->where(fn ($q) => $q->where('p1_id', $dosenId)->orWhere('p2_id', $dosenId)->orWhere('penguji_id', $dosenId));
            }

            $allForStats = (clone $baseQuery)->with(['mahasiswa', 'penilaiansPelaksanaan', 'penilaiansKomprehensif'])->get();
            $stats = [
                'total' => $allForStats->count(),
                'menunggu_plotting' => $allForStats->whereIn('status', ['pengajuan_awal', 'menunggu_plotting'])->count(),
                'siap_terjadwal' => $allForStats->whereIn('status', ['sk_terbit', 'menunggu_acc_konsultasi', 'siap_jadwal', 'terjadwal', 'pasca_ujian'])->count(),
                'selesai' => $allForStats->where('status', 'selesai')->count(),
            ];
            $roadmapSummary = TaSempro::summarizeRoadmap($allForStats, (new TaSempro())->roadmapSteps());

            if ($isDosenView) {
                $dosenId = $previewDosenId;
                $needAcc = $allForStats->filter(function (TaSempro $item) use ($dosenId) {
                    if (! $dosenId) {
                        return ! $item->acc_konsultasi_p1 || ! $item->acc_konsultasi_p2;
                    }
                    $needKonsul = ($item->p1_id === $dosenId && ! $item->acc_konsultasi_p1)
                        || ($item->p2_id === $dosenId && ! $item->acc_konsultasi_p2);
                    $needFinal = in_array($item->status, ['terjadwal', 'pasca_ujian'], true) && (
                        ($item->p1_id === $dosenId && ! $item->acc_akhir_p1)
                        || ($item->p2_id === $dosenId && ! $item->acc_akhir_p2)
                        || ($item->penguji_id === $dosenId && ! $item->acc_akhir_pu)
                    );
                    return $needKonsul || $needFinal;
                })->count();

                $needScore = $allForStats->filter(function (TaSempro $item) use ($dosenId) {
                    if (! $item->tanggal_ujian) return false;
                    if (! $dosenId) {
                        return $item->penilaiansPelaksanaan->count() < 3 || $item->penilaiansKomprehensif->count() < 3;
                    }
                    $role = $item->p1_id === $dosenId ? 'P1' : ($item->p2_id === $dosenId ? 'P2' : ($item->penguji_id === $dosenId ? 'PU' : null));
                    if (! $role) return false;
                    $hasSempro = $item->penilaiansPelaksanaan->contains('evaluator_role', $role);
                    $hasKompre = $item->penilaiansKomprehensif->contains('evaluator_role', $role);
                    return ! $hasSempro || ! $hasKompre;
                })->count();

                $upcoming = $allForStats->filter(fn (TaSempro $i) => $i->tanggal_ujian && ($i->tanggal_ujian->isToday() || $i->tanggal_ujian->isFuture()))->count();

                $dosenWidgets = [
                    ['label' => 'Mahasiswa Anda', 'value' => $allForStats->count(), 'sublabel' => 'Sebagai Pembimbing / Penguji', 'icon' => 'ti ti-users', 'gradient' => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)'],
                    ['label' => 'Perlu ACC Anda', 'value' => $needAcc, 'sublabel' => 'Konsultasi / Pasca-Sempro', 'icon' => 'ti ti-check', 'gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'],
                    ['label' => 'Belum Dinilai', 'value' => $needScore, 'sublabel' => 'Nilai Sempro / Kompre', 'icon' => 'ti ti-clipboard-text', 'gradient' => 'linear-gradient(135deg, #dc2626 0%, #ef4444 100%)'],
                    ['label' => 'Jadwal Ujian', 'value' => $upcoming, 'sublabel' => 'Hari Ini & Mendatang', 'icon' => 'ti ti-calendar-time', 'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)'],
                ];

                $activeSessions = TaScheduleService::activeSessions();
                $dosenReminders = $allForStats
                    ->filter(fn (TaSempro $i) => (bool) $i->tanggal_ujian)
                    ->sortBy(fn (TaSempro $i) => [$i->tanggal_ujian->format('Y-m-d'), (int) ($i->sesi_ujian ?? 99)])
                    ->map(function (TaSempro $i) use ($dosenId, $activeSessions) {
                        $roles = [];
                        if ($dosenId && $i->p1_id === $dosenId) $roles[] = 'Pembimbing 1';
                        if ($dosenId && $i->p2_id === $dosenId) $roles[] = 'Pembimbing 2';
                        if ($dosenId && $i->penguji_id === $dosenId) $roles[] = 'Penguji';
                        $sesi = $activeSessions[$i->sesi_ujian] ?? null;
                        return [
                            'id' => $i->id,
                            'mahasiswa' => $i->mahasiswa?->nama_mahasiswa ?? '-',
                            'nim' => $i->mahasiswa?->nim ?? '-',
                            'tanggal' => $i->tanggal_ujian->format('d M Y'),
                            'is_today' => $i->tanggal_ujian->isToday(),
                            'is_past' => $i->tanggal_ujian->isPast() && ! $i->tanggal_ujian->isToday(),
                            'days_diff' => now()->startOfDay()->diffInDays($i->tanggal_ujian->copy()->startOfDay(), false),
                            'sesi' => $sesi ? $sesi['label'] : ($i->waktu_ujian ? substr((string) $i->waktu_ujian, 0, 5) : '-'),
                            'ruangan' => $i->ruangan_ujian ?: 'Belum ditetapkan',
                            'peran' => $roles ? implode(', ', $roles) : 'Panel Sempro',
                            'status' => $i->status,
                        ];
                    })->values();
            }

            $applications = (clone $baseQuery)
                ->with(['mahasiswa', 'p1', 'p2', 'penguji', 'penilaiansPelaksanaan', 'penilaiansKomprehensif', 'actor'])
                ->when($statusFilter && ! str_starts_with($statusFilter, 'step:'), fn ($q) => $q->where('status', $statusFilter))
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

            if ($statusFilter && str_starts_with($statusFilter, 'step:')) {
                $targetStep = (int) substr($statusFilter, 5);
                $applications = $applications->filter(fn (TaSempro $row) => TaSempro::activeRoadmapStepIndex($row) === $targetStep)->values();
            }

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
            'isStaffAdmin' => $isStaffAdmin,
            'isDosenView' => $isDosenView,
            'previewDosenId' => $previewDosenId,
            'dosenWidgets' => $dosenWidgets,
            'dosenReminders' => $dosenReminders,
            'roadmapSummary' => $roadmapSummary,
            'activeSessions' => TaScheduleService::activeSessions(),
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

        $matchedKompre = collect(TaScheduleService::activeKompreFields())
            ->first(fn (string $f) => strcasecmp($f, trim($validated['tema_keahlian'])) === 0);

        TaSempro::query()->create(array_merge([
            'mahasiswa_registrasi_id' => $ctx['mahasiswa']->id_registrasi_mahasiswa,
            'semester_id' => $semester->id,
            'tema_keahlian' => $validated['tema_keahlian'],
            'bidang_keahlian_kompre' => $matchedKompre,
            'judul' => $validated['judul'] ?? null,
            'p1_id' => $validated['p1_id'],
            'status' => 'menunggu_plotting',
        ], $this->context->auditFields($request, true)));

        return back()->with('success', 'Pengajuan Sempro berhasil disimpan.');
    }

    public function plotPanel(Request $request, TaSempro $sempro)
    {
        abort_unless($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user()), 403);

        $validated = $request->validate([
            'p1_id' => ['nullable', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'p2_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'penguji_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'nomor_sk' => ['nullable', 'string', 'max:120'],
        ]);

        $p1Id = $validated['p1_id'] ?: $sempro->p1_id;
        if ($validated['p2_id'] === $p1Id || in_array($validated['penguji_id'], [$p1Id, $validated['p2_id']], true)) {
            return $this->taError($request, 'P1, P2, dan Penguji harus merupakan dosen yang berbeda.');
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

        return $this->taSuccess($request, 'Plotting P1, P2, Penguji, dan SK Sempro berhasil disimpan.');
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
            'kartu_konsultasi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'transkrip' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'draft_proposal' => ['nullable', 'file', 'mimes:pdf', 'max:15360'],
            'krs' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'cek_plagiasi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'judul' => ['nullable', 'string', 'max:500'],
            'bidang_keahlian_kompre' => ['nullable', 'string', 'max:100'],
        ]);

        $dir = "tugas-akhir/sempro/{$sempro->id}";
        $updates = $this->context->auditFields($request);

        if ($request->filled('judul')) {
            $updates['judul'] = $request->input('judul');
        }
        if ($request->filled('bidang_keahlian_kompre')) {
            $updates['bidang_keahlian_kompre'] = $request->input('bidang_keahlian_kompre');
        }

        $fileMap = [
            'kartu_konsultasi' => 'kartu_konsultasi_path',
            'transkrip' => 'transkrip_path',
            'draft_proposal' => 'draft_proposal_path',
            'krs' => 'krs_path',
            'cek_plagiasi' => 'cek_plagiasi_path',
            'bukti_pembayaran' => 'bukti_pembayaran_path',
        ];

        $uploadedCols = [];
        foreach ($fileMap as $input => $column) {
            if ($request->hasFile($input)) {
                $updates[$column] = $this->context->storeFile($request->file($input), $dir, $sempro->{$column});
                $uploadedCols[] = $column;
            }
        }
        $updates = array_merge($updates, $this->context->clearRejectedReviews($sempro, $uploadedCols));

        if ($sempro->isConsultationApproved() && in_array($sempro->status, ['sk_terbit', 'menunggu_acc_konsultasi'], true)) {
            $updates['status'] = 'siap_jadwal';
        } elseif ($sempro->status === 'sk_terbit' && filled($sempro->p2_id) && filled($sempro->penguji_id)) {
            $updates['status'] = 'menunggu_acc_konsultasi';
        }

        $sempro->update($updates);

        return back()->with('success', 'Berkas pendaftaran Sempro berhasil disimpan.');
    }

    public function approveConsultation(Request $request, TaSempro $sempro)
    {
        $role = $this->resolvePanelRole($request, $sempro, ['P1', 'P2']);
        $cancel = $request->boolean('cancel');
        $targetRole = $request->input('target_role') ?: $request->input('evaluator_role');
        $isStaff = $this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user());

        $updates = ['updated_by' => $request->user()->id];
        if ($role === 'P1' || ($isStaff && ! $targetRole)) {
            $updates['acc_konsultasi_p1'] = ! $cancel;
            $updates['acc_konsultasi_p1_at'] = $cancel ? null : now();
            $updates['acc_konsultasi_p1_by'] = $cancel ? null : $request->user()->id;
        }
        if ($role === 'P2' || ($isStaff && ! $targetRole)) {
            $updates['acc_konsultasi_p2'] = ! $cancel;
            $updates['acc_konsultasi_p2_at'] = $cancel ? null : now();
            $updates['acc_konsultasi_p2_by'] = $cancel ? null : $request->user()->id;
        }

        $sempro->update($updates);
        $sempro->refresh();

        if (! $cancel && $sempro->isConsultationApproved() && in_array($sempro->status, ['sk_terbit', 'menunggu_acc_konsultasi'], true)) {
            $sempro->update(['status' => 'siap_jadwal']);
        } elseif ($cancel && ! $sempro->isConsultationApproved() && $sempro->status === 'siap_jadwal') {
            $sempro->update(['status' => 'menunggu_acc_konsultasi']);
        }

        return $this->taSuccess($request, $cancel ? 'ACC Konsultasi Sempro berhasil dibatalkan.' : 'ACC Pembimbing Sempro berhasil dicatat.');
    }

    public function proposeSchedule(Request $request, TaSempro $sempro): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $sempro->mahasiswa_registrasi_id);

        if (! $sempro->isConsultationApproved()) {
            return back()->with('error', 'Penjadwalan Sempro memerlukan ACC dari Pembimbing 1 dan Pembimbing 2 terlebih dahulu.');
        }

        $validated = $request->validate([
            'tanggal_ujian' => ['required', 'date'],
            'sesi_ujian' => ['required', 'integer', Rule::in(array_keys(TaScheduleService::activeSessions()))],
            'ruangan_ujian' => ['required', 'string', Rule::in(TaScheduleService::activeRooms())],
        ]);

        $sesi = (int) $validated['sesi_ujian'];
        $conflict = $this->schedule->checkConflict($validated['tanggal_ujian'], $sesi, $validated['ruangan_ujian'], 'sempro', $sempro->id);
        if ($conflict['conflict']) {
            return back()->with('error', "Jadwal sudah terisi! {$validated['ruangan_ujian']} pada tanggal {$validated['tanggal_ujian']} ({$this->schedule->sessionLabel($sesi)}) sudah digunakan oleh {$conflict['stage']} — {$conflict['student']}. Silakan pilih sesi atau ruangan lain.");
        }

        $startTime = $this->schedule->sessionStart($sesi);

        $sempro->update(array_merge([
            'tanggal_ujian_usulan' => $validated['tanggal_ujian'],
            'waktu_ujian_usulan' => $startTime,
            'tanggal_ujian' => $validated['tanggal_ujian'],
            'sesi_ujian' => $sesi,
            'waktu_ujian' => $startTime,
            'ruangan_ujian' => $validated['ruangan_ujian'],
            'undangan_terbit_at' => $sempro->undangan_terbit_at ?? now(),
            'status' => 'terjadwal',
        ], $this->context->auditFields($request)));

        return back()->with('success', 'Jadwal & ruangan ujian Sempro berhasil dipilih dan dikunci.');
    }

    public function setScheduleRoom(Request $request, TaSempro $sempro)
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'tanggal_ujian' => ['required', 'date'],
            'sesi_ujian' => ['required', 'integer', Rule::in(array_keys(TaScheduleService::activeSessions()))],
            'ruangan_ujian' => ['required', 'string', Rule::in(TaScheduleService::activeRooms())],
        ]);

        $sesi = (int) $validated['sesi_ujian'];
        $conflict = $this->schedule->checkConflict($validated['tanggal_ujian'], $sesi, $validated['ruangan_ujian'], 'sempro', $sempro->id);
        if ($conflict['conflict']) {
            return $this->taError($request, "Jadwal sudah terisi! {$validated['ruangan_ujian']} pada tanggal {$validated['tanggal_ujian']} ({$this->schedule->sessionLabel($sesi)}) sudah digunakan oleh {$conflict['stage']} — {$conflict['student']}.");
        }

        $sempro->update([
            'tanggal_ujian' => $validated['tanggal_ujian'],
            'sesi_ujian' => $sesi,
            'waktu_ujian' => $this->schedule->sessionStart($sesi),
            'ruangan_ujian' => $validated['ruangan_ujian'],
            'undangan_terbit_at' => now(),
            'status' => 'terjadwal',
            'updated_by' => $request->user()->id,
        ]);

        return $this->taSuccess($request, 'Ruangan & jadwal ujian Sempro berhasil diperbarui oleh Admin.');
    }

    public function storeScore(Request $request, TaSempro $sempro)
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

        return $this->taSuccess($request, "Nilai Pelaksanaan Sempro & Komprehensif ({$role}) berhasil disimpan.");
    }

    public function uploadFinalDocs(Request $request, TaSempro $sempro): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $sempro->mahasiswa_registrasi_id);

        $request->validate([
            'penilaian_pelaksanaan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'berita_acara_sempro' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'kesepakatan_bersama' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'nilai_kompre' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'berita_acara_kompre' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'draft_final' => ['nullable', 'file', 'mimes:pdf', 'max:15360'],
            'kartu_puas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $updates = $this->context->auditFields($request);
        $dir = "tugas-akhir/sempro/{$sempro->id}";

        $fileMap = [
            'penilaian_pelaksanaan' => 'penilaian_pelaksanaan_path',
            'berita_acara_sempro' => 'berita_acara_sempro_path',
            'kesepakatan_bersama' => 'kesepakatan_bersama_path',
            'nilai_kompre' => 'nilai_kompre_path',
            'berita_acara_kompre' => 'berita_acara_kompre_path',
            'draft_final' => 'draft_final_path',
            'kartu_puas' => 'kartu_puas_path',
        ];

        foreach ($fileMap as $input => $column) {
            if ($request->hasFile($input)) {
                $updates[$column] = $this->context->storeFile($request->file($input), $dir, $sempro->{$column});
            }
        }

        if (in_array($sempro->status, ['terjadwal', 'siap_jadwal'], true)) {
            $updates['status'] = 'pasca_ujian';
        }

        $sempro->update($updates);

        return back()->with('success', 'Berkas pasca-Sempro berhasil diunggah.');
    }

    public function approveFinal(Request $request, TaSempro $sempro)
    {
        $role = $this->resolvePanelRole($request, $sempro, ['P1', 'P2', 'PU']);
        $cancel = $request->boolean('cancel');
        $targetRole = $request->input('target_role') ?: $request->input('evaluator_role');
        $isStaff = $this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user());

        $updates = ['updated_by' => $request->user()->id];
        if ($role === 'P1' || ($isStaff && ! $targetRole)) {
            $updates['acc_akhir_p1'] = ! $cancel;
            $updates['acc_akhir_p1_at'] = $cancel ? null : now();
            $updates['acc_akhir_p1_by'] = $cancel ? null : $request->user()->id;
        }
        if ($role === 'P2' || ($isStaff && ! $targetRole)) {
            $updates['acc_akhir_p2'] = ! $cancel;
            $updates['acc_akhir_p2_at'] = $cancel ? null : now();
            $updates['acc_akhir_p2_by'] = $cancel ? null : $request->user()->id;
        }
        if ($role === 'PU' || ($isStaff && ! $targetRole)) {
            $updates['acc_akhir_pu'] = ! $cancel;
            $updates['acc_akhir_pu_at'] = $cancel ? null : now();
            $updates['acc_akhir_pu_by'] = $cancel ? null : $request->user()->id;
        }

        $sempro->update($updates);

        return $this->taSuccess($request, $cancel ? 'ACC Akhir Sempro berhasil dibatalkan.' : 'ACC Akhir Sempro berhasil disimpan.');
    }

    public function adminFinish(Request $request, TaSempro $sempro)
    {
        abort_unless($this->context->isAdmin($request->user()), 403);

        $missing = $sempro->missingScoreEvaluators();
        if (! empty($missing)) {
            return $this->taError($request, 'Status tidak dapat diubah menjadi Selesai! Nilai Sempro/Komprehensif belum diinput oleh: ' . implode(', ', $missing) . '.');
        }

        $sempro->update([
            'validasi_admin_selesai' => true,
            'validasi_admin_selesai_at' => now(),
            'validasi_admin_selesai_by' => $request->user()->id,
            'status' => 'selesai',
            'updated_by' => $request->user()->id,
        ]);

        return $this->taSuccess($request, 'Berkas Sempro divalidasi dan status diubah menjadi Selesai. Nilai kini tampil di halaman mahasiswa.');
    }

    public function revertStatus(Request $request, TaSempro $sempro)
    {
        abort_unless($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user()), 403);

        $validated = $request->validate([
            'target_status' => ['required', Rule::in(['pengajuan_awal', 'menunggu_plotting', 'sk_terbit', 'menunggu_acc_konsultasi', 'siap_jadwal', 'terjadwal', 'pasca_ujian', 'selesai'])],
        ]);

        $updates = [
            'status' => $validated['target_status'],
            'updated_by' => $request->user()->id,
        ];
        if ($validated['target_status'] !== 'selesai') {
            $updates['validasi_admin_selesai'] = false;
            $updates['validasi_admin_selesai_at'] = null;
            $updates['validasi_admin_selesai_by'] = null;
        }

        $sempro->update($updates);

        return $this->taSuccess($request, 'Status tahapan Sempro berhasil diubah ke: ' . strtoupper(str_replace('_', ' ', $validated['target_status'])) . '.');
    }

    public function reviewDocument(Request $request, TaSempro $sempro)
    {
        $this->context->authorizeDocumentReview($request->user(), $sempro);

        $allowedDocs = [
            'kartu_konsultasi_path', 'transkrip_path', 'draft_proposal_path',
            'krs_path', 'cek_plagiasi_path', 'bukti_pembayaran_path',
            'penilaian_pelaksanaan_path', 'berita_acara_sempro_path',
            'kesepakatan_bersama_path', 'nilai_kompre_path', 'berita_acara_kompre_path',
            'draft_final_path', 'kartu_puas_path',
        ];

        $validated = $request->validate([
            'doc_key' => ['required', Rule::in($allowedDocs)],
            'decision' => ['required', Rule::in(['acc', 'tolak', 'reset'])],
            'catatan' => ['required_if:decision,tolak', 'nullable', 'string', 'max:500'],
        ]);

        $this->context->applyDocumentReview($sempro, $validated['doc_key'], $validated['decision'], $validated['catatan'] ?? null, $request->user());

        $msg = match ($validated['decision']) {
            'acc' => 'Berkas berhasil di-ACC.',
            'tolak' => 'Berkas ditolak beserta catatan penolakan.',
            default => 'Status review berkas direset.',
        };

        return $this->taSuccess($request, $msg);
    }

    public function destroy(Request $request, TaSempro $sempro)
    {
        $isSuperAdmin = $this->context->isSuperAdmin($request->user());
        if (! $isSuperAdmin) {
            $this->authorizeStudentOrActAs($request, $sempro->mahasiswa_registrasi_id);
        }

        $fileCols = [
            'kartu_konsultasi_path', 'transkrip_path', 'draft_proposal_path', 'krs_path',
            'cek_plagiasi_path', 'bukti_pembayaran_path', 'penilaian_pelaksanaan_path',
            'berita_acara_sempro_path', 'kesepakatan_bersama_path', 'nilai_kompre_path',
            'berita_acara_kompre_path', 'draft_final_path', 'kartu_puas_path',
        ];
        foreach ($fileCols as $col) {
            if ($sempro->{$col} && Storage::disk('public')->exists($sempro->{$col})) {
                Storage::disk('public')->delete($sempro->{$col});
            }
        }

        TaPenilaian::query()
            ->whereIn('stage', ['sempro_pelaksanaan', 'sempro_komprehensif'])
            ->where('stage_record_id', $sempro->id)
            ->delete();

        $sempro->delete();

        return $this->taSuccess($request, 'Ajuan Sempro berhasil dihapus.');
    }

    public function printDocument(Request $request, TaSempro $sempro, string $type)
    {
        abort_unless(in_array($type, [
            'sk', 'undangan', 'penilaian-sempro', 'ba-sempro',
            'kesepakatan-sempro', 'nilai-kompre', 'ba-komprehensif',
        ], true), 404);
        $sempro->load(['mahasiswa', 'semester', 'p1', 'p2', 'penguji', 'penilaiansPelaksanaan', 'penilaiansKomprehensif']);

        return view('tugas_akhir.sempro.print', [
            'sempro' => $sempro,
            'type' => $type,
            'penilai' => $request->query('penilai'),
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
        if ($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user())) {
            $explicit = $request->input('target_role') ?: $request->input('evaluator_role');
            if ($explicit && in_array($explicit, $allowed, true)) {
                return $explicit;
            }
            if ($this->context->isSuperAdmin($request->user()) || $explicit === null) {
                return $allowed[0];
            }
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
