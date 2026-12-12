<?php

use Database\Seeders\PeranDanIzinSeeder;

require_once __DIR__.'/../Izin/DasarIzin.php';

beforeEach(function () {
    $this->seed(PeranDanIzinSeeder::class);
});

/** @return list<string> pola regex PHP dari daftar HALAMAN_BACA di sw.js */
function polaHalamanBaca(): array
{
    $js = file_get_contents(public_path('sw.js'));
    preg_match('/const HALAMAN_BACA = \[(.*?)\];/s', $js, $m);

    return array_map(fn ($p) => '~'.str_replace('\/', '/', trim(trim($p), '/')).'~', array_filter(array_map('trim', explode(',', $m[1] ?? ''))));
}

describe('service worker', function () {
    it('hanya menyimpan halaman baca yang aman untuk perangkat bersama', function () {
        $pola = polaHalamanBaca();
        $cocok = fn (string $path) => collect($pola)->contains(fn ($p) => preg_match($p, $path) === 1);

        foreach (['/beranda', '/izin', '/izin/12', '/presensi', '/pengumuman', '/guru/sesi'] as $boleh) {
            expect($cocok($boleh))->toBeTrue("{$boleh} seharusnya dapat dibaca offline");
        }
        foreach (['/bk', '/bk/siswa/3', '/izin/12/lampiran', '/izin/harian/baru', '/persetujuan', '/dashboard', '/dashboard/cetak', '/supervisi',
            '/admin', '/admin/pengguna/siswas', '/verifikasi-wa', '/ganti-password', '/pengumuman/kelola', '/guru/sesi/5', '/wali/rekap', '/jurnal', '/masuk'] as $dilarang) {
            expect($cocok($dilarang))->toBeFalse("{$dilarang} tidak boleh disimpan offline");
        }
    });

    it('berlaku 12 jam, memakai jaringan dulu, dan dibersihkan lewat pesan serta halaman masuk', function () {
        $js = file_get_contents(public_path('sw.js'));

        expect($js)->toContain('12 * 60 * 60 * 1000')->toContain('jaringanDulu')->toContain("tipe === 'bersihkan'")->toContain("url.pathname === '/masuk'")
            ->toContain("if (request.method !== 'GET') return;"); // aksi tulis tidak pernah di-cache
    });
});

describe('manifest', function () {
    it('lengkap untuk dipasang di layar utama', function () {
        $m = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        expect($m)->toMatchArray(['display' => 'standalone', 'lang' => 'id', 'start_url' => '/beranda', 'scope' => '/'])
            ->and($m['name'])->not->toBeEmpty()->and($m['short_name'])->not->toBeEmpty()->and($m['theme_color'])->toBe('#176780')->and($m['background_color'])->toBe('#ecfafd');

        $ukuran = collect($m['icons'])->pluck('sizes')->all();
        expect($ukuran)->toContain('192x192')->toContain('512x512')
            ->and(collect($m['icons'])->pluck('purpose')->all())->toContain('maskable');
        foreach ($m['icons'] as $ikon) {
            expect(file_exists(public_path(ltrim($ikon['src'], '/'))))->toBeTrue($ikon['src']);
        }
    });

    it('pintasan mengarah ke halaman tugas utama yang ada', function () {
        $m = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $urls = collect($m['shortcuts'])->pluck('url')->all();

        expect($urls)->toBe(['/presensi', '/izin', '/pengumuman']);
        foreach ($m['shortcuts'] as $s) {
            expect(file_exists(public_path(ltrim($s['icons'][0]['src'], '/'))))->toBeTrue();
        }
    });
});

describe('antarmuka offline', function () {
    it('kedua tata letak memuat banner offline dan petunjuk pasang', function () {
        $d = siapkanIzin();

        $beranda = $this->actingAs($d['userOrtuAni'])->get(route('beranda'))->assertOk();
        $beranda->assertSee('id="banner-offline"', false)->assertSee('manifest.webmanifest', false)->assertSee('apple-mobile-web-app-capable', false);

        auth()->logout();
        $this->get(route('masuk'))->assertOk()->assertSee('id="banner-offline"', false)->assertSee('manifest.webmanifest', false);

        $this->actingAs($d['userOrtuAni'])->get(route('pengumuman'))->assertOk()->assertSee('id="banner-offline"', false);
    });

    it('halaman offline.html tersedia dan tidak memuat data pribadi', function () {
        $html = file_get_contents(public_path('offline.html'));

        expect($html)->toContain('Tidak ada koneksi')->not->toContain('csrf');
    });

    it('keluar membersihkan salinan offline lewat Clear-Site-Data', function () {
        $d = siapkanIzin();

        $this->actingAs($d['userBudi'])->post(route('keluar'))->assertRedirect(route('masuk'))->assertHeader('Clear-Site-Data', '"cache"');
    });
});
