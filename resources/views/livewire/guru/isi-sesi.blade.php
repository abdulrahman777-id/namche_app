<div class="space-y-4">
    <a href="{{ route('guru.sesi') }}" class="inline-flex items-center gap-1 text-sm text-brand-700 hover:underline">← Daftar sesi</a>

    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <h1 class="text-lg font-semibold">{{ $sesi->kelas->nama }} · {{ $sesi->jadwal->mataPelajaran->nama }}</h1>
        <p class="text-sm text-slate-600">
            {{ $sesi->tanggal->translatedFormat('l, d-m-Y') }} · Jam ke-{{ $sesi->jadwal->jamPelajaran->urutan }}
            ({{ $sesi->jadwal->jamPelajaran->mulai() }}–{{ $sesi->jadwal->jamPelajaran->selesai() }})
        </p>
        <p class="mt-1 text-sm text-slate-600">
            Guru: {{ $sesi->guruAktual->nama }}
            @if ($sesi->adaGuruPengganti()) <span class="font-medium text-brand-800">(pengganti {{ $sesi->jadwal->guru->nama }})</span> @endif
        </p>
    </div>

    @if (! $bolehIsi && $alasanTutup)
        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200" role="status">{{ $alasanTutup }}</p>
    @endif
    @if ($pesan)
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-900 ring-1 ring-green-200" role="status">{{ $pesan }}</p>
    @endif
    @error('sesi') <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200" role="alert">{{ $message }}</p> @enderror
    @error('presensi') <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200" role="alert">{{ $message }}</p> @enderror

    <section aria-labelledby="judul-presensi" class="rounded-2xl bg-white shadow-sm ring-1 ring-brand-100">
        <div class="flex flex-wrap items-center gap-2 border-b border-brand-100 p-4">
            <h2 id="judul-presensi" class="mr-auto font-semibold">Presensi ({{ $siswa->count() }} siswa)</h2>
            <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-900">Hadir {{ $jumlahHadir }}</span>
            <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-medium text-sky-900">Berizin {{ $jumlahBerizin }}</span>
            <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-900">Alpa {{ $jumlahAlpa }}</span>
        </div>

        @if ($bolehIsi)
            <div class="border-b border-brand-100 px-4 py-2">
                <button type="button" wire:click="semuaHadir" class="h-10 rounded-lg px-3 text-sm font-medium text-brand-700 hover:bg-brand-50">Setel semua hadir</button>
            </div>
        @endif

        <ul class="divide-y divide-brand-50">
            @forelse ($siswa as $s)
                <li class="p-3">
                    <div class="flex items-center gap-3">
                        <label for="status-{{ $s->id }}" class="min-w-0 flex-1 text-sm font-medium">
                            <span class="block truncate">{{ $s->nama }}</span>
                            @if (isset($dariIzin[$s->id]))
                                <span class="mt-0.5 inline-block rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-900">{{ $dariIzin[$s->id] }}</span>
                            @endif
                        </label>
                        <select id="status-{{ $s->id }}" wire:model="status.{{ $s->id }}" @disabled(! $bolehIsi)
                                class="h-11 w-44 shrink-0 rounded-lg border border-slate-300 bg-white px-2 text-sm disabled:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                            @foreach ($opsi as $nilai => $label)
                                <option value="{{ $nilai }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if (($status[$s->id] ?? 'hadir') !== 'hadir')
                        <input type="text" wire:model="keterangan.{{ $s->id }}" @disabled(! $bolehIsi) maxlength="255"
                               placeholder="Keterangan (opsional)" aria-label="Keterangan untuk {{ $s->nama }}"
                               class="mt-2 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm disabled:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    @endif
                </li>
            @empty
                <li class="p-4 text-sm text-slate-600">Belum ada siswa pada kelas ini untuk tanggal tersebut.</li>
            @endforelse
        </ul>
    </section>

    <section aria-labelledby="judul-jurnal" class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <h2 id="judul-jurnal" class="font-semibold">Jurnal mengajar</h2>

        <div>
            <label for="materi" class="mb-1 block text-sm font-medium">Materi <span class="text-red-700" aria-hidden="true">*</span></label>
            <textarea id="materi" wire:model="materi" rows="2" @disabled(! $bolehIsi) aria-describedby="materi-info"
                      class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base disabled:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
            <p id="materi-info" class="mt-1 text-xs text-slate-500">Wajib diisi sebelum sesi ditandai selesai.</p>
            @error('materi') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="kemajuan_kelas" class="mb-1 block text-sm font-medium">Kemajuan kelas <span class="text-red-700" aria-hidden="true">*</span></label>
            <textarea id="kemajuan_kelas" wire:model="kemajuan_kelas" rows="2" @disabled(! $bolehIsi) aria-describedby="kemajuan-info"
                      class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base disabled:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
            <p id="kemajuan-info" class="mt-1 text-xs text-slate-500">Sesi dihitung terisi (guru mengajar) bila presensi dan kemajuan kelas sudah tersimpan.</p>
            @error('kemajuan_kelas') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </div>
        @foreach (['kegiatan' => 'Kegiatan', 'catatan' => 'Catatan'] as $kolom => $label)
            <div>
                <label for="{{ $kolom }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
                <textarea id="{{ $kolom }}" wire:model="{{ $kolom }}" rows="2" @disabled(! $bolehIsi)
                          class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base disabled:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
            </div>
        @endforeach
    </section>

    @if ($bolehIsi)
        <div class="fixed inset-x-0 bottom-0 z-10 border-t border-brand-100 bg-white/95 p-3 backdrop-blur" style="padding-bottom: max(.75rem, env(safe-area-inset-bottom))">
            <div class="mx-auto flex max-w-3xl gap-2">
                <button type="button" wire:click="simpan" wire:loading.attr="disabled"
                        class="h-12 flex-1 rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50 disabled:opacity-60">Simpan</button>
                <button type="button" wire:click="simpanDanSelesai" wire:loading.attr="disabled"
                        class="h-12 flex-1 rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800 disabled:opacity-60">Simpan &amp; selesai</button>
            </div>
        </div>
    @endif
</div>
