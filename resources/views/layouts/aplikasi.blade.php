<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? config('app.name') }} · {{ config('app.name') }}</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#145268">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <meta name="application-name" content="{{ config('app.name') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="SMAN 6">

    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-latar text-slate-900 antialiased">
    <div id="banner-offline" hidden role="status" aria-live="polite" class="sticky top-0 z-20 bg-amber-100 px-4 py-2 text-center text-sm text-amber-950">
        Anda sedang offline. Yang tampil adalah salinan terakhir (hanya baca); menyimpan atau mengirim memerlukan koneksi.
    </div>
    <header class="sticky top-0 z-10 bg-brand-800 text-white shadow-sm shadow-brand-950/20">
        <div class="mx-auto flex h-16 max-w-3xl items-center gap-3 px-4">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5 rounded-lg" aria-label="Beranda">
                <img src="{{ asset('images/logo-sman6.png') }}" alt="" class="size-10 object-contain">
                <span class="leading-tight">
                    <span class="block text-[0.95rem] font-extrabold">SMAN 6 Yogyakarta</span>
                    <span class="block text-xs text-brand-100">Aplikasi sekolah</span>
                </span>
            </a>
            @unless (request()->routeIs('beranda'))
                <nav class="ml-auto text-sm">
                    <a href="{{ route('beranda') }}" class="inline-flex h-10 items-center rounded-full bg-white/10 px-4 font-semibold text-white ring-1 ring-white/25 hover:bg-white/20">Beranda</a>
                </nav>
            @endunless
        </div>
    </header>

    <main class="mx-auto w-full max-w-3xl px-4 pb-24 pt-5">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
