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

                {{-- AI Instructions --}}
                <div class="space-y-2">
                    <div class="flex justify-between items-center">
                        <label for="ai_instruction" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Instruksi Khusus AI Follow Up</label>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"><span id="char-count">{{ strlen($campaign->ai_instruction) }}</span> / {{ $limits['prompt_max'] }}</span>
                    </div>
                    <textarea name="ai_instruction" id="ai_instruction" rows="5" required maxlength="{{ $limits['prompt_max'] }}"
                        placeholder="Contoh: Tanyakan apakah ada kendala yang dihadapi dalam mencoba nexabot. Berikan penawaran diskon 10% jika mereka melakukan transaksi hari ini."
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
