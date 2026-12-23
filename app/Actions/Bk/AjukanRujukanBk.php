<?php

namespace App\Actions\Bk;

use App\Actions\Audit\CatatAudit;
use App\Enums\JenisCatatanBk;
use App\Enums\StatusRujukanBk;
use App\Models\RujukanBk;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Bk\LingkupRujukan;
use App\Services\Keamanan\PenyaringKonten;
use App\Services\PenugasanService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/** Wali kelas atau guru pengajar merujuk siswa kelasnya ke BK. Alasan tidak pernah masuk audit log. */
class AjukanRujukanBk
{
    public function __construct(private LingkupRujukan $lingkup, private PenugasanService $penugasan, private CatatAudit $audit) {}

    /**
     * @param  array{jenis?: ?string, alasan?: ?string}  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(User $pengguna, Siswa $siswa, array $data): RujukanBk
    {
        $kelasId = $this->lingkup->kelasRujukan($pengguna, $siswa);
        $guruId = $this->penugasan->guruId($pengguna);
        if ($kelasId === null || $guruId === null) {
            throw new AuthorizationException('Siswa ini bukan di kelas yang Anda ampu atau ajar.');
        }

        $jenis = JenisCatatanBk::tryFrom((string) ($data['jenis'] ?? ''));
        $alasan = trim((string) ($data['alasan'] ?? ''));
        PenyaringKonten::pastikan(['alasan' => $alasan]);
        $galat = [];

        if ($jenis === null) {
            $galat['jenis'] = 'Pilih jenis masalah.';
        }
        if ($alasan === '') {
            $galat['alasan'] = 'Alasan rujukan wajib diisi.';
        } elseif (mb_strlen($alasan) > 2000) {
            $galat['alasan'] = 'Alasan maksimal 2000 karakter.';
        }
        if ($galat === [] && RujukanBk::query()->where('siswa_id', $siswa->id)->where('pengirim_guru_id', $guruId)->where('status', StatusRujukanBk::Baru->value)->exists()) {
            $galat['siswa'] = 'Anda sudah merujuk siswa ini dan rujukannya masih menunggu BK.';
        }
        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }

        $rujukan = RujukanBk::query()->create([
            'siswa_id' => $siswa->id, 'kelas_id' => $kelasId, 'pengirim_guru_id' => $guruId,
            'jenis' => $jenis, 'alasan' => $alasan, 'status' => StatusRujukanBk::Baru,
        ]);
        $this->audit->jalankan('bk.rujukan.ajukan', $rujukan, null, ['siswa_id' => $siswa->id, 'kelas_id' => $kelasId, 'jenis' => $jenis->value], userId: $pengguna->id);

        return $rujukan;
    }
}
