<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Username = NIS (orang tua), NISN (siswa), NIP/email (guru/staf). Selalu teks.
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('email')->nullable()->change();
            $table->string('tipe', 20)->default('guru')->after('password');
            $table->boolean('must_change_password')->default(true)->after('tipe');
            $table->timestamp('terakhir_login')->nullable()->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'tipe', 'must_change_password', 'terakhir_login']);
        });
    }
};
