<div class="space-y-4">
    <a href="{{ route('bk') }}" class="inline-flex min-h-11 items-center text-brand-800">← Bimbingan konseling</a>
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-saga-100 text-saga-600">@svg('heroicon-o-inbox-arrow-down', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Rujukan masuk</span></h1>
        <p class="text-sm text-slate-600">Dari wali kelas dan guru pengajar di kelas penugasan BK Anda.</p>
    </div>

    @if (session('status')) <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p> @endif

    <section aria-labelledby="baru" class="space-y-2">
        <h2 id="baru" class="text-base font-semibold">Menunggu keputusan ({{ $baru->count() }})</h2>
        @forelse ($baru as $r)
            <article class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                <div class="min-w-0"><p class="truncate font-medium">{{ $r->siswa->nama }}</p><p class="text-slate-600">{{ $r->kelas->nama }} · {{ $r->jenis->label() }} · dari {{ $r->pengirim->nama }} · {{ $r->created_at->format('d-m-Y') }}</p></div>
                <p class="mt-2 whitespace-pre-line break-words">{{ $r->alasan }}</p>
                @if ($tolakId === $r->id)
                    <form wire:submit="tolak" class="mt-3 space-y-2">
                        <label for="tolak-{{ $r->id }}" class="block text-sm font-medium">Alasan penolakan <span class="text-red-700" aria-hidden="true">*</span></label>
                        <textarea id="tolak-{{ $r->id }}" wire:model="alasanTolak" rows="3" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
                        @error('alasan_penolakan') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                        <div class="flex gap-2">
                            <button type="submit" class="h-12 flex-1 rounded-xl bg-red-700 text-base font-bold text-white hover:bg-red-800">Tolak rujukan</button>
                            <button type="button" wire:click="batalTolak" class="h-12 flex-1 rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Batal</button>
                        </div>
                    </form>
                @else
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" wire:click="terima({{ $r->id }})" class="min-h-11 rounded-lg bg-brand-700 px-4 text-sm font-bold text-white hover:bg-brand-800">Terima sebagai kasus</button>
                        <button type="button" wire:click="mulaiTolak({{ $r->id }})" class="min-h-11 rounded-lg px-4 text-sm font-medium text-red-700 ring-1 ring-red-200 hover:bg-red-50">Tolak</button>
                    </div>
                @endif
            </article>
        @empty
            <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-600 ring-1 ring-brand-100">Tidak ada rujukan yang menunggu.</p>
        @endforelse
    </section>

    @if ($riwayat->isNotEmpty())
        <section aria-labelledby="riwayat" class="space-y-2">
            <h2 id="riwayat" class="text-base font-semibold">Sudah diputuskan</h2>
            @foreach ($riwayat as $r)
                <article class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><p class="truncate font-medium">{{ $r->siswa->nama }}</p><p class="text-slate-600">{{ $r->kelas->nama }} · {{ $r->jenis->label() }} · dari {{ $r->pengirim->nama }}</p></div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $r->status->warna() }}">{{ $r->status->label() }}</span>
                    </div>
                    @if ($r->catatan_bk_id) <a href="{{ route('bk.siswa', $r->siswa_id) }}" class="mt-2 inline-flex min-h-11 items-center text-brand-800 underline">Buka catatan siswa</a> @endif
                </article>
            @endforeach
        </section>
    @endif
</div>
