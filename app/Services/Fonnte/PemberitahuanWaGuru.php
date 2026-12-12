<?php

namespace App\Services\Fonnte;

use App\Enums\Izin;
use App\Enums\KejadianWa;
use App\Enums\Peran;
use App\Enums\StatusIzin;
use App\Models\Guru;
use App\Models\IzinMengajar;
use App\Models\JadwalPelajaran;
use App\Models\PenugasanWaka;
use App\Models\SesiPembelajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\IzinMengajar\PenyetujuIzinMengajar;
use App\Services\PenugasanService;
use App\Services\Presensi\JendelaPengisian;
use App\Services\Supervisi\SupervisiSesi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi WhatsApp untuk modul presensi dan jurnal sisi guru dan pimpinan: izin tidak mengajar,
 * pengingat sesi belum terisi, dan ringkasan jam kosong harian. Seperti {@see PemberitahuanWa}, kegagalan di sini
 * tidak pernah membatalkan proses utama. Nomor tujuan diambil dari data guru (diisi admin).
 */
class PemberitahuanWaGuru
{
    /** Daftar di pesan dipangkas agar pesan tetap ringkas. */
    private const BATAS_BARIS = 10;

    public function __construct(
        private AntreanWa $antrean,
        private PengaturanFonnte $pengaturan,
        private PenyetujuIzinMengajar $penyetuju,
        private PenugasanService $penugasan,
        private JendelaPengisian $jendela,
        private SupervisiSesi $supervisi,
    ) {}

    /** Pengajuan izin mengajar baru dikabarkan ke setiap penyetuju yang berwenang saat ini. */
    public function izinMengajarBaru(IzinMengajar $izin): void
    {
        $this->aman(function () use ($izin) {
            $izin->loadMissing('guru');
            $data = $this->dataIzin($izin) + ['alasan' => $izin->alasan];

            foreach ($this->penyetujuIzin() as $guru) {
                $this->antrean->antre(KejadianWa::IzinGuruBaru, $guru->no_wa, $data, kunci: 'izin_guru_baru:'.$izin->id.':'.$guru->id);
            }
        });
    }

    /** Keputusan akhir dikabarkan ke guru pemohon. */
    public function izinMengajarDiputuskan(IzinMengajar $izin): void
    {
        $this->aman(function () use ($izin) {
            if (! in_array($izin->status, [StatusIzin::Disetujui, StatusIzin::Ditolak], true)) {
                return;
            }

            $izin->loadMissing('guru');
            $setuju = $izin->status === StatusIzin::Disetujui;
            $this->antrean->antre(
                $setuju ? KejadianWa::IzinGuruDisetujui : KejadianWa::IzinGuruDitolak,
                $izin->guru->no_wa,
                $this->dataIzin($izin) + ['alasan' => $izin->catatan_keputusan ?? '-'],
                kunci: 'izin_guru:'.$izin->id.':'.$izin->status->value,
            );
        });
    }

    /**
     * Satu pesan per guru per hari untuk sesi yang masih dalam jendela pengisian tetapi belum terisi lengkap.
     * Sesi yang sudah tertutup izin disetujui tidak ikut. Aman dipanggil berulang (kunci pencegah ganda).
     *
     * @return int jumlah guru yang diingatkan
     */
    public function ingatkanSesiBelumTerisi(): int
    {
        $jumlah = 0;
        $this->aman(function () use (&$jumlah) {
            if (! $this->pengaturan->aktif()) {
                return;
            }

            $hariIni = now()->startOfDay();
            $sesi = $this->sesiKosong($hariIni->copy()->subDays($this->jendela->batasHari()), $hariIni)
                ->groupBy(fn (SesiPembelajaran $s) => (int) $s->guru_id_aktual);

            foreach ($sesi as $guruId => $daftar) {
                $guru = Guru::query()->find($guruId);
                if ($guru === null || $guru->no_wa === null) {
                    continue;
                }

                $batas = $daftar->map(fn (SesiPembelajaran $s) => $this->jendela->batasAkhir($s))->min();
                $dibuat = $this->antrean->antre(
                    KejadianWa::PengingatSesi, $guru->no_wa,
                    [
                        'guru' => $guru->nama, 'jumlah' => $daftar->count(),
                        'daftar' => $this->daftarSesi($daftar), 'batas' => $batas?->format('d-m-Y') ?? '-',
                    ],
                    kunci: 'pengingat_sesi:'.$guru->id.':'.$hariIni->toDateString(),
                );
                $jumlah += $dibuat !== null ? 1 : 0;
            }
        });

        return $jumlah;
    }

