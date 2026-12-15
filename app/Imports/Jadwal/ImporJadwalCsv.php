<?php

namespace App\Imports\Jadwal;

use App\Enums\Hari;
use App\Imports\ProsesImpor;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Impor jadwal pelajaran dari CSV generik (FR-07): kelas, hari, jam ke-, mata pelajaran, guru.
 *
 * Upsert pada kunci (kelas, hari, jam). Mengimpor ulang berkas yang sama tidak mengubah data.
 * Baris yang tidak ada di berkas tidak dihapus. Baris bentrok dilewati dan dilaporkan.
 */
class ImporJadwalCsv implements ProsesImpor
{
    public const MAKS_MASALAH = 1000;

    /** @var array<string, list<string>> */
    public const ALIAS = [
        'kelas' => ['kelas', 'rombel', 'nama kelas'],
        'hari' => ['hari'],
        'jam' => ['jam ke', 'jam', 'jam pelajaran', 'urutan', 'jam ke '],
        'mapel' => ['mata pelajaran', 'mapel', 'pelajaran', 'nama mata pelajaran'],
        'guru' => ['guru', 'nama guru', 'pengajar', 'guru pengajar'],
    ];

    public const WAJIB = ['kelas', 'hari', 'jam', 'mapel', 'guru'];

    /** @var array<string, mixed> */
    private array $ringkasan = [];

    /** @var list<array{baris: int, nama: ?string, tingkat: string, pesan: string}> */
    private array $masalah = [];

    /** @var array<string, string> slot => deskripsi baris di berkas */
    private array $slotKelas = [];

    /** @var array<string, string> */
    private array $slotGuru = [];

    /** @var array<string, Kelas|null> */
    private array $cacheKelas = [];

    /** @var array<string, MataPelajaran|null> */
    private array $cacheMapel = [];

    /** @var array<string, Guru|false|null> false = ganda */
    private array $cacheGuru = [];

    private ?TahunAjaran $tahunAjaran = null;

    /** @var list<int> baris jadwal biasa yang diambil alih baris per agama pada impor ini */
    private array $diambilAlih = [];

    public function __construct(protected PembacaCsv $pembaca) {}

    public function jalankan(Impor $impor, bool $terapkan): array
    {
        $path = Storage::disk('local')->path((string) $impor->path);

        $this->ringkasan = [
            'total' => 0, 'baru' => 0, 'berubah' => 0, 'tetap' => 0,
            'bermasalah' => 0, 'peringatan' => 0, 'mapel_baru' => [],
        ];
        $this->masalah = [];
        $this->slotKelas = [];
        $this->slotGuru = [];
        $this->diambilAlih = [];
        $this->cacheKelas = [];
        $this->cacheMapel = [];
        $this->cacheGuru = [];

        $this->tahunAjaran = TahunAjaran::aktif();
        if (! $this->tahunAjaran) {
            throw new RuntimeException('Belum ada tahun ajaran aktif. Aktifkan tahun ajaran terlebih dahulu.');
        }

        foreach ($this->bacaBaris($path) as $nomor => $baris) {
            $this->ringkasan['total']++;

            try {
                $status = $this->proses($baris, $nomor, $terapkan);
            } catch (Throwable $e) {
                $status = null;
                $this->catat($nomor, $baris['kelas'] ?? null, 'Gagal diproses: '.$e->getMessage());
            }

            if ($status === null) {
                $this->ringkasan['bermasalah']++;
            } else {
                $this->ringkasan[$status]++;
            }
        }

        $this->ringkasan['mapel_baru'] = array_values(array_unique($this->ringkasan['mapel_baru']));
        $this->ringkasan['peringatan'] = count(array_filter($this->masalah, fn ($m) => $m['tingkat'] === 'peringatan'));

        return ['ringkasan' => $this->ringkasan, 'masalah' => $this->masalah];
    }

    /**
     * Sumber baris jadwal (kelas, hari, jam, mapel, guru). Bawaan: CSV; subkelas dapat memakai sumber lain.
     *
     * @return iterable<int, array<string, string|null>>
     */
    protected function bacaBaris(string $path): iterable
    {
        return $this->pembaca->baris($path, self::ALIAS, self::WAJIB);
    }

