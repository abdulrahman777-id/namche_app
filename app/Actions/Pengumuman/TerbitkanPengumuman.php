<?php

namespace App\Actions\Pengumuman;

use App\Actions\Audit\CatatAudit;
use App\Enums\Izin;
use App\Enums\SasaranPengumuman;
use App\Jobs\AntreWaPengumumanJob;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Keamanan\PenyaringKonten;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Admin/TU atau Waka menerbitkan pengumuman ke semua, angkatan, atau kelas; WhatsApp opsional (FR-22). */
class TerbitkanPengumuman
{
    public const MAKS_ISI = 2000;

    public const MAKS_ISI_WA = 1000;

    public function __construct(private CatatAudit $audit) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(User $pengguna, string $judul, string $isi, SasaranPengumuman $sasaran, ?int $tingkat, ?int $kelasId, bool $kirimWa): Pengumuman
    {
        if (! $pengguna->can(Izin::KelolaPengumuman->value)) {
            throw new AuthorizationException('Anda tidak berhak menerbitkan pengumuman.');
        }

        $judul = trim($judul);
        $isi = trim($isi);
        // Staf berhak boleh menyertakan tautan resmi (mis. formulir sekolah); frasa judi dan iklan tetap ditolak.
        PenyaringKonten::pastikan(['judul' => $judul, 'isi' => $isi], izinkanTautan: true);
        $galat = [];

        if ($judul === '') {
            $galat['judul'] = 'Judul wajib diisi.';
        } elseif (mb_strlen($judul) > 150) {
            $galat['judul'] = 'Judul maksimal 150 karakter.';
        }
        if ($isi === '') {
            $galat['isi'] = 'Isi pengumuman wajib diisi.';
        } elseif (mb_strlen($isi) > self::MAKS_ISI) {
            $galat['isi'] = 'Isi maksimal '.self::MAKS_ISI.' karakter.';
        } elseif ($kirimWa && mb_strlen($isi) > self::MAKS_ISI_WA) {
            $galat['isi'] = 'Pengumuman yang dikirim lewat WhatsApp maksimal '.self::MAKS_ISI_WA.' karakter.';
        }

        if ($sasaran === SasaranPengumuman::Angkatan && ! in_array($tingkat, [10, 11, 12], true)) {
            $galat['tingkat'] = 'Pilih angkatan.';
        }
        if ($sasaran === SasaranPengumuman::Kelas
            && ($kelasId === null || ! Kelas::query()->whereKey($kelasId)->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->exists())) {
            $galat['kelasId'] = 'Pilih kelas pada tahun ajaran aktif.';
        }
        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }

        $pengumuman = DB::transaction(function () use ($pengguna, $judul, $isi, $sasaran, $tingkat, $kelasId, $kirimWa) {
            $pengumuman = Pengumuman::query()->create([
                'judul' => $judul, 'isi' => $isi, 'sasaran' => $sasaran,
                'tingkat' => $sasaran === SasaranPengumuman::Angkatan ? $tingkat : null,
                'kelas_id' => $sasaran === SasaranPengumuman::Kelas ? $kelasId : null,
                'kirim_wa' => $kirimWa, 'dibuat_oleh' => $pengguna->id,
            ]);

            $this->audit->jalankan('pengumuman.terbitkan', $pengumuman, null, [
                'judul' => $judul, 'sasaran' => $pengumuman->labelSasaran(), 'kirim_wa' => $kirimWa,
            ], userId: $pengguna->id);

            return $pengumuman;
        });

        if ($kirimWa) {
            AntreWaPengumumanJob::dispatch($pengumuman->id);
        }

        return $pengumuman;
    }
}
