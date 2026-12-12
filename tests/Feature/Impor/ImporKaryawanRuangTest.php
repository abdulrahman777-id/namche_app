<?php

use App\Actions\Impor\AjukanPenerapanImpor;
use App\Actions\Impor\BuatPratinjauImpor;
use App\Enums\JenisImpor;
use App\Enums\JenisRuang;
use App\Enums\Peran;
use App\Imports\Dapodik\PembacaDapodik;
use App\Imports\Dapodik\TemplateGuru;
use App\Imports\Karyawan\TemplateKaryawan;
use App\Imports\Ruang\TemplateRuang;
use App\Models\Guru;
use App\Models\Impor;
use App\Models\Karyawan;
use App\Models\PasswordAwal;
use App\Models\Ruang;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BerkasDapodik;
use Tests\Support\BerkasTemplate;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PeranDanIzinSeeder::class);
});

/** @param list<array<string, mixed>> $baris */
function pratinjauTemplate(JenisImpor $jenis, array $kolom, array $baris): Impor
{
    $path = 'impor/'.$jenis->value.'-'.uniqid().'.xlsx';
    BerkasTemplate::buat(Storage::disk('local')->path($path), $kolom, $baris);

    return app(BuatPratinjauImpor::class)->jalankan($path, $jenis->value.'.xlsx', $jenis);
}

function terapkanTemplate(Impor $impor): Impor
{
    return app(AjukanPenerapanImpor::class)->jalankan($impor)->refresh();
}

function barisKaryawan(array $ubah = []): array
{
    return array_merge([
        'Nama' => 'Dewi Lestari', 'NIK' => '3471000000000101', 'JK' => 'P', 'Jabatan' => 'Tata Usaha',
        'Status Kepegawaian' => 'PTT', 'TMT di Sekolah Ini' => '01-07-2022', 'No. WhatsApp/HP' => '081200000101', 'Email' => 'dewi@contoh.sch.id', 'Buat Akun' => 'Tidak',
    ], $ubah);
}

function barisRuang(array $ubah = []): array
{
    return array_merge([
        'Kode' => 'R-101', 'Nama Ruang' => 'X E-1', 'Jenis Ruang' => 'Ruang kelas', 'Kapasitas' => 36,
        'Gedung/Lantai' => 'Gedung A lt. 1', 'Kondisi' => 'Baik', 'Luas (m2)' => '63,5', 'Keterangan' => null,
    ], $ubah);
}

