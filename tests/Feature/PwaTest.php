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

it('tidak menyimpan halaman HTML ke cache service worker', function () {
    $sw = file_get_contents(public_path('sw.js'));

    // Hanya aset /build/ yang di-cache; navigasi memakai jaringan.
    expect($sw)->toContain("request.mode === 'navigate'")
        ->and($sw)->toContain("startsWith('/build/')");
});

it('halaman masuk memasang manifest dan mendaftarkan service worker', function () {
    $this->get('/masuk')
        ->assertOk()
        ->assertSee('manifest.webmanifest', false)
        ->assertSee("serviceWorker.register('/sw.js')", false)
        ->assertSee('viewport', false);
});
