<div class="space-y-4">
    <a href="{{ route('izin') }}" class="inline-flex items-center gap-1 text-sm text-brand-700 hover:underline">← Daftar izin</a>
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-kunyit-100 text-kunyit-700">@svg('heroicon-o-document-text', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Izin tidak mengikuti pelajaran</span></h1>
        <p class="text-sm text-slate-600">Pilih jam yang akan Anda tinggalkan. Guru pengajar tiap jam dan guru piket harus menyetujui.</p>
    </div>

    <form wire:submit="kirim" class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <div>
            <label for="tanggal" class="mb-1 block text-sm font-medium">Tanggal</label>
            <input id="tanggal" type="date" wire:model.live="tanggal" min="{{ now()->toDateString() }}" max="{{ $maks }}"
                   class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            @error('tanggal') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <fieldset>
            <legend class="mb-1 text-sm font-medium">Jam pelajaran</legend>
            @forelse ($pelajaran as $j)
                @php $diajukan = in_array($j->id, $sudah); @endphp
                <label class="mb-2 flex items-center gap-3 rounded-lg p-3 ring-1 {{ $diajukan ? 'bg-slate-50 ring-slate-200' : 'ring-brand-200 hover:bg-brand-50' }}">
                    <input type="checkbox" value="{{ $j->id }}" wire:model="jadwal" @disabled($diajukan) class="size-5 rounded border-slate-300 text-brand-700">
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-medium">Jam ke-{{ $j->jamPelajaran->urutan }} · {{ $j->mataPelajaran->nama }}</span>
                        <span class="block text-xs text-slate-600">{{ $j->jamPelajaran->mulai() }}–{{ $j->jamPelajaran->selesai() }} · {{ $j->guru->nama }}</span>
                    </span>
                    @if ($diajukan) <span class="shrink-0 text-xs font-medium text-slate-600">Sudah diajukan</span> @endif
                </label>
            @empty
                <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Tidak ada pelajaran pada tanggal ini (bukan hari sekolah atau jadwal belum dibuat).</p>
            @endforelse
            @error('jadwal') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </fieldset>

        <div>
            <label for="alasan" class="mb-1 block text-sm font-medium">Alasan <span class="text-red-700" aria-hidden="true">*</span></label>
            <textarea id="alasan" wire:model="alasan" rows="3" maxlength="1000" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
            @error('alasan') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" class="h-12 w-full rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Kirim pengajuan</button>
    </form>
</div>
