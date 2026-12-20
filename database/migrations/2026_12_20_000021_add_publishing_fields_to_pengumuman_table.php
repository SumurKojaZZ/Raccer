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
            if (! Schema::hasColumn('pengumuman', 'tanggal_tayang')) {
                $table->date('tanggal_tayang')->nullable()->after('tanggal');
            }

            if (! Schema::hasColumn('pengumuman', 'target_audiens')) {
                $table->string('target_audiens', 30)->default('Semua')->after('tanggal_tayang');
            }

            if (! Schema::hasColumn('pengumuman', 'status')) {
                $table->string('status', 20)->default('Publikasi')->after('target_audiens');
            }

            if (! Schema::hasColumn('pengumuman', 'dibuat_oleh')) {
                $table->unsignedBigInteger('dibuat_oleh')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pengumuman')) {
            return;
        }

        Schema::table('pengumuman', function (Blueprint $table): void {
            foreach (['dibuat_oleh', 'status', 'target_audiens', 'tanggal_tayang'] as $column) {
                if (Schema::hasColumn('pengumuman', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
