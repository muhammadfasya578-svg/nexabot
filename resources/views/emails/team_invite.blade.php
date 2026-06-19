@component('mail::message')
# Undangan Bergabung Tim NexaBot AI

Halo!

Anda telah diundang oleh administrator untuk bergabung ke dalam Workspace **{{ $workspaceName }}** di platform NexaBot AI.

Silakan klik tombol di bawah ini untuk menerima undangan dan mengaktifkan akses akun tim Anda secara instan:

@component('mail::button', ['url' => $acceptUrl])
Terima Undangan
@endcomponent

*Catatan: Tautan undangan ini bersifat rahasia dan hanya dapat digunakan oleh pemilik email ini. Setelah menyetujui undangan, Anda dapat masuk langsung menggunakan akun Google Anda.*

---

<span style="font-size: 11px; color: #888888;">
Email ini dikirim secara otomatis sebagai bagian dari sistem kolaborasi kerja NexaBot AI. Jika Anda merasa tidak pernah mendaftar atau tidak mengenali pengirim ini, silakan abaikan email ini.
</span>

Terima kasih,<br>
Tim {{ config('app.name') }}
@endcomponent