    /** @param  array<string, string|null>  $baris */
    protected function proses(array $baris, int $nomor, bool $tulis): ?string
    {
        $namaKelas = $baris['kelas'];
        $kelas = $namaKelas ? $this->cariKelas($namaKelas) : null;
        if (! $kelas) {
            return $this->tolak($nomor, $namaKelas, $namaKelas ? "Kelas \"{$namaKelas}\" tidak ditemukan pada tahun ajaran aktif." : 'Kelas kosong.');
        }

        $hari = Hari::dariTeks($baris['hari']);
        if (! $hari) {
            return $this->tolak($nomor, $namaKelas, 'Hari "'.($baris['hari'] ?? '').'" tidak dikenali (Senin–Minggu atau 1–7).');
        }

        $jam = ctype_digit((string) $baris['jam']) ? JamPelajaran::query()->untukHari($hari->value)->where('urutan', (int) $baris['jam'])->first() : null;
        if (! $jam) {
            return $this->tolak($nomor, $namaKelas, 'Jam ke-"'.($baris['jam'] ?? '').'" tidak ada di tabel jam pelajaran untuk hari '.$hari->label().'.');
        }
        if ($jam->jenis !== JamPelajaran::PELAJARAN) {
            return $this->tolak($nomor, $namaKelas, "Jam ke-{$jam->urutan} pada {$hari->label()} adalah ".($jam->jenis === JamPelajaran::KEGIATAN ? 'kegiatan' : 'waktu istirahat').', bukan jam pelajaran.');
        }

        $namaMapel = $baris['mapel'];
        if ($namaMapel === null) {
            return $this->tolak($nomor, $namaKelas, 'Mata pelajaran kosong.');
        }

        $guru = $this->cariGuru((string) $baris['guru']);
        if ($guru === false) {
            return $this->tolak($nomor, $namaKelas, "Nama guru \"{$baris['guru']}\" dipakai lebih dari satu guru; tulis NIP atau NIK.");
        }
        if ($guru === null) {
            return $this->tolak($nomor, $namaKelas, 'Guru "'.($baris['guru'] ?? '').'" tidak ditemukan (cocokkan dengan nama, NIP, NIK, atau kode aSc).');
        }

        $kelompok = isset($baris['kelompok']) && $baris['kelompok'] !== '' ? (string) $baris['kelompok'] : null;

        // Bentrok di dalam berkas.
        $kunciKelas = "{$kelas->id}|{$hari->value}|{$jam->id}".($kelompok !== null ? "|{$kelompok}" : '');
        $kunciGuru = "{$guru->id}|{$hari->value}|{$jam->id}";
        if (isset($this->slotKelas[$kunciKelas])) {
            return $this->tolak($nomor, $namaKelas, "Kelas {$kelas->nama} {$hari->label()} jam ke-{$jam->urutan} sudah ada di baris {$this->slotKelas[$kunciKelas]}.");
        }
        if (isset($this->slotGuru[$kunciGuru])) {
            return $this->tolak($nomor, $namaKelas, "{$guru->nama} sudah dijadwalkan pada {$hari->label()} jam ke-{$jam->urutan} di baris {$this->slotGuru[$kunciGuru]}.");
        }

        // Bentrok dengan jadwal yang sudah ada.
        $sama = JadwalPelajaran::query()->where('kelas_id', $kelas->id)->where('hari', $hari->value)->where('jam_pelajaran_id', $jam->id)->get();
        // Baris biasa tidak boleh menimpa jam yang sudah dibagi per agama; baris per agama menggantikan baris biasa (lama) di jam itu.
        if ($kelompok === null && $sama->contains(fn (JadwalPelajaran $j) => $j->kelompok_agama !== null)) {
            return $this->tolak($nomor, $namaKelas, "Kelas {$kelas->nama} {$hari->label()} jam ke-{$jam->urutan} sudah dibagi per agama; ubah di menu Jadwal pelajaran.");
        }
        $ada = $sama->first(fn (JadwalPelajaran $j) => $j->kelompok_agama === $kelompok)
            ?? ($kelompok !== null ? $sama->first(fn (JadwalPelajaran $j) => $j->kelompok_agama === null && ! in_array($j->id, $this->diambilAlih, true)) : null);
        if ($ada !== null && $ada->kelompok_agama === null && $kelompok !== null) {
            $this->diambilAlih[] = $ada->id;
        }

        $bentrok = JadwalPelajaran::query()->with('kelas')
            ->where('guru_id', $guru->id)->where('hari', $hari->value)->where('jam_pelajaran_id', $jam->id)
            ->when($ada, fn ($q) => $q->where('id', '!=', $ada->id))
            ->first();
        if ($bentrok) {
            return $this->tolak($nomor, $namaKelas, "Bentrok: {$guru->nama} sudah mengajar di kelas {$bentrok->kelas->nama} pada {$hari->label()} jam ke-{$jam->urutan}.");
        }

        $this->slotKelas[$kunciKelas] = (string) $nomor;
        $this->slotGuru[$kunciGuru] = (string) $nomor;

        $mapel = $this->cariMapel($namaMapel);
        if (! $mapel) {
            $this->ringkasan['mapel_baru'][] = $namaMapel;
        }

        $status = ! $ada ? 'baru' : (($mapel && $ada->mata_pelajaran_id === $mapel->id && $ada->guru_id === $guru->id && $ada->kelompok_agama === $kelompok) ? 'tetap' : 'berubah');

        if ($tulis && $status !== 'tetap') {
            DB::transaction(function () use (&$mapel, $namaMapel, $kelas, $hari, $jam, $guru, $ada, $kelompok) {
                $mapel ??= $this->buatMapel($namaMapel);
                $nilai = ['mata_pelajaran_id' => $mapel->id, 'guru_id' => $guru->id, 'kelompok_agama' => $kelompok];
                $ada !== null
                    ? $ada->update($nilai)
                    : JadwalPelajaran::query()->create(['kelas_id' => $kelas->id, 'hari' => $hari->value, 'jam_pelajaran_id' => $jam->id] + $nilai);
            });
        }

        return $status;
    }

