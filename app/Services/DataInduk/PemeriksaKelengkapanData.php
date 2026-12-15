<?php

namespace App\Services\DataInduk;

use App\Actions\Penugasan\BuatPenugasanDariJadwal;
use App\Enums\Agama;
use App\Enums\Peran;
use App\Models\BidangWaka;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JadwalPiket;
use App\Models\JamPelajaran;
use App\Models\KalenderAkademik;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PenugasanBk;
use App\Models\PenugasanWaka;
use App\Models\Rombel;
use App\Models\Sekolah;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pemeriksaan kelengkapan data master (hanya membaca). Setiap pemeriksaan melaporkan jumlah temuan dan beberapa contoh;
 * jumlah 0 berarti baik.
 *
 * Tingkat: "perlu" = fitur tidak berjalan benar sebelum diperbaiki; "saran" = sebaiknya dilengkapi.
 *
 * @phpstan-type Hasil array{kode: string, kelompok: string, tingkat: string, judul: string, jumlah: int, contoh: list<string>, saran: string}
 */
class PemeriksaKelengkapanData
{
    private const MAKS_CONTOH = 10;

    /** @var list<Hasil> */
    private array $hasil = [];

    /** @return list<Hasil> */
    public function periksa(): array
    {
        $this->hasil = [];

        $this->struktur();
        $ta = TahunAjaran::aktif();
        if ($ta !== null) {
            $this->kelas($ta);
            $this->siswa($ta);
        }
        $this->guru();
        $this->jadwal($ta);
        $this->agama();
        $this->penugasan($ta);
        $this->akun();

        return $this->hasil;
    }

    /**
     * @param  list<Hasil>  $hasil
     * @return array{perlu: int, saran: int, baik: int}
     */
    public static function ringkas(array $hasil): array
    {
        $r = ['perlu' => 0, 'saran' => 0, 'baik' => 0];
        foreach ($hasil as $h) {
            $r[$h['jumlah'] === 0 ? 'baik' : $h['tingkat']]++;
        }

        return $r;
    }

    private function struktur(): void
    {
        $ta = TahunAjaran::aktif();
        $this->catat('ta_aktif', 'Struktur', 'perlu', 'Belum ada tahun ajaran aktif', $ta === null ? 1 : 0, [], 'Periode akademik → Tahun ajaran: tambahkan dan aktifkan satu tahun ajaran.');
        $this->catat('semester_aktif', 'Struktur', 'perlu', 'Belum ada semester aktif pada tahun ajaran aktif', ($ta !== null && Semester::query()->where('tahun_ajaran_id', $ta->id)->where('aktif', true)->doesntExist()) ? 1 : 0, [], 'Periode akademik → Semester: tambahkan dan aktifkan semester.');

        $sekolah = Sekolah::query()->first();
        $kurang = [];
        foreach (['nama' => 'nama sekolah', 'npsn' => 'NPSN', 'alamat' => 'alamat'] as $kolom => $label) {
            if ($sekolah === null || trim((string) $sekolah->{$kolom}) === '') {
                $kurang[] = $label;
            }
        }
        $this->catat('sekolah', 'Struktur', 'saran', 'Profil sekolah belum lengkap', count($kurang), $kurang, 'Data Induk → Sekolah: lengkapi nama, NPSN, dan alamat.');

        $this->catat('kalender', 'Struktur', 'saran', 'Kalender pendidikan belum diisi', KalenderAkademik::query()->doesntExist() ? 1 : 0, [], 'Jadwal → Kalender akademik: impor atau isi libur dan kegiatan, agar sesi mengajar tidak terbentuk pada hari libur.');
    }

