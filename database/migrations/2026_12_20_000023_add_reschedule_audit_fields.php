<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reschedule')) {
            Schema::table('reschedule', function (Blueprint $table): void {
                if (! Schema::hasColumn('reschedule', 'jadwal_id')) {
                    $table->unsignedBigInteger('jadwal_id')->nullable()->after('id');
                }
                if (! Schema::hasColumn('reschedule', 'tutor')) {
                    $table->string('tutor')->nullable()->after('kelas');
                }
                if (! Schema::hasColumn('reschedule', 'tanggal_lama')) {
                    $table->date('tanggal_lama')->nullable()->after('jadwal_lama');
                }
                if (! Schema::hasColumn('reschedule', 'tanggal_baru')) {
                    $table->date('tanggal_baru')->nullable()->after('jadwal_baru');
                }
                if (! Schema::hasColumn('reschedule', 'alasan')) {
                    $table->text('alasan')->nullable()->after('tanggal_baru');
                }
                if (! Schema::hasColumn('reschedule', 'pelaku_id')) {
                    $table->unsignedBigInteger('pelaku_id')->nullable()->after('alasan');
                }
                if (! Schema::hasColumn('reschedule', 'pelaku_nama')) {
                    $table->string('pelaku_nama')->nullable()->after('pelaku_id');
                }
                if (! Schema::hasColumn('reschedule', 'pelaku_role')) {
                    $table->string('pelaku_role', 30)->nullable()->after('pelaku_nama');
                }
            });
        }

        if (Schema::hasTable('jadwal')) {
            Schema::table('jadwal', function (Blueprint $table): void {
                if (! Schema::hasColumn('jadwal', 'is_rescheduled')) {
                    $table->boolean('is_rescheduled')->default(false)->after('status');
                }
                if (! Schema::hasColumn('jadwal', 'alasan_reschedule')) {
                    $table->text('alasan_reschedule')->nullable()->after('is_rescheduled');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reschedule')) {
            Schema::table('reschedule', function (Blueprint $table): void {
                foreach (['pelaku_role', 'pelaku_nama', 'pelaku_id', 'alasan', 'tanggal_baru', 'tanggal_lama', 'tutor', 'jadwal_id'] as $col) {
                    if (Schema::hasColumn('reschedule', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('jadwal')) {
            Schema::table('jadwal', function (Blueprint $table): void {
                foreach (['alasan_reschedule', 'is_rescheduled'] as $col) {
                    if (Schema::hasColumn('jadwal', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
