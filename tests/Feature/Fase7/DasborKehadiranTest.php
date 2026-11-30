<?php

use App\Enums\Peran;
use App\Livewire\Dashboard\KehadiranSekolah;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\PenugasanBk;
use App\Models\Presensi;
use App\Models\Rombel;
use App\Models\SesiPembelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Dashboard\DasborKehadiran;
use App\Services\PengaturanSekolah;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

require_once __DIR__.'/../Izin/DasarIzin.php';

/** Buat sesi pada tanggal lalu isi presensi: $status = [nama siswa => status]; lainnya hadir. */
function isiHari(array $d, string $tanggal, array $status = [], ?JadwalPelajaran $jadwal = null): SesiPembelajaran
{
    $jadwal ??= $d['jadwal'];
    // whereDate: SQLite menyimpan tanggal dengan jam, sehingga pencocokan langsung gagal.
    $sesi = SesiPembelajaran::query()->where('jadwal_pelajaran_id', $jadwal->id)->whereDate('tanggal', $tanggal)->first()
        ?? SesiPembelajaran::query()->create(['jadwal_pelajaran_id' => $jadwal->id, 'tanggal' => $tanggal, 'kelas_id' => $jadwal->kelas_id, 'guru_id_aktual' => $jadwal->guru_id, 'status' => 'selesai']);

    foreach ($d['siswa'] as $nama => $siswa) {
        Presensi::query()->updateOrCreate(['sesi_id' => $sesi->id, 'siswa_id' => $siswa->id], ['status' => $status[$nama] ?? 'hadir']);
    }

    return $sesi;
}

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
    $this->d = siapkanIzin();
    // Hari-hari tampil di bulan Desember 2026 (hari ini = Senin 7 Des, 08:00).
    isiHari($this->d, '2026-12-01', ['Ani' => 'alpa', 'Budi' => 'sakit']);
    isiHari($this->d, '2026-12-02', ['Ani' => 'alpa']);
    isiHari($this->d, '2026-12-03', ['Ani' => 'alpa', 'Citra' => 'terlambat']);
    isiHari($this->d, '2026-12-07', ['Ani' => 'izin', 'Dodi' => 'alpa']);
    $this->kepsek = akun(Peran::KepalaSekolah);
    $this->dasbor = fn ($user, array $f = []) => app(DasborKehadiran::class)->ambil($user, $f);
});

afterEach(fn () => Carbon::setTestNow());

describe('cakupan', function () {
    it('Super Admin, TU, Kepala Sekolah, dan Waka melihat seluruh sekolah', function () {
        foreach ([akun(Peran::SuperAdmin), akun(Peran::AdminTu), $this->kepsek, $this->d['userWakaKes']] as $user) {
            $data = ($this->dasbor)($user);
            expect($data['terbatas'])->toBeFalse()->and($data['kelasOpsi']->keys()->all())->toContain($this->d['k1']->id, $this->d['k2']->id);
        }
    });

    it('wali kelas hanya melihat kelasnya', function () {
        $data = ($this->dasbor)($this->d['userSiti']);

        expect($data['terbatas'])->toBeTrue()->and($data['kelasOpsi']->all())->toBe([$this->d['k1']->id => 'X E-1']);
    });

    it('Guru BK hanya melihat kelas penugasannya', function () {
        $bk = Guru::query()->create(['nama' => 'Bu BK', 'nik' => '900']);
        $userBk = akun(Peran::Guru, $bk);
        PenugasanBk::query()->create(['guru_id' => $bk->id, 'kelas_id' => $this->d['k2']->id, 'tahun_ajaran_id' => $this->d['ta']->id]);

        expect(($this->dasbor)($userBk)['kelasOpsi']->all())->toBe([$this->d['k2']->id => 'X E-2']);
    });

    it('wali kelas tidak dapat memaksa melihat kelas lain lewat filter', function () {
        $data = ($this->dasbor)($this->d['userSiti'], ['kelas_id' => $this->d['k2']->id, 'periode' => 'bulan']);

        expect($data['perKelas']->pluck('kelas')->all())->toBe(['X E-1']);
    });

    it('guru biasa, siswa, dan orang tua tidak berhak', function () {
        foreach ([$this->d['userBudi'], $this->d['userAni'], $this->d['userOrtuAni']] as $user) {
            expect(($this->dasbor)($user))->toBeNull();
            $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('dashboard.ekspor'))->assertForbidden();
            $this->actingAs($user)->get(route('dashboard.cetak'))->assertForbidden();
        }
    });

    it('wajib login', function () {
        $this->get(route('dashboard'))->assertRedirect(route('masuk'));
    });
});

