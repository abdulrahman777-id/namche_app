<?php

namespace App\Imports\Jadwal;

use App\Enums\Agama;
use App\Enums\Hari;
use App\Imports\Dapodik\NamaKolom;
use App\Models\Guru;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use RuntimeException;

/**
 * Impor jadwal pelajaran dari ekspor XML aSc Timetables. Memakai aturan yang sama dengan impor CSV
 * (upsert per kelas+hari+jam, bentrok dilewati), dengan penyesuaian khas aSc:
 *  - nama kelas "10 E-1" dicocokkan dengan "X E-1" (10/11/12 = X/XI/XII);
 *  - nama guru dicocokkan tanpa gelar dan tanda baca ("Sri Moerni, S.Pd., M.Pd" = "Sri Moerni");
 *  - jam ke- aSc harus sudah ada di tabel Jam pelajaran (jenis Pelajaran) dengan nomor yang sama untuk setiap hari yang dipakai;
 *  - pelajaran agama dengan beberapa guru dipecah per agama bila setiap guru dikenali dan agamanya (data Guru) berbeda;
 *    pelajaran lain dengan lebih dari satu guru hanya mencatat guru pertama (sisanya dilaporkan sebagai peringatan).
 */
class ImporAscXml extends ImporJadwalCsv
{
    public const ROMAWI = ['10' => 'X', '11' => 'XI', '12' => 'XII'];

    /** @var array<string, list<Guru>>|null nama tanpa gelar => guru */
    private ?array $petaGuru = null;

    /** @var array<string, true> guru yang sudah diperingatkan belum punya agama */
    private array $sudahDilaporkan = [];

    public function __construct(PembacaCsv $pembaca, private PembacaAsc $pembacaAsc)
    {
        parent::__construct($pembaca);
    }

    protected function bacaBaris(string $path): iterable
    {
        $this->petaGuru = null;
        $this->sudahDilaporkan = [];
        $data = $this->pembacaAsc->baca($path);
        $baris = $data['baris'];
        if ($baris === []) {
            throw new RuntimeException('Tidak ada kartu jadwal di berkas aSc ini.');
        }

        // Jam ke- aSc harus ada (jenis Pelajaran) di tabel Jam pelajaran untuk setiap hari yang dipakai kartunya.
        $perHari = [];
        foreach ($baris as $b) {
            $perHari[(int) $b['hari']][(int) $b['jam']] = true;
        }
        ksort($perHari);

        $hilang = [];
        foreach ($perHari as $hari => $daftarJam) {
            $ada = JamPelajaran::query()->untukHari($hari)->where('jenis', JamPelajaran::PELAJARAN)->pluck('urutan')->map(fn ($u) => (int) $u)->all();
            $kurang = array_values(array_diff(array_keys($daftarJam), $ada));
            sort($kurang);
            if ($kurang !== []) {
                $hilang[] = 'ke-'.implode(', ', $kurang).' pada '.(Hari::tryFrom($hari)?->label() ?? 'hari '.$hari);
            }
        }
        if ($hilang !== []) {
            throw new RuntimeException('Jam pelajaran '.implode('; ', $hilang).' belum ada di tabel Jam pelajaran (atau bukan jenis Pelajaran). Impor atau lengkapi jam pelajaran lebih dahulu, dengan nomor jam ke- yang sama dengan aSc dan hari yang sesuai.');
        }

        // aSc menyimpan satu daftar waktu; bandingkan dengan jam hari Senin sebagai acuan.
        $senin = JamPelajaran::query()->untukHari(1)->where('jenis', JamPelajaran::PELAJARAN)->get()->keyBy('urutan');
        foreach (array_keys($perHari[1] ?? []) as $u) {
            $p = $data['periode'][$u] ?? null;
            $jam = $senin[$u] ?? null;
            if ($p !== null && $jam !== null && ($jam->mulai() !== $p['mulai'] || $jam->selesai() !== $p['selesai'])) {
                $this->catat(0, 'Jam ke-'.$u, "Waktu jam ke-{$u} di aSc ({$p['mulai']}–{$p['selesai']}) berbeda dengan Jam pelajaran Senin di aplikasi ({$jam->mulai()}–{$jam->selesai()}). Aplikasi memakai waktu miliknya.", 'peringatan');
            }
        }

        return $this->bagiPerAgama($baris);
    }

    /**
     * Pelajaran agama yang diajar beberapa guru (satu per agama) dipecah menjadi satu baris per guru dengan kelompok agamanya,
     * bila setiap guru dikenali, punya agama (data Guru), dan agamanya berbeda. Selain itu tetap satu guru (yang pertama).
     *
     * @param  list<array<string, mixed>>  $baris
     * @return list<array<string, mixed>>
     */
    private function bagiPerAgama(array $baris): array
    {
        $hasil = [];
        $pecah = [];
        foreach ($baris as $b) {
            $semua = $b['guru_semua'] ?? [];
            if (count($semua) < 2 || preg_match('/agama/i', (string) ($b['mapel'] ?? '')) !== 1) {
                $hasil[] = $b;

                continue;
            }

            $kunci = implode('|', $semua);
            if (! array_key_exists($kunci, $pecah)) {
                $pecah[$kunci] = $this->kelompokGuru($semua);
            }
            if ($pecah[$kunci] === null) {
                $hasil[] = $b;

                continue;
            }
            foreach ($pecah[$kunci] as $nama => $agama) {
                $hasil[] = ['guru' => $nama, 'guru_lain' => null, 'guru_semua' => [$nama], 'kelompok' => $agama] + $b;
            }
        }

        return $hasil;
    }

