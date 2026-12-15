<?php

namespace App\Imports\Dapodik;

use App\Actions\Akun\BuatAkunAction;
use App\Enums\Agama;
use App\Enums\Hubungan;
use App\Enums\JenisImpor;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Imports\ProsesImpor;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\Kelas;
use App\Models\OrangTua;
use App\Models\PasswordAwal;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Pratinjau dan penerapan impor Dapodik (FR-06).
 *
 * Upsert: siswa berdasarkan NISN, guru berdasarkan NIK. Mengimpor ulang file yang sama
 * tidak mengubah jumlah data. Hanya kolom pada Lampiran A PRD yang dibaca.
 */
class ImporDapodik implements ProsesImpor
{
    public const MAKS_MASALAH = 1000;

    /** @var array<string, mixed> */
    private array $ringkasan = [];

    /** @var list<array{baris: int, nama: ?string, tingkat: string, pesan: string}> */
    private array $masalah = [];

    /** @var array<string, bool> */
    private array $kunciTerlihat = [];

    /** @var array<string, bool> */
    private array $nisTerlihat = [];

    /** @var array<string, Kelas|null> */
    private array $cacheKelas = [];

    private ?TahunAjaran $tahunAjaran = null;

    public function __construct(
        private PembacaDapodik $pembaca,
        private BuatAkunAction $buatAkun,
    ) {}

    /**
     * @return array{ringkasan: array<string, mixed>, masalah: list<array<string, mixed>>}
     */
    public function jalankan(Impor $impor, bool $terapkan): array
    {
        $jenis = JenisImpor::from($impor->jenis);
        $path = Storage::disk('local')->path((string) $impor->path);

        $this->ringkasan = [
            'total' => 0, 'baru' => 0, 'berubah' => 0, 'tetap' => 0,
            'bermasalah' => 0, 'peringatan' => 0, 'tanpa_nis' => 0,
            'akun_dibuat' => 0, 'kelas_baru' => [], 'saran_role' => [],
        ];
        $this->masalah = [];
        $this->kunciTerlihat = [];
        $this->nisTerlihat = [];
        $this->cacheKelas = [];

        if ($jenis === JenisImpor::Siswa) {
            $this->tahunAjaran = TahunAjaran::aktif();
            if (! $this->tahunAjaran) {
                throw new RuntimeException('Belum ada tahun ajaran aktif. Aktifkan tahun ajaran terlebih dahulu.');
            }
        }

        foreach ($this->pembaca->baris($path, $jenis) as $nomor => $baris) {
            $this->ringkasan['total']++;

            try {
                $status = $jenis === JenisImpor::Guru
                    ? $this->prosesGuru($baris, $nomor, $terapkan)
                    : $this->prosesSiswa($baris, $nomor, $terapkan);
            } catch (Throwable $e) {
                $status = null;
                $this->catat($nomor, NamaKolom::teks($baris['nama'] ?? null), 'error', 'Gagal diproses: '.$e->getMessage());
            }

            if ($status === null) {
                $this->ringkasan['bermasalah']++;
            } else {
                $this->ringkasan[$status]++;
            }
        }

        $this->ringkasan['kelas_baru'] = array_values(array_unique($this->ringkasan['kelas_baru']));
        $this->ringkasan['peringatan'] = count(array_filter($this->masalah, fn ($m) => $m['tingkat'] === 'peringatan'));

        return ['ringkasan' => $this->ringkasan, 'masalah' => $this->masalah];
    }

    /** @param  array<string, mixed>  $baris */
    private function prosesGuru(array $baris, int $nomor, bool $tulis): ?string
    {
        $ambil = fn (string $k) => NamaKolom::teks($baris[$k] ?? null);
        $nama = $ambil('nama');
        $nik = $ambil('nik');

        if ($nama === null || $nik === null) {
            $this->catat($nomor, $nama, 'error', $nama === null ? 'Nama kosong.' : 'NIK kosong.');

            return null;
        }
        if (isset($this->kunciTerlihat[$nik])) {
            $this->catat($nomor, $nama, 'error', "NIK {$nik} muncul lebih dari sekali di file.");

            return null;
        }
        $this->kunciTerlihat[$nik] = true;

        $email = $ambil('email') ? mb_strtolower((string) $ambil('email')) : null;
        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->catat($nomor, $nama, 'peringatan', "Email tidak valid ({$email}); diabaikan.");
            $email = null;
        }

