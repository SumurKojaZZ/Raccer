<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengumuman')) {
            return;
        }

        Schema::table('pengumuman', function (Blueprint $table): void {
            if (! Schema::hasColumn('pengumuman', 'gambar')) {
                $table->string('gambar', 255)->nullable()->after('konten');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pengumuman')) {
            return;
        }

        Schema::table('pengumuman', function (Blueprint $table): void {
            if (Schema::hasColumn('pengumuman', 'gambar')) {
                $table->dropColumn('gambar');
            }
        });
    }
};
