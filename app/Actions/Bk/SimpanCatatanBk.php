<?php

namespace App\Actions\Bk;

use App\Actions\Audit\CatatAudit;
use App\Enums\JenisCatatanBk;
use App\Enums\StatusKasusBk;
use App\Models\CatatanBk;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Bk\LingkupBk;
use App\Services\Keamanan\PenyaringKonten;
use App\Services\PenugasanService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Guru BK menulis atau mengubah catatan untuk siswa di kelas penugasannya. Isi catatan tidak pernah masuk audit log. */
class SimpanCatatanBk
{
    public function __construct(private LingkupBk $lingkup, private PenugasanService $penugasan, private CatatAudit $audit) {}

    /**
     * @param  array{jenis?: ?string, isi?: ?string, tindak_lanjut?: ?string, tanggal?: ?string, status?: ?string, tanggal_tindak_lanjut?: ?string}  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(User $pengguna, Siswa $siswa, array $data, ?CatatanBk $catatan = null): CatatanBk
    {
        if ($catatan === null) {
            if (! $this->lingkup->penulis($pengguna) || ! $this->lingkup->mencakupSiswa($pengguna, $siswa)) {
                throw new AuthorizationException('Siswa ini bukan di kelas penugasan BK Anda.');
            }
        } else {
            Gate::forUser($pengguna)->authorize('ubah', $catatan);
            if ($catatan->siswa_id !== $siswa->id) {
                throw new AuthorizationException('Catatan bukan milik siswa ini.');
            }
        }

        $jenis = JenisCatatanBk::tryFrom((string) ($data['jenis'] ?? ''));
        $isi = trim((string) ($data['isi'] ?? ''));
        $tindak = trim((string) ($data['tindak_lanjut'] ?? ''));
        PenyaringKonten::pastikan(['isi' => $isi, 'tindak_lanjut' => $tindak]);
        $galat = [];

        if ($jenis === null) {
            $galat['jenis'] = 'Pilih jenis catatan.';
        }
        if ($isi === '') {
            $galat['isi'] = 'Isi catatan wajib diisi.';
        } elseif (mb_strlen($isi) > 5000) {
            $galat['isi'] = 'Isi catatan maksimal 5000 karakter.';
        }
        if (mb_strlen($tindak) > 2000) {
            $galat['tindak_lanjut'] = 'Tindak lanjut maksimal 2000 karakter.';
        }

        try {
            $tanggal = Carbon::parse((string) ($data['tanggal'] ?? ''))->startOfDay();
            if ($tanggal->gt(now()->startOfDay())) {
                $galat['tanggal'] = 'Tanggal tidak boleh di masa depan.';
            }
        } catch (\Throwable) {
            $galat['tanggal'] = 'Tanggal tidak valid.';
            $tanggal = now()->startOfDay();
        }

        // Status: bawaan "terbuka" untuk catatan baru; saat diubah, nilai lama dipertahankan bila tidak dikirim.
        $statusMentah = (string) ($data['status'] ?? '');
        $status = $statusMentah === '' ? ($catatan === null ? StatusKasusBk::Terbuka : $catatan->status) : StatusKasusBk::tryFrom($statusMentah);
        if ($status === null) {
            $galat['status'] = 'Pilih status kasus.';
        }

        $tanggalTindak = null;
        $tindakMentah = trim((string) ($data['tanggal_tindak_lanjut'] ?? ''));
        if ($tindakMentah !== '') {
            try {
                $tanggalTindak = Carbon::parse($tindakMentah)->startOfDay();
                if ($tanggalTindak->lt($tanggal)) {
                    $galat['tanggal_tindak_lanjut'] = 'Tanggal tindak lanjut tidak boleh sebelum tanggal catatan.';
                }
            } catch (\Throwable) {
                $galat['tanggal_tindak_lanjut'] = 'Tanggal tindak lanjut tidak valid.';
            }
        }

        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }

        $nilai = ['jenis' => $jenis, 'isi' => $isi, 'tindak_lanjut' => $tindak === '' ? null : $tindak, 'tanggal' => $tanggal->toDateString(),
            'status' => $status, 'tanggal_tindak_lanjut' => $status?->berjalan() ? $tanggalTindak?->toDateString() : null];

        if ($catatan === null) {
            $catatan = CatatanBk::query()->create($nilai + ['siswa_id' => $siswa->id, 'guru_bk_id' => (int) $this->penugasan->guruId($pengguna)]);
            $this->audit->jalankan('bk.catatan.buat', $catatan, null, ['siswa_id' => $siswa->id, 'jenis' => $jenis?->value, 'status' => $status?->value], userId: $pengguna->id);
        } else {
            $catatan->update($nilai);
            $this->audit->jalankan('bk.catatan.ubah', $catatan, null, ['siswa_id' => $siswa->id, 'jenis' => $jenis?->value, 'status' => $status?->value], userId: $pengguna->id);
        }

        return $catatan;
    }
}
