<?php

namespace App\Actions\Presensi;

use App\Enums\StatusPresensi;
use App\Models\JurnalMengajar;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Models\User;
use App\Services\Fonnte\PemberitahuanWa;
use App\Services\Izin\IzinPresensiService;
use App\Services\Keamanan\PenyaringKonten;
use App\Services\Presensi\JendelaPengisian;
use App\Services\Presensi\RosterSesi;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Guru menyimpan presensi dan jurnal satu sesi dalam satu langkah (FR-10, FR-11).
 *
 * Presensi disimpan dengan SATU kueri upsert agar cepat untuk kelas 36 siswa di ponsel 4G.
 */
class SimpanSesiGuru
{
    public function __construct(private RosterSesi $roster, private JendelaPengisian $jendela, private IzinPresensiService $izin, private PemberitahuanWa $wa) {}

    /**
     * @param  array<int|string, array{status?: string, keterangan?: string|null}>  $presensi  siswa_id => data
     * @param  array{materi?: ?string, kegiatan?: ?string, kemajuan_kelas?: ?string, catatan?: ?string}  $jurnal
     * @param  bool  $selesai  tandai sesi selesai (materi dan kemajuan kelas jurnal wajib diisi)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function jalankan(SesiPembelajaran $sesi, User $pengguna, array $presensi, array $jurnal, bool $selesai = false): SesiPembelajaran
    {
        Gate::forUser($pengguna)->authorize('isi', $sesi);

        if ($alasan = $this->jendela->alasanTertutup($sesi)) {
            throw ValidationException::withMessages(['sesi' => $alasan]);
        }

        PenyaringKonten::pastikan(array_merge(
            array_map(fn ($v) => is_scalar($v) ? (string) $v : null, array_intersect_key($jurnal, array_flip(['materi', 'kegiatan', 'kemajuan_kelas', 'catatan']))),
            ['keterangan' => implode("\n", array_map(fn ($b) => (string) ($b['keterangan'] ?? ''), $presensi))],
        ));

        $materi = trim((string) ($jurnal['materi'] ?? ''));
        if ($selesai && $materi === '') {
            throw ValidationException::withMessages(['materi' => 'Materi wajib diisi sebelum sesi ditandai selesai.']);
        }
        if ($selesai && $this->bersih($jurnal['kemajuan_kelas'] ?? null) === null) {
            throw ValidationException::withMessages(['kemajuan_kelas' => 'Kemajuan kelas wajib diisi sebelum sesi ditandai selesai; sesi baru dihitung terisi bila presensi dan kemajuan kelas tersimpan.']);
        }

        $siswaIds = $this->roster->siswa($sesi)->pluck('id')->map(fn ($i) => (int) $i)->all();
        $baris = $this->susunBaris($sesi, $pengguna, $presensi, $siswaIds, $this->izin->statusAwal($sesi, $siswaIds));

        $sesi = DB::transaction(function () use ($sesi, $baris, $jurnal, $materi, $selesai) {
            if ($baris !== []) {
                Presensi::query()->upsert($baris, ['sesi_id', 'siswa_id'], ['status', 'keterangan', 'dari_izin_id', 'diubah_oleh', 'updated_at']);
            }

            JurnalMengajar::query()->updateOrCreate(['sesi_id' => $sesi->id], [
                'materi' => $materi === '' ? null : $materi,
                'kegiatan' => $this->bersih($jurnal['kegiatan'] ?? null),
                'kemajuan_kelas' => $this->bersih($jurnal['kemajuan_kelas'] ?? null),
                'catatan' => $this->bersih($jurnal['catatan'] ?? null),
            ]);

            $perubahan = ['status' => SesiPembelajaran::TERISI, 'diisi_pada' => $sesi->diisi_pada ?? now()];
            // Selesai bila diminta, atau tetap selesai bila sudah selesai dan materi masih terisi.
            if (($selesai || $sesi->status === SesiPembelajaran::SELESAI) && $materi !== '') {
                $perubahan['status'] = SesiPembelajaran::SELESAI;
                $perubahan['ditutup_pada'] = $sesi->ditutup_pada ?? now();
            }
            $sesi->update($perubahan);

            return $sesi->refresh();
        });

        // Setelah commit; kegagalan notifikasi tidak membatalkan penyimpanan presensi.
        $alpa = array_values(array_map(fn (array $b) => (int) $b['siswa_id'], array_filter($baris, fn (array $b) => $b['status'] === StatusPresensi::Alpa->value)));
        if ($alpa !== []) {
            $this->wa->alpa($sesi, $alpa);
        }

        return $sesi;
    }

    /**
     * @param  array<int|string, array{status?: string, keterangan?: string|null}>  $presensi
     * @param  list<int>  $siswaIds
     * @param  array<int, array{status: StatusPresensi, izin_id: int}>  $izin  status awal dari izin yang disetujui
     * @return list<array<string, mixed>>
     */
    private function susunBaris(SesiPembelajaran $sesi, User $pengguna, array $presensi, array $siswaIds, array $izin): array
    {
        $sekarang = now();
        $ada = Presensi::query()->where('sesi_id', $sesi->id)->pluck('siswa_id')->map(fn ($i) => (int) $i)->flip();
        $baris = [];

        foreach ($presensi as $siswaId => $data) {
            $siswaId = (int) $siswaId;
            if (! in_array($siswaId, $siswaIds, true)) {
                throw ValidationException::withMessages(['presensi' => "Siswa #{$siswaId} bukan anggota kelas pada sesi ini."]);
            }

            $status = StatusPresensi::tryFrom((string) ($data['status'] ?? StatusPresensi::Hadir->value));
            if (! $status) {
                throw ValidationException::withMessages(['presensi' => 'Status presensi tidak dikenal: '.($data['status'] ?? '').'.']);
            }

            $baris[$siswaId] = [
                'sesi_id' => $sesi->id,
                'siswa_id' => $siswaId,
                'status' => $status->value,
                'keterangan' => $status === StatusPresensi::Hadir ? null : $this->bersih($data['keterangan'] ?? null),
                // Tertaut ke izin hanya bila status sama dengan yang ditetapkan izin (guru dapat menimpa).
                'dari_izin_id' => ($izin[$siswaId]['status'] ?? null) === $status ? $izin[$siswaId]['izin_id'] : null,
                'diubah_oleh' => $pengguna->id,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
        }

        // Siswa yang belum punya presensi dan tidak dikirim: bawaan hadir (guru hanya mengubah yang berbeda).
        foreach ($siswaIds as $siswaId) {
            if (! isset($baris[$siswaId]) && ! $ada->has($siswaId)) {
                $baris[$siswaId] = [
                    'sesi_id' => $sesi->id, 'siswa_id' => $siswaId,
                    'status' => ($izin[$siswaId]['status'] ?? StatusPresensi::Hadir)->value,
                    'keterangan' => null, 'dari_izin_id' => $izin[$siswaId]['izin_id'] ?? null,
                    'diubah_oleh' => $pengguna->id, 'created_at' => $sekarang, 'updated_at' => $sekarang,
                ];
            }
        }

        return array_values($baris);
    }

    private function bersih(?string $teks): ?string
    {
        $teks = trim((string) $teks);

        return $teks === '' ? null : $teks;
    }
}
