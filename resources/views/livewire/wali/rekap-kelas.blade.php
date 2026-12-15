<div class="space-y-4">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-daun-100 text-daun-700">@svg('heroicon-o-table-cells', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Rekap kelas</span></h1>
        <p class="text-sm text-slate-600">Presensi semua jam pada satu hari. Ketuk sel untuk mengoreksi.</p>
    </div>

    <div class="grid grid-cols-2 gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100">
        <div>
            <label for="kelas" class="mb-1 block text-sm font-medium">Kelas</label>
            <select id="kelas" wire:model.live="kelasId" class="h-11 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                @foreach ($kelasOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
            </select>
        </div>
        <div>
            <label for="tanggal" class="mb-1 block text-sm font-medium">Tanggal</label>
            <input id="tanggal" type="date" wire:model.live="tanggal" class="h-11 w-full rounded-lg border border-slate-300 px-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
        </div>
    </div>

    @if ($pesan)
        <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-900 ring-1 ring-green-200" role="status">{{ $pesan }}</p>
    @endif

    @if ($koreksiSesi && $koreksiSiswa)
        <form wire:submit="simpanKoreksi" class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-2 ring-brand-300" aria-label="Koreksi presensi">
            <h2 class="font-semibold">Koreksi presensi</h2>
            <p class="text-sm text-slate-600">{{ $koreksiSiswa->nama }} · jam ke-{{ $koreksiSesi->jadwal->jamPelajaran->urutan }} ({{ $koreksiSesi->jadwal->mataPelajaran->nama }})</p>
            <div>
                <label for="k-status" class="mb-1 block text-sm font-medium">Status baru</label>
                <select id="k-status" wire:model="koreksiStatus" class="h-11 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    @foreach ($opsi as $nilai => $label) <option value="{{ $nilai }}">{{ $label }}</option> @endforeach
                </select>
            </div>
            <div>
                <label for="k-ket" class="mb-1 block text-sm font-medium">Keterangan (opsional)</label>
                <input id="k-ket" type="text" wire:model="koreksiKeterangan" maxlength="255" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            </div>
            <div>
                <label for="k-alasan" class="mb-1 block text-sm font-medium">Alasan koreksi <span class="text-red-700" aria-hidden="true">*</span></label>
                <textarea id="k-alasan" wire:model="koreksiAlasan" rows="2" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30"></textarea>
                @error('alasan') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            </div>
            @error('siswa') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            <div class="flex gap-2">
                <button type="button" wire:click="batalKoreksi" class="h-11 flex-1 rounded-lg bg-white text-sm font-medium ring-1 ring-brand-300 hover:bg-brand-50">Batal</button>
                <button type="submit" class="h-11 flex-1 rounded-xl bg-brand-700 text-sm font-bold text-white hover:bg-brand-800">Simpan koreksi</button>
            </div>
        </form>
    @endif

    @if ($sesi->isEmpty())
        <div class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-brand-100">
            <p class="font-medium">Tidak ada sesi pada tanggal ini.</p>
            <p class="mt-1 text-sm text-slate-600">Bukan hari sekolah, hari libur, atau jadwal belum dibuat.</p>
        </div>
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-brand-100">
            <table class="w-full min-w-max text-sm">
                <caption class="sr-only">Presensi per jam kelas pada tanggal terpilih</caption>
                <thead>
                    <tr class="border-b border-brand-100 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th scope="col" class="sticky left-0 bg-white px-3 py-2">Siswa</th>
                        @foreach ($sesi as $x)
                            <th scope="col" class="px-2 py-2 text-center" title="{{ $x->jadwal->mataPelajaran->nama }} · {{ $x->guruAktual->nama }}">
                                {{ $x->jadwal->jamPelajaran->urutan }}<span class="block normal-case text-[10px] font-normal">{{ \Illuminate\Support\Str::limit($x->jadwal->mataPelajaran->nama, 8, '') }}</span>
                                @if ($x->jadwal->kelompok_agama)<span class="block normal-case text-[10px] font-normal text-brand-700">{{ \App\Enums\Agama::tryFrom($x->jadwal->kelompok_agama)?->label() }}</span>@endif
                            </th>
                        @endforeach
                        <th scope="col" class="px-2 py-2 text-center">A</th>
                        <th scope="col" class="px-2 py-2 text-center">Izin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-50">
                    @foreach ($siswa as $s)
                        <tr>
                            <th scope="row" class="sticky left-0 whitespace-nowrap bg-white px-3 py-1 text-left font-medium">{{ $s->nama }}</th>
                            @foreach ($sesi as $x)
                                @php
                                    $p = $presensi->get($s->id)?->get($x->id);
                                    $st = $p?->status;
                                    $kelas = match (true) {
                                        $st === null => 'bg-slate-100 text-slate-500',
                                        $st === \App\Enums\StatusPresensi::Hadir => 'bg-green-100 text-green-900',
                                        $st === \App\Enums\StatusPresensi::Terlambat => 'bg-amber-100 text-amber-900',
                                        $st === \App\Enums\StatusPresensi::Alpa => 'bg-red-100 text-red-900',
                                        default => 'bg-sky-100 text-sky-900',
                                    };
                                @endphp
                                <td class="p-0.5 text-center">
                                    <button type="button" wire:click="mulaiKoreksi({{ $x->id }}, {{ $s->id }})"
                                            class="h-11 min-w-11 rounded-lg px-2 text-xs font-semibold {{ $kelas }} hover:ring-2 hover:ring-brand-400"
                                            aria-label="{{ $s->nama }}, jam {{ $x->jadwal->jamPelajaran->urutan }}: {{ $st?->label() ?? 'belum diisi' }}. Koreksi">
                                        {{ $st?->singkat() ?? '–' }}
                                    </button>
                                </td>
                            @endforeach
                            <td class="px-2 text-center font-medium {{ $ringkas[$s->id]['alpa'] ? 'text-red-800' : 'text-slate-400' }}">{{ $ringkas[$s->id]['alpa'] }}</td>
                            <td class="px-2 text-center {{ $ringkas[$s->id]['berizin'] ? 'text-sky-800' : 'text-slate-400' }}">{{ $ringkas[$s->id]['berizin'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-xs text-slate-500">H hadir · T terlambat · S sakit · I izin · IT izin tidak mengikuti pelajaran · A alpa · – belum diisi</p>

        <section aria-labelledby="jurnal-hari" class="space-y-2">
            <h2 id="jurnal-hari" class="font-semibold">Jurnal mengajar hari ini</h2>
            @foreach ($sesi as $x)
                <div class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                    <p class="font-medium">Jam ke-{{ $x->jadwal->jamPelajaran->urutan }} · {{ $x->jadwal->mataPelajaran->nama }} <span class="font-normal text-slate-600">— {{ $x->guruAktual->nama }}</span></p>
                    @if ($x->jurnal?->materi)
                        <p class="mt-1"><span class="text-slate-500">Materi:</span> {{ $x->jurnal->materi }}</p>
                        @if ($x->jurnal->kegiatan) <p><span class="text-slate-500">Kegiatan:</span> {{ $x->jurnal->kegiatan }}</p> @endif
                        @if ($x->jurnal->kemajuan_kelas) <p><span class="text-slate-500">Kemajuan kelas:</span> {{ $x->jurnal->kemajuan_kelas }}</p> @endif
                        @if ($x->jurnal->catatan) <p><span class="text-slate-500">Catatan:</span> {{ $x->jurnal->catatan }}</p> @endif
                    @else
                        <p class="mt-1 text-slate-500">Jurnal belum diisi.</p>
                    @endif
                </div>
            @endforeach
        </section>
    @endif
</div>
