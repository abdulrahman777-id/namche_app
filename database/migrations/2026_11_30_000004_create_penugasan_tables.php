<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel penugasan (FR-02). Tabel guru dan kelas baru dibuat di Fase 2,
 * sehingga guru_id dan kelas_id sementara berupa bigint tanpa foreign key.
 * Foreign key ditambahkan oleh migrasi Fase 2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wali_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('kelas_id');
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['kelas_id', 'tahun_ajaran_id']); // satu wali per kelas
            $table->index('guru_id');
        });

        Schema::create('penugasan_bk', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('kelas_id');
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['guru_id', 'kelas_id', 'tahun_ajaran_id']);
        });

        Schema::create('bidang_waka', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        Schema::create('penugasan_waka', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guru_id');
            $table->foreignId('bidang_id')->constrained('bidang_waka')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['guru_id', 'bidang_id', 'tahun_ajaran_id']);
        });

        Schema::create('jadwal_piket', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guru_id');
            $table->unsignedTinyInteger('hari'); // 1 = Senin ... 7 = Minggu (ISO)
            $table->timestamps();

            $table->unique(['guru_id', 'hari']);
        });

        Schema::create('piket_pengganti', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guru_id');
            $table->date('tanggal');
            $table->timestamps();

            $table->unique(['guru_id', 'tanggal']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('piket_pengganti');
        Schema::dropIfExists('jadwal_piket');
        Schema::dropIfExists('penugasan_waka');
        Schema::dropIfExists('bidang_waka');
        Schema::dropIfExists('penugasan_bk');
        Schema::dropIfExists('wali_kelas');
    }
};
