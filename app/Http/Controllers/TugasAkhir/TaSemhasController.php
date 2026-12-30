<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Exports\TugasAkhir\TaSemhasExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\TugasAkhir\Concerns\HasTaResponse;
use App\Models\Dosen\Dosen;
use App\Models\TugasAkhir\TaPenilaian;
use App\Models\TugasAkhir\TaSemhas;
use App\Models\TugasAkhir\TaSempro;
use App\Services\TugasAkhir\TaContextService;
use App\Services\TugasAkhir\TaScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaSemhasController extends Controller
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

        return redirect()->route($isManager ? 'ta.semhas.admin' : 'ta.semhas.student');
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

        $mySemhas = null;
        $defaultSempro = null;
        if ($viewMode === 'student' && $ctx['mahasiswa'] && $semester) {
            $mySemhas = TaSemhas::query()
                ->with(['mahasiswa', 'p1', 'p2', 'penilaians.evaluator', 'actor'])
                ->where('semester_id', $semester->id)
                ->where('mahasiswa_registrasi_id', $ctx['mahasiswa']->id_registrasi_mahasiswa)
                ->first();

            $defaultSempro = TaSempro::query()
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
            'menunggu_verifikasi' => 0,
            'proses_draft_ujian' => 0,
            'selesai' => 0,
        ];
        $dosenWidgets = [];
        $dosenReminders = collect();
        $roadmapSummary = [];
        $allLecturers = Dosen::query()->where('aktif', true)->orderBy('nama_dosen')->get();

        if ($viewMode === 'admin' && $isManager && $semester) {
            $baseQuery = TaSemhas::query()->where('semester_id', $semester->id);

            if ($isDosenView && $previewDosenId) {
                $baseQuery->where(fn ($q) => $q->where('p1_id', $previewDosenId)->orWhere('p2_id', $previewDosenId));
            } elseif (! $isStaffAdmin && $ctx['dosen']) {
                $dosenId = $ctx['dosen']->id_dosen;
                $baseQuery->where(fn ($q) => $q->where('p1_id', $dosenId)->orWhere('p2_id', $dosenId));
            }

            $allForStats = (clone $baseQuery)->with(['mahasiswa', 'penilaians'])->get();
            $stats = [
                'total' => $allForStats->count(),
                'menunggu_verifikasi' => $allForStats->where('status', 'pengajuan_syarat')->count(),
                'proses_draft_ujian' => $allForStats->whereIn('status', ['terverifikasi', 'menunggu_acc_draft', 'siap_ujian', 'pasca_ujian'])->count(),
                'selesai' => $allForStats->where('status', 'selesai')->count(),
            ];
            $roadmapSummary = TaSempro::summarizeRoadmap($allForStats, (new TaSemhas())->roadmapSteps());

            if ($isDosenView) {
                $dosenId = $previewDosenId;
                $needAcc = $allForStats->filter(function (TaSemhas $item) use ($dosenId) {
                    if (! $dosenId) {
                        return ! $item->acc_draft_p1 || ! $item->acc_draft_p2;
                    }
                    $needDraft = ($item->p1_id === $dosenId && ! $item->acc_draft_p1)
                        || ($item->p2_id === $dosenId && ! $item->acc_draft_p2);
                    $needFinal = in_array($item->status, ['siap_ujian', 'pasca_ujian'], true) && (
                        ($item->p1_id === $dosenId && ! $item->acc_akhir_p1)
                        || ($item->p2_id === $dosenId && ! $item->acc_akhir_p2)
                    );
                    return $needDraft || $needFinal;
                })->count();

                $needScore = $allForStats->filter(function (TaSemhas $item) use ($dosenId) {
                    if (! $item->tanggal_ujian) return false;
                    if (! $dosenId) {
                        return $item->penilaians->count() < 2;
                    }
                    $role = $item->p1_id === $dosenId ? 'P1' : ($item->p2_id === $dosenId ? 'P2' : null);
                    return $role && ! $item->penilaians->contains('evaluator_role', $role);
                })->count();

                $upcoming = $allForStats->filter(fn (TaSemhas $i) => $i->tanggal_ujian && ($i->tanggal_ujian->isToday() || $i->tanggal_ujian->isFuture()))->count();

                $dosenWidgets = [
                    ['label' => 'Mahasiswa Bimbingan', 'value' => $allForStats->count(), 'sublabel' => 'Semhas Semester Aktif', 'icon' => 'ti ti-users', 'gradient' => 'linear-gradient(135deg, #4338ca 0%, #6366f1 100%)'],
                    ['label' => 'Perlu ACC Anda', 'value' => $needAcc, 'sublabel' => 'Draft / Pasca-Semhas', 'icon' => 'ti ti-check', 'gradient' => 'linear-gradient(135deg, #ea580c 0%, #f59e0b 100%)'],
                    ['label' => 'Belum Dinilai', 'value' => $needScore, 'sublabel' => 'Menunggu Nilai Semhas', 'icon' => 'ti ti-clipboard-text', 'gradient' => 'linear-gradient(135deg, #dc2626 0%, #ef4444 100%)'],
                    ['label' => 'Jadwal Ujian', 'value' => $upcoming, 'sublabel' => 'Hari Ini & Mendatang', 'icon' => 'ti ti-calendar-time', 'gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)'],
                ];

                $activeSessions = TaScheduleService::activeSessions();
                $dosenReminders = $allForStats
                    ->filter(fn (TaSemhas $i) => (bool) $i->tanggal_ujian)
                    ->sortBy(fn (TaSemhas $i) => [$i->tanggal_ujian->format('Y-m-d'), (int) ($i->sesi_ujian ?? 99)])
                    ->map(function (TaSemhas $i) use ($dosenId, $activeSessions) {
                        $roles = [];
                        if ($dosenId && $i->p1_id === $dosenId) $roles[] = 'Pembimbing 1';
                        if ($dosenId && $i->p2_id === $dosenId) $roles[] = 'Pembimbing 2';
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
                            'peran' => $roles ? implode(', ', $roles) : 'Panel Semhas',
                            'status' => $i->status,
                        ];
                    })->values();
            }

            $applications = (clone $baseQuery)
                ->with(['mahasiswa', 'p1', 'p2', 'sempro.p1', 'sempro.p2', 'penilaians', 'actor'])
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
                $applications = $applications->filter(fn (TaSemhas $row) => TaSempro::activeRoadmapStepIndex($row) === $targetStep)->values();
            }
        }

        return view('tugas_akhir.semhas.index', [
            'viewMode' => $viewMode,
            'ctx' => $ctx,
            'mySemhas' => $mySemhas,
            'defaultSempro' => $defaultSempro,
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

    public function storeRequirements(Request $request): RedirectResponse
    {
        $ctx = $this->context->resolve($request);
        $semester = $ctx['semester'];
        abort_unless($semester && $ctx['mahasiswa'], 403, 'Profil mahasiswa atau semester aktif tidak ditemukan.');

        $request->validate([
            'judul' => ['required', 'string', 'max:500'],
            'kartu_konsultasi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'transkrip' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'draft_semhas' => ['nullable', 'file', 'mimes:pdf', 'max:15360'],
            'krs' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'ss_capstone' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'ss_sempro' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $sempro = TaSempro::query()
            ->where('semester_id', $semester->id)
            ->where('mahasiswa_registrasi_id', $ctx['mahasiswa']->id_registrasi_mahasiswa)
            ->first();

        $semhas = TaSemhas::query()->firstOrNew([
            'semester_id' => $semester->id,
            'mahasiswa_registrasi_id' => $ctx['mahasiswa']->id_registrasi_mahasiswa,
        ]);

        $isNew = ! $semhas->exists;
        if ($isNew) {
            $semhas->ta_sempro_id = $sempro?->id;
            $semhas->p1_id = $sempro?->p1_id;
            $semhas->p2_id = $sempro?->p2_id;
            $semhas->status = 'pengajuan_syarat';
        }

        $semhas->save();

        $dir = "tugas-akhir/semhas/{$semhas->id}";
        $updates = array_merge([
            'judul' => $request->input('judul'),
        ], $this->context->auditFields($request, $isNew));

        $fileMap = [
            'kartu_konsultasi' => 'kartu_konsultasi_path',
            'transkrip' => 'transkrip_path',
            'draft_semhas' => 'draft_semhas_path',
            'krs' => 'krs_path',
            'bukti_pembayaran' => 'bukti_pembayaran_path',
            'ss_capstone' => 'ss_capstone_path',
            'ss_sempro' => 'ss_sempro_path',
        ];

        foreach ($fileMap as $input => $column) {
            if ($request->hasFile($input)) {
                $updates[$column] = $this->context->storeFile($request->file($input), $dir, $semhas->{$column});
            }
        }

        $semhas->update($updates);

        return back()->with('success', 'Berkas pendaftaran Semhas berhasil disimpan.');
    }

    public function verifyAndAssignAdvisors(Request $request, TaSemhas $semhas)
    {
        abort_unless($this->context->isKoordinator($request->user()) || $this->context->isKaprodi($request->user()), 403);

        $validated = $request->validate([
            'p1_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'p2_id' => ['required', 'string', Rule::exists('dosens', 'id_dosen')->where('aktif', true)],
            'verifikasi_koordinator' => ['nullable', 'boolean'],
            'verifikasi_kaprodi' => ['nullable', 'boolean'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['p1_id'] === $validated['p2_id']) {
            return $this->taError($request, 'P1 dan P2 harus merupakan dosen yang berbeda.');
        }

        $updates = [
            'p1_id' => $validated['p1_id'],
            'p2_id' => $validated['p2_id'],
            'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? $semhas->catatan_verifikasi,
            'updated_by' => $request->user()->id,
        ];

        $user = $request->user();
        if (($this->context->isKoordinator($user) || $this->context->isSuperAdmin($user)) && $request->boolean('verifikasi_koordinator')) {
            $updates['verifikasi_koordinator'] = true;
            $updates['verifikasi_koordinator_at'] = $semhas->verifikasi_koordinator_at ?? now();
            $updates['verifikasi_koordinator_by'] = $user->id;
        }
        if (($this->context->isKaprodi($user) || $this->context->isSuperAdmin($user)) && $request->boolean('verifikasi_kaprodi')) {
            $updates['verifikasi_kaprodi'] = true;
            $updates['verifikasi_kaprodi_at'] = $semhas->verifikasi_kaprodi_at ?? now();
            $updates['verifikasi_kaprodi_by'] = $user->id;
        }

        $semhas->update($updates);
        $semhas->refresh();

        if ($semhas->isVerified() && $semhas->status === 'pengajuan_syarat') {
            $semhas->update(['status' => 'terverifikasi']);
        }

        return $this->taSuccess($request, 'Verifikasi Semhas & penetapan P1/P2 berhasil disimpan.');
    }

    public function uploadDraft(Request $request, TaSemhas $semhas): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $semhas->mahasiswa_registrasi_id);

        $request->validate([
            'draft_semhas' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ]);

        $path = $this->context->storeFile($request->file('draft_semhas'), "tugas-akhir/semhas/{$semhas->id}", $semhas->draft_semhas_path);

        $semhas->update(array_merge([
            'draft_semhas_path' => $path,
            'status' => 'menunggu_acc_draft',
        ], $this->context->auditFields($request)));

        return back()->with('success', 'Draft Semhas (Bab 1-5) berhasil diunggah.');
    }

    public function approveDraft(Request $request, TaSemhas $semhas)
    {
        $role = $this->resolveAdvisorRole($request, $semhas);
        $cancel = $request->boolean('cancel');
        $targetRole = $request->input('target_role') ?: $request->input('evaluator_role');
        $isStaff = $this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user());

        $updates = ['updated_by' => $request->user()->id];
        if ($role === 'P1' || ($isStaff && ! $targetRole)) {
            $updates['acc_draft_p1'] = ! $cancel;
            $updates['acc_draft_p1_at'] = $cancel ? null : now();
            $updates['acc_draft_p1_by'] = $cancel ? null : $request->user()->id;
        }
        if ($role === 'P2' || ($isStaff && ! $targetRole)) {
            $updates['acc_draft_p2'] = ! $cancel;
            $updates['acc_draft_p2_at'] = $cancel ? null : now();
            $updates['acc_draft_p2_by'] = $cancel ? null : $request->user()->id;
        }

        $semhas->update($updates);
        $semhas->refresh();

        if (! $cancel && $semhas->isDraftApproved() && in_array($semhas->status, ['terverifikasi', 'menunggu_acc_draft'], true)) {
            $semhas->update(['status' => 'siap_ujian']);
        } elseif ($cancel && ! $semhas->isDraftApproved() && $semhas->status === 'siap_ujian') {
            $semhas->update(['status' => 'menunggu_acc_draft']);
        }

        return $this->taSuccess($request, $cancel ? 'ACC Draft Semhas berhasil dibatalkan.' : 'ACC Draft Semhas berhasil dicatat.');
    }

    public function setSchedule(Request $request, TaSemhas $semhas)
    {
        abort_unless($this->context->isSuperAdmin($request->user()) || $this->context->isAdmin($request->user()), 403);

        $validated = $request->validate([
            'tanggal_ujian' => ['required', 'date'],
            'sesi_ujian' => ['required', 'integer', Rule::in(array_keys(TaScheduleService::activeSessions()))],
            'ruangan_ujian' => ['required', 'string', Rule::in(TaScheduleService::activeRooms())],
        ]);

        $sesi = (int) $validated['sesi_ujian'];
        $conflict = $this->schedule->checkConflict($validated['tanggal_ujian'], $sesi, $validated['ruangan_ujian'], 'semhas', $semhas->id);
        if ($conflict['conflict']) {
            return $this->taError($request, "Jadwal bentrok! {$validated['ruangan_ujian']} pada tanggal {$validated['tanggal_ujian']} ({$this->schedule->sessionLabel($sesi)}) sudah terisi oleh {$conflict['stage']} — {$conflict['student']}.");
        }

        $semhas->update([
            'verifikasi_koordinator' => true,
            'verifikasi_koordinator_at' => $semhas->verifikasi_koordinator_at ?? now(),
            'verifikasi_kaprodi' => true,
            'verifikasi_kaprodi_at' => $semhas->verifikasi_kaprodi_at ?? now(),
            'tanggal_ujian' => $validated['tanggal_ujian'],
            'sesi_ujian' => $sesi,
            'waktu_ujian' => $this->schedule->sessionStart($sesi),
            'ruangan_ujian' => $validated['ruangan_ujian'],
            'status' => 'siap_ujian',
            'updated_by' => $request->user()->id,
        ]);

        return $this->taSuccess($request, 'Jadwal ujian Semhas ditetapkan dan tersinkronisasi.');
    }

    public function uploadPostExamDocs(Request $request, TaSemhas $semhas): RedirectResponse
    {
        $this->authorizeStudentOrActAs($request, $semhas->mahasiswa_registrasi_id);

        $request->validate([
            'form_pendaftaran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'berita_acara' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'penilaian_semhas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'saran_rekomendasi_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'daftar_hadir' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $dir = "tugas-akhir/semhas/{$semhas->id}";
        $updates = $this->context->auditFields($request);

        $fileMap = [
            'form_pendaftaran' => 'form_pendaftaran_path',
            'berita_acara' => 'berita_acara_path',
            'penilaian_semhas' => 'penilaian_semhas_path',
            'saran_rekomendasi_file' => 'saran_rekomendasi_path',
            'daftar_hadir' => 'daftar_hadir_path',
        ];

        foreach ($fileMap as $input => $column) {
            if ($request->hasFile($input)) {
                $updates[$column] = $this->context->storeFile($request->file($input), $dir, $semhas->{$column});
            }
        }

        if (in_array($semhas->status, ['terverifikasi', 'siap_ujian'], true)) {
            $updates['status'] = 'pasca_ujian';
        }

        $semhas->update($updates);

        return back()->with('success', 'Berkas pasca-Semhas berhasil diunggah.');
    }

    public function storePostExam(Request $request, TaSemhas $semhas)
    {
        $user = $request->user();
        $isSuperAdmin = $this->context->isSuperAdmin($user);
        $isPanel = $isSuperAdmin || $this->context->isKaprodi($user) || $this->context->isAdmin($user);
        $dosen = $this->context->dosenForUser($user);
        $role = null;

        if ($dosen) {
            if ($semhas->p1_id === $dosen->id_dosen) {
                $role = 'P1';
            } elseif ($semhas->p2_id === $dosen->id_dosen) {
                $role = 'P2';
            }
        }

        abort_unless($isPanel || $role !== null, 403);

        $validated = $request->validate([
            'nilai_p1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_p2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan_nilai' => ['nullable', 'string', 'max:1000'],
            'saran_rekomendasi' => ['nullable', 'string', 'max:3000'],
            'daftar_hadir' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'set_selesai' => ['nullable', 'boolean'],
        ]);

        if (isset($validated['nilai_p1'])) {
            TaPenilaian::query()->updateOrCreate(
                ['stage' => 'semhas', 'stage_record_id' => $semhas->id, 'evaluator_role' => 'P1'],
                ['evaluator_id' => $semhas->p1_id, 'nilai' => $validated['nilai_p1'], 'catatan' => $validated['catatan_nilai'] ?? null, 'updated_by' => $user->id]
            );
        }
        if (isset($validated['nilai_p2'])) {
            TaPenilaian::query()->updateOrCreate(
                ['stage' => 'semhas', 'stage_record_id' => $semhas->id, 'evaluator_role' => 'P2'],
                ['evaluator_id' => $semhas->p2_id, 'nilai' => $validated['nilai_p2'], 'catatan' => $validated['catatan_nilai'] ?? null, 'updated_by' => $user->id]
            );
        }
        if (isset($validated['nilai']) && ($role !== null || $isSuperAdmin)) {
            $targetRole = $isSuperAdmin ? $request->input('evaluator_role', $role ?? 'P1') : $role;
            TaPenilaian::query()->updateOrCreate(
                ['stage' => 'semhas', 'stage_record_id' => $semhas->id, 'evaluator_role' => $targetRole],
                ['evaluator_id' => $targetRole === 'P1' ? $semhas->p1_id : $semhas->p2_id, 'nilai' => $validated['nilai'], 'catatan' => $validated['catatan_nilai'] ?? null, 'updated_by' => $user->id]
            );
        }

        $updates = ['updated_by' => $user->id];
        if (array_key_exists('saran_rekomendasi', $validated) && filled($validated['saran_rekomendasi'])) {
            $updates['saran_rekomendasi'] = $validated['saran_rekomendasi'];
        }
        if ($request->hasFile('daftar_hadir')) {
            $updates['daftar_hadir_path'] = $this->context->storeFile($request->file('daftar_hadir'), "tugas-akhir/semhas/{$semhas->id}", $semhas->daftar_hadir_path);
        }
        if ($semhas->status === 'siap_ujian') {
            $updates['status'] = 'pasca_ujian';
        }
        if ($isSuperAdmin && $request->boolean('set_selesai')) {
            $scoreCount = $semhas->penilaians()->whereIn('evaluator_role', ['P1', 'P2'])->count();
            if ($scoreCount < 2) {
                return $this->taError($request, 'Nilai P1 dan P2 wajib diisi sebelum status Semhas diubah menjadi Selesai.');
            }
            $updates['status'] = 'selesai';
            $updates['bukti_selesai_terbit_at'] = $semhas->bukti_selesai_terbit_at ?? now();
            $updates['bukti_selesai_by'] = $user->id;
        }

        $semhas->update($updates);

        return $this->taSuccess($request, 'Data pasca-ujian Semhas (Nilai P1/P2 / Berkas / Status) berhasil disimpan.');
    }

    public function approveFinal(Request $request, TaSemhas $semhas)
    {
        $user = $request->user();
        $dosen = $this->context->dosenForUser($user);
        $cancel = $request->boolean('cancel');
        $isStaff = $this->context->isAdmin($user) || $this->context->isKaprodi($user);

        $updates = ['updated_by' => $user->id];
        $authorized = false;

        if ($isStaff) {
            $authorized = true;
            $target = $request->input('target_role') ?: $request->input('evaluator_role', 'ALL');
            if ($target === 'P1' || $target === 'ALL') {
                $updates['acc_akhir_p1'] = ! $cancel;
                $updates['acc_akhir_p1_at'] = $cancel ? null : now();
                $updates['acc_akhir_p1_by'] = $cancel ? null : $user->id;
            }
            if ($target === 'P2' || $target === 'ALL') {
                $updates['acc_akhir_p2'] = ! $cancel;
                $updates['acc_akhir_p2_at'] = $cancel ? null : now();
                $updates['acc_akhir_p2_by'] = $cancel ? null : $user->id;
            }
            if ($target === 'KAPRODI' || $target === 'ALL') {
                $updates['acc_akhir_kaprodi'] = ! $cancel;
                $updates['acc_akhir_kaprodi_at'] = $cancel ? null : now();
                $updates['acc_akhir_kaprodi_by'] = $cancel ? null : $user->id;
            }
        } else {
            if ($dosen && $semhas->p1_id === $dosen->id_dosen) {
                $authorized = true;
                $updates['acc_akhir_p1'] = ! $cancel;
                $updates['acc_akhir_p1_at'] = $cancel ? null : now();
                $updates['acc_akhir_p1_by'] = $cancel ? null : $user->id;
            }
            if ($dosen && $semhas->p2_id === $dosen->id_dosen) {
                $authorized = true;
                $updates['acc_akhir_p2'] = ! $cancel;
                $updates['acc_akhir_p2_at'] = $cancel ? null : now();
                $updates['acc_akhir_p2_by'] = $cancel ? null : $user->id;
            }
        }

        abort_unless($authorized, 403);
        $semhas->update($updates);

        return $this->taSuccess($request, $cancel ? 'ACC Akhir Semhas berhasil dibatalkan.' : 'ACC Akhir Semhas berhasil disimpan.');
    }

    public function issueCompletion(Request $request, TaSemhas $semhas)
    {
        // Hanya dapat diakses/diterbitkan oleh Super Admin
        abort_unless($this->context->isSuperAdmin($request->user()), 403, 'Hanya Super Admin yang berwenang menerbitkan Bukti Penyelesaian Semhas.');

        if (! $semhas->isFinalApproved()) {
            return $this->taError($request, 'Bukti Penyelesaian Semhas hanya dapat diterbitkan setelah ACC P1, P2, dan Kaprodi.');
        }

        $semhas->update([
            'bukti_selesai_terbit_at' => now(),
            'bukti_selesai_by' => $request->user()->id,
            'status' => 'selesai',
            'updated_by' => $request->user()->id,
        ]);

        return $this->taSuccess($request, 'Bukti Penyelesaian Semhas berhasil diterbitkan.');
    }

    public function revertStatus(Request $request, TaSemhas $semhas)
    {
        abort_unless($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user()), 403);

        $validated = $request->validate([
            'target_status' => ['required', Rule::in(['pengajuan_syarat', 'terverifikasi', 'menunggu_acc_draft', 'siap_ujian', 'pasca_ujian', 'selesai'])],
        ]);

        $updates = [
            'status' => $validated['target_status'],
            'updated_by' => $request->user()->id,
        ];
        if ($validated['target_status'] !== 'selesai') {
            $updates['bukti_selesai_terbit_at'] = null;
            $updates['bukti_selesai_by'] = null;
        }

        $semhas->update($updates);

        return $this->taSuccess($request, 'Status tahapan Semhas berhasil diubah ke: ' . strtoupper(str_replace('_', ' ', $validated['target_status'])) . '.');
    }

    public function reviewDocument(Request $request, TaSemhas $semhas)
    {
        $this->context->authorizeDocumentReview($request->user(), $semhas);

        $allowedDocs = [
            'kartu_konsultasi_path', 'transkrip_path', 'draft_semhas_path', 'krs_path',
            'bukti_pembayaran_path', 'ss_capstone_path', 'ss_sempro_path',
            'form_pendaftaran_path', 'berita_acara_path', 'penilaian_semhas_path',
            'saran_rekomendasi_path', 'daftar_hadir_path',
        ];

        $validated = $request->validate([
            'doc_key' => ['required', Rule::in($allowedDocs)],
            'decision' => ['required', Rule::in(['acc', 'tolak', 'reset'])],
            'catatan' => ['required_if:decision,tolak', 'nullable', 'string', 'max:500'],
        ]);

        $this->context->applyDocumentReview($semhas, $validated['doc_key'], $validated['decision'], $validated['catatan'] ?? null, $request->user());

        $msg = match ($validated['decision']) {
            'acc' => 'Berkas Semhas berhasil di-ACC.',
            'tolak' => 'Berkas Semhas ditolak beserta catatan penolakan.',
            default => 'Status review berkas direset.',
        };

        return $this->taSuccess($request, $msg);
    }

    public function destroy(Request $request, TaSemhas $semhas)
    {
        $isSuperAdmin = $this->context->isSuperAdmin($request->user());
        if (! $isSuperAdmin) {
            $this->authorizeStudentOrActAs($request, $semhas->mahasiswa_registrasi_id);
        }

        $fileCols = [
            'ss_capstone_path', 'ss_sempro_path', 'kartu_konsultasi_path', 'transkrip_path',
            'krs_path', 'bukti_pembayaran_path', 'draft_semhas_path', 'form_pendaftaran_path',
            'berita_acara_path', 'penilaian_semhas_path', 'saran_rekomendasi_path', 'daftar_hadir_path',
        ];
        foreach ($fileCols as $col) {
            if ($semhas->{$col} && Storage::disk('public')->exists($semhas->{$col})) {
                Storage::disk('public')->delete($semhas->{$col});
            }
        }

        TaPenilaian::query()
            ->where('stage', 'semhas')
            ->where('stage_record_id', $semhas->id)
            ->delete();

        $semhas->delete();

        return $this->taSuccess($request, 'Ajuan Semhas berhasil dihapus.');
    }

    public function printDocument(Request $request, TaSemhas $semhas, string $type)
    {
        abort_unless(in_array($type, ['berita-acara', 'daftar-hadir', 'saran-rekomendasi', 'penilaian', 'bukti-selesai'], true), 404);

        if ($type === 'bukti-selesai') {
            $isSuperAdmin = $this->context->isSuperAdmin($request->user());
            $ctx = $this->context->resolve($request);
            $isOwner = $ctx['mahasiswa'] && $ctx['mahasiswa']->id_registrasi_mahasiswa === $semhas->mahasiswa_registrasi_id;
            abort_unless($isSuperAdmin || ($isOwner && $semhas->bukti_selesai_terbit_at !== null), 403, 'Bukti Penyelesaian Semhas belum diterbitkan oleh Super Admin.');
        }

        $semhas->load(['mahasiswa', 'semester', 'p1', 'p2', 'penilaians.evaluator']);

        return view('tugas_akhir.semhas.print', [
            'semhas' => $semhas,
            'type' => $type,
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $semester = $this->context->activeSemester();

        return Excel::download(
            new TaSemhasExport($semester?->id, $request->query('status'), $request->query('search')),
            'rekap-semhas-' . date('Ymd-His') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $semester = $this->context->activeSemester();
        $rows = (new TaSemhasExport($semester?->id, $request->query('status'), $request->query('search')))->collection();

        return view('tugas_akhir.partials.export_pdf', [
            'title' => 'Rekap Seminar Hasil (Semhas)',
            'semester' => $semester,
            'headings' => ['ID', 'NIM', 'Mahasiswa', 'Judul', 'P1', 'P2', 'Verifikasi', 'ACC Draft', 'Rata Nilai', 'Bukti Selesai', 'Status'],
            'rows' => $rows->map(fn ($r) => [
                $r['semhas_id'], $r['nim'], $r['nama_mahasiswa'], $r['judul'],
                $r['p1_nama'], $r['p2_nama'],
                "Koor: {$r['verifikasi_koordinator']} / Kap: {$r['verifikasi_kaprodi']}",
                "P1: {$r['acc_draft_p1']} / P2: {$r['acc_draft_p2']}",
                $r['rata_nilai_semhas'], $r['bukti_selesai_terbit'], $r['status'],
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

    private function resolveAdvisorRole(Request $request, TaSemhas $semhas): string
    {
        if ($this->context->isAdmin($request->user()) || $this->context->isKaprodi($request->user())) {
            $explicit = $request->input('target_role') ?: $request->input('evaluator_role');
            if ($explicit && in_array($explicit, ['P1', 'P2'], true)) {
                return $explicit;
            }
            return 'P1';
        }

        $dosen = $this->context->dosenForUser($request->user());
        abort_unless($dosen, 403);

        if ($semhas->p1_id === $dosen->id_dosen) {
            return 'P1';
        }
        if ($semhas->p2_id === $dosen->id_dosen) {
            return 'P2';
        }

        abort(403, 'Anda bukan Pembimbing 1 atau 2 pada Semhas ini.');
    }
}
