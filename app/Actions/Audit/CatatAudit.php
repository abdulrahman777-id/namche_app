<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CatatAudit
{
    /**
     * Catat satu kejadian. Jangan memasukkan rahasia (password, token) ke nilai.
     *
     * @param  array<string, mixed>|null  $nilaiLama
     * @param  array<string, mixed>|null  $nilaiBaru
     */
    public function jalankan(
        string $aksi,
        ?Model $objek = null,
        ?array $nilaiLama = null,
        ?array $nilaiBaru = null,
        ?string $alasan = null,
        ?int $userId = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $userId ?? Auth::id(),
            'aksi' => $aksi,
            'objek_tipe' => $objek ? $objek::class : null,
            'objek_id' => $objek?->getKey() !== null ? (string) $objek->getKey() : null,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan' => $alasan,
            'ip' => request()->ip(),
            'waktu' => now(),
        ]);
    }
}
