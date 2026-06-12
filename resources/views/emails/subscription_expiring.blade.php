@component('mail::message')
# {{ $daysLeft <= 0 ? 'Masa Aktif Paket Anda Telah Berakhir' : 'Masa Aktif Paket Anda Segera Berakhir' }}

Halo **{{ $user->name }}**,

@if($daysLeft <= 0)
Kami ingin menginformasikan bahwa masa aktif paket berlangganan **{{ $subscription->package->name }}** Anda di NexaBot AI **telah berakhir** pada tanggal **{{ $subscription->expired_at->format('d M Y') }}**.

Untuk dapat kembali menggunakan sistem asisten otomatisasi WhatsApp AI Anda secara penuh tanpa hambatan, silakan lakukan {{ $subscription->package->price == 0 ? 'aktivasi kembali' : 'pembayaran perpanjangan' }} paket Anda.
@else
Kami ingin menginformasikan bahwa masa aktif paket berlangganan **{{ $subscription->package->name }}** Anda di NexaBot AI akan berakhir dalam **{{ $daysLeft }} hari** pada tanggal **{{ $subscription->expired_at->format('d M Y') }}**.

Untuk memastikan sistem asisten otomatisasi WhatsApp AI Anda tetap berjalan secara penuh tanpa hambatan, silakan lakukan perpanjangan paket Anda sebelum masa aktif habis.
@endif

### 📋 Rincian Langganan
- **Nama Paket:** {{ $subscription->package->name }}
@if($daysLeft <= 0)
- **Status Paket:** **Telah Kedaluwarsa (Expired)**
@else
- **Sisa Masa Aktif:** {{ $daysLeft }} Hari
@endif
- **Tanggal Kedaluwarsa:** {{ $subscription->expired_at->format('d M Y') }}

<table class="action" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin: 30px auto; padding: 0; text-align: center; width: 100%;">
    <tr>
        <td align="center">
            <table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
                <tr>
                    <td align="center">
                        <table border="0" cellpadding="0" cellspacing="0" role="presentation">
                            <tr>
                                <td>
                                    <a href="{{ route('checkout', ['package' => $subscription->package->slug]) }}" class="button button-success" target="_blank" style="background-color: #16a34a; border-top: 12px solid #16a34a; border-right: 24px solid #16a34a; border-bottom: 12px solid #16a34a; border-left: 24px solid #16a34a; display: inline-block; color: #FFF; text-decoration: none; border-radius: 8px; font-weight: bold; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; box-shadow: 0 2px 3px rgba(0, 0, 0, 0.16);">
                                        {{ $subscription->package->price == 0 ? 'Aktifkan Kembali Paket' : 'Perpanjang Paket Sekarang' }}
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

*Catatan: Karena paket telah kedaluwarsa, akses ke fitur automasi WhatsApp, Data AI (Knowledge Base), Inbox, dan fitur SaaS lainnya ditangguhkan sementara sampai {{ $subscription->package->price == 0 ? 'paket diaktifkan kembali' : 'pembayaran perpanjangan berhasil diproses' }}.*

Jika Anda mengalami kendala atau membutuhkan panduan, tim support kami siap membantu Anda kapan saja.

Terima kasih telah mempercayakan automasi bisnis Anda kepada NexaBot AI.

Salam hangat,<br>
**Tim NexaBot AI**
@endcomponent
