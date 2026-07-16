@extends('layouts.admin')

@section('title', 'Edit Paket AI: ' . $aiPackage->name)

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('admin.ai-packages.index') }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg d-inline-flex align-items-center gap-1.5 font-bold mb-3">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
        <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Edit Paket AI: {{ $aiPackage->name }}</h1>
        <p class="text-muted dark:text-slate-400 mb-0">Ubah spesifikasi, harga, batasan Vision, dan status Coming Soon untuk paket AI ini.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <h5 class="alert-heading font-bold text-sm mb-1">Periksa Inputan Anda!</h5>
            <ul class="mb-0 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl">
                <div class="card-body p-4">
                    <form action="{{ route('admin.ai-packages.update', $aiPackage) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-4">
                            {{-- Basic Info --}}
                            <div class="col-md-6">
                                <label for="name" class="form-label font-bold text-slate-700 dark:text-slate-300">Nama Paket AI <span class="text-rose-500">*</span></label>
                                <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="name" name="name" value="{{ old('name', $aiPackage->name) }}" placeholder="Contoh: AI Vision" required>
                            </div>

                            <div class="col-md-6">
                                <label for="slug" class="form-label font-bold text-slate-700 dark:text-slate-300">Slug (Unique) <span class="text-rose-500">*</span></label>
                                <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="slug" name="slug" value="{{ old('slug', $aiPackage->slug) }}" placeholder="Contoh: ai-vision" required>
                            </div>

                            <div class="col-md-4">
                                <label for="price" class="form-label font-bold text-slate-700 dark:text-slate-300">Harga Paket (Rupiah) <span class="text-rose-500">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-start-xl">Rp</span>
                                    <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-end-xl py-2.5" id="price" name="price" value="{{ old('price', $aiPackage->price) }}" min="0" required>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="duration_days" class="form-label font-bold text-slate-700 dark:text-slate-300">Durasi (Hari) <span class="text-rose-500">*</span></label>
                                <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="duration_days" name="duration_days" value="{{ old('duration_days', $aiPackage->duration_days) }}" min="1" required>
                            </div>

                            <div class="col-md-4">
                                <label for="sort_order" class="form-label font-bold text-slate-700 dark:text-slate-300">Sort Order <span class="text-rose-500">*</span></label>
                                <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="sort_order" name="sort_order" value="{{ old('sort_order', $aiPackage->sort_order) }}" min="0" required>
                            </div>

                            <div class="col-md-4">
                                <label for="vision_limit" class="form-label font-bold text-slate-700 dark:text-slate-300">Vision AI Limit (Request) <span class="text-rose-500">*</span></label>
                                <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="vision_limit" name="vision_limit" value="{{ old('vision_limit', $aiPackage->vision_limit) }}" min="-1" required>
                                <small class="text-slate-400 text-xs">Isi -1 untuk Unlimited, 0 jika tidak didukung.</small>
                            </div>

                            <div class="col-md-4">
                                <label for="text_limit" class="form-label font-bold text-slate-700 dark:text-slate-300">Text AI Limit (Request) <span class="text-rose-500">*</span></label>
                                <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="text_limit" name="text_limit" value="{{ old('text_limit', $aiPackage->text_limit) }}" min="-1" required>
                                <small class="text-slate-400 text-xs">Isi -1 untuk Unlimited.</small>
                            </div>

                            <div class="col-md-4">
                                <label for="status" class="form-label font-bold text-slate-700 dark:text-slate-300">Status <span class="text-rose-500">*</span></label>
                                <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="status" name="status" required>
                                    <option value="active" {{ old('status', $aiPackage->status) === 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="coming_soon" {{ old('status', $aiPackage->status) === 'coming_soon' ? 'selected' : '' }}>Coming Soon</option>
                                    <option value="inactive" {{ old('status', $aiPackage->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label font-bold text-slate-700 dark:text-slate-300">Deskripsi Paket AI</label>
                                <textarea class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl" id="description" name="description" rows="3" placeholder="Masukkan deskripsi detail paket...">{{ old('description', $aiPackage->description) }}</textarea>
                            </div>

                            {{-- Boolean Flags --}}
                            <div class="col-12 mt-4">
                                <h3 class="h6 font-extrabold text-slate-800 dark:text-slate-100 uppercase tracking-wider mb-0">Fitur & Layanan AI</h3>
                                <hr class="border-slate-100 dark:border-slate-700 my-2">
                            </div>

                            {{-- Popular & Enterprise Checkboxes --}}
                            <div class="col-md-6">
                                <div class="form-check form-switch p-3 bg-purple-500/5 rounded-xl border border-purple-500/10">
                                    <input class="form-check-input" type="checkbox" id="is_popular" name="is_popular" value="1" {{ old('is_popular', $aiPackage->is_popular) ? 'checked' : '' }}>
                                    <label class="form-check-label font-bold text-slate-700 dark:text-slate-300" for="is_popular">Set as Popular Package</label>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-check form-switch p-3 bg-indigo-500/5 rounded-xl border border-indigo-500/10">
                                    <input class="form-check-input" type="checkbox" id="is_enterprise" name="is_enterprise" value="1" {{ old('is_enterprise', $aiPackage->is_enterprise) ? 'checked' : '' }}>
                                    <label class="form-check-label font-bold text-slate-700 dark:text-slate-300" for="is_enterprise">Set as Enterprise Package</label>
                                </div>
                            </div>

                            {{-- List of feature flags --}}
                            @php
                                $featureList = [
                                    'has_ai_chat' => 'Akses AI Chat Console',
                                    'has_ai_auto_reply' => 'Smart AI Auto Reply WhatsApp',
                                    'has_faq' => 'Integrasi FAQ List AI',
                                    'has_knowledge_base' => 'Knowledge Base AI (Dokumen & URL)',
                                    'has_basic_prompt' => 'Custom System Prompting',
                                    'has_ai_reply_suggestions' => 'AI Reply Suggestions (Inbox)',
                                    'has_ai_memory' => 'AI Memory (Ingat Info Chat)',
                                    'has_conversation_context' => 'Konteks Percakapan Panjang',
                                    'has_translation' => 'Terjemahan Bahasa Otomatis',
                                    'has_summary' => 'Ringkasan Chat Prospek',
                                    'has_vision_ai' => 'Akses Fitur Vision AI',
                                    'has_ocr' => 'Optical Character Recognition (OCR)',
                                    'has_document_reader' => 'Membaca File PDF/Dokumen',
                                    'has_invoice_reader' => 'Membaca Nota/Invoice Pembayaran',
                                    'has_screenshot_reader' => 'Membaca Screenshot Bukti Transfer',
                                    'has_product_image_analysis' => 'Analisis Gambar Produk',
                                    'has_identity_card_reader' => 'Membaca KTP/Kartu Identitas',
                                    'has_ai_lead_scoring' => 'AI Lead Scoring & Klasifikasi',
                                    'has_ai_sentiment_analysis' => 'AI Analisis Sentimen Pelanggan',
                                    'has_ai_business_insight' => 'AI Analisis Insight Bisnis',
                                    'has_ai_recommendation_engine' => 'AI Recommendation Engine',
                                    'has_dedicated_ai_resource' => 'Dedicated Resource & High Speed',
                                    'has_priority_processing' => 'Antrian Prioritas Request',
                                    'has_dedicated_ai_model' => 'Custom AI Model Integration',
                                    'has_topup_credits' => 'Bisa Top-up Kuota Kredit',
                                ];
                            @endphp

                            @foreach($featureList as $key => $label)
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="{{ $key }}" name="{{ $key }}" value="1" {{ old($key, $aiPackage->$key) ? 'checked' : '' }}>
                                        <label class="form-check-label text-slate-700 dark:text-slate-300" for="{{ $key }}">
                                            {{ $label }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach

                            <div class="col-12 mt-4 text-end">
                                <button type="submit" class="btn btn-emerald px-5 py-2.5 rounded-xl font-bold">
                                    Update Paket AI
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl mb-4">
                <div class="card-body p-4 text-center">
                    <div class="p-3 bg-purple-500/10 text-purple-600 rounded-xl d-inline-block mb-3">
                        <i data-lucide="users" class="w-8 h-8"></i>
                    </div>
                    <h3 class="h6 font-extrabold text-slate-700 dark:text-slate-300 mb-1">Subscriber Aktif</h3>
                    <h2 class="h3 font-black text-slate-900 dark:text-slate-100 mb-0">{{ $subscriberCount }}</h2>
                    <p class="text-xs text-muted mt-1">Client yang saat ini aktif menggunakan paket AI ini.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
