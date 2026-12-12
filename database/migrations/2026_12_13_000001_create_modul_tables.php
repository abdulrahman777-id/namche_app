<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arsitektur modul. Daftar modul didefinisikan di kode (App\Services\Modul\RegistriModul); database hanya
 * menyimpan saklar modul (baris yang tidak ada dianggap aktif) dan penugasan modul per pengguna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modul', function (Blueprint $table) {
            $table->string('kunci', 50)->primary();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('modul_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('modul', 50);
            $table->timestamps();

            $table->unique(['user_id', 'modul']);
            $table->index('modul');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modul_pengguna');
        Schema::dropIfExists('modul');
    }
};
