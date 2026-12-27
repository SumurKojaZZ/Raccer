<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('log_reset_kredensial')) {
            return;
        }

        Schema::create('log_reset_kredensial', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_keluarga')->nullable();
            $table->string('target_type', 30);
            $table->unsignedBigInteger('target_id');
            $table->string('target_username', 100)->nullable();
            $table->string('aksi', 60);
            $table->unsignedBigInteger('pelaku_id')->nullable();
            $table->string('pelaku_nama', 150);
            $table->string('pelaku_role', 30)->default('Admin');
            $table->string('ip_address', 45)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_reset_kredensial');
    }
};
