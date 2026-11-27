# Dokumentasi Aplikasi Nexabot

**Nexabot** adalah platform SaaS berbasis **Laravel 13** untuk otomasi layanan pelanggan, pemasaran, dan manajemen prospek (CRM) melalui **WhatsApp** yang terintegrasi dengan **Kecerdasan Buatan (AI)**, **Real-time Inbox**, **Visual Workflow Automation**, **Broadcast**, dan **Multi-Workspace Team Management**.

---

## 1. Arsitektur & Teknologi

### Tech Stack
- **Backend**: PHP `^8.3`, Laravel Framework `^13.8`
- **Real-time WebSocket**: Laravel Reverb `^1.0`, Laravel Echo `^2.4.0`, Pusher JS `^8.5.0`
- **Autentikasi & Otorisasi**: Laravel Auth (Email Verification, Reset Password), Laravel Socialite `^5.27` (Google OAuth), Spatie Laravel Permission `^8.3`
- **Frontend**: Blade Templates, Tailwind CSS `^4.0.0`, Vite `^8.0.0`
- **SEO**: Spatie Laravel Sitemap `^8.1`
- **WhatsApp Engine**: Layanan terpisah `wa-engine` (port `3000`) berbasis HTTP API & webhook (`EvolutionApiService`)

### Layanan Infrastruktur (Docker Compose)
Berdasarkan `docker-compose.yml`, aplikasi dijalankan oleh beberapa container utama:
1. **`nexabot-app`**: Server utama aplikasi Laravel (`php artisan serve`, port `8000`).
2. **`nexabot-wa-engine`**: Mesin koneksi WhatsApp (port `3000`) yang menyimpan sesi di volume `sessions/` dan mengirim event pesan masuk ke `/api/whatsapp/webhook`.
3. **`nexabot-queue-worker`**: 4 worker antrean paralel (`php artisan queue:work --queue=high,default,broadcast`) untuk memproses balasan AI, pengiriman broadcast, eksekusi workflow, dan parsing dokumen.
4. **`nexabot-scheduler`**: Menjalankan `php artisan schedule:work` setiap menit untuk:
   - `nexabot:process-follow-ups` (eksekusi kampanye follow-up)
   - `nexabot:process-lead-reminders` (pengingat follow-up lead CRM)
5. **`nexabot-reverb`**: Server WebSocket (`php artisan reverb:start`, port `8080`) untuk pembaruan pesan dan notifikasi secara real-time.
6. **`nexabot-vite`** *(profil `dev`)*: Server pengembangan aset frontend (port `5173`).

---

## 2. Modul & Fitur Utama (Customer Dashboard)

Seluruh fitur pelanggan diakses melalui prefix `/dashboard` dengan proteksi middleware `auth`, `verified`, `check.onboarding`, dan `workspace.context`, serta pembatasan paket melalui `active.subscription`, `permission`, dan `check.feature`.

### A. Onboarding (FTUE) & Multi-Workspace
- **First-Time User Experience (`/dashboard/onboarding`)**: Panduan interaktif awal bagi pengguna baru untuk menghubungkan perangkat WhatsApp (via QR Code atau Pairing Code), menyelesaikan langkah konfigurasi, tur dashboard, hingga checklist aktivasi.
- **Multi-Workspace (`/workspace/select`, `/workspace/switch`)**: Pengguna dapat tergabung di beberapa workspace bisnis dan berpindah konteks workspace langsung dari sidebar.

### B. Manajemen Perangkat WhatsApp (`/dashboard/devices`)
- Menghubungkan satu atau lebih nomor WhatsApp (sesuai kuota paket) ke `wa-engine`.
- Mendukung metode **Scan QR Code** dan **Pairing Code**.
- Pemantauan status koneksi secara AJAX, *reconnect*, *disconnect*, serta penghapusan perangkat.

