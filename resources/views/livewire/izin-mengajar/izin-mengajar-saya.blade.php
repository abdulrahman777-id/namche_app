<div class="space-y-4">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-kunyit-100 text-kunyit-700">@svg('heroicon-o-document-minus', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Izin mengajar</span></h1>
        <p class="text-sm text-slate-600">Ajukan izin tidak mengajar. Kepala Sekolah yang memutuskan; sesi yang tertutup izin disetujui tidak dihitung jam kosong.</p>
    </div>

    @if ($pesan)
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-900 ring-1 ring-green-200" role="status">{{ $pesan }}</p>
    @endif

    <form wire:submit="ajukan" class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <h2 class="font-semibold">Ajukan izin</h2>

        <div>
            <label for="jenis" class="mb-1 block text-sm font-medium">Jenis izin</label>
            <select id="jenis" wire:model="jenis" class="h-11 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @foreach ($jenisOpsi as $nilai => $label) <option value="{{ $nilai }}">{{ $label }}</option> @endforeach
            </select>
            @error('jenis') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="tanggal_mulai" class="mb-1 block text-sm font-medium">Dari tanggal</label>
                <input id="tanggal_mulai" type="date" wire:model="tanggal_mulai" class="h-11 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @error('tanggal_mulai') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tanggal_selesai" class="mb-1 block text-sm font-medium">Sampai tanggal</label>
                <input id="tanggal_selesai" type="date" wire:model="tanggal_selesai" class="h-11 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @error('tanggal_selesai') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="jam_dari" class="mb-1 block text-sm font-medium">Jam ke- (dari)</label>
                <input id="jam_dari" type="number" min="1" max="20" inputmode="numeric" wire:model="jam_dari" aria-describedby="info-jam" class="h-11 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @error('jam_dari') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="jam_sampai" class="mb-1 block text-sm font-medium">Jam ke- (sampai)</label>
                <input id="jam_sampai" type="number" min="1" max="20" inputmode="numeric" wire:model="jam_sampai" class="h-11 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @error('jam_sampai') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
        <p id="info-jam" class="text-xs text-slate-500">Kosongkan jam bila izin seharian. Jam hanya untuk izin satu hari.</p>

        <div>
            <label for="alasan" class="mb-1 block text-sm font-medium">Alasan</label>
            <textarea id="alasan" wire:model="alasan" rows="3" maxlength="500" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
            @error('alasan') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>
        <p class="text-xs text-slate-500">Izin dapat diajukan sebelum hari izin, atau sesudahnya paling lama {{ $batasSesudah }} hari.</p>

        <button type="submit" wire:loading.attr="disabled" class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Kirim pengajuan</button>
    </form>

    <ul class="space-y-2">
        @forelse ($daftar as $i)
            @php
                $warna = ['diajukan' => 'bg-kunyit-100 text-kunyit-900', 'disetujui' => 'bg-daun-100 text-daun-900', 'ditolak' => 'bg-saga-100 text-saga-800', 'dibatalkan' => 'bg-slate-100 text-slate-700'][$i->status->value];
            @endphp
            <li class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
                <div class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-brand-900">{{ $i->jenis->label() }}</p>
                        <p class="text-sm text-slate-600">{{ $i->rentangTampil() }}</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $i->alasan }}</p>
                        @if ($i->catatan_keputusan)
                            <p class="mt-1 text-sm text-slate-600">Catatan Kepala Sekolah: {{ $i->catatan_keputusan }}</p>
                        @endif
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold {{ $warna }}">{{ $i->status->label() }}</span>
                </div>
                @can('batalkan', $i)
                    <button type="button" wire:click="batalkan({{ $i->id }})" wire:confirm="Batalkan pengajuan ini?"
                            class="mt-3 h-10 rounded-lg px-3 text-sm font-medium text-red-700 ring-1 ring-red-200 hover:bg-red-50">Batalkan</button>
                @endcan
            </li>
        @empty
            <li class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-brand-100"><p class="font-medium">Belum ada pengajuan izin mengajar.</p></li>
        @endforelse
    </ul>
</div>
