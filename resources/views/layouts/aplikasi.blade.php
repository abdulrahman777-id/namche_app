<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? config('app.name') }} · {{ config('app.name') }}</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#f5f8f9">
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
    @php
        /** @var \App\Models\User|null $pengguna */
        $pengguna = auth()->user();
        $navBawah = $pengguna ? app(\App\Support\MenuAplikasi::class)->navigasiBawah($pengguna) : [];
    @endphp
    <header class="sticky top-0 z-20 border-b border-slate-200/70 bg-white/85 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-3xl items-center gap-3 px-4">
            <a href="{{ route('beranda') }}" class="flex min-w-0 items-center gap-2.5 rounded-lg" aria-label="Beranda">
                <img src="{{ asset('images/logo-sman6.png') }}" alt="" class="size-9 object-contain">
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-[0.95rem] font-extrabold text-brand-950">SMAN 6 Yogyakarta</span>
                    <span class="block text-xs font-medium text-slate-500">Aplikasi sekolah</span>
                </span>
            </a>
            @if ($pengguna)
                <a href="{{ route('beranda') }}#akun" class="ml-auto flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-extrabold text-brand-800 ring-2 ring-white" aria-label="Akun {{ $pengguna->name }}">
                    {{ \Illuminate\Support\Str::of($pengguna->name)->explode(' ')->filter()->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->join('') }}
                </a>
            @endif
        </div>
    </header>

    <main class="mx-auto w-full max-w-3xl px-4 pb-32 pt-5">
        {{ $slot }}
    </main>

    @if ($navBawah !== [])
        <nav aria-label="Navigasi utama" class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200/70 bg-white/90 pb-[env(safe-area-inset-bottom)] backdrop-blur-md">
            <ul class="mx-auto grid max-w-3xl px-2" style="grid-template-columns: repeat({{ count($navBawah) }}, minmax(0, 1fr))">
                @foreach ($navBawah as $n)
                    @php $aktif = request()->routeIs($n['rute']) || ($n['rute'] !== 'beranda' && request()->routeIs($n['rute'].'.*')); @endphp
                    <li>
                        <a href="{{ $n['url'] }}" @if ($aktif) aria-current="page" @endif
                           @class(['flex h-16 flex-col items-center justify-center gap-1 text-[0.7rem] font-semibold', 'text-brand-700' => $aktif, 'text-slate-500 hover:text-brand-700' => ! $aktif])>
                            <span @class(['flex h-7 w-12 items-center justify-center rounded-full', 'bg-brand-100' => $aktif])>
                                @svg(($aktif ? 'heroicon-s-' : 'heroicon-o-').$n['ikon'], 'size-[1.35rem]', ['aria-hidden' => 'true'])
                            </span>
                            <span class="max-w-full truncate">{{ $n['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    @livewireScripts
</body>
</html>
