<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Realisasi Anggaran</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        h1 { font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 4px 8px; text-align: left; }
        th { background-color: #f0f0f0; }
        .angka { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Realisasi Anggaran</h1>
    <p>Tahun Anggaran: {{ $tahunAnggaran?->tahun ?? 'Semua' }}</p>

    <table>
        <thead>
            <tr>
                <th>Divisi</th>
                <th>Kategori Pos</th>
                <th>Uraian</th>
                <th class="angka">Anggaran</th>
                <th class="angka">Realisasi</th>
                <th class="angka">Sisa</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($posAnggaran as $pos)
                <tr>
                    <td>{{ $pos->anggaranDivisi->divisi->nama }}</td>
                    <td>{{ $pos->kategoriPos->nama }}</td>
                    <td>{{ $pos->uraian }}</td>
                    <td class="angka">{{ \App\Services\Rupiah::format($pos->nominal) }}</td>
                    <td class="angka">{{ \App\Services\Rupiah::format($pos->realisasi) }}</td>
                    <td class="angka">{{ \App\Services\Rupiah::format($pos->nominal - $pos->realisasi) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Total</th>
                <th class="angka">{{ \App\Services\Rupiah::format($posAnggaran->sum('nominal')) }}</th>
                <th class="angka">{{ \App\Services\Rupiah::format($posAnggaran->sum('realisasi')) }}</th>
                <th class="angka">{{ \App\Services\Rupiah::format($posAnggaran->sum('nominal') - $posAnggaran->sum('realisasi')) }}</th>
            </tr>
        </tfoot>
    </table>
</body>
</html>
