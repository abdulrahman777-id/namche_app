@php
    $jam = (int) now()->format('G');
    $salam = match (true) { $jam < 11 => 'Selamat pagi', $jam < 15 => 'Selamat siang', $jam < 18 => 'Selamat sore', default => 'Selamat malam' };

    // Warna per keluarga: ubin utama (pertama yang tampil) memakai warna penuh, sisanya warna lembut.
    $gaya = [
        'daun' => ['penuh' => 'bg-daun-600 text-white hover:bg-daun-700', 'ketPenuh' => 'text-daun-50', 'lembut' => 'bg-daun-100 text-daun-900 hover:bg-daun-200', 'ket' => 'text-daun-800'],
        'kunyit' => ['penuh' => 'bg-kunyit-400 text-kunyit-900 hover:bg-kunyit-300', 'ketPenuh' => 'text-kunyit-900', 'lembut' => 'bg-kunyit-100 text-kunyit-900 hover:bg-kunyit-200', 'ket' => 'text-kunyit-800'],
        'saga' => ['penuh' => 'bg-saga-600 text-white hover:bg-saga-700', 'ketPenuh' => 'text-saga-50', 'lembut' => 'bg-saga-100 text-saga-800 hover:bg-saga-200', 'ket' => 'text-saga-700'],
        'toska' => ['penuh' => 'bg-brand-900 text-white hover:bg-brand-950', 'ketPenuh' => 'text-brand-100', 'lembut' => 'bg-brand-100 text-brand-900 hover:bg-brand-200', 'ket' => 'text-brand-800'],
        'tinta' => ['penuh' => 'kawung bg-brand-950 text-white hover:bg-brand-900', 'ketPenuh' => 'text-brand-200', 'lembut' => 'kawung bg-brand-950 text-white hover:bg-brand-900', 'ket' => 'text-brand-200'],
    ];

    $ubin = collect([
        ['tampil' => $menu['sesi'], 'url' => route('guru.sesi'), 'judul' => 'Sesi mengajar hari ini', 'ket' => 'Isi presensi siswa dan jurnal kelas', 'warna' => 'daun'],
        ['tampil' => $menu['presensiSaya'], 'url' => route('presensi.saya'), 'judul' => 'Lihat presensi', 'ket' => 'Kehadiran per jam pelajaran setiap bulan', 'warna' => 'daun'],
        ['tampil' => $menu['dashboard'], 'url' => route('dashboard'), 'judul' => 'Dashboard kehadiran', 'ket' => 'Kehadiran per kelas, tren, dan alpa berulang', 'warna' => 'toska'],
        ['tampil' => $menu['izin'], 'url' => route('izin'), 'judul' => $menu['izinHarian'] ? 'Izin anak' : 'Izin tidak mengikuti pelajaran', 'ket' => $menu['izinHarian'] ? 'Ajukan izin sakit atau keperluan keluarga' : 'Ajukan izin untuk jam pelajaran tertentu', 'warna' => 'kunyit'],
        ['tampil' => $menu['persetujuan'], 'url' => route('persetujuan'), 'judul' => 'Persetujuan izin', 'ket' => $jumlahPersetujuan > 0 ? $jumlahPersetujuan.' menunggu keputusan Anda' : 'Tidak ada pengajuan yang menunggu', 'warna' => 'kunyit', 'angka' => $jumlahPersetujuan],
        ['tampil' => true, 'url' => route('pengumuman'), 'judul' => 'Pengumuman', 'ket' => $pengumumanBaru > 0 ? $pengumumanBaru.' baru dalam tiga hari terakhir' : 'Kabar dan edaran dari sekolah', 'warna' => 'saga', 'angka' => $pengumumanBaru],
        ['tampil' => $menu['rekap'], 'url' => route('wali.rekap'), 'judul' => 'Rekap kelas dan koreksi presensi', 'ket' => 'Ringkasan kelas perwalian Anda', 'warna' => 'daun'],
        ['tampil' => $menu['jurnal'], 'url' => route('jurnal'), 'judul' => 'Jurnal mengajar', 'ket' => 'Catatan materi dari setiap sesi', 'warna' => 'toska'],
        ['tampil' => $menu['supervisi'], 'url' => route('supervisi'), 'judul' => 'Supervisi mengajar', 'ket' => 'Kehadiran guru dan guru pengganti', 'warna' => 'toska'],
        ['tampil' => $menu['bk'], 'url' => route('bk'), 'judul' => 'Bimbingan konseling', 'ket' => 'Catatan siswa bimbingan', 'warna' => 'saga'],
        ['tampil' => auth()->user()->can(\App\Enums\Izin::AksesPanelAdmin->value), 'url' => url('/admin'), 'judul' => 'Buka panel admin', 'ket' => 'Data induk, akun, dan pengaturan sekolah', 'warna' => 'tinta'],
    ])->filter(fn ($u) => $u['tampil'])->values();

    $biasa = $ubin->keys()->filter(fn ($i) => $i > 0 && $ubin[$i]['warna'] !== 'tinta');
    $jumlahBiasa = $biasa->count();
    $iTerakhirBiasa = $biasa->last();
