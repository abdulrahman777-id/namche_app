<?php

namespace App\Actions\IzinMengajar;

use App\Actions\Audit\CatatAudit;
use App\Enums\StatusIzin;
use App\Models\IzinMengajar;
use App\Models\User;
use App\Services\Fonnte\PemberitahuanWaGuru;
use App\Services\Keamanan\PenyaringKonten;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PutuskanIzinMengajar
{
    public function __construct(private CatatAudit $audit, private PemberitahuanWaGuru $wa) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(User $pengguna, IzinMengajar $izin, bool $setuju, ?string $catatan = null): IzinMengajar
    {
        $catatan = trim((string) $catatan);
        if (! $setuju && $catatan === '') {
            throw ValidationException::withMessages(['catatan' => 'Alasan penolakan wajib diisi.']);
        }
        PenyaringKonten::pastikan(['catatan' => $catatan]);
        if (mb_strlen($catatan) > 500) {
            throw ValidationException::withMessages(['catatan' => 'Catatan paling banyak 500 karakter.']);
        }

        $hasil = DB::transaction(function () use ($pengguna, $izin, $setuju, $catatan) {
            // Kunci baris agar dua penyetuju tidak memutuskan bersamaan.
            $izin = IzinMengajar::query()->with('guru')->lockForUpdate()->findOrFail($izin->id);
            Gate::forUser($pengguna)->authorize('putuskan', $izin);

            $izin->forceFill([
                'status' => $setuju ? StatusIzin::Disetujui : StatusIzin::Ditolak,
                'diputuskan_oleh' => $pengguna->id,
                'diputuskan_pada' => now(),
                'catatan_keputusan' => $catatan === '' ? null : $catatan,
            ])->save();
            $this->audit->jalankan($setuju ? 'izin_mengajar.setuju' : 'izin_mengajar.tolak', $izin, ['status' => StatusIzin::Diajukan->value], ['status' => $izin->status->value], $catatan === '' ? null : $catatan, $pengguna->id);

            return $izin;
        });

        // Setelah transaksi selesai agar pesan tidak terantre untuk keputusan yang dibatalkan.
        $this->wa->izinMengajarDiputuskan($hasil);

        return $hasil;
    }
}
