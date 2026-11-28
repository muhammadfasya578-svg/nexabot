# Dokumentasi Dashboard Admin NexaBot (`/admin`)

Dokumen ini menjelaskan arsitektur autentikasi, hak akses (RBAC), menu, fitur aktif, serta alur kerja operasional pada Panel Admin NexaBot.

---

## 1. Autentikasi & Pemisahan Sesi Admin

Panel Admin menggunakan guard dan sesi yang terpisah dari dashboard pengguna (`web`):

- **URL Login / Logout**:
  - `GET /admin/login` (`admin.login`) — form login khusus admin (tanpa tombol Google OAuth dan tanpa link pendaftaran).
  - `POST /admin/login` (`admin.login.submit`) — memvalidasi kredensial melalui `AdminAuthController::login`.
  - `POST /admin/logout` (`admin.logout`) — keluar dari sesi admin dan mengarahkan kembali ke `/admin/login`.
- **Guard & Cookie Terpisah** (`config/auth.php`, `AdminSessionMiddleware`):
  - Guard: `admin` (driver `session`, provider `users`).
  - Cookie sesi: `nexabot-admin-session` dengan path `/admin`, terpisah dari cookie sesi pengguna biasa.
- **Proteksi Akses** (`EnsureAdminAuth`, `AuthController`):
  - Hanya akun dengan role pada `User::ADMIN_ROLES` (`Super Admin`, `Admin`, `Developer`, `Support`, `Finance`, `Marketing`) dan `status !== 'suspended'` yang dapat masuk melalui `/admin/login`.
  - Akun admin ditolak jika mencoba login lewat `/login` pengguna atau Google OAuth.
  - Pengguna biasa (`Client` / tanpa role admin) yang mengakses `/admin/*` diarahkan ke `/admin/login`.
  - Middleware tenant (`WorkspaceContextMiddleware`, `ActiveSubscription`) tidak diterapkan pada route `/admin/*`.
- **Rate Limit & Audit**:
  - Maksimal **5 percobaan gagal/menit** per kombinasi `email|ip` dan per `ip`, dengan lockout sementara **60 detik**.
  - Seluruh login berhasil, gagal, ditolak, lockout, dan logout dicatat ke tabel `audit_logs` (kategori `admin_auth`).

---

## 2. Role & Hak Akses (RBAC)

Hak akses dikelola menggunakan `spatie/laravel-permission` (`guard_name = 'web'`), dengan bypass penuh untuk role `Super Admin` melalui `Gate::before` di `AppServiceProvider`.

| Role | Akses Utama di Panel Admin |
|---|---|
| **Super Admin** | Akses penuh ke seluruh fitur admin dan manajemen role/permission. |
| **Admin** | Overview, Client Management, Billing Management (view/verifikasi), Blog, Testimonials. |
| **Finance** | Overview, Billing Management (view/verifikasi/reject/export). |
| **Support** | Overview, Client Management (lihat daftar & detail client). |
| **Marketing** | Overview, Blog Articles, Testimonials (approve/reject/catatan/hapus). |
| **Developer** | Overview. |

---

## 3. Struktur Menu Sidebar Admin

Menu yang tampil di sidebar (`resources/views/layouts/admin.blade.php`) menyesuaikan permission admin yang login:

- **UTAMA**
  - **Overview** (`/admin`, permission: `dashboard.view`)
  - **Client Management** (`/admin/clients`, permission: `client.view`)
  - **Billing Management** (`/admin/billing`, permission: `billing.view`)
- **KONTEN CMS**
  - **Testimonials** (`/admin/testimonials`, permission: `cms.view`)
  - **Blog Articles** (`/admin/blog`, permission: `blog.view`)

> **Catatan:** Route/menu legacy (`invoices`, `payments`, `plans`, `subscriptions`, `ai-packages`) serta menu yang masih placeholder (`ai-infra`, `support`, `analytics`, `cms`, `announcements`, `users`, `activities`, `settings`) dinonaktifkan/disembunyikan (`404`). Route `founding-partners`, `roles`, dan `permissions` masih tersedia di `routes/admin.php`, namun disembunyikan dari sidebar.

