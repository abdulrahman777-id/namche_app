<div class="space-y-4">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-saga-100 text-saga-600">@svg('heroicon-o-chat-bubble-left-right', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Bimbingan konseling</span></h1>
        <p class="text-sm text-slate-600">Pola ketidakhadiran {{ $jendela }} hari terakhir @if ($bacaSaja) · hanya baca @endif</p>
    </div>

    <div class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <div>
            <label for="kelas" class="mb-1 block text-sm font-medium">Kelas</label>
            <select id="kelas" wire:model.live="kelasId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                <option value="">Semua kelas saya</option>
                @foreach ($kelasOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
            </select>
        </div>
        <label class="flex min-h-11 items-center gap-3 text-sm font-medium">
            <input type="checkbox" wire:model.live="hanyaBermasalah" class="size-5 rounded border-slate-400 text-brand-700">
            Hanya yang bermasalah (alpa berulang atau kehadiran di bawah 80%)
        </label>
    </div>

    <ul class="space-y-2">
        @forelse ($siswa as $s)
            <li>
                <a href="{{ route('bk.siswa', $s['siswa_id']) }}" class="block rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100 hover:bg-brand-50">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><p class="truncate font-medium">{{ $s['nama'] }}</p><p class="text-slate-600">{{ $s['kelas'] }}</p></div>
                        @if ($s['bermasalah']) <span class="shrink-0 rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-900 ring-1 ring-red-200">Perlu perhatian</span> @endif
                    </div>
                    <p class="mt-2 text-slate-700">Alpa {{ $s['hari_alpa'] }} hari ({{ $s['jam_alpa'] }} jam) · sakit/izin {{ $s['hari_berizin'] }} hari · hadir {{ $s['persen'] === null ? '—' : $s['persen'].'%' }}</p>
                    <p class="text-xs text-slate-600">{{ $catatan[$s['siswa_id']] ?? 0 }} catatan</p>
                </a>
            </li>
        @empty
            <li class="rounded-2xl bg-white p-6 text-center text-sm text-slate-600 ring-1 ring-brand-100">
                {{ $kelasOpsi->isEmpty() ? 'Belum ada kelas penugasan BK.' : 'Tidak ada siswa yang memenuhi kriteria.' }}
            </li>
        @endforelse
    </ul>
</div>