        $tanggalLahir = NamaKolom::tanggal($baris['tanggal lahir'] ?? null);
        if (($baris['tanggal lahir'] ?? null) !== null && NamaKolom::teks($baris['tanggal lahir']) !== null && $tanggalLahir === null) {
            $this->catat($nomor, $nama, 'peringatan', 'Tanggal lahir tidak dapat dibaca; diabaikan.');
        }

        // TMT hanya ada di template (bukan ekspor Dapodik): bila kolomnya tidak ada, nilai lama tidak disentuh.
        $adaKolomTmt = array_key_exists('tmt di sekolah ini', $baris);
        $tmt = $adaKolomTmt ? NamaKolom::tanggal($baris['tmt di sekolah ini']) : null;
        if ($adaKolomTmt && $ambil('tmt di sekolah ini') !== null && $tmt === null) {
            $this->catat($nomor, $nama, 'peringatan', 'TMT di sekolah ini tidak dapat dibaca (tulis dd-mm-yyyy); diabaikan.');
        }

        $tugas = $ambil('tugas tambahan');
        $atribut = [
            'nama' => $nama,
            'nip' => $ambil('nip'),
            'nuptk' => $ambil('nuptk'),
            'jk' => NamaKolom::jenisKelamin($baris['jk'] ?? null),
            'tempat_lahir' => $ambil('tempat lahir'),
            'tanggal_lahir' => $tanggalLahir,
            'status_kepegawaian' => NamaKolom::samakanDenganDaftar($ambil('status kepegawaian'), Guru::STATUS_KEPEGAWAIAN),
            'jenis_ptk' => NamaKolom::samakanDenganDaftar($ambil('jenis ptk'), Guru::JENIS_PTK),
            'tugas_tambahan' => $tugas,
            'alamat' => $this->gabungAlamat($baris, [
                'alamat jalan' => '', 'rt' => 'RT ', 'rw' => 'RW ', 'desa kelurahan' => '', 'kecamatan' => 'Kec. ',
            ]),
            'hp' => $ambil('hp'),
            'email' => $email,
        ] + ($adaKolomTmt ? ['tmt_sekolah' => $tmt] : [])
            + (array_key_exists('agama', $baris) ? ['agama' => Agama::cari($ambil('agama'))?->value] : []);

        $guru = Guru::withTrashed()->where('nik', $nik)->first() ?? new Guru(['nik' => $nik]);
        $baru = ! $guru->exists;
        $guru->fill($atribut);
        $berubah = $baru || $guru->isDirty() || $guru->trashed();

        if ($saran = SaranRole::dari($tugas)) {
            $this->ringkasan['saran_role'][] = ['nama' => $nama, 'nik' => $nik, 'tugas' => $tugas, 'saran' => $saran];
        }

        if ($tulis) {
            DB::transaction(function () use ($guru, $nomor, $nama) {
                if ($guru->trashed()) {
                    $guru->restore();
                }
                $guru->save();
                if ($guru->user_id === null) {
                    $this->buatAkunGuru($guru, $nomor, $nama);
                }
            });
        }