### C. Inbox & Live Chat (`/dashboard/inbox`)
- **Percakapan Real-time**: Menampilkan daftar percakapan dan isi pesan dengan dukungan Laravel Reverb (`MessageSent`) dan mekanisme polling.
- **Manajemen Percakapan**: Pin, mute, archive/unarchive, tandai sudah dibaca (*mark as read*), dan hapus percakapan.
- **Kontrol AI per Chat**:
  - **Pause / Resume AI (`toggle-ai-pause`)**: Menghentikan sementara auto-reply AI agar admin/CS manusia dapat mengambil alih percakapan (*human takeover*).
  - **Reset Memori AI (`reset-ai`)**: Mengatur ulang konteks percakapan AI untuk kontak tertentu.
- **AI Reply Suggestions (`suggest-replies`)**: Menghasilkan saran balasan otomatis berbasis AI yang dapat langsung dipilih oleh agen CS.
- **Canned Replies (`/dashboard/inbox-canned-replies`)**: Manajemen template balasan cepat untuk mempercepat respons agen.

### D. Pengaturan AI & Auto Reply (`/dashboard/ai-settings`)
- **Konfigurasi Persona & Perilaku Bot**: Mengatur `bot_name`, `language`, `system_prompt`, `temperature`, `max_tokens`, `response_length`, `fallback_message`, `auto_reply_delay`, `context_limit`, `knowledge_source`, dan `priority_mode`.
- **Pilihan Engine & BYOK (Bring Your Own Key)**:
  - **Cloud BYOK**: Mendukung **Google AI Studio (Gemini)** dan **OpenRouter** melalui `BYOKProviderManager` & `GeminiProvider`.
  - **Dedicated / Local AI Engine**: Mendukung `nexabot_ai_server`, `ai_nexa`, dan `ai_9router` (kompatibel OpenAI/Ollama).
- **Platform AI Fallback & Circuit Breaker**: Ketika provider utama mengalami kendala atau rate-limit, sistem dapat beralih ke fallback Gemini dengan rotasi multi-API key (`AI_FALLBACK_API_KEYS`) dan mekanisme *circuit breaker* otomatis. Paket **Pro** ke atas juga mendukung *Custom Fallback AI*.
- **AI Templates (`AITemplate`)**: Koleksi template prompt siap pakai sesuai jenis bisnis.
- **Test Chat (`/dashboard/ai-settings/test-chat`)**: Simulasi percakapan bot langsung di halaman pengaturan sebelum digunakan ke pelanggan.
- **Pemrosesan Media Masuk**: Dukungan *Image-to-Text / Vision* (`ImageToTextService`, `IncomingMessagePreprocessor`) agar AI dapat membaca dan memahami gambar yang dikirim pelanggan.

### E. Data AI & Knowledge Base (`/dashboard/knowledge-base`)
- **Data AI (Catatan Informasi Bisnis)**: Pengelolaan entri pengetahuan bisnis terstruktur dan berkategori (`DataAIController`) sebagai sumber referensi utama jawaban AI.
- **Dokumen & FAQ (Legacy Knowledge Base)**:
  - Upload dokumen (`DocumentController`, `ProcessDocumentJob`, `DocumentParser`) yang dipecah menjadi *chunks* (`ChunkingEngine`, `KnowledgeChunk`) untuk pencarian konteks.
  - Manajemen tanya-jawab terstruktur (`FAQController`).
  - *Website Crawler* (`WebsiteCrawlerService`) dan *Knowledge Search / Test* (`KnowledgeSearchEngine`) untuk menguji akurasi pencarian pengetahuan.

### F. WhatsApp Broadcast (`/dashboard/broadcast`)
- **Manajemen Kampanye**: Membuat, mengedit, menjadwalkan (`scheduled_at`), menduplikasi, membatalkan, dan mengekspor laporan kampanye pesan massal.
- **Kustomisasi Pengiriman**: Seleksi/filter kontak penerima, variabel dinamis pesan, lampiran media (`upload-media`), serta pengaturan jeda antar pesan (`message_delay`) dan `BroadcastSetting`.
- **AI Copywriting (`ai-generate`)**: Membantu membuat draf pesan broadcast menggunakan AI.
- **Resend Failed**: Mengirim ulang pesan khusus kepada penerima yang sebelumnya gagal terkirim.

