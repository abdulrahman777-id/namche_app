<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pelajaran agama dibagi per agama: satu kelas boleh punya beberapa baris jadwal pada hari+jam yang sama,
     * masing-masing untuk siswa satu agama (kelompok_agama). Baris tanpa kelompok tetap satu per kelas+hari+jam.
     */
    public function up(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->string('agama', 20)->nullable();
        });

        Schema::table('jadwal_pelajaran', function (Blueprint $table) {
            $table->string('kelompok_agama', 20)->nullable();
            $table->dropUnique('jadwal_kelas_hari_jam_unik');
        });

        DB::statement("CREATE UNIQUE INDEX jadwal_kelas_hari_jam_kelompok_unik ON jadwal_pelajaran (kelas_id, hari, jam_pelajaran_id, COALESCE(kelompok_agama, ''))");
    }

    public function down(): void
    {
        DB::table('jadwal_pelajaran')->whereNotNull('kelompok_agama')->orderBy('id')->get(['id', 'kelas_id', 'hari', 'jam_pelajaran_id'])
            ->groupBy(fn ($r) => $r->kelas_id.'|'.$r->hari.'|'.$r->jam_pelajaran_id)
            ->each(function ($grup) {
                $grup->skip(1)->each(fn ($r) => DB::table('jadwal_pelajaran')->where('id', $r->id)->delete());
            });

        DB::statement('DROP INDEX jadwal_kelas_hari_jam_kelompok_unik');

        Schema::table('jadwal_pelajaran', function (Blueprint $table) {
            $table->dropColumn('kelompok_agama');
            $table->unique(['kelas_id', 'hari', 'jam_pelajaran_id'], 'jadwal_kelas_hari_jam_unik');
        });
        Schema::table('guru', function (Blueprint $table) {
            $table->dropColumn('agama');
        });
    }
};
