# Fix AI Rekomendasi Tidak Muncul

## Ringkasan
AI Rekomendasi tidak muncul. Ada 3 lokasi bermasalah dalam pipeline test/auto-reply:

1. `AISettingController::testChat()` memakai private `isValidAIResponse` yang menolak `model === 'default_fallback'`, sehingga response kosong/error bisa masuk fallback loop dan terpotong.
2. `AIResponseService::cleanResponseContent()` terlalu agresif — menghapus baris final yang valid (misal pertanyaan natural "Apakah ada yang bisa saya bantu?").
3. Tidak ada logging raw vs cleaned content di `testChat()`, jadi sulit debug.

## Perubahan

### 1. `app/Http/Controllers/AISettingController.php`
- Ganti semua pemanggilan `$this->isValidAIResponse($response)` dengan `\App\Services\AI\AIResponseService::isValidAIResponse($response)` agar konsisten dengan service.
- Tambahkan log `raw_content` dan `cleaned_content` di `testChat()` sebelum return.
- Pastikan response fallback (step 4) tidak di-filter ulang oleh `isValidAIResponse` setelah `cleanResponseContent`.

### 2. `app/Services/AI/AIResponseService.php`
- Longgarkan regex di `cleanResponseContent()` baris ~1042: jangan buang baris `*Apakah...` karena bisa jadi respons final AI yang legitimate.
- Tambahkan log raw vs cleaned content di `testResponse()` untuk observability.
