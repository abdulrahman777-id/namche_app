<?php

namespace App\Actions\Penugasan;

use App\Actions\Audit\CatatAudit;
use App\Models\GuruMengajar;
use App\Models\JadwalPelajaran;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Menurunkan penugasan guru mengajar (guru + kelas + mata pelajaran) dan mata pelajaran yang diampu guru
 * dari jadwal pelajaran tahun ajaran aktif. Hanya menambah: penugasan yang sudah ada dan yang tidak ada di jadwal dibiarkan.
 */
class BuatPenugasanDariJadwal
{
    public function __construct(private CatatAudit $audit) {}

    /**
     * Hitung tanpa menulis.
     *
     * @return array{jadwal: int, penugasan_baru: int, penugasan_ada: int, guru_mapel_baru: int, tanpa_jadwal: int}
     */
    public function hitung(): array
    {
        return $this->kerjakan(false);
    }

    /**
     * @return array{jadwal: int, penugasan_baru: int, penugasan_ada: int, guru_mapel_baru: int, tanpa_jadwal: int}
     */
    public function jalankan(): array
    {
        return DB::transaction(function () {
            $hasil = $this->kerjakan(true);
            $this->audit->jalankan('penugasan_mengajar.dari_jadwal', null, null, $hasil);

            return $hasil;
        });
    }

    /**
     * @return array{jadwal: int, penugasan_baru: int, penugasan_ada: int, guru_mapel_baru: int, tanpa_jadwal: int}
     */
    private function kerjakan(bool $tulis): array
    {
        $ta = TahunAjaran::aktif();
        if ($ta === null) {
            throw new RuntimeException('Belum ada tahun ajaran aktif.');
        }

        $jadwal = JadwalPelajaran::query()
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $ta->id))
            ->get(['guru_id', 'kelas_id', 'mata_pelajaran_id']);

        $diperlukan = [];
        $guruMapel = [];
        foreach ($jadwal as $j) {
            $diperlukan[$j->guru_id.'|'.$j->kelas_id.'|'.$j->mata_pelajaran_id] = [$j->guru_id, $j->kelas_id, $j->mata_pelajaran_id];
            $guruMapel[$j->guru_id.'|'.$j->mata_pelajaran_id] = [$j->guru_id, $j->mata_pelajaran_id];
        }

        $ada = [];
        foreach (GuruMengajar::query()->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $ta->id))->get(['guru_id', 'kelas_id', 'mata_pelajaran_id']) as $m) {
            $ada[$m->guru_id.'|'.$m->kelas_id.'|'.$m->mata_pelajaran_id] = true;
        }

        $baru = array_diff_key($diperlukan, $ada);

        $guruMapelAda = DB::table('guru_mata_pelajaran')->get(['guru_id', 'mata_pelajaran_id'])
            ->mapWithKeys(fn ($r) => [$r->guru_id.'|'.$r->mata_pelajaran_id => true])->all();
        $guruMapelBaru = array_diff_key($guruMapel, $guruMapelAda);

        if ($tulis) {
            $sekarang = now();
            foreach ($guruMapelBaru as [$guruId, $mapelId]) {
                DB::table('guru_mata_pelajaran')->insert(['guru_id' => $guruId, 'mata_pelajaran_id' => $mapelId, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
            }
            foreach ($baru as [$guruId, $kelasId, $mapelId]) {
                GuruMengajar::query()->create(['guru_id' => $guruId, 'kelas_id' => $kelasId, 'mata_pelajaran_id' => $mapelId]);
            }
        }

        return [
            'jadwal' => $jadwal->count(),
            'penugasan_baru' => count($baru),
            'penugasan_ada' => count(array_intersect_key($diperlukan, $ada)),
            'guru_mapel_baru' => count($guruMapelBaru),
            'tanpa_jadwal' => count(array_diff_key($ada, $diperlukan)),
        ];
    }
}
