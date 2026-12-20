<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rapor_akhir_paket')) {
            return;
        }

        Schema::create('rapor_akhir_paket', function (Blueprint $table) {
            $table->id('id_rapor');
            $table->unsignedBigInteger('id_siswa');
            $table->unsignedBigInteger('id_paket_siswa')->nullable();
            $table->string('program', 100)->default('Junior Robotics');
            $table->json('rangkuman_rubrik');
            $table->text('kesimpulan_ulasan');
            $table->text('pesan_penyemangat')->nullable();
            $table->string('status_rapor', 30)->default('Draft');
            $table->timestamp('dipublikasikan_pada')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('id_siswa');
            $table->index('id_paket_siswa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapor_akhir_paket');
    }
};
