# 📖 Panduan Lengkap Manajemen Tim & Pengaturan Email NexaBot AI

Dokumen ini berisi panduan lengkap untuk mengelola **Fitur Multi-User (Tim)**, **Kustomisasi Workspace**, serta panduan teknis **mengatasi email masuk folder Spam** agar 100% masuk ke Inbox Utama.

---

## 👥 Part 1: Fitur Manajemen Tim (Multi-User)

Fitur ini memungkinkan satu workspace NexaBot digunakan oleh banyak anggota tim (seperti CS, Admin, Marketing) dengan hak akses yang dapat dibatasi sesuai kebutuhan.

### 1. Cara Mengundang Anggota Tim (Untuk Pemilik Workspace/Owner)
1. Masuk ke **Dashboard NexaBot**.
2. Buka menu **Pengaturan Tim** (Team Settings).
3. Klik tombol **[ + Tambah Anggota ]** atau isi form undang anggota:
   * Masukkan **Nama** anggota tim.
   * Masukkan **Email** (disarankan email Gmail agar proses login mudah).
   * Pilih **Hak Akses** (Module Permissions) yang diizinkan untuk mereka (misal: hanya akses Live Chat, WhatsApp Device, atau Broadcast).
4. Klik **Kirim Undangan**.
5. Sistem akan mengirim email undangan ke alamat email tersebut dan status anggota akan menjadi `Pending`.

### 2. Cara Anggota Tim Menerima Undangan
1. Anggota tim membuka kotak masuk email mereka (jika menggunakan Gmail SMTP biasa, periksa juga folder **Spam**).
2. Temukan email dari **NexaBot AI** dengan subjek *"Undangan Bergabung Tim NexaBot AI"*.
3. Buka email lalu klik tombol **[ Terima Undangan ]**.
4. Mereka akan diarahkan kembali ke website NexaBot dan mendapatkan konfirmasi bahwa undangan telah sukses diterima.

### 3. Cara Login Sebagai Anggota Tim
Setelah menerima undangan, anggota tim dapat masuk ke dashboard dengan cara:
1. Buka halaman Login utama NexaBot (`/login`).
2. Klik tombol **[ Login Sebagai Anggota Tim ]**.
3. Isi dua kolom yang disediakan:
   * **Workspace Slug**: Isi dengan slug workspace (dapat ditanyakan ke Pemilik Workspace).
   * **Email Terdaftar**: Isi dengan email mereka yang diundang oleh pemilik.
4. Klik tombol **[ Login Tim dengan Google ]**.
5. Masuk menggunakan akun Google yang terhubung dengan email tersebut.

---

## 🏷️ Part 2: Mengubah Nama & Slug Workspace

Pemilik Workspace (Owner) dapat mengubah nama brand workspace dan slug URL login tim sewaktu-waktu.

### Langkah Mengubah Nama & Slug:
1. Pergi ke menu **Pengaturan Tim**.
2. Di sebelah nama workspace Anda (pada header dashboard), klik tombol **Edit** (ikon pensil 📝).
3. Isi formulir modal yang muncul:
   * **Nama Workspace**: Nama tampilan workspace Anda (misal: *NexaBot Support*).
   * **Workspace Slug**: Alamat unik yang digunakan tim Anda untuk login (misal: `nexabot-support`). Slug ini hanya boleh berisi huruf, angka, dan tanda hubung (`-`).
4. Klik **Simpan Perubahan**.

> [!WARNING]
> **PENTING**: Mengubah **Workspace Slug** akan merubah alamat slug yang harus dimasukkan anggota tim Anda saat login. Pastikan Anda memberi tahu seluruh anggota tim tentang slug baru setelah Anda melakukan perubahan.

---

## ✉️ Part 3: Konfigurasi Email & Cara Mengatasi Email Masuk Spam

Jika saat ini email undangan tim Anda masuk ke folder **Spam** (bukan **Inbox Utama**), hal ini disebabkan oleh aturan proteksi ketat dari Google terhadap pengiriman email lewat akun `@gmail.com` menggunakan server/VPS eksternal.

### 1. Solusi Sementara (Untuk Uji Coba)
Buka folder **Spam** di Gmail penerima, buka email undangan NexaBot, lalu klik tombol **"Laporkan Bukan Spam"** (*Report as Not Spam*). Setelah itu, semua email berikutnya dari NexaBot akan otomatis masuk ke **Inbox Utama/Primary**.

### 2. Solusi Permanen untuk Produksi (Menggunakan Resend)
Agar semua klien atau pengguna umum menerima email langsung di **Inbox Utama**, Anda harus menggunakan layanan pengirim email profesional seperti **Resend.com** (Gratis 3.000 email per bulan).

#### Langkah A: Daftarkan Domain Anda di Resend
1. Buat akun gratis di **[Resend.com](https://resend.com)**.
2. Di menu kiri dashboard Resend, klik **Domains** -> klik **[ Add Domain ]**.
3. Ketik domain Anda: `nexabot.click` dan klik **Add**.
4. Resend akan menampilkan 3 records DNS (2 baris TXT untuk DKIM, dan 1 baris MX untuk SPF).

#### Langkah B: Masukkan DNS Records ke Cloudflare
1. Buka akun **Cloudflare** Anda untuk domain `nexabot.click`.
2. Masuk ke bagian **DNS** -> **Records** -> klik **[ + Add record ]** untuk masing-masing baris berikut:

##### 1. Record Pertama (DKIM TXT):
* **Type**: `TXT`
* **Name**: `resend._domainkey`
* **Content**: *(Salin isi content panjang dari kolom DKIM Resend)*

##### 2. Record Kedua (SPF MX):
* **Type**: `MX`
* **Name**: `send`
* **Mail server**: `feedback-smtp.us-east-1.amazonses.com`
* **Priority**: `10`

##### 3. Record Ketiga (SPF TXT):
* **Type**: `TXT`
* **Name**: `send`
* **Content**: `v=spf1 include:amazonses.com ~all`

##### 4. Record Keempat (DMARC TXT - Opsional):
* **Type**: `TXT`
* **Name**: `_dmarc`
* **Content**: `v=DMARC1; p=none;`

3. Setelah semua tersimpan di Cloudflare, kembali ke Resend dan klik **Verify**. Tunggu hingga statusnya berubah menjadi **Verified (Warna Hijau)**.

#### Langkah C: Update File `.env` NexaBot Anda
Buka file `.env` di server Anda dan ubah konfigurasi email menjadi seperti berikut:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.resend.com
MAIL_PORT=587
MAIL_USERNAME=resend
MAIL_PASSWORD=re_YCxHtdVP_EdTRhnnVRBs8BNzU3ND6jbk6   # Isi dengan API Key Resend Anda
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=invitation@nexabot.click           # Email resmi menggunakan domain Anda
MAIL_FROM_NAME="NexaBot AI"
```

Setelah mengubah file `.env`, jalankan perintah pembersihan cache di terminal VPS Anda:
```bash
php artisan optimize:clear
```

---
*Dokumen ini dibuat secara otomatis untuk membantu pengelolaan operasional NexaBot AI. Hubungi Administrator jika terdapat kendala sistem.*
