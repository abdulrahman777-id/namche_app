<div class="space-y-4">
    <a href="{{ route('izin') }}" class="inline-flex items-center gap-1 text-sm text-brand-700 hover:underline">← Daftar izin</a>
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-kunyit-100 text-kunyit-700">@svg('heroicon-o-document-text', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Ajukan izin harian</span></h1>
        <p class="text-sm text-slate-600">Untuk {{ $siswa?->nama }}</p>
    </div>

    <form wire:submit="kirim" class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <div>
            <label for="jenis" class="mb-1 block text-sm font-medium">Jenis</label>
            <select id="jenis" wire:model="jenis" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @foreach ($opsiJenis as $nilai => $label) <option value="{{ $nilai }}">{{ $label }}</option> @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Sakit dan izin disetujui wali kelas; dispensasi sekolah disetujui Waka Kesiswaan.</p>
            @error('jenis') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="mulai" class="mb-1 block text-sm font-medium">Tanggal mulai</label>
                <input id="mulai" type="date" wire:model="tanggalMulai" class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @error('tanggalMulai') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="selesai" class="mb-1 block text-sm font-medium">Tanggal selesai</label>
                <input id="selesai" type="date" wire:model="tanggalSelesai" class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @error('tanggalSelesai') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="alasan" class="mb-1 block text-sm font-medium">Alasan <span class="text-red-700" aria-hidden="true">*</span></label>
            <textarea id="alasan" wire:model="alasan" rows="3" maxlength="1000" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
            @error('alasan') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="lampiran" class="mb-1 block text-sm font-medium">Lampiran foto (opsional)</label>
            <input id="lampiran" type="file" wire:model="lampiran" accept="image/jpeg,image/png,application/pdf"
                   class="block w-full text-sm file:mr-3 file:h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-medium file:text-brand-800">
            <p class="mt-1 text-xs text-slate-500">Surat dokter atau bukti lain. JPG, PNG, atau PDF; maksimal 3 MB.</p>
            <div wire:loading wire:target="lampiran" class="mt-1 text-sm text-slate-600">Mengunggah…</div>
            @if ($lampiran && ! $errors->has('lampiran'))
                <p class="mt-1 flex items-center gap-2 text-sm text-green-800">Berkas siap dikirim.
                    <button type="button" wire:click="hapusLampiran" class="text-red-700 underline">Hapus</button></p>
            @endif
            @error('lampiran') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="kirim"
                class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Kirim pengajuan</button>
    </form>
</div>
