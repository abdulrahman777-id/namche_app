<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Bidang Waka Humas; idempotent dan tidak mengubah bidang yang sudah ada. */
    public function up(): void
    {
        if (! DB::table('bidang_waka')->where('nama', 'Humas')->exists()) {
            DB::table('bidang_waka')->insert(['nama' => 'Humas', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        $id = DB::table('bidang_waka')->where('nama', 'Humas')->value('id');
        if ($id !== null && ! DB::table('penugasan_waka')->where('bidang_id', $id)->exists()) {
            DB::table('bidang_waka')->where('id', $id)->delete();
        }
    }
};
