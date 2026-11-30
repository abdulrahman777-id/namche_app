<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Perizinan: izin harian oleh orang tua dan izin per jam oleh siswa (FR-13, FR-14). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->string('jenis', 12); // sakit / izin / dispensasi / per_jam
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai'); // per_jam: sama dengan tanggal_mulai
            $table->text('alasan');
            $table->string('lampiran')->nullable(); // path pada disk privat (di luar webroot)
            $table->string('status', 12)->default('diajukan'); // diajukan / disetujui / ditolak / dibatalkan
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->timestamps();

            $table->index(['siswa_id', 'tanggal_mulai']);
            $table->index(['status', 'jenis']);
            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });

        // Satu baris per jam yang diajukan pada izin per jam; guru pengajar jam itu wajib menyetujui.
        Schema::create('pengajuan_izin_jam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_izin_id')->constrained('pengajuan_izin')->cascadeOnDelete();
            $table->foreignId('jadwal_pelajaran_id')->constrained('jadwal_pelajaran')->restrictOnDelete();
            $table->foreignId('sesi_id')->nullable()->constrained('sesi_pembelajaran')->nullOnDelete();
            $table->foreignId('jam_pelajaran_id')->constrained('jam_pelajaran')->restrictOnDelete();
            $table->foreignId('guru_pengajar_id')->constrained('guru')->restrictOnDelete();
            $table->string('status', 12)->default('menunggu'); // menunggu / disetujui / ditolak
            $table->timestamps();

            $table->unique(['pengajuan_izin_id', 'jadwal_pelajaran_id']);
            $table->index(['guru_pengajar_id', 'status']);
            $table->index('sesi_id');
        });

        Schema::create('persetujuan_izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_izin_id')->constrained('pengajuan_izin')->cascadeOnDelete();
            $table->foreignId('pengajuan_izin_jam_id')->nullable()->constrained('pengajuan_izin_jam')->cascadeOnDelete();
            $table->string('peran_penyetuju', 20); // wali_kelas / waka_kesiswaan / guru_pengajar / guru_piket
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('keputusan', 10); // disetujui / ditolak
            $table->text('catatan')->nullable();
            $table->timestamp('waktu');
            $table->timestamps();

            $table->index(['pengajuan_izin_id', 'peran_penyetuju']);
        });

        // Presensi yang terisi otomatis dari izin merujuk ke pengajuannya (kolom dibuat di Fase 4).
        Schema::table('presensi', function (Blueprint $table) {
            $table->foreign('dari_izin_id')->references('id')->on('pengajuan_izin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('presensi', fn (Blueprint $table) => $table->dropForeign(['dari_izin_id']));
        Schema::dropIfExists('persetujuan_izin');
        Schema::dropIfExists('pengajuan_izin_jam');
        Schema::dropIfExists('pengajuan_izin');
    }
};
