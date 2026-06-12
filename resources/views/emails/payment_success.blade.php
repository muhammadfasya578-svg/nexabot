@component('mail::message')
# {{ $transaction->package->price == 0 ? 'Aktivasi Paket Berhasil!' : 'Pembayaran Berhasil!' }}

Halo **{{ $transaction->user->name }}**,

{{ $transaction->package->price == 0 
    ? 'Terima kasih. Paket gratis Anda telah berhasil diaktifkan secara otomatis!' 
    : 'Terima kasih atas pembayaran Anda. Transaksi Anda telah berhasil diproses secara otomatis dan paket Anda telah diaktifkan!' }}

### 📋 {{ $transaction->package->price == 0 ? 'Rincian Paket' : 'Rincian Transaksi' }}
- **Nomor Invoice:** `{{ $transaction->invoice_number }}`
- **Paket Berlangganan:** **{{ $transaction->package->name }}**
@if($transaction->package->price > 0)
- **Nominal Pembayaran:** Rp {{ number_format($transaction->amount, 0, ',', '.') }}
- **Metode Pembayaran:** {{ strtoupper($transaction->payment_method) }}
@endif
- **Tanggal Aktivasi:** {{ $transaction->paid_at ? $transaction->paid_at->format('d M Y H:i') : now()->format('d M Y H:i') }}

<table class="action" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin: 30px auto; padding: 0; text-align: center; width: 100%;">
    <tr>
        <td align="center">
            <table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
                <tr>
                    <td align="center">
                        <table border="0" cellpadding="0" cellspacing="0" role="presentation">
                            <tr>
                                <td>
                                    <a href="{{ route('dashboard') }}" class="button button-success" target="_blank" style="background-color: #16a34a; border-top: 12px solid #16a34a; border-right: 24px solid #16a34a; border-bottom: 12px solid #16a34a; border-left: 24px solid #16a34a; display: inline-block; color: #FFF; text-decoration: none; border-radius: 8px; font-weight: bold; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; box-shadow: 0 2px 3px rgba(0, 0, 0, 0.16);">
                                        Masuk ke Dashboard
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

Jika Anda mengalami kendala saat mengakses layanan, silakan hubungi tim support kami.

Salam hangat,<br>
**Tim NexaBot AI**
@endcomponent
