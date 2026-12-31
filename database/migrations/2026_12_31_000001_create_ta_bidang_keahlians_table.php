<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ta_bidang_keahlians')) {
            Schema::create('ta_bidang_keahlians', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->nullable();
                $table->string('nama_bidang', 120)->unique();
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('ta_bidang_keahlians')->insert([
                ['kode' => 'STR', 'nama_bidang' => 'Struktur', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
                ['kode' => 'AIR', 'nama_bidang' => 'Keairan', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
                ['kode' => 'MK', 'nama_bidang' => 'Manajemen Konstruksi', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
                ['kode' => 'JLN', 'nama_bidang' => 'Kons. Jalan Raya', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
                ['kode' => 'TBM', 'nama_bidang' => 'Tanah dan Bahan Material', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ta_bidang_keahlians');
    }
};
