@php
    $label = [
        'belum_diisi' => ['Jam kosong', 'bg-red-50 text-red-900 ring-red-200'],
        'izin' => ['Izin disetujui', 'bg-violet-50 text-violet-900 ring-violet-200'],
        'pengganti' => ['Guru pengganti', 'bg-sky-50 text-sky-900 ring-sky-200'],
        'terlambat' => ['Terisi terlambat', 'bg-amber-50 text-amber-900 ring-amber-200'],
        'tepat_waktu' => ['Terisi tepat waktu', 'bg-green-50 text-green-900 ring-green-200'],
    ];
@endphp
<div class="space-y-4">
    <div>
        <h1 class="flex items-center gap-3 text-2xl font-extrabold leading-tight text-brand-950"><span class="chip-ikon bg-brand-100 text-brand-700">@svg('heroicon-o-clipboard-document-list', 'size-6', ['aria-hidden' => 'true'])</span><span class="min-w-0">Supervisi mengajar</span></h1>
        <p class="text-sm text-slate-600">@if ($lingkup === 'penuh') Jadwal terhadap sesi yang diisi guru. @else Sesi yang belum diisi, untuk ditindaklanjuti. @endif</p>
    </div>

    @if ($pesan) <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200" role="status">{{ $pesan }}</p> @endif

    <form class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-brand-100" wire:submit.prevent>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="dari" class="mb-1 block text-sm font-medium">Dari</label>
                <input id="dari" type="date" wire:model.live="dari" class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            </div>
            <div>
                <label for="sampai" class="mb-1 block text-sm font-medium">Sampai</label>
                <input id="sampai" type="date" wire:model.live="sampai" class="h-12 w-full rounded-lg border border-slate-300 px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
            </div>
            <div>
                <label for="guru" class="mb-1 block text-sm font-medium">Guru</label>
                <select id="guru" wire:model.live="guruId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    <option value="">Semua guru</option>
                    @foreach ($guruOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
                </select>
            </div>
            <div>
                <label for="kelas" class="mb-1 block text-sm font-medium">Kelas</label>
                <select id="kelas" wire:model.live="kelasId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                    <option value="">Semua kelas</option>
                    @foreach ($kelasOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
                </select>
            </div>
            @if ($lingkup === 'penuh')
                <div class="col-span-2">
                    <label for="kategori" class="mb-1 block text-sm font-medium">Kategori</label>
                    <select id="kategori" wire:model.live="kategori" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Semua kategori</option>
                        @foreach ($kategoriOpsi as $k => $l) <option value="{{ $k }}">{{ $l }}</option> @endforeach
                    </select>
                </div>
            @endif
        </div>
    </form>

    <dl class="grid grid-cols-2 gap-2 text-center text-sm">
        @foreach ($label as $k => [$nama, $warna])
            @if ($lingkup === 'penuh' || $k === 'belum_diisi')
                <div class="rounded-xl px-2 py-3 ring-1 {{ $warna }}"><dt class="text-xs">{{ $nama }}</dt><dd class="text-2xl font-semibold">{{ $hitung[$k] }}</dd></div>
            @endif
        @endforeach
    </dl>

    <ul class="space-y-2">
        @forelse ($sesi as $s)
            @php($kat = $kategoriSesi[$s->id])
            <li class="rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-brand-100">
                <div class="flex items-start justify-between gap-2">
                    <p class="min-w-0 font-medium">{{ $s->tanggal->translatedFormat('D, d-m-Y') }} · Jam {{ $s->jadwal->jamPelajaran->urutan }} · {{ $s->kelas->nama }} · {{ $s->jadwal->mataPelajaran->nama }}</p>
                    @isset($label[$kat]) <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $label[$kat][1] }}">{{ $label[$kat][0] }}</span> @endisset
                </div>
                <p class="text-slate-600">
                    {{ $s->guruAktual->nama }}
                    @if ($s->adaGuruPengganti()) (menggantikan {{ $s->jadwal->guru->nama }}) @endif
                    @if ($s->diisi_pada) · diisi {{ $s->diisi_pada->format('d-m-Y H:i') }} @endif
                </p>

                <div class="mt-2 flex flex-wrap gap-2">
                    @if ($lingkup === 'penuh' && $s->jurnal)
                        <button type="button" wire:click="bukaJurnal({{ $s->id }})" class="min-h-11 rounded-lg px-3 text-sm font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50" aria-expanded="{{ $terbukaId === $s->id ? 'true' : 'false' }}">{{ $terbukaId === $s->id ? 'Tutup jurnal' : 'Lihat jurnal' }}</button>
                    @endif
                    @if ($s->status !== 'selesai')
                        @can('tugaskanPengganti', $s)
                            <button type="button" wire:click="mulaiPengganti({{ $s->id }})" class="min-h-11 rounded-lg px-3 text-sm font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Tugaskan pengganti</button>
                        @endcan
                    @endif
                </div>

                @if ($terbukaId === $s->id && $s->jurnal)
                    <div class="mt-3 space-y-1 rounded-lg bg-brand-50 p-3">
                        <p><span class="text-slate-600">Materi:</span> {{ $s->jurnal->materi ?: '—' }}</p>
                        @if ($s->jurnal->kegiatan) <p><span class="text-slate-600">Kegiatan:</span> {{ $s->jurnal->kegiatan }}</p> @endif
                        @if ($s->jurnal->kemajuan_kelas) <p><span class="text-slate-600">Kemajuan kelas:</span> {{ $s->jurnal->kemajuan_kelas }}</p> @endif
                        @if ($s->jurnal->catatan) <p><span class="text-slate-600">Catatan:</span> {{ $s->jurnal->catatan }}</p> @endif
                    </div>
                @endif

                @if ($penggantiSesiId === $s->id)
                    <form wire:submit="simpanPengganti" class="mt-3 space-y-2">
                        <label for="pengganti-{{ $s->id }}" class="block text-sm font-medium">Guru pengganti</label>
                        <select id="pengganti-{{ $s->id }}" wire:model="penggantiGuruId" class="h-12 w-full rounded-lg border border-slate-300 bg-white px-2 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/30">
                            <option value="">Pilih guru</option>
                            @foreach ($guruOpsi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
                        </select>
                        @error('penggantiGuruId') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                        <div class="flex gap-2">
                            <button type="submit" class="h-12 flex-1 rounded-xl bg-brand-700 text-base font-bold text-white hover:bg-brand-800">Simpan</button>
                            <button type="button" wire:click="batalPengganti" class="h-12 flex-1 rounded-lg bg-white text-base font-medium text-brand-800 ring-1 ring-brand-300 hover:bg-brand-50">Batal</button>
                        </div>
                    </form>
                @endif
            </li>
        @empty
            <li class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-brand-100"><p class="font-medium">Tidak ada sesi pada pilihan ini.</p></li>
        @endforelse
    </ul>

    {{ $sesi->links() }}
</div>
