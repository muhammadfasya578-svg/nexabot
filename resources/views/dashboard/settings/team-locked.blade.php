@extends('dashboard.layout')

@section('title', 'Manajemen Tim Terkunci')
@section('page_title', 'Kolaborasi Tim & Multi-User')

@section('content')
<div class="p-6 space-y-8 max-h-screen overflow-y-auto">

    {{-- Locked Hero Section --}}
    <div class="relative overflow-hidden bg-slate-900 text-white rounded-3xl p-8 lg:p-12 shadow-xl shadow-slate-950/20 border border-slate-800">
        <!-- Glossy Gradients -->
        <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-gradient-to-br from-green-500/20 to-emerald-600/30 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-10 -bottom-10 w-60 h-60 rounded-full bg-gradient-to-tr from-teal-500/10 to-indigo-600/20 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 max-w-3xl space-y-6">
            <span class="inline-flex items-center gap-1.5 bg-green-550/20 text-green-400 text-xs font-extrabold uppercase px-3.5 py-1.5 rounded-full border border-green-550/30 tracking-wide">
                <i data-lucide="lock" class="w-3.5 h-3.5 animate-pulse"></i> Fitur Premium Khusus Paket Bisnis
            </span>
            
            <h1 class="text-3xl lg:text-4xl font-black tracking-tight leading-tight">
                Kelola CS & Anggota Tim Anda dalam <span class="bg-gradient-to-r from-green-400 to-emerald-300 bg-clip-text text-transparent">Satu Workspace</span> Terpusat
            </h1>
            
            <p class="text-slate-300 text-sm lg:text-base leading-relaxed">
                Capek berbagi nomor WA dan login manual satu per satu? Paket Bisnis NexaBot hadir untuk mendongkrak performa layanan pelanggan Anda secara profesional dengan kolaborasi tim yang teratur dan aman.
            </p>

            <div class="flex flex-wrap gap-4 pt-2">
                <a href="{{ route('dashboard.subscription') }}" 
                   class="inline-flex items-center gap-2 px-6 py-3.5 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white font-extrabold text-sm rounded-2xl shadow-lg shadow-green-500/20 transition-all duration-300 transform hover:-translate-y-0.5">
                    🚀 Tingkatkan ke Paket Bisnis Sekarang
                </a>
                <a href="https://wa.me/628132024295" target="_blank" 
                   class="inline-flex items-center gap-2 px-6 py-3.5 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-sm rounded-2xl transition">
                    💬 Konsultasi Kebutuhan Tim
                </a>
            </div>
        </div>
    </div>

    {{-- Features Showcases Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Feature 1 -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 hover:shadow-md transition duration-300 flex flex-col justify-between group">
            <div class="space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-green-550/10 flex items-center justify-center text-green-600 group-hover:scale-110 transition duration-300">
                    <i data-lucide="users" class="w-6 h-6"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-800">Kolaborasi Multi-Agent</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Undang seluruh CS, Sales, dan Admin Anda ke dalam platform. Mereka dapat membalas chat secara bersamaan menggunakan satu nomor WhatsApp utama tanpa gangguan.
                </p>
            </div>
            <div class="pt-4 border-t border-slate-50 mt-6 flex justify-between items-center text-xs font-bold text-slate-400">
                <span>Kuota Member</span>
                <span class="text-green-650 bg-green-50 px-2 py-0.5 rounded-md">Unlimited</span>
            </div>
        </div>

        <!-- Feature 2 -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 hover:shadow-md transition duration-300 flex flex-col justify-between group">
            <div class="space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50/80 flex items-center justify-center text-indigo-600 group-hover:scale-110 transition duration-300">
                    <i data-lucide="shield-check" class="w-6 h-6"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-800">Hak Akses Granular (Izin)</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Batasi menu-menu rahasia. Berikan izin akses penuh ke Live Chat untuk CS, tetapi kunci akses pengaturan database, tagihan, dan WhatsApp Device agar sistem tetap aman.
                </p>
            </div>
            <div class="pt-4 border-t border-slate-50 mt-6 flex justify-between items-center text-xs font-bold text-slate-400">
                <span>Keamanan</span>
                <span class="text-indigo-650 bg-indigo-50 px-2 py-0.5 rounded-md">Sangat Ketat</span>
            </div>
        </div>

        <!-- Feature 3 -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 hover:shadow-md transition duration-300 flex flex-col justify-between group">
            <div class="space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-50/80 flex items-center justify-center text-amber-600 group-hover:scale-110 transition duration-300">
                    <i data-lucide="history" class="w-6 h-6"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-800">Audit Log Aktivitas</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Pantau kinerja tim Anda dengan riwayat audit lengkap. Ketahui siapa saja yang melakukan edit template AI, mematikan koneksi WhatsApp, atau mengirimkan siaran pesan secara instan.
                </p>
            </div>
            <div class="pt-4 border-t border-slate-50 mt-6 flex justify-between items-center text-xs font-bold text-slate-400">
                <span>Monitoring</span>
                <span class="text-amber-650 bg-amber-50 px-2 py-0.5 rounded-md">Real-Time</span>
            </div>
        </div>
    </div>

    {{-- Interactive Live Preview Mockup --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 relative overflow-hidden">
        <div class="absolute inset-0 bg-slate-900/5 backdrop-blur-[2px] z-10 flex flex-col items-center justify-center text-center p-6">
            <div class="bg-white/95 backdrop-blur-md rounded-2xl p-6 shadow-xl max-w-sm border border-slate-100/50 scale-95 md:scale-100">
                <i data-lucide="lock" class="w-10 h-10 text-green-600 mx-auto mb-3 animate-bounce"></i>
                <h4 class="font-extrabold text-slate-800 text-sm mb-1.5">Tampilan Halaman Anggota Tim</h4>
                <p class="text-slate-500 text-[11px] leading-relaxed mb-4">Punya lebih dari 1 CS? Tambahkan mereka semua di sini dan berikan akses modul yang berbeda.</p>
                <a href="{{ route('dashboard.subscription') }}" class="block w-full py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-xl text-xs font-bold shadow-md shadow-green-600/10">
                    Buka Halaman Manajemen Tim
                </a>
            </div>
        </div>

        <div class="opacity-30 select-none pointer-events-none">
            <div class="flex justify-between items-center mb-4">
                <h4 class="text-sm font-bold text-slate-800">Daftar Anggota Aktif</h4>
                <button class="px-3 py-1.5 bg-green-600 text-white rounded-xl text-xs font-bold">Tambah Tim</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 text-xs font-bold text-slate-400">
                            <th class="py-2.5">Nama</th>
                            <th class="py-2.5">Email</th>
                            <th class="py-2.5">Role/Akses</th>
                            <th class="py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs text-slate-600">
                        <tr class="border-b border-slate-50">
                            <td class="py-3 font-semibold">CS Admin Aulia</td>
                            <td class="py-3">aulia.cs@company.com</td>
                            <td class="py-3"><span class="px-2 py-0.5 bg-slate-100 rounded-md">Live Chat, Inbox</span></td>
                            <td class="py-3"><span class="text-green-650 bg-green-50 px-2 py-0.5 rounded-full font-bold">Active</span></td>
                        </tr>
                        <tr class="border-b border-slate-50">
                            <td class="py-3 font-semibold">Sales Supervisor Budi</td>
                            <td class="py-3">budi.sales@company.com</td>
                            <td class="py-3"><span class="px-2 py-0.5 bg-slate-100 rounded-md">Device, Broadcast</span></td>
                            <td class="py-3"><span class="text-green-650 bg-green-50 px-2 py-0.5 rounded-full font-bold">Active</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
