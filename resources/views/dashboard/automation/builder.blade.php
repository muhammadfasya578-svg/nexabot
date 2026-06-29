@extends('dashboard.layout')

@section('title', 'Otomatisasi Bisnis: ' . $automation->name)
@section('page_title', 'Otomatisasi')
@section('content')
    <div class="min-h-screen bg-slate-50 p-6 md:p-8 -m-6 md:-m-8 pb-12 space-y-6 animate-fadeIn text-slate-800"
        x-data="workflowBuilder()">
        <!-- Topbar -->
        <div
            class="flex flex-col md:flex-row md:items-center md:justify-between bg-white border border-slate-100 p-5 rounded-3xl shadow-sm gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard.automation.index') }}"
                    class="p-2 hover:bg-slate-50 border border-slate-100 rounded-2xl transition">
                    <i data-lucide="arrow-left" class="w-4 h-4 text-slate-400"></i>
                </a>
                <div>
                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Aturan Otomatis</span>
                    <h1 class="text-base font-extrabold text-slate-900 leading-tight">{{ $automation->name }}</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <!-- Active Toggle Status Form -->
                <form action="{{ route('dashboard.automation.toggle', $automation->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-slate-50 border border-slate-100 hover:bg-slate-100 text-slate-700 rounded-2xl font-bold text-xs transition">
                        <span
                            class="w-2 h-2 rounded-full {{ $automation->status === 'active' ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                        {{ $automation->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                </form>

                <button type="button" @click="saveWorkflow()" :disabled="saving"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-emerald-500 hover:bg-emerald-600 disabled:bg-slate-100 disabled:text-slate-400 text-white rounded-2xl font-bold text-xs transition shadow-md shadow-emerald-500/10">
                    <i data-lucide="save" class="w-4 h-4" x-show="!saving"></i>
                    <span class="w-4 h-4 border-2 border-slate-400 border-t-white rounded-full animate-spin"
                        x-show="saving"></span>
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Aturan'"></span>
                </button>
            </div>
        </div>

        <!-- Alert status -->
        <template x-if="message.text">
            <div :class="message.type === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-100'"
                class="p-4 border rounded-2xl flex items-center justify-between text-xs font-bold transition">
                <span x-text="message.text"></span>
                <button @click="message.text = ''" class="hover:opacity-85"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
        </template>

        <!-- Business Explanation Helper Box -->
        <div
            class="bg-gradient-to-r from-emerald-500 to-teal-600 rounded-3xl p-6 text-white shadow-sm relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/10 rounded-full blur-2xl"></div>
            <div class="absolute -left-10 -top-10 w-40 h-40 bg-emerald-400/20 rounded-full blur-2xl"></div>
            <div class="relative z-10 space-y-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="help-circle" class="w-4 h-4"></i>
                        <h3 class="text-xs font-bold tracking-wider uppercase">Panduan Mengatur Otomatisasi</h3>
                    </div>
                    <button type="button" @click="$el.closest('.relative').remove()"
                        class="text-white/80 hover:text-white transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <p class="text-white/95 text-xs font-medium max-w-2xl leading-relaxed">
                    Atur aturan otomatisasi bisnis Anda dengan pola kalimat sederhana:
                    <strong class="text-emerald-100">JIKA TERJADI</strong> pemicu pesan masuk atau pelanggan baru,
                    <strong class="text-emerald-100">DAN MEMENUHI SYARAT</strong> (seperti kata kunci spesifik),
                    <strong class="text-emerald-100">MAKA LAKUKAN</strong> tindakan seperti kirim balasan otomatis, tunda
                    proses, simpan data, atau teruskan ke aplikasi lain.
                </p>
            </div>
        </div>

        <!-- Template Cepat Collapsible Grid -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm space-y-4" x-data="{ open: false }">
            <div class="flex items-center justify-between cursor-pointer" @click="open = !open">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="layout-template" class="w-5 h-5 text-emerald-500"></i>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-800">Gunakan Aturan Siap Pakai (Template Cepat)</h3>
                        <p class="text-slate-400 text-[10px] mt-0.5 font-medium">Klik untuk memilih template otomatisasi
                            siap pakai untuk berbagai bidang bisnis.</p>
                    </div>
                </div>
                <button type="button" class="p-1 hover:bg-slate-50 rounded-lg text-slate-400 transition">
                    <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200"
                        :class="open ? 'rotate-180' : ''"></i>
                </button>
            </div>

            <div x-show="open" style="display: none;"
                class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 pt-4 border-t border-slate-50"
                x-transition>
                <template x-for="tmpl in templates" :key="tmpl.id">
                    <div @click="applyTemplate(tmpl)"
                        class="bg-slate-50 border border-slate-100 hover:border-emerald-200 p-4 rounded-2xl cursor-pointer hover:bg-white hover:shadow-md transition duration-200 flex flex-col justify-between space-y-3 group">
                        <div class="space-y-1.5">
                            <div
                                class="w-8 h-8 bg-white text-slate-400 group-hover:bg-emerald-50 group-hover:text-emerald-500 rounded-xl flex items-center justify-center transition shrink-0 shadow-sm border border-slate-100">
                                <i :data-lucide="tmpl.icon || 'zap'" class="w-4 h-4"></i>
                            </div>
                            <h4 class="text-xs font-bold text-slate-800 group-hover:text-emerald-600 transition"
                                x-text="tmpl.title"></h4>
                            <p class="text-[9px] text-slate-400 font-medium leading-normal" x-text="tmpl.description"></p>
                        </div>
                        <span class="text-[8.5px] font-bold text-emerald-600">
                            Gunakan Template &rarr;
                        </span>
                    </div>
                </template>
            </div>
        </div>

        <!-- Mode Toggle Tabs -->
        <div class="flex border border-slate-100 bg-white p-1.5 rounded-2xl shadow-sm max-w-sm">
            <button type="button" @click="mode = 'simple'"
                :class="mode === 'simple' ? 'bg-emerald-500 text-white shadow-sm shadow-emerald-500/10' : 'hover:bg-slate-50 text-slate-600'"
                class="flex-1 py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                <i data-lucide="zap" class="w-4 h-4"></i>
                <span>Mode Sederhana</span>
            </button>
            <button type="button" @click="mode = 'advanced'"
                :class="mode === 'advanced' ? 'bg-emerald-500 text-white shadow-sm shadow-emerald-500/10' : 'hover:bg-slate-50 text-slate-600'"
                class="flex-1 py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                <i data-lucide="git-branch" class="w-4 h-4"></i>
                <span>Mode Lanjutan</span>
            </button>
        </div>

        <!-- MODE SEDERHANA VIEW -->
        <div x-show="mode === 'simple'" class="space-y-6 animate-fadeIn" style="display: none;">
            <!-- JIKA TERJADI (Pemicu) -->
            <div class="bg-white border border-slate-100 p-6 rounded-3xl shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-7 h-7 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xs">1</span>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">JIKA TERJADI (Pemicu)
                            </h3>
                            <p class="text-slate-400 text-[10px] mt-0.5 font-medium">Langkah awal yang memulai aturan
                                otomatisasi ini.</p>
                        </div>
                    </div>
                    <template x-if="trigger.type">
                        <button type="button" @click="trigger.type = ''; trigger.name = ''; trigger.config = {}"
                            class="text-xs text-rose-500 font-bold hover:underline">Ubah Pemicu</button>
                    </template>
                </div>

                <!-- Selection if no trigger -->
                <div x-show="!trigger.type" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <button type="button" @click="setTrigger('message_received', 'Pelanggan Mengirim Pesan')"
                        class="flex items-center gap-3.5 p-4 bg-slate-50 hover:bg-slate-100 hover:border-emerald-250 border border-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full group">
                        <span
                            class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 group-hover:bg-emerald-100">
                            <i data-lucide="message-square" class="w-5 h-5"></i>
                        </span>
                        <div>
                            <span class="block font-extrabold">Pelanggan Mengirim Pesan</span>
                            <span class="block text-[10px] text-slate-400 font-medium mt-0.5">Berjalan setiap ada pesan
                                WhatsApp masuk.</span>
                        </div>
                    </button>
                    <button type="button" @click="setTrigger('contact_created', 'Ada Pelanggan Baru')"
                        class="flex items-center gap-3.5 p-4 bg-slate-50 hover:bg-slate-100 hover:border-emerald-250 border border-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full group">
                        <span
                            class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 group-hover:bg-blue-100">
                            <i data-lucide="user-plus" class="w-5 h-5"></i>
                        </span>
                        <div>
                            <span class="block font-extrabold">Ada Pelanggan Baru</span>
                            <span class="block text-[10px] text-slate-400 font-medium mt-0.5">Berjalan saat pelanggan
                                pertama kali menghubungi Anda.</span>
                        </div>
                    </button>
                </div>

                <!-- Active Trigger Details -->
                <div x-show="trigger.type" class="p-4 bg-slate-50 rounded-2xl border border-slate-100 space-y-2">
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500"></i>
                        <span class="text-xs font-bold text-slate-700" x-text="trigger.name"></span>
                    </div>
                    <p class="text-[10px] text-slate-400 font-medium" x-show="trigger.type === 'message_received'">Setiap
                        chat WhatsApp masuk ke sistem Anda akan dianalisis dan diteruskan.</p>
                    <p class="text-[10px] text-slate-400 font-medium" x-show="trigger.type === 'contact_created'">Aturan ini
                        akan terpicu jika ada kontak baru disimpan ke database CRM.</p>
                </div>
            </div>

            <!-- Direction arrow -->
            <div class="flex justify-center">
                <div class="h-6 w-0.5 bg-slate-200"></div>
            </div>

            <!-- DAN MEMENUHI SYARAT (Syarat Tambahan) -->
            <div class="bg-white border border-slate-100 p-6 rounded-3xl shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-7 h-7 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-xs">2</span>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">DAN MEMENUHI SYARAT
                                (Syarat Tambahan - Opsional)</h3>
                            <p class="text-slate-400 text-[10px] mt-0.5 font-medium">Batasi aturan otomatisasi hanya
                                berjalan jika kondisi di bawah ini terpenuhi.</p>
                        </div>
                    </div>

                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                            class="text-xs text-emerald-600 font-bold hover:underline flex items-center gap-1">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Syarat</span>
                        </button>
                        <div x-show="open" @click.away="open = false"
                            class="absolute right-0 mt-2 bg-white border border-slate-150 rounded-2xl shadow-xl w-60 p-2 z-50 space-y-1"
                            style="display: none;">
                            <button type="button"
                                @click="addStep('contains_text', 'Pesan Mengandung Kata Tertentu'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-750 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><i
                                        data-lucide="filter" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Pesan Mengandung Kata</span>
                                    <span class="block text-[8px] text-slate-400 font-medium">Filter kata kunci pesan</span>
                                </div>
                            </button>
                            <button type="button" @click="addStep('has_tag', 'Pelanggan Memiliki Label'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-750 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0"><i
                                        data-lucide="tag" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Pelanggan Memiliki Label</span>
                                    <span class="block text-[8px] text-slate-400 font-medium">Filter label kontak</span>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Conditions List -->
                <div class="space-y-4">
                    <div x-show="steps.filter(s => ['contains_text', 'has_tag'].includes(s.type)).length === 0"
                        class="p-4 bg-slate-50/50 border border-dashed border-slate-200 rounded-2xl text-center">
                        <p class="text-xs font-medium text-slate-400">Aturan ini akan selalu berjalan untuk semua pemicu
                            (Tanpa Syarat Tambahan).</p>
                    </div>

                    <template x-for="(step, index) in steps" :key="step.id">
                        <template x-if="['contains_text', 'has_tag'].includes(step.type)">
                            <div class="p-5 bg-slate-50 border border-slate-150 rounded-2xl relative space-y-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full font-bold text-[9px]">Syarat</span>
                                        <h4 class="text-xs font-bold text-slate-800" x-text="step.name"></h4>
                                    </div>
                                    <button type="button" @click="removeStep(steps.indexOf(step))"
                                        class="text-slate-400 hover:text-rose-500 transition">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>

                                <div class="pt-3 border-t border-slate-200/50 text-xs text-slate-655">
                                    <template x-if="step.type === 'contains_text'">
                                        <div class="space-y-2">
                                            <label
                                                class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Kata
                                                Kunci (pisahkan dengan koma jika lebih dari satu)</label>
                                            <input type="text" x-model="step.config.keyword"
                                                placeholder="Contoh: daftar, minat, tanya"
                                                class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold focus:outline-none focus:border-emerald-500">
                                        </div>
                                    </template>
                                    <template x-if="step.type === 'has_tag'">
                                        <div class="space-y-2">
                                            <label
                                                class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Pilih
                                                Label Kontak</label>
                                            <select x-model="step.config.tag"
                                                class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold focus:outline-none focus:border-emerald-500">
                                                <option value="">-- Pilih Label Kontak --</option>
                                                @foreach($tags as $t)
                                                    <option value="{{ $t->name }}">{{ $t->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </template>
                </div>
            </div>

            <!-- Direction arrow -->
            <div class="flex justify-center">
                <div class="h-6 w-0.5 bg-slate-200"></div>
            </div>

            <!-- MAKA LAKUKAN (Tindakan Aksi) -->
            <div class="bg-white border border-slate-100 p-6 rounded-3xl shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-7 h-7 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xs">3</span>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">MAKA LAKUKAN
                                (Tindakan Aksi)</h3>
                            <p class="text-slate-400 text-[10px] mt-0.5 font-medium">Daftar tindakan yang akan dijalankan
                                berurutan.</p>
                        </div>
                    </div>

                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                            class="text-xs text-emerald-600 font-bold hover:underline flex items-center gap-1">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Tindakan</span>
                        </button>
                        <div x-show="open" @click.away="open = false"
                            class="absolute right-0 mt-2 bg-white border border-slate-150 rounded-2xl shadow-xl w-60 p-2 z-50 space-y-1"
                            style="display: none;">
                            <button type="button" @click="addStep('send_message', 'Kirim Pesan WhatsApp'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0"><i
                                        data-lucide="send" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Kirim Pesan WhatsApp</span>
                                    <span class="block text-[8px] text-slate-400 font-medium font-normal">Kirim balasan chat
                                        WA</span>
                                </div>
                            </button>
                            <button type="button" @click="addStep('generate_ai_reply', 'Biarkan AI Membalas'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-purple-500 text-white flex items-center justify-center shrink-0"><i
                                        data-lucide="cpu" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Biarkan AI Membalas</span>
                                    <span class="block text-[8px] text-slate-400 font-medium font-normal">Ciptakan balasan
                                        otomatis Gemini AI</span>
                                </div>
                            </button>
                            <button type="button" @click="addStep('delay', 'Tunggu Sebelum Lanjut'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-sky-500 text-white flex items-center justify-center shrink-0"><i
                                        data-lucide="clock" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Tunggu Sebelum Lanjut</span>
                                    <span class="block text-[8px] text-slate-400 font-medium font-normal">Beri jeda tunda
                                        waktu</span>
                                </div>
                            </button>
                            <button type="button" @click="addStep('add_tag', 'Tambahkan Label Pelanggan'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-amber-500 text-white flex items-center justify-center shrink-0"><i
                                        data-lucide="tag" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Tambahkan Label Pelanggan</span>
                                    <span class="block text-[8px] text-slate-400 font-medium font-normal">Kategorikan dengan
                                        label kontak</span>
                                </div>
                            </button>
                            <button type="button" @click="addStep('sheets_write', 'Simpan ke Data Tersimpan'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-teal-500 text-white flex items-center justify-center shrink-0"><i
                                        data-lucide="database" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Simpan ke Data Tersimpan</span>
                                    <span class="block text-[8px] text-slate-400 font-medium font-normal">Tulis ke database
                                        NexaBot</span>
                                </div>
                            </button>
                            <button type="button" @click="addStep('webhook', 'Kirim Data ke Aplikasi Lain'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-slate-700 text-white flex items-center justify-center shrink-0"><i
                                        data-lucide="globe" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Kirim Data ke Aplikasi Lain</span>
                                    <span class="block text-[8px] text-slate-400 font-medium font-normal">Webhook ke API
                                        luar</span>
                                </div>
                            </button>
                            <button type="button" @click="addStep('wait_reply', 'Tunggu Balasan Pelanggan'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-indigo-500 text-white flex items-center justify-center shrink-0"><i
                                        data-lucide="clock" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Tunggu Balasan Pelanggan</span>
                                    <span class="block text-[8px] text-slate-400 font-medium font-normal">Jeda alur sampai pelanggan membalas chat</span>
                                </div>
                            </button>
                            <button type="button" @click="addStep('notify_admin', 'Kirim Notifikasi Admin'); open = false"
                                class="w-full text-left p-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-rose-500 text-white flex items-center justify-center shrink-0"><i
                                        data-lucide="bell" class="w-3 h-3"></i></span>
                                <div>
                                    <span>Kirim Notifikasi Admin</span>
                                    <span class="block text-[8px] text-slate-400 font-medium font-normal">Kirim notifikasi ke Dashboard/WA/Email</span>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Actions List -->
                <div class="space-y-4">
                    <div x-show="steps.filter(s => !['contains_text', 'has_tag'].includes(s.type)).length === 0"
                        class="p-4 bg-slate-50/50 border border-dashed border-slate-200 rounded-2xl text-center">
                        <p class="text-xs font-medium text-slate-400">Belum ada tindakan yang ditambahkan. Gunakan menu "+
                            Tambah Tindakan".</p>
                    </div>

                    <template x-for="(step, index) in steps" :key="step.id">
                        <template x-if="!['contains_text', 'has_tag'].includes(step.type)">
                            <div class="p-5 bg-slate-50 border border-slate-150 rounded-2xl relative space-y-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="px-2.5 py-0.5 bg-emerald-100 text-emerald-700 rounded-full font-bold text-[9px]"
                                            x-text="'Langkah ' + (steps.filter((s, idx) => idx <= steps.indexOf(step) && !['contains_text', 'has_tag'].includes(s.type)).length)"></span>
                                        <h4 class="text-xs font-bold text-slate-800" x-text="step.name"></h4>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                            @click="if (steps.indexOf(step) > 0) moveStep(steps.indexOf(step), steps.indexOf(step) - 1)"
                                            :disabled="steps.indexOf(step) === 0"
                                            class="p-1 hover:bg-slate-200 rounded text-slate-400 disabled:opacity-30"><i
                                                data-lucide="chevron-up" class="w-4 h-4"></i></button>
                                        <button type="button"
                                            @click="if (steps.indexOf(step) < steps.length - 1) moveStep(steps.indexOf(step), steps.indexOf(step) + 1)"
                                            :disabled="steps.indexOf(step) === steps.length - 1"
                                            class="p-1 hover:bg-slate-200 rounded text-slate-400 disabled:opacity-30"><i
                                                data-lucide="chevron-down" class="w-4 h-4"></i></button>
                                        <button type="button" @click="removeStep(steps.indexOf(step))"
                                            class="text-slate-400 hover:text-rose-500 transition ml-1">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-200/50 text-xs text-slate-650">
                                    <!-- Send Message Config -->
                                    <template x-if="step.type === 'send_message'">
                                        <div class="space-y-3">
                                            <div>
                                                <label
                                                    class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Kirim
                                                    Melalui Device</label>
                                                <select x-model="step.config.device_id"
                                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold focus:outline-none">
                                                    <option value="">-- Gunakan Device Penerima --</option>
                                                    @foreach($devices as $d)
                                                        <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->phone_number }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <div class="flex justify-between items-center mb-1">
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Isi
                                                        Pesan WhatsApp</label>
                                                    <span class="text-[8.5px] text-slate-400">💡 Gunakan: @name, @phone, @my-phone,
                                                        @ai_reply</span>
                                                </div>
                                                <textarea x-model="step.config.message" rows="3"
                                                    placeholder="Halo @name, terima kasih..."
                                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-medium focus:outline-none focus:border-emerald-500"></textarea>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Generate AI Reply Config -->
                                    <template x-if="step.type === 'generate_ai_reply'">
                                        <div class="space-y-3">
                                            <div class="bg-white hover:bg-slate-50 p-3.5 rounded-2xl border border-slate-200 transition">
                                                <label class="flex items-center gap-3 cursor-pointer">
                                                    <input type="checkbox" x-model="step.config.use_main_ai" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 h-4.5 w-4.5">
                                                    <div class="flex flex-col">
                                                        <span class="text-xs font-bold text-slate-700">Gunakan Pengaturan AI Utama</span>
                                                        <span class="text-[9px] text-slate-400 mt-0.5">Aktifkan untuk menyelaraskan system prompt & dokumen data AI dari menu Pengaturan AI.</span>
                                                    </div>
                                                </label>
                                            </div>

                                            <div x-show="!step.config.use_main_ai">
                                                <label
                                                    class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Panduan
                                                    Balasan AI (System Prompt)</label>
                                                <textarea x-model="step.config.system_prompt" rows="3"
                                                    placeholder="Contoh: Anda adalah asisten toko online. Jawab ramah pertanyaan tentang stok dan harga..."
                                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-medium focus:outline-none focus:border-emerald-500"></textarea>
                                            </div>

                                            <div x-show="step.config.use_main_ai" class="p-3 bg-emerald-50/50 rounded-2xl border border-emerald-100/50 flex items-start gap-2.5" style="display: none;">
                                                <svg class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <div>
                                                    <p class="text-xs font-bold text-emerald-800">Menggunakan AI Utama</p>
                                                    <p class="text-slate-500 text-[10px] mt-0.5 leading-relaxed">System prompt, database dokumen (Knowledge Base), dan parameter kreativitas akan sepenuhnya mengikuti konfigurasi global di menu Pengaturan AI Utama.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Delay Config -->
                                    <template x-if="step.type === 'delay'">
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label
                                                    class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Tunggu
                                                    Selama (Detik)</label>
                                                <input type="number" x-model="step.config.delay_seconds" min="5" max="86400"
                                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-bold focus:outline-none">
                                            </div>
                                            <div class="flex items-end">
                                                <span class="text-[10px] text-slate-400 font-medium pb-2">Memberi jeda tunda
                                                    waktu.</span>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Add Tag Config -->
                                    <template x-if="step.type === 'add_tag'">
                                        <div>
                                            <label
                                                class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Nama
                                                Label Pelanggan</label>
                                            <input type="text" x-model="step.config.tag"
                                                placeholder="Contoh: Pelanggan Setia"
                                                class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-bold focus:outline-none">
                                        </div>
                                    </template>

                                    <!-- Sheets Write Config -->
                                    <template x-if="step.type === 'sheets_write'">
                                        <div class="space-y-3"
                                            x-data="{ isNewSheetSmp: step.config.sheet_name ? !existingSheets.includes(step.config.sheet_name) : false }">
                                            <div class="flex justify-between items-center">
                                                <label
                                                    class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Pilih
                                                    Data Tersimpan</label>
                                                <button type="button"
                                                    @click="isNewSheetSmp = !isNewSheetSmp; step.config.sheet_name = ''; step.config.columns = [];"
                                                    class="text-[9px] text-emerald-600 font-bold hover:underline">
                                                    <span x-show="!isNewSheetSmp">+ Buat Baru</span>
                                                    <span x-show="isNewSheetSmp" style="display: none;">&larr; Pilih
                                                        Eksisting</span>
                                                </button>
                                            </div>

                                            <div x-show="!isNewSheetSmp">
                                                <select x-model="step.config.sheet_name" @change="onSheetNameChange(step)"
                                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-850 focus:outline-none">
                                                    <option value="">-- Pilih Nama Data --</option>
                                                    @foreach($mockSheets as $s)
                                                        <option value="{{ $s->name }}">{{ $s->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div x-show="isNewSheetSmp" style="display: none;">
                                                <input type="text" x-model="step.config.sheet_name"
                                                    placeholder="Contoh: Log Pendaftaran"
                                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-bold focus:outline-none">
                                            </div>

                                            <div x-show="isNewSheetSmp || step.config.sheet_name">
                                                <div class="flex justify-between items-center mb-1.5">
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Struktur
                                                        Kolom & Nilai</label>
                                                    <button type="button"
                                                        @click="step.config.columns = step.config.columns || []; step.config.columns.push({key: '', value: ''})"
                                                        class="text-[9px] text-emerald-600 font-bold hover:underline">+
                                                        Tambah Kolom</button>
                                                </div>
                                                <div class="space-y-2">
                                                    <template x-for="(col, colIdx) in (step.config.columns || [])"
                                                        :key="colIdx">
                                                        <div class="flex items-center gap-2">
                                                            <input type="text" x-model="col.key" placeholder="Kolom (Nama)"
                                                                class="flex-1 bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none">
                                                            <input type="text" x-model="col.value"
                                                                placeholder="Nilai (@{{name}})"
                                                                class="flex-1 bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none">
                                                            <button type="button"
                                                                @click="step.config.columns.splice(colIdx, 1)"
                                                                class="text-rose-500"><i data-lucide="trash"
                                                                    class="w-4 h-4"></i></button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Webhook Config -->
                                    <template x-if="step.type === 'webhook'">
                                        <div class="space-y-3">
                                            <div class="grid grid-cols-3 gap-2">
                                                <div>
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Metode</label>
                                                    <select x-model="step.config.method"
                                                        class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs font-bold focus:outline-none">
                                                        <option value="POST">POST</option>
                                                        <option value="GET">GET</option>
                                                    </select>
                                                </div>
                                                <div class="col-span-2">
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">URL
                                                        Aplikasi Target</label>
                                                    <input type="url" x-model="step.config.url"
                                                        placeholder="https://api.bisnis.com/leads"
                                                        class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none">
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Wait Reply Config -->
                                    <template x-if="step.type === 'wait_reply'">
                                        <div class="p-3 bg-emerald-50/50 rounded-2xl border border-emerald-100 flex items-start gap-2.5">
                                            <i data-lucide="info" class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0"></i>
                                            <div>
                                                <p class="text-xs font-bold text-emerald-800">Alur Otomatis Menunggu Balasan</p>
                                                <p class="text-slate-500 text-[10px] mt-0.5 leading-relaxed">Sistem akan menunda langkah berikutnya sampai pelanggan mengirim pesan WhatsApp baru. Balasan tersebut akan digunakan untuk diproses di langkah berikutnya.</p>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Notify Admin Config -->
                                    <template x-if="step.type === 'notify_admin'">
                                        <div class="space-y-3">
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Saluran Notifikasi</label>
                                                <div class="flex flex-wrap gap-4">
                                                    <label class="flex items-center gap-2 cursor-pointer">
                                                        <input type="checkbox" x-model="step.config.notify_dashboard" class="rounded border-slate-200 text-emerald-500 focus:ring-emerald-500/20">
                                                        <span class="text-xs font-bold text-slate-700">Dashboard</span>
                                                    </label>
                                                    <label class="flex items-center gap-2 cursor-pointer">
                                                        <input type="checkbox" x-model="step.config.notify_whatsapp" class="rounded border-slate-200 text-emerald-500 focus:ring-emerald-500/20">
                                                        <span class="text-xs font-bold text-slate-700">WhatsApp</span>
                                                    </label>
                                                    <label class="flex items-center gap-2 cursor-pointer">
                                                        <input type="checkbox" x-model="step.config.notify_email" class="rounded border-slate-200 text-emerald-500 focus:ring-emerald-500/20">
                                                        <span class="text-xs font-bold text-slate-700">Email</span>
                                                    </label>
                                                </div>
                                            </div>

                                            <template x-if="step.config.notify_whatsapp">
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Nomor WhatsApp Admin</label>
                                                        <input type="text" x-model="step.config.admin_phone" placeholder="Contoh: 6281234567890" class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1 font-bold">Koneksi Pengirim (Opsional)</label>
                                                        <select x-model="step.config.device_id" class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none">
                                                            <option value="">Gunakan Koneksi Utama</option>
                                                            @foreach($devices as $dev)
                                                                <option value="{{ $dev->id }}">{{ $dev->profile_name }} ({{ $dev->phone_number }})</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            </template>

                                            <template x-if="step.config.notify_email">
                                                <div>
                                                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Email Admin</label>
                                                    <input type="email" x-model="step.config.admin_email" placeholder="Contoh: admin@bisnis.com" class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none">
                                                </div>
                                            </template>

                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Isi Pesan Notifikasi</label>
                                                <textarea x-model="step.config.message" rows="2" placeholder="Tuliskan pesan notifikasi..." class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none leading-relaxed"></textarea>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </template>
                </div>
            </div>
        </div>

        <!-- MODE LANJUTAN VIEW -->
        <div x-show="mode === 'advanced'" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start animate-fadeIn"
            style="display: none;">
            <!-- Sidebar Actions & Node Library -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white border border-slate-100 p-6 rounded-3xl shadow-sm space-y-6">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-800">Langkah & Modul</h3>
                        <p class="text-slate-400 text-[10px] mt-0.5 font-medium">Klik atau tambahkan modul ke dalam alur
                            kerja visual Anda.</p>
                    </div>

                    <!-- Trigger List -->
                    <div class="space-y-3">
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block">1. Pemicu (JIKA
                            TERJADI)</span>
                        <div class="grid grid-cols-1 gap-2.5">
                            <button @click="setTrigger('message_received', 'Pelanggan Mengirim Pesan')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                    <i data-lucide="message-square" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Pelanggan Mengirim Pesan</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Berjalan
                                        setiap ada pesan WhatsApp masuk</span>
                                </div>
                            </button>
                            <button @click="setTrigger('contact_created', 'Ada Pelanggan Baru')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Ada Pelanggan Baru</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Berjalan
                                        saat pelanggan pertama kali menghubungi</span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Condition List -->
                    <div class="space-y-3">
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block">2. Syarat Tambahan
                            (DAN MEMENUHI SYARAT)</span>
                        <div class="grid grid-cols-1 gap-2.5">
                            <button @click="addStep('contains_text', 'Pesan Mengandung Kata Tertentu')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                    <i data-lucide="filter" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Pesan Mengandung Kata</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Saring
                                        berdasarkan kata kunci spesifik</span>
                                </div>
                            </button>
                            <button @click="addStep('has_tag', 'Pelanggan Memiliki Label')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                                    <i data-lucide="tag" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Pelanggan Memiliki Label</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Saring
                                        berdasarkan label penerima</span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Action List -->
                    <div class="space-y-3">
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block">3. Tindakan Aksi
                            (MAKA LAKUKAN)</span>
                        <div class="grid grid-cols-1 gap-2.5">
                            <button @click="addStep('send_message', 'Kirim Pesan WhatsApp')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="send" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Kirim Pesan WhatsApp</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Kirim
                                        balasan chat terpersonalisasi</span>
                                </div>
                            </button>
                            <button @click="addStep('generate_ai_reply', 'Biarkan AI Membalas')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-purple-500 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="cpu" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Biarkan AI Membalas</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Buat
                                        tanggapan otomatis dengan Gemini AI</span>
                                </div>
                            </button>
                            <button @click="addStep('delay', 'Tunggu Sebelum Lanjut')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-sky-500 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="clock" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Tunggu Sebelum Lanjut</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Beri jeda
                                        waktu sebelum aksi berikutnya</span>
                                </div>
                            </button>
                            <button @click="addStep('add_tag', 'Tambahkan Label Pelanggan')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="tag" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Tambahkan Label Pelanggan</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Sematkan
                                        label baru pada kontak</span>
                                </div>
                            </button>
                            <button @click="addStep('sheets_write', 'Simpan ke Data Tersimpan')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-teal-500 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="database" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Simpan ke Data Tersimpan</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Tulis data
                                        pelanggan ke database NexaBot</span>
                                </div>
                            </button>
                            <button @click="addStep('webhook', 'Kirim Data ke Aplikasi Lain')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-slate-700 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="globe" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Kirim Data ke Aplikasi Lain</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Kirim data
                                        payload ke API eksternal</span>
                                </div>
                            </button>
                            <button @click="addStep('wait_reply', 'Tunggu Balasan Pelanggan')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-indigo-500 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="clock" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Tunggu Balasan Pelanggan</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Jeda alur sampai pelanggan membalas chat</span>
                                </div>
                            </button>
                            <button @click="addStep('notify_admin', 'Kirim Notifikasi Admin')"
                                class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-2xl text-xs font-bold text-left transition w-full">
                                <span
                                    class="w-7 h-7 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="bell" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <span>Kirim Notifikasi Admin</span>
                                    <span class="block text-[9px] text-slate-400 font-medium mt-0.5 font-normal">Beri tahu admin via Dashboard/WA/Email</span>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tips & Panduan Data Otomatis -->
                <div class="bg-white border border-slate-100 p-6 rounded-3xl shadow-sm space-y-4">
                    <div class="flex items-center gap-2 text-amber-500">
                        <i data-lucide="lightbulb" class="w-4 h-4 fill-amber-100"></i>
                        <h4 class="text-[10px] font-extrabold text-slate-800 uppercase tracking-widest">Tips & Panduan Data
                            Otomatis</h4>
                    </div>
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Data Otomatis
                                yang Tersedia</span>
                            <div class="space-y-1.5">
                                <div
                                    class="flex items-center justify-between text-[10px] bg-slate-50 p-2 rounded-xl border border-slate-100">
                                    <div class="flex flex-col items-start gap-0.5">
                                        <code
                                            class="font-mono text-emerald-600 font-bold select-all bg-emerald-50 px-1 py-0.5 rounded">@{{name}}</code>
                                        <span class="text-[8px] text-slate-400 font-mono">atau @name</span>
                                    </div>
                                    <span class="text-slate-500 font-semibold text-right">Nama Customer</span>
                                </div>
                                <div
                                    class="flex items-center justify-between text-[10px] bg-slate-50 p-2 rounded-xl border border-slate-100">
                                    <div class="flex flex-col items-start gap-0.5">
                                        <code
                                            class="font-mono text-emerald-600 font-bold select-all bg-emerald-50 px-1 py-0.5 rounded">@{{phone}}</code>
                                        <span class="text-[8px] text-slate-400 font-mono">atau @phone</span>
                                    </div>
                                    <span class="text-slate-500 font-semibold text-right">No. WhatsApp</span>
                                </div>
                                <div
                                    class="flex items-center justify-between text-[10px] bg-slate-50 p-2 rounded-xl border border-slate-100">
                                    <div class="flex flex-col items-start gap-0.5">
                                        <code
                                            class="font-mono text-emerald-600 font-bold select-all bg-emerald-50 px-1 py-0.5 rounded">@{{my-phone}}</code>
                                        <span class="text-[8px] text-slate-400 font-mono">atau @my-phone</span>
                                    </div>
                                    <span class="text-slate-500 font-semibold text-right">No. WhatsApp Bot</span>
                                </div>
                                <div
                                    class="flex items-center justify-between text-[10px] bg-slate-50 p-2 rounded-xl border border-slate-100">
                                    <div class="flex flex-col items-start gap-0.5">
                                        <code
                                            class="font-mono text-purple-600 font-bold select-all bg-purple-50 px-1 py-0.5 rounded">@{{ai_reply}}</code>
                                        <span class="text-[8px] text-slate-400 font-mono">atau @ai_reply</span>
                                    </div>
                                    <span class="text-slate-500 font-semibold text-right">Hasil Balasan AI</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Central Canvas -->
            <div class="lg:col-span-8 space-y-6">
                <!-- JIKA TERJADI Container -->
                <div class="bg-white border border-slate-100 p-6 rounded-3xl shadow-sm relative">
                    <div class="absolute -top-3 left-6">
                        <span
                            class="bg-emerald-500 text-white text-[9px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider">JIKA
                            TERJADI (Pemicu)</span>
                    </div>

                    <div class="mt-2 flex items-start justify-between">
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-900"
                                x-text="trigger.name || 'Pilih Pemicu Aturan'"></h4>
                            <p class="text-slate-400 text-[10px] mt-0.5 font-medium font-normal">Langkah awal yang memulai
                                otomatisasi.</p>
                        </div>
                    </div>

                    <div class="mt-5 pt-5 border-t border-slate-50 space-y-4" x-show="trigger.type">
                        <template x-if="trigger.type === 'message_received'">
                            <div>
                                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-2">Konfigurasi
                                    Pesan Masuk</p>
                                <span class="text-xs text-slate-500 font-semibold">Aturan ini akan mendeteksi pesan masuk
                                    dari WhatsApp.</span>
                            </div>
                        </template>
                        <template x-if="trigger.type === 'contact_created'">
                            <div>
                                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-2">Konfigurasi
                                    Kontak Baru</p>
                                <span class="text-xs text-slate-500 font-semibold">Aturan ini akan terpicu ketika kontak
                                    baru disimpan.</span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Direction Arrow -->
                <div class="flex justify-center">
                    <div class="h-8 w-0.5 bg-slate-200 relative">
                        <div
                            class="absolute bottom-0 -left-1 w-2.5 h-2.5 border-b-2 border-r-2 border-slate-300 transform rotate-45">
                        </div>
                    </div>
                </div>

                <!-- Sequential Steps Timeline -->
                <div class="space-y-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-900">Alur Langkah Berurutan</h4>
                            <p class="text-slate-400 text-[10px] mt-0.5 font-medium">Langkah-langkah yang akan dijalankan
                                berurutan dari atas ke bawah.</p>
                        </div>
                        <span
                            class="text-[9px] font-bold text-slate-400 bg-slate-100 px-3 py-1 rounded-full uppercase tracking-wider"
                            x-text="'Jumlah Aksi: ' + steps.filter(s => ['send_message', 'generate_ai_reply', 'delay', 'add_tag', 'sheets_write', 'webhook'].includes(s.type)).length + (['business', 'business-ai'].includes(packageSlug) ? ' / Tanpa Batas' : (packageSlug === 'basic' ? ' / 3' : ' / 5'))"></span>
                    </div>

                    <!-- Empty State -->
                    <div class="bg-white border border-slate-100 p-10 rounded-3xl text-center" x-show="steps.length === 0">
                        <div
                            class="w-12 h-12 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-3 text-slate-400">
                            <i data-lucide="sparkles" class="w-6 h-6 text-slate-400"></i>
                        </div>
                        <h4 class="text-xs font-bold text-slate-755">Belum Ada Langkah Alur Kerja</h4>
                        <p class="text-slate-400 text-[10px] mt-1 max-w-xs mx-auto font-medium">Pilih modul filter syarat
                            (DAN MEMENUHI SYARAT) atau tindakan aksi (MAKA LAKUKAN) di panel sebelah kiri untuk membangun
                            alur kerja Anda.</p>
                    </div>

                    <!-- Draggable List -->
                    <div class="space-y-0" x-show="steps.length > 0">
                        <template x-for="(step, index) in steps" :key="step.id">
                            <div class="flex flex-col">
                                <div class="bg-white border rounded-3xl p-6 shadow-sm relative space-y-4 transition duration-200"
                                    :class="['contains_text', 'has_tag'].includes(step.type) ? 'border-l-4 border-l-amber-500 border-slate-100' : 'border-l-4 border-l-emerald-500 border-slate-100'"
                                    draggable="true"
                                    @dragstart="draggedStepIndex = index; $el.classList.add('opacity-40', 'border-slate-300')"
                                    @dragend="draggedStepIndex = null; $el.classList.remove('opacity-40', 'border-slate-300')"
                                    @dragover.prevent @dragenter.prevent @drop="moveStep(draggedStepIndex, index)">

                                    <div class="flex items-start justify-between">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="cursor-grab active:cursor-grabbing text-slate-300 hover:text-slate-400 shrink-0">
                                                <i data-lucide="grip-vertical" class="w-4 h-4"></i>
                                            </div>
                                            <span class="text-[9px] font-extrabold px-2.5 py-0.5 rounded-full text-white"
                                                :class="['contains_text', 'has_tag'].includes(step.type) ? 'bg-amber-500' : 'bg-emerald-500'"
                                                x-text="['contains_text', 'has_tag'].includes(step.type) ? 'DAN MEMENUHI SYARAT' : 'MAKA LAKUKAN'"></span>
                                            <h4 class="text-xs font-extrabold text-slate-800"
                                                x-text="(index + 1) + '. ' + step.name"></h4>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <button @click="if (index > 0) moveStep(index, index - 1)"
                                                :disabled="index === 0"
                                                class="p-1 hover:bg-slate-50 rounded-lg text-slate-400 disabled:opacity-30 transition">
                                                <i data-lucide="chevron-up" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <button @click="if (index < steps.length - 1) moveStep(index, index + 1)"
                                                :disabled="index === steps.length - 1"
                                                class="p-1 hover:bg-slate-50 rounded-lg text-slate-400 disabled:opacity-30 transition">
                                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <button @click="removeStep(index)"
                                                class="p-1 hover:bg-rose-50 rounded-lg text-rose-500 transition">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Step Body Config -->
                                    <div class="pt-4 border-t border-slate-100 text-xs text-slate-600">
                                        <!-- Contains Text -->
                                        <template x-if="step.type === 'contains_text'">
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div>
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Tipe
                                                        Kondisi</label>
                                                    <span class="block text-xs font-bold text-slate-700">Pesan Mengandung
                                                        Kata Tertentu</span>
                                                </div>
                                                <div>
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Kata
                                                        Kunci</label>
                                                    <input type="text" x-model="step.config.keyword"
                                                        placeholder="Contoh: harga, info, PPDB"
                                                        class="w-full bg-white border border-slate-150 rounded-xl px-3.5 py-2 text-xs font-semibold focus:outline-none focus:border-emerald-500 shadow-sm">

                                                    <div class="mt-2 text-[10px] font-semibold leading-relaxed">
                                                        <template x-if="packageSlug === 'basic'">
                                                            <p class="text-amber-600">⚠️ Paket Basic: Maksimal 1 kata kunci.
                                                                Koma tidak didukung.</p>
                                                        </template>
                                                        <template x-if="['pro', 'pro-ai'].includes(packageSlug)">
                                                            <p class="text-slate-405">ℹ️ Paket Pro: Maksimal 5 kata kunci
                                                                (pisahkan dengan koma).</p>
                                                        </template>
                                                        <template x-if="['business', 'business-ai'].includes(packageSlug) || !packageSlug">
                                                            <p class="text-slate-405">✨ Paket Business: Kata kunci tak
                                                                terbatas (pisahkan dengan koma).</p>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Has Tag -->
                                        <template x-if="step.type === 'has_tag'">
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div>
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Tipe
                                                        Kondisi</label>
                                                    <span class="block text-xs font-bold text-slate-700">Pelanggan Memiliki
                                                        Label</span>
                                                </div>
                                                <div>
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Nama
                                                        Label</label>
                                                    <select x-model="step.config.tag"
                                                        class="w-full bg-white border border-slate-150 rounded-xl px-3.5 py-2.5 text-xs font-semibold focus:outline-none focus:border-emerald-500">
                                                        <option value="">-- Pilih Label Kontak --</option>
                                                        @foreach($tags as $t)
                                                            <option value="{{ $t->name }}">{{ $t->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Send Message -->
                                        <template x-if="step.type === 'send_message'">
                                            <div class="space-y-3">
                                                <div>
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Kirim
                                                        Melalui Device</label>
                                                    <select x-model="step.config.device_id"
                                                        class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold focus:outline-none focus:border-emerald-500">
                                                        <option value="">-- Gunakan Device Penerima --</option>
                                                        @foreach($devices as $d)
                                                            <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->phone_number }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="grid grid-cols-2 gap-4">
                                                    <label class="flex items-center gap-2 cursor-pointer bg-slate-50 hover:bg-slate-100/70 p-2.5 rounded-xl border border-slate-100 transition">
                                                        <input type="checkbox" x-model="step.config.read_receipt" class="rounded border-slate-350 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                                        <div class="flex flex-col">
                                                            <span class="text-xs font-bold text-slate-700">Centang Biru</span>
                                                            <span class="text-[9px] text-slate-400">Kirim status terbaca</span>
                                                        </div>
                                                    </label>

                                                    <label class="flex items-center gap-2 cursor-pointer bg-slate-50 hover:bg-slate-100/70 p-2.5 rounded-xl border border-slate-100 transition">
                                                        <input type="checkbox" x-model="step.config.typing_indicator" class="rounded border-slate-350 text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                                        <div class="flex flex-col">
                                                            <span class="text-xs font-bold text-slate-700">Efek Mengetik</span>
                                                            <span class="text-[9px] text-slate-400">Simulasi sedang mengetik</span>
                                                        </div>
                                                    </label>
                                                </div>

                                                <div>
                                                    <div class="flex justify-between items-center mb-1.5 flex-wrap gap-1">
                                                        <label
                                                            class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest font-bold">Isi
                                                            Pesan WhatsApp</label>
                                                        <span class="text-[9px] text-slate-400">💡 Gunakan @name, @phone, @my-phone,
                                                            atau @ai_reply untuk personalisasi.</span>
                                                    </div>
                                                    <div class="relative w-full h-32 bg-white border border-slate-100 hover:border-slate-200 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500/20 rounded-xl shadow-sm transition"
                                                        x-data="{ showDropdown: false }">
                                                        <div class="absolute inset-0 px-3.5 py-2.5 text-xs text-slate-800 whitespace-pre-wrap break-words pointer-events-none overflow-y-auto font-sans"
                                                            x-html="getHighlighted(step.config.message)"
                                                            style="line-height: 1.6;">
                                                        </div>
                                                        <textarea x-model="step.config.message" @input="
                                                                           const text = $event.target.value;
                                                                           const cursor = $event.target.selectionStart;
                                                                           const before = text.substring(0, cursor);
                                                                           const lastAt = before.lastIndexOf('@');
                                                                           if (lastAt !== -1 && !before.substring(lastAt).includes(' ')) {
                                                                               showDropdown = true;
                                                                           } else {
                                                                               showDropdown = false;
                                                                           }
                                                                           $el.previousElementSibling.scrollTop = $el.scrollTop;
                                                                       "
                                                            @scroll="$el.previousElementSibling.scrollTop = $el.scrollTop"
                                                            @keydown.escape="showDropdown = false"
                                                            @click.away="showDropdown = false"
                                                            class="absolute inset-0 w-full h-full px-3.5 py-2.5 bg-transparent border-0 text-transparent caret-slate-800 focus:outline-none focus:ring-0 text-xs whitespace-pre-wrap break-words resize-none overflow-y-auto font-sans"
                                                            style="line-height: 1.6; outline: none; -webkit-text-fill-color: transparent;"></textarea>

                                                        <!-- Autocomplete Dropdown -->
                                                        <div x-show="showDropdown"
                                                            class="absolute left-4 bottom-full z-[150] bg-white border border-slate-200 rounded-2xl shadow-xl w-48 overflow-hidden mb-2"
                                                            style="display: none;">
                                                            <div
                                                                class="p-2 border-b border-slate-100 bg-slate-50 text-[9px] font-bold text-slate-400 uppercase tracking-widest">
                                                                Pilih Data Otomatis</div>
                                                            <div class="p-1 space-y-0.5">
                                                                <button type="button" @click="
                                                                        const val = '@name';
                                                                        const text = step.config.message || '';
                                                                        const textarea = $el.closest('.relative').querySelector('textarea');
                                                                        const cursor = textarea.selectionStart;
                                                                        const before = text.substring(0, cursor);
                                                                        const lastAt = before.lastIndexOf('@');
                                                                        if (lastAt !== -1) {
                                                                            const after = text.substring(cursor);
                                                                            step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                            const newPos = lastAt + val.length + 1;
                                                                            $nextTick(() => { textarea.focus(); textarea.setSelectionRange(newPos, newPos); });
                                                                        }
                                                                        showDropdown = false;
                                                                    "
                                                                    class="w-full text-left px-3 py-1.5 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-lg flex items-center gap-2">
                                                                    <span>👤</span> @name
                                                                </button>
                                                                <button type="button" @click="
                                                                        const val = '@phone';
                                                                        const text = step.config.message || '';
                                                                        const textarea = $el.closest('.relative').querySelector('textarea');
                                                                        const cursor = textarea.selectionStart;
                                                                        const before = text.substring(0, cursor);
                                                                        const lastAt = before.lastIndexOf('@');
                                                                        if (lastAt !== -1) {
                                                                            const after = text.substring(cursor);
                                                                            step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                            const newPos = lastAt + val.length + 1;
                                                                            $nextTick(() => { textarea.focus(); textarea.setSelectionRange(newPos, newPos); });
                                                                        }
                                                                        showDropdown = false;
                                                                    "
                                                                    class="w-full text-left px-3 py-1.5 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-lg flex items-center gap-2">
                                                                    <span>📞</span> @phone
                                                                </button>
                                                                <button type="button" @click="
                                                                        const val = '@my-phone';
                                                                        const text = step.config.message || '';
                                                                        const textarea = $el.closest('.relative').querySelector('textarea');
                                                                        const cursor = textarea.selectionStart;
                                                                        const before = text.substring(0, cursor);
                                                                        const lastAt = before.lastIndexOf('@');
                                                                        if (lastAt !== -1) {
                                                                            const after = text.substring(cursor);
                                                                            step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                            const newPos = lastAt + val.length + 1;
                                                                            $nextTick(() => { textarea.focus(); textarea.setSelectionRange(newPos, newPos); });
                                                                        }
                                                                        showDropdown = false;
                                                                    "
                                                                    class="w-full text-left px-3 py-1.5 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-lg flex items-center gap-2">
                                                                    <span>🤖</span> @my-phone
                                                                </button>
                                                                <button type="button" @click="
                                                                        const val = '@ai_reply';
                                                                        const text = step.config.message || '';
                                                                        const textarea = $el.closest('.relative').querySelector('textarea');
                                                                        const cursor = textarea.selectionStart;
                                                                        const before = text.substring(0, cursor);
                                                                        const lastAt = before.lastIndexOf('@');
                                                                        if (lastAt !== -1) {
                                                                            const after = text.substring(cursor);
                                                                            step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                            const newPos = lastAt + val.length + 1;
                                                                            $nextTick(() => { textarea.focus(); textarea.setSelectionRange(newPos, newPos); });
                                                                        }
                                                                        showDropdown = false;
                                                                    "
                                                                    class="w-full text-left px-3 py-1.5 hover:bg-purple-50 hover:text-purple-750 text-xs font-bold text-slate-700 rounded-lg flex items-center gap-2">
                                                                    <span>✨</span> @ai_reply
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="mt-3" x-data="{ uploading: false }">
                                                    <div class="flex justify-between items-center mb-1.5 flex-wrap gap-1">
                                                        <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest font-bold">Media / Gambar (Opsional)</label>
                                                        <span class="text-[9px] text-slate-400">💡 Upload file atau gunakan URL / variabel otomatis.</span>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <div class="relative flex-1">
                                                            <input type="text" x-model="step.config.media_url" placeholder="Contoh: https://domain.com/gambar.jpg atau @variable" class="w-full bg-white border border-slate-100 rounded-xl pl-3.5 pr-10 py-2.5 text-xs font-bold focus:outline-none focus:border-emerald-500 shadow-sm">
                                                            <button type="button" @click="$refs.fileInput.click()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-emerald-500 transition" :disabled="uploading">
                                                                <template x-if="!uploading">
                                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                                                </template>
                                                                <template x-if="uploading">
                                                                    <svg class="animate-spin h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24">
                                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                                    </svg>
                                                                </template>
                                                            </button>
                                                            <input type="file" x-ref="fileInput" @change="
                                                                const file = $event.target.files[0];
                                                                if (!file) return;
                                                                uploading = true;
                                                                const formData = new FormData();
                                                                formData.append('file', file);
                                                                fetch('{{ route('dashboard.automation.upload-media') }}', {
                                                                    method: 'POST',
                                                                    headers: {
                                                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                                                    },
                                                                    body: formData
                                                                })
                                                                .then(res => res.json())
                                                                .then(data => {
                                                                    if (data.success) {
                                                                        step.config.media_url = data.url;
                                                                    } else {
                                                                        alert(data.error || 'Gagal mengupload file.');
                                                                    }
                                                                })
                                                                .catch(err => {
                                                                    console.error(err);
                                                                    alert('Terjadi kesalahan saat mengupload file.');
                                                                })
                                                                .finally(() => {
                                                                    uploading = false;
                                                                });
                                                            " class="hidden" accept="image/*,video/*,audio/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                                                        </div>
                                                    </div>
                                                    
                                                    <template x-if="step.config.media_url && (step.config.media_url.match(/\.(jpeg|jpg|gif|png|webp|bmp)$/i) || step.config.media_url.includes('automation_uploads'))">
                                                        <div class="mt-2 relative inline-block border border-slate-100 rounded-xl overflow-hidden bg-slate-50 p-1">
                                                            <img :src="step.config.media_url" class="max-h-20 max-w-full rounded-lg object-contain">
                                                            <button type="button" @click="step.config.media_url = ''" class="absolute -top-1 -right-1 bg-rose-500 text-white rounded-full p-1 shadow-md hover:bg-rose-600 transition">
                                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                                </svg>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Generate AI Reply -->
                                        <template x-if="step.type === 'generate_ai_reply'">
                                            <div class="space-y-3">
                                                <div class="bg-slate-50 hover:bg-slate-100/70 p-3.5 rounded-2xl border border-slate-100 transition mb-3">
                                                    <label class="flex items-center gap-3 cursor-pointer">
                                                        <input type="checkbox" x-model="step.config.use_main_ai" class="rounded border-slate-350 text-emerald-600 focus:ring-emerald-500 h-4.5 w-4.5">
                                                        <div class="flex flex-col">
                                                            <span class="text-xs font-bold text-slate-700">Gunakan Pengaturan AI Utama</span>
                                                            <span class="text-[9px] text-slate-400 mt-0.5">Aktifkan untuk menyelaraskan system prompt & dokumen data AI dari menu Pengaturan AI.</span>
                                                        </div>
                                                    </label>
                                                </div>

                                                <div x-show="!step.config.use_main_ai" class="space-y-3">
                                                    <div>
                                                        <label
                                                            class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Panduan
                                                            Balasan AI (System Prompt)</label>
                                                        <textarea x-model="step.config.system_prompt" rows="3"
                                                            placeholder="Contoh: Anda adalah asisten PPDB Sekolah NexaBot. Jawab ramah pertanyaan pendaftaran."
                                                            class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-medium focus:outline-none focus:border-emerald-500"></textarea>
                                                    </div>
                                                    <div class="grid grid-cols-2 gap-4">
                                                        <div>
                                                            <label
                                                                class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Kreativitas
                                                                AI (Temperature)</label>
                                                            <input type="number" step="0.1" min="0" max="1"
                                                                x-model="step.config.temperature"
                                                                class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2 text-xs font-bold">
                                                        </div>
                                                        <div>
                                                            <label
                                                                class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Max
                                                                Tokens</label>
                                                            <input type="number" step="50" min="50" max="1000"
                                                                x-model="step.config.max_tokens"
                                                                class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2 text-xs font-bold">
                                                        </div>
                                                    </div>
                                                </div>

                                                <div x-show="step.config.use_main_ai" class="p-3 bg-emerald-50/50 rounded-2xl border border-emerald-100/50 flex items-start gap-2.5" style="display: none;">
                                                    <svg class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    <div>
                                                        <p class="text-xs font-bold text-emerald-800">Menggunakan AI Utama</p>
                                                        <p class="text-slate-500 text-[10px] mt-0.5 leading-relaxed">System prompt, database dokumen (Knowledge Base), dan parameter kreativitas akan sepenuhnya mengikuti konfigurasi global di menu Pengaturan AI Utama.</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Delay -->
                                        <template x-if="step.type === 'delay'">
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div>
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Tunda
                                                        Selama (Detik)</label>
                                                    <input type="number" min="5" max="86400"
                                                        x-model="step.config.delay_seconds"
                                                        class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold focus:outline-none">
                                                </div>
                                                <div class="flex items-end">
                                                    <span class="text-[10px] text-slate-400 font-medium mb-3">Menunda
                                                        eksekusi langkah selanjutnya.</span>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Add Tag -->
                                        <template x-if="step.type === 'add_tag'">
                                            <div>
                                                <label
                                                    class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 font-bold">Label
                                                    yang Ditambahkan</label>
                                                <input type="text" x-model="step.config.tag"
                                                    placeholder="Contoh: Peminat Paket Pro"
                                                    class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold focus:outline-none">
                                            </div>
                                        </template>

                                        <!-- Sheets Write -->
                                        <template x-if="step.type === 'sheets_write'">
                                            <div class="space-y-3"
                                                x-data="{ isNewSheet: step.config.sheet_name ? !existingSheets.includes(step.config.sheet_name) : false }">
                                                <div class="flex justify-between items-center">
                                                    <label
                                                        class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest font-bold">Pilih
                                                        Data Tersimpan</label>
                                                    <button type="button"
                                                        @click="isNewSheet = !isNewSheet; step.config.sheet_name = ''; step.config.columns = [];"
                                                        class="text-[9px] text-emerald-600 hover:text-emerald-700 font-bold transition">
                                                        <span x-show="!isNewSheet">+ Buat Baru</span>
                                                        <span x-show="isNewSheet" style="display: none;">&larr; Pilih
                                                            Eksisting</span>
                                                    </button>
                                                </div>

                                                <div x-show="!isNewSheet">
                                                    <select x-model="step.config.sheet_name"
                                                        @change="onSheetNameChange(step)"
                                                        class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-850 focus:outline-none focus:border-emerald-500">
                                                        <option value="">-- Pilih Nama Data --</option>
                                                        @foreach($mockSheets as $s)
                                                            <option value="{{ $s->name }}">{{ $s->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div x-show="isNewSheet" style="display: none;">
                                                    <input type="text" x-model="step.config.sheet_name"
                                                        placeholder="Contoh: Log Transaksi..."
                                                        class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold focus:outline-none focus:border-emerald-500">
                                                </div>

                                                <div x-show="!isNewSheet && !step.config.sheet_name"
                                                    class="mt-4 p-5 border border-dashed border-slate-200 rounded-2xl text-center bg-slate-50/50">
                                                    <span class="text-slate-550 text-xs font-bold block mb-1">💡 Pilih Nama
                                                        Data Terlebih Dahulu</span>
                                                </div>

                                                <div x-show="isNewSheet || step.config.sheet_name" class="mt-4">
                                                    <div class="flex justify-between items-center mb-2">
                                                        <label
                                                            class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest font-bold">Struktur
                                                            Kolom & Nilai</label>
                                                        <button type="button"
                                                            @click="step.config.columns = step.config.columns || []; step.config.columns.push({key: '', value: ''})"
                                                            class="text-[9px] text-emerald-600 hover:text-emerald-700 font-bold transition">+
                                                            Tambah Kolom</button>
                                                    </div>
                                                    <div class="space-y-3">
                                                        <template x-for="(col, colIdx) in (step.config.columns || [])"
                                                            :key="colIdx">
                                                            <div class="flex items-center gap-2">
                                                                <input type="text" x-model="col.key"
                                                                    placeholder="Kolom (Nama)"
                                                                    class="flex-1 bg-white border border-slate-100 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none focus:border-emerald-500">
                                                                <input type="text" x-model="col.value"
                                                                    placeholder="Nilai (@{{name}})"
                                                                    class="flex-1 bg-white border border-slate-100 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none focus:border-emerald-500">
                                                                <button type="button"
                                                                    @click="step.config.columns.splice(colIdx, 1)"
                                                                    class="text-rose-500"><i data-lucide="trash"
                                                                        class="w-4 h-4"></i></button>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Webhook -->
                                        <template x-if="step.type === 'webhook'">
                                            <div class="space-y-3">
                                                <div class="grid grid-cols-3 gap-3">
                                                    <div>
                                                        <label
                                                            class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Metode</label>
                                                        <select x-model="step.config.method"
                                                            class="w-full bg-white border border-slate-100 rounded-xl px-3 py-2 text-xs font-bold focus:outline-none">
                                                            <option value="POST">POST</option>
                                                            <option value="GET">GET</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-span-2">
                                                        <label
                                                            class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">URL
                                                            Target Webhook</label>
                                                        <input type="url" x-model="step.config.url"
                                                            placeholder="https://api.bisnis.com/leads"
                                                            class="w-full bg-white border border-slate-100 rounded-xl px-3 py-2 text-xs font-bold focus:outline-none">
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Wait Reply Config -->
                                        <template x-if="step.type === 'wait_reply'">
                                            <div class="p-4 bg-emerald-50/50 rounded-2xl border border-emerald-100 flex items-start gap-2.5">
                                                <i data-lucide="info" class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0"></i>
                                                <div>
                                                    <p class="text-xs font-bold text-emerald-800">Alur Otomatis Menunggu Balasan</p>
                                                    <p class="text-slate-500 text-[10px] mt-0.5 leading-relaxed">Sistem akan menunda langkah berikutnya sampai pelanggan mengirim pesan WhatsApp baru. Balasan tersebut akan digunakan untuk diproses di langkah berikutnya.</p>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Notify Admin Config -->
                                        <template x-if="step.type === 'notify_admin'">
                                            <div class="space-y-3">
                                                <div>
                                                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Saluran Notifikasi</label>
                                                    <div class="flex flex-wrap gap-4">
                                                        <label class="flex items-center gap-2 cursor-pointer">
                                                            <input type="checkbox" x-model="step.config.notify_dashboard" class="rounded border-slate-100 text-emerald-500 focus:ring-emerald-500/20">
                                                            <span class="text-xs font-bold text-slate-700">Dashboard</span>
                                                        </label>
                                                        <label class="flex items-center gap-2 cursor-pointer">
                                                            <input type="checkbox" x-model="step.config.notify_whatsapp" class="rounded border-slate-100 text-emerald-500 focus:ring-emerald-500/20">
                                                            <span class="text-xs font-bold text-slate-700">WhatsApp</span>
                                                        </label>
                                                        <label class="flex items-center gap-2 cursor-pointer">
                                                            <input type="checkbox" x-model="step.config.notify_email" class="rounded border-slate-100 text-emerald-500 focus:ring-emerald-500/20">
                                                            <span class="text-xs font-bold text-slate-700">Email</span>
                                                        </label>
                                                    </div>
                                                </div>

                                                <template x-if="step.config.notify_whatsapp">
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                        <div>
                                                            <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Nomor WhatsApp Admin</label>
                                                            <input type="text" x-model="step.config.admin_phone" placeholder="Contoh: 6281234567890" class="w-full bg-white border border-slate-100 rounded-xl px-3 py-2 text-xs focus:outline-none">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1 font-bold">Koneksi Pengirim (Opsional)</label>
                                                            <select x-model="step.config.device_id" class="w-full bg-white border border-slate-100 rounded-xl px-3 py-2 text-xs focus:outline-none">
                                                                <option value="">Gunakan Koneksi Utama</option>
                                                                @foreach($devices as $dev)
                                                                    <option value="{{ $dev->id }}">{{ $dev->profile_name }} ({{ $dev->phone_number }})</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                </template>

                                                <template x-if="step.config.notify_email">
                                                    <div>
                                                        <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Email Admin</label>
                                                        <input type="email" x-model="step.config.admin_email" placeholder="Contoh: admin@bisnis.com" class="w-full bg-white border border-slate-100 rounded-xl px-3 py-2 text-xs focus:outline-none">
                                                    </div>
                                                </template>

                                                <div>
                                                    <div class="flex justify-between items-center mb-1.5 flex-wrap gap-1">
                                                        <label
                                                            class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest font-bold">Isi
                                                            Pesan Notifikasi</label>
                                                        <span class="text-[9px] text-slate-400">💡 Gunakan @name, @phone, @my-phone,
                                                            atau @ai_reply untuk personalisasi.</span>
                                                    </div>
                                                    <div class="relative w-full h-32 bg-white border border-slate-100 hover:border-slate-200 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500/20 rounded-xl shadow-sm transition"
                                                        x-data="{ showDropdown: false }">
                                                        <div class="absolute inset-0 px-3.5 py-2.5 text-xs text-slate-800 whitespace-pre-wrap break-words pointer-events-none overflow-y-auto font-sans"
                                                            x-html="getHighlighted(step.config.message)"
                                                            style="line-height: 1.6;">
                                                        </div>
                                                        <textarea x-model="step.config.message" @input="
                                                                            const text = $event.target.value;
                                                                            const cursor = $event.target.selectionStart;
                                                                            const before = text.substring(0, cursor);
                                                                            const lastAt = before.lastIndexOf('@');
                                                                            if (lastAt !== -1 && !before.substring(lastAt).includes(' ')) {
                                                                                showDropdown = true;
                                                                            } else {
                                                                                showDropdown = false;
                                                                            }
                                                                            $el.previousElementSibling.scrollTop = $el.scrollTop;
                                                                        "
                                                            @scroll="$el.previousElementSibling.scrollTop = $el.scrollTop"
                                                            @keydown.escape="showDropdown = false"
                                                            @click.away="showDropdown = false"
                                                            placeholder="Tuliskan pesan notifikasi..."
                                                            class="absolute inset-0 w-full h-full px-3.5 py-2.5 bg-transparent border-0 text-transparent caret-slate-800 focus:outline-none focus:ring-0 text-xs whitespace-pre-wrap break-words resize-none overflow-y-auto font-sans"
                                                            style="line-height: 1.6; outline: none; -webkit-text-fill-color: transparent;"></textarea>

                                                        <!-- Autocomplete Dropdown -->
                                                        <div x-show="showDropdown"
                                                            class="absolute left-4 bottom-full z-[150] bg-white border border-slate-200 rounded-2xl shadow-xl w-48 overflow-hidden mb-2"
                                                            style="display: none;">
                                                            <div
                                                                class="p-2 border-b border-slate-100 bg-slate-50 text-[9px] font-bold text-slate-400 uppercase tracking-widest">
                                                                Pilih Data Otomatis</div>
                                                            <div class="p-1 space-y-0.5">
                                                                <button type="button" @click="
                                                                        const val = '@name';
                                                                        const text = step.config.message || '';
                                                                        const textarea = $el.closest('.relative').querySelector('textarea');
                                                                        const cursor = textarea.selectionStart;
                                                                        const before = text.substring(0, cursor);
                                                                        const lastAt = before.lastIndexOf('@');
                                                                        if (lastAt !== -1) {
                                                                            const after = text.substring(cursor);
                                                                            step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                            const newPos = lastAt + val.length + 1;
                                                                            $nextTick(() => { textarea.focus(); textarea.setSelectionRange(newPos, newPos); });
                                                                        }
                                                                        showDropdown = false;
                                                                    "
                                                                    class="w-full text-left px-3 py-1.5 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-lg flex items-center gap-2">
                                                                    <span>👤</span> @name
                                                                </button>
                                                                <button type="button" @click="
                                                                        const val = '@phone';
                                                                        const text = step.config.message || '';
                                                                        const textarea = $el.closest('.relative').querySelector('textarea');
                                                                        const cursor = textarea.selectionStart;
                                                                        const before = text.substring(0, cursor);
                                                                        const lastAt = before.lastIndexOf('@');
                                                                        if (lastAt !== -1) {
                                                                            const after = text.substring(cursor);
                                                                            step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                            const newPos = lastAt + val.length + 1;
                                                                            $nextTick(() => { textarea.focus(); textarea.setSelectionRange(newPos, newPos); });
                                                                        }
                                                                        showDropdown = false;
                                                                    "
                                                                    class="w-full text-left px-3 py-1.5 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-lg flex items-center gap-2">
                                                                    <span>📞</span> @phone
                                                                </button>
                                                                <button type="button" @click="
                                                                        const val = '@my-phone';
                                                                        const text = step.config.message || '';
                                                                        const textarea = $el.closest('.relative').querySelector('textarea');
                                                                        const cursor = textarea.selectionStart;
                                                                        const before = text.substring(0, cursor);
                                                                        const lastAt = before.lastIndexOf('@');
                                                                        if (lastAt !== -1) {
                                                                            const after = text.substring(cursor);
                                                                            step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                            const newPos = lastAt + val.length + 1;
                                                                            $nextTick(() => { textarea.focus(); textarea.setSelectionRange(newPos, newPos); });
                                                                        }
                                                                        showDropdown = false;
                                                                    "
                                                                    class="w-full text-left px-3 py-1.5 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-lg flex items-center gap-2">
                                                                    <span>🤖</span> @my-phone
                                                                </button>
                                                                <button type="button" @click="
                                                                        const val = '@ai_reply';
                                                                        const text = step.config.message || '';
                                                                        const textarea = $el.closest('.relative').querySelector('textarea');
                                                                        const cursor = textarea.selectionStart;
                                                                        const before = text.substring(0, cursor);
                                                                        const lastAt = before.lastIndexOf('@');
                                                                        if (lastAt !== -1) {
                                                                            const after = text.substring(cursor);
                                                                            step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                            const newPos = lastAt + val.length + 1;
                                                                            $nextTick(() => { textarea.focus(); textarea.setSelectionRange(newPos, newPos); });
                                                                        }
                                                                        showDropdown = false;
                                                                    "
                                                                    class="w-full text-left px-3 py-1.5 hover:bg-purple-50 hover:text-purple-750 text-xs font-bold text-slate-700 rounded-lg flex items-center gap-2">
                                                                    <span>✨</span> @ai_reply
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Arrow connection -->
                                <template x-if="index < steps.length - 1">
                                    <div class="flex justify-center my-4">
                                        <div class="h-6 w-0.5 bg-slate-200 relative">
                                            <div
                                                class="absolute bottom-0 -left-1 w-2.5 h-2.5 border-b-2 border-r-2 border-slate-300 transform rotate-45">
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        @php
            $existingSheetsData = $mockSheets->mapWithKeys(function ($sheet) {
                $headers = [];
                foreach ($sheet->data ?? [] as $row) {
                    if (is_array($row)) {
                        $headers = array_unique(array_merge($headers, array_keys($row)));
                    }
                }
                $headers = array_values(array_filter($headers, function ($h) {
                    return !in_array(strtolower($h), ['id', 'status', 'timestamp']);
                }));
                return [$sheet->name => $headers];
            })->toArray();
        @endphp

        <script>
            function workflowBuilder() {
                return {
                    packageSlug: '{{ auth()->user()->activeSubscription()?->package?->slug }}',
                    saving: false,
                    message: { text: '', type: 'success' },
                    existingSheets: @json($mockSheets->pluck('name')->toArray()),
                    existingSheetsData: @json($existingSheetsData),
                    mode: 'simple', // Simple vs Advanced mode selection

                    templates: [
                        {
                            id: 'pelanggan_baru',
                            title: 'Pelanggan Baru',
                            description: 'Sambut pelanggan baru yang menghubungi Anda pertama kali.',
                            icon: 'user-plus',
                            trigger: { type: 'contact_created', name: 'Ada Pelanggan Baru', config: {} },
                            steps: [
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Selamat datang @name! Terima kasih telah menghubungi kami. Ada yang bisa kami bantu?', device_id: '' } },
                                { type: 'add_tag', name: 'Tambahkan Label Pelanggan', config: { tag: 'Prospek Baru' } }
                            ]
                        },
                        {
                            id: 'ppdb_sekolah',
                            title: 'PPDB Sekolah',
                            description: 'Kelola pendaftaran siswa baru secara otomatis via WhatsApp.',
                            icon: 'graduation-cap',
                            trigger: { type: 'message_received', name: 'Pelanggan Mengirim Pesan', config: {} },
                            steps: [
                                { type: 'contains_text', name: 'Pesan Mengandung Kata Tertentu', config: { keyword: 'daftar, ppdb, sekolah' } },
                                { type: 'sheets_write', name: 'Simpan ke Data Tersimpan', config: { sheet_name: 'Pendaftaran Siswa', columns: [{ key: 'Nama', value: '@{{name}}' }, { key: 'WhatsApp', value: '@{{phone}}' }, { key: 'Pesan', value: '@{{incoming_message}}' }] } },
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Halo @name, pendaftaran Anda berhasil dicatat. Silakan lengkapi berkas di link berikut...', device_id: '' } }
                            ]
                        },
                        {
                            id: 'reminder_pembayaran',
                            title: 'Reminder Pembayaran',
                            description: 'Kirim tagihan atau pengingat transaksi ke pelanggan.',
                            icon: 'credit-card',
                            trigger: { type: 'message_received', name: 'Pelanggan Mengirim Pesan', config: {} },
                            steps: [
                                { type: 'contains_text', name: 'Pesan Mengandung Kata Tertentu', config: { keyword: 'bayar, tagihan, transfer' } },
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Halo @name, berikut rincian rekening pembayaran resmi kami:\nBank BCA 1234567 a/n NexaBot.\nMohon kirimkan bukti transfer ke sini.', device_id: '' } }
                            ]
                        },
                        {
                            id: 'aktivasi_paket',
                            title: 'Aktivasi Paket Otomatis',
                            description: 'Konfirmasi dan aktifkan pesanan digital pelanggan.',
                            icon: 'package',
                            trigger: { type: 'message_received', name: 'Pelanggan Mengirim Pesan', config: {} },
                            steps: [
                                { type: 'contains_text', name: 'Pesan Mengandung Kata Tertentu', config: { keyword: 'aktifkan, lisensi, paket' } },
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Halo @@name, permintaan aktivasi Anda sedang kami proses. Mohon ditunggu.', device_id: '' } },
                                { type: 'sheets_write', name: 'Simpan ke Data Tersimpan', config: { sheet_name: 'Log Aktivasi', columns: [{ key: 'Nama', value: '@{{name}}' }, { key: 'WhatsApp', value: '@{{phone}}' }, { key: 'Keterangan', value: 'Aktivasi Layanan' }] } }
                            ]
                        },
                        {
                            id: 'pesanan_masuk',
                            title: 'Pesanan Masuk',
                            description: 'Mengumpulkan pesanan dari WhatsApp otomatis, generate nomor order, simpan data, kirim pesan terima kasih & notifikasi admin.',
                            icon: 'shopping-cart',
                            trigger: { type: 'message_received', name: 'Pelanggan Mengirim Pesan', config: {} },
                            steps: [
                                { type: 'contains_text', name: 'Pesan Mengandung Kata Tertentu', config: { keyword: 'pesan sekarang, order, beli, saya mau pesan, halo, hi, permisi, p' } },
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Halo Kak! Selamat datang di layanan pemesanan otomatis kami. 😊\n\nSilakan isi data berikut:\n\nNama:\nProduk:\nJumlah:\nAlamat:\n\nSetelah lengkap, kirim dalam satu pesan.', device_id: '' } },
                                { type: 'wait_reply', name: 'Tunggu Balasan Pelanggan', config: {} },
                                { type: 'sheets_write', name: 'Simpan ke Data Tersimpan', config: { sheet_name: 'Pesanan', columns: [{ key: 'Nomor Order', value: '@{{order_number}}' }, { key: 'Nama Pelanggan', value: '@{{order_nama}}' }, { key: 'Nomor WhatsApp', value: '@{{phone}}' }, { key: 'Produk', value: '@{{order_produk}}' }, { key: 'Jumlah', value: '@{{order_jumlah}}' }, { key: 'Alamat', value: '@{{order_alamat}}' }, { key: 'Status', value: 'Menunggu Konfirmasi' }] } },
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Terima kasih @@order_nama.\n\nPesanan Anda telah kami terima dengan nomor order: @@order_number.\n\nStatus: Menunggu Konfirmasi.\n\nAdmin kami akan menghubungi Kakak sebentar lagi.', device_id: '' } },
                                { type: 'notify_admin', name: 'Kirim Notifikasi Admin', config: { notify_dashboard: true, message: 'Ada pesanan baru dengan nomor order @@order_number dari @@order_nama (@@phone).' } }
                            ]
                        },
                        {
                            id: 'tidak_membalas',
                            title: 'Pelanggan Tidak Membalas',
                            description: 'Kirim pesan tindak lanjut jika pelanggan menggantung chat.',
                            icon: 'message-square-off',
                            trigger: { type: 'contact_created', name: 'Ada Pelanggan Baru', config: {} },
                            steps: [
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Halo @name, ada yang bisa dibantu?', device_id: '' } },
                                { type: 'delay', name: 'Tunggu Sebelum Lanjut', config: { delay_seconds: 86400 } },
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Halo @name, kami melihat Anda belum merespons pesan kami sebelumnya. Apakah ada kendala?', device_id: '' } }
                            ]
                        },
                        {
                            id: 'kirim_pendaftaran',
                            title: 'Kirim Data Pendaftaran',
                            description: 'Teruskan formulir pendaftaran ke admin internal.',
                            icon: 'send',
                            trigger: { type: 'message_received', name: 'Pelanggan Mengirim Pesan', config: {} },
                            steps: [
                                { type: 'contains_text', name: 'Pesan Mengandung Kata Tertentu', config: { keyword: 'daftar' } },
                                { type: 'webhook', name: 'Kirim Data ke Aplikasi Lain', config: { method: 'POST', url: 'https://api.bisnis.com/pendaftaran', payload: '{"nama": "@{{name}}", "phone": "@{{phone}}"}' } }
                            ]
                        },
                        {
                            id: 'lead_properti',
                            title: 'Lead Properti',
                            description: 'Saring peminat hunian properti/kavling perumahan.',
                            icon: 'home',
                            trigger: { type: 'message_received', name: 'Pelanggan Mengirim Pesan', config: {} },
                            steps: [
                                { type: 'contains_text', name: 'Pesan Mengandung Kata Tertentu', config: { keyword: 'rumah, tipe, kavling' } },
                                { type: 'add_tag', name: 'Tambahkan Label Pelanggan', config: { tag: 'Prospek Properti' } },
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Halo @name, berikut brosur perumahan kami. Kami juga melayani survei lokasi akhir pekan ini. Apakah kakak tertarik?', device_id: '' } }
                            ]
                        },
                        {
                            id: 'lead_travel',
                            title: 'Lead Travel',
                            description: 'Kelola peminat tur wisata, travel, atau umroh.',
                            icon: 'plane',
                            trigger: { type: 'message_received', name: 'Pelanggan Mengirim Pesan', config: {} },
                            steps: [
                                { type: 'contains_text', name: 'Pesan Mengandung Kata Tertentu', config: { keyword: 'travel, tour, tiket' } },
                                { type: 'send_message', name: 'Kirim Pesan WhatsApp', config: { message: 'Halo @name, terima kasih telah menghubungi Travel Bahari. Berikut paket perjalanan terbaik bulan ini...', device_id: '' } },
                                { type: 'add_tag', name: 'Tambahkan Label Pelanggan', config: { tag: 'Peminat Travel' } }
                            ]
                        }
                    ],

                    // Initial setup from database
                    trigger: {
                        type: '',
                        name: '',
                        config: {}
                    },
                    steps: [],
                    draggedStepIndex: null,

                    getHighlighted(text) {
                        if (!text) return `<span class="text-slate-400 font-medium">Ketik pesan Anda di sini. Gunakan @ untuk memanggil data otomatis.</span>`;
                        let escaped = text
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;');
                        return escaped
                            .replace(/@name\b/g, `<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs font-bold">@name</span>`)
                            .replace(/@phone\b/g, `<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs font-bold">@phone</span>`)
                            .replace(/@tag\b/g, `<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs font-bold">@tag</span>`)
                            .replace(/@my-phone\b/g, `<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs font-bold">@my-phone</span>`)
                            .replace(/@my_phone\b/g, `<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs font-bold">@my_phone</span>`)
                            .replace(/@ai_reply\b/g, `<span class="bg-purple-50 border border-purple-200 text-purple-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs font-bold">@ai_reply</span>`)
                            .replace(/@incoming_message\b/g, `<span class="bg-blue-50 border border-blue-200 text-blue-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs font-bold">@incoming_message</span>`);
                    },

                    onSheetNameChange(step) {
                        const name = step.config.sheet_name;
                        if (!name) return;
                        if (this.existingSheetsData && this.existingSheetsData[name]) {
                            const headers = this.existingSheetsData[name];
                            step.config.columns = headers.map(h => {
                                let val = '';
                                const lower = h.toLowerCase();
                                if (lower === 'nama') val = '@{{name}}';
                                else if (lower === 'nomor whatsapp' || lower === 'no whatsapp' || lower === 'no. whatsapp') val = '@{{phone}}';
                                else if (lower === 'pesan' || lower === 'pesan masuk') val = '@{{incoming_message}}';
                                else if (lower === 'status (order)') val = 'order (pending)';
                                return { key: h, value: val };
                            });
                        }
                    },

                    applyTemplate(tmpl) {
                        if (confirm('Gunakan template ini? Aturan otomatisasi saat ini di canvas akan digantikan.')) {
                            this.trigger = JSON.parse(JSON.stringify(tmpl.trigger));
                            this.steps = tmpl.steps.map((s, idx) => ({
                                id: (['contains_text', 'has_tag'].includes(s.type) ? 'node_condition_' : 'action_') + Date.now() + '_' + idx + '_' + Math.floor(Math.random() * 100),
                                type: s.type,
                                name: s.name,
                                config: JSON.parse(JSON.stringify(s.config))
                            }));
                            this.$nextTick(() => {
                                if (window.lucide) window.lucide.createIcons();
                            });
                        }
                    },

                    init() {
                        // Load existing nodes
                        const savedNodes = @json($nodes);
                        const savedConnections = @json($connections);

                        if (savedNodes && savedNodes.length > 0) {
                            // Find trigger
                            const triggerNode = savedNodes.find(n => ['message_received', 'contact_created', 'manual_trigger', 'broadcast_completed', 'subscription_expiring', 'webhook_trigger'].includes(n.type));
                            if (triggerNode) {
                                this.trigger = {
                                    type: triggerNode.type,
                                    name: this.getIndonesianLabel(triggerNode.type),
                                    config: triggerNode.configuration || {}
                                };
                            }

                            // Gather all non-trigger nodes
                            const stepNodes = savedNodes.filter(n => !['message_received', 'contact_created', 'manual_trigger', 'broadcast_completed', 'subscription_expiring', 'webhook_trigger'].includes(n.type));

                            let sortedSteps = [];
                            let currentSource = triggerNode ? triggerNode.id : null;

                            if (currentSource && stepNodes.length > 0) {
                                let iterations = 0;
                                while (iterations < 150) {
                                    iterations++;
                                    const conn = savedConnections.find(c => c.sourceId === currentSource && ['output', 'yes'].includes(c.sourcePort));
                                    if (!conn) break;

                                    const nextNode = stepNodes.find(n => n.id === conn.targetId);
                                    if (!nextNode) break;

                                    let nodeConfig = nextNode.configuration || {};
                                    if (nextNode.type === 'send_message') {
                                         if (typeof nodeConfig.media_url === 'undefined') nodeConfig.media_url = '';
                                         if (typeof nodeConfig.read_receipt === 'undefined') nodeConfig.read_receipt = false;
                                         if (typeof nodeConfig.typing_indicator === 'undefined') nodeConfig.typing_indicator = false;
                                     }

                                    sortedSteps.push({
                                        id: nextNode.id,
                                        type: nextNode.type,
                                        name: this.getIndonesianLabel(nextNode.type),
                                        config: nodeConfig
                                    });

                                    currentSource = nextNode.id;
                                }
                            }

                            // Fallback if sorting failed but nodes exist
                            if (sortedSteps.length === 0 && stepNodes.length > 0) {
                                stepNodes.forEach(node => {
                                    let nodeConfig = node.configuration || {};
                                    if (node.type === 'send_message') {
                                         if (typeof nodeConfig.media_url === 'undefined') nodeConfig.media_url = '';
                                         if (typeof nodeConfig.read_receipt === 'undefined') nodeConfig.read_receipt = false;
                                         if (typeof nodeConfig.typing_indicator === 'undefined') nodeConfig.typing_indicator = false;
                                     }
                                    sortedSteps.push({
                                        id: node.id,
                                        type: node.type,
                                        name: this.getIndonesianLabel(node.type),
                                        config: nodeConfig
                                    });
                                });
                            }

                            this.steps = sortedSteps;
                        }

                        // Check if template is passed in query URL params
                        const urlParams = new URLSearchParams(window.location.search);
                        const templateId = urlParams.get('template');
                        if (templateId) {
                            const tmpl = this.templates.find(t => t.id === templateId);
                            if (tmpl) {
                                this.trigger = JSON.parse(JSON.stringify(tmpl.trigger));
                                this.steps = tmpl.steps.map((s, idx) => {
                                    let config = JSON.parse(JSON.stringify(s.config));
                                    if (s.type === 'send_message') {
                                         if (typeof config.media_url === 'undefined') config.media_url = '';
                                         if (typeof config.read_receipt === 'undefined') config.read_receipt = false;
                                         if (typeof config.typing_indicator === 'undefined') config.typing_indicator = false;
                                     }
                                    return {
                                        id: (['contains_text', 'has_tag'].includes(s.type) ? 'node_condition_' : 'action_') + Date.now() + '_' + idx + '_' + Math.floor(Math.random() * 100),
                                        type: s.type,
                                        name: s.name,
                                        config: config
                                    };
                                });
                                // Clean URL query param
                                window.history.replaceState({}, document.title, window.location.pathname);
                            }
                        }

                        // Render Lucide icons
                        this.$nextTick(() => {
                            if (window.lucide) window.lucide.createIcons();
                        });
                    },

                    getIndonesianLabel(type) {
                        const labels = {
                            'message_received': 'Pelanggan Mengirim Pesan',
                            'contact_created': 'Ada Pelanggan Baru',
                            'manual_trigger': 'Pemicu Manual',
                            'broadcast_completed': 'Siaran Selesai Terkirim',
                            'subscription_expiring': 'Masa Aktif Paket Hampir Habis',
                            'webhook_trigger': 'Data Masuk (Pemicu)',
                            'contains_text': 'Pesan Mengandung Kata Tertentu',
                            'has_tag': 'Pelanggan Memiliki Label',
                            'send_message': 'Kirim Pesan WhatsApp',
                            'generate_ai_reply': 'Biarkan AI Membalas',
                            'delay': 'Tunggu Sebelum Lanjut',
                            'add_tag': 'Tambahkan Label Pelanggan',
                            'sheets_write': 'Simpan ke Data Tersimpan',
                            'webhook': 'Kirim Data ke Aplikasi Lain',
                            'wait_reply': 'Tunggu Balasan Pelanggan',
                            'notify_admin': 'Kirim Notifikasi Admin'
                        };
                        return labels[type] || type;
                    },

                    setTrigger(type, name) {
                        this.trigger = {
                            type: type,
                            name: name,
                            config: {}
                        };
                    },

                    addStep(type, name) {
                        const isCondition = ['contains_text', 'has_tag'].includes(type);

                        // Verify package limits for actions
                        if (!isCondition) {
                            const actionTypes = ['send_message', 'generate_ai_reply', 'delay', 'add_tag', 'sheets_write', 'webhook'];
                            const actionNodesCount = this.steps.filter(s => actionTypes.includes(s.type)).length;
                            const maxActions = this.packageSlug === 'basic' ? 3 : 5;
                            if (!['business', 'business-ai'].includes(this.packageSlug) && actionNodesCount >= maxActions) {
                                this.message = {
                                    text: `Batas paket Anda tercapai! Paket ${this.packageSlug.toUpperCase()} hanya dapat memuat maksimal ${maxActions} tindakan dalam satu aturan.`,
                                    type: 'error'
                                };
                                return;
                            }
                        }

                        // Create default configs
                        let defaultConfig = {};
                        if (type === 'contains_text') defaultConfig = { keyword: '' };
                        if (type === 'has_tag') defaultConfig = { tag: '' };
                        if (type === 'delay') defaultConfig = { delay_seconds: 60 };
                        if (type === 'send_message') defaultConfig = { message: '', device_id: '', media_url: '', read_receipt: false, typing_indicator: false };
                        if (type === 'generate_ai_reply') defaultConfig = { system_prompt: '', temperature: 0.7, max_tokens: 300, use_main_ai: false };
                        if (type === 'add_tag') defaultConfig = { tag: '' };
                        if (type === 'sheets_write') {
                            defaultConfig = {
                                sheet_name: '',
                                columns: []
                            };
                        }
                        if (type === 'webhook') defaultConfig = { method: 'POST', url: '', headers: {}, payload: '' };
                        if (type === 'wait_reply') defaultConfig = {};
                        if (type === 'notify_admin') defaultConfig = { notify_dashboard: true, notify_whatsapp: false, notify_email: false, message: '', admin_phone: '', admin_email: '', device_id: '' };

                        this.steps.push({
                            id: (isCondition ? 'node_condition_' : 'action_') + Date.now() + '_' + Math.floor(Math.random() * 100),
                            type: type,
                            name: this.getIndonesianLabel(type),
                            config: defaultConfig
                        });

                        this.$nextTick(() => {
                            if (window.lucide) window.lucide.createIcons();
                        });
                    },

                    removeStep(index) {
                        this.steps.splice(index, 1);
                        this.$nextTick(() => {
                            if (window.lucide) window.lucide.createIcons();
                        });
                    },

                    moveStep(fromIndex, toIndex) {
                        if (fromIndex === null || fromIndex === toIndex || fromIndex < 0 || toIndex < 0 || fromIndex >= this.steps.length || toIndex >= this.steps.length) return;
                        const element = this.steps.splice(fromIndex, 1)[0];
                        this.steps.splice(toIndex, 0, element);
                    },

                    async saveWorkflow() {
                        if (!this.trigger.type) {
                            this.message = { text: 'Pilih pemicu (JIKA TERJADI) sebelum menyimpan aturan otomatis!', type: 'error' };
                            return;
                        }

                        // Validate contains_text keyword limits across all steps
                        for (let i = 0; i < this.steps.length; i++) {
                            const step = this.steps[i];
                            if (step.type === 'contains_text') {
                                const kw = step.config.keyword || '';
                                const parts = kw.split(',').map(p => p.trim()).filter(p => p.length > 0);
                                if (this.packageSlug === 'basic' && parts.length > 1) {
                                    this.message = {
                                        text: 'Paket Basic dibatasi maksimal 1 kata kunci. Silakan hapus tanda koma.',
                                        type: 'error'
                                    };
                                    return;
                                }
                                if (['pro', 'pro-ai'].includes(this.packageSlug) && parts.length > 5) {
                                    this.message = {
                                        text: 'Paket Pro dibatasi maksimal 5 kata kunci (pisahkan dengan koma).',
                                        type: 'error'
                                    };
                                    return;
                                }
                            }
                        }

                        // Validate action limits
                        const actionTypes = ['send_message', 'generate_ai_reply', 'delay', 'add_tag', 'sheets_write', 'webhook'];
                        const actionNodesCount = this.steps.filter(s => actionTypes.includes(s.type)).length;
                        if (this.packageSlug === 'basic' && actionNodesCount > 3) {
                            this.message = {
                                text: 'Paket Basic dibatasi maksimal 3 Tindakan (MAKA LAKUKAN) per Aturan. Silakan upgrade paket Anda.',
                                type: 'error'
                            };
                            return;
                        }
                        if (['pro', 'pro-ai'].includes(this.packageSlug) && actionNodesCount > 5) {
                            this.message = {
                                text: 'Paket Pro dibatasi maksimal 5 Tindakan (MAKA LAKUKAN) per Aturan. Silakan upgrade ke paket Business.',
                                type: 'error'
                            };
                            return;
                        }

                        this.saving = true;
                        this.message.text = '';

                        // Construct nodes and connections payload
                        let nodes = [];
                        let connections = [];

                        // Add trigger node
                        const triggerId = 'node_trigger';
                        nodes.push({
                            id: triggerId,
                            type: this.trigger.type,
                            configuration: this.trigger.config,
                            x: 100,
                            y: 100
                        });

                        let lastSourceNodeId = triggerId;
                        let lastSourcePort = 'output';
                        let currentY = 250;

                        this.steps.forEach((step, idx) => {
                            const stepId = step.id || ((['contains_text', 'has_tag'].includes(step.type) ? 'node_condition_' : 'action_') + idx);
                            nodes.push({
                                id: stepId,
                                type: step.type,
                                configuration: step.config,
                                x: 100,
                                y: currentY
                            });

                            connections.push({
                                sourceId: lastSourceNodeId,
                                targetId: stepId,
                                sourcePort: lastSourcePort,
                                targetPort: 'input'
                            });

                            lastSourceNodeId = stepId;
                            lastSourcePort = ['contains_text', 'has_tag'].includes(step.type) ? 'yes' : 'output';
                            currentY += 150;
                        });

                        try {
                            const response = await fetch("{{ route('dashboard.automation.save', $automation->id) }}", {
                                method: 'PUT',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({ nodes, connections })
                            });

                            const data = await response.json();
                            if (data.success) {
                                this.message = { text: 'Aturan otomatisasi berhasil disimpan!', type: 'success' };
                            } else {
                                this.message = { text: data.error || 'Gagal menyimpan aturan otomatisasi.', type: 'error' };
                            }
                        } catch (err) {
                            this.message = { text: 'Koneksi terputus. Gagal menyimpan data.', type: 'error' };
                        } finally {
                            this.saving = false;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                    }
                };
            }
        </script>
@endsection