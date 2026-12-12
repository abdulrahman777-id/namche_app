@php
    $ringkas = fn ($b) => $b['persen'] === null ? '—' : $b['persen'].'%';
    $tingkatRomawi = [10 => 'X', 11 => 'XI', 12 => 'XII'];
@endphp
<div class="space-y-4">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-brand-100 text-brand-700">@svg('heroicon-o-chart-bar-square', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Dashboard kehadiran</span></h1>
        <p class="text-sm text-slate-600">{{ $data['dari']->translatedFormat('d F Y') }}@if (! $data['dari']->isSameDay($data['sampai'])) – {{ $data['sampai']->translatedFormat('d F Y') }}@endif
            @if ($data['terbatas']) · kelas yang Anda ampu @endif</p>
    </div>

    <form class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100" wire:submit.prevent>
        <div class="grid grid-cols-2 gap-3">
            <div class="col-span-2 sm:col-span-1">
                <label for="periode" class="mb-1 block text-sm font-medium">Periode</label>
                <select id="periode" wire:model.live="periode" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    @foreach ($periodeOpsi as $k => $l) <option value="{{ $k }}">{{ $l }}</option> @endforeach
                </select>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <label for="kelas" class="mb-1 block text-sm font-medium">Kelas</label>
                <select id="kelas" wire:model.live="kelasId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    <option value="">Semua kelas</option>
                    @foreach ($data['kelasOpsi'] as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
                </select>
            </div>
            @if ($periode === 'kustom')
                <div>
                    <label for="dari" class="mb-1 block text-sm font-medium">Dari</label>
                    <input id="dari" type="date" wire:model.live="dari" class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                </div>
                <div>
                    <label for="sampai" class="mb-1 block text-sm font-medium">Sampai</label>
                    <input id="sampai" type="date" wire:model.live="sampai" class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                </div>
            @endif
            @if ($tahunOpsi->count() > 1)
                <div class="col-span-2">
                    <label for="ta" class="mb-1 block text-sm font-medium">Tahun ajaran</label>
                    <select id="ta" wire:model.live="tahunAjaranId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Tahun ajaran aktif</option>
                        @foreach ($tahunOpsi as $ta) <option value="{{ $ta->id }}">{{ $ta->nama }}</option> @endforeach
                    </select>
                </div>
            @endif
        </div>
        @if ($data['galat']) <p class="text-sm text-amber-800" role="status">{{ $data['galat'] }}</p> @endif
    </form>

    <div class="flex gap-2">
        <a href="{{ $urlEkspor }}" class="inline-flex h-12 flex-1 items-center justify-center rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Unduh Excel</a>
        <a href="{{ $urlCetak }}" target="_blank" rel="noopener" class="inline-flex h-12 flex-1 items-center justify-center rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Cetak / PDF</a>
    </div>

    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <p class="text-sm text-slate-600">Kehadiran</p>
        <p class="text-4xl font-semibold text-brand-800">{{ $ringkas($data['total']) }}</p>
        <p class="mt-1 text-xs text-slate-600">Hadir + terlambat dibagi seluruh jam pelajaran tercatat ({{ number_format($data['total']['total'], 0, ',', '.') }} baris).</p>
        <dl class="mt-3 grid grid-cols-3 gap-2 text-center text-sm">
            @foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'sakit' => 'Sakit', 'izin' => 'Izin', 'izin_tidak_ikut' => 'Izin tidak ikut', 'alpa' => 'Alpa'] as $k => $l)
                <div class="rounded-lg bg-brand-50 px-1 py-2 ring-1 ring-brand-100"><dt class="text-xs text-slate-700">{{ $l }}</dt><dd class="text-lg font-semibold">{{ number_format($data['total'][$k], 0, ',', '.') }}</dd></div>
            @endforeach
        </dl>
    </div>

    @if ($data['perAngkatan']->isNotEmpty())
        <section aria-labelledby="angkatan" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
            <h2 id="angkatan" class="text-base font-semibold">Per angkatan</h2>
            <ul class="mt-2 divide-y divide-brand-50">
                @foreach ($data['perAngkatan'] as $a)
                    <li class="flex items-center justify-between py-2 text-sm"><span>Angkatan {{ $tingkatRomawi[$a['tingkat']] ?? $a['tingkat'] }}</span><span class="font-semibold">{{ $ringkas($a) }} <span class="font-normal text-slate-600">· alpa {{ $a['alpa'] }}</span></span></li>
                @endforeach
            </ul>
        </section>
    @endif

    <section aria-labelledby="kelas-h" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <h2 id="kelas-h" class="text-base font-semibold">Per kelas</h2>
        <div class="mt-2 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs text-slate-600"><tr><th class="py-1 pr-2 font-medium">Kelas</th><th class="px-1 text-right font-medium">Hadir</th><th class="px-1 text-right font-medium">Sakit/Izin</th><th class="px-1 text-right font-medium">Alpa</th><th class="pl-2 text-right font-medium">% hadir</th></tr></thead>
                <tbody class="divide-y divide-brand-50">
                @forelse ($data['perKelas'] as $k)
                    <tr>
                        <th scope="row" class="py-2 pr-2 font-medium">{{ $k['kelas'] }}</th>
                        <td class="px-1 text-right">{{ $k['hadir'] + $k['terlambat'] }}</td>
                        <td class="px-1 text-right">{{ $k['sakit'] + $k['izin'] + $k['izin_tidak_ikut'] }}</td>
                        <td class="px-1 text-right {{ $k['alpa'] > 0 ? 'font-semibold text-red-800' : '' }}">{{ $k['alpa'] }}</td>
                        <td class="pl-2 text-right font-semibold">{{ $ringkas($k) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-center text-slate-600">Tidak ada kelas pada pilihan ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($data['tren']->isNotEmpty())
        <section aria-labelledby="tren" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
            <h2 id="tren" class="text-base font-semibold">Tren kehadiran</h2>
            <ul class="mt-2 space-y-1.5">
                @foreach ($data['tren']->take(-31) as $t)
                    <li class="flex items-center gap-2 text-xs">
                        <span class="w-20 shrink-0 text-slate-700">{{ $t['label'] }}</span>
                        <span class="h-3 flex-1 overflow-hidden rounded bg-brand-50" aria-hidden="true"><span class="block h-full rounded bg-brand-600" style="width: {{ $t['persen'] ?? 0 }}%"></span></span>
                        <span class="w-12 shrink-0 text-right font-medium">{{ $t['persen'] === null ? '—' : $t['persen'].'%' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section aria-labelledby="alpa" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <h2 id="alpa" class="text-base font-semibold">Alpa berulang</h2>
        <p class="text-xs text-slate-600">Alpa pada {{ $data['ambang'] }} hari atau lebih dalam {{ $data['jendela'] }} hari terakhir.</p>
        <ul class="mt-2 divide-y divide-brand-50">
            @forelse ($data['alpaBerulang'] as $s)
                <li class="flex items-center justify-between gap-2 py-2 text-sm"><span class="min-w-0"><span class="block truncate font-medium">{{ $s['nama'] }}</span><span class="text-xs text-slate-600">{{ $s['kelas'] }}</span></span><span class="shrink-0 rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-900 ring-1 ring-red-200">{{ $s['hari'] }} hari · {{ $s['jam'] }} jam</span></li>
            @empty
                <li class="py-3 text-sm text-slate-600">Tidak ada siswa yang melewati ambang.</li>
            @endforelse
        </ul>
    </section>
</div>
