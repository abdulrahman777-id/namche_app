<?php

namespace App\Imports\Penugasan;

use App\Enums\Hari;
use App\Enums\JenisImpor;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\ImporXlsxSederhana;
use App\Imports\Jadwal\ImporAscXml;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\JadwalPiket;
use App\Models\Kelas;
use App\Models\PenugasanBk;
use App\Models\PenugasanWaka;
use App\Models\TahunAjaran;
use App\Models\WaliKelas;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Impor penugasan guru (wali kelas, Guru BK, Waka, guru piket) dari template Excel, untuk tahun ajaran aktif.
 * Hanya menambah atau mengganti wali kelas; penugasan yang tidak ada di berkas tidak dihapus. Dapat diulang.
 */
class ImporPenugasan extends ImporXlsxSederhana
{
    private ?TahunAjaran $ta = null;

    /** @var array<string, Guru|false|null> */
    private array $cacheGuru = [];

    /** @var array<string, list<Guru>>|null */
    private ?array $petaGuru = null;

    /** @var array<string, Kelas|null> */
    private array $cacheKelas = [];

    /** @var array<int, int> kelas_id => nomor baris wali kelas */
    private array $waliTerlihat = [];

    protected function jenis(): JenisImpor
    {
        return JenisImpor::Penugasan;
    }

    protected function kunciNama(): string
    {
        return 'guru';
    }

    protected function mulai(): void
    {
        $this->ta = TahunAjaran::aktif();
        if ($this->ta === null) {
            throw new RuntimeException('Belum ada tahun ajaran aktif. Aktifkan tahun ajaran lebih dahulu (Periode akademik → Tahun ajaran).');
        }
        $this->cacheGuru = $this->cacheKelas = $this->waliTerlihat = [];
        $this->petaGuru = null;
    }

    protected function prosesBaris(array $baris, int $nomor, bool $tulis): ?string
    {
        $namaGuru = NamaKolom::teks($baris['guru'] ?? null);
        $teksJenis = NamaKolom::teks($baris['jenis penugasan'] ?? null);

        $jenis = JenisPenugasan::cari($teksJenis);
        if ($jenis === null) {
            return $this->tolak($nomor, $namaGuru, $teksJenis === null
                ? 'Jenis Penugasan kosong.'
                : "Jenis Penugasan \"{$teksJenis}\" tidak dikenal. Pilihan: ".implode(', ', JenisPenugasan::pilihan()).'.');
        }

        if ($namaGuru === null) {
            return $this->tolak($nomor, null, 'Guru kosong.');
        }
        $guru = $this->cariGuru($namaGuru);
        if ($guru === false) {
            return $this->tolak($nomor, $namaGuru, "Nama guru \"{$namaGuru}\" cocok dengan lebih dari satu guru; tulis NIP atau NIK.");
        }
        if ($guru === null) {
            return $this->tolak($nomor, $namaGuru, "Guru \"{$namaGuru}\" tidak ditemukan (cocokkan dengan nama, NIP, NIK, atau kode aSc).");
        }

        return match ($jenis) {
            JenisPenugasan::WaliKelas => $this->waliKelas($baris, $nomor, $tulis, $guru),
            JenisPenugasan::GuruBk => $this->guruBk($baris, $nomor, $tulis, $guru),
            JenisPenugasan::Waka => $this->waka($baris, $nomor, $tulis, $guru),
            JenisPenugasan::GuruPiket => $this->guruPiket($baris, $nomor, $tulis, $guru),
        };
    }

