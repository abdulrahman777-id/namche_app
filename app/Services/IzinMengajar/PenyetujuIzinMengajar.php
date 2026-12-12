<?php

namespace App\Services\IzinMengajar;

use App\Actions\Audit\CatatAudit;
use App\Enums\Izin;
use App\Models\User;
use App\Services\PengaturanSekolah;
use App\Services\PenugasanService;

/**
 * Siapa memutuskan izin tidak mengajar guru: Kepala Sekolah; Waka Kurikulum hanya bila Kepala Sekolah
 * mendelegasikannya (saklar delegasi). Tidak ada yang dapat memutuskan izinnya sendiri.
 */
class PenyetujuIzinMengajar
{
    public const KUNCI_DELEGASI = 'izin_mengajar_delegasi_waka';

    public function __construct(private PengaturanSekolah $pengaturan, private PenugasanService $penugasan, private CatatAudit $audit) {}

    public function delegasiAktif(): bool
    {
        return $this->pengaturan->boolean(self::KUNCI_DELEGASI, false);
    }

    public function atur(User $pelaku, bool $aktif): void
    {
        abort_unless($pelaku->can(Izin::SetujuiIzinMengajar->value), 403);
        $lama = $this->delegasiAktif();
        $this->pengaturan->simpan(self::KUNCI_DELEGASI, $aktif ? '1' : '0');
        if ($lama !== $aktif) {
            $this->audit->jalankan('izin_mengajar.delegasi', null, ['aktif' => $lama], ['aktif' => $aktif], userId: $pelaku->id);
        }
    }

    public function boleh(User $user): bool
    {
        if ($user->can(Izin::SetujuiIzinMengajar->value)) {
            return true;
        }

        return $this->delegasiAktif()
            && $user->can(Izin::LihatJurnalSemua->value)
            && $this->penugasan->adalahWakaBidang($user, 'Kurikulum');
    }
}
