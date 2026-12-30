<?php

namespace App\Services\TugasAkhir;

use App\Models\Dosen\Dosen;
use App\Models\Mahasiswa\MahasiswaRegistrasi;
use App\Models\Semester;
use App\Models\TugasAkhir\TaSemhas;
use App\Models\TugasAkhir\TaSempro;
use App\Models\TugasAkhir\TaSidang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TaContextService
{
    public const SESSION_ACT_AS_KEY = 'ta_act_as_mahasiswa_id';

    public function activeSemester(): ?Semester
    {
        return Semester::query()->where('aktif', true)->orderByDesc('id')->first();
    }

    public function isSuperAdmin(?User $user): bool
    {
        return $user?->hasRole('Super Admin') ?? false;
    }

    public function isKaprodi(?User $user): bool
    {
        return $user?->hasAnyRole(['Super Admin', 'KPS', 'Kaprodi']) ?? false;
    }

    public function isAdmin(?User $user): bool
    {
        return $user?->hasAnyRole(['Super Admin', 'Admin', 'BAAK', 'Akademik', 'KPS', 'Kaprodi']) ?? false;
    }

    public function isKoordinator(?User $user): bool
    {
        return $user?->hasAnyRole([
            'Super Admin', 'KPS', 'Kaprodi', 'Koordinator Skripsi', 'Koordinator TA', 'Koordinator Skripsi/TA',
        ]) ?? false;
    }

    public function isDosen(?User $user): bool
    {
        return $user?->hasAnyRole([
            'dosen_pembimbing', 'dosen_penguji', 'dosen', 'Dosen', 'DosenLB', 'Guru Besar',
        ]) ?? false;
    }

    public function isMahasiswa(?User $user): bool
    {
        return $user?->hasAnyRole(['mahasiswa', 'Mahasiswa']) ?? false;
    }

    public function dosenForUser(?User $user): ?Dosen
    {
        if (! $user) {
            return null;
        }

        return $user->getDosenProfile();
    }

    /**
     * Resolve list of MahasiswaRegistrasi that the current user can Act As.
     *
     * @return Collection<int, MahasiswaRegistrasi>
     */
    public function impersonatableStudents(?User $user, ?Semester $semester): Collection
    {
        if (! $user) {
            return collect();
        }

        // Kaprodi & Super Admin can act as ANY student in mahasiswa_registrasis (even without a User account)
        if ($this->isKaprodi($user) || $this->isSuperAdmin($user)) {
            return MahasiswaRegistrasi::query()
                ->orderBy('nama_mahasiswa')
                ->get();
        }

        // Dosen Pembimbing (P1 / P2) can act as their own advised students
        $dosen = $this->dosenForUser($user);
        if (! $dosen || ! $semester) {
            return collect();
        }

        $mhsIds = collect()
            ->merge(
                TaSempro::query()
                    ->where('semester_id', $semester->id)
                    ->where(fn ($q) => $q->where('p1_id', $dosen->id_dosen)->orWhere('p2_id', $dosen->id_dosen))
                    ->pluck('mahasiswa_registrasi_id')
            )
            ->merge(
                TaSemhas::query()
                    ->where('semester_id', $semester->id)
                    ->where(fn ($q) => $q->where('p1_id', $dosen->id_dosen)->orWhere('p2_id', $dosen->id_dosen))
                    ->pluck('mahasiswa_registrasi_id')
            )
            ->merge(
                TaSidang::query()
                    ->where('semester_id', $semester->id)
                    ->where(fn ($q) => $q->where('p1_id', $dosen->id_dosen)->orWhere('p2_id', $dosen->id_dosen))
                    ->pluck('mahasiswa_registrasi_id')
            )
            ->unique()
            ->values();

        if ($mhsIds->isEmpty()) {
            return collect();
        }

        return MahasiswaRegistrasi::query()
            ->whereIn('id_registrasi_mahasiswa', $mhsIds)
            ->orderBy('nama_mahasiswa')
            ->get();
    }

    public function canActAsStudent(?User $user, string $mahasiswaRegistrasiId, ?Semester $semester): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->isKaprodi($user) || $this->isSuperAdmin($user)) {
            return MahasiswaRegistrasi::query()
                ->where('id_registrasi_mahasiswa', $mahasiswaRegistrasiId)
                ->exists();
        }

        $dosen = $this->dosenForUser($user);
        if (! $dosen || ! $semester) {
            return false;
        }

        return TaSempro::query()
            ->where('semester_id', $semester->id)
            ->where('mahasiswa_registrasi_id', $mahasiswaRegistrasiId)
            ->where(fn ($q) => $q->where('p1_id', $dosen->id_dosen)->orWhere('p2_id', $dosen->id_dosen))
            ->exists()
            || TaSemhas::query()
                ->where('semester_id', $semester->id)
                ->where('mahasiswa_registrasi_id', $mahasiswaRegistrasiId)
                ->where(fn ($q) => $q->where('p1_id', $dosen->id_dosen)->orWhere('p2_id', $dosen->id_dosen))
                ->exists()
            || TaSidang::query()
                ->where('semester_id', $semester->id)
                ->where('mahasiswa_registrasi_id', $mahasiswaRegistrasiId)
                ->where(fn ($q) => $q->where('p1_id', $dosen->id_dosen)->orWhere('p2_id', $dosen->id_dosen))
                ->exists();
    }

    /**
     * Resolve active student context (own student profile OR impersonated student).
     *
     * @return array{
     *   semester: ?Semester,
     *   user: ?User,
     *   dosen: ?Dosen,
     *   mahasiswa: ?MahasiswaRegistrasi,
     *   is_acting_as: bool,
     *   can_act_as: bool,
     *   impersonatable_students: Collection<int, MahasiswaRegistrasi>,
     *   primary_role_label: string
     * }
     */
    public function resolve(Request $request): array
    {
        $user = $request->user();
        $semester = $this->activeSemester();
        $dosen = $this->dosenForUser($user);

        $canActAs = $this->isSuperAdmin($user) || $this->isKaprodi($user) || $this->isDosen($user);
        $impersonatable = $canActAs ? $this->impersonatableStudents($user, $semester) : collect();

        $actedId = $request->session()->get(self::SESSION_ACT_AS_KEY);
        $isActingAs = false;
        $mahasiswa = null;

        if ($actedId && $canActAs && $this->canActAsStudent($user, $actedId, $semester)) {
            $mahasiswa = MahasiswaRegistrasi::query()->find($actedId);
            $isActingAs = $mahasiswa !== null;
        }

        if (! $isActingAs && $this->isMahasiswa($user)) {
            $mahasiswa = $user->getMahasiswaProfile();
        }

        return [
            'semester' => $semester,
            'user' => $user,
            'dosen' => $dosen,
            'mahasiswa' => $mahasiswa,
            'is_acting_as' => $isActingAs,
            'can_act_as' => $canActAs,
            'impersonatable_students' => $impersonatable,
            'primary_role_label' => $this->primaryRoleLabel($user),
        ];
    }

    public function primaryRoleLabel(?User $user): string
    {
        if (! $user) {
            return 'Guest';
        }
        if ($this->isSuperAdmin($user)) {
            return 'Super Admin';
        }
        if ($this->isKaprodi($user)) {
            return 'Kaprodi';
        }
        if ($this->isKoordinator($user)) {
            return 'Koordinator Skripsi';
        }
        if ($this->isAdmin($user)) {
            return 'Admin';
        }
        if ($this->isDosen($user)) {
            return 'Dosen';
        }
        if ($this->isMahasiswa($user)) {
            return 'Mahasiswa';
        }

        return $user->getRoleNames()->first() ?? 'User';
    }

    /**
     * Audit trail fields when creating/updating records.
     *
     * @return array{updated_by: ?int, acted_by: ?int, acted_as_role: ?string}
     */
    public function auditFields(Request $request, bool $isCreating = false): array
    {
        $ctx = $this->resolve($request);
        $userId = $ctx['user']?->id;

        $fields = [
            'updated_by' => $userId,
            'acted_by' => $ctx['is_acting_as'] ? $userId : null,
            'acted_as_role' => $ctx['is_acting_as'] ? $ctx['primary_role_label'] : null,
        ];

        if ($isCreating) {
            $fields['created_by'] = $userId;
        }

        return $fields;
    }

    public function storeFile(UploadedFile $file, string $directory, ?string $oldPath = null): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $filename = Str::uuid()->toString() . '.' . $ext;
        $path = $file->storeAs($directory, $filename, 'public');

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $path;
    }

    public function authorizeDocumentReview(User $user, object $record): void
    {
        if ($this->isAdmin($user) || $this->isKaprodi($user) || $this->isKoordinator($user)) {
            return;
        }

        $dosen = $this->dosenForUser($user);
        if ($dosen && in_array($dosen->id_dosen, array_filter([
            $record->p1_id ?? null,
            $record->p2_id ?? null,
            $record->penguji_id ?? null,
        ]), true)) {
            return;
        }

        abort(403, 'Anda tidak berwenang mereview berkas mahasiswa ini.');
    }

    public function applyDocumentReview(object $record, string $docKey, string $decision, ?string $catatan, User $user): void
    {
        $reviews = is_array($record->berkas_reviews) ? $record->berkas_reviews : [];

        if ($decision === 'reset') {
            unset($reviews[$docKey]);
        } else {
            $reviews[$docKey] = [
                'status' => $decision,
                'catatan' => $decision === 'tolak' ? $catatan : null,
                'reviewed_by' => $user->id,
                'reviewed_by_name' => $user->name,
                'reviewed_at' => now()->toDateTimeString(),
            ];
        }

        $record->update([
            'berkas_reviews' => $reviews,
            'updated_by' => $user->id,
        ]);
    }

    public function clearRejectedReviews(object $record, array $uploadedColumns): array
    {
        $reviews = is_array($record->berkas_reviews) ? $record->berkas_reviews : [];
        $changed = false;

        foreach ($uploadedColumns as $col) {
            if (isset($reviews[$col]) && ($reviews[$col]['status'] ?? null) === 'tolak') {
                unset($reviews[$col]);
                $changed = true;
            }
        }

        return $changed ? ['berkas_reviews' => $reviews] : [];
    }
}
