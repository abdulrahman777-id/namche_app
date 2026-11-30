@php
    $warna = [
        'hadir' => 'bg-green-50 text-green-900 ring-green-200',
        'terlambat' => 'bg-amber-50 text-amber-900 ring-amber-200',
        'sakit' => 'bg-sky-50 text-sky-900 ring-sky-200',
        'izin' => 'bg-sky-50 text-sky-900 ring-sky-200',
        'izin_tidak_ikut' => 'bg-slate-100 text-slate-800 ring-slate-300',
        'alpa' => 'bg-red-50 text-red-900 ring-red-200',
    ];
@endphp
<div class="space-y-4">
    <a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center text-brand-800">← Beranda</a>
    <h1 class="text-xl font-semibold">Presensi</h1>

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

    <div class="flex items-center justify-between rounded-2xl bg-white p-2 ring-1 ring-brand-100">
        <button type="button" wire:click="geser(-1)" aria-label="Bulan sebelumnya" class="size-11 rounded-lg text-xl text-brand-800 hover:bg-brand-50">‹</button>
        <p class="text-base font-semibold" aria-live="polite">{{ $judulBulan }}</p>
        <button type="button" wire:click="geser(1)" @disabled(! $bisaMaju) aria-label="Bulan berikutnya" class="size-11 rounded-lg text-xl text-brand-800 hover:bg-brand-50 disabled:opacity-30">›</button>
    </div>

    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <p class="text-sm text-slate-600">Kehadiran bulan ini</p>
        <p class="text-3xl font-semibold text-brand-800">{{ $data['persenHadir'] === null ? '—' : $data['persenHadir'].'%' }}</p>
        <p class="mt-1 text-xs text-slate-600">Hadir dan terlambat dibagi seluruh jam pelajaran yang tercatat.</p>
        <dl class="mt-3 grid grid-cols-3 gap-2 text-center text-sm">
            @foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'sakit' => 'Sakit', 'izin' => 'Izin', 'izin_tidak_ikut' => 'Izin tidak ikut', 'alpa' => 'Alpa'] as $kunci => $label)
                <div class="rounded-lg px-1 py-2 ring-1 {{ $warna[$kunci] }}"><dt class="text-xs">{{ $label }}</dt><dd class="text-lg font-semibold">{{ $data['ringkasan'][$kunci] }}</dd></div>
            @endforeach
        </dl>
    </div>

    @forelse ($data['hari'] as $tanggal => $jam)
        <section class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100" aria-label="{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}">
            <h2 class="text-sm font-semibold">{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</h2>
            <ul class="mt-2 space-y-1.5">
                @foreach ($jam as $j)
                    <li class="flex items-center justify-between gap-2 text-sm">
                        <span class="min-w-0 truncate">Jam {{ $j['jam'] }} · {{ $j['mapel'] }}</span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $warna[$j['status']->value] }}">{{ $j['status']->label() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-600 ring-1 ring-brand-100">Belum ada data presensi pada bulan ini.</p>
    @endforelse
</div>
