<div class="space-y-4">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-saga-100 text-saga-600">@svg('heroicon-o-hand-raised', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Rujuk siswa ke BK</span></h1>
        <p class="text-sm text-slate-600">Untuk siswa di kelas yang Anda ampu sebagai wali kelas atau Anda ajar.</p>
    </div>

    <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">Tulis hanya yang perlu diketahui Guru BK. Alasan rujukan hanya terbaca Anda dan Guru BK kelas itu.</p>

    @if (session('status')) <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p> @endif

    <form wire:submit="kirim" class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <h2 class="text-base font-semibold">Rujukan baru</h2>
        <div>
            <label for="kelas" class="mb-1 block text-sm font-medium">Kelas</label>
            <select id="kelas" wire:model.live="kelasId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                <option value="">Pilih kelas</option>
                @foreach ($kelasOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
            </select>
        </div>
        <div>
            <label for="siswa" class="mb-1 block text-sm font-medium">Siswa</label>
            <select id="siswa" wire:model="siswaId" @disabled($siswaOpsi->isEmpty()) class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base disabled:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                <option value="">{{ $kelasId === '' ? 'Pilih kelas lebih dulu' : 'Pilih siswa' }}</option>
                @foreach ($siswaOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
            </select>
            @error('siswaId') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            @error('siswa') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="jenis" class="mb-1 block text-sm font-medium">Jenis masalah</label>
            <select id="jenis" wire:model="jenis" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @foreach ($jenisOpsi as $j) <option value="{{ $j->value }}">{{ $j->label() }}</option> @endforeach
            </select>
            @error('jenis') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="alasan" class="mb-1 block text-sm font-medium">Alasan rujukan <span class="text-red-700" aria-hidden="true">*</span></label>
            <textarea id="alasan" wire:model="alasan" rows="4" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
            @error('alasan') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>
        <button type="submit" wire:loading.attr="disabled" class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Kirim rujukan</button>
    </form>

    <section aria-labelledby="riwayat" class="space-y-2">
        <h2 id="riwayat" class="text-base font-semibold">Rujukan saya</h2>
        @forelse ($rujukan as $r)
            <article class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0"><p class="truncate font-medium">{{ $r->siswa->nama }}</p><p class="text-slate-600">{{ $r->kelas->nama }} · {{ $r->jenis->label() }} · {{ $r->created_at->format('d-m-Y') }}</p></div>
                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $r->status->warna() }}">{{ $r->status->label() }}</span>
                </div>
                <p class="mt-2 whitespace-pre-line break-words">{{ $r->alasan }}</p>
                @if ($r->alasan_penolakan) <p class="mt-2 whitespace-pre-line break-words"><span class="text-slate-600">Catatan BK:</span> {{ $r->alasan_penolakan }}</p> @endif
                @if ($r->status === \App\Enums\StatusRujukanBk::Baru)
                    <button type="button" wire:click="batalkan({{ $r->id }})" wire:confirm="Tarik rujukan ini?" class="mt-2 min-h-11 rounded-lg px-3 text-sm text-red-700 hover:bg-red-50">Tarik rujukan</button>
                @endif
            </article>
        @empty
            <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-600 ring-1 ring-brand-100">Belum ada rujukan.</p>
        @endforelse
    </section>
</div>
