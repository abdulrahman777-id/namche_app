<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catatan_bk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('guru_bk_id')->constrained('guru')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->text('isi');
            $table->text('tindak_lanjut')->nullable();
            $table->date('tanggal');
            $table->timestamps();

            $table->index(['siswa_id', 'tanggal']);
            $table->index('guru_bk_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_bk');
    }
};
