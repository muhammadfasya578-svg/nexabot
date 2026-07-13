<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Invoices - NexaBot</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; margin: 20px; }
        h1 { font-size: 20px; margin-bottom: 5px; }
        .subtitle { color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { bg-color: #f5f5f5; font-weight: bold; }
        .badge { display: inline-block; padding: 3px 6px; border-radius: 3px; font-size: 10px; font-weight: bold; }
        .badge-paid { background-color: #e6f4ea; color: #137333; }
        .badge-unpaid { background-color: #fef7e0; color: #b06000; }
        .badge-cancelled { background-color: #fce8e6; color: #c5221f; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()" style="padding: 6px 12px; background: #10b981; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Cetak Laporan</button>
    </div>

    <h1>Laporan Daftar Invoices</h1>
    <div class="subtitle">NexaBot SaaS Client Billing Invoices - Dicetak pada {{ date('d M Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nomor Invoice</th>
                <th>Client</th>
                <th>Total Tagihan</th>
                <th>Status</th>
                <th>Jatuh Tempo</th>
                <th>Tanggal Lunas</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoices as $index => $inv)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td><strong>{{ $inv->invoice_number }}</strong></td>
                <td>{{ $inv->client->company_name ?? '-' }}</td>
                <td>Rp{{ number_format($inv->total, 0, ',', '.') }}</td>
                <td>
                    <span class="badge 
                        @if($inv->status === 'Paid') badge-paid
                        @elseif($inv->status === 'Unpaid') badge-unpaid
                        @else badge-cancelled
                        @endif">
                        {{ $inv->status }}
                    </span>
                </td>
                <td>{{ $inv->due_date ? $inv->due_date->format('d M Y') : '-' }}</td>
                <td>{{ $inv->paid_at ? $inv->paid_at->format('d M Y H:i') : '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 500);
        });
    </script>
</body>
</html>
