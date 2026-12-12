<x-filament-widgets::widget>
    <div class="bayang-lembut h-full rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-saga-100 text-saga-600">
                    @svg('heroicon-o-clock', 'size-6', ['aria-hidden' => 'true'])
                </span>
                <div>
                    <h3 class="text-base font-extrabold text-toska-950">Jam kosong hari ini</h3>
                    <p class="text-sm text-slate-500">Sesi yang sudah lewat tanpa presensi dan kemajuan kelas</p>
                </div>
            </div>
            <a href="{{ $url }}" class="shrink-0 text-sm font-semibold text-toska-700 hover:underline">Supervisi</a>
        </div>

        @if ($jumlah === 0)
            <p class="mt-4 rounded-xl bg-daun-50 px-4 py-3 text-sm font-semibold text-daun-800">Tidak ada jam kosong sampai saat ini.</p>
        @else
            <p class="mt-4 text-3xl font-extrabold text-saga-600">{{ $jumlah }} <span class="text-sm font-semibold text-slate-500">sesi</span></p>
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach ($daftar as $s)
                    <li class="flex items-center justify-between gap-3 py-2 text-sm">
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-slate-800">{{ $s->jadwal->guru->nama }}</span>
                            <span class="block truncate text-slate-500">{{ $s->kelas->nama }} &middot; {{ $s->jadwal->mataPelajaran->nama }}</span>
                        </span>
                        <span class="shrink-0 rounded-full bg-saga-50 px-2.5 py-1 text-xs font-bold text-saga-700">Jam {{ $s->jadwal->jamPelajaran->urutan }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($jumlah > count($daftar))
                <p class="mt-2 text-xs text-slate-500">dan {{ $jumlah - count($daftar) }} sesi lainnya</p>
            @endif
        @endif
    </div>
</x-filament-widgets::widget>
