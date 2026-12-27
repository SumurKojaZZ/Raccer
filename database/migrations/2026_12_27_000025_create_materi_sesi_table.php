<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('materi_sesi')) {
            return;
        }

        Schema::create('materi_sesi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_jadwal')->index();
            $table->string('judul_topik', 180);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_tuntas')->default(false);
            $table->timestamp('tuntas_pada')->nullable();
            $table->string('modul_path', 255)->nullable();
            $table->string('modul_nama_asli', 255)->nullable();
            $table->string('modul_mime', 100)->nullable();
            $table->unsignedBigInteger('modul_ukuran')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materi_sesi');
    }
};

