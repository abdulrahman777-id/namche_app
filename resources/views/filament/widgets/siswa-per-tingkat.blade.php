@php
    $batang = ['toska' => 'bg-toska-600', 'daun' => 'bg-daun-600', 'kunyit' => 'bg-kunyit-400'];
@endphp
<x-filament-widgets::widget>
    <div class="bayang-lembut h-full rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <div class="flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-toska-100 text-toska-700">
                @svg('heroicon-o-chart-bar-square', 'size-6', ['aria-hidden' => 'true'])
            </span>
            <div>
                <h3 class="text-base font-extrabold text-toska-950">Siswa per tingkat</h3>
                <p class="text-sm text-slate-500">{{ number_format($total, 0, ',', '.') }} siswa{{ $tahun ? ' · tahun ajaran '.$tahun : '' }}</p>
            </div>
        </div>

        <ul class="mt-5 space-y-4">
            @foreach ($baris as $b)
                <li>
                    <div class="flex items-baseline justify-between text-sm">
                        <span class="font-semibold text-slate-700">{{ $b['label'] }}</span>
                        <span class="text-slate-500"><strong class="text-base font-extrabold text-toska-950">{{ number_format($b['siswa'], 0, ',', '.') }}</strong> siswa &middot; {{ $b['kelas'] }} kelas</span>
                    </div>
                    <div class="mt-1.5 h-3 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full {{ $batang[$b['warna']] }}" style="width: {{ round($b['siswa'] / $maks * 100) }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-filament-widgets::widget>
