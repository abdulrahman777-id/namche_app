<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // TMT (terhitung mulai tanggal) bertugas di sekolah ini.
        Schema::table('guru', function (Blueprint $table) {
            $table->date('tmt_sekolah')->nullable()->after('status_kepegawaian');
        });
        Schema::table('karyawan', function (Blueprint $table) {
            $table->date('tmt_sekolah')->nullable()->after('status_kepegawaian');
        });
    }

    public function down(): void
    {
        Schema::table('guru', fn (Blueprint $table) => $table->dropColumn('tmt_sekolah'));
        Schema::table('karyawan', fn (Blueprint $table) => $table->dropColumn('tmt_sekolah'));
    }
};
