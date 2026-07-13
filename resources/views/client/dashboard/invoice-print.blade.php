<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #{{ $invoice->invoice_number }} — NexaBot AI</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 40px;
            font-size: 14px;
            line-height: 1.5;
            background-color: #fff;
        }

        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #eaeaea;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.02);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
        }

        .logo-section h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
        }

        .logo-section span {
            color: #10b981;
        }

        .logo-section p {
            margin: 5px 0 0 0;
            color: #64748b;
            font-size: 12px;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-paid {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-unpaid {
            background-color: #fef3c7;
            color: #92400e;
        }

        .details-grid {
            display: grid;
            grid-cols: 2;
            display: -ms-grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 40px;
        }

        .detail-block h3 {
            margin: 0 0 10px 0;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
        }

        .detail-block p {
            margin: 3px 0;
            color: #1e293b;
        }

        .detail-block .name {
            font-weight: 700;
            font-size: 16px;
        }

        .table-section {
            margin-bottom: 40px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            border-bottom: 2px solid #eaeaea;
            padding: 12px;
            font-weight: 700;
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
        }

        td {
            border-bottom: 1px solid #eaeaea;
            padding: 16px 12px;
            color: #1e293b;
        }

        .text-right {
            text-align: right;
        }

        .total-section {
            margin-left: auto;
            width: 300px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
        }

        .total-row.grand-total {
            border-top: 2px solid #eaeaea;
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            padding-top: 15px;
        }

        .print-btn-container {
            max-width: 800px;
            margin: 20px auto 0 auto;
            text-align: right;
        }

        .print-btn {
            background-color: #10b981;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .print-btn:hover {
            background-color: #059669;
        }

        @media print {
            body {
                padding: 0;
            }
            .invoice-container {
                border: none;
                box-shadow: none;
                padding: 0;
            }
            .print-btn-container {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="invoice-container">
        <div class="header">
            <div class="logo-section">
                <h1>NexaBot<span>.</span></h1>
                <p>PT. Nexa Inovasi Teknologi</p>
            </div>
            <div>
                <span class="status-badge {{ $invoice->status === 'Paid' ? 'status-paid' : 'status-unpaid' }}">
                    {{ $invoice->status === 'Paid' ? 'Lunas' : 'Menunggu' }}
                </span>
            </div>
        </div>

        <div class="details-grid">
            <div class="detail-block">
                <h3>Ditagihkan Kepada</h3>
                <p class="name">{{ $client->company_name }}</p>
                <p>{{ $client->owner_name }}</p>
                <p>{{ $client->email }}</p>
                <p>{{ $client->phone }}</p>
                <p>{{ $client->address }}</p>
            </div>

            <div class="detail-block">
                <h3>Detail Tagihan</h3>
                <p><strong>Nomor Invoice:</strong> #{{ $invoice->invoice_number }}</p>
                <p><strong>Tanggal Tagihan:</strong> {{ $invoice->created_at->format('d F Y') }}</p>
                <p><strong>Jatuh Tempo:</strong> {{ $invoice->due_at ? $invoice->due_at->format('d F Y') : $invoice->created_at->addDays(7)->format('d F Y') }}</p>
                <p><strong>Metode Pembayaran:</strong> Otomatis / DOKU Gateway</p>
            </div>
        </div>

        <div class="table-section">
            <table>
                <thead>
                    <tr>
                        <th>Deskripsi Layanan</th>
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-right">Durasi</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>Langganan Paket {{ $invoice->subscription && $invoice->subscription->package ? $invoice->subscription->package->name : 'NexaBot Premium' }}</strong>
                            <br><small style="color: #64748b;">Akses Chatbot, integrasi WhatsApp multi-device, dan respons Auto-Reply AI.</small>
                        </td>
                        <td class="text-right">Rp {{ number_format($invoice->total, 0, ',', '.') }}</td>
                        <td class="text-right">1 Bulan</td>
                        <td class="text-right">Rp {{ number_format($invoice->total, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="total-section">
            <div class="total-row">
                <span style="color: #64748b;">Subtotal</span>
                <strong>Rp {{ number_format($invoice->total, 0, ',', '.') }}</strong>
            </div>
            <div class="total-row">
                <span style="color: #64748b;">Pajak (0%)</span>
                <strong>Rp 0</strong>
            </div>
            <div class="total-row grand-total">
                <span>Total</span>
                <span>Rp {{ number_format($invoice->total, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <div class="print-btn-container">
        <button class="print-btn" onclick="window.print()">Print Invoice</button>
    </div>

</body>

</html>
