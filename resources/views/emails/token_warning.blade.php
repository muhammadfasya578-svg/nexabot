@component('mail::message')
# Peringatan Penggunaan Token Berlebihan

Halo **{{ $user->name }}**,

Sistem kami mendeteksi adanya lonjakan penggunaan token yang sangat signifikan (over-consumption) dalam aktivitas **analisis gambar** di akun Anda selama 3 hari terakhir. Aktivitas ini telah menyebabkan pengurasan kuota token Anda secara drastis.

Untuk memastikan kelancaran layanan dan menghindari penangguhan fitur otomatisasi AI Anda, harap tinjau kembali workflow atau intensitas pengiriman media gambar ke asisten otomatisasi Anda.

### 📋 Rincian Penggunaan
- **Pengguna:** {{ $user->name }}
- **Kategori Aktivitas:** Analisis Gambar (Vision AI)
- **Rentang Waktu:** 3 Hari Terakhir
- **Status:** Token Terkuras

Jika Anda membutuhkan peningkatan batas kuota token (add-on kuota) atau ingin berkonsultasi mengenai optimalisasi pemakaian token, silakan hubungi tim support kami.

@component('mail::button', ['url' => route('dashboard'), 'color' => 'success'])
Buka Dashboard NexaBot
@endcomponent

Terima kasih atas perhatian dan kerja sama Anda.

Salam hangat,<br>
**Tim NexaBot AI**
@endcomponent
