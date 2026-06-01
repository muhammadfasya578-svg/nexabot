@component('mail::message')
# Pembayaran Berhasil!

Halo **{{ $transaction->user->name }}**,

Terima kasih atas pembayaran Anda. Transaksi Anda telah berhasil diproses secara otomatis dan paket Anda telah diaktifkan!

### 📋 Rincian Transaksi
- **Nomor Invoice:** `{{ $transaction->invoice_number }}`
- **Paket Berlangganan:** **{{ $transaction->package->name }}**
- **Nominal Pembayaran:** Rp {{ number_format($transaction->amount, 0, ',', '.') }}
- **Metode Pembayaran:** {{ strtoupper($transaction->payment_method) }}
- **Tanggal Pembayaran:** {{ $transaction->paid_at ? $transaction->paid_at->format('d M Y H:i') : now()->format('d M Y H:i') }}

@component('mail::button', ['url' => route('dashboard')])
Masuk ke Dashboard
@endcomponent

Jika Anda mengalami kendala saat mengakses layanan, silakan hubungi tim support kami.

Salam hangat,<br>
**Tim NexaBot AI**
@endcomponent
