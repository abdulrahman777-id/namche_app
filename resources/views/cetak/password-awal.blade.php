<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Password awal</title>
    <style>
        body { font-family: system-ui, sans-serif; font-size: 12px; margin: 16px; }
        h2 { margin: 0 0 4px; }
        p.peringatan { margin: 0 0 12px; color: #b91c1c; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border: 1px solid #94a3b8; padding: 4px 6px; text-align: left; }
        .kelompok { page-break-after: always; }
        .kelompok:last-child { page-break-after: auto; }
        code { font-size: 13px; }
    </style>
</head>
<body>
@foreach ($kelompok as $nama => $daftar)
    <section class="kelompok">
        <h2>{{ $nama ?: 'Tanpa kelompok' }}</h2>
        <p class="peringatan">Rahasia. Halaman ini hanya dapat dibuka sekali; simpan sebagai PDF atau cetak sekarang.</p>
        <table>
            <thead><tr><th>No</th><th>Nama</th><th>Username</th><th>Password awal</th></tr></thead>
            <tbody>
            @foreach ($daftar as $i => $baris)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $baris->user->name }}</td>
                    <td><code>{{ $baris->user->username }}</code></td>
                    <td><code>{{ $baris->password }}</code></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
@endforeach
</body>
</html>
