<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('templat_wa', function (Blueprint $table) {
            $table->id();
            $table->string('kejadian', 40)->unique();
            $table->text('isi');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('notifikasi_wa', function (Blueprint $table) {
            $table->id();
            $table->string('kejadian', 40);
            $table->string('target', 20); // nomor internasional 62…
            $table->text('pesan');
            $table->string('status', 10)->default('menunggu'); // menunggu, mengirim, terkirim, gagal
            $table->text('respons')->nullable(); // respons Fonnte / alasan gagal
            $table->unsignedSmallInteger('percobaan')->default(0);
            $table->timestamp('dijadwalkan_pada');
            $table->timestamp('terkirim_pada')->nullable();
            $table->foreignId('siswa_id')->nullable()->constrained('siswa')->nullOnDelete();
            $table->foreignId('pengajuan_izin_id')->nullable()->constrained('pengajuan_izin')->nullOnDelete();
            // Mencegah pesan ganda untuk kejadian yang sama ke nomor yang sama.
            $table->string('kunci_unik', 120)->nullable()->unique();
            $table->timestamps();

            $table->index(['status', 'dijadwalkan_pada']);
        });

        Schema::create('verifikasi_wa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('no_wa', 20);
            $table->string('kode_hash', 64);
            $table->timestamp('kedaluwarsa_pada');
            $table->unsignedTinyInteger('salah')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->string('no_wa', 20)->nullable()->after('nuptk');
        });
    }

    public function down(): void
    {
        Schema::table('guru', fn (Blueprint $table) => $table->dropColumn('no_wa'));
        Schema::dropIfExists('verifikasi_wa');
        Schema::dropIfExists('notifikasi_wa');
        Schema::dropIfExists('templat_wa');
    }
};
