<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Izin tidak mengajar guru: diajukan guru, diputuskan Kepala Sekolah (atau Waka Kurikulum bila didelegasikan).
 * Sesi guru yang tertutup izin disetujui tidak dihitung jam kosong. Rentang tanggal; jam opsional untuk satu hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('izin_mengajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->unsignedTinyInteger('jam_dari')->nullable();
            $table->unsignedTinyInteger('jam_sampai')->nullable();
            $table->string('jenis', 20);
            $table->text('alasan');
            $table->string('status', 20)->default('diajukan');
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->text('catatan_keputusan')->nullable();
            $table->timestamps();

            $table->index(['guru_id', 'status']);
            $table->index(['status', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('izin_mengajar');
    }
};
