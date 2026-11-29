<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('capstone_groups', function (Blueprint $table) {
            if (!Schema::hasColumn('capstone_groups', 'nomor_surat')) {
                $table->string('nomor_surat')->nullable()->after('title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('capstone_groups', function (Blueprint $table) {
            if (Schema::hasColumn('capstone_groups', 'nomor_surat')) {
                $table->dropColumn('nomor_surat');
            }
        });
    }
};