---

## 4. Fitur & Alur per Modul

### 4.1 Overview (`/admin`)
- **Controller**: `AdminDashboardController@index` (`resources/views/admin/dashboard.blade.php`)
- **Data yang ditampilkan** (berbasis data riil DB):
  - Total Client & Client Aktif.
  - Pendapatan Bulanan / MRR 30 hari terakhir (dari transaksi `paid`).
  - Jumlah langganan aktif (`subscriptions.status = 'active'`).
  - Total request AI & request AI hari ini (`AIUsageLog`), serta rasio Vision/OCR dan rata-rata waktu respon.
  - Antrean operasional (`FoundingPartnerRequest` menunggu, jumlah artikel `KnowledgeBase`).
  - Aksi cepat (Tambah Client, Billing Management, Tambah Blog) dan 5 aktivitas platform terbaru (`ActivityLog`).

### 4.2 Client Management (`/admin/clients`)
- **Controller**: `ClientManagementController` (`resources/views/admin/clients/*`)
- **Alur & Fitur**:
  1. **Daftar & Filter**: Pencarian nama perusahaan, owner, email, nomor HP; filter status, paket, kota, provinsi, dan tanggal.
  2. **Tambah Client** (`client.create`): Membuat data client, mengunggah logo (`public/logos`), serta opsional membuatkan user stub (dengan password acak + pengiriman link reset password via email) dan langganan awal jika paket dipilih.
  3. **Detail Client** (`client.view`): Menampilkan profil client serta data `User` terkait (dicocokkan lewat `user_id` atau email; menampilkan banner peringatan jika terdapat lebih dari satu `User` dengan email yang sama), termasuk langganan, transaksi, perangkat WhatsApp, Knowledge Base, AI Setting, dan log aktivitas.
  4. **Edit / Suspend / Activate / Soft Delete**: Mengubah data client, menangguhkan dengan alasan wajib (`client.suspend`), mengaktifkan kembali (`client.activate`), atau soft delete (`client.delete`).
  5. **Export & Import CSV**: Export daftar client (CSV/Excel-compatible/PDF preview) dan import massal dari CSV (`client.create`).
  6. **Audit**: Seluruh aksi tulis (`store`, `update`, `suspend`, `activate`, `destroy`, `import`) dicatat ke `audit_logs` (`admin_client`).

