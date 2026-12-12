<x-filament-widgets::widget>
    <div class="bayang-lembut latar-utama rounded-2xl p-6 text-white">
        <p class="text-sm font-semibold opacity-90">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
        <h2 class="mt-1 text-2xl font-extrabold">Selamat datang, {{ $nama }}</h2>
        <p class="mt-1 text-sm opacity-90">Pengisian sesi mengajar oleh guru, {{ $bulan }}.</p>

        <dl class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                ['Sesi terjadwal (sudah lewat)', $total['terjadwal'], 'text-white'],
                ['Guru mengajar', $total['mengajar'].' ('.$total['persen'].'%)', 'text-white'],
                ['Digantikan guru lain', $total['pengganti'], 'text-white'],
                ['Izin disetujui', $total['izin'], 'text-white'],
                ['Jam kosong', $total['jam_kosong'], 'text-kunyit-200'],
            ] as [$label, $nilai, $warna])
                <div class="rounded-xl bg-white/15 px-4 py-3 ring-1 ring-white/20">
                    <dt class="text-xs font-semibold uppercase tracking-wide opacity-90">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-extrabold {{ $warna }}">{{ $nilai }}</dd>
                </div>
            @endforeach
        </dl>
        <a href="{{ $url }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold underline underline-offset-4">Rekap per guru &rarr;</a>
    </div>
</x-filament-widgets::widget>
