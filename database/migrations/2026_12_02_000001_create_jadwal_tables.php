<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mata pelajaran, jam pelajaran global, dan jadwal pelajaran per kelas (FR-08). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->nullable()->unique();
            $table->string('nama')->unique();
            $table->string('kode_asc', 50)->nullable()->index(); // disiapkan untuk impor aSc Timetables
            $table->timestamps();
        });

        // Satu tabel jam pelajaran untuk seluruh kelas (K2). urutan = "jam ke-".
        Schema::create('jam_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('urutan')->unique();
            $table->string('label')->nullable(); // mis. "Istirahat 1"
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('jenis', 12)->default('pelajaran'); // pelajaran / istirahat
            $table->timestamps();
        });

        Schema::create('jadwal_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->unsignedTinyInteger('hari'); // 1 = Senin ... 7 = Minggu (ISO)
            $table->foreignId('jam_pelajaran_id')->constrained('jam_pelajaran')->restrictOnDelete();
            $table->timestamps();

            // Satu guru tidak boleh mengajar dua kelas pada jam yang sama, dan satu kelas
            // tidak boleh punya dua pelajaran pada jam yang sama.
            $table->unique(['guru_id', 'hari', 'jam_pelajaran_id'], 'jadwal_guru_hari_jam_unik');
            $table->unique(['kelas_id', 'hari', 'jam_pelajaran_id'], 'jadwal_kelas_hari_jam_unik');
            $table->index(['hari', 'jam_pelajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pelajaran');
        Schema::dropIfExists('jam_pelajaran');
        Schema::dropIfExists('mata_pelajaran');
    }
};
