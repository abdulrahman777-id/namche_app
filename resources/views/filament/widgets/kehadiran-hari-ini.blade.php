@php
    $chip = [
        'daun' => 'bg-daun-100 text-daun-700',
        'toska' => 'bg-toska-100 text-toska-700',
        'saga' => 'bg-saga-100 text-saga-600',
        'kunyit' => 'bg-kunyit-100 text-kunyit-700',
        'abu' => 'bg-slate-100 text-slate-600',
    ];
@endphp
<x-filament-widgets::widget>
    <div class="bayang-lembut h-full rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-daun-100 text-daun-700">
                    @svg('heroicon-o-calendar-days', 'size-6', ['aria-hidden' => 'true'])
                </span>
                <div>
                    <h3 class="text-base font-extrabold text-toska-950">Kehadiran hari ini</h3>
                    <p class="text-sm text-slate-500">Seluruh kelas, per jam pelajaran</p>
                </div>
            </div>
            @if ($urlDashboard)
                <a href="{{ $urlDashboard }}" class="shrink-0 text-sm font-semibold text-toska-700 hover:underline">Dashboard lengkap</a>
            @endif
        </div>

        <div class="mt-5 flex items-end gap-3">
            @if ($persen !== null)
                <p class="text-5xl font-extrabold leading-none text-daun-700">{{ rtrim(rtrim(number_format($persen, 1, ',', ''), '0'), ',') }}<span class="text-2xl">%</span></p>
                <p class="pb-1 text-sm text-slate-500">hadir dari {{ number_format($jamTercatat, 0, ',', '.') }} catatan presensi</p>
            @else
                <p class="text-lg font-bold text-slate-400">Belum ada presensi hari ini</p>
            @endif
        </div>

        <dl class="mt-5 grid grid-cols-3 gap-2">
            @foreach ($status as $s)
                <div class="rounded-xl px-3 py-2 {{ $chip[$s['warna']] }}">
                    <dt class="truncate text-xs font-semibold">{{ $s['label'] }}</dt>
                    <dd class="text-xl font-extrabold">{{ number_format($s['nilai'], 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-5">
            <div class="flex items-center justify-between text-sm">
                <span class="font-semibold text-slate-700">Sesi mengajar sudah diisi guru</span>
                <span class="font-bold text-toska-950">{{ $sesiTerisi }} dari {{ $sesiTotal }}</span>
            </div>
            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $sesiPersen }}" aria-valuemin="0" aria-valuemax="100" aria-label="Sesi yang sudah diisi">
                <div class="h-full rounded-full bg-toska-600" style="width: {{ $sesiPersen }}%"></div>
            </div>
            @if ($sesiTotal === 0)
                <p class="mt-2 text-xs text-slate-500">Belum ada sesi hari ini (akhir pekan, hari libur, atau jadwal belum dibuat).</p>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