describe('impor karyawan', function () {
    it('pratinjau tidak menyimpan; terapkan menyimpan karyawan PTT tanpa akun', function () {
        $impor = pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [barisKaryawan()]);

        expect($impor->status)->toBe('pratinjau')->and($impor->ringkasan['baru'])->toBe(1)->and(Karyawan::query()->count())->toBe(0);

        $selesai = terapkanTemplate($impor);
        $k = Karyawan::query()->first();

        expect($selesai->status)->toBe('selesai')->and($k->nama)->toBe('Dewi Lestari')->and($k->nik)->toBe('3471000000000101')
            ->and($k->jk)->toBe('P')->and($k->jabatan)->toBe('Tata Usaha')->and($k->status_kepegawaian)->toBe('PTT')
            ->and($k->kontak)->toBe('081200000101')->and($k->user_id)->toBeNull()->and(User::query()->count())->toBe(0);
    });

    it('menyimpan TMT di sekolah ini (teks dd-mm-yyyy, nomor seri tanggal Excel, atau kosong) dan memperingatkan yang tak terbaca', function () {
        $impor = pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [
            barisKaryawan(),
            barisKaryawan(['Nama' => 'Excel Tanggal', 'NIK' => '3471000000000102', 'TMT di Sekolah Ini' => 44211]),
            barisKaryawan(['Nama' => 'Tanpa TMT', 'NIK' => '3471000000000103', 'TMT di Sekolah Ini' => null]),
            barisKaryawan(['Nama' => 'Salah TMT', 'NIK' => '3471000000000104', 'TMT di Sekolah Ini' => 'kemarin dulu']),
        ]);

        expect($impor->ringkasan['baru'])->toBe(4)->and($impor->ringkasan['peringatan'])->toBe(1);
        terapkanTemplate($impor);

        $tmt = fn (string $nik) => Karyawan::query()->where('nik', $nik)->first()->tmt_sekolah?->toDateString();
        expect($tmt('3471000000000101'))->toBe('2022-07-01')->and($tmt('3471000000000102'))->toBe('2021-01-15')
            ->and($tmt('3471000000000103'))->toBeNull()->and($tmt('3471000000000104'))->toBeNull();
    });

    it('Buat Akun = Ya membuat akun staf tanpa peran jabatan dan password awal', function () {
        terapkanTemplate(pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [barisKaryawan(['Buat Akun' => 'Ya'])]));

        $user = User::query()->find(Karyawan::query()->first()->user_id);
        expect($user->username)->toBe('3471000000000101')->and($user->tipe->value)->toBe('karyawan')
            ->and($user->getRoleNames()->all())->toBe([])
            ->and($user->hasRole(Peran::AdminTu->value))->toBeFalse()
            ->and($user->must_change_password)->toBeTrue()
            ->and(PasswordAwal::query()->where('user_id', $user->id)->value('kelompok'))->toBe('Staf');
    });

    it('impor ulang berkas yang sama tidak mengubah apa pun dan tidak membuat akun ganda', function () {
        terapkanTemplate(pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [barisKaryawan(['Buat Akun' => 'Ya'])]));
        $ulang = terapkanTemplate(pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [barisKaryawan(['Buat Akun' => 'Ya'])]));

        expect($ulang->ringkasan['tetap'])->toBe(1)->and($ulang->ringkasan['akun_dibuat'])->toBe(0)
            ->and(Karyawan::query()->count())->toBe(1)->and(User::query()->count())->toBe(1);
    });

    it('mengubah data bila NIK sama tetapi isi berbeda', function () {
        terapkanTemplate(pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [barisKaryawan()]));
        $ulang = terapkanTemplate(pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [barisKaryawan(['Jabatan' => 'Satpam'])]));

        expect($ulang->ringkasan['berubah'])->toBe(1)->and(Karyawan::query()->first()->jabatan)->toBe('Satpam');
    });

    it('menolak NIK kosong, bukan 16 digit, ganda di berkas, atau sudah milik guru', function () {
        Guru::query()->create(['nama' => 'Budi', 'nik' => '3471000000000199']);

        $impor = pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [
            barisKaryawan(['NIK' => null]),
            barisKaryawan(['Nama' => 'Pendek', 'NIK' => '12345']),
            barisKaryawan(['Nama' => 'Ilmiah', 'NIK' => '3.471E+15']),
            barisKaryawan(['Nama' => 'Guru Ganda', 'NIK' => '3471000000000199']),
            barisKaryawan(['Nama' => 'Pertama', 'NIK' => '3471000000000102']),
            barisKaryawan(['Nama' => 'Kedua', 'NIK' => '3471000000000102']),
        ]);

        $pesan = collect($impor->masalah)->pluck('pesan')->join(' | ');
        expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['bermasalah'])->toBe(5)
            ->and($pesan)->toContain('NIK kosong')->toContain('16 digit')->toContain('sudah terdaftar sebagai guru')->toContain('lebih dari sekali');
    });

    it('peringatan untuk email, nomor, jabatan, dan status di luar daftar, tetapi tetap tersimpan', function () {
        $impor = pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [
            barisKaryawan(['Email' => 'bukan-email', 'No. WhatsApp/HP' => '123', 'Jabatan' => 'Montir', 'Status Kepegawaian' => 'Magang']),
        ]);

        expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['peringatan'])->toBe(4);
        terapkanTemplate($impor);
        expect(Karyawan::query()->first()->email)->toBeNull()->and(Karyawan::query()->first()->jabatan)->toBe('Montir');
    });

    it('menyamakan huruf jabatan dan status dengan daftar', function () {
        terapkanTemplate(pratinjauTemplate(JenisImpor::Karyawan, TemplateKaryawan::KOLOM, [barisKaryawan(['Jabatan' => 'satpam', 'Status Kepegawaian' => 'ptt'])]));

        expect(Karyawan::query()->first()->jabatan)->toBe('Satpam')->and(Karyawan::query()->first()->status_kepegawaian)->toBe('PTT');
    });

    it('berkas template guru ditolak sebagai impor karyawan dengan pesan yang jelas', function () {
        $impor = pratinjauTemplate(JenisImpor::Karyawan, ['Nama', 'NIK', 'NIP', 'Status Kepegawaian'], [['Nama' => 'X', 'NIK' => '3471000000000103']]);

        expect($impor->status)->toBe('gagal')->and($impor->pesan_gagal)->toContain('Header tidak ditemukan');
    });
});

