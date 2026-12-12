<div class="space-y-4">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-kunyit-100 text-kunyit-700">@svg('heroicon-o-document-text', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">{{ $sebagaiOrangTua ? 'Izin anak' : 'Izin saya' }}</span></h1>
        <p class="text-sm text-slate-600">{{ $siswa->nama }}</p>
    </div>

    @if ($daftarSiswa->count() > 1)
        <div>
            <label for="siswa" class="mb-1 block text-sm font-medium">Anak</label>
            <select id="siswa" wire:model.live="siswaId" class="h-11 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @foreach ($daftarSiswa as $s) <option value="{{ $s->id }}">{{ $s->nama }}</option> @endforeach
            </select>
        </div>
    @endif

    <a href="{{ $sebagaiOrangTua ? route('izin.harian.baru') : route('izin.jam.baru') }}"
       class="flex h-14 items-center justify-center rounded-2xl bg-kunyit-400 text-base font-bold text-kunyit-900 hover:bg-kunyit-300">
        {{ $sebagaiOrangTua ? 'Ajukan izin harian' : 'Ajukan izin tidak mengikuti pelajaran' }}
    </a>

    @if ($pesan)
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-900 ring-1 ring-green-200" role="status">{{ $pesan }}</p>
    @endif

    <ul class="space-y-2">
        @forelse ($izin as $i)
            @php
                $warna = ['diajukan' => 'bg-kunyit-100 text-kunyit-900', 'disetujui' => 'bg-daun-100 text-daun-900', 'ditolak' => 'bg-saga-100 text-saga-800', 'dibatalkan' => 'bg-slate-100 text-slate-700'][$i->status->value];
            @endphp
            <li class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
                <div class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('izin.detail', $i) }}" class="font-bold text-brand-900 hover:underline">{{ $i->jenis->label() }}</a>
                        <p class="text-sm text-slate-600">{{ $i->tanggalTampil() }}
                            @if ($i->jam->isNotEmpty()) · jam ke-{{ $i->jam->map(fn ($j) => $j->jamPelajaran->urutan)->sort()->join(', ') }} @endif
                        </p>
                        <p class="mt-1 truncate text-sm text-slate-700">{{ $i->alasan }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold {{ $warna }}">{{ $i->status->label() }}</span>
                </div>
                @if ($i->status === \App\Enums\StatusIzin::Diajukan)
                    <button type="button" wire:click="batalkan({{ $i->id }})" wire:confirm="Batalkan pengajuan ini?"
                            class="mt-3 h-10 rounded-lg px-3 text-sm font-medium text-red-700 ring-1 ring-red-200 hover:bg-red-50">Batalkan</button>
                @endif
            </li>
        @empty
            <li class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-brand-100"><p class="font-medium">Belum ada pengajuan izin.</p></li>
        @endforelse
    </ul>
</div>
