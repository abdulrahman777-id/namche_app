<?php

namespace App\Actions\Bk;

use App\Actions\Audit\CatatAudit;
use App\Enums\StatusRujukanBk;
use App\Models\RujukanBk;
use App\Models\User;
use App\Services\PenugasanService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/** Pengirim menarik rujukan yang belum diputuskan BK. */
class BatalkanRujukanBk
{
    public function __construct(private PenugasanService $penugasan, private CatatAudit $audit) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(User $pengguna, RujukanBk $rujukan): void
    {
        if ($this->penugasan->guruId($pengguna) !== (int) $rujukan->pengirim_guru_id) {
            throw new AuthorizationException('Rujukan ini bukan milik Anda.');
        }
        if ($rujukan->status !== StatusRujukanBk::Baru) {
            throw ValidationException::withMessages(['rujukan' => 'Rujukan sudah diputuskan BK dan tidak dapat ditarik.']);
        }

        $this->audit->jalankan('bk.rujukan.batal', $rujukan, ['siswa_id' => $rujukan->siswa_id, 'kelas_id' => $rujukan->kelas_id], userId: $pengguna->id);
        $rujukan->delete();
    }
}