    private function kelas(TahunAjaran $ta): void
    {
        $kelas = fn () => Kelas::query()->where('tahun_ajaran_id', $ta->id);

        $this->catat('kelas_ada', 'Kelas', 'perlu', 'Belum ada kelas pada tahun ajaran aktif', $kelas()->doesntExist() ? 1 : 0, [], 'Impor Dapodik (peserta didik/rombel) membentuk kelas, atau tambahkan di Data Induk → Kelas.');
        $this->daftar('kelas_tanpa_siswa', 'Kelas', 'saran', 'Kelas tanpa siswa', $kelas()->whereDoesntHave('rombelAktif'), 'nama', 'Masukkan siswa lewat impor Dapodik atau menu Siswa → rombel.');
        $this->daftar('kelas_tanpa_wali', 'Kelas', 'saran', 'Kelas tanpa wali kelas', $kelas()->whereNotIn('id', WaliKelas::query()->where('tahun_ajaran_id', $ta->id)->select('kelas_id')), 'nama', 'Penugasan → Wali kelas, atau impor Template penugasan guru.');
        $this->daftar('kelas_tanpa_bk', 'Kelas', 'saran', 'Kelas tanpa Guru BK', $kelas()->whereNotIn('id', PenugasanBk::query()->where('tahun_ajaran_id', $ta->id)->select('kelas_id')), 'nama', 'Penugasan → Guru BK, atau impor Template penugasan guru.');
        $this->daftar('kelas_tanpa_jadwal', 'Kelas', 'perlu', 'Kelas tanpa jadwal pelajaran', $kelas()->whereNotIn('id', JadwalPelajaran::query()->select('kelas_id')), 'nama', 'Impor jadwal (aSc XML atau CSV) atau isi di Jadwal → Jadwal pelajaran.');
    }

    private function siswa(TahunAjaran $ta): void
    {
        $aktif = fn () => Siswa::query()->where('aktif', true);
        $kelasIds = Kelas::query()->where('tahun_ajaran_id', $ta->id)->select('id');

        $this->daftar('siswa_tanpa_kelas', 'Siswa', 'perlu', 'Siswa aktif belum masuk kelas', $aktif()->whereDoesntHave('rombel', fn ($q) => $q->whereNull('tanggal_selesai')->whereIn('kelas_id', $kelasIds)), 'nama', 'Impor ulang Dapodik (peserta didik) atau tempatkan di rombel.');
        $this->daftar('siswa_tanpa_akun', 'Siswa', 'saran', 'Siswa aktif tanpa akun', $aktif()->whereNull('user_id'), 'nama', 'Akun siswa dibuat saat impor Dapodik; periksa siswa yang dilewati.');
        $this->daftar('siswa_tanpa_ortu', 'Siswa', 'saran', 'Siswa aktif tanpa data orang tua', $aktif()->whereDoesntHave('orangTua'), 'nama', 'Data orang tua terbentuk dari impor Dapodik (ibu, ayah, wali).');
        $this->daftar('siswa_tanpa_wa_ortu', 'Siswa', 'saran', 'Siswa aktif tanpa nomor WhatsApp orang tua', $aktif()->whereDoesntHave('orangTua', fn ($q) => $q->whereNotNull('no_wa')->where('no_wa', '!=', '')), 'nama', 'Notifikasi WhatsApp ke orang tua tidak terkirim tanpa nomor; lengkapi di data orang tua.');
        $this->daftar('siswa_tanpa_nis', 'Siswa', 'saran', 'Siswa aktif tanpa NIS', $aktif()->where(fn ($q) => $q->whereNull('nis')->orWhere('nis', '')), 'nama', 'Lengkapi lewat impor Dapodik.');
        $this->daftar('siswa_tanpa_agama', 'Siswa', 'saran', 'Siswa aktif tanpa agama', $aktif()->where(fn ($q) => $q->whereNull('agama')->orWhere('agama', '')), 'nama', 'Diperlukan untuk pembagian pelajaran agama; lengkapi lewat impor Dapodik.');
    }

    private function guru(): void
    {
        $this->daftar('guru_tanpa_akun', 'Guru', 'perlu', 'Guru tanpa akun', Guru::query()->whereNull('user_id'), 'nama', 'Guru tanpa akun tidak dapat masuk atau mengisi jurnal. Impor ulang guru atau buat akun di Akun.');
        $this->daftar('guru_tanpa_wa', 'Guru', 'saran', 'Guru tanpa nomor WhatsApp', Guru::query()->where(fn ($q) => $q->whereNull('no_wa')->orWhere('no_wa', '')), 'nama', 'Pengingat dan notifikasi WhatsApp tidak terkirim tanpa nomor; lengkapi di Data Induk → Guru.');
        $this->daftar('guru_tanpa_nip', 'Guru', 'saran', 'Guru tanpa NIP maupun NUPTK', Guru::query()->where(fn ($q) => $q->whereNull('nip')->orWhere('nip', ''))->where(fn ($q) => $q->whereNull('nuptk')->orWhere('nuptk', '')), 'nama', 'Wajar untuk GTT/honor; username akun mengikuti NIP, lalu NUPTK, email, atau NIK.');
    }

