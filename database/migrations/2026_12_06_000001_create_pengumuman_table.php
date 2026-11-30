<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->text('isi');
            $table->string('sasaran', 10)->default('semua'); // semua, angkatan, kelas
            $table->unsignedTinyInteger('tingkat')->nullable(); // untuk sasaran angkatan: 10, 11, 12
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->boolean('kirim_wa')->default(false);
            $table->unsignedInteger('wa_diantre')->default(0); // jumlah pesan WhatsApp yang diantrekan
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
