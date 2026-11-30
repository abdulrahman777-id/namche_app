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
    <div class="h-1.5 bg-gradient-to-r from-brand-700 via-brand-400 to-emas" aria-hidden="true"></div>
    <main class="mx-auto flex min-h-dvh w-full max-w-md flex-col justify-center px-4 py-8">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