    /** @param  array<string, mixed>  $baris */
    private function waliKelas(array $baris, int $nomor, bool $tulis, Guru $guru): ?string
    {
        $teks = NamaKolom::teks($baris['kelas'] ?? null);
        if ($teks === null) {
            return $this->tolak($nomor, $guru->nama, 'Kelas kosong (wali kelas wajib menyebut kelasnya).');
        }
        $kelas = $this->cariKelas($teks);
        if ($kelas === null) {
            return $this->tolak($nomor, $guru->nama, "Kelas \"{$teks}\" tidak ditemukan pada tahun ajaran aktif.");
        }
        if (isset($this->waliTerlihat[$kelas->id])) {
            return $this->tolak($nomor, $guru->nama, "Kelas {$kelas->nama} sudah punya wali di baris {$this->waliTerlihat[$kelas->id]}; satu kelas hanya satu wali.");
        }
        $this->waliTerlihat[$kelas->id] = $nomor;

        $ada = WaliKelas::query()->where('kelas_id', $kelas->id)->where('tahun_ajaran_id', $this->ta?->id)->first();
        if ($ada !== null && $ada->guru_id === $guru->id) {
            return 'tetap';
        }

        if ($tulis) {
            DB::transaction(function () use ($ada, $guru, $kelas) {
                $ada?->delete(); // peran wali lama dicabut bila tidak memegang kelas lain
                WaliKelas::query()->create(['guru_id' => $guru->id, 'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $this->ta?->id]);
            });
        }
        if ($ada !== null) {
            $lama = Guru::query()->whereKey($ada->guru_id)->value('nama') ?? '?';
            $this->catat($nomor, $guru->nama, 'peringatan', "Wali kelas {$kelas->nama} diganti dari {$lama} menjadi {$guru->nama}.");
        }

        return $ada === null ? 'baru' : 'berubah';
    }

    /** @param  array<string, mixed>  $baris */
    private function guruBk(array $baris, int $nomor, bool $tulis, Guru $guru): ?string
    {
        $teks = NamaKolom::teks($baris['kelas'] ?? null);
        if ($teks === null) {
            return $this->tolak($nomor, $guru->nama, 'Kelas kosong (isi satu atau beberapa kelas, dipisahkan titik koma).');
        }

        $daftar = [];
        foreach (self::pisah($teks) as $nama) {
            $kelas = $this->cariKelas($nama);
            if ($kelas === null) {
                return $this->tolak($nomor, $guru->nama, "Kelas \"{$nama}\" tidak ditemukan pada tahun ajaran aktif.");
            }
            $daftar[$kelas->id] = $kelas;
        }

        $baru = [];
        foreach ($daftar as $kelas) {
            if (! PenugasanBk::query()->where('guru_id', $guru->id)->where('kelas_id', $kelas->id)->where('tahun_ajaran_id', $this->ta?->id)->exists()) {
                $baru[] = $kelas;
            }
        }

        if ($tulis) {
            foreach ($baru as $kelas) {
                PenugasanBk::query()->create(['guru_id' => $guru->id, 'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $this->ta?->id]);
            }
        }

        return $baru === [] ? 'tetap' : 'baru';
    }

    /** @param  array<string, mixed>  $baris */
    private function waka(array $baris, int $nomor, bool $tulis, Guru $guru): ?string
    {
        $teks = NamaKolom::teks($baris['bidang waka'] ?? null);
        $semua = BidangWaka::query()->orderBy('nama')->pluck('nama', 'id')->all();
        if ($teks === null) {
            return $this->tolak($nomor, $guru->nama, 'Bidang Waka kosong. Pilihan: '.implode(', ', $semua).'.');
        }
        $bidangId = null;
        foreach ($semua as $id => $nama) {
            if (NamaKolom::normal($nama) === NamaKolom::normal($teks) || NamaKolom::normal('waka '.$nama) === NamaKolom::normal($teks)) {
                $bidangId = $id;
                break;
            }
        }
        if ($bidangId === null) {
            return $this->tolak($nomor, $guru->nama, "Bidang Waka \"{$teks}\" tidak dikenal. Pilihan: ".implode(', ', $semua).'.');
        }

        $ada = PenugasanWaka::query()->where('guru_id', $guru->id)->where('bidang_id', $bidangId)->where('tahun_ajaran_id', $this->ta?->id)->exists();
        if (! $ada && $tulis) {
            PenugasanWaka::query()->create(['guru_id' => $guru->id, 'bidang_id' => $bidangId, 'tahun_ajaran_id' => $this->ta?->id]);
        }

        return $ada ? 'tetap' : 'baru';
    }

    /** @param  array<string, mixed>  $baris */
    private function guruPiket(array $baris, int $nomor, bool $tulis, Guru $guru): ?string
    {
        $teks = NamaKolom::teks($baris['hari piket'] ?? null);
        if ($teks === null) {
            return $this->tolak($nomor, $guru->nama, 'Hari Piket kosong (isi satu atau beberapa hari, dipisahkan titik koma).');
        }

        $hariBaru = [];
        foreach (self::pisah($teks) as $nama) {
            $hari = Hari::dariTeks($nama);
            if ($hari === null) {
                return $this->tolak($nomor, $guru->nama, "Hari \"{$nama}\" tidak dikenali (Senin–Minggu).");
            }
            if (! JadwalPiket::query()->where('guru_id', $guru->id)->where('hari', $hari->value)->exists()) {
                $hariBaru[$hari->value] = $hari;
            }
        }

        if ($tulis) {
            foreach ($hariBaru as $hari) {
                JadwalPiket::query()->create(['guru_id' => $guru->id, 'hari' => $hari->value]);
            }
        }

        return $hariBaru === [] ? 'tetap' : 'baru';
    }

    /** @return list<string> */
    private static function pisah(string $teks): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[;,\n]+/u', $teks) ?: [])));
    }

    private function cariKelas(string $nama): ?Kelas
    {
        $kunci = mb_strtolower(trim($nama));

        return $this->cacheKelas[$kunci] ??= $this->cariKelasPersis($kunci)
            ?? (preg_match('/^(10|11|12)\s*(.+)$/u', $kunci, $m) === 1 ? $this->cariKelasPersis(mb_strtolower(ImporAscXml::ROMAWI[$m[1]]).' '.$m[2]) : null);
    }

    private function cariKelasPersis(string $kunci): ?Kelas
    {
        return Kelas::query()->where('tahun_ajaran_id', $this->ta?->id)
            ->where(fn ($q) => $q->whereRaw('lower(nama) = ?', [$kunci])->orWhereRaw('lower(kode_asc) = ?', [$kunci]))
            ->first();
    }

    /** @return Guru|false|null null = tidak ada, false = lebih dari satu */
    private function cariGuru(string $nama): Guru|false|null
    {
        $kunci = mb_strtolower(trim($nama));
        if (array_key_exists($kunci, $this->cacheGuru)) {
            return $this->cacheGuru[$kunci];
        }

        $menurutNama = Guru::query()->whereRaw('lower(nama) = ?', [$kunci])->get();
        if ($menurutNama->count() > 1) {
            return $this->cacheGuru[$kunci] = false;
        }
        $guru = $menurutNama->first() ?? Guru::query()
            ->where(fn ($q) => $q->where('nip', trim($nama))->orWhere('nik', trim($nama))->orWhereRaw('lower(kode_asc) = ?', [$kunci]))
            ->first();

        return $this->cacheGuru[$kunci] = $guru ?? $this->cariTanpaGelar($nama);
    }

    private function cariTanpaGelar(string $nama): Guru|false|null
    {
        $kunci = ImporAscXml::tanpaGelar($nama);
        if ($kunci === '') {
            return null;
        }
        $this->petaGuru ??= Guru::query()->get()->groupBy(fn (Guru $g) => ImporAscXml::tanpaGelar($g->nama))->map(fn ($k) => $k->all())->all();
        if (! isset($this->petaGuru[$kunci])) {
            return null;
        }

        return count($this->petaGuru[$kunci]) === 1 ? $this->petaGuru[$kunci][0] : false;
    }

    private function tolak(int $nomor, ?string $nama, string $pesan): null
    {
        $this->catat($nomor, $nama, 'error', $pesan);

        return null;
    }
}
