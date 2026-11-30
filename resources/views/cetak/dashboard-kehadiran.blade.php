<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap kehadiran</title>
    <style>
        body { font-family: system-ui, sans-serif; font-size: 12px; margin: 16px; color: #0f172a; }
        h1 { margin: 0; font-size: 18px; } h2 { margin: 18px 0 6px; font-size: 14px; }
        p.meta { margin: 2px 0 10px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #94a3b8; padding: 3px 6px; text-align: left; } td.n, th.n { text-align: right; }
        .tombol { margin-bottom: 12px; } .tombol button { padding: 6px 12px; }
        @media print { .tombol { display: none; } }
    </style>
</head>
<body>
    <div class="tombol"><button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button></div>
    <h1>Rekap kehadiran siswa — SMAN 6 Yogyakarta</h1>
    <p class="meta">Periode {{ $data['dari']->format('d-m-Y') }} s.d. {{ $data['sampai']->format('d-m-Y') }}@if ($data['tahunAjaran']) · Tahun ajaran {{ $data['tahunAjaran']->nama }}@endif · dicetak oleh {{ $pencetak }} pada {{ now()->format('d-m-Y H:i') }}</p>
    <p class="meta">Persen hadir = (hadir + terlambat) / seluruh baris presensi (per siswa per jam pelajaran).</p>

    <h2>Per kelas</h2>
    <table>
        <thead><tr><th>Kelas</th><th class="n">Hadir</th><th class="n">Terlambat</th><th class="n">Sakit</th><th class="n">Izin</th><th class="n">Izin tidak ikut</th><th class="n">Alpa</th><th class="n">Total</th><th class="n">% hadir</th></tr></thead>
        <tbody>
        @foreach ($data['perKelas'] as $k)
            <tr><td>{{ $k['kelas'] }}</td><td class="n">{{ $k['hadir'] }}</td><td class="n">{{ $k['terlambat'] }}</td><td class="n">{{ $k['sakit'] }}</td><td class="n">{{ $k['izin'] }}</td><td class="n">{{ $k['izin_tidak_ikut'] }}</td><td class="n">{{ $k['alpa'] }}</td><td class="n">{{ $k['total'] }}</td><td class="n">{{ $k['persen'] ?? '—' }}</td></tr>
        @endforeach
        <tr><th>Seluruhnya</th><th class="n">{{ $data['total']['hadir'] }}</th><th class="n">{{ $data['total']['terlambat'] }}</th><th class="n">{{ $data['total']['sakit'] }}</th><th class="n">{{ $data['total']['izin'] }}</th><th class="n">{{ $data['total']['izin_tidak_ikut'] }}</th><th class="n">{{ $data['total']['alpa'] }}</th><th class="n">{{ $data['total']['total'] }}</th><th class="n">{{ $data['total']['persen'] ?? '—' }}</th></tr>
        </tbody>
    </table>

    <h2>Alpa berulang (≥ {{ $data['ambang'] }} hari dalam {{ $data['jendela'] }} hari terakhir)</h2>
    <table>
        <thead><tr><th>Nama</th><th>Kelas</th><th class="n">Hari alpa</th><th class="n">Jam alpa</th></tr></thead>
        <tbody>
        @forelse ($data['alpaBerulang'] as $s)
            <tr><td>{{ $s['nama'] }}</td><td>{{ $s['kelas'] }}</td><td class="n">{{ $s['hari'] }}</td><td class="n">{{ $s['jam'] }}</td></tr>
        @empty
            <tr><td colspan="4">Tidak ada.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
