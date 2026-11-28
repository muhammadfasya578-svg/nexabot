@extends('layouts.admin')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('content')
<div class="container-fluid py-4">
    {{-- Top Action bar --}}
    <div class="mb-4 d-flex justify-content-between align-items-center no-print">
        <div>
            <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg d-inline-flex align-items-center gap-1.5 font-bold mb-3">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Daftar Invoice
            </a>
            <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Invoice: {{ $invoice->invoice_number }}</h1>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-slate dark:btn-slate-700 font-bold rounded-xl px-3 py-2">
                <i data-lucide="printer" class="w-4 h-4 me-1.5 d-inline-block"></i> Cetak / PDF
            </button>
            @can('invoice.edit')
            <a href="{{ route('admin.invoices.edit', $invoice) }}" class="btn btn-outline-slate dark:btn-outline-slate-700 font-bold rounded-xl px-3 py-2">
                <i data-lucide="edit" class="w-4 h-4 me-1.5 d-inline-block"></i> Edit
            </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-emerald alert-dismissible fade show mb-4 no-print" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        {{-- Invoice Sheet --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl overflow-hidden p-4 p-md-5 position-relative">
                {{-- Status Watermark Badge --}}
                <div class="position-absolute top-0 end-0 mt-5 me-5 no-print">
                    <span class="badge rounded-pill px-4 py-2 font-black text-sm uppercase
                        @if($invoice->status === 'Paid') bg-emerald-500/10 text-emerald-500
                        @elseif($invoice->status === 'Unpaid') bg-amber-500/10 text-amber-500
                        @else bg-rose-500/10 text-rose-500
                        @endif">
                        {{ $invoice->status }}
                    </span>
                </div>

                {{-- Header --}}
                <div class="row g-4 mb-5 border-bottom dark:border-slate-700 pb-4">
                    <div class="col-sm-6">
                        <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-10 object-contain mb-3" alt="NexaBot AI Logo">
                        <h4 class="font-extrabold text-slate-800 dark:text-slate-100 mb-1">NexaBot SaaS Platform</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">
                            Graha Nexa Suite 402<br>
                            Jakarta Selatan, DKI Jakarta 12190<br>
                            billing@nexabot.click
                        </p>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <h2 class="h4 font-black text-slate-800 dark:text-slate-100 mb-1">TAGIHAN (INVOICE)</h2>
                        <div class="text-slate-500 mb-3">{{ $invoice->invoice_number }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            <div>Tanggal Invoice: <strong>{{ $invoice->created_at->format('d M Y') }}</strong></div>
                            <div>Jatuh Tempo: <strong class="text-rose-500">{{ $invoice->due_date ? $invoice->due_date->format('d M Y') : '-' }}</strong></div>
                            @if($invoice->paid_at)
                                <div>Tanggal Lunas: <strong class="text-emerald-500">{{ $invoice->paid_at->format('d M Y H:i') }}</strong></div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Client Info --}}
                <div class="row g-4 mb-5">
                    <div class="col-sm-6">
                        <span class="text-xs text-slate-400 dark:text-slate-500 font-bold uppercase tracking-widest block mb-2">Ditagihkan Kepada:</span>
                        <h5 class="font-extrabold text-slate-800 dark:text-slate-100 mb-1">{{ $invoice->client->company_name ?? 'Deleted Client' }}</h5>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">
                            Owner: {{ $invoice->client->owner_name ?? '-' }}<br>
                            Email: {{ $invoice->client->email ?? '-' }}<br>
                            Phone: {{ $invoice->client->phone ?? '-' }}
                        </p>
                    </div>
                </div>

                {{-- Itemized Table --}}
                <div class="table-responsive mb-4">
                    <table class="table table-borderless align-middle mb-0 dark:text-slate-200">
                        <thead class="bg-slate-50 dark:bg-slate-900/50 text-slate-500 font-bold border-bottom">
                            <tr>
                                <th class="ps-3 py-2">Item Deskripsi</th>
                                <th class="py-2 text-end">Siklus</th>
                                <th class="py-2 text-end pe-3">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            <tr>
                                <td class="ps-3 py-3">
                                    <span class="font-extrabold text-slate-800 dark:text-slate-100">Langganan Paket {{ $invoice->subscription->plan->name ?? 'Custom Package' }}</span>
                                    <div class="text-xs text-slate-400 mt-1">Kuota AI: {{ number_format($invoice->subscription->plan->max_ai_request ?? 0) }} token, Device limit: {{ $invoice->subscription->plan->max_whatsapp_device ?? 0 }} JID.</div>
                                </td>
                                <td class="text-end py-3 uppercase font-semibold text-xs text-slate-600 dark:text-slate-300">
                                    {{ $invoice->subscription->plan->billing_cycle ?? 'monthly' }}
                                </td>
                                <td class="text-end py-3 pe-3 font-bold text-slate-800 dark:text-slate-100">
                                    Rp{{ number_format($invoice->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Totals Summary --}}
                <div class="row g-4 justify-content-end">
                    <div class="col-md-5">
                        <table class="table table-borderless table-sm mb-0 text-sm align-middle dark:text-slate-200">
                            <tbody>
                                <tr>
                                    <td class="text-slate-500 py-1.5">Subtotal</td>
                                    <td class="text-end font-semibold py-1.5 text-slate-800 dark:text-slate-100">Rp{{ number_format($invoice->subtotal, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-slate-500 py-1.5">Diskon</td>
                                    <td class="text-end font-semibold text-rose-500 py-1.5">-Rp{{ number_format($invoice->discount, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-slate-500 py-1.5">Pajak (PPN 11%)</td>
                                    <td class="text-end font-semibold py-1.5 text-slate-800 dark:text-slate-100">Rp{{ number_format($invoice->tax, 0, ',', '.') }}</td>
                                </tr>
                                <tr class="border-top dark:border-slate-700">
                                    <td class="font-extrabold py-2 text-slate-800 dark:text-slate-100">Total Tagihan</td>
                                    <td class="text-end font-black text-emerald-500 py-2 fs-5">Rp{{ number_format($invoice->total, 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Footer note --}}
                <div class="text-center text-xs text-muted dark:text-slate-500 mt-5 pt-4 border-top dark:border-slate-700">
                    Terima kasih atas kerja sama dan kepercayaan Anda menggunakan NexaBot AI.
                </div>
            </div>
        </div>

        {{-- Manual Payment Reconcile Portal --}}
        <div class="col-lg-4 no-print">
            {{-- Reconcile payment --}}
            @if($invoice->status !== 'Paid')
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl mb-4">
                <div class="card-header bg-slate-50 dark:bg-slate-900/50 border-bottom dark:border-slate-700 py-3 px-4">
                    <h5 class="card-title font-extrabold text-slate-800 dark:text-slate-100 mb-0 d-flex align-items-center gap-2">
                        <i data-lucide="check-square" class="w-5 h-5 text-emerald-500"></i>
                        Penyelesaian Manual
                    </h5>
                </div>
                <div class="card-body p-4">
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Gunakan form ini untuk mencatat pembayaran manual via transfer bank, cash, atau verifikasi gateway offline.</p>
                    
                    <form action="{{ route('admin.invoices.pay', $invoice) }}" method="POST">
                        @csrf
                        <div class="space-y-4">
                            <div>
                                <label for="payment_method" class="form-label font-bold text-slate-700 dark:text-slate-300 text-xs">Metode Pembayaran <span class="text-rose-500">*</span></label>
                                <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" id="payment_method" name="payment_method" required>
                                    <option value="Bank Transfer">Bank Transfer (Manual)</option>
                                    <option value="Cash">Tunai / Cash</option>
                                    <option value="Credit Card">Credit Card</option>
                                    <option value="E-Wallet">Gopay/OVO/E-Wallet</option>
                                </select>
                            </div>

                            <div>
                                <label for="payment_gateway" class="form-label font-bold text-slate-700 dark:text-slate-300 text-xs">Payment Gateway (Opsional)</label>
                                <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" id="payment_gateway" name="payment_gateway" placeholder="Contoh: BCA Manual, SeaBank Manual">
                            </div>

                            <div>
                                <label for="transaction_id" class="form-label font-bold text-slate-700 dark:text-slate-300 text-xs">ID Transaksi / Ref (Opsional)</label>
                                <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" id="transaction_id" name="transaction_id" placeholder="Masukkan ID transaksi unik">
                            </div>

                            <button type="submit" class="btn btn-emerald w-100 py-2.5 rounded-xl font-bold mt-2 d-flex align-items-center justify-content-center gap-2">
                                <i data-lucide="check" class="w-4 h-4"></i> Catat Pembayaran Lunas
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            {{-- Payment logs list --}}
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl">
                <div class="card-header bg-slate-50 dark:bg-slate-900/50 border-bottom dark:border-slate-700 py-3 px-4">
                    <h5 class="card-title font-extrabold text-slate-800 dark:text-slate-100 mb-0">Riwayat Pembayaran</h5>
                </div>
                <div class="card-body p-4">
                    <div class="space-y-4">
                        @forelse($invoice->payments as $p)
                        <div class="p-3 bg-slate-50 dark:bg-slate-900 rounded-xl d-flex justify-content-between align-items-center">
                            <div>
                                <div class="font-bold text-xs text-slate-800 dark:text-slate-200">{{ $p->payment_method }}</div>
                                <div class="text-[10px] text-muted dark:text-slate-500 font-mono">{{ $p->transaction_id ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400 mt-1">{{ $p->paid_at ? $p->paid_at->format('d M Y H:i') : '-' }}</div>
                            </div>
                            <div class="text-end">
                                <span class="font-extrabold text-xs text-slate-800 dark:text-slate-200 block">Rp{{ number_format($p->amount, 0, ',', '.') }}</span>
                                <span class="badge {{ $p->status === 'Success' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500' }} rounded-pill px-2 py-0.5 font-bold" style="font-size: 9px;">{{ $p->status }}</span>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-4 text-slate-400 text-sm">Belum ada pembayaran terverifikasi.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