### G. AI Follow-Up Campaigns (`/dashboard/follow-up`)
- Otomasi pengiriman pesan tindak lanjut (*follow-up*) bertahap ke pelanggan (`FollowUpCampaign`, `FollowUpTemplate`, `FollowUpCustomer`).
- Dieksekusi secara berkala oleh scheduler setiap menit melalui `FollowUpEngine`.
- Mendukung pratinjau pesan, aktivasi/nonaktif kampanye, penghentian follow-up untuk pelanggan tertentu, serta **Adaptive AI Follow-Up** pada paket Business & Enterprise.

### H. Automation / Visual Workflow Builder (`/dashboard/automation`)
Sistem pembuat alur kerja otomatis berbasis node dan koneksi (`WorkflowRunner`, `ExecuteWorkflowJob`):
- **Trigger**: `message_received` (pesan masuk), `manual_trigger`, `contact_created`.
- **Condition**: `contains_text`, `equals`, `has_tag`.
- **Action & Flow**:
  - `send_message` (kirim pesan teks/media)
  - `generate_ai_reply` (balasan AI dalam alur)
  - `delay` & `wait_reply` (jeda waktu & menunggu balasan pengguna)
  - `add_tag` & `remove_tag` (manajemen label kontak)
  - `webhook` (integrasi HTTP ke sistem eksternal)
  - `sheets` / `sheets_write` (pencatatan ke *Mock Google Sheets* bawaan lengkap dengan CRUD & ekspor CSV/data)
  - `notify_admin` (notifikasi ke admin)
- Dilengkapi **Execution Logs** (`/automation/{automation}/logs`) untuk melacak riwayat dan detail eksekusi tiap node.

### I. CRM Leads & AI Lead Assistant (`/dashboard/leads`)
- **Pipeline Lead Kustom**: Pengelolaan status prospek (`LeadStatus`) dengan fitur *reorder*, template pipeline, estimasi nilai transaksi (*deal value*), catatan, tag, aktivitas (`ContactActivity`), pengingat (`ContactReminder`), dan ekspor data.
- **AI Lead Assistant (`AILeadAssistantService`, `AnalyzeLeadMessageJob`)**: Menganalisis percakapan masuk untuk memberi rekomendasi pembaruan status atau tindak lanjut lead, yang dapat disetujui (*approve*) atau diabaikan (*dismiss*) oleh tim.

### J. Manajemen Kontak (`/dashboard/contacts`)
- CRUD kontak lengkap (`ContactController`, `ContactService`).
- Fitur blokir/buka blokir kontak, reset memori AI per kontak, manajemen tag, serta catatan kontak (termasuk pin catatan penting).

### K. Analytics & Live Monitor (`/dashboard/analytics`, `/dashboard/live-monitor`)
- **Analytics**: Statistik performa pesan, penggunaan AI, dan konversi.
- **Live Monitor**: Pemantauan antrean percakapan & prospek secara langsung untuk tim CS:
  - **Claim / Release**: Agen dapat mengambil alih atau melepaskan penanganan kontak.
  - **Transfer Antar Agen**: Mengajukan transfer kontak ke anggota tim lain lengkap dengan alur persetujuan (*Approve / Reject Transfer*).
  - Pembaruan status/label cepat, log aktivitas, dan ekspor data.

### L. Manajemen Tim & Audit Logs (`/dashboard/settings/team`, `/dashboard/settings/audit-logs`)
- Mengundang anggota tim ke workspace melalui email (`/workspace/invite/accept/{id}`), mengatur role, mengirim ulang undangan, menghapus anggota, serta mengubah pengaturan workspace.
- **Audit Logs**: Mencatat aktivitas penting pengguna di dalam workspace.

---

## 3. Sistem Paket, Entitlement & Pembayaran

### A. Paket Platform (`Package` & `PackageEntitlement`)
Dikelola secara terpusat melalui `EntitlementService` dan `PackageSeeder`:

