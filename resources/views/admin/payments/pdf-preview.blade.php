<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Pembayaran - NexaBot</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; margin: 20px; }
        h1 { font-size: 20px; margin-bottom: 5px; }
        .subtitle { color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { bg-color: #f5f5f5; font-weight: bold; }
        .badge { display: inline-block; padding: 3px 6px; border-radius: 3px; font-size: 10px; font-weight: bold; }
        .badge-success { background-color: #e6f4ea; color: #137333; }
        .badge-pending { background-color: #fef7e0; color: #b06000; }
        .badge-failed { background-color: #fce8e6; color: #c5221f; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()" style="padding: 6px 12px; background: #10b981; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Cetak Laporan</button>
    </div>

    <h1>Laporan Daftar Transaksi Pembayaran</h1>
    <div class="subtitle">NexaBot SaaS Client Payment Records - Dicetak pada {{ date('d M Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>ID Transaksi</th>
                <th>Nomor Invoice</th>
                <th>Client</th>
                <th>Metode Pembayaran</th>
                <th>Jumlah</th>
                <th>Status</th>
                <th>Tanggal Bayar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($payments as $index => $pay)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td><strong>{{ $pay->transaction_id ?? '-' }}</strong></td>
                <td>{{ $pay->invoice->invoice_number ?? '-' }}</td>
                <td>{{ $pay->invoice->client->company_name ?? '-' }}</td>
                <td>{{ $pay->payment_method }} ({{ $pay->payment_gateway ?? 'Manual' }})</td>
                <td>Rp{{ number_format($pay->amount, 0, ',', '.') }}</td>
                <td>
                    <span class="badge 
                        @if($pay->status === 'Success') badge-success
                        @elseif($pay->status === 'Pending') badge-pending
                        @else badge-failed
                        @endif">
                        {{ $pay->status }}
                    </span>
                </td>
                <td>{{ $pay->paid_at ? $pay->paid_at->format('d M Y H:i') : '-' }}</td>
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
