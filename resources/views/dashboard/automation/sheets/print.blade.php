<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Data - {{ $sheet->name }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            margin: 30px;
            font-size: 12px;
            line-height: 1.5;
        }
        .header {
            margin-bottom: 30px;
            border-bottom: 2px solid #eaeaea;
            padding-bottom: 15px;
        }
        .header h1 {
            font-size: 20px;
            margin: 0 0 5px 0;
            color: #111;
        }
        .header p {
            margin: 0;
            color: #666;
            font-size: 11px;
        }
        .metadata {
            margin-bottom: 20px;
            font-size: 11px;
            color: #555;
            display: flex;
            justify-content: space-between;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
            text-align: left;
            border-bottom: 2px solid #ddd;
            color: #222;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.5px;
        }
        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        tr:nth-child(even) td {
            background-color: #fafafa;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
        }
        .status-baru, .status-selesai {
            background-color: #e6f4ea;
            color: #137333;
        }
        .status-diproses {
            background-color: #fef7e0;
            color: #b06000;
        }
        .status-batal {
            background-color: #fce8e6;
            color: #c5221f;
        }
        @media print {
            body {
                margin: 20px;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Data: {{ $sheet->name }}</h1>
        <p>Aplikasi Otomasi AI NexaBot — Pusat Penyimpanan Data</p>
    </div>

    <div class="metadata">
        <div>
            <strong>Tanggal Cetak:</strong> {{ now()->translatedFormat('d F Y H:i') }}<br>
            <strong>Total Baris:</strong> {{ count($rows) }} data
        </div>
        <div style="text-align: right;">
            <strong>Status Cetak:</strong> Resmi / Terverifikasi<br>
            <strong>Pemilik Akun:</strong> {{ Auth::user()->name }} ({{ Auth::user()->email }})
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 40px;">#</th>
                @foreach($headers as $header)
                    <th>{{ $header === 'status' ? 'Status' : ucfirst($header) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    @foreach($headers as $header)
                        <td>
                            @if($header === 'status')
                                @php
                                    $rawStatus = $row['status'] ?? $row['Status'] ?? 'Baru';
                                    $statusClass = strtolower($rawStatus);
                                @endphp
                                <span class="status-badge status-{{ $statusClass }}">
                                    {{ $rawStatus }}
                                </span>
                            @else
                                {{ is_array($row[$header] ?? '') ? json_encode($row[$header]) : ($row[$header] ?? '') }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