| Fitur / Batasan | Basic (Gratis) | Pro (Rp 149.000/bln) | Business (Rp 349.000/bln) | Enterprise |
| :--- | :---: | :---: | :---: | :---: |
| **WhatsApp Device** | 1 | 2 | 5 | Unlimited |
| **Team Member** | 1 | 3 | 10 | Unlimited |
| **CRM Leads** | 50 | 500 | Unlimited | Unlimited |
| **Data AI & Dokumen KB** | 5 entri / 20 dok (500 KB) | 200 entri / 200 dok (200 MB) | Unlimited | Unlimited |
| **WhatsApp Broadcast** | Tidak tersedia | Aktif (1.000 penerima) | Unlimited | Unlimited |
| **Workflow Automation** | Tidak tersedia | Aktif (5 action nodes) | Unlimited | Unlimited |
| **Analytics & Live Monitor** | Tidak tersedia | Aktif | Aktif | Aktif |
| **AI Lead Assistant** | Tidak tersedia | Aktif | Aktif | Aktif |
| **Follow-Up Campaigns** | 1 campaign (1 step) | 10 campaign (3 step) | Unlimited + Adaptive AI | Unlimited + Adaptive AI |
| **AI Request / Hari** | 50 | 1.000 | Unlimited | Unlimited |
| **Custom Fallback AI** | Tidak | Ya | Ya | Ya |
| **Dedicated Support** | Tidak | Tidak | Tidak | Ya |

### B. AI Add-On Subscription (`/dashboard/ai-subscription`, `/ai/checkout/{aiPlan}`)
Selain paket platform, tersedia sistem langganan add-on AI terpisah (`AiPlan`, `AiSubscription`, `AiUsage`, `AiTransaction`) yang mencakup fitur seperti kuota request/kredit AI, *Vision AI / OCR / Document & Invoice Reader*, *AI Lead Scoring*, *Sentiment Analysis*, dan *Dedicated AI Resource*.

### C. Payment Gateway & Checkout (`/checkout`, `/ai/checkout`)
- Mendukung pembayaran otomatis melalui **Tripay**, **Midtrans**, dan **DOKU** beserta endpoint webhook callback:
  - `/api/tripay/callback`
  - `/api/midtrans/callback`
  - `/api/doku/callback`
- Mendukung unggah bukti transfer manual pada halaman status pembayaran tertunda (`/payment/pending`).

---

## 4. Portal Tambahan

### A. Landing Page & Halaman Publik (`/`)
- Halaman utama produk dengan statistik pengguna dan testimoni terverifikasi (`/testimonials`).
- Halaman program **Founding Partner** (`/founding-partner`).
- Halaman detail harga (`/pricing/{package}`), demo (`/demo`), dan blog (`/blog`).
- Halaman solusi spesifik: `/whatsapp-chatbot`, `/whatsapp-automation`, `/auto-reply-whatsapp`, `/ppdb-online`, dan `/team-management`.

### B. Super Admin Panel (`/admin`)
Panel administrasi internal (`routes/admin.php`) dengan kontrol akses berbasis permission (`spatie/laravel-permission`):
- **Dashboard Overview & Analytics**
- **Manajemen Klien**: CRUD klien, suspend/activate, import/export data klien.
- **Billing & Transaksi**: Konfirmasi pembayaran paket platform maupun AI add-on.
- **Manajemen Paket & Langganan**: CRUD `SubscriptionPlan`, `Subscription`, `Invoice`, `Payment`, dan `AiPackage`.
- **Founding Partner & Testimonials**: Review pengajuan partner, penjadwalan meeting, catatan internal, serta moderasi (*approve/reject*) testimoni.
- **CMS & Blog**: Manajemen artikel blog (`BlogPostController`).
- **Role & Permission Management**: Pengaturan role dan hak akses sistem.

### C. Client Portal (`/client`)
Portal ringkas khusus klien (`routes/client.php`, middleware `client.portal`) untuk melihat ringkasan akun, mengelola langganan (*toggle auto-renew*), mengunduh invoice di halaman billing, memperbarui profil, melihat notifikasi, dan mengakses dukungan.
