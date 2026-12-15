<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jam pelajaran dapat berbeda per hari (mis. Senin-Kamis dan Jumat). Baris lama berlaku setiap hari (1-7).
        Schema::table('jam_pelajaran', function (Blueprint $table) {
            $table->dropUnique(['urutan']);
            $table->unsignedTinyInteger('hari_mulai')->default(1)->after('jenis');
            $table->unsignedTinyInteger('hari_selesai')->default(7)->after('hari_mulai');
            $table->unique(['urutan', 'hari_mulai', 'hari_selesai'], 'jam_urutan_hari_unik');
        });
    }

    public function down(): void
    {
        Schema::table('jam_pelajaran', function (Blueprint $table) {
            $table->dropUnique('jam_urutan_hari_unik');
            $table->dropColumn(['hari_mulai', 'hari_selesai']);
            $table->unique('urutan');
        });
    }
};
