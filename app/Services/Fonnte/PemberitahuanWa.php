<?php

namespace App\Services\Fonnte;

use App\Enums\JenisIzin;
use App\Enums\KejadianWa;
use App\Enums\StatusIzin;
use App\Enums\StatusPresensi;
use App\Jobs\KirimNotifikasiWaJob;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PengajuanIzin;
use App\Models\PengajuanIzinJam;
use App\Models\PenugasanWaka;
use App\Models\Presensi;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\WaliKelas;
use App\Services\Izin\KelasSiswa;
use App\Services\Jadwal\GuruPiketService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Titik pemicu notifikasi dari alur presensi dan perizinan. Kegagalan di sini TIDAK PERNAH
 * membatalkan proses utama (presensi/izin): kesalahan hanya dicatat ke log.
 */
class PemberitahuanWa
{
    public function __construct(
        private AntreanWa $antrean,
        private PengaturanFonnte $pengaturan,
        private KelasSiswa $kelasSiswa,
        private GuruPiketService $piket,
    ) {}

    /**
     * Siswa alpa pada sebuah sesi. Satu pesan per siswa per hari (tidak membanjiri orang tua bila
     * alpa di banyak jam); pesan memuat jam pertama yang tercatat.
     *
     * @param  list<int>|null  $siswaIds  batasi pada siswa tertentu; null = semua yang alpa di sesi
     */
    public function alpa(SesiPembelajaran $sesi, ?array $siswaIds = null): void
    {
        $this->aman(function () use ($sesi, $siswaIds) {
            if (! $this->pengaturan->aktif()) {
                return;
            }

            $alpa = Presensi::query()->where('sesi_id', $sesi->id)->where('status', StatusPresensi::Alpa->value)
                ->when($siswaIds !== null, fn ($q) => $q->whereIn('siswa_id', $siswaIds))
                ->with('siswa')->get();
            if ($alpa->isEmpty()) {
                return;
            }

            $sesi->loadMissing(['kelas', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran']);
            $tanggal = $sesi->tanggal->format('d-m-Y');
            $nomor = $this->antrean->nomorOrangTua($alpa->pluck('siswa_id')->map(fn ($i) => (int) $i)->all());

            foreach ($alpa as $p) {
                foreach ($nomor[(int) $p->siswa_id] ?? [] as $no) {
                    $this->antrean->antre(
                        KejadianWa::Alpa, $no,
                        [
                            'nama_siswa' => $p->siswa->nama, 'kelas' => $sesi->kelas->nama, 'tanggal' => $tanggal,
                            'jam' => $sesi->jadwal->jamPelajaran->urutan, 'mapel' => $sesi->jadwal->mataPelajaran->nama, 'status' => 'alpa',
                        ],
                        $p->siswa, null, 'alpa:'.$p->siswa_id.':'.$sesi->tanggal->toDateString(),
                    );
                }
            }
        });
    }

    /** Keputusan akhir pengajuan izin dikabarkan ke orang tua (hanya saat status final). */
    public function izinDiputuskan(PengajuanIzin $izin): void
    {
        $this->aman(function () use ($izin) {
            if (! in_array($izin->status, [StatusIzin::Disetujui, StatusIzin::Ditolak], true)) {
                return;
            }

            $izin->loadMissing(['siswa', 'jam.jamPelajaran', 'jam.jadwal.mataPelajaran', 'persetujuan']);
            $setuju = $izin->status === StatusIzin::Disetujui;
            $perJam = $izin->jenis === JenisIzin::PerJam;

            $kejadian = match (true) {
                $perJam && $setuju => KejadianWa::IzinJamDisetujui,
                $perJam => KejadianWa::IzinJamDitolak,
                $setuju => KejadianWa::IzinHarianDisetujui,
                default => KejadianWa::IzinHarianDitolak,
            };

            $jam = $perJam ? $izin->jam->filter(fn (PengajuanIzinJam $j) => ! $setuju || $j->status === PengajuanIzinJam::DISETUJUI) : collect();
            $catatan = $izin->persetujuan->where('keputusan', 'ditolak')->sortByDesc('id')->first()?->catatan;

            $this->antrean->antreKeOrangTua($kejadian, $izin->siswa, [
                'nama_siswa' => $izin->siswa->nama,
                'kelas' => $this->namaKelas($izin->siswa),
                'tanggal' => $izin->tanggalTampil(),
                'jam' => $jam->map(fn (PengajuanIzinJam $j) => $j->jamPelajaran->urutan)->sort()->values()->join(', '),
                'mapel' => $jam->map(fn (PengajuanIzinJam $j) => $j->jadwal->mataPelajaran->nama)->unique()->join(', '),
                'status' => $setuju ? 'disetujui' : 'ditolak',
                'alasan' => $catatan ?? '-',
                'jenis' => $izin->jenis->label(),
            ], 'izin:'.$izin->id.':'.$izin->status->value, $izin);
        });
    }

    /** Pengajuan baru diberitahukan ke penyetuju yang berwenang (nomor guru diisi admin). */
    public function izinBaru(PengajuanIzin $izin): void
    {
        $this->aman(function () use ($izin) {
            $izin->loadMissing(['siswa', 'jam']);

            $guruIds = $this->penyetujuGuruIds($izin);
            if ($guruIds === []) {
                return;
            }

            $data = [
                'nama_siswa' => $izin->siswa->nama, 'kelas' => $this->namaKelas($izin->siswa),
                'tanggal' => $izin->tanggalTampil(), 'jenis' => $izin->jenis->label(), 'alasan' => $izin->alasan, 'status' => 'diajukan',
            ];

            foreach (Guru::query()->whereIn('id', $guruIds)->whereNotNull('no_wa')->get() as $guru) {
                $this->antrean->antre(KejadianWa::IzinBaru, $guru->no_wa, $data, $izin->siswa, $izin, 'izin_baru:'.$izin->id.':'.$guru->id);
            }
        });
    }

    /** Panggil setelah transaksi selesai agar worker bisa langsung memproses pesan mendesak. */
    public function picuPengirim(): void
    {
        $this->aman(fn () => KirimNotifikasiWaJob::dispatch());
    }

    /** @return list<int> */
    private function penyetujuGuruIds(PengajuanIzin $izin): array
    {
        if ($izin->jenis === JenisIzin::PerJam) {
            $ids = $izin->jam->pluck('guru_pengajar_id')->filter()->map(fn ($i) => (int) $i)->all();
            $ids = array_merge($ids, $this->piket->guruPada($izin->tanggal_mulai)->pluck('id')->map(fn ($i) => (int) $i)->all());

            return array_values(array_unique($ids));
        }

        $ta = TahunAjaran::aktif();
        if (! $ta) {
            return [];
        }

        if ($izin->jenis === JenisIzin::Dispensasi) {
            return PenugasanWaka::query()->where('tahun_ajaran_id', $ta->id)
                ->whereHas('bidang', fn ($q) => $q->where('nama', 'Kesiswaan'))->pluck('guru_id')->map(fn ($i) => (int) $i)->all();
        }

        $kelasId = $this->kelasSiswa->kelasAktifId($izin->siswa);

        return $kelasId === null ? [] : WaliKelas::query()->where('tahun_ajaran_id', $ta->id)
            ->where('kelas_id', $kelasId)->pluck('guru_id')->map(fn ($i) => (int) $i)->all();
    }

    private function namaKelas(Siswa $siswa): string
    {
        $id = $this->kelasSiswa->kelasAktifId($siswa);

        return $id === null ? '-' : (string) Kelas::query()->whereKey($id)->value('nama');
    }

    private function aman(callable $kerja): void
    {
        try {
            $kerja();
        } catch (Throwable $e) {
            report($e);
            Log::warning('Notifikasi WhatsApp gagal diantrekan: '.$e->getMessage());
        }
    }
}
