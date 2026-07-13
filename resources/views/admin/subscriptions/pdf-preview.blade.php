<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Subscriptions - NexaBot</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; margin: 20px; }
        h1 { font-size: 20px; margin-bottom: 5px; }
        .subtitle { color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { bg-color: #f5f5f5; font-weight: bold; }
        .badge { display: inline-block; padding: 3px 6px; border-radius: 3px; font-size: 10px; font-weight: bold; }
        .badge-active { background-color: #e6f4ea; color: #137333; }
        .badge-trial { background-color: #e8f0fe; color: #1a73e8; }
        .badge-suspended { background-color: #fef7e0; color: #b06000; }
        .badge-expired { background-color: #fce8e6; color: #c5221f; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()" style="padding: 6px 12px; background: #10b981; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Cetak Laporan</button>
    </div>

    <h1>Laporan Daftar Subscriptions</h1>
    <div class="subtitle">NexaBot SaaS Client Subscriptions - Dicetak pada {{ date('d M Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Client Name</th>
                <th>Plan Name</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Auto Renew</th>
            </tr>
        </thead>
        <tbody>
            @foreach($subscriptions as $index => $sub)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td><strong>{{ $sub->client->company_name ?? '-' }}</strong><br><small>{{ $sub->client->owner_name ?? '-' }} ({{ $sub->client->email ?? '-' }})</small></td>
                <td>{{ $sub->plan->name ?? '-' }}</td>
                <td>{{ $sub->start_date ? $sub->start_date->format('d M Y') : '-' }}</td>
                <td>{{ $sub->end_date ? $sub->end_date->format('d M Y') : '-' }}</td>
                <td>
                    <span class="badge 
                        @if($sub->status === 'Active') badge-active
                        @elseif($sub->status === 'Trial') badge-trial
                        @elseif($sub->status === 'Suspended') badge-suspended
                        @else badge-expired
                        @endif">
                        {{ $sub->status }}
                    </span>
                </td>
                <td>{{ $sub->auto_renew ? 'Yes' : 'No' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            // Auto open print dialog
            setTimeout(() => {
                window.print();
            }, 500);
        });
    </script>
</body>
</html>
