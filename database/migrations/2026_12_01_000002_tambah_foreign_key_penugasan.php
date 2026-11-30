<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Melengkapi tabel penugasan Fase 1 dengan foreign key ke guru dan kelas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wali_kelas', function (Blueprint $table) {
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
            $table->foreign('kelas_id')->references('id')->on('kelas')->cascadeOnDelete();
        });
        Schema::table('penugasan_bk', function (Blueprint $table) {
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
            $table->foreign('kelas_id')->references('id')->on('kelas')->cascadeOnDelete();
        });
        Schema::table('penugasan_waka', function (Blueprint $table) {
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
        });
        Schema::table('jadwal_piket', function (Blueprint $table) {
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
        });
        Schema::table('piket_pengganti', function (Blueprint $table) {
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('piket_pengganti', fn (Blueprint $t) => $t->dropForeign(['guru_id']));
        Schema::table('jadwal_piket', fn (Blueprint $t) => $t->dropForeign(['guru_id']));
        Schema::table('penugasan_waka', fn (Blueprint $t) => $t->dropForeign(['guru_id']));
        Schema::table('penugasan_bk', function (Blueprint $t) {
            $t->dropForeign(['guru_id']);
            $t->dropForeign(['kelas_id']);
        });
        Schema::table('wali_kelas', function (Blueprint $t) {
            $t->dropForeign(['guru_id']);
            $t->dropForeign(['kelas_id']);
        });
    }
};