### 4.3 Billing & Riwayat Transaksi (`/admin/billing`)
- **Controller**: `BillingManagementController` + `CheckoutController::showProof` + `BillingVerificationService`
- **Alur Pembayaran Manual (Platform & Add-on AI)**:
  1. Pengguna memilih paket Platform (`/checkout/{package}`) atau Add-on AI (`/ai/checkout/{aiPlan}`), lalu sistem membuat transaksi `pending` dengan nominal harga dari DB (`Package`/`AiPlan`).
  2. Pengguna mentransfer ke rekening yang dikonfigurasi di `config/payment.php` lalu mengunggah bukti transfer (gambar `jpeg`/`png`/`webp` maks 5 MB disimpan di disk non-publik `local`). Status berubah menjadi `waiting_verification`.
  3. Admin membuka `/admin/billing` (default tab **Menunggu Verifikasi**) yang menggabungkan transaksi **Platform** (`transactions`) dan **AI Add-on** (`ai_transactions`) dalam satu daftar terurut terbaru (`20 item/halaman`).
  4. **Ringkasan di atas tabel**: Total Disetujui Bulan Ini (Rp), Jumlah Menunggu Verifikasi, dan Jumlah Ditolak Bulan Ini.
  5. **Tab Status & Filter**:
     - Tab: `Menunggu Verifikasi`, `Disetujui` (`paid`), `Ditolak` (`rejected`), `Kedaluwarsa / Dibatalkan` (`expired`/`cancelled`), dan `Semua` (masing-masing menampilkan jumlah transaksi).
     - Filter: Pencarian (invoice, referensi, nama, email), Jenis (`Semua`/`Platform`/`AI Add-on`), dan Rentang Tanggal (`date_from`–`date_to`).
  6. **Lihat Bukti** (`GET /admin/billing/proof/{type}/{invoice}`, permission `billing.view`): Mengakses file bukti transfer secara aman lewat route ber-auth.
  7. **Verifikasi Admin** (khusus status `waiting_verification` & permission `billing.edit`):
     - **Setujui**: Memakai `DB::transaction` + `lockForUpdate` untuk mencegah *double-approve*, mengubah status transaksi menjadi `paid`, mengaktifkan langganan Platform (`subscriptions`) atau AI (`ai_subscriptions` + sinkron `users.ai_expired_at`), mencatat ke `audit_logs` (`billing`), dan mengirim notifikasi in-app serta email ke pengguna.
     - **Tolak**: Wajib mengisi alasan penolakan (`reject_reason`), mengubah status menjadi `rejected`, mencatat ke `audit_logs`, dan mengirim notifikasi agar pengguna dapat mengunggah ulang bukti transfer.
  8. **Export CSV** (`GET /admin/billing/export`, permission `billing.view`): Mengunduh data transaksi gabungan dalam format CSV sesuai filter aktif.

```mermaid
flowchart LR
    U1["User Checkout Paket / AI"] --> T1["Transaksi: pending"]
    T1 --> U2["User Upload Bukti Transfer"]
    U2 --> T2["Transaksi: waiting_verification"]
    T2 --> A1["Admin Cek /admin/billing & Lihat Bukti"]
    A1 -->|Setujui| OK["DB Transaction + lockForUpdate -> paid"]
    OK --> ACT["Aktifkan Subscription / AI + Sync ai_expired_at + Notifikasi + AuditLog"]
    A1 -->|Tolak + Alasan| REJ["rejected + Notifikasi + AuditLog"]
    REJ --> U2
```

### 4.4 Testimonials (`/admin/testimonials`)
- **Controller**: `TestimonialAdminController`
- **Fitur & Akses**:
  - Baca (`cms.view`): Lihat daftar, detail (`show`), dan export.
  - Tulis (`cms.manage`): `approve` (tampil di landing page), `reject` (dengan catatan), `addNote`, dan `destroy` (beserta hapus file foto/logo).
  - Seluruh aksi tulis dicatat ke `audit_logs` (`admin_testimonial`).

### 4.5 Blog Articles (`/admin/blog`)
- **Controller**: `BlogPostController`
- **Fitur & Akses**:
  - Baca (`blog.view`): Daftar artikel blog.
  - Tulis: Tambah (`blog.create`), Edit (`blog.edit`), Hapus (`blog.delete`), termasuk upload gambar ke `public/blog/` dan pembuatan slug unik otomatis.
  - Seluruh aksi tulis (`store`, `update`, `destroy`) dicatat ke `audit_logs` (`admin_blog`).

### 4.6 Route Backend Lain (Tidak Ditampilkan di Sidebar)
- **Founding Partner** (`/admin/founding-partners`, `FoundingPartnerController`): Diproteksi `partner.view` (baca), `partner.approve` (ubah status), `partner.meeting` (jadwalkan meeting), `partner.review` (catatan internal), dan `partner.delete` (hapus); tercatat ke `audit_logs` (`admin_partner`).
- **Role & Permission Management** (`/admin/roles`, `/admin/permissions`, `RoleManagementController`, `PermissionManagementController`): Dibatasi hanya untuk **Super Admin** pada seluruh aksi tulis (non-Super Admin mendapat `403`, tidak dapat mengedit role `Super Admin`, role sendiri, maupun menaikkan permission); tercatat ke `audit_logs` (`admin_rbac`).
