<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('siswa') || ! Schema::hasColumn('siswa', 'status_siswa')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE siswa MODIFY status_siswa VARCHAR(30) NOT NULL DEFAULT 'Aktif'");

            return;
        }

        Schema::table('siswa', function (Blueprint $table): void {
            $table->string('status_siswa', 30)->default('Aktif')->change();
        });
    }

    public function down(): void
    {
        // Biarkan kolom tetap VARCHAR(30) agar data 'Non-Aktif' / 'Alumni' tidak terpotong saat rollback.
    }
};
