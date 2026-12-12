@php
    $jam = (int) now()->format('G');
    $salam = match (true) { $jam < 11 => 'Selamat pagi', $jam < 15 => 'Selamat siang', $jam < 18 => 'Selamat sore', default => 'Selamat malam' };

    // Kotak ikon per keluarga warna (lihat docs/TEMA.md).
    $chip = [
        'daun' => 'bg-daun-100 text-daun-700',
        'kunyit' => 'bg-kunyit-100 text-kunyit-700',
        'saga' => 'bg-saga-100 text-saga-600',
        'toska' => 'bg-brand-100 text-brand-700',
    ];
    $utama = $menu[0] ?? null;
    $lainnya = array_slice($menu, 1);
@endphp

<div class="space-y-6">
    @if (session('status'))
        <p class="rounded-2xl bg-daun-50 px-4 py-3 text-sm font-medium text-daun-800 ring-1 ring-daun-200" role="status">{{ session('status') }}</p>
    @endif

    <section class="latar-utama relative overflow-hidden rounded-[1.75rem] px-5 pb-6 pt-5 text-white shadow-lg shadow-brand-900/20 sm:px-7 sm:pb-7" aria-labelledby="sapaan">
        <p class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold backdrop-blur-sm">
            @svg('heroicon-o-calendar', 'size-4', ['aria-hidden' => 'true'])
            {{ now()->translatedFormat('l, j F Y') }}
        </p>
        <p class="mt-5 text-base font-medium text-brand-100">{{ $salam }},</p>
        <h1 id="sapaan" class="text-[1.8rem] font-extrabold leading-[1.15] sm:text-4xl">{{ $user->name }}</h1>
        @if ($peran->isNotEmpty())
            <ul class="mt-4 flex flex-wrap gap-2" aria-label="Peran">
                @foreach ($peran as $p)
                    <li class="rounded-full bg-kunyit-300 px-3 py-1 text-xs font-bold text-kunyit-900">{{ \App\Enums\Peran::tryFrom($p)?->label() ?? $p }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($utama)
        <a href="{{ $utama['url'] }}" class="bayang-lembut group flex items-center gap-4 rounded-3xl bg-white p-4 ring-1 ring-slate-200/70 hover:ring-brand-300">
            <span class="chip-ikon size-14 rounded-2xl {{ $chip[$utama['warna']] }}">@svg('heroicon-o-'.$utama['ikon'], 'size-7', ['aria-hidden' => 'true'])</span>
            <span class="min-w-0 flex-1">
                <span class="block text-lg font-bold leading-snug text-brand-950">{{ $utama['judul'] }}</span>
                <span class="block text-sm text-slate-500">{{ $utama['ket'] }}</span>
            </span>
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white group-hover:bg-brand-800">
                @svg('heroicon-m-chevron-right', 'size-5', ['aria-hidden' => 'true'])
            </span>
        </a>
    @endif

    @if ($lainnya !== [] || $aksesPanel)
        <nav aria-labelledby="judul-menu">
            <h2 id="judul-menu" class="mb-3 px-1 text-base font-bold text-brand-950">Menu</h2>
            <ul class="grid grid-cols-2 gap-3">
                @foreach ($lainnya as $m)
                    <li>
                        <a href="{{ $m['url'] }}" class="bayang-lembut flex h-full flex-col gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 hover:ring-brand-300">
                            <span class="flex items-start justify-between gap-2">
                                <span class="chip-ikon {{ $chip[$m['warna']] }}">@svg('heroicon-o-'.$m['ikon'], 'size-6', ['aria-hidden' => 'true'])</span>
                                @if ($m['angka'] > 0)
                                    <span class="rounded-full bg-saga-600 px-2 py-0.5 text-xs font-bold text-white" aria-hidden="true">{{ $m['angka'] }}</span>
                                @endif
                            </span>
                            <span>
                                <span class="block font-bold leading-snug text-brand-950">{{ $m['judul'] }}</span>
                                <span class="mt-0.5 block text-[0.8rem] leading-snug text-slate-500">{{ $m['ket'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
                @if ($aksesPanel)
                    <li class="col-span-2">
                        <a href="{{ url('/admin') }}" class="flex items-center gap-3 rounded-2xl bg-brand-950 p-4 text-white hover:bg-brand-900">
                            <span class="chip-ikon bg-white/10 text-kunyit-300">@svg('heroicon-o-cog-6-tooth', 'size-6', ['aria-hidden' => 'true'])</span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold">Buka panel admin</span>
                                <span class="block text-[0.8rem] text-brand-200">Data induk, akun, dan pengaturan sekolah</span>
                            </span>
                            @svg('heroicon-m-chevron-right', 'size-5 text-brand-300', ['aria-hidden' => 'true'])
                        </a>
                    </li>
                @endif
            </ul>
        </nav>
    @endif

    <section id="akun" aria-labelledby="judul-akun" class="scroll-mt-20">
        <h2 id="judul-akun" class="mb-3 px-1 text-base font-bold text-brand-950">Akun</h2>
        <div class="bayang-lembut divide-y divide-slate-100 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70">
            @if ($nomorWa)
                <a href="{{ route('verifikasi.wa') }}" class="flex min-h-15 items-center gap-3 px-4 py-3 hover:bg-slate-50">
                    <span class="chip-ikon size-9 rounded-lg bg-daun-100 text-daun-700">@svg('heroicon-o-device-phone-mobile', 'size-5', ['aria-hidden' => 'true'])</span>
                    <span class="flex-1 font-semibold text-brand-950">Nomor WhatsApp</span>
                    @if ($nomorWaBelumVerifikasi) <span class="rounded-full bg-kunyit-100 px-2.5 py-0.5 text-xs font-bold text-kunyit-900">Belum diverifikasi</span> @endif
                    @svg('heroicon-m-chevron-right', 'size-5 text-slate-400', ['aria-hidden' => 'true'])
                </a>
            @endif
            <a href="{{ route('password.ganti') }}" class="flex min-h-15 items-center gap-3 px-4 py-3 hover:bg-slate-50">
                <span class="chip-ikon size-9 rounded-lg bg-brand-100 text-brand-700">@svg('heroicon-o-key', 'size-5', ['aria-hidden' => 'true'])</span>
                <span class="flex-1 font-semibold text-brand-950">Ganti password</span>
                @svg('heroicon-m-chevron-right', 'size-5 text-slate-400', ['aria-hidden' => 'true'])
            </a>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <button type="submit" class="flex min-h-15 w-full items-center gap-3 px-4 py-3 text-left hover:bg-saga-50">
                    <span class="chip-ikon size-9 rounded-lg bg-saga-100 text-saga-600">@svg('heroicon-o-arrow-right-start-on-rectangle', 'size-5', ['aria-hidden' => 'true'])</span>
                    <span class="flex-1 font-semibold text-saga-700">Keluar</span>
                </button>
            </form>
        </div>
    </section>
</div>
