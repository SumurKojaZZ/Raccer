<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('program_kelas')) {
            Schema::create('program_kelas', function (Blueprint $table): void {
                $table->increments('id_program');
                $table->string('nama_program', 100)->unique();
                $table->string('jenjang', 30)->default('TK & SD');
                $table->text('deskripsi')->nullable();
                $table->boolean('status_aktif')->default(true);
                $table->integer('urutan')->default(1);
                $table->timestamps();
            });
        }

        $defaults = [
            ['nama_program' => 'Junior Robotics', 'jenjang' => 'TK & SD', 'deskripsi' => 'Pengenalan dasar robotika mekanik dan logika sensor.', 'status_aktif' => true, 'urutan' => 1],
            ['nama_program' => 'Robotic Scratch', 'jenjang' => 'SD', 'deskripsi' => 'Pemrograman visual blok Scratch untuk kontrol robot.', 'status_aktif' => true, 'urutan' => 2],
            ['nama_program' => 'Python for Kids', 'jenjang' => 'SD & SMP', 'deskripsi' => 'Dasar pemrograman teks Python untuk anak.', 'status_aktif' => true, 'urutan' => 3],
            ['nama_program' => 'Arduino Explorer', 'jenjang' => 'SD & SMP', 'deskripsi' => 'Eksplorasi mikrokontroler Arduino dan rangkaian elektronik.', 'status_aktif' => true, 'urutan' => 4],
            ['nama_program' => 'AI Builder', 'jenjang' => 'SD & SMP', 'deskripsi' => 'Pengenalan kecerdasan buatan dan proyek otomasi.', 'status_aktif' => true, 'urutan' => 5],
            ['nama_program' => 'IoT Smart Home', 'jenjang' => 'SMP', 'deskripsi' => 'Proyek Internet of Things dan kendali perangkat pintar.', 'status_aktif' => true, 'urutan' => 6],
        ];

        $now = now();
        foreach ($defaults as $row) {
            DB::table('program_kelas')->insertOrIgnore(array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('program_kelas');
    }
};
