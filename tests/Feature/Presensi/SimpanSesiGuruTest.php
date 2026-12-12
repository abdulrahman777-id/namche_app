<?php

use App\Actions\Presensi\SimpanSesiGuru;
use App\Enums\Peran;
use App\Enums\StatusPresensi;
use App\Models\JurnalMengajar;
use App\Models\Presensi;
use App\Models\Rombel;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Services\PengaturanSekolah;
use App\Services\Presensi\JendelaPengisian;
use App\Services\Presensi\RosterSesi;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/DasarPresensi.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanPresensi();
    $this->simpan = fn (array $presensi = [], array $jurnal = [], bool $selesai = false, $sesi = null, $user = null) => app(SimpanSesiGuru::class)
        ->jalankan($sesi ?? $this->d['sesi'], $user ?? $this->d['userBudi'], $presensi, $jurnal, $selesai);
});

afterEach(fn () => Carbon::setTestNow());

it('bawaan semua siswa hadir; guru hanya mengubah yang berbeda', function () {
    ($this->simpan)([
        $this->d['siswa']['Budi']->id => ['status' => 'sakit', 'keterangan' => 'Demam'],
        $this->d['siswa']['Dodi']->id => ['status' => 'alpa'],
    ]);

    $hasil = Presensi::query()->where('sesi_id', $this->d['sesi']->id)->get()->mapWithKeys(fn ($p) => [$p->siswa->nama => $p->status]);

    expect($hasil)->toHaveCount(5)
        ->and($hasil['Ani'])->toBe(StatusPresensi::Hadir)
        ->and($hasil['Budi'])->toBe(StatusPresensi::Sakit)
        ->and($hasil['Dodi'])->toBe(StatusPresensi::Alpa)
        ->and($hasil['Eka'])->toBe(StatusPresensi::Hadir);
});

it('keterangan hanya disimpan untuk status selain hadir', function () {
    ($this->simpan)([
        $this->d['siswa']['Ani']->id => ['status' => 'hadir', 'keterangan' => 'seharusnya dibuang'],
        $this->d['siswa']['Budi']->id => ['status' => 'izin', 'keterangan' => 'Acara keluarga'],
    ]);

    $p = Presensi::query()->where('sesi_id', $this->d['sesi']->id)->get()->keyBy('siswa_id');

    expect($p[$this->d['siswa']['Ani']->id]->keterangan)->toBeNull()
        ->and($p[$this->d['siswa']['Budi']->id]->keterangan)->toBe('Acara keluarga');
});

it('mencatat waktu pengisian dan status terisi untuk supervisi', function () {
    ($this->simpan)();

    $sesi = $this->d['sesi']->refresh();
    expect($sesi->status)->toBe(SesiPembelajaran::TERISI)
        ->and($sesi->diisi_pada->toDateTimeString())->toBe('2026-12-07 08:00:00');
});

it('menyimpan ulang memperbarui baris yang ada tanpa menggandakan dan mempertahankan waktu isi pertama', function () {
    ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'alpa']]);
    waktuUji(SENIN_UJI, '09:30:00');

    ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'terlambat']]);

    expect(Presensi::query()->where('sesi_id', $this->d['sesi']->id)->count())->toBe(5)
        ->and(Presensi::query()->where('siswa_id', $this->d['siswa']['Ani']->id)->value('status'))->toBe(StatusPresensi::Terlambat)
        ->and($this->d['sesi']->refresh()->diisi_pada->format('H:i'))->toBe('08:00');
});

