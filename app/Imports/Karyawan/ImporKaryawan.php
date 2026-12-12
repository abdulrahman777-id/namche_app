<?php

namespace App\Imports\Karyawan;

use App\Actions\Akun\BuatAkunAction;
use App\Enums\JenisImpor;
use App\Enums\TipeAkun;
use App\Imports\Dapodik\NamaKolom;
use App\Imports\Dapodik\PembacaDapodik;
use App\Imports\ImporXlsxSederhana;
use App\Models\Guru;
use App\Models\Karyawan;
use App\Models\PasswordAwal;
use App\Models\User;
use App\Services\Fonnte\NomorWa;
use Illuminate\Support\Facades\DB;

/**
 * Impor karyawan (PTT, tata usaha, penjaga, dll.) dari template Excel. Upsert berdasarkan NIK, jadi mengimpor
 * ulang berkas yang sama tidak mengubah data. Kolom "Buat Akun = Ya" membuat akun staf tanpa peran jabatan
 * (peran Admin/TU dan sejenisnya hanya dapat diberikan Super Admin, yang juga mewajibkan email dan 2FA).
 */
class ImporKaryawan extends ImporXlsxSederhana
{
    /** @var array<string, true> */
    private array $nikTerlihat = [];

    public function __construct(PembacaDapodik $pembaca, private BuatAkunAction $buatAkun)
    {
        parent::__construct($pembaca);
    }

    protected function jenis(): JenisImpor
    {
        return JenisImpor::Karyawan;
    }

    protected function kunciNama(): string
    {
        return 'nama';
    }

    protected function mulai(): void
    {
        $this->nikTerlihat = [];
    }

    protected function prosesBaris(array $baris, int $nomor, bool $tulis): ?string
    {
        $ambil = fn (string $k) => NamaKolom::teks($baris[$k] ?? null);
        $nama = $ambil('nama');
        $nik = NamaKolom::teks($baris['nik'] ?? null);

        if ($nama === null || $nik === null) {
            $this->catat($nomor, $nama, 'error', $nama === null ? 'Nama kosong.' : 'NIK kosong.');

            return null;
        }
        if (preg_match('/^\d{16}$/', $nik) !== 1) {
            $this->catat($nomor, $nama, 'error', "NIK {$nik} harus 16 digit angka. Pastikan sel NIK berformat teks agar Excel tidak memotong digitnya.");

            return null;
        }
        if (isset($this->nikTerlihat[$nik])) {
            $this->catat($nomor, $nama, 'error', "NIK {$nik} muncul lebih dari sekali di berkas.");

            return null;
        }
        $this->nikTerlihat[$nik] = true;

        if (Guru::withTrashed()->where('nik', $nik)->exists()) {
            $this->catat($nomor, $nama, 'error', "NIK {$nik} sudah terdaftar sebagai guru. Orang yang sama tidak dicatat dua kali.");

            return null;
        }

        $email = $ambil('email') ? mb_strtolower((string) $ambil('email')) : null;
        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->catat($nomor, $nama, 'peringatan', "Email tidak valid ({$email}); diabaikan.");
            $email = null;
        }

        $kontak = $ambil('no whatsapp hp');
        if ($kontak !== null && NomorWa::normalisasi($kontak) === null) {
            $this->catat($nomor, $nama, 'peringatan', "Nomor {$kontak} tidak tampak seperti nomor ponsel; tetap disimpan apa adanya.");
        }

        $jabatan = $this->cocokkan($ambil('jabatan'), Karyawan::JABATAN);
        if ($jabatan !== null && ! in_array($jabatan, Karyawan::JABATAN, true)) {
            $this->catat($nomor, $nama, 'peringatan', "Jabatan \"{$jabatan}\" tidak ada di daftar; tetap disimpan apa adanya.");
        }
        $status = $this->cocokkan($ambil('status kepegawaian'), Karyawan::STATUS_KEPEGAWAIAN);
        if ($status !== null && ! in_array($status, Karyawan::STATUS_KEPEGAWAIAN, true)) {
            $this->catat($nomor, $nama, 'peringatan', "Status kepegawaian \"{$status}\" tidak ada di daftar; tetap disimpan apa adanya.");
        }

        $karyawan = Karyawan::withTrashed()->where('nik', $nik)->first() ?? new Karyawan(['nik' => $nik]);
        $baru = ! $karyawan->exists;
        $karyawan->fill([
            'nama' => $nama,
            'jk' => NamaKolom::jenisKelamin($baris['jk'] ?? null),
            'jabatan' => $jabatan,
            'status_kepegawaian' => $status,
            'kontak' => $kontak,
            'email' => $email,
        ]);
        $berubah = $baru || $karyawan->isDirty() || $karyawan->trashed();

        $perluAkun = $this->ya($ambil('buat akun')) && $karyawan->user_id === null;

        if ($tulis) {
            DB::transaction(function () use ($karyawan, $perluAkun, $nomor, $nama) {
                if ($karyawan->trashed()) {
                    $karyawan->restore();
                }
                $karyawan->save();
                if ($perluAkun) {
                    $this->buatAkunStaf($karyawan, $nomor, $nama);
                }
            });
        }

        return $baru ? 'baru' : ($berubah ? 'berubah' : 'tetap');
    }

    private function buatAkunStaf(Karyawan $karyawan, int $nomor, string $nama): void
    {
        $username = (string) $karyawan->nik;
        if (User::query()->where('username', $username)->exists()) {
            $this->catat($nomor, $nama, 'peringatan', "Username {$username} sudah dipakai akun lain: akun belum dibuat.");

            return;
        }

        $emailUser = $karyawan->email && ! User::query()->whereRaw('lower(email) = ?', [$karyawan->email])->exists()
            ? $karyawan->email : null;

        $hasil = $this->buatAkun->jalankan($karyawan->nama, $username, TipeAkun::Karyawan, [], $emailUser);
        $karyawan->forceFill(['user_id' => $hasil['user']->id])->save();
        PasswordAwal::query()->updateOrCreate(['user_id' => $hasil['user']->id], ['password' => $hasil['passwordAwal'], 'kelompok' => 'Staf']);
        $this->ringkasan['akun_dibuat']++;
    }

    private function ya(?string $nilai): bool
    {
        return in_array(mb_strtolower((string) $nilai), ['ya', 'y', 'yes', '1', 'true'], true);
    }

    /**
     * Samakan huruf besar/kecil dengan entri daftar bila cocok; selain itu kembalikan teks apa adanya.
     *
     * @param  list<string>  $daftar
     */
    private function cocokkan(?string $nilai, array $daftar): ?string
    {
        if ($nilai === null) {
            return null;
        }
        foreach ($daftar as $item) {
            if (mb_strtolower($item) === mb_strtolower($nilai)) {
                return $item;
            }
        }

        return $nilai;
    }
}
