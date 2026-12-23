<?php

namespace App\Actions\Bk;

use App\Actions\Audit\CatatAudit;
use App\Enums\StatusKasusBk;
use App\Enums\StatusRujukanBk;
use App\Models\CatatanBk;
use App\Models\RujukanBk;
use App\Models\User;
use App\Services\Bk\LingkupBk;
use App\Services\Bk\LingkupRujukan;
use App\Services\Keamanan\PenyaringKonten;
use App\Services\PenugasanService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Guru BK menerima atau menolak rujukan pada kelas penugasannya. Menerima membuat catatan BK berstatus "terbuka"
 * milik penerima (isinya salinan alasan rujukan) sehingga langsung masuk daftar kasus berjalan.
 */
class PutuskanRujukanBk
{
    public function __construct(private LingkupRujukan $lingkup, private LingkupBk $lingkupBk, private PenugasanService $penugasan, private CatatAudit $audit) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function terima(User $pengguna, RujukanBk $rujukan): RujukanBk
    {
        $guruId = $this->pastikanBerhak($pengguna, $rujukan);

        return DB::transaction(function () use ($pengguna, $rujukan, $guruId) {
            $rujukan = RujukanBk::query()->lockForUpdate()->findOrFail($rujukan->id);
            $this->pastikanBaru($rujukan);

            $catatan = CatatanBk::query()->create([
                'siswa_id' => $rujukan->siswa_id, 'guru_bk_id' => $guruId, 'jenis' => $rujukan->jenis,
                'isi' => 'Rujukan dari '.($rujukan->pengirim->nama ?? 'guru').': '.$rujukan->alasan,
                'status' => StatusKasusBk::Terbuka, 'tanggal' => now()->toDateString(),
            ]);
            $rujukan->update([
                'status' => StatusRujukanBk::Diterima, 'diputuskan_oleh_guru_id' => $guruId,
                'diputuskan_pada' => now(), 'catatan_bk_id' => $catatan->id,
            ]);
            $this->audit->jalankan('bk.rujukan.terima', $rujukan, null, ['siswa_id' => $rujukan->siswa_id, 'catatan_bk_id' => $catatan->id], userId: $pengguna->id);

            return $rujukan;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tolak(User $pengguna, RujukanBk $rujukan, string $alasan): RujukanBk
    {
        $guruId = $this->pastikanBerhak($pengguna, $rujukan);
        $alasan = trim($alasan);
        PenyaringKonten::pastikan(['alasan_penolakan' => $alasan]);
        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan_penolakan' => 'Alasan penolakan wajib diisi agar pengirim tahu tindak lanjutnya.']);
        }
        if (mb_strlen($alasan) > 1000) {
            throw ValidationException::withMessages(['alasan_penolakan' => 'Alasan penolakan maksimal 1000 karakter.']);
        }

        return DB::transaction(function () use ($pengguna, $rujukan, $guruId, $alasan) {
            $rujukan = RujukanBk::query()->lockForUpdate()->findOrFail($rujukan->id);
            $this->pastikanBaru($rujukan);

            $rujukan->update([
                'status' => StatusRujukanBk::Ditolak, 'diputuskan_oleh_guru_id' => $guruId,
                'diputuskan_pada' => now(), 'alasan_penolakan' => $alasan,
            ]);
            $this->audit->jalankan('bk.rujukan.tolak', $rujukan, null, ['siswa_id' => $rujukan->siswa_id], userId: $pengguna->id);

            return $rujukan;
        });
    }

    private function pastikanBerhak(User $pengguna, RujukanBk $rujukan): int
    {
        $guruId = $this->penugasan->guruId($pengguna);
        if ($guruId === null || ! $this->lingkup->penerima($pengguna) || ! in_array($rujukan->kelas_id, $this->lingkupBk->kelasIds($pengguna) ?? [], true)) {
            throw new AuthorizationException('Rujukan ini bukan untuk kelas penugasan BK Anda.');
        }

        return $guruId;
    }

    private function pastikanBaru(RujukanBk $rujukan): void
    {
        if ($rujukan->status !== StatusRujukanBk::Baru) {
            throw ValidationException::withMessages(['rujukan' => 'Rujukan ini sudah diputuskan.']);
        }
    }
}
