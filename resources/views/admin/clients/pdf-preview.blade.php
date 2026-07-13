<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Client NexaBot - {{ date('Y-m-d') }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #334155;
            margin: 0;
            padding: 40px;
            font-size: 12px;
            line-height: 1.5;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .logo-title h1 {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }
        .logo-title p {
            font-size: 11px;
            color: #64748b;
            margin: 4px 0 0 0;
        }
        .meta-info {
            text-align: right;
            font-size: 11px;
            color: #64748b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-active { background-color: #dcfce7; color: #15803d; }
        .status-trial { background-color: #dbeafe; color: #1d4ed8; }
        .status-suspended { background-color: #ffe4e6; color: #b91c1c; }
        .status-expired { background-color: #fef3c7; color: #b45309; }
        .status-inactive { background-color: #f1f5f9; color: #475569; }
        
        @media print {
            body {
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
        .print-btn-container {
            margin-bottom: 20px;
            text-align: right;
        }
        .print-btn {
            background-color: #059669;
            color: white;
            border: none;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
        }
        .print-btn:hover {
            background-color: #047857;
        }
    </style>
</head>
<body onload="window.print()">

    <div class="print-btn-container no-print">
        <button onclick="window.print()" class="print-btn">Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <div class="logo-title">
            <h1>NexaBot Client Report</h1>
            <p>Daftar seluruh pelanggan dan status lisensi platform NexaBot.</p>
        </div>
        <div class="meta-info">
            <strong>Tanggal Cetak:</strong> {{ date('Y-m-d H:i:s') }}<br>
            <strong>Total Client:</strong> {{ $clients->count() }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Perusahaan</th>
                <th>Owner</th>
                <th>Email</th>
                <th>Nomor HP</th>
                <th>Industri</th>
                <th>Paket</th>
                <th>Status</th>
                <th>Tanggal Daftar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($clients as $client)
                <tr>
                    <td>#{{ $client->id }}</td>
                    <td><strong>{{ $client->company_name }}</strong></td>
                    <td>{{ $client->owner_name }}</td>
                    <td>{{ $client->email }}</td>
                    <td>{{ $client->phone }}</td>
                    <td>{{ $client->industry ?? '-' }}</td>
                    <td>{{ $client->subscription->package->name ?? 'None' }}</td>
                    <td>
                        <span class="status-badge status-{{ $client->status }}">
                            {{ $client->status }}
                        </span>
                    </td>
                    <td>{{ $client->created_at->format('Y-m-d') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
