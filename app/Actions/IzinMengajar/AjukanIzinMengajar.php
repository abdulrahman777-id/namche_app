<?php

namespace App\Actions\IzinMengajar;

use App\Actions\Audit\CatatAudit;
use App\Enums\JenisIzinMengajar;
use App\Enums\StatusIzin;
use App\Models\IzinMengajar;
use App\Models\User;
use App\Services\Fonnte\PemberitahuanWaGuru;
use App\Services\Keamanan\PenyaringKonten;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Guru mengajukan izin tidak mengajar. Boleh diajukan sebelum hari izin, atau sesudahnya paling lama
 * {@see self::BATAS_HARI_SESUDAH} hari; rentang paling panjang {@see self::BATAS_RENTANG} hari. Jam hanya untuk izin satu hari.
 */
class AjukanIzinMengajar
{
    public const BATAS_HARI_SESUDAH = 3;

    public const BATAS_RENTANG = 14;

    public function __construct(private CatatAudit $audit, private PemberitahuanWaGuru $wa) {}

    /**
     * @param  array{tanggal_mulai?: string, tanggal_selesai?: string, jam_dari?: int|string|null, jam_sampai?: int|string|null, jenis?: string, alasan?: string}  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(User $pengguna, array $data, ?string $lampiran = null): IzinMengajar
    {
        Gate::forUser($pengguna)->authorize('ajukan', IzinMengajar::class);
        $guru = $pengguna->guru()->firstOrFail();

        $jenis = JenisIzinMengajar::tryFrom((string) ($data['jenis'] ?? ''));
        $alasan = trim((string) ($data['alasan'] ?? ''));
        $mulai = $this->tanggal($data['tanggal_mulai'] ?? null);
        $selesai = $this->tanggal($data['tanggal_selesai'] ?? null) ?? $mulai;
        $jamDari = $this->jam($data['jam_dari'] ?? null);
        $jamSampai = $this->jam($data['jam_sampai'] ?? null) ?? $jamDari;

        PenyaringKonten::pastikan(['alasan' => $alasan]);

        $galat = [];
        if ($jenis === null) {
            $galat['jenis'] = 'Pilih jenis izin.';
        }
        if (mb_strlen($alasan) < 5 || mb_strlen($alasan) > 500) {
            $galat['alasan'] = 'Alasan 5–500 karakter.';
        }
        if ($mulai === null || $selesai === null) {
            $galat['tanggal_mulai'] = 'Tanggal tidak valid.';
        } else {
            if ($selesai->lt($mulai)) {
                $galat['tanggal_selesai'] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
            } elseif ($mulai->diffInDays($selesai) + 1 > self::BATAS_RENTANG) {
                $galat['tanggal_selesai'] = 'Izin paling lama '.self::BATAS_RENTANG.' hari berturut-turut.';
            }
            if ($mulai->lt(now()->startOfDay()->subDays(self::BATAS_HARI_SESUDAH))) {
                $galat['tanggal_mulai'] = 'Izin sesudah hari H hanya dapat diajukan paling lama '.self::BATAS_HARI_SESUDAH.' hari setelahnya.';
            }
        }
        if ($jamDari !== null || $jamSampai !== null) {
            if ($mulai === null || $selesai === null || ! $mulai->isSameDay($selesai)) {
                $galat['jam_dari'] = 'Jam hanya dapat diisi untuk izin satu hari.';
            } elseif ($jamDari === null || $jamSampai === null || $jamSampai < $jamDari) {
                $galat['jam_sampai'] = 'Jam sampai tidak boleh sebelum jam dari.';
            }
        }
        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }

        /** @var Carbon $mulai */
        /** @var Carbon $selesai */
        if ($this->bertumpuk($guru->id, $mulai, $selesai, $jamDari, $jamSampai)) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Sudah ada pengajuan izin yang menunggu atau disetujui pada tanggal/jam tersebut.']);
        }

        $izin = IzinMengajar::query()->create([
            'guru_id' => $guru->id,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'jam_dari' => $jamDari,
            'jam_sampai' => $jamSampai,
            'jenis' => $jenis,
            'alasan' => $alasan,
            'lampiran' => $lampiran,
            'status' => StatusIzin::Diajukan,
        ]);
        $this->audit->jalankan('izin_mengajar.ajukan', $izin, null, ['tanggal' => $mulai->toDateString().'/'.$selesai->toDateString(), 'jenis' => $jenis->value], userId: $pengguna->id);
        $this->wa->izinMengajarBaru($izin);

        return $izin;
    }

    private function tanggal(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) !== 1) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function jam(mixed $nilai): ?int
    {
        return is_numeric($nilai) && (int) $nilai >= 1 && (int) $nilai <= 20 ? (int) $nilai : null;
    }

    private function bertumpuk(int $guruId, Carbon $mulai, Carbon $selesai, ?int $jamDari, ?int $jamSampai): bool
    {
        return IzinMengajar::query()
            ->where('guru_id', $guruId)
            ->whereIn('status', [StatusIzin::Diajukan->value, StatusIzin::Disetujui->value])
            ->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
            ->get()
            ->contains(function (IzinMengajar $lain) use ($jamDari, $jamSampai) {
                // Dua izin berjam pada hari yang sama hanya bertumpuk bila jamnya beririsan; selainnya bertumpuk.
                if ($jamDari === null || $lain->jam_dari === null) {
                    return true;
                }

                return $jamDari <= $lain->jam_sampai && $jamSampai >= $lain->jam_dari;
            });
    }
}
