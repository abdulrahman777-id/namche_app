<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Karyawan (PTT, TU, penjaga, dll.) tidak ada di Dapodik: data diisi manual atau dari template Excel.
        Schema::table('karyawan', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->unique()->after('nama');
            $table->string('jk', 1)->nullable()->after('nik');
            $table->string('status_kepegawaian', 30)->nullable()->after('jabatan');
            $table->string('email')->nullable()->after('kontak');
        });

        Schema::create('ruang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->nullable()->unique();
            $table->string('nama')->unique();
            $table->string('jenis', 30);
            $table->unsignedSmallInteger('kapasitas')->nullable();
            $table->string('gedung_lantai')->nullable();
            $table->string('kondisi', 20)->nullable();
            $table->decimal('luas', 8, 2)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('jenis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ruang');
        Schema::table('karyawan', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->dropColumn(['nik', 'jk', 'status_kepegawaian', 'email']);
        });
    }
};
