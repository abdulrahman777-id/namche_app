<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rujukan_bk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('pengirim_guru_id')->constrained('guru')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->text('alasan');
            $table->string('status', 10)->default('baru');
            $table->foreignId('diputuskan_oleh_guru_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->text('alasan_penolakan')->nullable();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->foreignId('catatan_bk_id')->nullable()->constrained('catatan_bk')->nullOnDelete();
            $table->timestamps();

            $table->index(['kelas_id', 'status']);
            $table->index(['pengirim_guru_id', 'status']);
            $table->index('siswa_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rujukan_bk');
    }
};