    private function jadwal(?TahunAjaran $ta): void
    {
        $this->catat('jam_ada', 'Jadwal', 'perlu', 'Belum ada jam pelajaran', JamPelajaran::query()->where('jenis', JamPelajaran::PELAJARAN)->doesntExist() ? 1 : 0, [], 'Jadwal → Jam pelajaran, atau impor Template jam pelajaran.');

        $salah = JadwalPelajaran::query()->with(['kelas', 'jamPelajaran'])->get()
            ->filter(fn (JadwalPelajaran $j) => $j->jamPelajaran === null || $j->jamPelajaran->jenis !== JamPelajaran::PELAJARAN || ! $j->jamPelajaran->berlakuPada((int) $j->hari));
        $this->catat('jadwal_jam_salah', 'Jadwal', 'perlu', 'Jadwal memakai jam yang tidak berlaku pada harinya', $salah->count(),
            $salah->take(self::MAKS_CONTOH)->map(fn (JadwalPelajaran $j) => ($j->kelas->nama ?? '?').' '.$j->namaHari().' jam ke-'.$j->jamPelajaran->urutan)->values()->all(),
            'Impor ulang Template jam pelajaran (jadwal dipindah otomatis) atau ubah jamnya di Jadwal pelajaran.');

        $this->daftar('mapel_tanpa_jadwal', 'Jadwal', 'saran', 'Mata pelajaran yang belum dipakai di jadwal', MataPelajaran::query()->whereNotIn('id', JadwalPelajaran::query()->select('mata_pelajaran_id')), 'nama', 'Wajar bila memang belum diajarkan; hapus atau abaikan bila tidak dipakai.');

        if ($ta !== null && JadwalPelajaran::query()->exists()) {
            $hitung = app(BuatPenugasanDariJadwal::class)->hitung();
            $this->catat('penugasan_belum', 'Jadwal', 'perlu', 'Guru di jadwal belum punya penugasan mengajar (guru, kelas, mapel)', $hitung['penugasan_baru'], [], 'Penugasan → Guru mengajar → tombol "Buat dari jadwal".');
            $this->catat('penugasan_tanpa_jadwal', 'Jadwal', 'saran', 'Penugasan mengajar yang tidak ada di jadwal', $hitung['tanpa_jadwal'], [], 'Periksa Penugasan → Guru mengajar; hapus yang tidak berlaku lagi.');
        }
    }