it('menyimpan presensi satu kelas dengan sedikit kueri (satu upsert)', function () {
    foreach (range(1, 31) as $i) { // total 36 siswa
        $s = Siswa::query()->create(['nama' => "Siswa {$i}", 'nisn' => '99000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        Rombel::query()->create(['kelas_id' => $this->d['k1']->id, 'siswa_id' => $s->id, 'tanggal_mulai' => '2026-07-13']);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    ($this->simpan)([], ['materi' => 'Persamaan linear']);
    $kueri = DB::getQueryLog();
    DB::disableQueryLog();

    expect(Presensi::query()->where('sesi_id', $this->d['sesi']->id)->count())->toBe(36)
        ->and(count(array_filter($kueri, fn ($q) => str_starts_with(strtolower($q['query']), 'insert into "presensi"'))))->toBe(1)
        ->and(count($kueri))->toBeLessThan(20);
});

it('menolak guru yang bukan pengajar sesi itu', function () {
    expect(fn () => ($this->simpan)([], [], false, null, $this->d['userDewi']))->toThrow(AuthorizationException::class)
        ->and(fn () => ($this->simpan)([], [], false, null, $this->d['userSiti']))->toThrow(AuthorizationException::class);

    expect(Presensi::query()->count())->toBe(0);
});

it('menolak siswa yang bukan anggota kelas dan status yang tidak dikenal', function () {
    $asing = Siswa::query()->create(['nama' => 'Asing', 'nisn' => '5555555555']);

    expect(fn () => ($this->simpan)([$asing->id => ['status' => 'hadir']]))->toThrow(ValidationException::class, 'bukan anggota kelas')
        ->and(fn () => ($this->simpan)([$this->d['siswa']['Ani']->id => ['status' => 'bolos']]))->toThrow(ValidationException::class, 'tidak dikenal');

    expect(Presensi::query()->count())->toBe(0);
});

it('guru hanya dapat mengisi pada hari sesi sampai H+1', function () {
    $jendela = app(JendelaPengisian::class);

    waktuUji('2026-12-06', '20:00:00'); // sehari sebelum
    expect($jendela->bisaDiisiGuru($this->d['sesi']))->toBeFalse()
        ->and($jendela->alasanTertutup($this->d['sesi']))->toContain('belum berlangsung');

    waktuUji(SENIN_UJI, '07:00:00');
    expect($jendela->bisaDiisiGuru($this->d['sesi']))->toBeTrue();

    waktuUji('2026-12-08', '23:30:00'); // H+1
    expect($jendela->bisaDiisiGuru($this->d['sesi']))->toBeTrue();

    waktuUji('2026-12-09', '00:10:00'); // H+2
    expect($jendela->bisaDiisiGuru($this->d['sesi']))->toBeFalse()
        ->and(fn () => ($this->simpan)())->toThrow(ValidationException::class, 'Batas pengisian');
});

it('batas pengisian dapat diatur lewat pengaturan', function () {
    app(PengaturanSekolah::class)->simpan('presensi.batas_isi_hari', 0);
    waktuUji('2026-12-08', '08:00:00');
    expect(app(JendelaPengisian::class)->bisaDiisiGuru($this->d['sesi']))->toBeFalse();

    app(PengaturanSekolah::class)->simpan('presensi.batas_isi_hari', 3);
    waktuUji('2026-12-10', '08:00:00');
    expect(app(JendelaPengisian::class)->bisaDiisiGuru($this->d['sesi']))->toBeTrue();
});

it('pengaturan memakai nilai bawaan config bila belum diubah', function () {
    expect(app(PengaturanSekolah::class)->angka('presensi.batas_isi_hari'))->toBe(1)
        ->and(app(PengaturanSekolah::class)->angka('izin.batas_susulan_hari'))->toBe(3);
});

it('materi jurnal wajib sebelum sesi ditandai selesai', function () {
    expect(fn () => ($this->simpan)([], ['materi' => '   '], true))->toThrow(ValidationException::class, 'Materi wajib');

    expect($this->d['sesi']->refresh()->status)->toBe(SesiPembelajaran::BELUM);

    ($this->simpan)([], ['materi' => 'Persamaan linear', 'kegiatan' => 'Latihan soal', 'kemajuan_kelas' => 'Bab 1 selesai'], true);

    $sesi = $this->d['sesi']->refresh();
    expect($sesi->status)->toBe(SesiPembelajaran::SELESAI)
        ->and($sesi->ditutup_pada)->not->toBeNull()
        ->and(JurnalMengajar::query()->where('sesi_id', $sesi->id)->value('materi'))->toBe('Persamaan linear');
});

it('menyimpan tanpa menandai selesai membiarkan materi kosong dan status terisi', function () {
    ($this->simpan)([], ['kegiatan' => 'Diskusi']);

    expect($this->d['sesi']->refresh()->status)->toBe(SesiPembelajaran::TERISI)
        ->and(JurnalMengajar::query()->first()->materi)->toBeNull();
});

it('satu sesi hanya punya satu jurnal dan jurnal diperbarui saat disimpan ulang', function () {
    ($this->simpan)([], ['materi' => 'Bab 1']);
    ($this->simpan)([], ['materi' => 'Bab 1 (revisi)', 'catatan' => 'Dua siswa tertinggal']);

    expect(JurnalMengajar::query()->count())->toBe(1)
        ->and(JurnalMengajar::query()->first()->materi)->toBe('Bab 1 (revisi)')
        ->and(JurnalMengajar::query()->first()->catatan)->toBe('Dua siswa tertinggal');
});

it('sesi selesai tetap selesai saat disimpan ulang dengan materi, kembali terisi bila materi dikosongkan', function () {
    ($this->simpan)([], ['materi' => 'Bab 1', 'kemajuan_kelas' => 'Bab 1'], true);
    ($this->simpan)([], ['materi' => 'Bab 1 revisi']);
    expect($this->d['sesi']->refresh()->status)->toBe(SesiPembelajaran::SELESAI);

    ($this->simpan)([], ['materi' => '']);
    expect($this->d['sesi']->refresh()->status)->toBe(SesiPembelajaran::TERISI);
});

it('roster mengikuti penempatan rombel pada tanggal sesi', function () {
    $roster = app(RosterSesi::class);

    // Siswa pindah ke X E-2 tepat pada hari sesi: tidak lagi tercatat di X E-1 pada hari itu.
    $ani = $this->d['siswa']['Ani'];
    Rombel::query()->where('siswa_id', $ani->id)->update(['tanggal_selesai' => SENIN_UJI]);
    Rombel::query()->create(['kelas_id' => $this->d['k2']->id, 'siswa_id' => $ani->id, 'tanggal_mulai' => SENIN_UJI]);

    // Siswa baru masuk setelah tanggal sesi: belum tercatat.
    $baru = Siswa::query()->create(['nama' => 'Baru', 'nisn' => '7777777777']);
    Rombel::query()->create(['kelas_id' => $this->d['k1']->id, 'siswa_id' => $baru->id, 'tanggal_mulai' => '2026-12-10']);

    // Siswa tidak aktif tidak tercatat.
    $this->d['siswa']['Eka']->update(['aktif' => false]);

    expect($roster->siswa($this->d['sesi'])->pluck('nama')->all())->toBe(['Budi', 'Citra', 'Dodi']);
});

it('peran guru piket atau wali kelas saja tidak cukup untuk mengisi sesi orang lain', function () {
    $lain = akun(Peran::Guru);

    expect(fn () => ($this->simpan)([], [], false, null, $lain))->toThrow(AuthorizationException::class);
});
