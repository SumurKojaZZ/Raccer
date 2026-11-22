<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * Backlog B-29: Menautkan dan memperbarui link kelas online
     */
    public function up(): void
    {
        if (Schema::hasTable('jadwal')) {
            Schema::table('jadwal', function (Blueprint $table) {
                if (!Schema::hasColumn('jadwal', 'link_kelas')) {
                    $table->string('link_kelas', 500)->nullable()->after('moda');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('jadwal')) {
            Schema::table('jadwal', function (Blueprint $table) {
                if (Schema::hasColumn('jadwal', 'link_kelas')) {
                    $table->dropColumn('link_kelas');
                }
            });
        }
    }
};
