@extends('dashboard.layout')

@section('title', 'Buat Campaign Follow Up')
@section('page_title', 'Buat Campaign Follow Up')

@section('content')
    <div class="max-w-4xl mx-auto space-y-8 animate-fadeIn">

        {{-- Back Link & Header --}}
        <div class="flex flex-col gap-4">
            <a href="{{ route('dashboard.follow-up.index') }}"
                class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-slate-800 transition">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Kembali ke AI Follow Up
            </a>
            <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Buat Campaign Baru</h1>
                <p class="text-sm text-slate-500 font-medium mt-1">Konfigurasikan pemicu, batasan follow-up, dan berikan
                    instruksi kepada AI engine untuk melakukan jangkauan otomatis.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Form Box --}}
            <div class="lg:col-span-2 bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm space-y-6">
                <form action="{{ route('dashboard.follow-up.store') }}" method="POST" id="campaign-form" class="space-y-6"
                    x-data="{ mode: '{{ old('follow_up_mode', 'once') }}' }">
                    @csrf

                    {{-- Campaign Name --}}
                    <div class="space-y-2">
                        <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Nama
                            Campaign</label>
                        <input type="text" name="name" id="name" required value="{{ old('name') }}"
                            placeholder="Contoh: Follow Up Prospek Paket Pro"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none">
                    </div>

                    {{-- Run Condition --}}
                    <div class="space-y-2">
                        <label for="run_condition"
                            class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Kondisi / Pemicu</label>
                        <select name="run_condition" id="run_condition" required
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none">
                            <option value="no_reply" {{ old('run_condition') === 'no_reply' ? 'selected' : '' }}>Tidak
                                Membalas (Last message is from bot/agent)</option>
                            <option value="no_buy" {{ old('run_condition') === 'no_buy' ? 'selected' : '' }} {{ !$limits['tag_based'] ? 'disabled' : '' }}>Tidak Membeli (Tag: bukan Customer/Buyer)
                                {{ !$limits['tag_based'] ? '(Terkunci)' : '' }}</option>
                            <option value="no_respond_offer" {{ old('run_condition') === 'no_respond_offer' ? 'selected' : '' }} {{ !$limits['tag_based'] ? 'disabled' : '' }}>Tidak Merespon Penawaran
                                {{ !$limits['tag_based'] ? '(Terkunci)' : '' }}</option>
                            <option value="all_prospects" {{ old('run_condition') === 'all_prospects' ? 'selected' : '' }}>
                                Semua Prospek Quiet</option>
                        </select>
                        @if(!$limits['tag_based'])
                            <p class="text-[10px] text-amber-600 font-semibold mt-1 flex items-center gap-1">
                                <i data-lucide="lock" class="w-3 h-3"></i> Kondisi berbasis tag membutuhkan paket premium Pro /
                                Business.
                            </p>
                        @endif
                    </div>

                    {{-- Delay Value & Unit --}}
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Waktu Tunggu
                            (Delay)</label>
                        <div class="flex gap-3">
                            <div class="w-2/3">
                                <input type="number" name="delay_value" id="delay_value" min="1" required
                                    value="{{ $limits['delay_fixed'] ? 24 : old('delay_value', 24) }}" {{ $limits['delay_fixed'] ? 'disabled' : '' }}
                                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none disabled:opacity-75 disabled:cursor-not-allowed">
                            </div>
                            <div class="w-1/3">
                                <select name="delay_unit" id="delay_unit" {{ $limits['delay_fixed'] ? 'disabled' : '' }}
                                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none disabled:opacity-75 disabled:cursor-not-allowed">
                                    <option value="minutes" {{ old('delay_unit') === 'minutes' ? 'selected' : '' }}>Menit
                                    </option>
                                    <option value="hours" {{ ($limits['delay_fixed'] || old('delay_unit') === 'hours') ? 'selected' : '' }}>Jam</option>
                                    <option value="days" {{ old('delay_unit') === 'days' ? 'selected' : '' }}>Hari</option>
                                </select>
                            </div>
                        </div>
                        @if($limits['delay_fixed'])
                            <p class="text-[10px] text-slate-400 font-medium mt-1 flex items-center gap-1">
                                <i data-lucide="lock" class="w-3 h-3 shrink-0"></i>
                                <span>Paket Basic dibatasi ke delay tetap 24 Jam.</span>
                            </p>
                            {{-- Hidden inputs to submit values since disabled inputs don't submit --}}
                            <input type="hidden" name="delay_value" value="24">
                            <input type="hidden" name="delay_unit" value="hours">
                        @endif
                    </div>

                    {{-- Max Follow Up count --}}
                    <div class="space-y-2">
                        <label for="max_follow_up"
                            class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Jumlah Pengingat
                            Maksimal</label>
                        <div :class="mode === 'once' ? 'opacity-50 cursor-not-allowed pointer-events-none' : ''">
                            <select name="max_follow_up" id="max_follow_up"
                                :disabled="mode === 'once' || {{ $limits['delay_fixed'] ? 'true' : 'false' }}"
                                :value="mode === 'once' ? 1 : undefined"
                                class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none disabled:opacity-75 disabled:cursor-not-allowed">
                                @php
                                    $maxSteps = min($limits['steps_max'], 10);
                                @endphp
                                @for($i = 1; $i <= $maxSteps; $i++)
                                    <option value="{{ $i }}" {{ old('max_follow_up') == $i ? 'selected' : '' }}>{{ $i }} Kali
                                    </option>
                                @endfor
                            </select>
                        </div>
                        @if($limits['delay_fixed'])
                            <p class="text-[10px] text-slate-400 font-medium mt-1 flex items-center gap-1">
                                <i data-lucide="lock" class="w-3 h-3 shrink-0"></i>
                                <span>Paket Basic dibatasi ke maks 1 kali pengingat.</span>
                            </p>
                            <input type="hidden" name="max_follow_up" value="1">
                        @else
                            <p class="text-[10px] text-slate-400 font-medium mt-1" x-show="mode !== 'once'">Berapa kali AI boleh
                                mengingatkan pelanggan jika belum ada balasan.</p>
                            <p class="text-[10px] text-slate-400 font-medium mt-1 flex items-center gap-1" x-show="mode === 'once'">
                                <i data-lucide="lock" class="w-3 h-3 shrink-0"></i>
                                <span>Mode Sekali Saja dibatasi ke 1 kali pengingat.</span>
                            </p>
                            <input type="hidden" name="max_follow_up" value="1" :disabled="mode !== 'once'">
                        @endif
                    </div>

                    {{-- Mode Follow Up Section --}}
                    <div class="bg-slate-50/50 border border-slate-100 rounded-3xl p-6 space-y-6">
                        <div>
                            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-2">
                                <i data-lucide="compass" class="w-4 h-4 text-emerald-500"></i> Mode Follow Up
                            </h3>
                            <p class="text-[10.5px] text-slate-400 mt-0.5 font-medium">Tentukan bagaimana dan kapan AI harus
                                mengirim pengingat kepada pelanggan.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- Option 1: Sekali Saja -->
                            <label
                                class="relative border rounded-2xl p-4 flex flex-col justify-between cursor-pointer transition duration-155 select-none bg-white"
                                :class="mode === 'once' ? 'border-emerald-500 ring-2 ring-emerald-500/10' : 'border-slate-200/80 hover:border-slate-300'">
                                <input type="radio" name="follow_up_mode" value="once"
                                    class="absolute top-4 right-4 text-emerald-500 focus:ring-emerald-500/10"
                                    @change="mode = 'once'" :checked="mode === 'once'">
                                <div class="space-y-2">
                                    <span class="text-xs font-bold text-slate-800 block">Sekali Saja</span>
                                    <p class="text-[10px] text-slate-400 leading-relaxed font-medium">AI hanya mengirim 1
                                        kali pengingat ketika pelanggan tidak membalas.</p>
                                    <div
                                        class="inline-block mt-2 px-2 py-0.5 bg-slate-100 text-slate-500 text-[8px] font-bold rounded">
                                        Cocok untuk: UMKM, Toko Online</div>
                                </div>
                                <div
                                    class="mt-4 pt-3 border-t border-slate-50 text-[9px] font-semibold text-slate-400 leading-relaxed">
                                    <span class="font-bold text-slate-500">Alur:</span> Diam &rarr; Pengingat &rarr;
                                    Selesai.
                                </div>
                            </label>

                            <!-- Option 2: Sampai Dibalas -->
                            @php
                                $viewEntitlements = app(\App\Services\EntitlementService::class);
                                $viewUser = auth()->user();
                                $isProOrHigher = $viewEntitlements->can($viewUser, 'broadcast_enabled');
                                $adaptiveAllowed = $viewEntitlements->can($viewUser, 'followup_adaptive_ai');
                                $modesAllowed = $adaptiveAllowed ? ['once', 'periodic', 'continuous'] : ($isProOrHigher ? ['once', 'periodic'] : ['once']);
                                $isPeriodicAllowed = in_array('periodic', $modesAllowed);
                            @endphp
                            <label
                                class="relative border rounded-2xl p-4 flex flex-col justify-between cursor-pointer transition duration-155 select-none bg-white {{ !$isPeriodicAllowed ? 'opacity-60 cursor-not-allowed' : '' }}"
                                :class="mode === 'periodic' ? 'border-emerald-500 ring-2 ring-emerald-500/10' : 'border-slate-200/80 hover:border-slate-300'">
                                <input type="radio" name="follow_up_mode" value="periodic"
                                    class="absolute top-4 right-4 text-emerald-500 focus:ring-emerald-500/10"
                                    @change="mode = 'periodic'" :checked="mode === 'periodic'" {{ !$isPeriodicAllowed ? 'disabled' : '' }}>

                                {{-- Recommendation Badge --}}
                                <span
                                    class="absolute -top-2.5 left-4 px-2 py-0.5 bg-emerald-500 text-white text-[8.5px] font-extrabold rounded-full inline-flex items-center gap-1 shadow-sm whitespace-nowrap">
                                    <i data-lucide="star" class="w-2.5 h-2.5 fill-current"></i>
                                    <span>Direkomendasikan</span>
                                </span>

                                <div class="space-y-2 mt-1">
                                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1 pr-6">
                                        <span>Sampai Dibalas</span>
                                        @if(!$isPeriodicAllowed) <i data-lucide="lock" class="w-3 h-3 text-amber-500 shrink-0"></i>
                                        @endif
                                    </span>
                                    <p class="text-[10px] text-slate-400 leading-relaxed font-medium">AI akan terus
                                        mengingatkan sesuai jadwal sampai pelanggan membalas atau batas pengingat tercapai.
                                    </p>
                                    <div
                                        class="inline-block mt-2 px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[8px] font-bold rounded">
                                        Cocok untuk: Penjualan, PPDB, Konsultasi</div>
                                </div>
                                <div
                                    class="mt-4 pt-3 border-t border-slate-50 text-[9px] font-semibold text-slate-400 leading-relaxed">
                                    <span class="font-bold text-slate-500">Alur:</span> Diam &rarr; Pengingat 1 &rarr;
                                    Pengingat 2 &rarr; Balas &rarr; Selesai.
                                </div>
                            </label>

                            <!-- Option 3: Setiap Kali Pelanggan Diam -->
                            @php
                                $isContinuousAllowed = in_array('continuous', $modesAllowed);
                            @endphp
                            <label
                                class="relative border rounded-2xl p-4 flex flex-col justify-between cursor-pointer transition duration-155 select-none bg-white {{ !$isContinuousAllowed ? 'opacity-60 cursor-not-allowed' : '' }}"
                                :class="mode === 'continuous' ? 'border-emerald-500 ring-2 ring-emerald-500/10' : 'border-slate-200/80 hover:border-slate-300'">
                                <input type="radio" name="follow_up_mode" value="continuous"
                                    class="absolute top-4 right-4 text-emerald-500 focus:ring-emerald-500/10"
                                    @change="mode = 'continuous'" :checked="mode === 'continuous'" {{ !$isContinuousAllowed ? 'disabled' : '' }}>
                                <div class="space-y-2">
                                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1 pr-6">
                                        <span>Setiap Kali Pelanggan Diam</span>
                                        @if(!$isContinuousAllowed) <i data-lucide="lock" class="w-3 h-3 text-amber-500 shrink-0"></i>
                                        @endif
                                    </span>
                                    <p class="text-[10px] text-slate-400 leading-relaxed font-medium">Setelah pelanggan
                                        membalas lalu diam lagi, AI akan kembali mengingatkan.</p>
                                    <div
                                        class="inline-block mt-2 px-2 py-0.5 bg-slate-100 text-slate-500 text-[8px] font-bold rounded">
                                        Cocok untuk: Sales, Properti, Travel</div>
                                </div>
                                <div
                                    class="mt-4 pt-3 border-t border-slate-50 text-[9px] font-semibold text-slate-400 leading-relaxed">
                                    <span class="font-bold text-slate-500">Alur:</span> Diam &rarr; Pengingat &rarr; Balas
                                    &rarr; Diam Lagi &rarr; Pengingat Lagi.
                                </div>
                            </label>
                        </div>

                        {{-- Dynamic Example Simulation Box --}}
                        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 space-y-3">
                            <div
                                class="text-[10px] font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                <i data-lucide="play-circle" class="w-3.5 h-3.5 text-slate-400"></i> Simulasi Cara Kerja
                            </div>

                            <!-- Simulation for once -->
                            <div x-show="mode === 'once'"
                                class="space-y-2 text-xs font-medium text-slate-600 animate-scaleUp">
                                <div class="flex items-center gap-3">
                                    <span class="px-2 py-0.5 bg-slate-200/60 rounded text-[9px] font-bold shrink-0">Hari
                                        1</span>
                                    <span class="text-slate-500">Pelanggan diam setelah bertanya.</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span
                                        class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded text-[9px] font-bold shrink-0">Hari
                                        2</span>
                                    <span class="font-bold text-emerald-700 flex items-center gap-1">
                                        <i data-lucide="message-square" class="w-3.5 h-3.5"></i> AI mengirim 1x pengingat
                                    </span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="px-2 py-0.5 bg-slate-200/60 rounded text-[9px] font-bold shrink-0">Hari
                                        3</span>
                                    <span class="text-slate-400 italic">Selesai. AI tidak akan mengirim pengingat
                                        tambahan.</span>
                                </div>
                            </div>

                            <!-- Simulation for periodic -->
                            <div x-show="mode === 'periodic'"
                                class="space-y-2 text-xs font-medium text-slate-600 animate-scaleUp" style="display: none;">
                                <div class="flex items-center gap-3">
                                    <span class="px-2 py-0.5 bg-slate-200/60 rounded text-[9px] font-bold shrink-0">Hari
                                        1</span>
                                    <span class="text-slate-500">Pelanggan diam setelah bertanya harga.</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span
                                        class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded text-[9px] font-bold shrink-0">Hari
                                        2</span>
                                    <span class="font-bold text-emerald-700 flex items-center gap-1">
                                        <i data-lucide="message-square" class="w-3.5 h-3.5"></i> AI mengirim pengingat ke-1
                                    </span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span
                                        class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded text-[9px] font-bold shrink-0">Hari
                                        3</span>
                                    <span class="font-bold text-emerald-700 flex items-center gap-1">
                                        <i data-lucide="message-square" class="w-3.5 h-3.5"></i> AI mengirim pengingat ke-2
                                        (belum membalas)
                                    </span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span
                                        class="px-2 py-0.5 bg-blue-100 text-blue-800 rounded text-[9px] font-bold shrink-0">Hari
                                        4</span>
                                    <span class="text-blue-700 font-bold">Pelanggan membalas chat &rarr; Pengingat otomatis
                                        dihentikan (Selesai).</span>
                                </div>
                            </div>

                            <!-- Simulation for continuous -->
                            <div x-show="mode === 'continuous'"
                                class="space-y-2 text-xs font-medium text-slate-600 animate-scaleUp" style="display: none;">
                                <div class="flex items-center gap-3">
                                    <span class="px-2 py-0.5 bg-slate-200/60 rounded text-[9px] font-bold shrink-0">Hari
                                        1</span>
                                    <span class="text-slate-500">Pelanggan diam &rarr; AI mengirim pengingat.</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span
                                        class="px-2 py-0.5 bg-blue-100 text-blue-800 rounded text-[9px] font-bold shrink-0">Hari
                                        2</span>
                                    <span class="text-blue-700 font-bold">Pelanggan membalas chat. Percakapan
                                        berlanjut.</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="px-2 py-0.5 bg-slate-200/60 rounded text-[9px] font-bold shrink-0">Hari
                                        3</span>
                                    <span class="text-slate-500">Pelanggan diam lagi.</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span
                                        class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded text-[9px] font-bold shrink-0">Hari
                                        4</span>
                                    <span class="font-bold text-emerald-700 flex items-center gap-1">
                                        <i data-lucide="message-square" class="w-3.5 h-3.5"></i> AI otomatis memulai siklus
                                        baru & mengirim pengingat kembali.
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Follow Up Reset & Limit Section --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-slate-100 pt-6 transition duration-200"
                            x-show="mode === 'continuous'" style="display: none;">
                            {{-- Reset Siklus Follow Up --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="max-w-[80%]">
                                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Mulai
                                            Ulang Pengingat Setelah Pelanggan Membalas</label>
                                        <p class="text-[9.5px] text-slate-455 leading-relaxed font-medium mt-0.5">Jika
                                            pelanggan membalas lalu berhenti merespon lagi, AI dapat mulai mengingatkan
                                            kembali dari awal.</p>
                                    </div>
                                    <label for="reset_on_reply"
                                        class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox" name="reset_on_reply" value="1" class="sr-only peer"
                                            id="reset_on_reply" {{ old('reset_on_reply', true) ? 'checked' : '' }}>
                                        <div
                                            class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500">
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- Maximum Cycle --}}
                            @php
                                $maxCyclesAllowed = $adaptiveAllowed ? 999999 : ($isProOrHigher ? 3 : 1);
                            @endphp
                            <div class="space-y-2">
                                <label for="max_cycles"
                                    class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Berapa Kali AI
                                    Boleh Mengingatkan Lagi Setelah Pelanggan Membalas</label>
                                <select name="max_cycles" id="max_cycles"
                                    class="w-full px-4 py-2 bg-white border border-slate-200 focus:border-emerald-500 rounded-2xl text-xs font-semibold transition duration-200 outline-none">
                                    <option value="1" {{ old('max_cycles') == 1 ? 'selected' : '' }}>1 Kali</option>
                                    <option value="3" {{ old('max_cycles') == 3 ? 'selected' : '' }} {{ $maxCyclesAllowed < 3 ? 'disabled' : '' }}>3 Kali {{ $maxCyclesAllowed < 3 ? '(Terkunci)' : '' }}</option>
                                    <option value="5" {{ old('max_cycles') == 5 ? 'selected' : '' }} {{ $maxCyclesAllowed < 5 ? 'disabled' : '' }}>5 Kali {{ $maxCyclesAllowed < 5 ? '(Terkunci)' : '' }}</option>
                                    <option value="10" {{ old('max_cycles') == 10 ? 'selected' : '' }} {{ $maxCyclesAllowed < 10 ? 'disabled' : '' }}>10 Kali {{ $maxCyclesAllowed < 10 ? '(Terkunci)' : '' }}</option>
                                    <option value="999999" {{ old('max_cycles') == 999999 ? 'selected' : '' }} {{ $maxCyclesAllowed < 999999 ? 'disabled' : '' }}>Unlimited (Business)
                                        {{ $maxCyclesAllowed < 999999 ? '(Terkunci)' : '' }}</option>
                                </select>
                                <p class="text-[9.5px] text-slate-400 font-medium">Mengatur berapa kali AI boleh memulai
                                    pengingat baru setelah pelanggan sebelumnya sempat membalas.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Smart Follow Up (AI Follow Up Adaptif) --}}
                    <div
                        class="bg-slate-50/50 border border-slate-100 rounded-3xl p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                        <div class="space-y-1 max-w-[80%]">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                AI Follow Up Adaptif
                                @if(!$adaptiveAllowed) <i data-lucide="lock" class="w-3.5 h-3.5 text-amber-500"></i> @endif
                            </h4>
                            <p class="text-[10px] text-slate-400 leading-relaxed font-medium">
                                AI membaca riwayat obrolan dan membuat follow-up super relevan (penjualan jika tanya harga,
                                registrasi jika tanya PPDB, dll.).
                            </p>
                        </div>
                        <label for="adaptive_ai" class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" name="adaptive_ai" value="1" class="sr-only peer" id="adaptive_ai" {{ old('adaptive_ai') ? 'checked' : '' }} {{ !$adaptiveAllowed ? 'disabled' : '' }}>
                            <div
                                class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500 peer-disabled:opacity-50">
                            </div>
                        </label>
                    </div>

                    <style>
                        [x-cloak] {
                            display: none !important;
                        }

                        @keyframes scaleUp {
                            from {
                                transform: scale(0.95);
                                opacity: 0;
                            }

                            to {
                                transform: scale(1);
                                opacity: 1;
                            }
                        }

                        .animate-scaleUp {
                            animation: scaleUp 0.2s ease-out forwards;
                        }
                    </style>

                    {{-- Template Follow Up Grid --}}
                    <div class="space-y-4" x-data="{ showAll: false, activeId: null, previewTemplate: null }">
                        <div class="flex justify-between items-center">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Template Follow
                                Up</label>
                        </div>

                        {{-- Cards Grid --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($templates as $index => $template)
                                @if($template->name !== 'Custom')
                                    @php
                                        $colorClass = match ($template->color) {
                                            'blue' => 'bg-blue-50 text-blue-600',
                                            'green' => 'bg-emerald-50 text-emerald-600',
                                            'purple' => 'bg-purple-50 text-purple-600',
                                            'orange' => 'bg-orange-50 text-orange-600',
                                            'pink' => 'bg-pink-50 text-pink-600',
                                            'cyan' => 'bg-cyan-50 text-cyan-600',
                                            'yellow' => 'bg-yellow-50 text-yellow-600',
                                            'teal' => 'bg-teal-50 text-teal-600',
                                            'indigo' => 'bg-indigo-50 text-indigo-600',
                                            'red' => 'bg-red-50 text-red-600',
                                            'rose' => 'bg-rose-50 text-rose-600',
                                            default => 'bg-slate-50 text-slate-600'
                                        };
                                        $lucideIcon = match ($template->color) {
                                            'blue' => 'message-square',
                                            'green' => 'trending-up',
                                            'purple' => 'graduation-cap',
                                            'orange' => 'utensils',
                                            'pink' => 'shopping-bag',
                                            'cyan' => 'calendar',
                                            'yellow' => 'plane',
                                            'teal' => 'activity',
                                            'indigo' => 'home',
                                            'red' => 'credit-card',
                                            'rose' => 'heart',
                                            default => 'settings'
                                        };
                                        $badgeClass = match (strtolower($template->badge)) {
                                            'pro' => 'bg-violet-100 text-violet-700',
                                            'business', 'smart-admission' => 'bg-amber-100 text-amber-700',
                                            default => 'bg-slate-100 text-slate-600'
                                        };
                                    @endphp
                                    <div class="relative border rounded-xl p-3.5 flex flex-col gap-2 transition-all duration-200"
                                        x-show="showAll || {{ $index < 6 ? 'true' : 'false' }}" :class="activeId === {{ $template->id }} 
                                                         ? 'border-emerald-400 bg-emerald-50/50 shadow-sm' 
                                                         : ({{ $template->is_accessible ? 'true' : 'false' }} 
                                                            ? 'border-slate-200 bg-white hover:border-emerald-300 hover:shadow-sm' 
                                                            : 'border-slate-100 bg-slate-50 opacity-60 cursor-not-allowed')">

                                        {{-- Active Pill --}}
                                        <span x-show="activeId === {{ $template->id }}"
                                            class="absolute top-2 right-2 text-[9px] font-bold bg-emerald-500 text-white px-1.5 py-0.5 rounded-full animate-fadeIn"
                                            x-cloak>
                                            ACTIVE
                                        </span>

                                        <!-- Card header -->
                                        <div class="flex items-start gap-2.5">
                                            <div
                                                class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 {{ $colorClass }}">
                                                <i data-lucide="{{ $lucideIcon }}" class="w-4 h-4"></i>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-semibold text-slate-800 leading-tight">{{ $template->name }}
                                                </p>
                                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2 leading-snug">
                                                    {{ $template->description }}</p>
                                            </div>
                                        </div>

                                        <!-- Badges -->
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span
                                                class="text-[10px] font-medium px-1.5 py-0.5 rounded-full {{ $badgeClass }}">{{ $template->badge }}</span>
                                            <span
                                                class="text-[10px] font-medium px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-500 capitalize">{{ strtolower($template->category) }}</span>
                                            <span
                                                class="text-[10px] font-medium px-1.5 py-0.5 rounded-full {{ !$template->is_accessible && $template->prompt_length > $limits['prompt_max'] && $limits['prompt_max'] !== 999999 ? 'bg-red-50 text-red-600 border border-red-100 font-semibold' : 'bg-slate-100 text-slate-500' }}">
                                                {{ $template->prompt_length }} huruf
                                            </span>
                                        </div>

                                        <!-- Action buttons -->
                                        <div class="flex items-center gap-1.5 mt-auto pt-2 border-t border-slate-50">
                                            <button type="button"
                                                @click="previewTemplate = { name: {{ json_encode($template->name) }}, description: {{ json_encode($template->description) }}, prompt: {{ json_encode($template->prompt) }}, prompt_length: {{ $template->prompt_length }}, is_accessible: {{ $template->is_accessible ? 'true' : 'false' }}, badge: {{ json_encode($template->badge) }}, color_class: {{ json_encode($colorClass) }}, icon: {{ json_encode($lucideIcon) }} }"
                                                class="flex-1 py-1.5 text-[11px] font-semibold border border-slate-200 rounded-md text-slate-600 hover:bg-slate-50 transition flex items-center justify-center gap-1">
                                                <i data-lucide="eye" class="w-3 h-3"></i> Preview
                                            </button>
                                            @if($template->is_accessible)
                                                <button type="button"
                                                    @click="activeId = {{ $template->id }}; selectTemplate({{ json_encode($template->prompt) }})"
                                                    class="flex-1 py-1.5 text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-500 text-white rounded-md transition flex items-center justify-center gap-1">
                                                    <i data-lucide="check" class="w-3 h-3"></i> Gunakan
                                                </button>
                                            @else
                                                <button type="button" disabled
                                                    class="flex-1 py-1.5 text-[11px] font-semibold bg-slate-100 text-slate-400 rounded-md flex items-center justify-center gap-1 cursor-not-allowed">
                                                    <i data-lucide="lock" class="w-3 h-3"></i>
                                                    <span
                                                        class="text-[10px]">{{ $template->prompt_length > $limits['prompt_max'] && $limits['prompt_max'] !== 999999 ? 'Limit Huruf' : $template->badge . ' only' }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        {{-- Toggle Show All button --}}
                        @if(count($templates) > 6)
                            <button type="button" @click="showAll = !showAll"
                                class="w-full py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold rounded-xl transition duration-150 border border-emerald-100 text-center">
                                <span
                                    x-text="showAll ? 'Tampilkan Lebih Sedikit' : 'View All ({{ count($templates) - 1 }} templates)'"></span>
                            </button>
                        @endif

                        {{-- Hidden template select to maintain original logic --}}
                        <input type="hidden" name="template_id" :value="activeId">

                        <!-- Preview Modal -->
                        <div x-show="previewTemplate !== null" x-cloak
                            class="fixed inset-0 z-50 flex items-center justify-center p-4"
                            @keydown.escape.window="previewTemplate = null" style="display: none;">
                            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="previewTemplate = null">
                            </div>
                            <div
                                class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden border border-slate-100 animate-scaleUp">
                                <div class="flex items-start justify-between p-5 border-b border-slate-100 shrink-0">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                                            :class="previewTemplate?.color_class">
                                            <i :data-lucide="previewTemplate?.icon || 'settings'" class="w-4 h-4"></i>
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-slate-900 text-base" x-text="previewTemplate?.name">
                                            </h3>
                                            <p class="text-xs text-slate-500 mt-0.5" x-text="previewTemplate?.description">
                                            </p>
                                        </div>
                                    </div>
                                    <button type="button" @click="previewTemplate = null"
                                        class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-700 transition">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <div class="flex-1 overflow-y-auto p-5">
                                    <label
                                        class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-2">System
                                        Prompt
                                        Preview (<span x-text="previewTemplate?.prompt_length"></span> huruf)</label>
                                    <pre class="text-sm text-slate-700 whitespace-pre-wrap font-sans leading-relaxed bg-slate-50 border border-slate-200 rounded-lg p-4 min-h-[120px]"
                                        x-text="previewTemplate?.prompt"></pre>
                                </div>
                                <div class="p-4 border-t border-slate-100 shrink-0 flex justify-end gap-2">
                                    <button type="button" @click="previewTemplate = null"
                                        class="px-4 py-2 text-xs font-semibold border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 transition">Tutup</button>
                                    <template x-if="previewTemplate && previewTemplate.is_accessible">
                                        <button type="button"
                                            @click="selectTemplate(previewTemplate.prompt); previewTemplate = null"
                                            class="px-4 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg transition flex items-center gap-1.5">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i> Gunakan Template Ini
                                        </button>
                                    </template>
                                    <template x-if="previewTemplate && !previewTemplate.is_accessible">
                                        <div
                                            class="px-4 py-2 text-xs font-bold bg-slate-100 text-slate-400 rounded-lg flex items-center gap-1.5">
                                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                            <span
                                                x-text="previewTemplate.prompt_length > {{ $limits['prompt_max'] }} && {{ $limits['prompt_max'] }} !== 999999 ? 'Melebihi Limit Huruf Paket' : 'Upgrade ke ' + previewTemplate.badge"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- AI Instructions --}}
                    <div class="space-y-2">
                        <div class="flex justify-between items-center">
                            <label for="ai_instruction"
                                class="block text-xs font-bold text-slate-700 uppercase tracking-wider">SYSTEM PROMPT (edit
                                bebas setelah pilih template)</label>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"><span
                                    id="char-count">0</span> / {{ $limits['prompt_max'] }}</span>
                        </div>
                        <textarea name="ai_instruction" id="ai_instruction" rows="8" required
                            maxlength="{{ $limits['prompt_max'] }}"
                            placeholder="Pilih template di atas atau tulis system prompt Anda sendiri..."
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none resize-none leading-relaxed"></textarea>
                        <p class="text-[10px] text-slate-400 font-medium">Beri tahu AI bagaimana menyusun pesan follow up,
                            gaya bahasa, penawaran khusus, atau materi promosi.</p>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex items-center justify-between border-t border-slate-100 pt-6">
                        <button type="button" onclick="generatePreview()" id="preview-btn"
                            class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2">
                            <i data-lucide="sparkles" class="w-4 h-4 text-emerald-600"></i>
                            Simulasikan Hasil AI
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2 shadow-md shadow-emerald-600/10">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            Buat Campaign
                        </button>
                    </div>
                </form>
            </div>

            {{-- Right Sidebar --}}
            <div class="space-y-6 lg:sticky lg:top-6 self-start">
                {{-- Simple Guide Card --}}
                <div
                    class="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-3xl p-6 shadow-md border border-slate-700/30 space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-700/50 pb-3">
                        <i data-lucide="help-circle" class="w-4 h-4 text-emerald-400"></i>
                        <span class="text-xs font-bold uppercase tracking-wider">Cara Kerja Follow Up AI</span>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-1">
                            <span
                                class="px-2 py-0.5 bg-emerald-500/20 text-emerald-300 text-[9px] font-extrabold rounded-md uppercase tracking-wider">Sekali
                                Saja</span>
                            <p class="text-[10px] text-slate-300 leading-relaxed font-medium">Cocok untuk bisnis yang hanya
                                ingin mengingatkan pelanggan 1 kali.</p>
                        </div>

                        <div class="space-y-1">
                            <span
                                class="px-2 py-0.5 bg-emerald-500/20 text-emerald-300 text-[9px] font-extrabold rounded-md uppercase tracking-wider">Sampai
                                Dibalas</span>
                            <p class="text-[10px] text-slate-300 leading-relaxed font-medium">Cocok untuk penjualan dan
                                pendaftaran yang membutuhkan beberapa pengingat.</p>
                        </div>

                        <div class="space-y-1">
                            <span
                                class="px-2 py-0.5 bg-emerald-500/20 text-emerald-300 text-[9px] font-extrabold rounded-md uppercase tracking-wider">Setiap
                                Kali Pelanggan Diam</span>
                            <p class="text-[10px] text-slate-300 leading-relaxed font-medium">Cocok untuk proses penjualan
                                panjang yang membutuhkan tindak lanjut berulang.</p>
                        </div>
                    </div>
                </div>

                {{-- Preview Box --}}
                <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col space-y-4">
                    <div
                        class="flex items-center gap-2 text-slate-800 font-extrabold text-sm border-b border-slate-50 pb-3">
                        <i data-lucide="eye" class="w-4 h-4 text-emerald-600"></i>
                        <span>Simulator Preview</span>
                    </div>

                    <p class="text-xs text-slate-400 font-medium leading-relaxed">Preview pesan follow-up yang akan dibuat
                        AI menggunakan instruksi Anda, dengan mensimulasikan riwayat chat Budi Santoso.</p>

                    {{-- Simulated chat bubble --}}
                    <div
                        class="bg-slate-50 border border-slate-100 rounded-2xl p-4 space-y-4 flex-1 overflow-y-auto max-h-72">
                        <div class="text-[10px] font-bold text-slate-400 text-center uppercase tracking-widest my-1">Riwayat
                            Chat</div>

                        <div class="flex flex-col gap-2.5">
                            <div
                                class="self-start bg-slate-200/60 text-slate-800 px-3 py-2 rounded-2xl rounded-tl-none text-xs max-w-[80%] font-medium">
                                Halo, berapa harga Paket Pro nexabot?
                            </div>
                            <div
                                class="self-end bg-emerald-600 text-white px-3 py-2 rounded-2xl rounded-tr-none text-xs max-w-[80%] font-medium">
                                Halo Kak Budi! Paket Pro NexaBot seharga Rp99.000/bulan dengan fitur lengkap AI, WA
                                Automation, dan Data AI.
                            </div>
                            <div
                                class="self-start bg-slate-200/60 text-slate-800 px-3 py-2 rounded-2xl rounded-tl-none text-xs max-w-[80%] font-medium">
                                Apakah bisa dicoba gratis?
                            </div>
                            <div
                                class="self-end bg-emerald-600 text-white px-3 py-2 rounded-2xl rounded-tr-none text-xs max-w-[80%] font-medium text-right">
                                Tentu bisa Kak! Silakan daftar akun dan aktifkan paket Basic gratis untuk mencoba fitur WA
                                automation dasar.
                            </div>
                        </div>

                        {{-- Generated preview response --}}
                        <div id="ai-response-container" class="hidden border-t border-slate-200/80 pt-4 mt-2">
                            <div
                                class="text-[10px] font-bold text-slate-400 text-center uppercase tracking-widest my-1 mb-2">
                                Simulasi Pesan Follow-Up</div>
                            <div class="self-end bg-blue-600 text-white px-3 py-2.5 rounded-2xl rounded-tr-none text-xs max-w-[85%] font-medium leading-relaxed ml-auto shadow-sm"
                                id="ai-response-text">
                                ...
                            </div>
                        </div>
                    </div>

                    <div id="loading-preview"
                        class="hidden py-4 text-center text-xs text-slate-400 font-semibold flex items-center justify-center gap-2">
                        <div class="w-4 h-4 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin">
                        </div>
                        Menghubungi AI Engine...
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        const instructionField = document.getElementById('ai_instruction');
        const charCount = document.getElementById('char-count');

        function selectTemplate(prompt) {
            if (instructionField) {
                instructionField.value = prompt;
                charCount.textContent = prompt.length;
            }
        }

        instructionField.addEventListener('input', function () {
            charCount.textContent = this.value.length;
        });

        function generatePreview() {
            const instruction = instructionField.value.trim();
            if (!instruction) {
                alert('Harap isi instruksi AI terlebih dahulu.');
                return;
            }

            const previewBtn = document.getElementById('preview-btn');
            const loading = document.getElementById('loading-preview');
            const responseContainer = document.getElementById('ai-response-container');
            const responseText = document.getElementById('ai-response-text');

            previewBtn.disabled = true;
            loading.classList.remove('hidden');
            responseContainer.classList.add('hidden');

            fetch('/dashboard/follow-up/preview', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    ai_instruction: instruction
                })
            })
                .then(response => response.json())
                .then(data => {
                    previewBtn.disabled = false;
                    loading.classList.add('hidden');
                    if (data.success) {
                        responseText.textContent = data.message;
                        responseContainer.classList.remove('hidden');
                    } else {
                        alert('Gagal menghasilkan preview.');
                    }
                })
                .catch(error => {
                    console.error('Error generating preview:', error);
                    previewBtn.disabled = false;
                    loading.classList.add('hidden');
                    alert('Terjadi kesalahan sistem.');
                });
        }
    </script>
@endsection