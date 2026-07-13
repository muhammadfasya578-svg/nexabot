@extends('layouts.client')

@section('title', 'Pusat Bantuan')
@section('page_title', 'Pusat Bantuan & Tiket')

@section('content')
<div class="space-y-6">

    {{-- Help Center Welcome Card --}}
    <div class="glass-panel p-6 rounded-3xl">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <h3 class="text-lg font-extrabold text-slate-905 dark:text-white">Butuh bantuan teknis atau pertanyaan produk?</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tim dukungan kami siap membantu menyelesaikan kendala integrasi WhatsApp Chatbot dan AI Anda.</p>
            </div>
            
            <a href="https://wa.me/628132024295" target="_blank" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shrink-0">
                <i data-lucide="message-circle" class="w-4 h-4"></i>
                <span>Hubungi via WhatsApp</span>
            </a>
        </div>
    </div>

    {{-- FAQ / Knowledge center list --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- Submit ticket placeholder --}}
        <div class="lg:col-span-2 glass-panel p-6 rounded-3xl">
            <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Ajukan Tiket Baru</h4>
            
            <form onsubmit="event.preventDefault(); alert('Ini adalah halaman demo support ticket. Tiket Anda disimulasikan berhasil dibuat!');" class="space-y-4 text-xs">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-700 dark:text-slate-350">Subjek Masalah</label>
                        <input type="text" placeholder="Contoh: QR Code WhatsApp tidak muncul" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-700 dark:text-slate-350">Kategori Kendala</label>
                        <select class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            <option>Masalah Teknis Chatbot</option>
                            <option>Masalah Pembayaran / Billing</option>
                            <option>Pertanyaan Akun / Upgrade Paket</option>
                            <option>Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-bold text-slate-700 dark:text-slate-350">Detail Masalah (Deskripsi)</label>
                    <textarea rows="4" placeholder="Jelaskan secara rinci kendala yang Anda alami..." required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></textarea>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold transition flex items-center gap-2">
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>Kirim Tiket Bantuan</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Help documentation guidelines --}}
        <div class="glass-panel p-6 rounded-3xl space-y-6">
            <div>
                <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-3">FAQ Sering Ditanyakan</h4>
                
                <div class="space-y-4 text-xs">
                    <div>
                        <h5 class="font-extrabold text-slate-800 dark:text-white">Bagaimana cara menghubungkan WhatsApp?</h5>
                        <p class="text-slate-500 dark:text-slate-400 mt-1">Gunakan panel utama admin untuk scan QR Code. Di portal client ini, Anda hanya memantau kuota penggunaan device.</p>
                    </div>
                    <div>
                        <h5 class="font-extrabold text-slate-800 dark:text-white">Berapa lama invoice diproses setelah bayar?</h5>
                        <p class="text-slate-500 dark:text-slate-400 mt-1">Pembayaran otomatis diproses seketika. Apabila status lunas belum terupdate dalam 5 menit, silakan kirim tiket bantuan.</p>
                    </div>
                </div>
            </div>
            
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-2.5">Jam Operasional Support</h4>
                <p class="text-[11px] text-slate-550 dark:text-slate-400 leading-relaxed">Senin - Jumat: 09:00 - 18:00 WIB<br>Sabtu: 09:00 - 14:00 WIB<br>Minggu & Hari Libur: Slow Response</p>
            </div>
        </div>

    </div>

</div>
@endsection