describe('impor ruang', function () {
    it('menyimpan ruang lengkap dengan jenis, kapasitas, kondisi, dan luas desimal koma', function () {
        $selesai = terapkanTemplate(pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [
            barisRuang(),
            barisRuang(['Kode' => null, 'Nama Ruang' => 'Lab Komputer', 'Jenis Ruang' => 'laboratorium', 'Kapasitas' => null, 'Kondisi' => 'rusak ringan', 'Luas (m2)' => null]),
        ]));

        $r = Ruang::query()->where('nama', 'X E-1')->first();
        expect($selesai->ringkasan['baru'])->toBe(2)->and($r->jenis)->toBe(JenisRuang::RuangKelas)->and($r->kapasitas)->toBe(36)
            ->and((float) $r->luas)->toBe(63.5)->and($r->kondisi->label())->toBe('Baik')->and($r->aktif)->toBeTrue()
            ->and(Ruang::query()->where('nama', 'Lab Komputer')->first()->jenis)->toBe(JenisRuang::Laboratorium)
            ->and(Ruang::query()->where('nama', 'Lab Komputer')->first()->kondisi->label())->toBe('Rusak ringan');
    });

    it('jenis Masjid/Mushola dan Ruang pertemuan dikenali, juga dengan penulisan singkat', function () {
        terapkanTemplate(pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [
            barisRuang(['Kode' => null, 'Nama Ruang' => 'Masjid Sekolah', 'Jenis Ruang' => 'Masjid/Mushola']),
            barisRuang(['Kode' => null, 'Nama Ruang' => 'Mushola Lama', 'Jenis Ruang' => 'mushola']),
            barisRuang(['Kode' => null, 'Nama Ruang' => 'Ruang Rapat', 'Jenis Ruang' => 'Pertemuan']),
            barisRuang(['Kode' => null, 'Nama Ruang' => 'Ruang Tamu', 'Jenis Ruang' => 'Ruang pertemuan']),
        ]));

        expect(Ruang::query()->where('nama', 'Masjid Sekolah')->first()->jenis)->toBe(JenisRuang::Mushola)
            ->and(Ruang::query()->where('nama', 'Mushola Lama')->first()->jenis)->toBe(JenisRuang::Mushola)
            ->and(Ruang::query()->where('nama', 'Ruang Rapat')->first()->jenis)->toBe(JenisRuang::Pertemuan)
            ->and(Ruang::query()->where('nama', 'Ruang Tamu')->first()->jenis)->toBe(JenisRuang::Pertemuan)
            ->and(JenisRuang::opsi())->toContain('Masjid/Mushola', 'Ruang pertemuan');
    });

    it('impor ulang tidak mengubah data (tanpa peduli huruf besar/kecil nama)', function () {
        terapkanTemplate(pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [barisRuang()]));
        $ulang = terapkanTemplate(pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [barisRuang(['Nama Ruang' => 'x e-1'])]));

        // nama berbeda huruf = ruang yang sama, tetapi isi nama berubah → "berubah", bukan ruang baru
        expect(Ruang::query()->count())->toBe(1)->and($ulang->ringkasan['baru'])->toBe(0);

        $tetap = terapkanTemplate(pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [barisRuang(['Nama Ruang' => 'x e-1'])]));
        expect($tetap->ringkasan['tetap'])->toBe(1);
    });

    it('tidak mengubah status aktif ruang yang sudah ada dan tidak menghapus yang tak ada di berkas', function () {
        terapkanTemplate(pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [barisRuang()]));
        Ruang::query()->where('nama', 'X E-1')->update(['aktif' => false]);
        Ruang::query()->create(['nama' => 'Gudang Lama', 'jenis' => 'gudang']);

        terapkanTemplate(pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [barisRuang(['Kapasitas' => 40])]));

        expect(Ruang::query()->where('nama', 'X E-1')->first())->aktif->toBeFalse()->kapasitas->toBe(40)
            ->and(Ruang::query()->where('nama', 'Gudang Lama')->exists())->toBeTrue();
    });

    it('menolak baris tanpa nama, jenis tak dikenal, kapasitas bukan angka, nama/kode ganda', function () {
        Ruang::query()->create(['nama' => 'Aula', 'kode' => 'AL-1', 'jenis' => 'aula']);

        $impor = pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [
            barisRuang(['Nama Ruang' => null]),
            barisRuang(['Nama Ruang' => 'Ruang Aneh', 'Jenis Ruang' => 'Kolam renang', 'Kode' => null]),
            barisRuang(['Nama Ruang' => 'Kapasitas Salah', 'Kapasitas' => 'tiga puluh', 'Kode' => null]),
            barisRuang(['Nama Ruang' => 'Kode Bentrok', 'Kode' => 'al-1']),
            barisRuang(['Nama Ruang' => 'Baik Satu', 'Kode' => 'B-1']),
            barisRuang(['Nama Ruang' => 'baik satu', 'Kode' => 'B-2']),
        ]);

        $pesan = collect($impor->masalah)->pluck('pesan')->join(' | ');
        expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['bermasalah'])->toBe(5)
            ->and($pesan)->toContain('Nama ruang kosong')->toContain('tidak dikenal')->toContain('harus angka bulat')
            ->toContain('sudah dipakai ruang "Aula"')->toContain('lebih dari sekali');
    });

    it('kondisi dan luas tak terbaca jadi peringatan, ruang tetap tersimpan', function () {
        $impor = pratinjauTemplate(JenisImpor::Ruang, TemplateRuang::KOLOM, [barisRuang(['Kondisi' => 'hancur', 'Luas (m2)' => 'luas sekali'])]);

        expect($impor->ringkasan['baru'])->toBe(1)->and($impor->ringkasan['peringatan'])->toBe(2);
        terapkanTemplate($impor);
        expect(Ruang::query()->first())->kondisi->toBeNull()->luas->toBeNull();
    });
});

