<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kalender pendidikan: libur dan kegiatan (rentang tanggal). Libur dan kegiatan yang meniadakan KBM
        // dijabarkan per hari ke tabel hari_libur (sumber tunggal pembentukan sesi presensi).
        Schema::create('kalender_akademik', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable(); // null = satu hari
            $table->string('nama');
            $table->string('jenis', 10); // libur / kegiatan
            $table->boolean('meniadakan_kbm')->default(false);
            $table->timestamps();

            $table->index('tanggal_mulai');
        });

        Schema::table('hari_libur', function (Blueprint $table) {
            $table->foreignId('kalender_id')->nullable()->after('keterangan')->constrained('kalender_akademik')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hari_libur', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kalender_id');
        });
        Schema::dropIfExists('kalender_akademik');
    }
};