@endphp

<div class="space-y-6">
    @if (session('status'))
        <p class="rounded-xl bg-daun-50 px-4 py-3 text-sm font-medium text-daun-800 ring-1 ring-daun-200" role="status">{{ session('status') }}</p>
    @endif

    <section class="kawung relative overflow-hidden rounded-3xl bg-brand-700 px-5 pb-6 pt-5 text-white sm:px-7 sm:pb-8 sm:pt-6" aria-labelledby="sapaan">
        <p class="text-sm font-medium text-brand-100">{{ now()->translatedFormat('l, j F Y') }}</p>
        <p class="mt-4 text-lg font-semibold text-kunyit-200">{{ $salam }},</p>
        <h1 id="sapaan" class="text-[1.85rem] font-extrabold leading-[1.1] sm:text-4xl">{{ $user->name }}</h1>
        @if ($peran->isNotEmpty())
            <ul class="mt-4 flex flex-wrap gap-2" aria-label="Peran">
                @foreach ($peran as $p)
                    <li class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold ring-1 ring-white/25">{{ \App\Enums\Peran::tryFrom($p)?->label() ?? $p }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <nav aria-label="Menu utama" class="grid grid-cols-2 gap-3">
        @foreach ($ubin as $i => $u)
            @php
                $utama = $i === 0;
                $g = $gaya[$u['warna']];
                // Ubin biasa terakhir yang tersisa sendirian di barisnya dilebarkan penuh.
                $sendirian = ! $utama && $i === $iTerakhirBiasa && $jumlahBiasa % 2 === 1;
            @endphp
            <a href="{{ $u['url'] }}" @class(['ubin', $utama ? $g['penuh'] : $g['lembut'], 'col-span-2' => $utama || $sendirian || $u['warna'] === 'tinta'])>
                <span class="flex items-start justify-between gap-3">
                    <span @class(['ubin-judul', 'text-xl sm:text-2xl' => $utama])>{{ $u['judul'] }}</span>
                    @if (($u['angka'] ?? 0) > 0)
                        <span class="shrink-0 rounded-full bg-white px-2.5 py-0.5 text-sm font-extrabold text-brand-950 shadow-sm" aria-hidden="true">{{ $u['angka'] }}</span>
                    @endif
                </span>
                <span @class(['ubin-ket', $utama ? $g['ketPenuh'] : $g['ket']])>{{ $u['ket'] }}</span>
            </a>
        @endforeach
    </nav>

    <section aria-labelledby="judul-akun">
        <h2 id="judul-akun" class="mb-2 px-1 text-sm font-bold text-brand-900">Akun</h2>
        <div class="divide-y divide-brand-100 overflow-hidden rounded-2xl bg-white ring-1 ring-brand-100">
            @if ($menu['nomorWa'])
                <a href="{{ route('verifikasi.wa') }}" class="flex min-h-14 items-center justify-between gap-3 px-4 font-semibold text-brand-950 hover:bg-brand-50">
                    Nomor WhatsApp
                    @if ($nomorWaBelumVerifikasi) <span class="rounded-full bg-kunyit-100 px-2.5 py-0.5 text-xs font-bold text-kunyit-900">Belum diverifikasi</span> @endif
                </a>
            @endif
            <a href="{{ route('password.ganti') }}" class="flex min-h-14 items-center px-4 font-semibold text-brand-950 hover:bg-brand-50">Ganti password</a>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <button type="submit" class="flex min-h-14 w-full items-center px-4 text-left font-semibold text-saga-700 hover:bg-saga-50">Keluar</button>
            </form>
        </div>
    </section>
</div>
