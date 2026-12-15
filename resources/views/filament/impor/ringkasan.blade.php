@php
    $r = $impor->ringkasan ?? [];
    $masalah = collect($impor->masalah ?? []);
@endphp
<div style="font-size: .875rem; line-height: 1.4;">
    <p><strong>{{ $impor->nama_file }}</strong> · {{ $impor->jenis }} · status: <strong>{{ $impor->status }}</strong></p>

    @if ($impor->status === 'gagal')
        <p style="color:#b91c1c; margin-top:.5rem;">{{ $impor->pesan_gagal }}</p>
    @endif

    @if ($r)
        <table style="margin-top:.75rem; border-collapse: collapse;">
            @foreach (['total' => 'Total baris', 'baru' => 'Baru', 'berubah' => 'Berubah', 'tetap' => 'Tidak berubah', 'bermasalah' => 'Bermasalah (dilewati)', 'peringatan' => 'Peringatan', 'akun_dibuat' => 'Akun dibuat', 'tanpa_nis' => 'Siswa tanpa NIS', 'jadwal_disesuaikan' => 'Jadwal dipindah ke jam yang sesuai harinya'] as $kunci => $label)
                @if (array_key_exists($kunci, $r))
                    <tr><td style="padding:2px 12px 2px 0;">{{ $label }}</td><td><strong>{{ $r[$kunci] }}</strong></td></tr>
                @endif
            @endforeach
        </table>

        @if (! empty($r['kelas_baru']))
            <p style="margin-top:.75rem;"><strong>Kelas yang akan dibentuk:</strong> {{ implode(', ', $r['kelas_baru']) }}</p>
        @endif

        @if (! empty($r['mapel_baru']))
            <p style="margin-top:.75rem;"><strong>Mata pelajaran yang akan dibuat:</strong> {{ implode(', ', $r['mapel_baru']) }}</p>
        @endif

        @if (! empty($r['saran_role']))
            <p style="margin-top:.75rem;"><strong>Usulan role dari Tugas Tambahan</strong> (belum diberikan; konfirmasi lewat menu penugasan):</p>
            <ul style="margin-left:1.25rem; list-style: disc;">
                @foreach ($r['saran_role'] as $s)
                    <li>{{ $s['nama'] }} — {{ $s['tugas'] }} → {{ implode(', ', $s['saran']) }}</li>
                @endforeach
            </ul>
        @endif
    @endif

    @if ($masalah->isNotEmpty())
        <p style="margin-top:.75rem;"><strong>Laporan masalah</strong> ({{ $masalah->count() }}{{ $masalah->count() >= 1000 ? '+' : '' }} baris; tampil 200 pertama, selengkapnya lewat unduhan):</p>
        <table style="width:100%; border-collapse: collapse; margin-top:.25rem;">
            <thead><tr style="text-align:left;"><th>Baris</th><th>Nama</th><th>Tingkat</th><th>Pesan</th></tr></thead>
            <tbody>
                @foreach ($masalah->take(200) as $m)
                    <tr style="border-top:1px solid #cbd5e1;">
                        <td style="padding:2px 8px 2px 0;">{{ $m['baris'] }}</td>
                        <td style="padding-right:8px;">{{ $m['nama'] }}</td>
                        <td style="padding-right:8px;">{{ $m['tingkat'] }}</td>
                        <td>{{ $m['pesan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
