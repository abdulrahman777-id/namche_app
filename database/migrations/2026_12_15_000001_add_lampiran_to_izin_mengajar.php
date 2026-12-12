<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lampiran opsional izin tidak mengajar (surat dokter, surat tugas): jalur berkas di disk privat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('izin_mengajar', function (Blueprint $table) {
            $table->string('lampiran')->nullable()->after('alasan');
        });
    }

    public function down(): void
    {
        Schema::table('izin_mengajar', function (Blueprint $table) {
            $table->dropColumn('lampiran');
        });
    }
};
