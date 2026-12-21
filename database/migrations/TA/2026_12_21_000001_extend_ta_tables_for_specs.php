<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ta_sempros', function (Blueprint $table) {
            if (! Schema::hasColumn('ta_sempros', 'transkrip_path')) {
                $table->string('transkrip_path')->nullable()->after('kartu_konsultasi_path');
                $table->string('draft_proposal_path')->nullable()->after('transkrip_path');
                $table->string('krs_path')->nullable()->after('draft_proposal_path');
                $table->string('cek_plagiasi_path')->nullable()->after('krs_path');
                $table->string('bukti_pembayaran_path')->nullable()->after('cek_plagiasi_path');
            }
            if (! Schema::hasColumn('ta_sempros', 'sesi_ujian')) {
                $table->unsignedTinyInteger('sesi_ujian')->nullable()->after('waktu_ujian');
            }
            if (! Schema::hasColumn('ta_sempros', 'bidang_keahlian_kompre')) {
                $table->string('bidang_keahlian_kompre', 100)->nullable()->after('tema_keahlian');
            }
            if (! Schema::hasColumn('ta_sempros', 'penilaian_pelaksanaan_path')) {
                $table->string('penilaian_pelaksanaan_path')->nullable()->after('undangan_terbit_at');
                $table->string('berita_acara_sempro_path')->nullable()->after('penilaian_pelaksanaan_path');
                $table->string('nilai_kompre_path')->nullable()->after('kesepakatan_bersama_path');
                $table->string('berita_acara_kompre_path')->nullable()->after('nilai_kompre_path');
            }
            if (! Schema::hasColumn('ta_sempros', 'validasi_admin_selesai')) {
                $table->boolean('validasi_admin_selesai')->default(false)->after('acc_akhir_pu_by');
                $table->timestamp('validasi_admin_selesai_at')->nullable()->after('validasi_admin_selesai');
                $table->foreignId('validasi_admin_selesai_by')->nullable()->constrained('users')->nullOnDelete()->after('validasi_admin_selesai_at');
            }
        });

        Schema::table('ta_semhas', function (Blueprint $table) {
            if (! Schema::hasColumn('ta_semhas', 'kartu_konsultasi_path')) {
                $table->string('kartu_konsultasi_path')->nullable()->after('ss_sempro_path');
                $table->string('transkrip_path')->nullable()->after('kartu_konsultasi_path');
                $table->string('krs_path')->nullable()->after('transkrip_path');
                $table->string('bukti_pembayaran_path')->nullable()->after('krs_path');
            }
            if (! Schema::hasColumn('ta_semhas', 'sesi_ujian')) {
                $table->unsignedTinyInteger('sesi_ujian')->nullable()->after('waktu_ujian');
            }
            if (! Schema::hasColumn('ta_semhas', 'form_pendaftaran_path')) {
                $table->string('form_pendaftaran_path')->nullable()->after('ruangan_ujian');
                $table->string('berita_acara_path')->nullable()->after('form_pendaftaran_path');
                $table->string('penilaian_semhas_path')->nullable()->after('berita_acara_path');
                $table->string('saran_rekomendasi_path')->nullable()->after('penilaian_semhas_path');
            }
        });

        Schema::table('ta_sidangs', function (Blueprint $table) {
            if (! Schema::hasColumn('ta_sidangs', 'bukti_pembayaran_path')) {
                $table->string('bukti_pembayaran_path')->nullable()->after('draft_ta_path');
                $table->string('ktp_path')->nullable()->after('bukti_pembayaran_path');
                $table->string('ijazah_legalisir_path')->nullable()->after('ktp_path');
                $table->string('transkrip_path')->nullable()->after('ijazah_legalisir_path');
                $table->string('krs_path')->nullable()->after('transkrip_path');
                $table->string('kartu_konsultasi_path')->nullable()->after('krs_path');
                $table->string('sertifikat_toefl_path')->nullable()->after('kartu_konsultasi_path');
                $table->string('sertifikat_komputer_path')->nullable()->after('sertifikat_toefl_path');
            }
            if (! Schema::hasColumn('ta_sidangs', 'sesi_ujian')) {
                $table->unsignedTinyInteger('sesi_ujian')->nullable()->after('waktu_ujian');
            }
            if (! Schema::hasColumn('ta_sidangs', 'berita_acara_path')) {
                $table->string('berita_acara_path')->nullable()->after('ruangan_ujian');
                $table->string('nilai_sidang_path')->nullable()->after('berita_acara_path');
                $table->string('nilai_luaran_path')->nullable()->after('nilai_sidang_path');
                $table->string('permintaan_revisi_path')->nullable()->after('nilai_luaran_path');
                $table->string('pernyataan_kesediaan_revisi_path')->nullable()->after('permintaan_revisi_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ta_sempros', function (Blueprint $table) {
            $table->dropConstrainedForeignId('validasi_admin_selesai_by');
            $table->dropColumn([
                'transkrip_path', 'draft_proposal_path', 'krs_path', 'cek_plagiasi_path', 'bukti_pembayaran_path',
                'sesi_ujian', 'bidang_keahlian_kompre',
                'penilaian_pelaksanaan_path', 'berita_acara_sempro_path', 'nilai_kompre_path', 'berita_acara_kompre_path',
                'validasi_admin_selesai', 'validasi_admin_selesai_at',
            ]);
        });

        Schema::table('ta_semhas', function (Blueprint $table) {
            $table->dropColumn([
                'kartu_konsultasi_path', 'transkrip_path', 'krs_path', 'bukti_pembayaran_path',
                'sesi_ujian',
                'form_pendaftaran_path', 'berita_acara_path', 'penilaian_semhas_path', 'saran_rekomendasi_path',
            ]);
        });

        Schema::table('ta_sidangs', function (Blueprint $table) {
            $table->dropColumn([
                'bukti_pembayaran_path', 'ktp_path', 'ijazah_legalisir_path', 'transkrip_path',
                'krs_path', 'kartu_konsultasi_path', 'sertifikat_toefl_path', 'sertifikat_komputer_path',
                'sesi_ujian',
                'berita_acara_path', 'nilai_sidang_path', 'nilai_luaran_path', 'permintaan_revisi_path', 'pernyataan_kesediaan_revisi_path',
            ]);
        });
    }
};
