<div class="space-y-4">
    @if (session('status'))
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p>
    @endif

    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-brand-100">
        <p class="text-sm text-slate-600">Selamat datang,</p>
        <h1 class="text-xl font-semibold">{{ $user->name }}</h1>
        @if ($peran->isNotEmpty())
            <p class="mt-1 text-sm text-slate-600">{{ $peran->map(fn ($p) => \App\Enums\Peran::tryFrom($p)?->label() ?? $p)->join(', ') }}</p>
        @endif
    </div>

    @if ($menu['sesi'] || $menu['rekap'] || $menu['jurnal'] || $menu['izin'] || $menu['persetujuan'] || $menu['presensiSaya'] || $menu['dashboard'] || $menu['supervisi'] || $menu['bk'])
        <nav aria-label="Menu utama" class="flex flex-col gap-2">
            @if ($menu['dashboard'])
                <a href="{{ route('dashboard') }}" class="flex h-14 items-center justify-center rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">Dashboard kehadiran</a>
            @endif
            @if ($menu['supervisi'])
                <a href="{{ route('supervisi') }}" class="flex h-14 items-center justify-center rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">Supervisi mengajar</a>
            @endif
            @if ($menu['bk'])
                <a href="{{ route('bk') }}" class="flex h-14 items-center justify-center rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">Bimbingan konseling</a>
            @endif
            @if ($menu['presensiSaya'])
                <a href="{{ route('presensi.saya') }}" class="flex h-14 items-center justify-center rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">Lihat presensi</a>
            @endif
            @if ($menu['izin'])
                <a href="{{ route('izin') }}" class="flex h-14 items-center justify-center rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">{{ $menu['izinHarian'] ? 'Izin anak' : 'Izin tidak mengikuti pelajaran' }}</a>
            @endif
            @if ($menu['persetujuan'])
                <a href="{{ route('persetujuan') }}" class="flex h-14 items-center justify-center gap-2 rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">
                    Persetujuan izin
                    @if ($jumlahPersetujuan > 0) <span class="rounded-full bg-white px-2 py-0.5 text-sm font-semibold text-brand-800" aria-label="{{ $jumlahPersetujuan }} menunggu">{{ $jumlahPersetujuan }}</span> @endif
                </a>
            @endif
            @if ($menu['sesi'])
                <a href="{{ route('guru.sesi') }}" class="flex h-14 items-center justify-center rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">Sesi mengajar hari ini</a>
            @endif
            @if ($menu['rekap'])
                <a href="{{ route('wali.rekap') }}" class="flex h-14 items-center justify-center rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">Rekap kelas dan koreksi presensi</a>
            @endif
            @if ($menu['jurnal'])
                <a href="{{ route('jurnal') }}" class="flex h-14 items-center justify-center rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Jurnal mengajar</a>
            @endif
        </nav>
    @endif

    <div class="flex flex-col gap-2">
        <a href="{{ route('pengumuman') }}" class="flex h-12 items-center justify-center gap-2 rounded-lg bg-white text-base font-medium ring-1 ring-brand-200 hover:bg-brand-50">
            Pengumuman
            @if ($pengumumanBaru > 0) <span class="rounded-full bg-brand-700 px-2 py-0.5 text-xs font-semibold text-white" aria-label="{{ $pengumumanBaru }} baru">{{ $pengumumanBaru }} baru</span> @endif
        </a>
        @can(\App\Enums\Izin::AksesPanelAdmin->value)
            <a href="{{ url('/admin') }}" class="flex h-12 items-center justify-center rounded-lg bg-brand-700 text-base font-medium text-white hover:bg-brand-800">Buka panel admin</a>
        @endcan
        @if ($menu['nomorWa'])
            <a href="{{ route('verifikasi.wa') }}" class="flex h-12 items-center justify-center gap-2 rounded-lg bg-white text-base font-medium ring-1 ring-brand-200 hover:bg-brand-50">
                Nomor WhatsApp
                @if ($nomorWaBelumVerifikasi) <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">Belum diverifikasi</span> @endif
            </a>
        @endif
        <a href="{{ route('password.ganti') }}" class="flex h-12 items-center justify-center rounded-lg bg-white text-base font-medium ring-1 ring-brand-200 hover:bg-brand-50">Ganti password</a>
        <form method="POST" action="{{ route('keluar') }}">
            @csrf
            <button type="submit" class="h-12 w-full rounded-lg bg-white text-base font-medium text-red-700 ring-1 ring-brand-200 hover:bg-red-50">Keluar</button>
        </form>
    </div>
</div>