describe('template Excel', function () {
    it('mengunduh template karyawan dan ruang yang dapat dibaca importer (kosong)', function () {
        $admin = User::factory()->create();
        $admin->assignRole(Peran::AdminTu->value);

        foreach ([['template-karyawan', 'template-karyawan.xlsx', TemplateKaryawan::class, JenisImpor::Karyawan], ['template-ruang', 'template-ruang.xlsx', TemplateRuang::class, JenisImpor::Ruang]] as [$rute, $nama, $kelas, $jenis]) {
            $this->actingAs($admin)->get('/alat/'.$rute)->assertOk()->assertDownload($nama);

            $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
            app($kelas)->tulis($path);
            expect(iterator_to_array(app(PembacaDapodik::class)->baris($path, $jenis)))->toBe([]);
            unlink($path);
        }
    });

    it('memuat dropdown dan format teks untuk kolom yang tepat', function () {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        app(TemplateRuang::class)->tulis($path);

        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        expect($sheet)->toContain('<dataValidations count="4">')->toContain('sqref="C6:C505"')->toContain('sqref="F6:F505"')
            ->toContain('Ruang kelas,Laboratorium')->toContain('Baik,Rusak ringan,Rusak berat')
            ->toContain('type="whole" operator="between"')->toContain('type="decimal" operator="greaterThanOrEqual"')
            ->and($sheet)->toMatch('/<col style="\d+" min="1" max="1"/');
    });

    it('template guru memuat dropdown status kepegawaian (GTT) dan jenis PTK, NIK 16 digit, serta kolom teks', function () {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        app(TemplateGuru::class)->tulis($path);

        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        expect($sheet)->toContain('GTT/PTT Provinsi')->toContain('Guru Honor Sekolah')->toContain('Guru Mapel,Guru BK')
            ->toContain('type="textLength" operator="equal"')->toContain('sqref="H6:H505"')->toContain('sqref="J6:J505"')
            ->and($sheet)->toContain('errorStyle="warning"')->and(preg_match_all('/<col style="\d+"/', $sheet))->toBe(8);
    });

    it('guru tidak tetap dari template guru terimpor lengkap dengan akun dan status disamakan dengan daftar', function () {
        $path = 'impor/gtt-'.uniqid().'.xlsx';
        BerkasTemplate::buat(Storage::disk('local')->path($path), TemplateGuru::KOLOM, [[
            'Nama' => 'Rina GTT', 'NIK' => '3471000000000301', 'NIP' => null, 'NUPTK' => null, 'JK' => 'P',
            'Status Kepegawaian' => 'gtt/ptt provinsi', 'Jenis PTK' => 'guru mapel', 'HP' => '081200000301', 'Email' => null,
        ]]);
        $impor = app(BuatPratinjauImpor::class)->jalankan($path, 'gtt.xlsx', JenisImpor::Guru);
        terapkanTemplate($impor);

        $guru = Guru::query()->where('nik', '3471000000000301')->first();
        expect($guru->status_kepegawaian)->toBe('GTT/PTT Provinsi')->and($guru->jenis_ptk)->toBe('Guru Mapel')
            ->and($guru->nip)->toBeNull()->and(User::query()->find($guru->user_id)->username)->toBe('3471000000000301');
    });

    it('template guru dan karyawan memuat kolom TMT di Sekolah Ini', function () {
        expect(TemplateGuru::KOLOM)->toContain('TMT di Sekolah Ini')->and(TemplateKaryawan::KOLOM)->toContain('TMT di Sekolah Ini');
    });

    it('TMT guru dari template tersimpan; impor Dapodik (tanpa kolom TMT) tidak menghapusnya', function () {
        $path = 'impor/tmt-'.uniqid().'.xlsx';
        BerkasTemplate::buat(Storage::disk('local')->path($path), TemplateGuru::KOLOM, [[
            'Nama' => 'Rina GTT', 'NIK' => '3471000000000302', 'Status Kepegawaian' => 'Guru Honor Sekolah', 'TMT di Sekolah Ini' => '15-07-2023',
        ]]);
        terapkanTemplate(app(BuatPratinjauImpor::class)->jalankan($path, 'gtt.xlsx', JenisImpor::Guru));
        expect(Guru::query()->where('nik', '3471000000000302')->first()->tmt_sekolah->toDateString())->toBe('2023-07-15');

        $dapodik = 'impor/dap-'.uniqid().'.xlsx';
        BerkasDapodik::buat(Storage::disk('local')->path($dapodik), JenisImpor::Guru, [['Nama' => 'Rina GTT', 'NIK' => '3471000000000302', 'Status Kepegawaian' => 'Guru Honor Sekolah']]);
        terapkanTemplate(app(BuatPratinjauImpor::class)->jalankan($dapodik, 'dapodik.xlsx', JenisImpor::Guru));

        expect(Guru::query()->where('nik', '3471000000000302')->first()->tmt_sekolah->toDateString())->toBe('2023-07-15');
    });

    it('template yang sudah diisi tetap terbaca (NIK disimpan sebagai teks)', function () {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        app(TemplateKaryawan::class)->tulis($path);

        $zip = new ZipArchive;
        $zip->open($path);
        expect($zip->getFromName('xl/styles.xml'))->toContain('numFmtId="49"');
        $zip->close();
        unlink($path);
    });
});