describe('agregasi', function () {
    it('menghitung per kelas, per angkatan, dan total untuk bulan ini', function () {
        $data = ($this->dasbor)($this->kepsek, ['periode' => 'bulan']);
        $k1 = $data['perKelas']->firstWhere('kelas', 'X E-1');
        $k2 = $data['perKelas']->firstWhere('kelas', 'X E-2');

        // 4 hari × 5 siswa = 20 baris; alpa: Ani×3 + Dodi = 4; sakit 1; izin 1; terlambat 1; hadir 13.
        expect($k1)->toMatchArray(['total' => 20, 'alpa' => 4, 'sakit' => 1, 'izin' => 1, 'terlambat' => 1, 'hadir' => 13, 'persen' => 70.0])
            ->and($k2['total'])->toBe(0)->and($k2['persen'])->toBeNull()
            ->and($data['perAngkatan'])->toHaveCount(1)->and($data['perAngkatan'][0]['tingkat'])->toBe(10)->and($data['perAngkatan'][0]['total'])->toBe(20)
            ->and($data['total']['persen'])->toBe(70.0);
    });

    it('periode hari, minggu, tahun, dan kustom memakai rentang yang benar', function () {
        $hasil = fn (array $f) => ($this->dasbor)($this->kepsek, $f);

        expect($hasil(['periode' => 'hari'])['total']['total'])->toBe(5)
            ->and($hasil(['periode' => 'hari'])['total']['alpa'])->toBe(1)
            ->and($hasil(['periode' => 'minggu'])['total']['total'])->toBe(5) // Senin 7 Des
            ->and($hasil(['periode' => 'tahun'])['total']['total'])->toBe(20)
            ->and($hasil(['periode' => 'kustom', 'dari' => '2026-12-02', 'sampai' => '2026-12-03'])['total']['total'])->toBe(10);
    });

    it('minggu ini mencakup hari sebelumnya pada minggu yang sama', function () {
        waktuUji('2026-12-03', '10:00:00'); // Kamis

        expect(($this->dasbor)($this->kepsek, ['periode' => 'minggu'])['dari']->toDateString())->toBe('2026-11-30')
            ->and(($this->dasbor)($this->kepsek, ['periode' => 'minggu'])['total']['total'])->toBe(15);
    });

    it('rentang kustom yang tidak valid kembali ke bulan ini dengan pesan', function () {
        $f = fn (array $x) => ($this->dasbor)($this->kepsek, ['periode' => 'kustom'] + $x);

        expect($f(['dari' => 'ngawur', 'sampai' => '2026-12-03'])['galat'])->toContain('tidak valid')
            ->and($f(['dari' => '2026-12-05', 'sampai' => '2026-12-01'])['galat'])->toContain('sebelum')
            ->and($f(['dari' => '2025-01-01', 'sampai' => '2026-12-01'])['galat'])->toContain('maksimal')
            ->and($f(['dari' => '2025-01-01', 'sampai' => '2026-12-01'])['periode'])->toBe('bulan');
    });

    it('periode tidak dikenal dianggap bulan ini', function () {
        expect(($this->dasbor)($this->kepsek, ['periode' => 'DROP TABLE'])['periode'])->toBe('bulan');
    });

    it('filter kelas membatasi hasil', function () {
        $data = ($this->dasbor)($this->kepsek, ['kelas_id' => $this->d['k2']->id]);

        expect($data['perKelas']->pluck('kelas')->all())->toBe(['X E-2'])->and($data['total']['total'])->toBe(0);
    });

    it('filter tahun ajaran memakai kelas tahun itu', function () {
        $lama = TahunAjaran::query()->create(['nama' => '2025/2026', 'tanggal_mulai' => '2025-07-14', 'tanggal_selesai' => '2026-06-27', 'aktif' => false]);
        Kelas::query()->create(['tahun_ajaran_id' => $lama->id, 'tingkat' => 12, 'nama' => 'XII F-1']);

        $data = ($this->dasbor)($this->kepsek, ['tahun_ajaran_id' => $lama->id, 'periode' => 'tahun']);

        expect($data['perKelas']->pluck('kelas')->all())->toBe(['XII F-1'])->and($data['tahunAjaran']->id)->toBe($lama->id)
            ->and($data['dari']->toDateString())->toBe('2025-07-14')->and($data['sampai']->toDateString())->toBe('2026-06-27');
    });

    it('tren per hari berisi persen tiap tanggal', function () {
        $tren = ($this->dasbor)($this->kepsek, ['periode' => 'bulan'])['tren'];

        expect($tren->pluck('tanggal')->all())->toBe(['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-07'])
            ->and($tren->pluck('persen')->all())->toBe([60.0, 80.0, 80.0, 60.0]); // 5 baris/hari
    });

    it('tren dikelompokkan per minggu bila rentang lebih dari 31 hari', function () {
        isiHari($this->d, '2026-11-02', ['Ani' => 'alpa']);

        $tren = ($this->dasbor)($this->kepsek, ['periode' => 'kustom', 'dari' => '2026-10-20', 'sampai' => '2026-12-07'])['tren'];

        expect($tren->pluck('tanggal')->all())->toBe(['2026-11-02', '2026-11-30', '2026-12-07'])
            ->and($tren[0]['label'])->toBe('Minggu 02-11')
            ->and($tren[1]['total'])->toBe(15); // 1–3 Des dalam minggu Senin 30 Nov
    });

    it('rentang tanpa data tidak menghasilkan pembagian nol', function () {
        $data = ($this->dasbor)($this->kepsek, ['periode' => 'kustom', 'dari' => '2026-01-05', 'sampai' => '2026-01-09']);

        expect($data['total']['persen'])->toBeNull()->and($data['tren'])->toBeEmpty();
    });
});

