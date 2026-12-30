<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['ta_sempros', 'ta_semhas', 'ta_sidangs'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'berkas_reviews')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->json('berkas_reviews')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['ta_sempros', 'ta_semhas', 'ta_sidangs'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'berkas_reviews')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('berkas_reviews');
                });
            }
        }
    }
};
