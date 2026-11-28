<x-mail::message>
# {{ $decision === 'approved' ? 'Pembayaran Disetujui' : 'Pembayaran Ditolak' }}

Halo **{{ $userName }}**,

@if($decision === 'approved')
Pembayaran manual Anda untuk **{{ $itemName }}** sebesar **Rp {{ number_format($amount, 0, ',', '.') }}** (Invoice `#{{ $invoiceNumber }}`) telah diverifikasi dan disetujui oleh tim admin.

Layanan Anda sekarang sudah **AKTIF** dan dapat langsung digunakan di dashboard NexaBot AI.
@else
Mohon maaf, pembayaran manual Anda untuk **{{ $itemName }}** sebesar **Rp {{ number_format($amount, 0, ',', '.') }}** (Invoice `#{{ $invoiceNumber }}`) **ditolak**.

**Alasan Penolakan:**
> {{ $reason }}

Silakan unggah ulang bukti transfer yang valid melalui halaman pembayaran atau riwayat billing Anda.
@endif

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
