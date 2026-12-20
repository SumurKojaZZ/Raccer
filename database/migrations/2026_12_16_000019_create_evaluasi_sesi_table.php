<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('evaluasi_sesi')) {
            return;
        }

        Schema::create('evaluasi_sesi', function (Blueprint $table) {
            $table->id('id_evaluasi');
            $table->unsignedBigInteger('id_jadwal');
            $table->unsignedBigInteger('id_siswa');
            $table->unsignedBigInteger('id_paket_siswa')->nullable();
            $table->unsignedBigInteger('id_tutor')->nullable();
            $table->json('nilai_rubrik');
            $table->text('catatan_ulasan');
            $table->string('pesan_penyemangat', 500)->nullable();
            $table->timestamps();

            $table->unique(['id_jadwal', 'id_siswa'], 'evaluasi_sesi_jadwal_siswa_unique');
            $table->index('id_siswa');
            $table->index('id_paket_siswa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluasi_sesi');
    }
};
