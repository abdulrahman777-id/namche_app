<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data induk (FR-04, FR-05). Kunci identitas (NISN, NIK, NIPD) bertipe string
 * agar angka 0 di depan tidak hilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('nik', 20)->unique();
            $table->string('nip', 30)->nullable();
            $table->string('nuptk', 30)->nullable();
            $table->string('jk', 1)->nullable(); // L / P
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('status_kepegawaian')->nullable();
            $table->string('jenis_ptk')->nullable();
            $table->string('tugas_tambahan')->nullable();
            $table->text('alamat')->nullable();
            $table->string('hp', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('kode_asc', 50)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status_kepegawaian');
        });

        Schema::create('karyawan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('jabatan')->nullable();
            $table->string('kontak')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('nisn', 10)->unique();
            $table->string('nis', 30)->nullable()->index(); // NIPD Dapodik
            $table->string('nik', 20)->nullable();
            $table->string('jk', 1)->nullable();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('agama', 30)->nullable();
            $table->text('alamat')->nullable();
            $table->string('hp', 30)->nullable();
            $table->string('sekolah_asal')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('orang_tua', function (Blueprint $table) {
            $table->id();
            // Satu NIS = satu akun orang tua: semua baris orang tua pada satu siswa berbagi user_id.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('hubungan', 10); // ayah / ibu / wali
            $table->string('nama');
            $table->string('pekerjaan')->nullable();
            $table->string('no_wa', 20)->nullable();
            $table->timestamp('no_wa_terverifikasi_pada')->nullable();
            $table->timestamps();

            $table->unique(['siswa_id', 'hubungan']);
            $table->index('user_id');
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->unsignedTinyInteger('tingkat'); // 10, 11, 12
            $table->string('nama'); // mis. X E-1
            $table->string('kode_asc', 50)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tahun_ajaran_id', 'nama']);
        });

        Schema::create('rombel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable(); // null = penempatan berjalan
            $table->timestamps();

            $table->index(['kelas_id', 'siswa_id']);
            $table->index(['siswa_id', 'tanggal_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rombel');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('orang_tua');
        Schema::dropIfExists('siswa');
        Schema::dropIfExists('karyawan');
        Schema::dropIfExists('guru');
    }
};