describe('alpa berulang', function () {
    it('memuat siswa dengan alpa pada >= 3 hari berbeda, dihitung per hari bukan per jam', function () {
        $daftar = ($this->dasbor)($this->kepsek)['alpaBerulang'];

        expect($daftar)->toHaveCount(1)
            ->and($daftar[0])->toMatchArray(['nama' => 'Ani', 'kelas' => 'X E-1', 'hari' => 3, 'jam' => 3]);
    });

    it('beberapa jam alpa pada hari yang sama dihitung satu hari', function () {
        isiHari($this->d, '2026-12-01', ['Dodi' => 'alpa'], $this->d['jadwal']);
        isiHari($this->d, '2026-12-01', ['Dodi' => 'alpa'], $this->d['jadwal2']);
        isiHari($this->d, '2026-12-01', ['Dodi' => 'alpa'], $this->d['jadwal3']);

        $dodi = collect(($this->dasbor)($this->kepsek)['alpaBerulang'])->firstWhere('nama', 'Dodi');

        expect($dodi)->toBeNull(); // 1 hari saja (+ 7 Des = 2 hari) < ambang 3
    });

    it('ambang dan jendela dapat diatur', function () {
        $nama = fn () => collect(($this->dasbor)($this->kepsek)['alpaBerulang'])->pluck('nama')->all();

        app(PengaturanSekolah::class)->simpan('presensi.ambang_alpa', '1');
        expect($nama())->toBe(['Ani', 'Dodi']); // urut dari hari alpa terbanyak

        app(PengaturanSekolah::class)->simpan('presensi.ambang_alpa', '2');
        expect($nama())->toBe(['Ani']);

        app(PengaturanSekolah::class)->simpan('presensi.alpa_jendela_hari', '5'); // 3–7 Des: Ani 1 hari, Dodi 1 hari
        expect($nama())->toBe([]);
    });

    it('alpa berulang mengikuti cakupan akun', function () {
        $bk = Guru::query()->create(['nama' => 'Bu BK', 'nik' => '900']);
        $userBk = akun(Peran::Guru, $bk);
        PenugasanBk::query()->create(['guru_id' => $bk->id, 'kelas_id' => $this->d['k2']->id, 'tahun_ajaran_id' => $this->d['ta']->id]);

        expect(($this->dasbor)($userBk)['alpaBerulang'])->toBeEmpty()
            ->and(($this->dasbor)($this->d['userSiti'])['alpaBerulang'])->toHaveCount(1);
    });
});

