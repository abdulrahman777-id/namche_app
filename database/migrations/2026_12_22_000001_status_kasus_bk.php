<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catatan_bk', function (Blueprint $table) {
            // Catatan lama otomatis "terbuka" tanpa tanggal tindak lanjut, sehingga tidak memicu pengingat.
            $table->string('status', 15)->default('terbuka')->after('tindak_lanjut');
            $table->date('tanggal_tindak_lanjut')->nullable()->after('status');
            $table->index(['guru_bk_id', 'status', 'tanggal_tindak_lanjut'], 'catatan_bk_kasus_idx');
        });
    }

    public function down(): void
    {
        Schema::table('catatan_bk', function (Blueprint $table) {
            $table->dropIndex('catatan_bk_kasus_idx');
            $table->dropColumn(['status', 'tanggal_tindak_lanjut']);
        });
    }
};
