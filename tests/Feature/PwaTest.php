<?php

it('menyediakan manifest PWA yang valid', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest)->toHaveKeys(['name', 'short_name', 'start_url', 'display', 'icons', 'theme_color', 'background_color'])
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['lang'])->toBe('id');

    $ukuran = collect($manifest['icons'])->pluck('sizes')->all();
    expect($ukuran)->toContain('192x192')->toContain('512x512');

    foreach ($manifest['icons'] as $ikon) {
        expect(file_exists(public_path(ltrim($ikon['src'], '/'))))->toBeTrue($ikon['src']);
    }
});

it('menyediakan service worker dan halaman offline', function () {
    expect(file_exists(public_path('sw.js')))->toBeTrue()
        ->and(file_exists(public_path('offline.html')))->toBeTrue();
});

it('hanya menyimpan aset dan daftar halaman baca tertentu (lihat Fase7/PwaTest)', function () {
    $sw = file_get_contents(public_path('sw.js'));

    // Navigasi memakai jaringan; hanya HALAMAN_BACA yang punya salinan offline.
    expect($sw)->toContain("request.mode === 'navigate'")
        ->and($sw)->toContain("startsWith('/build/')")
        ->and($sw)->toContain('HALAMAN_BACA');
});

it('halaman masuk memasang manifest dan skrip aplikasi mendaftarkan service worker', function () {
    $this->get('/masuk')
        ->assertOk()
        ->assertSee('manifest.webmanifest', false)
        ->assertSee('viewport', false);

    // Pendaftaran berada di resources/js/app.js (dimuat Vite pada setiap tata letak).
    expect(file_get_contents(resource_path('js/app.js')))->toContain("serviceWorker.register('/sw.js')");
});

it('memakai logo sekolah untuk halaman masuk dan ikon PWA', function () {
    expect(file_exists(public_path('images/logo-sman6.png')))->toBeTrue();

    $ikon = getimagesize(public_path('icons/icon-512.png'));
    $maskable = getimagesize(public_path('icons/icon-maskable-512.png'));

    expect($ikon[0])->toBe(512)->and($ikon[1])->toBe(512)
        ->and($maskable[0])->toBe(512)->and($maskable[1])->toBe(512);

    $this->get('/masuk')->assertOk()->assertSee('images/logo-sman6.png', false)->assertSee('Logo SMAN 6 Yogyakarta', false);
});

it('warna tema pada manifest, meta, dan CSS berasal dari palet logo yang sama', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
    $css = file_get_contents(resource_path('css/app.css'));

    expect($manifest['theme_color'])->toBe('#176780')
        ->and($css)->toContain('--color-brand-700: #176780')
        ->and($css)->toContain('--color-brand-400: #4ab8d1');

    $this->get('/masuk')->assertSee('<meta name="theme-color" content="#176780">', false);
});

it('tombol dan teks aksi memakai tingkat warna yang kontrasnya memenuhi AA terhadap putih', function () {
    $luminans = function (string $hex): float {
        [$r, $g, $b] = array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
        $f = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $f($r) + 0.7152 * $f($g) + 0.0722 * $f($b);
    };
    $kontras = fn (string $a, string $b) => (max($luminans($a), $luminans($b)) + 0.05) / (min($luminans($a), $luminans($b)) + 0.05);

    // Tingkat 700 dipakai untuk tombol utama dan 600 untuk fokus/tepi.
    expect($kontras('#ffffff', '#176780'))->toBeGreaterThanOrEqual(4.5)
        ->and($kontras('#ffffff', '#145268'))->toBeGreaterThanOrEqual(4.5);
});