describe('halaman, ekspor, dan cetak', function () {
    it('halaman menampilkan ringkasan, kelas, dan daftar alpa berulang', function () {
        Livewire::actingAs($this->kepsek)->test(KehadiranSekolah::class)
            ->assertSee('Dashboard kehadiran')->assertSee('X E-1')->assertSee('70%')->assertSee('Alpa berulang')->assertSee('Ani')
            ->set('kelasId', (string) $this->d['k2']->id)->assertDontSee('70%')
            ->set('periode', 'kustom')->set('dari', '2026-12-02')->set('sampai', '2026-12-03');
    });

    it('wali kelas hanya melihat kelasnya di halaman', function () {
        $html = Livewire::actingAs($this->d['userSiti'])->test(KehadiranSekolah::class)->assertSee('kelas yang Anda ampu')->html();

        expect($html)->toContain('X E-1')->not->toContain('X E-2');
    });

    it('mengunduh Excel dengan isi sesuai filter dan mencatat audit', function () {
        $respons = $this->actingAs($this->kepsek)->get(route('dashboard.ekspor', ['periode' => 'bulan']));

        $respons->assertOk()->assertDownload();
        expect($respons->headers->get('content-disposition'))->toContain('rekap-kehadiran-20261201-20261207.xlsx');

        $path = $respons->baseResponse->getFile()->getPathname();
        $reader = new Reader;
        $reader->open($path);
        $sheet = [];
        foreach ($reader->getSheetIterator() as $s) {
            $sheet[$s->getName()] = array_map(fn ($r) => $r->toArray(), iterator_to_array($s->getRowIterator(), false));
        }
        $reader->close();

        expect(array_keys($sheet))->toBe(['Per kelas', 'Per angkatan', 'Tren', 'Alpa berulang'])
            ->and($sheet['Per kelas'][3][0])->toBe('X E-1')->and($sheet['Per kelas'][3][7])->toBe(4)->and($sheet['Per kelas'][3][9])->toEqual(70)
            ->and(collect($sheet['Alpa berulang'])->pluck(0)->all())->toContain('Ani')
            ->and(AuditLog::query()->where('aksi', 'dashboard.ekspor')->count())->toBe(1);
    });

    it('ekspor wali kelas tidak memuat kelas lain', function () {
        $respons = $this->actingAs($this->d['userSiti'])->get(route('dashboard.ekspor', ['kelas_id' => $this->d['k2']->id]));
        $reader = new Reader;
        $reader->open($respons->baseResponse->getFile()->getPathname());
        $teks = '';
        foreach ($reader->getSheetIterator() as $s) {
            foreach ($s->getRowIterator() as $r) {
                $teks .= json_encode($r->toArray());
            }
        }
        $reader->close();

        expect($teks)->toContain('X E-1')->not->toContain('X E-2');
    });

    it('halaman cetak memuat tabel, tidak disimpan di cache, dan hanya kelas dalam cakupan', function () {
        $respons = $this->actingAs($this->d['userSiti'])->get(route('dashboard.cetak', ['periode' => 'bulan']));

        $respons->assertOk()->assertSee('Rekap kehadiran siswa')->assertSee('X E-1')->assertDontSee('X E-2');
        expect($respons->headers->get('cache-control'))->toContain('no-store');
    });

    it('nama siswa tidak dapat menyisipkan HTML ke halaman cetak', function () {
        $this->d['siswa']['Ani']->update(['nama' => '<script>alert(1)</script>']);

        $this->actingAs($this->kepsek)->get(route('dashboard.cetak'))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    });
});

