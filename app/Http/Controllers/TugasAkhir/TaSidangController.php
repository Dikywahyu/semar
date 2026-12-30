<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Exports\TugasAkhir\TaSidangExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\TugasAkhir\Concerns\HasTaResponse;
use App\Models\Dosen\Dosen;
use App\Models\TugasAkhir\TaPenilaian;
use App\Models\TugasAkhir\TaSemhas;
use App\Models\TugasAkhir\TaSempro;
use App\Models\TugasAkhir\TaSidang;
use App\Services\TugasAkhir\TaContextService;
use App\Services\TugasAkhir\TaScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaSidangController extends Controller
{
    use HasTaResponse;
    public function __construct(
        private readonly TaContextService $context,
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
            'menunggu_acc' => 0,
            'siap_ujian' => 0,
            'selesai' => 0,
        ];
        $dosenWidgets = [];
        $dosenReminders = collect();
        $roadmapSummary = [];
        $allLecturers = Dosen::query()->where('aktif', true)->orderBy('nama_dosen')->get();

        if ($viewMode === 'admin' && $isManager && $semester) {
            $baseQuery = TaSidang::query()->where('semester_id', $semester->id);

            if ($isDosenView && $previewDosenId) {
                $baseQuery->where(fn ($q) => $q->where('p1_id', $previewDosenId)->orWhere('p2_id', $previewDosenId)->orWhere('penguji_id', $previewDosenId));
            } elseif (! $isStaffAdmin && $ctx['dosen']) {
                $dosenId = $ctx['dosen']->id_dosen;
                $baseQuery->where(fn ($q) => $q->where('p1_id', $dosenId)->orWhere('p2_id', $dosenId)->orWhere('penguji_id', $dosenId));
            }

            $allForStats = (clone $baseQuery)->with(['mahasiswa', 'penilaians'])->get();
            $stats = [
                'total' => $allForStats->count(),
                'menunggu_acc' => $allForStats->whereIn('status', ['pengajuan_awal', 'menunggu_acc_pembimbing', 'menunggu_verifikasi_admin'])->count(),
                'siap_ujian' => $allForStats->whereIn('status', ['siap_ujian', 'pasca_ujian'])->count(),
                'selesai' => $allForStats->where('status', 'selesai')->count(),
            ];
            $roadmapSummary = \App\Models\TugasAkhir\TaSempro::summarizeRoadmap($allForStats, (new TaSidang())->roadmapSteps());

            if ($isDosenView) {
                $dosenId = $previewDosenId;
                $needAcc = $allForStats->filter(function (TaSidang $item) use ($dosenId) {
                    if (! $dosenId) {
                        return ! $item->acc_awal_p1 || ! $item->acc_awal_p2;
                    }
                    $needInitial = ($item->p1_id === $dosenId && ! $item->acc_awal_p1)
                        || ($item->p2_id === $dosenId && ! $item->acc_awal_p2);
                    $needFinal = in_array($item->status, ['siap_ujian', 'pasca_ujian'], true) && (
                        ($item->p1_id === $dosenId && ! $item->acc_akhir_p1)
                        || ($item->p2_id === $dosenId && ! $item->acc_akhir_p2)
                        || ($item->penguji_id === $dosenId && ! $item->acc_akhir_pu)
                    );
                    return $needInitial || $needFinal;
                })->count();

                $needScore = $allForStats->filter(function (TaSidang $item) use ($dosenId) {
                    if (! $item->tanggal_ujian) return false;
                    if (! $dosenId) {
                        return $item->penilaians->count() < 3;
                    }
                    $role = $item->p1_id === $dosenId ? 'P1' : ($item->p2_id === $dosenId ? 'P2' : ($item->penguji_id === $dosenId ? 'PU' : null));
                    return $role && ! $item->penilaians->contains('evaluator_role', $role);
                })->count();

                $upcoming = $allForStats->filter(fn (TaSidang $i) => $i->tanggal_ujian && ($i->tanggal_ujian->isToday() || $i->tanggal_ujian->isFuture()))->count();

                $dosenWidgets = [
                    ['label' => 'Mahasiswa Anda', 'value' => $allForStats->count(), 'sublabel' => 'Sebagai Pembimbing / Penguji', 'icon' => 'ti ti-school', 'gradient' => 'linear-gradient(135deg, #3730a3 0%, #4f46e5 100%)'],
                    ['label' => 'Perlu ACC Anda', 'value' => $needAcc, 'sublabel' => 'Draft / Pasca-Sidang', 'icon' => 'ti ti-check', 'gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'],
                    ['label' => 'Belum Dinilai', 'value' => $needScore, 'sublabel' => 'Nilai Sidang / Luaran', 'icon' => 'ti ti-clipboard-text', 'gradient' => 'linear-gradient(135deg, #dc2626 0%, #ef4444 100%)'],
                    ['label' => 'Jadwal Sidang', 'value' => $upcoming, 'sublabel' => 'Hari Ini & Mendatang', 'icon' => 'ti ti-calendar-time', 'gradient' => 'linear-gradient(135deg, #047857 0%, #10b981 100%)'],
                ];

                $activeSessions = TaScheduleService::activeSessions();
                $dosenReminders = $allForStats
                    ->filter(fn (TaSidang $i) => (bool) $i->tanggal_ujian)
                    ->sortBy(fn (TaSidang $i) => [$i->tanggal_ujian->format('Y-m-d'), (int) ($i->sesi_ujian ?? 99)])
                    ->map(function (TaSidang $i) use ($dosenId, $activeSessions) {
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
                            'peran' => $roles ? implode(', ', $roles) : 'Panel Sidang TA',
                            'status' => $i->status,
                        ];
                    })->values();
            }

            $applications = (clone $baseQuery)
                ->with(['mahasiswa', 'p1', 'p2', 'penguji', 'penilaians', 'actor'])
                ->when($statusFilter && ! str_starts_with($statusFilter, 'step:'), fn ($q) => $q->where('status', $statusFilter))
                ->when($searchFilter, function ($q) use ($searchFilter) {
                    $term = '%' . $searchFilter . '%';
                    $q->where(function ($sub) use ($term) {
                        $sub->where('judul', 'like', $term)
                            ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama_mahasiswa', 'like', $term)->orWhere('nim', 'like', $term));
                    });
                })
                ->latest()
                ->get();

            if ($statusFilter && str_starts_with($statusFilter, 'step:')) {
                $targetStep = (int) substr($statusFilter, 5);
                $applications = $applications->filter(fn (TaSidang $row) => \App\Models\TugasAkhir\TaSempro::activeRoadmapStepIndex($row) === $targetStep)->values();
            }
        }

        return view('tugas_akhir.sidang.index', [
            'viewMode' => $viewMode,
            'ctx' => $ctx,
            'mySidang' => $mySidang,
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
            'ss_semhas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bukti_artikel' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'], // Opsional
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'ktp' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'ijazah_legalisir' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'transkrip' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'krs' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'kartu_konsultasi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'sertifikat_toefl' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'sertifikat_komputer' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'draft_ta' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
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
        $updates = array_merge([
            'judul' => $request->input('judul'),
        ], $this->context->auditFields($request, $isNew));

        $fileMap = [
            'ss_semhas' => 'ss_semhas_path',
            'bukti_artikel' => 'bukti_artikel_path',
            'bukti_pembayaran' => 'bukti_pembayaran_path',
            'ktp' => 'ktp_path',
            'ijazah_legalisir' => 'ijazah_legalisir_path',
            'transkrip' => 'transkrip_path',
            'krs' => 'krs_path',
            'kartu_konsultasi' => 'kartu_konsultasi_path',
            'sertifikat_toefl' => 'sertifikat_toefl_path',
            'sertifikat_komputer' => 'sertifikat_komputer_path',
            'draft_ta' => 'draft_ta_path',
        ];

        foreach ($fileMap as $input => $column) {
            if ($request->hasFile($input)) {
                $updates[$column] = $this->context->storeFile($request->file($input), $dir, $sidang->{$column});
            }
        }

        $sidang->update($updates);

        return back()->with('success', 'Berkas pendaftaran Sidang Akhir berhasil disimpan.');
    }

    public function approveInitial(Request $request, TaSidang $sidang)
    {
        $role = $this->resolvePanelRole($request, $sidang, ['P1', 'P2']);
        $cancel = $request->boolean('cancel');
        $targetRole = $request->input('target_role') ?: $request->input('evaluator_role');
        $isStaff = $this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user());

        $updates = ['updated_by' => $request->user()->id];
        if ($role === 'P1' || ($isStaff && ! $targetRole)) {
            $updates['acc_awal_p1'] = ! $cancel;
            $updates['acc_awal_p1_at'] = $cancel ? null : now();
            $updates['acc_awal_p1_by'] = $cancel ? null : $request->user()->id;
        }
        if ($role === 'P2' || ($isStaff && ! $targetRole)) {
            $updates['acc_awal_p2'] = ! $cancel;
            $updates['acc_awal_p2_at'] = $cancel ? null : now();
            $updates['acc_awal_p2_by'] = $cancel ? null : $request->user()->id;
        }

        $sidang->update($updates);
        $sidang->refresh();

        if (! $cancel && $sidang->isInitialApproved() && in_array($sidang->status, ['pengajuan_awal', 'menunggu_acc_pembimbing'], true)) {
            $sidang->update(['status' => 'menunggu_verifikasi_admin']);
        } elseif ($cancel && ! $sidang->isInitialApproved() && $sidang->status === 'menunggu_verifikasi_admin') {
            $sidang->update(['status' => 'menunggu_acc_pembimbing']);
        }

        return $this->taSuccess($request, $cancel ? 'ACC Awal Sidang TA berhasil dibatalkan.' : 'ACC Awal Sidang TA berhasil dicatat.');
    }

    public function adminVerifyAndSchedule(Request $request, TaSidang $sidang)
    {
        abort_unless($this->context->isAdmin($request->user()) || $this->context->isSuperAdmin($request->user()), 403);

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:500'],
            'p1_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'p2_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'penguji_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'nomor_sk' => ['nullable', 'string', 'max:120'],
            'tanggal_ujian' => ['required', 'date'],
            'sesi_ujian' => ['required', 'integer', Rule::in(array_keys(TaScheduleService::activeSessions()))],
            'ruangan_ujian' => ['required', 'string', Rule::in(TaScheduleService::activeRooms())],
        ]);

        if ($validated['p1_id'] === $validated['p2_id'] || in_array($validated['penguji_id'], [$validated['p1_id'], $validated['p2_id']], true)) {
            return $this->taError($request, 'P1, P2, dan Penguji harus merupakan dosen yang berbeda.');
        }

        $sesi = (int) $validated['sesi_ujian'];
        $conflict = $this->schedule->checkConflict($validated['tanggal_ujian'], $sesi, $validated['ruangan_ujian'], 'sidang', $sidang->id);
        if ($conflict['conflict']) {
            return $this->taError($request, "Jadwal bentrok! {$validated['ruangan_ujian']} pada tanggal {$validated['tanggal_ujian']} ({$this->schedule->sessionLabel($sesi)}) sudah terisi oleh {$conflict['stage']} — {$conflict['student']}.");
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
            'sesi_ujian' => $sesi,
            'waktu_ujian' => $this->schedule->sessionStart($sesi),
            'ruangan_ujian' => $validated['ruangan_ujian'],
            'status' => 'siap_ujian',
            'updated_by' => $request->user()->id,
        ]);

        return $this->taSuccess($request, 'Data SK diperbarui, jadwal & ruangan ditetapkan (tersinkron dengan Sempro & Semhas). Status: Siap Ujian.');
    }

    public function storeScore(Request $request, TaSidang $sidang)
    {
        $user = $request->user();
        $isSuperAdmin = $this->context->isSuperAdmin($user);
        $role = $isSuperAdmin ? $request->input('evaluator_role', 'ALL') : $this->resolvePanelRole($request, $sidang, ['P1', 'P2', 'PU']);

        if ($isSuperAdmin && $request->hasAny(['ujian_p1', 'ujian_p2', 'ujian_pu', 'luaran_p1', 'luaran_p2', 'luaran_pu'])) {
            $validated = $request->validate([
                'ujian_p1' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'ujian_p2' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'ujian_pu' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'luaran_p1' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'luaran_p2' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'luaran_pu' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'set_lulus' => ['nullable', 'boolean'],
            ]);

            $map = [
                ['input' => 'ujian_p1', 'stage' => 'sidang_ta_ujian', 'role' => 'P1', 'eval' => $sidang->p1_id],
                ['input' => 'ujian_p2', 'stage' => 'sidang_ta_ujian', 'role' => 'P2', 'eval' => $sidang->p2_id],
                ['input' => 'ujian_pu', 'stage' => 'sidang_ta_ujian', 'role' => 'PU', 'eval' => $sidang->penguji_id],
                ['input' => 'luaran_p1', 'stage' => 'sidang_ta_luaran', 'role' => 'P1', 'eval' => $sidang->p1_id],
                ['input' => 'luaran_p2', 'stage' => 'sidang_ta_luaran', 'role' => 'P2', 'eval' => $sidang->p2_id],
                ['input' => 'luaran_pu', 'stage' => 'sidang_ta_luaran', 'role' => 'PU', 'eval' => $sidang->penguji_id],
            ];

            foreach ($map as $item) {
                if (isset($validated[$item['input']])) {
                    TaPenilaian::query()->updateOrCreate(
                        ['stage' => $item['stage'], 'stage_record_id' => $sidang->id, 'evaluator_role' => $item['role']],
                        ['evaluator_id' => $item['eval'], 'nilai' => $validated[$item['input']], 'updated_by' => $user->id]
                    );
                }
            }

            if ($request->boolean('set_lulus')) {
                if ($sidang->penilaiansUjian()->count() < 3 || $sidang->penilaiansLuaran()->count() < 3) {
                    return $this->taError($request, 'Status LULUS memerlukan Nilai Ujian dan Nilai Luaran lengkap dari P1, P2, dan Penguji.');
                }
                $sidang->update(['status' => 'lulus', 'updated_by' => $user->id]);
                return $this->taSuccess($request, 'Nilai Ujian & Luaran tersimpan. Status mahasiswa ditetapkan: LULUS.');
            }

            if ($sidang->status === 'siap_ujian') {
                $sidang->update(['status' => 'pasca_ujian', 'updated_by' => $user->id]);
            }

            return $this->taSuccess($request, 'Nilai Ujian & Luaran Sidang TA berhasil disimpan.');
        }

        $validated = $request->validate([
            'nilai' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_luaran' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $evaluatorId = match ($role) {
            'P1' => $sidang->p1_id,
            'P2' => $sidang->p2_id,
            'PU' => $sidang->penguji_id,
            default => null,
        };

        TaPenilaian::query()->updateOrCreate(
            ['stage' => 'sidang_ta_ujian', 'stage_record_id' => $sidang->id, 'evaluator_role' => $role],
            ['evaluator_id' => $evaluatorId, 'nilai' => $validated['nilai'], 'catatan' => $validated['catatan'] ?? null, 'updated_by' => $user->id]
        );

        if (isset($validated['nilai_luaran'])) {
            TaPenilaian::query()->updateOrCreate(
                ['stage' => 'sidang_ta_luaran', 'stage_record_id' => $sidang->id, 'evaluator_role' => $role],
                ['evaluator_id' => $evaluatorId, 'nilai' => $validated['nilai_luaran'], 'catatan' => $validated['catatan'] ?? null, 'updated_by' => $user->id]
            );
        }

        if ($sidang->status === 'siap_ujian') {
            $sidang->update(['status' => 'pasca_ujian', 'updated_by' => $user->id]);
        }

        return $this->taSuccess($request, "Nilai Sidang TA ({$role}) berhasil disimpan.");
    }

    public function uploadFinalDocs(Request $request, TaSidang $sidang): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $sidang->mahasiswa_registrasi_id);

        $request->validate([
            'berita_acara' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'nilai_sidang' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'nilai_luaran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'permintaan_revisi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'pernyataan_kesediaan_revisi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'luaran_ta' => ['nullable', 'file', 'mimes:pdf,zip,jpg,jpeg,png', 'max:15360'],
            'final_ta_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:25600'],
            'kartu_puas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $updates = $this->context->auditFields($request);
        $dir = "tugas-akhir/sidang/{$sidang->id}";

        $fileMap = [
            'berita_acara' => 'berita_acara_path',
            'nilai_sidang' => 'nilai_sidang_path',
            'nilai_luaran' => 'nilai_luaran_path',
            'permintaan_revisi' => 'permintaan_revisi_path',
            'pernyataan_kesediaan_revisi' => 'pernyataan_kesediaan_revisi_path',
            'luaran_ta' => 'luaran_ta_path',
            'final_ta_pdf' => 'final_ta_pdf_path',
            'kartu_puas' => 'kartu_puas_path',
        ];

        foreach ($fileMap as $input => $column) {
            if ($request->hasFile($input)) {
                $updates[$column] = $this->context->storeFile($request->file($input), $dir, $sidang->{$column});
            }
        }

        if ($sidang->status === 'siap_ujian') {
            $updates['status'] = 'pasca_ujian';
        }

        $sidang->update($updates);

        return back()->with('success', 'Berkas pasca-sidang Tugas Akhir berhasil diunggah.');
    }

    public function approveFinal(Request $request, TaSidang $sidang)
    {
        $role = $this->resolvePanelRole($request, $sidang, ['P1', 'P2', 'PU']);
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

        $sidang->update($updates);
        $sidang->refresh();

        if (! $cancel && $sidang->isFinalApproved()) {
            $sidang->update(['status' => 'selesai']);
        } elseif ($cancel && ! $sidang->isFinalApproved() && $sidang->status === 'selesai') {
            $sidang->update(['status' => 'pasca_ujian']);
        }

        return $this->taSuccess($request, $cancel ? 'ACC Akhir Sidang TA berhasil dibatalkan.' : 'ACC Akhir Sidang TA berhasil disimpan.');
    }

    public function revertStatus(Request $request, TaSidang $sidang)
    {
        abort_unless($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user()), 403);

        $validated = $request->validate([
            'target_status' => ['required', Rule::in(['pengajuan_awal', 'menunggu_acc_pembimbing', 'menunggu_verifikasi_admin', 'siap_ujian', 'pasca_ujian', 'selesai', 'lulus'])],
        ]);

        $sidang->update([
            'status' => $validated['target_status'],
            'updated_by' => $request->user()->id,
        ]);

        return $this->taSuccess($request, 'Status tahapan Sidang TA berhasil diubah ke: ' . strtoupper(str_replace('_', ' ', $validated['target_status'])) . '.');
    }

    public function reviewDocument(Request $request, TaSidang $sidang)
    {
        $this->context->authorizeDocumentReview($request->user(), $sidang);

        $allowedDocs = [
            'ss_semhas_path', 'bukti_artikel_path', 'bukti_pembayaran_path', 'ktp_path',
            'ijazah_legalisir_path', 'transkrip_path', 'krs_path', 'kartu_konsultasi_path',
            'sertifikat_toefl_path', 'sertifikat_komputer_path', 'draft_ta_path',
            'berita_acara_path', 'nilai_sidang_path', 'nilai_luaran_path',
            'permintaan_revisi_path', 'pernyataan_kesediaan_revisi_path',
            'luaran_ta_path', 'final_ta_pdf_path', 'kartu_puas_path',
        ];

        $validated = $request->validate([
            'doc_key' => ['required', Rule::in($allowedDocs)],
            'decision' => ['required', Rule::in(['acc', 'tolak', 'reset'])],
            'catatan' => ['required_if:decision,tolak', 'nullable', 'string', 'max:500'],
        ]);

        $this->context->applyDocumentReview($sidang, $validated['doc_key'], $validated['decision'], $validated['catatan'] ?? null, $request->user());

        $msg = match ($validated['decision']) {
            'acc' => 'Berkas Sidang TA berhasil di-ACC.',
            'tolak' => 'Berkas Sidang TA ditolak beserta catatan penolakan.',
            default => 'Status review berkas direset.',
        };

        return $this->taSuccess($request, $msg);
    }

    public function destroy(Request $request, TaSidang $sidang)
    {
        $isSuperAdmin = $this->context->isSuperAdmin($request->user());
        if (! $isSuperAdmin) {
            $this->authorizeStudentOrActAs($request, $sidang->mahasiswa_registrasi_id);
        }

        $fileCols = [
            'ss_semhas_path', 'bukti_artikel_path', 'draft_ta_path', 'bukti_pembayaran_path',
            'ktp_path', 'ijazah_legalisir_path', 'transkrip_path', 'krs_path',
            'kartu_konsultasi_path', 'sertifikat_toefl_path', 'sertifikat_komputer_path',
            'berita_acara_path', 'nilai_sidang_path', 'nilai_luaran_path',
            'permintaan_revisi_path', 'pernyataan_kesediaan_revisi_path',
            'luaran_ta_path', 'final_ta_pdf_path', 'kartu_puas_path',
        ];
        foreach ($fileCols as $col) {
            if ($sidang->{$col} && Storage::disk('public')->exists($sidang->{$col})) {
                Storage::disk('public')->delete($sidang->{$col});
            }
        }

        TaPenilaian::query()
            ->whereIn('stage', ['sidang_ta', 'sidang_ta_ujian', 'sidang_ta_luaran'])
            ->where('stage_record_id', $sidang->id)
            ->delete();

        $sidang->delete();

        return $this->taSuccess($request, 'Ajuan Sidang Tugas Akhir berhasil dihapus.');
    }

    public function downloadTemplate(Request $request, TaSidang $sidang, string $type)
    {
        abort_unless(in_array($type, [
            'berita-acara', 'nilai-sidang', 'nilai-luaran',
            'permintaan-revisi', 'pernyataan-kesediaan', 'pernyataan-kesediaan-revisi', 'sk',
        ], true), 404);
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
