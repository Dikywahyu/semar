<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ta_dosen_quotas')) {
            Schema::create('ta_dosen_quotas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
                $table->string('dosen_id', 36);
                $table->foreign('dosen_id')->references('id_dosen')->on('dosens')->cascadeOnDelete();
                $table->unsignedInteger('max_p1_quota')->default(10);
                $table->string('notes')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['semester_id', 'dosen_id'], 'ta_dosen_quotas_sem_dosen_uq');
            });
        }

        if (! Schema::hasTable('ta_sempros')) {
            Schema::create('ta_sempros', function (Blueprint $table) {
                $table->id();
                $table->string('mahasiswa_registrasi_id', 36);
                $table->foreign('mahasiswa_registrasi_id')
                    ->references('id_registrasi_mahasiswa')
                    ->on('mahasiswa_registrasis')
                    ->cascadeOnDelete();
                $table->foreignId('semester_id')->nullable()->constrained('semesters')->restrictOnDelete();

                $table->string('tema_keahlian');
                $table->string('judul')->nullable();
                $table->string('p1_id', 36)->nullable();
                $table->foreign('p1_id')->references('id_dosen')->on('dosens')->nullOnDelete();
                $table->string('p2_id', 36)->nullable();
                $table->foreign('p2_id')->references('id_dosen')->on('dosens')->nullOnDelete();
                $table->string('penguji_id', 36)->nullable();
                $table->foreign('penguji_id')->references('id_dosen')->on('dosens')->nullOnDelete();

                $table->string('nomor_sk')->nullable();
                $table->timestamp('sk_terbit_at')->nullable();

                // Pra-Ujian
                $table->string('kartu_konsultasi_path')->nullable();
                $table->boolean('acc_konsultasi_p1')->default(false);
                $table->timestamp('acc_konsultasi_p1_at')->nullable();
                $table->foreignId('acc_konsultasi_p1_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_konsultasi_p2')->default(false);
                $table->timestamp('acc_konsultasi_p2_at')->nullable();
                $table->foreignId('acc_konsultasi_p2_by')->nullable()->constrained('users')->nullOnDelete();

                $table->date('tanggal_ujian_usulan')->nullable();
                $table->time('waktu_ujian_usulan')->nullable();
                $table->date('tanggal_ujian')->nullable();
                $table->time('waktu_ujian')->nullable();
                $table->string('ruangan_ujian')->nullable();
                $table->timestamp('undangan_terbit_at')->nullable();

                // Pasca-Ujian
                $table->string('kesepakatan_bersama_path')->nullable();
                $table->string('draft_final_path')->nullable();
                $table->string('kartu_puas_path')->nullable();

                $table->boolean('acc_akhir_p1')->default(false);
                $table->timestamp('acc_akhir_p1_at')->nullable();
                $table->foreignId('acc_akhir_p1_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_akhir_p2')->default(false);
                $table->timestamp('acc_akhir_p2_at')->nullable();
                $table->foreignId('acc_akhir_p2_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_akhir_pu')->default(false);
                $table->timestamp('acc_akhir_pu_at')->nullable();
                $table->foreignId('acc_akhir_pu_by')->nullable()->constrained('users')->nullOnDelete();

                $table->string('status', 40)->default('pengajuan_awal');

                // Audit trail
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('acted_as_role', 60)->nullable();
                $table->timestamps();

                $table->unique(['mahasiswa_registrasi_id', 'semester_id'], 'ta_sempros_mhs_sem_uq');
                $table->index(['semester_id', 'status'], 'ta_sempros_sem_status_idx');
            });
        }

        if (! Schema::hasTable('ta_semhas')) {
            Schema::create('ta_semhas', function (Blueprint $table) {
                $table->id();
                $table->string('mahasiswa_registrasi_id', 36);
                $table->foreign('mahasiswa_registrasi_id')
                    ->references('id_registrasi_mahasiswa')
                    ->on('mahasiswa_registrasis')
                    ->cascadeOnDelete();
                $table->foreignId('semester_id')->nullable()->constrained('semesters')->restrictOnDelete();
                $table->foreignId('ta_sempro_id')->nullable()->constrained('ta_sempros')->nullOnDelete();

                $table->string('judul')->nullable();
                $table->string('p1_id', 36)->nullable();
                $table->foreign('p1_id')->references('id_dosen')->on('dosens')->nullOnDelete();
                $table->string('p2_id', 36)->nullable();
                $table->foreign('p2_id')->references('id_dosen')->on('dosens')->nullOnDelete();

                // Tahap Awal: Syarat & Verifikasi Koordinator + Kaprodi
                $table->string('ss_capstone_path')->nullable();
                $table->string('ss_sempro_path')->nullable();
                $table->boolean('verifikasi_koordinator')->default(false);
                $table->timestamp('verifikasi_koordinator_at')->nullable();
                $table->foreignId('verifikasi_koordinator_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('verifikasi_kaprodi')->default(false);
                $table->timestamp('verifikasi_kaprodi_at')->nullable();
                $table->foreignId('verifikasi_kaprodi_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('catatan_verifikasi')->nullable();

                // Pendaftaran Semhas & Draft
                $table->string('draft_semhas_path')->nullable();
                $table->boolean('acc_draft_p1')->default(false);
                $table->timestamp('acc_draft_p1_at')->nullable();
                $table->foreignId('acc_draft_p1_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_draft_p2')->default(false);
                $table->timestamp('acc_draft_p2_at')->nullable();
                $table->foreignId('acc_draft_p2_by')->nullable()->constrained('users')->nullOnDelete();

                $table->date('tanggal_ujian')->nullable();
                $table->time('waktu_ujian')->nullable();
                $table->string('ruangan_ujian')->nullable();

                // Pasca-Ujian
                $table->string('daftar_hadir_path')->nullable();
                $table->text('saran_rekomendasi')->nullable();
                $table->boolean('acc_akhir_p1')->default(false);
                $table->timestamp('acc_akhir_p1_at')->nullable();
                $table->foreignId('acc_akhir_p1_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_akhir_p2')->default(false);
                $table->timestamp('acc_akhir_p2_at')->nullable();
                $table->foreignId('acc_akhir_p2_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_akhir_kaprodi')->default(false);
                $table->timestamp('acc_akhir_kaprodi_at')->nullable();
                $table->foreignId('acc_akhir_kaprodi_by')->nullable()->constrained('users')->nullOnDelete();

                // Bukti Penyelesaian hanya diterbitkan Super Admin
                $table->timestamp('bukti_selesai_terbit_at')->nullable();
                $table->foreignId('bukti_selesai_by')->nullable()->constrained('users')->nullOnDelete();

                $table->string('status', 40)->default('pengajuan_syarat');

                // Audit trail
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('acted_as_role', 60)->nullable();
                $table->timestamps();

                $table->unique(['mahasiswa_registrasi_id', 'semester_id'], 'ta_semhas_mhs_sem_uq');
                $table->index(['semester_id', 'status'], 'ta_semhas_sem_status_idx');
            });
        }

        if (! Schema::hasTable('ta_sidangs')) {
            Schema::create('ta_sidangs', function (Blueprint $table) {
                $table->id();
                $table->string('mahasiswa_registrasi_id', 36);
                $table->foreign('mahasiswa_registrasi_id')
                    ->references('id_registrasi_mahasiswa')
                    ->on('mahasiswa_registrasis')
                    ->cascadeOnDelete();
                $table->foreignId('semester_id')->nullable()->constrained('semesters')->restrictOnDelete();
                $table->foreignId('ta_semhas_id')->nullable()->constrained('ta_semhas')->nullOnDelete();

                $table->string('judul')->nullable();
                $table->string('p1_id', 36)->nullable();
                $table->foreign('p1_id')->references('id_dosen')->on('dosens')->nullOnDelete();
                $table->string('p2_id', 36)->nullable();
                $table->foreign('p2_id')->references('id_dosen')->on('dosens')->nullOnDelete();
                $table->string('penguji_id', 36)->nullable();
                $table->foreign('penguji_id')->references('id_dosen')->on('dosens')->nullOnDelete();
                $table->string('nomor_sk')->nullable();

                // Tahap Awal
                $table->string('ss_semhas_path')->nullable();
                $table->string('bukti_artikel_path')->nullable();
                $table->string('draft_ta_path')->nullable();
                $table->boolean('acc_awal_p1')->default(false);
                $table->timestamp('acc_awal_p1_at')->nullable();
                $table->foreignId('acc_awal_p1_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_awal_p2')->default(false);
                $table->timestamp('acc_awal_p2_at')->nullable();
                $table->foreignId('acc_awal_p2_by')->nullable()->constrained('users')->nullOnDelete();

                $table->boolean('verifikasi_admin')->default(false);
                $table->timestamp('verifikasi_admin_at')->nullable();
                $table->foreignId('verifikasi_admin_by')->nullable()->constrained('users')->nullOnDelete();

                $table->date('tanggal_ujian')->nullable();
                $table->time('waktu_ujian')->nullable();
                $table->string('ruangan_ujian')->nullable();

                // Pelaksanaan & Penyelesaian
                $table->string('luaran_ta_path')->nullable();
                $table->string('final_ta_pdf_path')->nullable();
                $table->string('kartu_puas_path')->nullable();

                $table->boolean('acc_akhir_p1')->default(false);
                $table->timestamp('acc_akhir_p1_at')->nullable();
                $table->foreignId('acc_akhir_p1_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_akhir_p2')->default(false);
                $table->timestamp('acc_akhir_p2_at')->nullable();
                $table->foreignId('acc_akhir_p2_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('acc_akhir_pu')->default(false);
                $table->timestamp('acc_akhir_pu_at')->nullable();
                $table->foreignId('acc_akhir_pu_by')->nullable()->constrained('users')->nullOnDelete();

                $table->string('status', 40)->default('pengajuan_awal');

                // Audit trail
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('acted_as_role', 60)->nullable();
                $table->timestamps();

                $table->unique(['mahasiswa_registrasi_id', 'semester_id'], 'ta_sidangs_mhs_sem_uq');
                $table->index(['semester_id', 'status'], 'ta_sidangs_sem_status_idx');
            });
        }

        if (! Schema::hasTable('ta_penilaians')) {
            Schema::create('ta_penilaians', function (Blueprint $table) {
                $table->id();
                $table->string('stage', 30); // sempro_pelaksanaan, sempro_komprehensif, semhas, sidang_ta
                $table->unsignedBigInteger('stage_record_id');
                $table->string('evaluator_role', 10); // P1, P2, PU, KAPRODI
                $table->string('evaluator_id', 36)->nullable();
                $table->foreign('evaluator_id')->references('id_dosen')->on('dosens')->nullOnDelete();
                $table->decimal('nilai', 5, 2);
                $table->text('catatan')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['stage', 'stage_record_id', 'evaluator_role'], 'ta_penilaians_stage_record_role_uq');
                $table->index(['stage', 'stage_record_id'], 'ta_penilaians_stage_record_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ta_penilaians');
        Schema::dropIfExists('ta_sidangs');
        Schema::dropIfExists('ta_semhas');
        Schema::dropIfExists('ta_sempros');
        Schema::dropIfExists('ta_dosen_quotas');
    }
};
