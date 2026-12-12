<div class="space-y-5">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-daun-100 text-daun-700">@svg('heroicon-o-academic-cap', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Sesi mengajar</span></h1>
        <p class="text-sm text-slate-600">Pilih sesi untuk mengisi presensi dan jurnal.</p>
    </div>

    @forelse ($perTanggal as $tanggal => $daftar)
        <section aria-labelledby="t-{{ $tanggal }}">
            <h2 id="t-{{ $tanggal }}" class="mb-2 text-sm font-semibold text-brand-800">
                {{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d-m-Y') }}
                @if ($tanggal === $hariIni) <span class="ml-1 rounded-full bg-brand-700 px-2 py-0.5 text-xs font-medium text-white">Hari ini</span> @endif
            </h2>
            <ul class="space-y-2">
                @foreach ($daftar as $s)
                    @php
                        $label = ['belum' => 'Belum diisi', 'terisi' => 'Terisi', 'selesai' => 'Selesai'][$s->status] ?? $s->status;
                        $warna = ['belum' => 'bg-amber-100 text-amber-900', 'terisi' => 'bg-sky-100 text-sky-900', 'selesai' => 'bg-green-100 text-green-900'][$s->status] ?? 'bg-slate-100 text-slate-800';
                        // Tersimpan tetapi kemajuan kelas masih kosong: belum dihitung mengajar.
                        if ($s->status !== 'belum' && ! $s->terisiLengkap()) {
                            $label = 'Kemajuan kelas belum diisi';
                            $warna = 'bg-amber-100 text-amber-900';
                        }
                    @endphp
                    <li>
                        <a href="{{ route('guru.sesi.isi', $s) }}"
                           class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100 hover:ring-brand-300">
                            <div class="grid size-12 shrink-0 place-items-center rounded-xl bg-brand-50 text-center leading-tight text-brand-800">
                                <span class="text-[10px] uppercase tracking-wide">Jam</span>
                                <span class="text-lg font-semibold">{{ $s->jadwal->jamPelajaran->urutan }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ $s->kelas->nama }} · {{ $s->jadwal->mataPelajaran->nama }}</p>
                                <p class="text-sm text-slate-600">
                                    {{ $s->jadwal->jamPelajaran->mulai() }}–{{ $s->jadwal->jamPelajaran->selesai() }}
                                    @if ($s->adaGuruPengganti()) · <span class="font-medium text-brand-800">Guru pengganti</span> @endif
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $warna }}">{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-brand-100">
            <p class="font-medium">Tidak ada sesi mengajar.</p>
            <p class="mt-1 text-sm text-slate-600">Belum ada jadwal untuk hari ini, atau hari ini hari libur.</p>
        </div>
    @endforelse
</div>
