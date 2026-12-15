<?php

namespace App\Imports\JamPelajaran;

use App\Enums\Hari;
use App\Enums\JenisImpor;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\ImporXlsxSederhana;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use Throwable;

/**
 * Impor jam pelajaran dari template Excel. Jam dapat berbeda per kelompok hari (kolom Hari).
 *
 * Pencocokan dengan data yang ada: nomor jam ke- yang sama dan rentang hari yang beririsan. Dengan begitu jam lama yang
 * berlaku setiap hari dipecah mengikuti berkas (Senin-Kamis diperbarui di tempat, Jumat dibuat baru), dan jadwal yang
 * sudah memakai jam itu dipindahkan ke jam yang berlaku pada harinya setelah diterapkan.
 *
 * Tumpang tindih diperiksa terhadap keadaan akhir (jam di basis data yang tidak disentuh berkas + jam hasil berkas).
 */
class ImporJamPelajaran extends ImporXlsxSederhana
{
    /** @var array<int, array{id: ?int, data: array<string, mixed>}> nomor baris => rencana */
    private array $rencana = [];

    /** @var array<int, string> nomor baris => pesan galat */
    private array $galat = [];

    protected function jenis(): JenisImpor
    {
        return JenisImpor::JamPelajaran;
    }

    protected function kunciNama(): string
    {
        return 'jam ke';
    }

    protected function mulai(): void
    {
        $this->rencana = [];
        $this->galat = [];
    }

    /** Susun rencana seluruh berkas sekali: pencocokan baris dengan data lama dan pemeriksaan tumpang tindih. */
    protected function prabaca(string $path): void
    {
        /** @var list<array{id: ?int, urutan: int, hm: int, hs: int, mulai: string, selesai: string, nomor: ?int}> $maya */
        $maya = [];
        foreach (JamPelajaran::query()->get() as $j) {
            $maya[] = ['id' => $j->id, 'urutan' => (int) $j->urutan, 'hm' => (int) $j->hari_mulai, 'hs' => (int) $j->hari_selesai, 'mulai' => $j->mulai(), 'selesai' => $j->selesai(), 'nomor' => null];
        }

        foreach ($this->pembaca->baris($path, $this->jenis()) as $nomor => $baris) {
            $data = $this->urai($baris);
            if (is_string($data)) {
                $this->galat[$nomor] = $data;

                continue;
            }

            $kembar = false;
            foreach ($maya as $m) {
                if ($m['nomor'] !== null && $m['urutan'] === $data['urutan'] && $m['hm'] <= $data['hs'] && $m['hs'] >= $data['hm']) {
                    $this->galat[$nomor] = "Jam ke-{$data['urutan']} pada ".JamPelajaran::teksHari($data['hm'], $data['hs']).' bertabrakan dengan baris lain di berkas ('.JamPelajaran::teksHari($m['hm'], $m['hs']).').';
                    $kembar = true;
                    break;
                }
            }
            if ($kembar) {
                continue;
            }

            $cocok = null;
            foreach ($maya as $i => $m) {
                if ($m['nomor'] === null && $m['urutan'] === $data['urutan'] && $m['hm'] <= $data['hs'] && $m['hs'] >= $data['hm']) {
                    $cocok = $i;
                    break;
                }
            }

            $entri = ['id' => $cocok !== null ? $maya[$cocok]['id'] : null, 'urutan' => $data['urutan'], 'hm' => $data['hm'], 'hs' => $data['hs'], 'mulai' => $data['mulai'], 'selesai' => $data['selesai'], 'nomor' => $nomor];
            if ($cocok !== null) {
                $maya[$cocok] = $entri;
            } else {
                $maya[] = $entri;
            }
            $this->rencana[$nomor] = ['id' => $entri['id'], 'data' => $data];
        }

        $jumlah = count($maya);
        for ($a = 0; $a < $jumlah; $a++) {
            for ($b = $a + 1; $b < $jumlah; $b++) {
                $x = $maya[$a];
                $y = $maya[$b];
                if ($x['nomor'] === null && $y['nomor'] === null) {
                    continue;
                }
                if (! ($x['hm'] <= $y['hs'] && $x['hs'] >= $y['hm'])) {
                    continue;
                }
                $waktuBentrok = $x['mulai'] < $y['selesai'] && $x['selesai'] > $y['mulai'];
                if (! $waktuBentrok && $x['urutan'] !== $y['urutan']) {
                    continue;
                }
                $pesan = fn (array $lain) => $waktuBentrok
                    ? "Tumpang tindih dengan jam ke-{$lain['urutan']} ({$lain['mulai']}–{$lain['selesai']}, ".JamPelajaran::teksHari($lain['hm'], $lain['hs']).').'
                    : "Nomor jam ke-{$lain['urutan']} sudah dipakai pada hari yang sama (".JamPelajaran::teksHari($lain['hm'], $lain['hs']).').';
                if ($x['nomor'] !== null) {
                    $this->galat[$x['nomor']] ??= $pesan($y);
                }
                if ($y['nomor'] !== null) {
                    $this->galat[$y['nomor']] ??= $pesan($x);
                }
            }
        }
    }