describe('performa agregat', function () {
    it('tetap sedikit kueri dan cepat pada puluhan ribu baris presensi', function () {
        $dasar = $this->d;
        $siswa = [];
        $kelas = [];
        $gurus = [];
        foreach (range(1, 12) as $n) {
            $k = Kelas::query()->create(['tahun_ajaran_id' => $dasar['ta']->id, 'tingkat' => 10 + $n % 3, 'nama' => "P-{$n}"]);
            $kelas[] = $k;
            $gurus[$k->id] = Guru::query()->create(['nama' => "Guru P-{$n}", 'nik' => "7{$n}"]);
            foreach (range(1, 30) as $i) {
                $s = Siswa::query()->create(['nama' => "Siswa {$n}-{$i}", 'nisn' => sprintf('5%03d%06d', $n, $i)]);
                Rombel::query()->create(['kelas_id' => $k->id, 'siswa_id' => $s->id, 'tanggal_mulai' => '2026-07-13']);
                $siswa[$k->id][] = $s->id;
            }
        }

        $sekarang = now();
        foreach ($kelas as $k) {
            $guruKelas = $gurus[$k->id];
            foreach ([1, 2, 3] as $urutan) {
                $jadwal = JadwalPelajaran::query()->create(['kelas_id' => $k->id, 'mata_pelajaran_id' => $dasar['mtk']->id, 'guru_id' => $guruKelas->id, 'hari' => 1 + $urutan, 'jam_pelajaran_id' => $dasar['jam'][$urutan]->id]);
                for ($hari = 1; $hari <= 15; $hari++) {
                    $sesiId = DB::table('sesi_pembelajaran')->insertGetId([
                        'jadwal_pelajaran_id' => $jadwal->id, 'kelas_id' => $k->id, 'tanggal' => sprintf('2026-11-%02d', $hari + 10),
                        'guru_id_aktual' => $dasar['budi']->id, 'status' => 'selesai', 'created_at' => $sekarang, 'updated_at' => $sekarang,
                    ]);
                    $baris = array_map(fn ($sid) => ['sesi_id' => $sesiId, 'siswa_id' => $sid, 'status' => $sid % 17 === 0 ? 'alpa' : 'hadir', 'created_at' => $sekarang, 'updated_at' => $sekarang], $siswa[$k->id]);
                    DB::table('presensi')->insert($baris);
                }
            }
        }
        // 12 kelas × 3 jadwal × 15 hari × 30 siswa = 16.200 baris

        DB::flushQueryLog();
        DB::enableQueryLog();
        $mulai = microtime(true);
        $data = ($this->dasbor)($this->kepsek, ['periode' => 'kustom', 'dari' => '2026-11-01', 'sampai' => '2026-11-30']);
        $detik = microtime(true) - $mulai;

        expect(count(DB::getQueryLog()))->toBeLessThan(15)
            ->and($data['total']['total'])->toBeGreaterThanOrEqual(16200)
            ->and($detik)->toBeLessThan(2.0);
    });
});
