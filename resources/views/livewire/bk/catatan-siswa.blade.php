<div class="space-y-4">
    <a href="{{ route('bk') }}" class="inline-flex min-h-11 items-center text-brand-800">← Daftar siswa</a>
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-saga-100 text-saga-600">@svg('heroicon-o-chat-bubble-left-right', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">{{ $siswa->nama }}</span></h1>
        @if ($ringkasan) <p class="text-sm text-slate-600">{{ $ringkasan['kelas'] }}</p> @endif
    </div>

    <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">Catatan ini rahasia: hanya Guru BK penulisnya dan Kepala Sekolah yang dapat membacanya.</p>

    @if (session('status')) <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p> @endif

    @if ($ringkasan)
        <div class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
            <p class="font-medium">Kehadiran {{ $jendela }} hari terakhir</p>
            <p class="mt-1 text-slate-700">Alpa {{ $ringkasan['hari_alpa'] }} hari ({{ $ringkasan['jam_alpa'] }} jam) · sakit/izin {{ $ringkasan['hari_berizin'] }} hari · hadir {{ $ringkasan['persen'] === null ? '—' : $ringkasan['persen'].'%' }}</p>
        </div>
    @endif

    @if ($bisaMenulis)
        <form wire:submit="simpan" class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
            <h2 class="text-base font-semibold">{{ $catatanId ? 'Ubah catatan' : 'Catatan baru' }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="jenis" class="mb-1 block text-sm font-medium">Jenis</label>
                    <select id="jenis" wire:model="jenis" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                        @foreach ($jenisOpsi as $j) <option value="{{ $j->value }}">{{ $j->label() }}</option> @endforeach
                    </select>
                    @error('jenis') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tanggal" class="mb-1 block text-sm font-medium">Tanggal</label>
                    <input id="tanggal" type="date" wire:model="tanggal" max="{{ now()->toDateString() }}" class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    @error('tanggal') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label for="isi" class="mb-1 block text-sm font-medium">Isi catatan <span class="text-red-700" aria-hidden="true">*</span></label>
                <textarea id="isi" wire:model="isi" rows="5" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
                @error('isi') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tindak" class="mb-1 block text-sm font-medium">Tindak lanjut</label>
                <textarea id="tindak" wire:model="tindakLanjut" rows="3" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
                @error('tindak_lanjut') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium">Status kasus</label>
                    <select id="status" wire:model="status" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                        @foreach ($statusOpsi as $st) <option value="{{ $st->value }}">{{ $st->label() }}</option> @endforeach
                    </select>
                    @error('status') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tgl-tindak" class="mb-1 block text-sm font-medium">Tindak lanjut pada</label>
                    <input id="tgl-tindak" type="date" wire:model="tanggalTindakLanjut" class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    @error('tanggal_tindak_lanjut') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="text-xs text-slate-600">Isi tanggal bila ada pertemuan atau pemantauan lanjutan; Anda akan diingatkan di menu BK saat tanggalnya tiba.</p>
            <div class="flex gap-2">
                <button type="submit" wire:loading.attr="disabled" class="h-12 flex-1 rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Simpan catatan</button>
                @if ($catatanId) <button type="button" wire:click="batal" class="h-12 flex-1 rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Batal</button> @endif
            </div>
        </form>
    @endif

    <section aria-labelledby="riwayat" class="space-y-2">
        <h2 id="riwayat" class="text-base font-semibold">Riwayat catatan</h2>
        @forelse ($catatan as $c)
            <article class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                <div class="flex items-start justify-between gap-2">
                    <p class="font-medium">{{ $c->tanggal->format('d-m-Y') }} · {{ $c->jenis->label() }}</p>
                    <p class="text-xs text-slate-600">{{ $c->guruBk->nama ?? '' }}</p>
                </div>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-full px-2 py-0.5 font-medium ring-1 {{ $c->status->warna() }}">{{ $c->status->label() }}</span>
                    @if ($c->status->berjalan() && $c->tanggal_tindak_lanjut)
                        <span class="{{ $c->jatuhTempo() ? 'font-semibold text-red-800' : 'text-slate-600' }}">Tindak lanjut {{ $c->tanggal_tindak_lanjut->format('d-m-Y') }}@if ($c->jatuhTempo()) · jatuh tempo @endif</span>
                    @endif
                </p>
                <p class="mt-2 whitespace-pre-line break-words">{{ $c->isi }}</p>
                @if ($c->tindak_lanjut) <p class="mt-2 whitespace-pre-line break-words"><span class="text-slate-600">Tindak lanjut:</span> {{ $c->tindak_lanjut }}</p> @endif
                @can('ubah', $c)
                    <div class="mt-2 flex flex-wrap gap-2">
                        @if ($c->status !== \App\Enums\StatusKasusBk::Ditangani)
                            <button type="button" wire:click="ubahStatus({{ $c->id }}, 'ditangani')" class="min-h-11 rounded-lg px-3 text-sm font-medium text-sky-900 ring-1 ring-sky-200 hover:bg-sky-50">Tandai dalam penanganan</button>
                        @endif
                        @if ($c->status->berjalan())
                            <button type="button" wire:click="ubahStatus({{ $c->id }}, 'selesai')" class="min-h-11 rounded-lg px-3 text-sm font-medium text-green-800 ring-1 ring-green-200 hover:bg-green-50">Tandai selesai</button>
                        @else
                            <button type="button" wire:click="ubahStatus({{ $c->id }}, 'terbuka')" class="min-h-11 rounded-lg px-3 text-sm font-medium text-amber-900 ring-1 ring-amber-200 hover:bg-amber-50">Buka kembali</button>
                        @endif
                        <button type="button" wire:click="ubah({{ $c->id }})" class="min-h-11 rounded-lg px-3 text-sm font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Ubah</button>
                        <button type="button" wire:click="hapus({{ $c->id }})" wire:confirm="Hapus catatan ini?" class="min-h-11 rounded-lg px-3 text-sm text-red-700 hover:bg-red-50">Hapus</button>
                    </div>
                @endcan
            </article>
        @empty
            <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-600 ring-1 ring-brand-100">Belum ada catatan.</p>
        @endforelse
    </section>
</div>
