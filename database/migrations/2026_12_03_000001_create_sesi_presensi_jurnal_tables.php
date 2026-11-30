<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sesi pembelajaran, presensi per jam, jurnal mengajar, hari libur, pengaturan (FR-09 s.d. FR-12). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        // Pengaturan kunci-nilai (batas pengisian, dsb.). Nilai bawaan ada di config/sekolah.php.
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });

        Schema::create('sesi_pembelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_pelajaran_id')->constrained('jadwal_pelajaran')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete(); // salinan dari jadwal untuk kueri rekap
            $table->date('tanggal');
            // Guru yang sebenarnya mengajar; guru terjadwal tetap tercatat di jadwal_pelajaran.
            $table->foreignId('guru_id_aktual')->constrained('guru')->restrictOnDelete();
            $table->foreignId('diganti_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 10)->default('belum'); // belum / terisi / selesai
            $table->timestamp('diisi_pada')->nullable();
            $table->timestamp('ditutup_pada')->nullable();
            $table->timestamps();

            $table->unique(['jadwal_pelajaran_id', 'tanggal']);
            $table->index(['tanggal', 'jadwal_pelajaran_id']);
            $table->index(['guru_id_aktual', 'tanggal']);
            $table->index(['kelas_id', 'tanggal']);
        });

        Schema::create('presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('sesi_pembelajaran')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->string('status', 20); // hadir, terlambat, sakit, izin, izin_tidak_ikut, alpa
            $table->text('keterangan')->nullable();
            // Diisi otomatis dari izin yang disetujui (Fase 5); foreign key ditambahkan di Fase 5.
            $table->unsignedBigInteger('dari_izin_id')->nullable()->index();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['sesi_id', 'siswa_id']); // satu sesi menyimpan satu set presensi
            $table->index(['siswa_id', 'sesi_id']);
            $table->index('status');
        });

        Schema::create('jurnal_mengajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->unique()->constrained('sesi_pembelajaran')->cascadeOnDelete();
            $table->text('materi')->nullable(); // wajib diisi sebelum sesi ditandai selesai
            $table->text('kegiatan')->nullable();
            $table->text('kemajuan_kelas')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_mengajar');
        Schema::dropIfExists('presensi');
        Schema::dropIfExists('sesi_pembelajaran');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('hari_libur');
    }
};