    /** Pelajaran agama yang dibagi per agama: guru harus punya agama, dan setiap agama siswa harus punya guru. */
    private function agama(): void
    {
        $guruAgamaId = JadwalPelajaran::query()->whereHas('mataPelajaran', fn ($q) => $q->whereRaw('lower(nama) like ?', ['%agama%']))->select('guru_id');
        $this->daftar('guru_agama_kosong', 'Pelajaran agama', 'saran', 'Guru Pendidikan Agama tanpa isian agama', Guru::query()->whereIn('id', $guruAgamaId)->where(fn ($q) => $q->whereNull('agama')->orWhere('agama', '')), 'nama', 'Isi agama di Data Induk → Guru agar impor aSc dapat membagi pelajaran agama per agama.');

        $this->daftar('siswa_agama_tak_dikenal', 'Pelajaran agama', 'saran', 'Siswa dengan agama yang tidak dikenali', Siswa::query()->where('aktif', true)->whereNotNull('agama')->where('agama', '!=', '')->get()
            ->filter(fn (Siswa $s) => Agama::cari($s->agama) === null)->pipe(fn ($c) => Siswa::query()->whereIn('id', $c->pluck('id'))), 'nama', 'Tulis salah satu: Islam, Kristen, Katolik, Hindu, Buddha, Konghucu.');

        $kelompok = JadwalPelajaran::query()->whereNotNull('kelompok_agama')->get(['kelas_id', 'kelompok_agama'])
            ->groupBy('kelas_id')->map(fn ($j) => $j->pluck('kelompok_agama')->unique()->all());
        $tanpaGuru = [];
        if ($kelompok->isNotEmpty()) {
            foreach (Rombel::query()->whereNull('tanggal_selesai')->whereIn('kelas_id', $kelompok->keys())->with(['siswa', 'kelas'])->get() as $r) {
                $agama = Agama::cari($r->siswa->agama);
                if ($r->siswa->aktif && ($agama === null || ! in_array($agama->value, $kelompok[$r->kelas_id], true))) {
                    $tanpaGuru[] = $r->siswa->nama.' ('.($agama?->label() ?? 'agama kosong').', '.$r->kelas->nama.')';
                }
            }
        }
        sort($tanpaGuru);
        $this->catat('siswa_tanpa_guru_agama', 'Pelajaran agama', 'perlu', 'Siswa yang agamanya tidak punya guru pada pelajaran agama kelasnya', count($tanpaGuru), array_slice($tanpaGuru, 0, self::MAKS_CONTOH), 'Siswa itu tidak muncul di presensi pelajaran agama. Lengkapi agama siswa, atau tambahkan jadwal untuk agama tersebut.');
    }

    private function penugasan(?TahunAjaran $ta): void
    {
        if ($ta !== null) {
            $this->daftar('waka_kosong', 'Penugasan', 'saran', 'Bidang Waka tanpa penugasan', BidangWaka::query()->whereNotIn('id', PenugasanWaka::query()->where('tahun_ajaran_id', $ta->id)->select('bidang_id')), 'nama', 'Penugasan → Wakil kepala sekolah, atau impor Template penugasan guru.');
        }

        $hariAda = JadwalPiket::query()->pluck('hari')->map(fn ($h) => (int) $h)->all();
        $kosong = [];
        foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'] as $n => $nama) {
            if (! in_array($n, $hariAda, true)) {
                $kosong[] = $nama;
            }
        }
        $this->catat('piket_kosong', 'Penugasan', 'saran', 'Hari sekolah tanpa guru piket', count($kosong), $kosong, 'Jadwal → Jadwal piket, atau impor Template penugasan guru.');
    }

    private function akun(): void
    {
        $jumlahPeran = fn (Peran $p): int => User::role($p->value)->count();

        $this->catat('super_admin', 'Akun', 'saran', 'Super Admin kurang dari dua orang', $jumlahPeran(Peran::SuperAdmin) < 2 ? 1 : 0, [], 'Sebaiknya ada akun cadangan agar tidak terkunci bila satu akun lupa password atau kehilangan autentikator.');
        $this->catat('kepala_sekolah', 'Akun', 'saran', 'Belum ada akun Kepala Sekolah', $jumlahPeran(Peran::KepalaSekolah) === 0 ? 1 : 0, [], 'Akun → Data akun: beri peran Kepala Sekolah (oleh Super Admin).');
        $this->catat('admin_tu', 'Akun', 'saran', 'Belum ada akun Admin/TU', $jumlahPeran(Peran::AdminTu) === 0 ? 1 : 0, [], 'Akun → Data akun: beri peran Admin/TU (oleh Super Admin).');
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    private function daftar(string $kode, string $kelompok, string $tingkat, string $judul, Builder $query, string $kolomNama, string $saran): void
    {
        $this->catat($kode, $kelompok, $tingkat, $judul, (clone $query)->count(), (clone $query)->orderBy($kolomNama)->limit(self::MAKS_CONTOH)->pluck($kolomNama)->map(fn ($n) => (string) $n)->all(), $saran);
    }

    /** @param  list<string>  $contoh */
    private function catat(string $kode, string $kelompok, string $tingkat, string $judul, int $jumlah, array $contoh, string $saran): void
    {
        $this->hasil[] = compact('kode', 'kelompok', 'tingkat', 'judul', 'jumlah', 'contoh', 'saran');
    }
}
