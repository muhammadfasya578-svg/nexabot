<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Billing & Transaksi — NexaBot</title>
    @vite(['resources/css/app.css'])
</head>

<body class="bg-[#F8FAFC] text-[#0F172A]">
    <div class="min-h-screen">
        <header class="border-b border-gray-200 bg-white shadow-sm">
            <div class="container mx-auto px-4 py-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs uppercase tracking-[0.28em] text-[#16a34a]">Admin Billing</p>
                    <h1 class="mt-2 text-3xl font-semibold">Kelola Transaksi & Pembayaran</h1>
                    <p class="mt-2 text-sm text-gray-600">Verifikasi transfer manual, pantau status transaksi otomatis DOKU, dan atur billing pengguna.</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.blog.index') }}"
                        class="inline-flex items-center justify-center rounded-full border border-gray-300 bg-white px-5 py-2.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">Kelola Blog</a>
                    <a href="{{ route('dashboard') }}"
                        class="inline-flex items-center justify-center rounded-full bg-slate-800 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-700">Masuk Dashboard</a>
                </div>
            </div>
        </header>

        <main class="container mx-auto px-4 py-10">
            @if(session('success'))
                <div class="mb-6 rounded-3xl border border-[#d1fae5] bg-[#ecfdf5] p-4 text-sm text-[#166534] shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 rounded-3xl border border-[#fecaca] bg-[#fef2f2] p-4 text-sm text-[#991b1b] shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('info'))
                <div class="mb-6 rounded-3xl border border-[#bfdbfe] bg-[#eff6ff] p-4 text-sm text-[#1e40af] shadow-sm">
                    {{ session('info') }}
                </div>
            @endif

            {{-- Filters & Search --}}
            <div class="mb-6 rounded-2xl bg-white p-4 border border-gray-100 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <form action="{{ route('admin.billing.index') }}" method="GET" class="flex flex-wrap items-center gap-3 w-full">
                    <div class="flex-1 min-w-[240px]">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari invoice, referensi, nama atau email..."
                            class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-[#16a34a] focus:ring-1 focus:ring-[#16a34a]" />
                    </div>
                    <div>
                        <select name="status" class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-[#16a34a]">
                            <option value="">Semua Status</option>
                            <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
                            <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-xl bg-[#16a34a] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#15803d]">Filter & Cari</button>
                        @if($search || $status)
                            <a href="{{ route('admin.billing.index') }}" class="rounded-xl bg-gray-100 px-5 py-2.5 text-xs font-semibold text-gray-600 hover:bg-gray-200">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="overflow-hidden rounded-[32px] border border-gray-200 bg-white shadow-[0_18px_50px_rgba(15,23,42,0.05)]">
                <table class="w-full min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-[#f8fafc] text-left text-xs uppercase tracking-[0.18em] text-gray-500">
                        <tr>
                            <th class="px-6 py-4">Pengguna & Paket</th>
                            <th class="px-6 py-4">Invoice / Ref</th>
                            <th class="px-6 py-4">Nominal</th>
                            <th class="px-6 py-4">Metode</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Tanggal dibuat</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($transactions as $tx)
                            <tr class="hover:bg-[#f8fdf4] transition">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-[#0f172a]">{{ $tx->user->name ?? 'User Terhapus' }}</div>
                                    <div class="text-xs text-gray-500">{{ $tx->user->email ?? '-' }}</div>
                                    <div class="mt-1.5 inline-flex items-center rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-800 uppercase">
                                        {{ $tx->package->name ?? 'Paket Terhapus' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-mono text-xs font-bold text-slate-700">{{ $tx->invoice_number }}</div>
                                    @if ($tx->reference)
                                        <div class="mt-1 text-[10px] text-gray-400 font-mono">Ref: {{ $tx->reference }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-800">
                                    Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4">
                                    @if(str_starts_with($tx->payment_method, 'manual_'))
                                        <span class="rounded bg-amber-50 border border-amber-200 px-2.5 py-1 text-[10px] font-bold text-amber-700 uppercase">
                                            {{ str_replace('manual_', 'MANUAL ', $tx->payment_method) }}
                                        </span>
                                    @else
                                        <span class="rounded bg-blue-50 border border-blue-200 px-2.5 py-1 text-[10px] font-bold text-blue-700 uppercase">
                                            {{ str_replace('doku_', 'DOKU ', $tx->payment_method) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($tx->status === 'paid')
                                        <span class="rounded-full bg-green-100 border border-green-200 px-3 py-1 text-[11px] font-bold text-green-700">PAID</span>
                                    @elseif($tx->status === 'pending')
                                        <span class="rounded-full bg-yellow-100 border border-yellow-200 px-3 py-1 text-[11px] font-bold text-yellow-700">PENDING</span>
                                    @elseif($tx->status === 'failed')
                                        <span class="rounded-full bg-red-100 border border-red-200 px-3 py-1 text-[11px] font-bold text-red-700">FAILED</span>
                                    @elseif($tx->status === 'expired')
                                        <span class="rounded-full bg-gray-100 border border-gray-200 px-3 py-1 text-[11px] font-bold text-gray-700">EXPIRED</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 border border-slate-200 px-3 py-1 text-[11px] font-bold text-slate-700">{{ strtoupper($tx->status) }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-600">
                                    {{ $tx->created_at->format('d M Y H:i') }}
                                    @if($tx->paid_at)
                                        <div class="mt-1 text-[10px] text-green-600 font-medium">Lunas: {{ $tx->paid_at->format('d M Y H:i') }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if($tx->status === 'pending')
                                        <form action="{{ route('admin.billing.confirm', $tx) }}" method="POST" class="inline-block"
                                            onsubmit="return confirm('Konfirmasi pembayaran manual sebesar Rp {{ number_format($tx->amount, 0, ',', '.') }} untuk invoice {{ $tx->invoice_number }} sebagai LUNAS (PAID)? Tindakan ini akan mengaktifkan paket secara otomatis.');">
                                            @csrf
                                            <button type="submit"
                                                class="rounded-full bg-[#16a34a] hover:bg-[#15803d] px-4.5 py-2 text-xs font-bold text-white transition shadow-sm">
                                                Konfirmasi Lunas
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-gray-400 font-medium">Tidak ada aksi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-500">Tidak ada transaksi ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <div class="mt-6">
                {{ $transactions->links() }}
            </div>
        </main>
    </div>
</body>

</html>
