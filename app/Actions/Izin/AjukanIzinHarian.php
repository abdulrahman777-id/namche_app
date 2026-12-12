<?php

namespace App\Actions\Izin;

use App\Actions\Audit\CatatAudit;
use App\Enums\Izin;
use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Fonnte\PemberitahuanWa;
use App\Services\Keamanan\PenyaringKonten;
use App\Services\PengaturanSekolah;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Orang tua mengajukan izin harian (sakit, izin, dispensasi) untuk anaknya (FR-13). */
class AjukanIzinHarian
{
    public const MAKS_HARI = 30;

    public const MAKS_HARI_KE_DEPAN = 60;

    public function __construct(private PengaturanSekolah $pengaturan, private CatatAudit $audit, private PemberitahuanWa $wa) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(
        User $orangTua,
        Siswa $siswa,
        JenisIzin $jenis,
        CarbonInterface|string $mulai,
        CarbonInterface|string $selesai,
        string $alasan,
        ?string $lampiran = null,
    ): PengajuanIzin {
        if (! $orangTua->can(Izin::AjukanIzinHarian->value) || ! $orangTua->anak()->contains('id', $siswa->id)) {
            throw new AuthorizationException('Anda tidak berhak mengajukan izin untuk siswa ini.');
        }

        if (! $jenis->harian()) {
            throw ValidationException::withMessages(['jenis' => 'Jenis izin tidak valid untuk izin harian.']);
        }

        $mulai = Carbon::parse($mulai)->startOfDay();
        $selesai = Carbon::parse($selesai)->startOfDay();
        $hariIni = now()->startOfDay();
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan wajib diisi.']);
        }
        if (mb_strlen($alasan) > 1000) {
            throw ValidationException::withMessages(['alasan' => 'Alasan maksimal 1000 karakter.']);
        }
        PenyaringKonten::pastikan(['alasan' => $alasan]);
        if ($selesai->lt($mulai)) {
            throw ValidationException::withMessages(['tanggalSelesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);
        }

        $batas = max(0, $this->pengaturan->angka('izin.batas_susulan_hari', 3));
        if ($mulai->lt($hariIni->copy()->subDays($batas))) {
            throw ValidationException::withMessages(['tanggalMulai' => "Izin susulan hanya dapat diajukan paling lama {$batas} hari setelah tanggal ketidakhadiran."]);
        }
        if ($mulai->diffInDays($selesai) + 1 > self::MAKS_HARI) {
            throw ValidationException::withMessages(['tanggalSelesai' => 'Rentang izin maksimal '.self::MAKS_HARI.' hari.']);
        }
        if ($mulai->gt($hariIni->copy()->addDays(self::MAKS_HARI_KE_DEPAN))) {
            throw ValidationException::withMessages(['tanggalMulai' => 'Tanggal mulai terlalu jauh ke depan.']);
        }

        $tumpang = PengajuanIzin::query()
            ->where('siswa_id', $siswa->id)->where('jenis', '!=', JenisIzin::PerJam->value)
            ->whereIn('status', [StatusIzin::Diajukan->value, StatusIzin::Disetujui->value])
            ->whereDate('tanggal_mulai', '<=', $selesai->toDateString())->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
            ->exists();
        if ($tumpang) {
            throw ValidationException::withMessages(['tanggalMulai' => 'Sudah ada pengajuan izin pada rentang tanggal tersebut.']);
        }

        $izin = PengajuanIzin::query()->create([
            'siswa_id' => $siswa->id,
            'jenis' => $jenis,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'alasan' => $alasan,
            'lampiran' => $lampiran,
            'status' => StatusIzin::Diajukan,
            'diajukan_oleh' => $orangTua->id,
        ]);

        $this->audit->jalankan('izin.ajukan', $izin, null, ['jenis' => $jenis->value, 'tanggal' => $izin->tanggalTampil()], userId: $orangTua->id);

        $this->wa->izinBaru($izin);

        return $izin;
    }
}
