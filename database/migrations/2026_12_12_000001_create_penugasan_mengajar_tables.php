<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penugasan mengajar: (1) mata pelajaran yang dapat diampu setiap guru (boleh lebih dari satu) dan
 * (2) kelas yang diampu guru untuk mata pelajaran tertentu. Kelas sudah terikat pada tahun ajaran,
 * sehingga penugasan kelas otomatis per tahun ajaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru_mata_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['guru_id', 'mata_pelajaran_id']);
        });

        Schema::create('guru_mengajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['guru_id', 'kelas_id', 'mata_pelajaran_id']);
            $table->index('kelas_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_mengajar');
        Schema::dropIfExists('guru_mata_pelajaran');
    }
};
