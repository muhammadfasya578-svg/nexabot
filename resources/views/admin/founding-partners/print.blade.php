<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kemitraan Strategic Founding Partner - NexaBot AI</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333333;
            line-height: 1.4;
            font-size: 11px;
            margin: 20px;
            background-color: #ffffff;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #16a34a;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .logo-title {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
        }

        .logo-title span {
            color: #16a34a;
        }

        .doc-title {
            font-size: 14px;
            font-weight: bold;
            color: #475569;
            text-align: right;
        }

        .meta-text {
            font-size: 10px;
            color: #64748b;
        }

        .stats-box {
            display: inline-block;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 15px;
            margin-bottom: 20px;
            font-size: 10px;
        }

        .stats-box strong {
            color: #16a34a;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
        }

        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #1e293b;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-waiting { background-color: #fef3c7; color: #d97706; }
        .badge-review { background-color: #e0f2fe; color: #0284c7; }
        .badge-meeting { background-color: #e0e7ff; color: #4f46e5; }
        .badge-approved { background-color: #dcfce7; color: #16a34a; }
        .badge-rejected { background-color: #fee2e2; color: #dc2626; }

        @media print {
            body {
                margin: 0;
            }
            .no-print {
                display: none;
            }
            @page {
                size: A4 landscape;
                margin: 1.5cm;
            }
        }
    </style>
</head>
<body>
    <!-- Print Button trigger (hidden during print) -->
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="background-color: #16a34a; color: white; border: none; padding: 8px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 12px;">Cetak Dokumen / Simpan PDF</button>
    </div>

    <!-- Letter Head Header -->
    <table class="header-table">
        <tr>
            <td>
                <div class="logo-title">NexaBot <span>AI</span></div>
                <div class="meta-text">Next-Gen Local AI Infrastructure & Chat Automation</div>
                <div class="meta-text">Website: nexabot.ti-project.site | Hub: nexabot.click@gmail.com</div>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <div class="doc-title">LAPORAN KEMITRAAN FOUNDING PARTNER</div>
                <div class="meta-text">Tanggal Cetak: {{ now()->translatedFormat('d F Y H:i') }} WIB</div>
            </td>
        </tr>
    </table>

    <!-- Stats summary -->
    <div class="stats-box">
        Ringkasan Data: Total Pengajuan: <strong>{{ $records->count() }}</strong> | 
        Waiting: <strong>{{ $records->where('status', 'Waiting')->count() }}</strong> | 
        Review: <strong>{{ $records->where('status', 'Review')->count() }}</strong> | 
        Meeting: <strong>{{ $records->where('status', 'Meeting')->count() }}</strong> | 
        Approved: <strong>{{ $records->where('status', 'Approved')->count() }}</strong> | 
        Rejected: <strong>{{ $records->where('status', 'Rejected')->count() }}</strong>
    </div>

    <!-- Data Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">ID</th>
                <th style="width: 20%;">Perusahaan / PIC</th>
                <th style="width: 18%;">Kontak Detail</th>
                <th style="width: 10%;">CS & Leads</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 17%;">Detail Meeting</th>
                <th style="width: 20%;">Catatan Rangkuman Kendala</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $row)
                <tr>
                    <td style="text-align: center; font-weight: bold;">{{ $row->id }}</td>
                    <td>
                        <strong>{{ $row->company_name }}</strong><br>
                        PIC: {{ $row->pic_name }} ({{ $row->pic_position ?? 'PIC' }})
                    </td>
                    <td>
                        Email: {{ $row->email }}<br>
                        WA: {{ $row->whatsapp }}<br>
                        Web: {{ $row->website ?? '-' }}
                    </td>
                    <td style="text-align: center;">
                        {{ $row->cs_count }} CS<br>
                        {{ $row->leads_per_day }} Leads/Hari
                    </td>
                    <td style="text-align: center;">
                        <span class="status-badge badge-{{ strtolower($row->status) }}">{{ $row->status }}</span>
                    </td>
                    <td>
                        @if($row->meeting_date)
                            Tanggal: {{ \Carbon\Carbon::parse($row->meeting_date)->format('d M Y') }}<br>
                            Jam: {{ substr($row->meeting_time, 0, 5) }} WIB<br>
                            Tempat: {{ Str::limit($row->meeting_location, 30) }}
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        <strong>Kendala AI:</strong> {{ Str::limit($row->current_ai_obstacles, 60) ?? '-' }}<br>
                        <strong>Tujuan:</strong> {{ Str::limit($row->joining_reason, 60) ?? '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #94a3b8; padding: 20px;">Tidak ada data kemitraan yang ditemukan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 50px; font-size: 9px; color: #94a3b8; text-align: center;">
        Dokumen ini dibuat otomatis oleh Sistem Administrasi NexaBot AI CRM. Dokumen ini sah dan dapat dipertanggungjawabkan.
    </div>

    <script>
        // Auto trigger window print on load if query matches
        window.addEventListener('load', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('print') === 'true') {
                window.print();
            }
        });
    </script>
</body>
</html>
