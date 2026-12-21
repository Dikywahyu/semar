<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capstone_groups', function (Blueprint $table) {
            if (! Schema::hasColumn('capstone_groups', 'payment_proof_file')) {
                $table->string('payment_proof_file')->nullable()->after('structural_calculation_file');
            }
            if (! Schema::hasColumn('capstone_groups', 'kpi_rejection_reason')) {
                $table->text('kpi_rejection_reason')->nullable()->after('kpi_approval');
            }
        });
    }

    public function down(): void
    {
        Schema::table('capstone_groups', function (Blueprint $table) {
            $table->dropColumn(['payment_proof_file', 'kpi_rejection_reason']);
        });
    }
};
