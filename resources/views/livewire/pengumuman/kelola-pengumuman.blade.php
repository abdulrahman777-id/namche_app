<div class="space-y-4">
    <a href="{{ route('pengumuman') }}" class="inline-flex min-h-11 items-center text-brand-800">← Pengumuman</a>
    <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-saga-100 text-saga-600">@svg('heroicon-o-megaphone', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Tulis pengumuman</span></h1>

    @if (session('status'))
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p>
    @endif

    <form wire:submit="terbitkan" class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <div>
            <label for="judul" class="mb-1 block text-sm font-medium">Judul <span class="text-red-700" aria-hidden="true">*</span></label>
            <input id="judul" type="text" wire:model="judul" maxlength="150" class="block h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            @error('judul') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="isi" class="mb-1 block text-sm font-medium">Isi <span class="text-red-700" aria-hidden="true">*</span></label>
            <textarea id="isi" wire:model="isi" rows="6" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
            @error('isi') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="sasaran" class="mb-1 block text-sm font-medium">Sasaran</label>
            <select id="sasaran" wire:model.live="sasaran" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                <option value="semua">Semua</option>
                <option value="angkatan">Angkatan</option>
                <option value="kelas">Kelas</option>
            </select>
        </div>
        @if ($sasaran === 'angkatan')
            <div>
                <label for="tingkat" class="mb-1 block text-sm font-medium">Angkatan</label>
                <select id="tingkat" wire:model.live="tingkat" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    <option value="">Pilih angkatan</option>
                    <option value="10">X</option><option value="11">XI</option><option value="12">XII</option>
                </select>
                @error('tingkat') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
        @elseif ($sasaran === 'kelas')
            <div>
                <label for="kelasId" class="mb-1 block text-sm font-medium">Kelas</label>
                <select id="kelasId" wire:model.live="kelasId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    <option value="">Pilih kelas</option>
                    @foreach ($kelasOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
                </select>
                @error('kelasId') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="rounded-lg bg-brand-50 p-3 ring-1 ring-brand-100">
            <label class="flex min-h-11 items-center gap-3 text-sm font-medium">
                <input type="checkbox" wire:model.live="kirimWa" class="size-5 rounded border-slate-400 text-brand-700">
                Kirim juga lewat WhatsApp ke orang tua
            </label>
            @if ($kirimWa)
                <p class="mt-1 text-sm text-slate-700">Maksimal {{ $maksIsiWa }} karakter. Terkirim ke <span class="font-semibold">{{ $perkiraanNomor }}</span> nomor terverifikasi; dengan jeda antar pesan, perkiraan selesai sekitar <span class="font-semibold">{{ $perkiraanJam }}</span> jam dan hanya pada jam kirim. Pesan alpa dan izin tetap didahulukan.</p>
                @unless ($layananSiap)
                    <p class="mt-1 text-sm text-amber-800">Layanan WhatsApp belum aktif (token belum diisi); pesan menunggu di antrean sampai aktif.</p>
                @endunless
            @endif
        </div>

        <button type="submit" wire:loading.attr="disabled" class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Terbitkan</button>
    </form>

    <section aria-labelledby="riwayat" class="space-y-2">
        <h2 id="riwayat" class="text-base font-semibold">Terbaru</h2>
        @forelse ($daftar as $p)
            <div class="flex items-start justify-between gap-3 rounded-xl bg-white p-3 ring-1 ring-brand-100">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ $p->judul }}</p>
                    <p class="text-xs text-slate-600">{{ $p->labelSasaran() }} · {{ $p->created_at->format('d-m-Y H:i') }}@if ($p->kirim_wa) · WhatsApp {{ $p->wa_diantre }} pesan @endif</p>
                </div>
                <button type="button" wire:click="hapus({{ $p->id }})" wire:confirm="Hapus pengumuman ini? Pesan WhatsApp yang sudah diantrekan tetap terkirim." class="min-h-11 shrink-0 rounded-lg px-3 text-sm text-red-700 hover:bg-red-50">Hapus</button>
            </div>
        @empty
            <p class="text-sm text-slate-600">Belum ada pengumuman.</p>
        @endforelse
    </section>
</div>
