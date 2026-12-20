<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('log_koreksi_presensi')) {
            return;
        }

        Schema::create('log_koreksi_presensi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_jadwal');
            $table->unsignedBigInteger('id_siswa');
            $table->unsignedBigInteger('id_peserta_jadwal')->nullable();
            $table->string('status_lama', 50)->nullable();
            $table->string('status_baru', 50);
            $table->integer('delta_sesi')->default(0);
            $table->text('alasan');
            $table->unsignedBigInteger('pelaku_id')->nullable();
            $table->string('pelaku_nama');
            $table->string('pelaku_role', 30)->default('Admin');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_koreksi_presensi');
    }
};