    protected function cariKelas(string $nama): ?Kelas
    {
        $kunci = mb_strtolower($nama);

        return $this->cacheKelas[$kunci] ??= Kelas::query()
            ->where('tahun_ajaran_id', $this->tahunAjaran?->id)
            ->where(fn ($q) => $q->whereRaw('lower(nama) = ?', [$kunci])->orWhereRaw('lower(kode_asc) = ?', [$kunci]))
            ->first();
    }

    private function cariMapel(string $nama): ?MataPelajaran
    {
        $kunci = mb_strtolower($nama);

        return $this->cacheMapel[$kunci] ??= MataPelajaran::query()
            ->where(fn ($q) => $q->whereRaw('lower(nama) = ?', [$kunci])->orWhereRaw('lower(kode) = ?', [$kunci])->orWhereRaw('lower(kode_asc) = ?', [$kunci]))
            ->first();
    }

    private function buatMapel(string $nama): MataPelajaran
    {
        $mapel = MataPelajaran::query()->create(['nama' => $nama]);

        return $this->cacheMapel[mb_strtolower($nama)] = $mapel;
    }

    /** @return Guru|false|null null = tidak ada, false = nama ganda */
    protected function cariGuru(string $nama): Guru|false|null
    {
        $nama = trim($nama);
        if ($nama === '') {
            return null;
        }

        $kunci = mb_strtolower($nama);
        if (array_key_exists($kunci, $this->cacheGuru)) {
            return $this->cacheGuru[$kunci];
        }

        $menurutNama = Guru::query()->whereRaw('lower(nama) = ?', [$kunci])->get();
        if ($menurutNama->count() > 1) {
            return $this->cacheGuru[$kunci] = false;
        }

        $guru = $menurutNama->first() ?? Guru::query()
            ->where(fn ($q) => $q->where('nip', $nama)->orWhere('nik', $nama)->orWhereRaw('lower(kode_asc) = ?', [$kunci]))
            ->first();

        return $this->cacheGuru[$kunci] = $guru;
    }

    protected function tolak(int $nomor, ?string $nama, string $pesan): null
    {
        $this->catat($nomor, $nama, $pesan);

        return null;
    }

    protected function catat(int $nomor, ?string $nama, string $pesan, string $tingkat = 'error'): void
    {
        if (count($this->masalah) < self::MAKS_MASALAH) {
            $this->masalah[] = ['baris' => $nomor, 'nama' => $nama, 'tingkat' => $tingkat, 'pesan' => $pesan];
        }
    }
}