    /**
     * @param  list<string>  $nama
     * @return array<string, string>|null nama guru => agama; null bila tidak dapat dibagi per agama
     */
    private function kelompokGuru(array $nama): ?array
    {
        $peta = [];
        $kurang = [];
        foreach ($nama as $n) {
            $guru = $this->cariGuru($n);
            $agama = $guru instanceof Guru ? Agama::tryFrom((string) $guru->agama) : null;
            if ($agama === null) {
                $kurang[] = $n;

                continue;
            }
            $peta[$n] = $agama->value;
        }

        if ($kurang !== []) {
            // Satu peringatan per guru (bukan per kelompok), agar daftar tidak berulang.
            foreach ($kurang as $n) {
                if (! isset($this->sudahDilaporkan[$n])) {
                    $this->sudahDilaporkan[$n] = true;
                    $this->catat(0, $n, "Guru \"{$n}\" belum dikenali atau belum diisi agamanya, sehingga pelajaran agama yang diajarnya bersama guru lain tidak dibagi per agama (hanya guru pertama yang dicatat). Isi agama di data Guru, lalu impor ulang.", 'peringatan');
                }
            }

            return null;
        }

        if (count(array_unique($peta)) !== count($peta)) {
            $this->catat(0, implode(' ; ', $nama), 'Pelajaran agama dengan beberapa guru tidak dibagi per agama karena ada guru dengan agama yang sama ('.implode(', ', $nama).'). Hanya guru pertama yang dicatat.', 'peringatan');

            return null;
        }

        return $peta;
    }

    protected function proses(array $baris, int $nomor, bool $tulis): ?string
    {
        $baris['mapel'] = $baris['mapel'] === null ? null : trim($baris['mapel']);
        $status = parent::proses($baris, $nomor, $tulis);

        $lain = trim((string) ($baris['guru_lain'] ?? ''));
        $gabungan = str_contains((string) $baris['guru'], '/');
        $kunciLaporan = 'banyak:'.trim($baris['guru'].' ; '.$lain);
        if ($status !== null && ($lain !== '' || $gabungan) && ! isset($this->sudahDilaporkan[$kunciLaporan])) {
            $this->sudahDilaporkan[$kunciLaporan] = true; // satu peringatan per susunan guru, bukan per jam
            $this->catat($nomor, $baris['kelas'], 'aSc mencatat lebih dari satu guru pada satu jam ('.trim($baris['guru'].($lain !== '' ? ' ; '.$lain : '')).'); hanya satu guru yang dicatat di jadwal (berlaku untuk semua jam dengan susunan guru yang sama).', 'peringatan');
        }

        return $status;
    }

    protected function cariKelas(string $nama): ?Kelas
    {
        $hasil = parent::cariKelas($nama);
        if ($hasil !== null) {
            return $hasil;
        }

        return preg_match('/^(10|11|12)\s*(.+)$/u', trim($nama), $m) === 1 ? parent::cariKelas(self::ROMAWI[$m[1]].' '.$m[2]) : null;
    }

    protected function cariGuru(string $nama): Guru|false|null
    {
        $utuh = parent::cariGuru($nama);
        if ($utuh !== null) {
            return $utuh;
        }

        // aSc kadang menggabungkan dua orang dalam satu entri ("A / B"): pakai yang pertama dikenali.
        foreach (array_filter(array_map('trim', explode('/', $nama))) as $bagian) {
            $hasil = ($bagian === trim($nama) ? null : parent::cariGuru($bagian)) ?? $this->cariTanpaGelar($bagian);
            if ($hasil !== null) {
                return $hasil;
            }
        }

        return null;
    }

    /** @return Guru|false|null false = lebih dari satu guru cocok */
    private function cariTanpaGelar(string $nama): Guru|false|null
    {
        $kunci = self::tanpaGelar($nama);
        if ($kunci === '') {
            return null;
        }

        $this->petaGuru ??= Guru::query()->get()->groupBy(fn (Guru $g) => self::tanpaGelar($g->nama))->map(fn ($k) => $k->all())->all();

        if (isset($this->petaGuru[$kunci])) {
            return count($this->petaGuru[$kunci]) === 1 ? $this->petaGuru[$kunci][0] : false;
        }

        // Salah satu nama lebih panjang (mis. di Dapodik ada nama belakang tambahan): cocok bila hanya satu kandidat.
        if (substr_count($kunci, ' ') >= 1) {
            $kandidat = [];
            foreach ($this->petaGuru as $k => $daftar) {
                if (str_starts_with($k, $kunci.' ') || str_starts_with($kunci, $k.' ')) {
                    array_push($kandidat, ...$daftar);
                }
            }

            return count($kandidat) === 1 ? $kandidat[0] : (count($kandidat) > 1 ? false : null);
        }

        return null;
    }

    /** "Sri Moerni, S.Pd., M.Pd" -> "sri moerni"; gelar depan dan belakang serta tanda baca dibuang. */
    public static function tanpaGelar(string $nama): string
    {
        $nama = mb_strtolower(explode(',', $nama)[0]);
        $token = [];
        foreach (preg_split('/\s+/u', trim($nama)) ?: [] as $t) {
            if ($t === '' || preg_match('/^(?:s|m|dr|drs|dra|ir|h|hj|kh|prof)\.[\p{L}.]*$/u', $t) === 1 || in_array(rtrim($t, '.'), ['gr', 'dr', 'drs', 'dra', 'ir'], true)) {
                continue;
            }
            $token[] = rtrim($t, '.');
        }

        return NamaKolom::normal(implode(' ', $token));
    }
}
