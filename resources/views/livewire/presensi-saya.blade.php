@php
    $warna = [
        'hadir' => 'bg-daun-100 text-daun-900',
        'terlambat' => 'bg-kunyit-100 text-kunyit-900',
        'sakit' => 'bg-brand-100 text-brand-900',
        'izin' => 'bg-brand-100 text-brand-900',
        'izin_tidak_ikut' => 'bg-slate-200 text-slate-800',
        'alpa' => 'bg-saga-100 text-saga-800',
    ];
@endphp
<div class="space-y-4">
    <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-daun-100 text-daun-700">@svg('heroicon-o-calendar-days', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Presensi</span></h1>

    @if ($siswa->count() > 1)
        <div>
            <label for="siswa" class="mb-1 block text-sm font-medium">Anak</label>
            <select id="siswa" wire:model.live="siswaId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @foreach ($siswa as $s) <option value="{{ $s->id }}">{{ $s->nama }}</option> @endforeach
            </select>
        </div>
    @else
        <p class="text-sm text-slate-600">{{ $dipilih->nama }}</p>
    @endif

    <div class="flex items-center justify-between rounded-full bg-brand-100 p-1.5">
        <button type="button" wire:click="geser(-1)" aria-label="Bulan sebelumnya" class="size-11 rounded-full bg-white text-xl font-bold text-brand-800 shadow-sm hover:bg-brand-50">‹</button>
        <p class="text-base font-bold text-brand-950" aria-live="polite">{{ $judulBulan }}</p>
        <button type="button" wire:click="geser(1)" @disabled(! $bisaMaju) aria-label="Bulan berikutnya" class="size-11 rounded-full bg-white text-xl font-bold text-brand-800 shadow-sm hover:bg-brand-50 disabled:opacity-30">›</button>
    </div>

    <div class="overflow-hidden rounded-3xl bg-white ring-1 ring-brand-100">
        <div class="bg-daun-600 px-5 py-4 text-white">
            <p class="text-sm font-medium text-daun-50">Kehadiran bulan ini</p>
            @if ($data['persenHadir'] === null)
                <p class="mt-1 text-2xl font-extrabold">Belum ada data</p>
            @else
                <p class="text-5xl font-extrabold leading-tight">{{ $data['persenHadir'] }}%</p>
            @endif
            <p class="mt-1 text-xs text-daun-50">Hadir dan terlambat dibagi seluruh jam pelajaran yang tercatat.</p>
        </div>
        <dl class="grid grid-cols-3 gap-2 p-3 text-center">
            @foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'sakit' => 'Sakit', 'izin' => 'Izin', 'izin_tidak_ikut' => 'Izin tidak ikut', 'alpa' => 'Alpa'] as $kunci => $label)
                <div class="rounded-xl px-1 py-2.5 {{ $warna[$kunci] }}"><dt class="text-xs font-medium">{{ $label }}</dt><dd class="text-xl font-extrabold">{{ $data['ringkasan'][$kunci] }}</dd></div>
            @endforeach
        </dl>
    </div>

    @forelse ($data['hari'] as $tanggal => $jam)
        <section class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100" aria-label="{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}">
            <h2 class="text-sm font-bold text-brand-900">{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</h2>
            <ul class="mt-2 space-y-1.5">
                @foreach ($jam as $j)
                    <li class="flex items-center justify-between gap-2 text-sm">
                        <span class="min-w-0 truncate">Jam {{ $j['jam'] }} · {{ $j['mapel'] }}</span>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $warna[$j['status']->value] }}">{{ $j['status']->label() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-600 ring-1 ring-brand-100">Belum ada data presensi pada bulan ini.</p>
    @endforelse
</div>
