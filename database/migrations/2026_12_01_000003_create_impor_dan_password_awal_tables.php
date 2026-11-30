<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis', 10); // guru / siswa
            $table->string('nama_file');
            $table->string('path')->nullable(); // disk privat; dihapus setelah diterapkan
            $table->string('status', 15)->default('pratinjau'); // pratinjau, antre, berjalan, selesai, gagal
            $table->json('ringkasan')->nullable(); // jumlah baru/berubah/tetap/bermasalah, saran role
            $table->json('masalah')->nullable(); // laporan error per baris (dibatasi)
            $table->text('pesan_gagal')->nullable();
            $table->timestamp('diterapkan_pada')->nullable();
            $table->timestamps();
        });

        // Password awal disimpan terenkripsi sementara agar dapat dicetak SATU kali, lalu dihapus.
        Schema::create('password_awal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->text('password'); // terenkripsi (Crypt)
            $table->string('kelompok')->nullable(); // mis. nama kelas, untuk pengelompokan cetakan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_awal');
        Schema::dropIfExists('impor');
    }
};
