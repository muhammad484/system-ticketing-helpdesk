<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Rekap Tiket Selesai</title>
    <style>
        body {
            font-family: sans-serif;
            font-size: 12px;
            color: #1f2937;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #111827;
            padding-bottom: 10px;
        }

        .header h2 {
            margin: 0;
            color: #dc2626;
        }

        .header p {
            margin: 4px 0 0;
            font-size: 11px;
            color: #4b5563;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            border: 1px solid #9ca3af;
            padding: 7px;
            text-align: left;
        }

        th {
            background-color: #f3f4f6;
            font-weight: bold;
        }

        .footer {
            margin-top: 30px;
            text-align: right;
            font-size: 11px;
        }
    </style>
</head>

<body>
    <div class="header">
        <h2>Tolong Aku - IT Helpdesk</h2>
        <p>Laporan Rekap Tiket Selesai ({{ $type === 'daily' ? 'Harian' : 'Bulanan' }})</p>
        <p>Periode: {{ $periodLabel }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Tiket</th>
                <th>Judul Kendala</th>
                <th>Kategori</th>
                <th>Prioritas</th>
                <th>Teknisi</th>
                <th>Tanggal Selesai</th>
                <th>Durasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($completedTickets as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item['code'] }}</td>
                    <td>{{ $item['title'] }}</td>
                    <td>{{ $item['category'] }}</td>
                    <td>{{ $item['priority'] }}</td>
                    <td>{{ $item['technician'] }}</td>
                    <td>{{ $item['finished_at'] }}</td>
                    <td>{{ $item['duration'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada: {{ date('d/m/Y H:i') }} WIB
    </div>
</body>

</html>
