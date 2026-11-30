<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 100);
            $table->string('objek_tipe')->nullable();
            $table->string('objek_id')->nullable();
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();
            $table->text('alasan')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('waktu')->useCurrent();
            $table->timestamps();

            $table->index(['objek_tipe', 'objek_id']);
            $table->index(['user_id', 'waktu']);
            $table->index('aksi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
