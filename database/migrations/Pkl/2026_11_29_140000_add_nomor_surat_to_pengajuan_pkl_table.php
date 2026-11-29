<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pengajuan_pkl', function (Blueprint $table) {
            if (!Schema::hasColumn('pengajuan_pkl', 'nomor_surat')) {
                $table->string('nomor_surat')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_pkl', function (Blueprint $table) {
            if (Schema::hasColumn('pengajuan_pkl', 'nomor_surat')) {
                $table->dropColumn('nomor_surat');
            }
        });
    }
};