        return $baru ? 'baru' : ($berubah ? 'berubah' : 'tetap');
    }

    private function buatAkunGuru(Guru $guru, int $nomor, string $nama): void
    {
        // GTT/guru honor sering tanpa NIP: pakai NUPTK, lalu email, lalu NIK (selalu ada dan unik).
        $username = $guru->nip ?: $guru->nuptk ?: $guru->email ?: $guru->nik;
        if (User::query()->where('username', $username)->exists()) {
            $this->catat($nomor, $nama, 'peringatan', "Username {$username} sudah dipakai akun lain: akun belum dibuat.");

            return;
        }

        $emailUser = $guru->email && ! User::query()->whereRaw('lower(email) = ?', [$guru->email])->exists()
            ? $guru->email : null;

        $hasil = $this->buatAkun->jalankan($guru->nama, $username, TipeAkun::Guru, [Peran::Guru], $emailUser);
        $guru->forceFill(['user_id' => $hasil['user']->id])->save();
        $this->simpanPasswordAwal($hasil['user'], $hasil['passwordAwal'], 'Guru');
        $this->ringkasan['akun_dibuat']++;
    }

    /** @param  array<string, mixed>  $baris */
    private function prosesSiswa(array $baris, int $nomor, bool $tulis): ?string
    {
        $ambil = fn (string $k) => NamaKolom::teks($baris[$k] ?? null);
        $nama = $ambil('nama');
        $nisn = NamaKolom::angkaTeks($baris['nisn'] ?? null, 10);

        if ($nama === null) {
            $this->catat($nomor, null, 'error', 'Nama kosong.');

            return null;
        }
        if ($nisn === null || ! preg_match('/^\d{10}$/', $nisn)) {
            $this->catat($nomor, $nama, 'error', 'NISN harus 10 digit angka'.($nisn ? " (ditemukan: {$nisn})." : '.'));

            return null;
        }
        if (isset($this->kunciTerlihat[$nisn])) {
            $this->catat($nomor, $nama, 'error', "NISN {$nisn} muncul lebih dari sekali di file.");

            return null;
        }
        $this->kunciTerlihat[$nisn] = true;

        $nis = $ambil('nipd');
        if ($nis === null) {
            $this->ringkasan['tanpa_nis']++;
            $this->catat($nomor, $nama, 'peringatan', 'Siswa tanpa NIS: akun orang tua belum dibuat sampai NIS diisi.');
        } elseif (isset($this->nisTerlihat[$nis])) {
            $this->catat($nomor, $nama, 'peringatan', "NIS {$nis} dipakai siswa lain di file ini: akun orang tua tidak dibuat untuk baris ini.");
            $nis = null;
        } else {
            $this->nisTerlihat[$nis] = true;
        }

        $tanggalLahir = NamaKolom::tanggal($baris['tanggal lahir'] ?? null);
        if (NamaKolom::teks($baris['tanggal lahir'] ?? null) !== null && $tanggalLahir === null) {
            $this->catat($nomor, $nama, 'peringatan', 'Tanggal lahir tidak dapat dibaca; diabaikan.');
        }

        $namaRombel = $ambil('rombel saat ini');
        if ($namaRombel === null) {
            $this->catat($nomor, $nama, 'peringatan', 'Tanpa rombel: siswa belum ditempatkan di kelas.');
        }

        $atribut = [
            'nama' => $nama,
            'nis' => $nis ?? $ambil('nipd'),
            'nik' => $ambil('nik'),
            'jk' => NamaKolom::jenisKelamin($baris['jk'] ?? null),
            'tempat_lahir' => $ambil('tempat lahir'),
            'tanggal_lahir' => $tanggalLahir,
            'agama' => $ambil('agama'),
            'alamat' => $this->gabungAlamat($baris, [
                'alamat' => '', 'rt' => 'RT ', 'rw' => 'RW ', 'dusun' => '', 'kelurahan' => '', 'kecamatan' => 'Kec. ',
            ]),
            'hp' => $ambil('hp'),
            'sekolah_asal' => $ambil('sekolah asal'),
        ];

        $siswa = Siswa::withTrashed()->where('nisn', $nisn)->first() ?? new Siswa(['nisn' => $nisn, 'aktif' => true]);
        $baru = ! $siswa->exists;
        $siswa->fill($atribut);
        $berubah = $baru || $siswa->isDirty() || $siswa->trashed();

        $ortu = $this->bacaOrangTua($baris);
        $berubah = $this->bandingkanOrangTua($siswa, $ortu) || $berubah;
        $berubah = $this->bandingkanRombel($siswa, $namaRombel) || $berubah;

        if ($tulis) {
            DB::transaction(function () use ($siswa, $ortu, $namaRombel, $nis, $nomor, $nama) {
                if ($siswa->trashed()) {
                    $siswa->restore();
                }
                $siswa->save();
                $this->tulisOrangTua($siswa, $ortu);
                $kelas = $this->tulisRombel($siswa, $namaRombel);
                $this->buatAkunSiswaDanOrangTua($siswa, $nis, $kelas?->nama, $nomor, $nama);
            });
        }

        return $baru ? 'baru' : ($berubah ? 'berubah' : 'tetap');
    }

    /**
     * Orang tua dibuat dari data ibu, lalu ayah, lalu wali bila ada.
     *
     * @param  array<string, mixed>  $baris
     * @return array<string, array{nama: string, pekerjaan: ?string}>
     */
    private function bacaOrangTua(array $baris): array
    {
        $hasil = [];
        foreach ([Hubungan::Ibu, Hubungan::Ayah, Hubungan::Wali] as $hubungan) {
            $nama = NamaKolom::teks($baris["data {$hubungan->value} nama"] ?? null);
            if ($nama !== null) {
                $hasil[$hubungan->value] = [
                    'nama' => $nama,
                    'pekerjaan' => NamaKolom::teks($baris["data {$hubungan->value} pekerjaan"] ?? null),
                ];
            }
        }

        return $hasil;
    }

    /** @param  array<string, array{nama: string, pekerjaan: ?string}>  $ortu */
    private function bandingkanOrangTua(Siswa $siswa, array $ortu): bool
    {
        if (! $siswa->exists) {
            return $ortu !== [];
        }

        foreach ($ortu as $hubungan => $data) {
            $ada = OrangTua::query()->where('siswa_id', $siswa->id)->where('hubungan', $hubungan)->first();
            if (! $ada || $ada->nama !== $data['nama'] || $ada->pekerjaan !== $data['pekerjaan']) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<string, array{nama: string, pekerjaan: ?string}>  $ortu */
    private function tulisOrangTua(Siswa $siswa, array $ortu): void
    {
        foreach ($ortu as $hubungan => $data) {
            OrangTua::query()->updateOrCreate(
                ['siswa_id' => $siswa->id, 'hubungan' => $hubungan],
                ['nama' => $data['nama'], 'pekerjaan' => $data['pekerjaan']],
            );
        }
    }

    private function bandingkanRombel(Siswa $siswa, ?string $namaRombel): bool
    {
        if ($namaRombel === null) {
            return false;
        }

        $kelas = $this->cariKelas($namaRombel);
        if (! $kelas) {
            $this->ringkasan['kelas_baru'][] = $namaRombel;
        }

        if (! $siswa->exists) {
            return true;
        }

        $aktif = Rombel::query()->where('siswa_id', $siswa->id)->whereNull('tanggal_selesai')->latest('tanggal_mulai')->first();

        return ! $aktif || ! $kelas || $aktif->kelas_id !== $kelas->id;
    }

    private function tulisRombel(Siswa $siswa, ?string $namaRombel): ?Kelas
    {
        if ($namaRombel === null) {
            return null;
        }

        $kelas = $this->cariKelas($namaRombel) ?? $this->buatKelas($namaRombel);

        $aktif = Rombel::query()->where('siswa_id', $siswa->id)->whereNull('tanggal_selesai')->latest('tanggal_mulai')->first();
        if ($aktif && $aktif->kelas_id === $kelas->id) {
            return $kelas;
        }

        if ($aktif) {
            $aktif->update(['tanggal_selesai' => now()->toDateString()]); // riwayat penempatan tersimpan
        }
        Rombel::query()->create(['kelas_id' => $kelas->id, 'siswa_id' => $siswa->id, 'tanggal_mulai' => now()->toDateString()]);

        return $kelas;
    }

    private function cariKelas(string $nama): ?Kelas
    {
        $kunci = mb_strtolower($nama);
        if (! array_key_exists($kunci, $this->cacheKelas)) {
            $this->cacheKelas[$kunci] = Kelas::query()
                ->where('tahun_ajaran_id', $this->tahunAjaran?->id)
                ->whereRaw('lower(nama) = ?', [$kunci])
                ->first();
        }

        return $this->cacheKelas[$kunci];
    }

    private function buatKelas(string $nama): Kelas
    {
        $tingkat = Kelas::tingkatDariNama($nama);
        if ($tingkat === null) {
            throw new RuntimeException("Tingkat kelas tidak dikenali dari rombel \"{$nama}\" (harus diawali X, XI, atau XII).");
        }

        $kelas = Kelas::query()->create([
            'tahun_ajaran_id' => $this->tahunAjaran?->id,
            'tingkat' => $tingkat,
            'nama' => $nama,
        ]);

        return $this->cacheKelas[mb_strtolower($nama)] = $kelas;
    }

    private function buatAkunSiswaDanOrangTua(Siswa $siswa, ?string $nis, ?string $kelompok, int $nomor, string $nama): void
    {
        if ($siswa->user_id === null && ! User::query()->where('username', $siswa->nisn)->exists()) {
            $hasil = $this->buatAkun->jalankan($siswa->nama, $siswa->nisn, TipeAkun::Siswa, [Peran::Siswa]);
            $siswa->forceFill(['user_id' => $hasil['user']->id])->save();
            $this->simpanPasswordAwal($hasil['user'], $hasil['passwordAwal'], $kelompok ?? 'Siswa');
            $this->ringkasan['akun_dibuat']++;
        }

        $nis ??= $siswa->nis;
        $punyaOrtu = $siswa->orangTua()->exists();
        if ($nis === null || ! $punyaOrtu) {
            return;
        }

        $akunOrtu = $siswa->orangTua()->whereNotNull('user_id')->value('user_id');
        if ($akunOrtu !== null) {
            $siswa->orangTua()->whereNull('user_id')->update(['user_id' => $akunOrtu]);

            return;
        }

        if (User::query()->where('username', $nis)->exists()) {
            $this->catat($nomor, $nama, 'peringatan', "Username NIS {$nis} sudah dipakai akun lain: akun orang tua belum dibuat.");

            return;
        }

        $hasil = $this->buatAkun->jalankan('Orang Tua '.$siswa->nama, $nis, TipeAkun::OrangTua, [Peran::OrangTua]);
        $siswa->orangTua()->update(['user_id' => $hasil['user']->id]);
        $this->simpanPasswordAwal($hasil['user'], $hasil['passwordAwal'], $kelompok ?? 'Orang Tua');
        $this->ringkasan['akun_dibuat']++;
    }

    private function simpanPasswordAwal(User $user, string $password, string $kelompok): void
    {
        PasswordAwal::query()->updateOrCreate(['user_id' => $user->id], ['password' => $password, 'kelompok' => $kelompok]);
    }

    /**
     * @param  array<string, mixed>  $baris
     * @param  array<string, string>  $kolom  nama header => awalan
     */
    private function gabungAlamat(array $baris, array $kolom): ?string
    {
        $bagian = [];
        foreach ($kolom as $kunci => $awalan) {
            $nilai = NamaKolom::teks($baris[$kunci] ?? null);
            if ($nilai !== null) {
                $bagian[] = $awalan.$nilai;
            }
        }

        return $bagian === [] ? null : implode(', ', $bagian);
    }

    private function catat(int $nomor, ?string $nama, string $tingkat, string $pesan): void
    {
        if (count($this->masalah) < self::MAKS_MASALAH) {
            $this->masalah[] = ['baris' => $nomor, 'nama' => $nama, 'tingkat' => $tingkat, 'pesan' => $pesan];
        }
    }
}
