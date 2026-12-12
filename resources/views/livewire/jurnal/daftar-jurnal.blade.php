<div class="space-y-4">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-brand-100 text-brand-700">@svg('heroicon-o-book-open', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Jurnal mengajar</span></h1>
        <p class="text-sm text-slate-600">{{ $semua ? 'Seluruh sekolah.' : 'Kelas yang Anda ampu sebagai wali kelas.' }}</p>
    </div>

    <div class="grid grid-cols-2 gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <div>
            <label for="dari" class="mb-1 block text-sm font-medium">Dari</label>
            <input id="dari" type="date" wire:model.live="dari" class="h-11 w-full rounded-lg border border-slate-300 px-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
        </div>
        <div>
            <label for="sampai" class="mb-1 block text-sm font-medium">Sampai</label>
            <input id="sampai" type="date" wire:model.live="sampai" class="h-11 w-full rounded-lg border border-slate-300 px-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
        </div>
        <div>
            <label for="kelas" class="mb-1 block text-sm font-medium">Kelas</label>
            <select id="kelas" wire:model.live="kelasId" class="h-11 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                <option value="">Semua</option>
                @foreach ($kelasOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
            </select>
        </div>
        @if ($semua)
            <div>
                <label for="guru" class="mb-1 block text-sm font-medium">Guru</label>
                <select id="guru" wire:model.live="guruId" class="h-11 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    <option value="">Semua</option>
                    @foreach ($guruOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
                </select>
            </div>
        @endif
    </div>

    <ul class="space-y-2">
        @forelse ($jurnal as $j)
            <li class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                <p class="font-medium">
                    {{ $j->sesi->tanggal->translatedFormat('d-m-Y') }} · Jam ke-{{ $j->sesi->jadwal->jamPelajaran->urutan }} · {{ $j->sesi->kelas->nama }} · {{ $j->sesi->jadwal->mataPelajaran->nama }}
                </p>
                <p class="text-slate-600">{{ $j->sesi->guruAktual->nama }} · status sesi: {{ $j->sesi->status }}</p>
                @if ($j->materi)
                    <p class="mt-2"><span class="text-slate-500">Materi:</span> {{ $j->materi }}</p>
                @else
                    <p class="mt-2 text-amber-800">Materi belum diisi.</p>
                @endif
                @if ($j->kegiatan) <p><span class="text-slate-500">Kegiatan:</span> {{ $j->kegiatan }}</p> @endif
                @if ($j->kemajuan_kelas) <p><span class="text-slate-500">Kemajuan kelas:</span> {{ $j->kemajuan_kelas }}</p> @endif
                @if ($j->catatan) <p><span class="text-slate-500">Catatan:</span> {{ $j->catatan }}</p> @endif
            </li>
        @empty
            <li class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-brand-100">
                <p class="font-medium">Tidak ada jurnal pada rentang ini.</p>
            </li>
        @endforelse
    </ul>

    {{ $jurnal->links() }}
</div>