    /**
     * Ringkasan jam kosong hari ini untuk Kepala Sekolah dan Waka Kurikulum (hanya bila ada jam kosong).
     *
     * @return int jumlah penerima
     */
    public function ringkasanJamKosong(): int
    {
        $jumlah = 0;
        $this->aman(function () use (&$jumlah) {
            if (! $this->pengaturan->aktif()) {
                return;
            }

            $hariIni = now()->startOfDay();
            $sesi = $this->sesiKosong($hariIni, $hariIni);
            if ($sesi->isEmpty()) {
                return;
            }

            $perGuru = $sesi->groupBy(fn (SesiPembelajaran $s) => (int) $s->guru_id_aktual)->map(function (Collection $kelompok) {
                $nama = $kelompok->first()?->guruAktual->nama ?? '-';
                $jam = $kelompok->map(fn (SesiPembelajaran $s) => $s->jadwal->jamPelajaran->urutan)->sort()->unique()->join(', ');

                return '• '.$nama.': jam ke-'.$jam;
            })->values();
            $daftar = $perGuru->take(self::BATAS_BARIS)->join("\n");
            if ($perGuru->count() > self::BATAS_BARIS) {
                $daftar .= "\n• dan ".($perGuru->count() - self::BATAS_BARIS).' guru lain';
            }

            $data = ['tanggal' => $hariIni->format('d-m-Y'), 'jumlah' => $sesi->count(), 'daftar' => $daftar];
            foreach ($this->pimpinanPemantau() as $guru) {
                $dibuat = $this->antrean->antre(KejadianWa::RingkasanJamKosong, $guru->no_wa, $data, kunci: 'ringkasan_kosong:'.$hariIni->toDateString().':'.$guru->id);
                $jumlah += $dibuat !== null ? 1 : 0;
            }
        });

        return $jumlah;
    }

    /**
     * Penerima pimpinan yang belum siap menerima WhatsApp (akun tak tertaut ke data guru, atau nomor kosong).
     * Dipakai untuk peringatan di dasbor admin dan halaman Pengaturan WhatsApp.
     *
     * @return list<string>
     */
    public function kendalaPenerimaPimpinan(): array
    {
        $kendala = [];

        $kepsek = User::query()->with('guru')->role(Peran::KepalaSekolah->value)->get();
        if ($kepsek->isEmpty()) {
            $kendala[] = 'Belum ada akun Kepala Sekolah.';
        }
        foreach ($kepsek as $u) {
            if ($u->guru === null) {
                $kendala[] = 'Akun Kepala Sekolah "'.$u->name.'" belum tertaut ke data guru.';
            } elseif ($u->guru->no_wa === null) {
                $kendala[] = 'Kepala Sekolah '.$u->guru->nama.' belum punya nomor WhatsApp.';
            }
        }

        $ta = TahunAjaran::aktif();
        $waka = $ta === null ? collect() : PenugasanWaka::query()->where('tahun_ajaran_id', $ta->id)
            ->whereHas('bidang', fn ($q) => $q->where('nama', 'Kurikulum'))->with('guru')->get();
        if ($waka->isEmpty()) {
            $kendala[] = 'Belum ada Waka Kurikulum pada tahun ajaran aktif.';
        }
        foreach ($waka as $penugasan) {
            $guru = $penugasan->guru;
            if ($guru->user_id === null) {
                $kendala[] = 'Waka Kurikulum '.$guru->nama.' belum punya akun yang tertaut.';
            } elseif ($guru->no_wa === null) {
                $kendala[] = 'Waka Kurikulum '.$guru->nama.' belum punya nomor WhatsApp.';
            }
        }

        return $kendala;
    }

