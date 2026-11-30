<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? config('app.name') }} · {{ config('app.name') }}</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#176780">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <meta name="application-name" content="{{ config('app.name') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="SMAN 6">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-brand-50 text-slate-900 antialiased">
    <div id="banner-offline" hidden role="status" aria-live="polite" class="sticky top-0 z-20 bg-amber-100 px-4 py-2 text-center text-sm text-amber-950">
        Anda sedang offline. Yang tampil adalah salinan terakhir (hanya baca); menyimpan atau mengirim memerlukan koneksi.
    </div>
    <header class="sticky top-0 z-10 border-b border-brand-100 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-14 max-w-3xl items-center gap-3 px-4">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2 font-semibold text-brand-800" aria-label="Beranda">
                <img src="{{ asset('images/logo-sman6.png') }}" alt="" class="size-8 object-contain">
                <span class="text-sm">SMAN 6 Yogyakarta</span>
            </a>
            <nav class="ml-auto flex items-center gap-1 text-sm">
                <a href="{{ route('beranda') }}" class="rounded-lg px-3 py-2 text-brand-700 hover:bg-brand-50">Beranda</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-3xl px-4 pb-24 pt-5">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
