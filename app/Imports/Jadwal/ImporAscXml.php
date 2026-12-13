<?php

namespace App\Imports\Jadwal;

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
 *  - jam ke- aSc harus sudah ada di tabel Jam pelajaran dengan nomor yang sama;
 *  - pelajaran dengan lebih dari satu guru (mis. Pendidikan Agama dibagi per agama) hanya mencatat guru pertama,
 *    sebab jadwal aplikasi menyimpan satu guru per kelas per jam; sisanya dilaporkan sebagai peringatan.
 */
class ImporAscXml extends ImporJadwalCsv
{
    private const ROMAWI = ['10' => 'X', '11' => 'XI', '12' => 'XII'];

    /** @var array<string, list<Guru>>|null nama tanpa gelar => guru */
    private ?array $petaGuru = null;

    public function __construct(PembacaCsv $pembaca, private PembacaAsc $pembacaAsc)
    {
        parent::__construct($pembaca);
    }

    protected function bacaBaris(string $path): iterable
    {
        $this->petaGuru = null;
        $data = $this->pembacaAsc->baca($path);
        $baris = $data['baris'];
        if ($baris === []) {
            throw new RuntimeException('Tidak ada kartu jadwal di berkas aSc ini.');
        }

        $dipakai = array_values(array_unique(array_map(fn ($b) => (int) $b['jam'], $baris)));
        sort($dipakai);
        $ada = JamPelajaran::query()->whereIn('urutan', $dipakai)->get()->keyBy('urutan');

        $hilang = array_values(array_filter($dipakai, fn ($u) => ! isset($ada[$u]) || $ada[$u]->jenis !== JamPelajaran::PELAJARAN));
        if ($hilang !== []) {
            throw new RuntimeException('Jam pelajaran ke-'.implode(', ', $hilang).' belum ada di tabel Jam pelajaran (atau bukan jenis Pelajaran). Impor atau lengkapi jam pelajaran lebih dahulu, dengan nomor jam ke- yang sama dengan aSc.');
        }

        foreach ($dipakai as $u) {
            $p = $data['periode'][$u] ?? null;
            if ($p !== null && ($ada[$u]->mulai() !== $p['mulai'] || $ada[$u]->selesai() !== $p['selesai'])) {
                $this->catat(0, 'Jam ke-'.$u, "Waktu jam ke-{$u} di aSc ({$p['mulai']}–{$p['selesai']}) berbeda dengan Jam pelajaran di aplikasi ({$ada[$u]->mulai()}–{$ada[$u]->selesai()}). Aplikasi memakai waktu miliknya.", 'peringatan');
            }
        }

        return $baris;
    }

    protected function proses(array $baris, int $nomor, bool $tulis): ?string
    {
        $baris['mapel'] = $baris['mapel'] === null ? null : trim($baris['mapel']);
        $status = parent::proses($baris, $nomor, $tulis);

        $lain = trim((string) ($baris['guru_lain'] ?? ''));
        $gabungan = str_contains((string) $baris['guru'], '/');
        if ($status !== null && ($lain !== '' || $gabungan)) {
            $this->catat($nomor, $baris['kelas'], 'Pada jam ini aSc mencatat lebih dari satu guru ('.trim($baris['guru'].($lain !== '' ? ' ; '.$lain : '')).'); hanya satu guru yang dicatat di jadwal.', 'peringatan');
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