    /** Guru yang punya jadwal mengajar tetapi belum bernomor WhatsApp (tidak menerima pengingat). */
    public function jumlahGuruMengajarTanpaNomor(): int
    {
        return Guru::query()->whereNull('no_wa')
            ->whereIn('id', JadwalPelajaran::query()->select('guru_id'))->count();
    }

    /** @return Collection<int, SesiPembelajaran> sesi lewat tanpa terisi dan tanpa izin disetujui, dengan relasi untuk pesan */
    private function sesiKosong(Carbon $dari, Carbon $sampai): Collection
    {
        return $this->supervisi->kueri($dari, $sampai, null, null, 'belum_diisi')
            ->with(['kelas', 'guruAktual', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran'])
            ->get();
    }

    /** @param  Collection<int, SesiPembelajaran>  $sesi */
    private function daftarSesi(Collection $sesi): string
    {
        $baris = $sesi->sortBy(fn (SesiPembelajaran $s) => $s->tanggal->toDateString().sprintf('%02d', $s->jadwal->jamPelajaran->urutan))
            ->map(fn (SesiPembelajaran $s) => '• '.$s->tanggal->format('d-m-Y').', jam ke-'.$s->jadwal->jamPelajaran->urutan.', '.$s->kelas->nama.' ('.$s->jadwal->mataPelajaran->nama.')')
            ->values();

        $teks = $baris->take(self::BATAS_BARIS)->join("\n");

        return $baris->count() > self::BATAS_BARIS ? $teks."\n• dan ".($baris->count() - self::BATAS_BARIS).' sesi lain' : $teks;
    }

    /** @return array<string, scalar|null> */
    private function dataIzin(IzinMengajar $izin): array
    {
        return ['guru' => $izin->guru->nama, 'jenis' => $izin->jenis->label(), 'tanggal' => $izin->rentangTampil()];
    }

    /** @return Collection<int, Guru> guru penyetuju (berwenang saat ini) yang bernomor WhatsApp */
    private function penyetujuIzin(): Collection
    {
        $pengguna = User::query()->with('guru')->role([Peran::KepalaSekolah->value, Peran::Waka->value, Peran::SuperAdmin->value])->get()
            ->filter(fn (User $u) => $this->penyetuju->boleh($u));

        return $this->guruBernomor($pengguna);
    }

    /** @return Collection<int, Guru> Kepala Sekolah dan Waka Kurikulum yang bernomor WhatsApp */
    private function pimpinanPemantau(): Collection
    {
        $pengguna = User::query()->with('guru')->role([Peran::KepalaSekolah->value, Peran::Waka->value])->get()
            ->filter(fn (User $u) => $u->hasRole(Peran::KepalaSekolah->value)
                || ($u->can(Izin::LihatJurnalSemua->value) && $this->penugasan->adalahWakaBidang($u, 'Kurikulum')));

        return $this->guruBernomor($pengguna);
    }

    /**
     * @param  Collection<int, User>  $pengguna
     * @return Collection<int, Guru>
     */
    private function guruBernomor(Collection $pengguna): Collection
    {
        return $pengguna->map(fn (User $u) => $u->guru)->filter(fn (?Guru $g) => $g !== null && $g->no_wa !== null)->unique('id')->values();
    }

    private function aman(callable $kerja): void
    {
        try {
            $kerja();
        } catch (Throwable $e) {
            report($e);
            Log::warning('Notifikasi WhatsApp guru gagal diantrekan: '.$e->getMessage());
        }
    }
}
