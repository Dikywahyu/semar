<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ta_ruangans')) {
            Schema::create('ta_ruangans', function (Blueprint $table) {
                $table->id();
                $table->string('kode_ruangan', 30)->nullable();
                $table->string('nama_ruangan', 120)->unique();
                $table->unsignedInteger('kapasitas')->nullable();
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });

            DB::table('ta_ruangans')->insert([
                ['kode_ruangan' => 'R1', 'nama_ruangan' => 'Ruang 1', 'kapasitas' => 20, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()],
                ['kode_ruangan' => 'R2', 'nama_ruangan' => 'Ruang 2', 'kapasitas' => 20, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()],
                ['kode_ruangan' => 'R3', 'nama_ruangan' => 'Ruang 3', 'kapasitas' => 20, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (! Schema::hasTable('ta_sesis')) {
            Schema::create('ta_sesis', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('urutan')->unique();
                $table->string('nama_sesi', 80);
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });

            DB::table('ta_sesis')->insert([
                ['urutan' => 1, 'nama_sesi' => 'Sesi 1', 'jam_mulai' => '08:30:00', 'jam_selesai' => '09:30:00', 'aktif' => true, 'created_at' => now(), 'updated_at' => now()],
                ['urutan' => 2, 'nama_sesi' => 'Sesi 2', 'jam_mulai' => '09:30:00', 'jam_selesai' => '10:30:00', 'aktif' => true, 'created_at' => now(), 'updated_at' => now()],
                ['urutan' => 3, 'nama_sesi' => 'Sesi 3', 'jam_mulai' => '10:30:00', 'jam_selesai' => '11:30:00', 'aktif' => true, 'created_at' => now(), 'updated_at' => now()],
                ['urutan' => 4, 'nama_sesi' => 'Sesi 4', 'jam_mulai' => '13:00:00', 'jam_selesai' => '14:00:00', 'aktif' => true, 'created_at' => now(), 'updated_at' => now()],
                ['urutan' => 5, 'nama_sesi' => 'Sesi 5', 'jam_mulai' => '14:00:00', 'jam_selesai' => '15:00:00', 'aktif' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ta_sesis');
        Schema::dropIfExists('ta_ruangans');
    }
};
