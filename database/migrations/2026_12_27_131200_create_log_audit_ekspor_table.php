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
        if (Schema::hasTable('log_audit_ekspor')) {
            return;
        }

        Schema::create('log_audit_ekspor', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis_ekspor', 80)->index();
            $table->string('nama_berkas', 180);
            $table->unsignedInteger('jumlah_baris')->default(0);
            $table->json('filter_aktif')->nullable();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('admin_username', 100)->nullable();
            $table->string('admin_nama', 150);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_audit_ekspor');
    }
};
