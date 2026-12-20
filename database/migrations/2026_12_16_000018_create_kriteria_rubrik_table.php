<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kriteria_rubrik')) {
            return;
        }

        Schema::create('kriteria_rubrik', function (Blueprint $table) {
            $table->id('id_kriteria');
            $table->string('program', 100)->default('Junior Robotics');
            $table->string('nama_aspek', 120);
            $table->text('deskripsi')->nullable();
            $table->string('skala_1', 60)->default('Mulai Berkembang');
            $table->string('skala_2', 60)->default('Berkembang');
            $table->string('skala_3', 60)->default('Cakap');
            $table->string('skala_4', 60)->default('Mahir');
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('is_aktif')->default(true);
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->unique(['program', 'nama_aspek'], 'kriteria_rubrik_program_aspek_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kriteria_rubrik');
    }
};