    protected function prosesBaris(array $baris, int $nomor, bool $tulis): ?string
    {
        $nama = NamaKolom::teks($baris['jam ke'] ?? null);

        if (isset($this->galat[$nomor])) {
            $this->catat($nomor, $nama, 'error', $this->galat[$nomor]);

            return null;
        }

        $rencana = $this->rencana[$nomor];
        $data = $rencana['data'];

        $jam = $rencana['id'] !== null ? (JamPelajaran::query()->find($rencana['id']) ?? new JamPelajaran) : new JamPelajaran;
        $baru = ! $jam->exists;
        $jam->fill([
            'urutan' => $data['urutan'], 'jenis' => $data['jenis'], 'hari_mulai' => $data['hm'], 'hari_selesai' => $data['hs'],
            'jam_mulai' => $data['mulai'], 'jam_selesai' => $data['selesai'], 'label' => $data['label'],
        ]);
        $berubah = $baru || $jam->isDirty();

        if ($tulis && $berubah) {
            $jam->save();
        }

        return $baru ? 'baru' : ($berubah ? 'berubah' : 'tetap');
    }

    /** Jadwal yang jam-nya tidak berlaku pada harinya dipindahkan ke jam bernomor sama yang berlaku pada hari itu. */
    protected function selesai(bool $tulis): void
    {
        if (! $tulis) {
            return;
        }

        $dipindah = 0;
        $tanpaJam = 0;
        foreach (JadwalPelajaran::query()->with('jamPelajaran')->get() as $jadwal) {
            $jam = $jadwal->jamPelajaran;
            if ($jam === null || $jam->berlakuPada((int) $jadwal->hari)) {
                continue;
            }
            $tujuan = JamPelajaran::query()->untukHari((int) $jadwal->hari)->where('urutan', $jam->urutan)->where('jenis', JamPelajaran::PELAJARAN)->first();
            if ($tujuan === null) {
                $tanpaJam++;

                continue;
            }
            try {
                $jadwal->update(['jam_pelajaran_id' => $tujuan->id]);
                $dipindah++;
            } catch (Throwable) {
                $tanpaJam++;
            }
        }

        $this->ringkasan['jadwal_disesuaikan'] = $dipindah;
        if ($tanpaJam > 0) {
            $this->catat(0, null, 'peringatan', "{$tanpaJam} jadwal pelajaran memakai jam yang tidak berlaku pada harinya dan belum ada jam penggantinya; periksa di menu Jadwal pelajaran.");
        }
    }

    /**
     * @param  array<string, mixed>  $baris
     * @return array{urutan: int, hm: int, hs: int, jenis: string, mulai: string, selesai: string, label: ?string}|string pesan galat bila tidak valid
     */
    private function urai(array $baris): array|string
    {
        $teksUrutan = NamaKolom::teks($baris['jam ke'] ?? null);
        if ($teksUrutan === null || preg_match('/^\d{1,2}$/', $teksUrutan) !== 1 || (int) $teksUrutan > 20) {
            return $teksUrutan === null ? 'Jam ke- kosong.' : "Jam ke- \"{$teksUrutan}\" harus angka bulat 0-20.";
        }

        $jenis = JamPelajaran::PELAJARAN;
        $teksJenis = NamaKolom::teks($baris['jenis'] ?? null);
        if ($teksJenis !== null) {
            $jenis = match (mb_strtolower($teksJenis)) {
                'pelajaran' => JamPelajaran::PELAJARAN,
                'istirahat' => JamPelajaran::ISTIRAHAT,
                'kegiatan' => JamPelajaran::KEGIATAN,
                default => null,
            };
            if ($jenis === null) {
                return "Jenis \"{$teksJenis}\" tidak dikenal. Pilihan: Pelajaran, Istirahat, Kegiatan.";
            }
        }

        $rentang = $this->rentangHari(NamaKolom::teks($baris['hari'] ?? null));
        if ($rentang === null) {
            return 'Hari "'.NamaKolom::teks($baris['hari'] ?? null).'" tidak dikenal. Contoh: Setiap hari, Senin-Kamis, Jumat.';
        }

        $mulai = NamaKolom::waktu($baris['jam mulai'] ?? null);
        $selesai = NamaKolom::waktu($baris['jam selesai'] ?? null);
        if ($mulai === null || $selesai === null) {
            return 'Jam mulai dan jam selesai wajib diisi dengan format HH:MM (mis. 07:00).';
        }
        if ($selesai <= $mulai) {
            return 'Jam selesai harus setelah jam mulai.';
        }

        $label = NamaKolom::teks($baris['keterangan'] ?? null);
        if ($label !== null && mb_strlen($label) > 255) {
            return 'Keterangan terlalu panjang (maksimal 255 karakter).';
        }

        return ['urutan' => (int) $teksUrutan, 'hm' => $rentang[0], 'hs' => $rentang[1], 'jenis' => $jenis, 'mulai' => $mulai, 'selesai' => $selesai, 'label' => $label];
    }

    /** @return array{0: int, 1: int}|null kosong/"Setiap hari" = Senin-Minggu */
    private function rentangHari(?string $teks): ?array
    {
        if ($teks === null || in_array(NamaKolom::normal($teks), ['setiap hari', 'tiap hari', 'semua', 'semua hari', 'setiap'], true)) {
            return [1, 7];
        }

        $bagian = preg_split('/\s*(?:-|–|—|s\/d|sd|sampai)\s*/iu', trim($teks)) ?: [];
        $bagian = array_values(array_filter($bagian, fn ($b) => $b !== ''));
        if (count($bagian) < 1 || count($bagian) > 2) {
            return null;
        }

        $a = Hari::dariTeks($bagian[0]);
        $b = Hari::dariTeks($bagian[1] ?? $bagian[0]);
        if ($a === null || $b === null || $a->value > $b->value) {
            return null;
        }

        return [$a->value, $b->value];
    }
}
