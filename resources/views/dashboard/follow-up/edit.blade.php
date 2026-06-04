@extends('dashboard.layout')

@section('title', 'Edit Campaign Follow Up')
@section('page_title', 'Edit Campaign Follow Up')

@section('content')
<div class="max-w-4xl mx-auto space-y-8 animate-fadeIn">

    {{-- Back Link & Header --}}
    <div class="flex flex-col gap-4">
        <a href="{{ route('dashboard.follow-up.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-slate-800 transition">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            Kembali ke AI Follow Up
        </a>
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Edit Campaign</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">Ubah pemicu, batasan follow-up, atau perbarui instruksi AI untuk campaign ini.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {{-- Form Box --}}
        <div class="lg:col-span-2 bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm space-y-6">
            <form action="{{ route('dashboard.follow-up.update', $campaign->id) }}" method="POST" id="campaign-form" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Campaign Name --}}
                <div class="space-y-2">
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Nama Campaign</label>
                    <input type="text" name="name" id="name" required value="{{ old('name', $campaign->name) }}" placeholder="Contoh: Follow Up Prospek Paket Pro"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none">
                </div>

                {{-- Run Condition --}}
                <div class="space-y-2">
                    <label for="run_condition" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Kondisi / Pemicu</label>
                    <select name="run_condition" id="run_condition" required
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none">
                        <option value="no_reply" {{ old('run_condition', $campaign->run_condition) === 'no_reply' ? 'selected' : '' }}>Tidak Membalas (Last message is from bot/agent)</option>
                        <option value="no_buy" {{ old('run_condition', $campaign->run_condition) === 'no_buy' ? 'selected' : '' }} {{ !$limits['tag_based'] ? 'disabled' : '' }}>Tidak Membeli (Tag: bukan Customer/Buyer) {{ !$limits['tag_based'] ? '🔒' : '' }}</option>
                        <option value="no_respond_offer" {{ old('run_condition', $campaign->run_condition) === 'no_respond_offer' ? 'selected' : '' }} {{ !$limits['tag_based'] ? 'disabled' : '' }}>Tidak Merespon Penawaran {{ !$limits['tag_based'] ? '🔒' : '' }}</option>
                        <option value="all_prospects" {{ old('run_condition', $campaign->run_condition) === 'all_prospects' ? 'selected' : '' }}>Semua Prospek Quiet</option>
                    </select>
                    @if(!$limits['tag_based'])
                        <p class="text-[10px] text-amber-600 font-semibold mt-1 flex items-center gap-1">
                            <i data-lucide="lock" class="w-3 h-3"></i> Kondisi berbasis tag membutuhkan paket premium Pro / Business.
                        </p>
                    @endif
                </div>

                {{-- Delay Value & Unit --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Waktu Tunggu (Delay)</label>
                    <div class="flex gap-3">
                        <div class="w-2/3">
                            <input type="number" name="delay_value" id="delay_value" min="1" required
                                value="{{ $limits['delay_fixed'] ? 24 : old('delay_value', $campaign->delay_value) }}" 
                                {{ $limits['delay_fixed'] ? 'disabled' : '' }}
                                class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none disabled:opacity-75 disabled:cursor-not-allowed">
                        </div>
                        <div class="w-1/3">
                            <select name="delay_unit" id="delay_unit" {{ $limits['delay_fixed'] ? 'disabled' : '' }}
                                class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none disabled:opacity-75 disabled:cursor-not-allowed">
                                <option value="minutes" {{ old('delay_unit', $campaign->delay_unit) === 'minutes' ? 'selected' : '' }}>Menit</option>
                                <option value="hours" {{ ($limits['delay_fixed'] || old('delay_unit', $campaign->delay_unit) === 'hours') ? 'selected' : '' }}>Jam</option>
                                <option value="days" {{ old('delay_unit', $campaign->delay_unit) === 'days' ? 'selected' : '' }}>Hari</option>
                            </select>
                        </div>
                    </div>
                    @if($limits['delay_fixed'])
                        <p class="text-[10px] text-slate-400 font-medium mt-1">🔒 Paket Basic dibatasi ke delay tetap 24 Jam.</p>
                        <input type="hidden" name="delay_value" value="24">
                        <input type="hidden" name="delay_unit" value="hours">
                    @endif
                </div>

                {{-- Max Follow Up count --}}
                <div class="space-y-2">
                    <label for="max_follow_up" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Maksimal Jumlah Follow Up</label>
                    <select name="max_follow_up" id="max_follow_up" {{ $limits['delay_fixed'] ? 'disabled' : '' }}
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none disabled:opacity-75 disabled:cursor-not-allowed">
                        @php
                            $maxSteps = min($limits['steps_max'], 10);
                        @endphp
                        @for($i = 1; $i <= $maxSteps; $i++)
                            <option value="{{ $i }}" {{ old('max_follow_up', $campaign->max_follow_up) == $i ? 'selected' : '' }}>{{ $i }} Kali</option>
                        @endfor
                    </select>
                    @if($limits['delay_fixed'])
                        <p class="text-[10px] text-slate-400 font-medium mt-1">🔒 Paket Basic dibatasi ke maks 1 kali follow up.</p>
                        <input type="hidden" name="max_follow_up" value="1">
                    @else
                        <p class="text-[10px] text-slate-400 font-medium mt-1">Jumlah pesan follow-up maksimum yang akan dikirim sebelum pelanggan merespon.</p>
                    @endif
                </div>

                <style>
                    [x-cloak] { display: none !important; }
                    @keyframes scaleUp {
                        from { transform: scale(0.95); opacity: 0; }
                        to { transform: scale(1); opacity: 1; }
                    }
                    .animate-scaleUp {
                        animation: scaleUp 0.2s ease-out forwards;
                    }
                </style>

                {{-- Template Follow Up Grid --}}
                <div class="space-y-4" x-data="{ showAll: false, activeId: null, previewTemplate: null }">
                    <div class="flex justify-between items-center">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Template Follow Up</label>
                    </div>

                    {{-- Cards Grid --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($templates as $index => $template)
                            @if($template->name !== 'Custom')
                                <div class="bg-white border rounded-2xl p-5 flex flex-col justify-between transition-all duration-200 relative"
                                     x-show="showAll || {{ $index < 6 ? 'true' : 'false' }}"
                                     :class="activeId === {{ $template->id }} ? 'border-emerald-500 ring-2 ring-emerald-500/10' : 'border-slate-200 hover:border-slate-300 shadow-sm'">
                                    
                                    {{-- Active Pill --}}
                                    <div class="absolute top-4 right-4" x-show="activeId === {{ $template->id }}" x-cloak>
                                        <span class="px-2.5 py-0.5 bg-emerald-500 text-white text-[9px] font-extrabold rounded-md tracking-wider">ACTIVE</span>
                                    </div>

                                    <div class="space-y-3">
                                        {{-- Icon and Name --}}
                                        <div class="flex items-start gap-3.5">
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
                                            @endphp
                                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 text-lg {{ $colorClass }}">
                                                @if($template->color === 'blue') 💬
                                                @elseif($template->color === 'green') 📈
                                                @elseif($template->color === 'purple') 🎓
                                                @elseif($template->color === 'orange') 🍔
                                                @elseif($template->color === 'pink') 🛍️
                                                @elseif($template->color === 'cyan') 📅
                                                @elseif($template->color === 'yellow') ✈️
                                                @elseif($template->color === 'teal') 🏥
                                                @elseif($template->color === 'indigo') 🏠
                                                @elseif($template->color === 'red') 💳
                                                @elseif($template->color === 'rose') 💖
                                                @else ⚙️
                                                @endif
                                            </div>
                                            <div class="pr-12">
                                                <h4 class="font-bold text-slate-800 text-sm leading-snug">{{ $template->name }}</h4>
                                                <p class="text-xs text-slate-500 font-medium leading-relaxed mt-1 line-clamp-2">
                                                    {{ $template->description }}
                                                </p>
                                            </div>
                                        </div>

                                        {{-- Badges --}}
                                        <div class="flex flex-wrap gap-1.5 pt-1">
                                            <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-[10px] rounded-md font-semibold">{{ $template->badge }}</span>
                                            <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-[10px] rounded-md font-semibold">{{ $template->category }}</span>
                                        </div>
                                    </div>

                                    {{-- Buttons --}}
                                    <div class="grid grid-cols-2 gap-2 mt-4 pt-2 border-t border-slate-50">
                                        <button type="button" 
                                                @click="previewTemplate = { name: {{ json_encode($template->name) }}, prompt: {{ json_encode($template->prompt) }} }"
                                                class="w-full py-2 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold rounded-xl transition duration-150 border border-slate-100">
                                            Preview
                                        </button>
                                        <button type="button"
                                                @click="activeId = {{ $template->id }}; selectTemplate({{ json_encode($template->prompt) }})"
                                                class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition duration-150 shadow-sm shadow-emerald-600/5">
                                            Gunakan
                                        </button>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    {{-- Toggle Show All button --}}
                    @if(count($templates) > 6)
                        <button type="button" @click="showAll = !showAll"
                                class="w-full py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold rounded-xl transition duration-150 border border-emerald-100 text-center">
                            <span x-text="showAll ? 'Tampilkan Lebih Sedikit' : 'View All ({{ count($templates) - 1 }} templates)'"></span>
                        </button>
                    @endif

                    {{-- Hidden template select to maintain original logic --}}
                    <input type="hidden" name="template_id" :value="activeId">

                    {{-- Preview Modal --}}
                    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 p-4"
                         x-show="previewTemplate !== null"
                         x-cloak
                         style="display: none;">
                        <div class="bg-white rounded-3xl max-w-lg w-full p-6 md:p-8 shadow-2xl border border-slate-100 space-y-4 animate-scaleUp">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                                <h3 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                                    <span>👁️</span> Preview Template: <span class="text-emerald-600" x-text="previewTemplate?.name"></span>
                                </h3>
                                <button type="button" @click="previewTemplate = null" class="text-slate-400 hover:text-slate-600 text-sm font-bold">✕</button>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4 max-h-60 overflow-y-auto">
                                <pre class="text-xs text-slate-600 font-semibold whitespace-pre-wrap leading-relaxed font-sans" x-text="previewTemplate?.prompt"></pre>
                            </div>
                            <div class="flex justify-end pt-2">
                                <button type="button" @click="previewTemplate = null"
                                        class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- AI Instructions --}}
                <div class="space-y-2">
                    <div class="flex justify-between items-center">
                        <label for="ai_instruction" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">SYSTEM PROMPT (edit bebas setelah pilih template)</label>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"><span id="char-count">{{ strlen($campaign->ai_instruction) }}</span> / {{ $limits['prompt_max'] }}</span>
                    </div>
                    <textarea name="ai_instruction" id="ai_instruction" rows="8" required maxlength="{{ $limits['prompt_max'] }}"
                        placeholder="Pilih template di atas atau tulis system prompt Anda sendiri..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white rounded-2xl text-sm font-semibold transition duration-200 outline-none resize-none leading-relaxed">{{ old('ai_instruction', $campaign->ai_instruction) }}</textarea>
                    <p class="text-[10px] text-slate-400 font-medium">Beri tahu AI bagaimana menyusun pesan follow up, gaya bahasa, penawaran khusus, atau materi promosi.</p>
                </div>

                {{-- Action Buttons --}}
                <div class="flex items-center justify-between border-t border-slate-100 pt-6">
                    <button type="button" onclick="generatePreview()" id="preview-btn" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2">
                        <i data-lucide="sparkles" class="w-4 h-4 text-emerald-600"></i>
                        Simulasikan Hasil AI
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2 shadow-md shadow-emerald-600/10">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        {{-- Preview Box --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col h-full space-y-4">
            <div class="flex items-center gap-2 text-slate-800 font-extrabold text-sm border-b border-slate-50 pb-3">
                <i data-lucide="eye" class="w-4 h-4 text-emerald-600"></i>
                <span>Simulator Preview</span>
            </div>
            
            <p class="text-xs text-slate-400 font-medium leading-relaxed">Preview pesan follow-up yang akan dibuat AI menggunakan instruksi Anda, dengan mensimulasikan riwayat chat Budi Santoso.</p>
            
            {{-- Simulated chat bubble --}}
            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 space-y-4 flex-1 overflow-y-auto max-h-72">
                <div class="text-[10px] font-bold text-slate-400 text-center uppercase tracking-widest my-1 font-medium">Riwayat Chat</div>
                
                <div class="flex flex-col gap-2.5">
                    <div class="self-start bg-slate-200/60 text-slate-800 px-3 py-2 rounded-2xl rounded-tl-none text-xs max-w-[80%] font-medium">
                        Halo, berapa harga Paket Pro nexabot?
                    </div>
                    <div class="self-end bg-emerald-600 text-white px-3 py-2 rounded-2xl rounded-tr-none text-xs max-w-[80%] font-medium">
                        Halo Kak Budi! Paket Pro NexaBot seharga Rp99.000/bulan dengan fitur lengkap AI, WA Automation, dan Data AI.
                    </div>
                    <div class="self-start bg-slate-200/60 text-slate-800 px-3 py-2 rounded-2xl rounded-tl-none text-xs max-w-[80%] font-medium">
                        Apakah bisa dicoba gratis?
                    </div>
                    <div class="self-end bg-emerald-600 text-white px-3 py-2 rounded-2xl rounded-tr-none text-xs max-w-[80%] font-medium text-right">
                        Tentu bisa Kak! Silakan daftar akun dan aktifkan paket Basic gratis untuk mencoba fitur WA automation dasar.
                    </div>
                </div>

                {{-- Generated preview response --}}
                <div id="ai-response-container" class="hidden border-t border-slate-200/80 pt-4 mt-2">
                    <div class="text-[10px] font-bold text-slate-400 text-center uppercase tracking-widest my-1 mb-2">Simulasi Pesan Follow-Up</div>
                    <div class="self-end bg-blue-600 text-white px-3 py-2.5 rounded-2xl rounded-tr-none text-xs max-w-[85%] font-medium leading-relaxed ml-auto shadow-sm" id="ai-response-text">
                        ...
                    </div>
                </div>
            </div>

            <div id="loading-preview" class="hidden py-4 text-center text-xs text-slate-400 font-semibold flex items-center justify-center gap-2">
                <div class="w-4 h-4 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
                Menghubungi AI Engine...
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

    instructionField.addEventListener('input', function() {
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
