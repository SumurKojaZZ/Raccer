<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('siswa') && ! Schema::hasColumn('siswa', 'bukti_pembayaran')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->string('bukti_pembayaran', 255)->nullable()->after('status_pembayaran');
            });
        }

        if (Schema::hasTable('paket_siswa') && ! Schema::hasColumn('paket_siswa', 'bukti_pembayaran')) {
            Schema::table('paket_siswa', function (Blueprint $table) {
                $table->string('bukti_pembayaran', 255)->nullable()->after('metode_pembayaran');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'bukti_pembayaran')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->dropColumn('bukti_pembayaran');
            });
        }

        if (Schema::hasTable('paket_siswa') && Schema::hasColumn('paket_siswa', 'bukti_pembayaran')) {
            Schema::table('paket_siswa', function (Blueprint $table) {
                $table->dropColumn('bukti_pembayaran');
            });
        }
    }
};
