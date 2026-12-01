@extends('dashboard.layout')

@section('content')
    <div class="text-slate-800" x-data="aiSettingsPage()">
        <div class="max-w-7xl mx-auto">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 pb-6 border-b border-slate-200">
                <div>
                    <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight flex items-center gap-3">
                        <span class="p-2 bg-emerald-50 text-emerald-600 rounded-lg border border-emerald-100">
                            <i data-lucide="brain-circuit" class="w-7 h-7"></i>
                        </span>
                        AI Settings
                    </h1>
                    <p class="text-slate-500 mt-2 text-sm">
                        Connect your preferred AI provider, select models, and customize your automated virtual assistant.
                    </p>
                </div>
                <div class="mt-4 md:mt-0 flex flex-wrap items-center gap-3 shrink-0">
                    <div
                        class="flex items-center gap-2 bg-white border border-slate-200 px-3.5 py-1.5 rounded-full text-xs font-semibold text-slate-600 shadow-sm whitespace-nowrap">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0"
                            :class="isEnabled ? 'bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]' : 'bg-slate-400'"></span>
                        <span x-text="isEnabled ? 'AI Auto Reply Enabled' : 'AI Auto Reply Disabled'"></span>
                    </div>
                    <button @click="toggleAI()"
                        class="px-4 py-2 text-xs font-bold rounded-lg transition-all shadow-sm border whitespace-nowrap"
                        :class="isEnabled ? 'bg-red-50 hover:bg-red-100 text-red-600 border-red-200' : 'bg-emerald-600 hover:bg-emerald-500 text-white border-transparent'">
                        <span x-text="isEnabled ? 'Disable AI' : 'Enable AI'"></span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <!-- Left 2 Columns: Settings Canvas -->
                <div class="lg:col-span-2 space-y-8">

                    <!-- SECTION 0: AI Engine Selection -->
                    <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm relative">
                        <div
                            class="absolute top-0 left-0 right-0 h-[3px] bg-gradient-to-r from-indigo-500 via-purple-500 to-emerald-500 rounded-t-2xl">
                        </div>
                        <div class="mb-5">
                            <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                                <i data-lucide="cog" class="w-5 h-5 text-indigo-600"></i>
                                AI Engine Selection
                            </h2>
                            <p class="text-slate-500 text-xs mt-1">
                                Pilih engine AI yang ingin digunakan untuk memproses pesan masuk dan otomasi chatbot Anda.
                            </p>
                        </div>

                        <!-- Engine Grid (Radio Cards) -->
                        @if($aiSetting->isDeprecatedAiServerSaya())
                            <div class="mb-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium flex items-center gap-2.5">
                                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 flex-shrink-0"></i>
                                <span>Engine AI Server Saya sudah tidak tersedia, silakan pilih Cloud AI atau 9Router.</span>
                            </div>
                        @endif
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Card 1: Cloud AI (BYOK) -->
                            <div @click="selectEngine('byok')"
                                class="relative border-2 rounded-xl p-5 cursor-pointer transition-all duration-300 hover:shadow-md flex flex-col justify-between"
                                :class="aiEngine === 'byok' ? 'border-indigo-600 bg-indigo-50/20' : 'border-slate-200 hover:border-slate-300 bg-white'">
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                                        :class="aiEngine === 'byok' ? 'bg-indigo-100 text-indigo-600' : 'bg-slate-100 text-slate-500'">
                                        <i data-lucide="cloud" class="w-6 h-6"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                                            Cloud AI (BYOK)
                                            <span x-show="aiEngine === 'byok'"
                                                class="w-2 h-2 rounded-full bg-indigo-600 animate-ping"></span>
                                        </h3>
                                        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                                            Menggunakan API Key Anda sendiri dari provider cloud (Google Gemini, OpenAI,
                                            Claude, DeepSeek, dll.).
                                        </p>
                                    </div>
                                </div>
                                <div class="mt-4 flex items-center justify-between pt-3 border-t border-slate-100">
                                    <span
                                        class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 bg-indigo-100/50 px-2 py-0.5 rounded-full">Cloud</span>
                                    <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center"
                                        :class="aiEngine === 'byok' ? 'border-indigo-600' : 'border-slate-300'">
                                        <div x-show="aiEngine === 'byok'" class="w-2.5 h-2.5 rounded-full bg-indigo-600">
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <!-- Card 4: AI 9Router -->
                            <div @click="selectEngine('ai_9router')"
                                class="relative border-2 rounded-xl p-5 cursor-pointer transition-all duration-300 hover:shadow-md flex flex-col justify-between"
                                :class="(!canAccessAIServer || !nineRouterConfigured) ? 'border-slate-200 bg-slate-50/50 opacity-70 cursor-not-allowed' : (aiEngine === 'ai_9router' ? 'border-purple-600 bg-purple-50/20' : 'border-slate-200 hover:border-slate-300 bg-white')">
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                                        :class="aiEngine === 'ai_9router' && canAccessAIServer && nineRouterConfigured ? 'bg-purple-100 text-purple-600' : 'bg-slate-100 text-slate-500'">
                                        <i data-lucide="globe" class="w-6 h-6"></i>
                                    </div>
                                    <div class="flex-grow">
                                        <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                                            Nexa AI
                                            <span x-show="aiEngine === 'ai_9router' && canAccessAIServer && nineRouterConfigured"
                                                class="w-2 h-2 rounded-full bg-purple-600 animate-ping"></span>
                                        </h3>
                                        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                                            Menggunakan AI Router milik Nexa.
                                        </p>
                                        <template x-if="!nineRouterConfigured">
                                            <p class="text-[11px] text-amber-600 font-semibold mt-2 flex items-center gap-1">
                                                <i data-lucide="alert-triangle" class="w-3.5 h-3.5 flex-shrink-0"></i>
                                                <span>9Router belum dikonfigurasi</span>
                                            </p>
                                        </template>
                                        <template x-if="nineRouterConfigured && !canAccessAIServer">
                                            <p class="text-[11px] text-rose-600 font-semibold mt-2 flex items-center gap-1">
                                                <i data-lucide="alert-triangle" class="w-3.5 h-3.5 flex-shrink-0"></i>
                                                <span>Fitur terkunci. Upgrade ke paket AI untuk mengaktifkan kembali.</span>
                                            </p>
                                        </template>
                                    </div>
                                </div>
                                <div class="mt-4 flex items-center justify-between pt-3 border-t border-slate-100">
                                    <span
                                        class="text-[10px] font-bold uppercase tracking-wider text-purple-600 bg-purple-100/50 px-2 py-0.5 rounded-full">Nexa
                                        AI</span>
                                    <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center"
                                        :class="(!canAccessAIServer || !nineRouterConfigured) ? 'border-slate-300 bg-slate-100' : (aiEngine === 'ai_9router' ? 'border-purple-600' : 'border-slate-300')">
                                        <div x-show="aiEngine === 'ai_9router' && canAccessAIServer && nineRouterConfigured"
                                            class="w-2.5 h-2.5 rounded-full bg-purple-600"></div>
                                        <div x-show="!canAccessAIServer || !nineRouterConfigured"
                                            class="w-2.5 h-2.5 flex items-center justify-center"><i data-lucide="lock"
                                                class="w-2.5 h-2.5 text-slate-400"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 1: AI Provider Selection -->
                    <div x-show="aiEngine === 'byok'" x-transition
                        class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm relative">
                        <div
                            class="absolute top-0 left-0 right-0 h-[3px] bg-gradient-to-r from-emerald-500 via-teal-500 to-green-500 rounded-t-2xl">
                        </div>
                        @if(!empty($deprecatedProviderNotices))
                            @foreach($deprecatedProviderNotices as $notice)
                                <div class="mb-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium flex items-center gap-2.5">
                                    <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 flex-shrink-0"></i>
                                    <span>{{ $notice }}</span>
                                </div>
                            @endforeach
                        @endif
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                                    <i data-lucide="cpu" class="w-5 h-5 text-emerald-600"></i>
                                    1. Select AI Provider
                                </h2>
                                <p class="text-slate-500 text-xs mt-1">Search and pick the provider to connect in seconds.
                                </p>
                            </div>
                            <span
                                class="text-xs bg-slate-50 border border-slate-200 px-2.5 py-1 rounded-md text-slate-600 font-mono">
                                Connected: <span class="text-slate-900 font-bold"
                                    x-text="Object.keys(connections).length"></span> / <span
                                    x-text="providerLimit === 999999 ? '∞' : providerLimit"></span>
                            </span>
                        </div>

                        <!-- Provider Search Dropdown -->
                        <div class="space-y-4">
                            <!-- AI Provider Dropdown -->
                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Select
                                    Provider</label>
                                <div class="relative" @click.outside="providerDropdownOpen = false">
                                    <!-- Main Dropdown Button -->
                                    <button type="button" @click="providerDropdownOpen = !providerDropdownOpen"
                                        class="w-full px-4 py-3.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-left text-slate-700 flex items-center justify-between gap-3 transition-all duration-200 shadow-sm"
                                        :class="selectedProvider ? 'ring-1 ring-emerald-500/20 border-emerald-500/50' : ''">
                                        <div class="flex items-center gap-3 flex-1 min-w-0">
                                            <div class="w-9 h-9 rounded-lg flex items-center justify-center text-xs font-bold flex-shrink-0"
                                                :class="selectedProvider ? getCurrentProviderBg() : 'bg-slate-100 text-slate-400'">
                                                <span x-text="selectedProvider ? getCurrentProviderLogo() : '↓'"></span>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-sm font-semibold text-slate-900"
                                                    x-text="selectedProvider ? getCurrentProviderName() : 'Choose AI Provider'">
                                                </div>
                                                <div class="text-[11px] text-slate-500 truncate"
                                                    x-text="selectedProvider ? getCurrentProviderDesc() : 'Search and select'">
                                                </div>
                                            </div>
                                        </div>
                                        <i data-lucide="chevron-down"
                                            class="w-5 h-5 text-slate-400 flex-shrink-0 transition-transform"
                                            :class="providerDropdownOpen ? 'rotate-180' : ''"></i>
                                    </button>

                                    <!-- Dropdown Menu -->
                                    <div x-show="providerDropdownOpen" x-cloak x-transition
                                        class="absolute top-full left-0 right-0 mt-2 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden z-50">
                                        <!-- Search Input -->
                                        <div class="p-3 border-b border-slate-100 bg-slate-50/50">
                                            <input type="search" x-model="providerSearch" placeholder="Cari provider..."
                                                class="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm">
                                        </div>

                                        <!-- Provider List -->
                                        <div class="max-h-64 overflow-y-auto">
                                            <template x-for="provider in filteredProviders()" :key="provider.id">
                                                <button type="button"
                                                    @click="selectProvider(provider.id); providerDropdownOpen = false"
                                                    class="w-full text-left px-3.5 py-2.5 border-b border-slate-100 hover:bg-slate-50 transition-colors flex items-start gap-3"
                                                    :class="selectedProvider === provider.id ? 'bg-emerald-50 border-l-2 border-l-emerald-500' : ''">
                                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold flex-shrink-0"
                                                        :class="provider.bg">
                                                        <span x-text="provider.logo"></span>
                                                    </div>
                                                    <div class="flex-1 min-w-0">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <span class="font-semibold text-slate-800 text-sm"
                                                                x-text="provider.name"></span>
                                                            <span
                                                                class="text-[9px] uppercase tracking-wide font-bold rounded px-1.5 py-0.5 flex-shrink-0"
                                                                :class="connections[provider.id] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400'"
                                                                x-text="connections[provider.id] ? '✓' : ''"></span>
                                                        </div>
                                                        <p class="text-slate-500 text-xs mt-1 line-clamp-2"
                                                            x-text="provider.desc"></p>
                                                    </div>
                                                </button>
                                            </template>

                                            <!-- No Results -->
                                            <div x-show="filteredProviders().length === 0"
                                                class="px-3.5 py-4 text-slate-500 text-sm text-center">
                                                Tidak ada provider yang cocok
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Selected Provider Info Card -->
                            <div x-show="selectedProvider" x-transition
                                class="p-3.5 bg-emerald-50/50 border border-emerald-100 rounded-xl">
                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-lg flex items-center justify-center text-lg font-bold flex-shrink-0"
                                        :class="getCurrentProviderBg()">
                                        <span x-text="getCurrentProviderLogo()"></span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-slate-800 font-semibold text-sm" x-text="getCurrentProviderName()">
                                        </p>
                                        <p class="text-slate-500 text-xs mt-1" x-text="getCurrentProviderDesc()"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: API Key Configuration -->
                    <div x-show="aiEngine === 'byok' && selectedProvider"
                        class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm" x-transition>
                        <h2 class="text-xl font-bold text-slate-900 mb-5 flex items-center gap-2">
                            <i data-lucide="key-round" class="w-5 h-5 text-emerald-600"></i>
                            2. Configure API Key
                        </h2>

                        <div class="space-y-4">
                            <!-- Limit Warning Banner -->
                            <div x-show="hasReachedLimit()" x-transition
                                class="p-4 bg-amber-50/70 border border-amber-200/80 rounded-xl text-amber-800 text-xs flex items-start gap-2.5 mb-4 shadow-sm">
                                <i data-lucide="alert-triangle"
                                    class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5 animate-pulse"></i>
                                <div>
                                    <span class="font-bold block text-sm mb-0.5 text-amber-900">Batas Provider
                                        Tercapai</span>
                                    Anda memiliki <span class="font-bold text-slate-900"
                                        x-text="Object.keys(connections).length"></span> koneksi aktif dari maksimal <span
                                        class="font-bold text-slate-900" x-text="providerLimit"></span> yang diperbolehkan.
                                    Silakan hapus koneksi provider lain terlebih dahulu untuk menyimpan koneksi <span
                                        class="font-bold text-emerald-700" x-text="getCurrentProviderName()"></span>.
                                </div>
                            </div>

                            <!-- Custom URL for OpenAI Compatible & Ollama -->
                            <div x-show="['openai_compatible', 'ollama'].includes(selectedProvider)" x-transition>
                                <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2.5">
                                    <i data-lucide="link" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span x-text="selectedProvider === 'ollama' ? 'Ollama Server URL' : 'Base Endpoint URL'"></span>
                                </label>
                                <input type="text" x-model="customUrl"
                                    :placeholder="selectedProvider === 'ollama' ? 'e.g. http://localhost:11434' : 'e.g. http://localhost:11434/v1'"
                                    class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            </div>

                            <!-- API Key Input -->
                            <div x-show="selectedProvider !== 'ollama'" x-transition>
                                <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2.5">
                                    <i data-lucide="key-round" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>API Key</span>
                                </label>
                                <div class="relative">
                                    <input type="text" x-model="apiKey" placeholder="Paste your API key here"
                                        autocomplete="off"
                                        :style="showKey ? '' : '-webkit-text-security: disc; text-security: disc;'"
                                        class="w-full pl-4 pr-12 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm font-mono transition shadow-sm">

                                    <button type="button" @click="showKey = !showKey"
                                        class="absolute right-3 top-2.5 p-1 text-slate-400 hover:text-slate-600 transition">
                                        <i :data-lucide="showKey ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1.5">Your API key is encrypted and stored securely
                                </p>
                            </div>
                        </div>

                        <!-- Action Buttons and Status -->
                        <div class="pt-4 border-t border-slate-100">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <template x-if="validationStatus === 'validating'">
                                        <span
                                            class="inline-flex items-center text-xs text-yellow-600 font-semibold gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-yellow-500 animate-pulse"></span>
                                            Validating credentials...
                                        </span>
                                    </template>
                                    <template x-if="validationStatus === 'connected'">
                                        <span
                                            class="inline-flex items-center text-xs text-emerald-600 font-semibold gap-1.5">
                                            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                            ✓ Connected successfully
                                        </span>
                                    </template>
                                    <template x-if="validationStatus === 'invalid_key'">
                                        <span class="inline-flex items-center text-xs text-red-600 font-semibold gap-1.5">
                                            <i data-lucide="alert-circle" class="w-4 h-4"></i>
                                            Invalid API key
                                        </span>
                                    </template>
                                    <template x-if="validationStatus === 'quota_exceeded'">
                                        <span
                                            class="inline-flex items-center text-xs text-orange-600 font-semibold gap-1.5">
                                            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                                            Quota exceeded
                                        </span>
                                    </template>
                                    <template x-if="validationStatus === 'network_error'">
                                        <span class="inline-flex items-center text-xs text-red-600 font-semibold gap-1.5">
                                            <i data-lucide="wifi-off" class="w-4 h-4"></i>
                                            Network error
                                        </span>
                                    </template>
                                    <template x-if="saveErrorMessage">
                                        <span class="inline-flex items-center text-xs text-red-600 font-semibold gap-1.5">
                                            <i data-lucide="alert-circle" class="w-4 h-4"></i>
                                            <span x-text="saveErrorMessage"></span>
                                        </span>
                                    </template>
                                </div>
                                <div class="flex items-center gap-2 ml-auto">
                                    <template x-if="connections[selectedProvider]">
                                        <button @click="deleteConnection()"
                                            class="px-4 py-2 text-xs font-semibold rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 transition shadow-sm mr-2 flex items-center gap-1.5">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            <span>Hapus Koneksi</span>
                                        </button>
                                    </template>
                                    <button @click="validateApiKey()"
                                        :disabled="!apiKey || validationStatus === 'validating'"
                                        class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition shadow-sm">
                                        <i data-lucide="check" class="w-3.5 h-3.5 inline mr-1"></i>
                                        Validate
                                    </button>
                                    <button @click="saveConnection()"
                                        :disabled="!apiKey || validationStatus === 'validating' || hasReachedLimit()"
                                        class="px-5 py-2 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white disabled:opacity-50 disabled:cursor-not-allowed transition border border-transparent shadow-sm">
                                        <i data-lucide="save" class="w-3.5 h-3.5 inline mr-1.5"></i>
                                        Save
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 3: Model Selection -->
                    <div x-show="aiEngine === 'byok' && connections[selectedProvider]"
                        class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm" x-transition>
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-5">
                            <div>
                                <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                                    <i data-lucide="layers" class="w-5 h-5 text-emerald-600"></i>
                                    3. Active AI Model
                                </h2>
                                <p class="text-slate-500 text-xs mt-1.5">Choose the model for your automations</p>
                            </div>
                            <!-- Model Filter Tabs -->
                            <div class="flex flex-wrap gap-1 bg-slate-50 p-1 rounded-lg border border-slate-200 w-fit">
                                <button @click="activeFilter = 'all'; showAllModels = false;"
                                    class="px-3 py-1.5 rounded-md text-xs font-semibold transition-all"
                                    :class="activeFilter === 'all' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800'">All</button>
                                <button @click="activeFilter = 'fast'; showAllModels = false;"
                                    class="px-3 py-1.5 rounded-md text-xs font-semibold transition-all flex items-center gap-1"
                                    :class="activeFilter === 'fast' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800'">
                                    <i data-lucide="zap" class="w-3 h-3"></i>
                                    <span>Fast</span>
                                </button>
                                <button @click="activeFilter = 'cheap'; showAllModels = false;"
                                    class="px-3 py-1.5 rounded-md text-xs font-semibold transition-all flex items-center gap-1"
                                    :class="activeFilter === 'cheap' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800'">
                                    <i data-lucide="coins" class="w-3 h-3"></i>
                                    <span>Cheap</span>
                                </button>
                                <button @click="activeFilter = 'reasoning'; showAllModels = false;"
                                    class="px-3 py-1.5 rounded-md text-xs font-semibold transition-all flex items-center gap-1"
                                    :class="activeFilter === 'reasoning' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800'">
                                    <i data-lucide="brain" class="w-3 h-3"></i>
                                    <span>Smart</span>
                                </button>
                            </div>
                        </div>

                        <!-- Search Input for Active Model -->
                        <div class="mb-4 relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg class="w-4.5 h-4.5 text-slate-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" style="width: 1.125rem; height: 1.125rem;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input type="text" x-model="modelSearch" placeholder="Cari model berdasarkan nama atau ID..."
                                class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                        </div>

                        <!-- Models Grid -->
                        <div class="space-y-2.5">
                            <template
                                x-for="model in ((showAllModels || modelSearch) ? filteredModels() : filteredModels().slice(0, 5))"
                                :key="model.id">
                                <button type="button"
                                    class="w-full border rounded-lg p-4 flex items-start justify-between gap-4 transition-all duration-200"
                                    :class="[
                                                    isActiveModel(model.id) ? 'bg-emerald-50/50 border-emerald-500 shadow-sm' : 'bg-white border-slate-200 hover:border-slate-300'
                                                ]" @click="selectModel(model.id)">

                                    <div class="flex items-start gap-3 flex-1 text-left">
                                        <div class="w-5 h-5 rounded-full flex items-center justify-center border flex-shrink-0 mt-0.5"
                                            :class="isActiveModel(model.id) ? 'border-emerald-500 bg-emerald-100 text-emerald-600' : 'border-slate-300 text-slate-300'">
                                            <i data-lucide="check" class="w-3 h-3 text-emerald-600"
                                                x-show="isActiveModel(model.id)"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2 mb-1.5">
                                                <span class="font-bold text-slate-800 text-sm" x-text="model.name"></span>
                                                <template x-if="model.recommended">
                                                    <span
                                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200 text-[8px] font-bold uppercase tracking-wide">
                                                        <i data-lucide="star" class="w-2.5 h-2.5 fill-current"></i>
                                                        <span>Best</span>
                                                    </span>
                                                </template>
                                            </div>
                                            <div
                                                class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-slate-500 text-xs">
                                                <span class="font-mono text-[11px] text-slate-500" x-text="model.id"></span>
                                                <span class="text-slate-300">•</span>
                                                <span x-text="'~' + model.context + ' tokens'"></span>
                                                <span class="text-slate-300">•</span>
                                                <span class="text-slate-500" x-text="model.pricing"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Speed Rating & Action -->
                                    <div class="flex items-center gap-3">
                                        <div class="flex items-center gap-0.5 text-yellow-500" title="Speed">
                                            <template x-for="i in Array.from({length: Math.min(model.speed || 3, 3)})">
                                                <i data-lucide="zap" class="w-3 h-3 fill-current"></i>
                                            </template>
                                        </div>
                                    </div>
                                </button>
                            </template>

                            <!-- No Models -->
                            <div x-show="filteredModels().length === 0" class="text-center py-6">
                                <p class="text-slate-500 text-sm">No models available for this filter or search query</p>
                            </div>
                        </div>

                        <!-- View All Button -->
                        <div class="mt-4 flex justify-center" x-show="filteredModels().length > 5 && !modelSearch">
                            <button type="button" @click="showAllModels = !showAllModels"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-slate-700 font-bold rounded-xl text-xs transition duration-200 shadow-sm">
                                <span
                                    x-text="showAllModels ? 'Show Less' : 'View All Models (' + (filteredModels().length - 5) + ' more)'"></span>
                                <svg class="w-4 h-4 text-slate-500 text-slate-500 transition-transform duration-200"
                                    :class="showAllModels ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>

                        <!-- Model Help Text -->
                        <div class="mt-4 p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-500 flex items-center gap-2">
                            <i data-lucide="lightbulb" class="w-3.5 h-3.5 text-amber-500 shrink-0"></i>
                            <span><span class="text-slate-700 font-semibold">Tip:</span> The active model is used for all automated responses. You can switch models anytime.</span>
                        </div>
                    </div>

                    <!-- SECTION: Local AI Server Settings -->
                    <div x-show="isLocalEngine()" x-transition
                        class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm relative">
                        <div
                            class="absolute top-0 left-0 right-0 h-[3px] bg-gradient-to-r from-emerald-500 via-teal-500 to-green-500 rounded-t-2xl">
                        </div>

                        <div class="flex justify-between items-center mb-5">
                            <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                                <i data-lucide="server" class="w-5 h-5 text-emerald-600"></i>
                                <span
                                    x-text="aiEngine === 'ai_9router' ? 'Konfigurasi AI 9Router' : 'Konfigurasi AI Nexa'"></span>
                            </h2>
                            <button type="button" @click="validateLocalServer()" :disabled="localValidating"
                                class="p-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition disabled:opacity-50"
                                title="Re-check Connection">
                                <i data-lucide="refresh-cw" class="w-4 h-4"
                                    :class="localValidating ? 'animate-spin' : ''"></i>
                            </button>
                        </div>

                        <div class="space-y-4">
                            <!-- Helper Info Banner -->
                            <div
                                class="p-4 bg-slate-50 border border-slate-100 rounded-xl text-xs text-slate-600 flex items-start gap-3">
                                <i data-lucide="info" class="w-4.5 h-4.5 text-emerald-600 mt-0.5 flex-shrink-0"></i>
                                <div>
                                    <p class="font-semibold text-slate-800 mb-0.5"
                                        x-text="aiEngine === 'ai_9router' ? 'AI 9Router Nexa' : 'AI Nexa Server'">
                                    </p>
                                    <p x-show="aiEngine === 'ai_9router'">Seluruh request AI dikirim secara aman melalui router terpusat Nexa menggunakan format OpenAI Compatible API.</p>
                                </div>
                            </div>

                            <!-- Connection Status Info -->
                            <div x-show="localStatus" x-transition class="p-3.5 rounded-xl border"
                                :class="localStatus === 'connected' ? 'bg-emerald-50/50 border-emerald-100' : 'bg-red-50/50 border-red-100'">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-sm flex-shrink-0"
                                        :class="localStatus === 'connected' ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600'">
                                        <i :data-lucide="localStatus === 'connected' ? 'check-circle' : 'alert-circle'"
                                            class="w-4 h-4"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-semibold text-sm text-slate-800"
                                            :class="localStatus === 'connected' ? 'text-slate-800' : 'text-red-700'"
                                            x-text="localStatusMessage"></p>
                                        <p x-show="localStatus === 'connected'" class="text-slate-500 text-xs mt-0.5"
                                            x-text="'Ditemukan ' + localModels.length + ' model terinstall di server.'"></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Model Selection Dropdown (Only for AI Nexa) -->
                            <div x-show="aiEngine === 'ai_nexa'">
                                <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                    <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>Model AI Terdaftar</span>
                                </label>
                                <div class="relative" x-data="{ isOpen: false }" @click.away="isOpen = false">
                                    <button type="button" @click="isOpen = !isOpen"
                                        class="w-full px-4 py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 text-sm font-semibold transition flex items-center justify-between shadow-sm">
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                            <span class="truncate font-mono text-slate-900" x-text="localServerModel || '-- Pilih Model AI --'"></span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-slate-400">
                                            <span class="text-xs font-normal" x-text="localModels.length > 0 ? localModels.length + ' model' : 'pilihan model'"></span>
                                            <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200" :class="isOpen ? 'rotate-180' : ''"></i>
                                        </div>
                                    </button>

                                    <div x-show="isOpen" x-transition
                                        class="absolute left-0 right-0 z-50 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-64 overflow-y-auto p-1.5 space-y-0.5">
                                        <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 flex justify-between items-center mb-1">
                                            <span>Model Terdaftar</span>
                                            <span x-text="getAvailableModels().length + ' Tersedia'"></span>
                                        </div>
                                        <template x-for="model in getAvailableModels()" :key="model.id">
                                            <button type="button"
                                                @click="localServerModel = model.id; isOpen = false; saveLocalServer(true);"
                                                class="w-full text-left px-3 py-2.5 rounded-lg text-xs hover:bg-emerald-50 hover:text-emerald-700 transition flex items-center justify-between group"
                                                :class="model.id === localServerModel ? 'bg-emerald-50/80 text-emerald-800 font-bold' : 'text-slate-700'">
                                                <div class="flex items-center gap-2 truncate">
                                                    <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-400 group-hover:text-emerald-600 flex-shrink-0"></i>
                                                    <span class="truncate font-mono" x-text="model.name || model.id"></span>
                                                </div>
                                                <i data-lucide="check" class="w-4 h-4 text-emerald-600 flex-shrink-0" x-show="model.id === localServerModel"></i>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1.5">Klik dropdown di atas untuk memilih model Ollama yang terdaftar di server Anda.</p>
                            </div>

                            <!-- 9Router Info Box (Model Auto Managed) -->
                            <div x-show="aiEngine === 'ai_9router'" class="p-4 bg-emerald-50/60 border border-emerald-100 rounded-xl text-xs text-emerald-800 flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0 font-bold text-sm">
                                    <i data-lucide="zap" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <p class="font-bold text-emerald-900 mb-0.5">Pemilihan Model Diatur Otomatis oleh 9Router</p>
                                    <p class="text-emerald-700 text-[11px]">Seluruh request AI akan secara otomatis di-routing ke model paling optimal dan responsif oleh AI 9Router Nexa. Anda tidak perlu memilih model secara manual.</p>
                                </div>
                            </div>


                        </div>

                        <!-- Action Buttons -->
                        <div class="pt-4 border-t border-slate-100 mt-5 flex items-center justify-between">
                            <button type="button" @click="validateLocalServer()" :disabled="localValidating"
                                class="px-4 py-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 disabled:opacity-50 transition shadow-sm flex items-center gap-1.5">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"
                                    :class="localValidating ? 'animate-spin' : ''"></i>
                                Cek Koneksi & Muat Model
                            </button>
                            <button type="button" @click="saveLocalServer()" :disabled="localValidating"
                                class="px-5 py-2.5 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white disabled:opacity-50 disabled:cursor-not-allowed transition border border-transparent shadow-sm flex items-center gap-1.5">
                                <i data-lucide="save" class="w-3.5 h-3.5"></i>
                                Simpan Konfigurasi AI Lokal
                            </button>
                        </div>
                    </div>

                    <!-- SECTION 3.5: AI Fallback Configuration -->
                    <div x-show="!isLocalEngine()" x-cloak class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm relative">
                        <div
                            class="absolute top-0 left-0 right-0 h-[3px] bg-gradient-to-r from-amber-500 via-orange-500 to-red-500 rounded-t-2xl">
                        </div>

                        <div class="flex items-center justify-between mb-5">
                            <div>
                                <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                                    <i data-lucide="shield-check" class="w-5 h-5 text-amber-500"></i>
                                    AI Fallback Settings (Anti-Down)
                                </h2>
                                <p class="text-slate-500 text-xs mt-1">
                                    Cadangan AI jika API utama mengalami limit, kuota habis, atau error.
                                </p>
                            </div>
                            @if(app(\App\Services\EntitlementService::class)->can(auth()->user(), 'custom_fallback_ai'))
                                <span
                                    class="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-2.5 py-1 rounded-full uppercase tracking-wide">
                                    Active Plan
                                </span>
                            @else
                                <span
                                    class="text-[10px] bg-amber-100 text-amber-800 font-bold px-2.5 py-1 rounded-full uppercase tracking-wide flex items-center gap-1">
                                    <i data-lucide="lock" class="w-3 h-3"></i> Pro & Business Only
                                </span>
                            @endif
                        </div>

                        <!-- Active Fallback Form -->
                        @if(app(\App\Services\EntitlementService::class)->can(auth()->user(), 'custom_fallback_ai'))
                            <form @submit.prevent="saveFallback()" class="space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Fallback
                                            Provider</label>
                                        <select x-model="fallbackProvider" @change="onFallbackProviderChange()"
                                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500/20 text-sm transition shadow-sm">
                                            <option value="">-- Nonaktifkan Fallback --</option>
                                            @foreach($byokProviders as $prov)
                                                <option value="{{ $prov['id'] }}">{{ $prov['name'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-show="fallbackProvider" x-transition>
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Fallback
                                            API Key</label>
                                        <div class="relative">
                                            <input type="text" x-model="fallbackApiKey"
                                                placeholder="Paste fallback API key here" autocomplete="off"
                                                :style="showKey ? '' : '-webkit-text-security: disc; text-security: disc;'"
                                                class="w-full pl-4 pr-12 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500/20 text-sm font-mono transition shadow-sm">
                                            <button type="button" @click="showKey = !showKey"
                                                class="absolute right-3 top-2.5 p-1 text-slate-400 hover:text-slate-600 transition">
                                                <i :data-lucide="showKey ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div x-show="['openai_compatible', 'ollama'].includes(fallbackProvider)" x-transition>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Base
                                            Endpoint URL</label>
                                        <input type="text" x-model="fallbackBaseUrl"
                                            placeholder="e.g. http://localhost:11434/v1"
                                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500/20 text-sm transition shadow-sm">
                                    </div>
                                </div>

                                <!-- Validation Section -->
                                <div class="pt-4 border-t border-slate-100" x-show="fallbackProvider" x-transition>
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                        <div class="flex items-center gap-2">
                                            <template x-if="fallbackValidationStatus === 'validating'">
                                                <span
                                                    class="inline-flex items-center text-xs text-yellow-600 font-semibold gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-yellow-500 animate-pulse"></span>
                                                    Validating API key...
                                                </span>
                                            </template>
                                            <template x-if="fallbackValidationStatus === 'connected'">
                                                <span
                                                    class="inline-flex items-center text-xs text-emerald-600 font-semibold gap-1.5">
                                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                                    ✓ Connected & models loaded
                                                </span>
                                            </template>
                                            <template x-if="fallbackValidationStatus === 'invalid_key'">
                                                <span
                                                    class="inline-flex items-center text-xs text-red-600 font-semibold gap-1.5">
                                                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                                                    Invalid API key
                                                </span>
                                            </template>
                                            <template x-if="fallbackValidationStatus === 'quota_exceeded'">
                                                <span
                                                    class="inline-flex items-center text-xs text-orange-600 font-semibold gap-1.5">
                                                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                                                    Quota exceeded
                                                </span>
                                            </template>
                                            <template x-if="fallbackValidationStatus === 'network_error'">
                                                <span
                                                    class="inline-flex items-center text-xs text-red-600 font-semibold gap-1.5">
                                                    <i data-lucide="wifi-off" class="w-4 h-4"></i>
                                                    Network error
                                                </span>
                                            </template>
                                        </div>
                                        <div class="flex items-center gap-2 ml-auto">
                                            <button type="button" x-show="fallbackValidationStatus === 'connected'"
                                                @click="disconnectFallback()"
                                                class="px-4 py-2 text-xs font-semibold rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 transition shadow-sm">
                                                <i data-lucide="unlink" class="w-3.5 h-3.5 inline mr-1"></i>
                                                Putus Koneksi
                                            </button>
                                            <button type="button" @click="validateFallbackKey()"
                                                :disabled="(!fallbackApiKey && fallbackProvider !== 'ollama') || fallbackValidationStatus === 'validating'"
                                                class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition shadow-sm">
                                                <i data-lucide="check" class="w-3.5 h-3.5 inline mr-1"></i>
                                                Validate & Fetch Models
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Model Selection (Only visible when connected) -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-100"
                                    x-show="fallbackProvider && fallbackValidationStatus === 'connected'" x-transition>
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Cari
                                            & Pilih Model Cadangan</label>
                                        <div class="space-y-2 relative" x-data="{ isOpen: false }" @click.away="isOpen = false">
                                            <!-- Search input for fallback model -->
                                            <div class="relative">
                                                <div
                                                    class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24" style="width: 0.875rem; height: 0.875rem;">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                                    </svg>
                                                </div>
                                                <input type="text" x-model="fallbackModelSearch" @focus="isOpen = true"
                                                    @input="isOpen = true" placeholder="Cari model cadangan..."
                                                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500/20 text-xs transition shadow-sm">
                                            </div>

                                            <!-- Custom Dropdown select trigger -->
                                            <div class="relative">
                                                <button type="button" @click="isOpen = !isOpen"
                                                    class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500/20 text-sm transition shadow-sm text-left flex justify-between items-center">
                                                    <span
                                                        x-text="fallbackModel ? getFallbackModelName(fallbackModel) : '-- Pilih Model Cadangan --'"></span>
                                                    <svg class="w-4 h-4 text-slate-400 transition-transform duration-200"
                                                        :class="isOpen ? 'transform rotate-180' : ''" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </button>

                                                <!-- Dropdown options panel -->
                                                <div x-show="isOpen" x-transition:enter="transition ease-out duration-100"
                                                    x-transition:enter-start="transform opacity-0 scale-95"
                                                    x-transition:enter-end="transform opacity-100 scale-100"
                                                    x-transition:leave="transition ease-in duration-75"
                                                    x-transition:leave-start="transform opacity-100 scale-100"
                                                    x-transition:leave-end="transform opacity-0 scale-95"
                                                    class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg max-h-60 overflow-y-auto p-1.5 space-y-0.5"
                                                    style="display: none;">

                                                    <button type="button" @click="fallbackModel = ''; isOpen = false"
                                                        class="w-full text-left px-3 py-2 rounded-md text-xs hover:bg-slate-50 transition text-slate-500 italic">
                                                        -- Pilih Model Cadangan --
                                                    </button>

                                                    <template x-for="m in getFilteredFallbackModels()" :key="m.id">
                                                        <button type="button" @click="fallbackModel = m.id; isOpen = false"
                                                            class="w-full text-left px-3 py-2 rounded-md text-xs hover:bg-slate-50 transition flex items-center justify-between"
                                                            :class="m.id === fallbackModel ? 'bg-amber-50 text-amber-700 font-semibold' : 'text-slate-700'">
                                                            <span x-text="m.name"></span>
                                                            <svg x-show="m.id === fallbackModel"
                                                                class="w-3.5 h-3.5 text-amber-500" fill="none"
                                                                stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2" d="M5 13l4 4L19 7" />
                                                            </svg>
                                                        </button>
                                                    </template>

                                                    <template x-if="getFilteredFallbackModels().length === 0">
                                                        <div class="px-3 py-2 text-xs text-slate-400 italic text-center">
                                                            Tidak ada model yang cocok
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-1">
                                            Pilih model AI cadangan yang akan dijalankan ketika koneksi utama gagal.
                                        </p>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100 flex justify-end">
                                    <button type="submit"
                                        :disabled="isSavingFallback || (fallbackProvider && fallbackValidationStatus !== 'connected')"
                                        class="px-5 py-2 text-xs font-bold rounded-lg bg-amber-500 hover:bg-amber-600 text-white disabled:opacity-50 transition border border-transparent shadow-sm flex items-center gap-1.5">
                                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" x-show="isSavingFallback"
                                            style="display:none"></i>
                                        <i data-lucide="save" class="w-3.5 h-3.5" x-show="!isSavingFallback"></i>
                                        <span>Save Fallback Settings</span>
                                    </button>
                                </div>
                            </form>
                        @else
                            <div
                                class="p-8 bg-slate-50 border border-slate-200/60 rounded-xl text-center py-10 relative overflow-hidden">
                                <div class="inline-block p-4 bg-amber-50 border border-amber-100 rounded-full mb-4">
                                    <i data-lucide="lock" class="w-8 h-8 text-amber-500"></i>
                                </div>
                                <h3 class="font-extrabold text-slate-900 mb-2 text-base">Fitur Terkunci</h3>
                                <p class="text-xs text-slate-500 max-w-sm mx-auto mb-6 leading-relaxed">
                                    AI Fallback Settings (Anti-Down) hanya tersedia pada paket <strong>Pro</strong>,
                                    <strong>Business</strong>, atau <strong>SmartAdmission</strong>.
                                </p>
                                <a href="{{ route('dashboard.subscription') }}"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-amber-500 text-white font-bold rounded-xl text-xs hover:bg-amber-600 transition shadow-sm">
                                    <i data-lucide="arrow-up-circle" class="w-4 h-4"></i> Upgrade Paket Sekarang
                                </a>
                            </div>
                        @endif
                    </div>

                    <!-- SECTION 4: Assistant Configuration -->
                    <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                        <h2 class="text-xl font-bold text-slate-900 mb-5 flex items-center gap-2">
                            <i data-lucide="sliders" class="w-5 h-5 text-emerald-600"></i>
                            4. Bot Settings
                        </h2>

                        <form @submit.prevent="saveConfig()" class="space-y-6">
                            <!-- Tab Navigation -->
                            <div class="flex gap-1 border-b border-slate-100 -mx-6 px-6 pb-0 mb-1 overflow-x-auto flex-nowrap"
                                style="scrollbar-width: none; -ms-overflow-style: none;">
                                <button type="button" @click="configTab = 'general'"
                                    class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-all flex items-center gap-1.5 whitespace-nowrap flex-shrink-0"
                                    :class="configTab === 'general' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-400 hover:text-slate-700'">
                                    <i data-lucide="settings-2" class="w-3.5 h-3.5"></i> General
                                </button>
                                <button type="button" @click="configTab = 'prompt'"
                                    class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-all flex items-center gap-1.5 whitespace-nowrap flex-shrink-0"
                                    :class="configTab === 'prompt' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-400 hover:text-slate-700'">
                                    <i data-lucide="bot" class="w-3.5 h-3.5"></i> System Prompt
                                </button>
                                <button type="button" @click="configTab = 'fallback'"
                                    class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-all flex items-center gap-1.5 whitespace-nowrap flex-shrink-0"
                                    :class="configTab === 'fallback' ? 'border-amber-500 text-amber-600' : 'border-transparent text-slate-400 hover:text-slate-700'">
                                    <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i> Fallback
                                </button>
                                <button type="button" @click="configTab = 'knowledge'"
                                    class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-all flex items-center gap-1.5 whitespace-nowrap flex-shrink-0"
                                    :class="configTab === 'knowledge' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-400 hover:text-slate-700'">
                                    <i data-lucide="brain" class="w-3.5 h-3.5"></i> Data AI
                                    @if(!auth()->user()->canAccessKnowledgeBase())
                                        <i data-lucide="lock" class="w-3 h-3 text-slate-400"></i>
                                    @endif
                                </button>
                            </div>
                            <!-- TAB: General -->
                            <div x-show="configTab === 'general'" class="space-y-5">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2.5">Bot
                                            Name</label>
                                        <input type="text" x-model="botName" placeholder="e.g. Customer Assistant"
                                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2.5">Language</label>
                                        <select x-model="language"
                                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                            <option value="indonesian">Indonesian</option>
                                            <option value="english">English</option>
                                            <option value="malay">Malay</option>
                                            <option value="custom">Custom (in prompt)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                                            <i data-lucide="brain" class="w-3.5 h-3.5 text-slate-500"></i>
                                            Memory Percakapan
                                        </label>
                                        <select x-model="contextLimit"
                                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                            <option value="10">Ingat 10 Pesan</option>
                                            <option value="50">Ingat 50 Pesan</option>
                                            <option value="0">Unlimited (Semua Pesan)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-2">
                                    <div>
                                        <div class="flex items-center justify-between mb-2.5">
                                            <label
                                                class="text-xs font-semibold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                                <i data-lucide="palette" class="w-3.5 h-3.5 text-slate-500"></i>
                                                Creativity
                                            </label>
                                            <span class="text-sm font-bold text-emerald-600" x-text="temperature"></span>
                                        </div>
                                        <input type="range" min="0" max="1" step="0.1" x-model="temperature"
                                            class="w-full h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-emerald-600">
                                        <div class="flex justify-between text-[10px] text-slate-500 mt-2">
                                            <span>Precise</span><span>Creative</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                                            <i data-lucide="align-left" class="w-3.5 h-3.5 text-slate-500"></i>
                                            Output Length
                                        </label>
                                        <input type="number" min="50" max="2500" x-model="maxTokens"
                                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                        <span class="text-[10px] text-slate-500 mt-1.5 block">Max 2500 tokens</span>
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                                            <i data-lucide="hourglass" class="w-3.5 h-3.5 text-slate-500"></i>
                                            Reply Delay
                                        </label>
                                        <input type="number" min="0" max="60" x-model="autoReplyDelay"
                                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm font-mono transition shadow-sm">
                                        <span class="text-[10px] text-slate-500 mt-1.5 block">Seconds (0–60)</span>
                                    </div>
                                </div>

                                <!-- CS Suggestions Toggle Option -->
                                <div class="pt-4 border-t border-slate-100">
                                    <div
                                        class="flex items-center justify-between p-3.5 bg-slate-50 border border-slate-100 rounded-xl">
                                        <div class="flex items-start gap-3">
                                            <div
                                                class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 flex-shrink-0 mt-0.5">
                                                <i data-lucide="sparkles" class="w-4 h-4"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-slate-800">Saran Balasan AI (Asisten
                                                    CS)</p>
                                                <p class="text-xs text-slate-500 mt-0.5 font-medium">Tampilkan rekomendasi
                                                    draf balasan pesan otomatis dari AI di Inbox untuk membantu Agen CS
                                                    membalas cepat.</p>
                                            </div>
                                        </div>
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" x-model="isSuggestionsEnabled" class="sr-only peer">
                                            <div
                                                class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600">
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB: System Prompt + Template Gallery -->
                            <div x-show="configTab === 'prompt'" style="display:none" class="space-y-5">

                                <!-- Template Gallery Header -->
                                <div class="flex items-center justify-between">
                                    <p
                                        class="text-xs font-semibold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                        <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                                        Template Gallery
                                    </p>
                                    <span class="text-[10px] text-slate-400"
                                        x-text="allTemplates.filter(t=>t.is_accessible).length + ' tersedia · ' + allTemplates.filter(t=>!t.is_accessible).length + ' dikunci'"></span>
                                </div>

                                <!-- Search + Category Filter -->
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <div class="relative flex-1">
                                        <i data-lucide="search"
                                            class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                                        <input type="text" x-model="templateSearch" placeholder="Cari template..."
                                            class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:border-emerald-400 focus:ring-1 focus:ring-emerald-400/20 transition">
                                    </div>
                                    <select x-model="templateCategory"
                                        class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:border-emerald-400 transition">
                                        <option value="all">Semua Kategori</option>
                                        <option value="customer_service">Customer Service</option>
                                        <option value="sales">Sales</option>
                                        <option value="education">Education</option>
                                        <option value="healthcare">Healthcare</option>
                                        <option value="marketing">Marketing</option>
                                        <option value="support">Support</option>
                                        <option value="business">Business</option>
                                        <option value="hr">HR</option>
                                        <option value="legal">Legal</option>
                                        <option value="finance">Finance</option>
                                    </select>
                                </div>

                                <!-- Template Cards Grid -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <template
                                        x-for="tpl in (showAllTemplates ? filteredTemplates : filteredTemplates.slice(0,6))"
                                        :key="tpl.id">
                                        <div class="relative border rounded-xl p-3.5 flex flex-col gap-2 transition-all duration-200"
                                            :class="tpl.is_accessible
                                                                    ? (activeTemplateId === tpl.id ? 'border-emerald-400 bg-emerald-50/50 shadow-sm' : 'border-slate-200 bg-white hover:border-emerald-300 hover:shadow-sm')
                                                                    : 'border-slate-100 bg-slate-50 opacity-60 cursor-not-allowed'">

                                            <!-- Active badge -->
                                            <span x-show="activeTemplateId === tpl.id"
                                                class="absolute top-2 right-2 text-[9px] font-bold bg-emerald-500 text-white px-1.5 py-0.5 rounded-full">
                                                ACTIVE
                                            </span>

                                            <!-- Card header -->
                                            <div class="flex items-start gap-2.5">
                                                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                                                    :class="tpl.color_class">
                                                    <i :data-lucide="tpl.icon" class="w-4 h-4"></i>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-sm font-semibold text-slate-800 leading-tight"
                                                        x-text="tpl.name"></p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2 leading-snug"
                                                        x-text="tpl.description"></p>
                                                </div>
                                            </div>

                                            <!-- Badges -->
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded-full"
                                                    :class="packageBadge(tpl).cls" x-text="packageBadge(tpl).label"></span>
                                                <span
                                                    class="text-[10px] font-medium px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-500 capitalize"
                                                    x-text="tpl.category.replace('_',' ')"></span>
                                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded-full"
                                                    :class="tpl.prompt_length > promptMaxLength && promptMaxLength !== 200000 ? 'bg-red-50 text-red-600 border border-red-100 font-semibold' : 'bg-slate-100 text-slate-500'"
                                                    x-text="tpl.prompt_length.toLocaleString() + ' huruf'"></span>
                                            </div>

                                            <!-- Action buttons -->
                                            <div class="flex items-center gap-1.5 mt-auto">
                                                <button type="button" @click.stop="previewTemplate = tpl"
                                                    class="flex-1 py-1.5 text-[11px] font-semibold border border-slate-200 rounded-md text-slate-600 hover:bg-slate-50 transition flex items-center justify-center gap-1">
                                                    <i data-lucide="eye" class="w-3 h-3"></i> Preview
                                                </button>
                                                <template x-if="tpl.is_accessible">
                                                    <button type="button" @click.stop="applyTemplate(tpl)"
                                                        :disabled="applyingTemplate === tpl.id"
                                                        class="flex-1 py-1.5 text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white rounded-md transition flex items-center justify-center gap-1">
                                                        <i data-lucide="check" class="w-3 h-3"
                                                            x-show="applyingTemplate !== tpl.id"></i>
                                                        <i data-lucide="loader-2" class="w-3 h-3 animate-spin"
                                                            x-show="applyingTemplate === tpl.id" style="display:none"></i>
                                                        <span
                                                            x-text="applyingTemplate === tpl.id ? 'Menerapkan...' : 'Gunakan'"></span>
                                                    </button>
                                                </template>
                                                <template x-if="!tpl.is_accessible">
                                                    <div
                                                        class="flex-1 py-1.5 text-[11px] font-semibold bg-slate-100 text-slate-400 rounded-md flex items-center justify-center gap-1 cursor-not-allowed">
                                                        <i data-lucide="lock" class="w-3 h-3"></i>
                                                        <span
                                                            x-text="tpl.prompt_length > promptMaxLength && promptMaxLength !== 200000 ? 'Limit Huruf' : packageBadge(tpl).label + ' only'"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Empty state -->
                                    <template x-if="filteredTemplates.length === 0">
                                        <div
                                            class="col-span-2 py-8 flex flex-col items-center justify-center text-slate-400 text-xs gap-2">
                                            <i data-lucide="search-x" class="w-8 h-8"></i>
                                            <span>Tidak ada template ditemukan</span>
                                        </div>
                                    </template>
                                </div>

                                <!-- View All / Show Less toggle -->
                                <template x-if="filteredTemplates.length > 6">
                                    <button type="button" @click="showAllTemplates = !showAllTemplates"
                                        class="w-full py-2 text-xs font-semibold text-emerald-600 hover:text-emerald-700 border border-emerald-200 hover:border-emerald-300 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition flex items-center justify-center gap-1.5">
                                        <i :data-lucide="showAllTemplates ? 'chevron-up' : 'chevron-down'"
                                            class="w-3.5 h-3.5"></i>
                                        <span
                                            x-text="showAllTemplates ? 'Show Less' : 'View All (' + filteredTemplates.length + ' templates)'"></span>
                                    </button>
                                </template>

                                <!-- Divider -->
                                <div class="border-t border-slate-100 pt-4">
                                    <div class="flex items-center justify-between mb-2">
                                        <label
                                            class="text-xs font-semibold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                            System Prompt
                                            <span class="normal-case font-normal text-slate-400">(edit bebas setelah pilih
                                                template)</span>
                                        </label>
                                        <span class="text-xs font-mono"
                                            :class="systemPrompt.length > promptMaxLength * 0.9 ? 'text-red-500 font-bold' : systemPrompt.length > promptMaxLength * 0.7 ? 'text-amber-500' : 'text-slate-400'">
                                            <span x-text="systemPrompt.length"></span>/<span
                                                x-text="promptMaxLength === 200000 ? '∞' : promptMaxLength.toLocaleString()"></span>
                                        </span>
                                    </div>
                                    <textarea x-model="systemPrompt" rows="7"
                                        :maxlength="promptMaxLength === 200000 ? 999999 : promptMaxLength"
                                        placeholder="Tulis instruksi perilaku bot di sini, atau pilih template di atas..."
                                        class="w-full px-4 py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm font-mono leading-relaxed resize-none transition placeholder-slate-400 shadow-sm"></textarea>
                                    <!-- Limit warning -->
                                    <p x-show="systemPrompt.length >= promptMaxLength && promptMaxLength !== 200000"
                                        class="text-xs text-red-500 mt-1 flex items-center" style="display:none">
                                        <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                        Batas karakter paket Anda tercapai. Upgrade untuk prompt lebih panjang.
                                    </p>
                                </div>
                            </div>


                            <!-- TAB: Fallback Message -->
                            <div x-show="configTab === 'fallback'" style="display:none" class="space-y-4">
                                <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg flex gap-3 items-start">
                                    <i data-lucide="shield-alert" class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5"></i>
                                    <p class="text-xs text-amber-700 leading-relaxed">Pesan ini otomatis dikirim ke WhatsApp
                                        customer saat AI mengalami <strong>rate limit</strong>, quota habis, atau error
                                        jaringan — agar bot tidak terlihat diam tanpa respon.</p>
                                </div>
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <label
                                            class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Pesan
                                            Fallback</label>
                                        <span class="text-xs text-slate-500"><span
                                                x-text="fallbackMessage.length"></span>/1000</span>
                                    </div>
                                    <textarea x-model="fallbackMessage" rows="6" maxlength="1000"
                                        placeholder="Contoh: Maaf, sistem kami sedang sibuk. Silakan coba lagi dalam beberapa menit atau hubungi admin kami."
                                        class="w-full px-4 py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400/20 text-sm font-sans leading-relaxed resize-none transition placeholder-slate-400 shadow-sm"></textarea>
                                </div>
                            </div>

                            <!-- TAB: Data AI Settings -->
                            <div x-show="configTab === 'knowledge'" style="display:none" class="space-y-6">
                                @if(!auth()->user()->canAccessKnowledgeBase())
                                    <div class="p-8 bg-slate-50 border border-slate-200/60 rounded-xl text-center py-12">
                                        <div class="inline-block p-4 bg-amber-50 border border-amber-100 rounded-full mb-4">
                                            <i data-lucide="lock" class="w-8 h-8 text-amber-500"></i>
                                        </div>
                                        <h3 class="font-extrabold text-slate-900 mb-2 text-base">Fitur Terkunci</h3>
                                        <p class="text-xs text-slate-500 max-w-sm mx-auto mb-6 leading-relaxed">
                                            Data AI / Knowledge Base hanya tersedia pada paket <strong>Pro</strong>,
                                            <strong>Business</strong>, atau <strong>SmartAdmission</strong>.
                                        </p>
                                        <a href="{{ route('dashboard.subscription') }}"
                                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 text-white font-bold rounded-xl text-xs hover:bg-emerald-500 transition shadow-sm">
                                            <i data-lucide="arrow-up-circle" class="w-4 h-4"></i> Upgrade Paket Sekarang
                                        </a>
                                    </div>
                                @else
                                    <div
                                        class="p-5 bg-emerald-50 border border-emerald-250 rounded-xl flex gap-3.5 items-start">
                                        <i data-lucide="brain" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5"></i>
                                        <div>
                                            <p class="font-bold text-emerald-950 mb-1 text-sm"></p>
                                            <p class="text-xs text-emerald-800 leading-relaxed">Ajarkan AI tentang bisnis Anda
                                                agar dapat menjawab pelanggan dengan lebih akurat. Tambahkan dokumen, FAQ, atau
                                                produk sebagai sumber informasi AI.</p>
                                            <div class="flex flex-wrap gap-1.5 mt-2.5">
                                                <span
                                                    class="bg-emerald-100/80 px-2 py-0.5 rounded text-[10px] font-medium text-emerald-900">Contoh: Daftar Harga</span>
                                                <span
                                                    class="bg-emerald-100/80 px-2 py-0.5 rounded text-[10px] font-medium text-emerald-900">Katalog
                                                    Produk</span>
                                                <span
                                                    class="bg-emerald-100/80 px-2 py-0.5 rounded text-[10px] font-medium text-emerald-900">FAQ</span>
                                                <span
                                                    class="bg-emerald-100/80 px-2 py-0.5 rounded text-[10px] font-medium text-emerald-900">Syarat
                                                    PPDB</span>
                                                <span
                                                    class="bg-emerald-100/80 px-2 py-0.5 rounded text-[10px] font-medium text-emerald-900">Jadwal
                                                    Sekolah</span>
                                                <span
                                                    class="bg-emerald-100/80 px-2 py-0.5 rounded text-[10px] font-medium text-emerald-900">Layanan
                                                    Klinik</span>
                                            </div>
                                            <a href="{{ route('dashboard.knowledge-base') }}"
                                                class="inline-flex items-center gap-1.5 mt-3 text-xs font-bold text-emerald-700 hover:text-emerald-800 transition">
                                                <i data-lucide="arrow-right" class="w-3 h-3"></i> Kelola Data AI
                                            </a>
                                        </div>
                                    </div>

                                    <!-- Toggle: Gunakan Data AI -->
                                    <div
                                        class="bg-slate-50 border border-slate-200/60 rounded-xl p-4 flex items-center justify-between shadow-sm">
                                        <div class="flex-1 pr-4">
                                            <label class="block text-sm font-bold text-slate-800">Gunakan Data AI</label>
                                            <p class="text-xs text-slate-500 mt-0.5">Jika aktif, AI akan mencari jawaban dari
                                                Data AI yang Anda simpan.</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-xs font-semibold text-slate-600"
                                                x-text="knowledgeSource === 'use_knowledge' ? 'Aktif' : 'Nonaktif'"></span>
                                            <button type="button"
                                                @click="knowledgeSource = (knowledgeSource === 'use_knowledge' ? 'ignore_knowledge' : 'use_knowledge')"
                                                class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                                                :class="knowledgeSource === 'use_knowledge' ? 'bg-emerald-600' : 'bg-slate-300'">
                                                <span
                                                    class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                                    :class="knowledgeSource === 'use_knowledge' ? 'translate-x-5' : 'translate-x-0'"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Cara AI Menjawab (Mode Selection) -->
                                    <div class="space-y-3" x-show="knowledgeSource === 'use_knowledge'" x-transition>
                                        <div>
                                            <label class="block text-sm font-bold text-slate-800">Cara AI Menjawab</label>
                                            <p class="text-xs text-slate-500 mt-0.5">Pilih bagaimana AI menggunakan Data AI yang
                                                Anda simpan.</p>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <!-- OPTION A: Fokus ke Data AI -->
                                            <div @click="priorityMode = 'knowledge_first'"
                                                class="relative border rounded-xl p-4 cursor-pointer transition-all duration-200 select-none flex flex-col justify-between"
                                                :class="priorityMode === 'knowledge_first' ? 'border-emerald-500 bg-emerald-50/30 shadow-sm ring-1 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/50'">

                                                <div>
                                                    <div class="flex flex-col items-start gap-1.5 mb-2">
                                                        <span class="font-bold text-sm text-slate-800">Fokus ke Data AI</span>
                                                        <span
                                                            class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 text-[9px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide whitespace-nowrap">
                                                            <i data-lucide="star" class="w-2.5 h-2.5 fill-current"></i>
                                                            <span>Direkomendasikan</span>
                                                        </span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 leading-normal">AI akan mengutamakan
                                                        informasi dari Data AI yang Anda simpan.</p>
                                                </div>

                                                <div
                                                    class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-400 italic">
                                                    Cocok untuk: toko, sekolah, klinik yang punya katalog atau FAQ.
                                                </div>
                                            </div>

                                            <!-- OPTION B: Seimbang -->
                                            <div @click="priorityMode = 'balanced'"
                                                class="relative border rounded-xl p-4 cursor-pointer transition-all duration-200 select-none flex flex-col justify-between"
                                                :class="priorityMode === 'balanced' ? 'border-emerald-500 bg-emerald-50/30 shadow-sm ring-1 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/50'">

                                                <div>
                                                    <div class="flex items-center justify-between mb-2">
                                                        <span class="font-bold text-sm text-slate-800">Seimbang</span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 leading-normal">AI akan menggabungkan
                                                        informasi dari dokumen dan instruksi AI.</p>
                                                </div>

                                                <div
                                                    class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-400 italic">
                                                    Contoh: AI dapat menjawab dari dokumen sambil tetap mengikuti gaya bahasa
                                                    yang Anda atur.
                                                </div>
                                            </div>

                                            <!-- OPTION C: Fokus ke AI -->
                                            <div @click="priorityMode = 'ai_first'"
                                                class="relative border rounded-xl p-4 cursor-pointer transition-all duration-200 select-none flex flex-col justify-between"
                                                :class="priorityMode === 'ai_first' ? 'border-emerald-500 bg-emerald-50/30 shadow-sm ring-1 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/50'">

                                                <div>
                                                    <div class="flex items-center justify-between mb-2">
                                                        <span class="font-bold text-sm text-slate-800">Fokus ke AI</span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 leading-normal">AI lebih bebas menjawab dan
                                                        tidak selalu mengutamakan Data AI.</p>
                                                </div>

                                                <div
                                                    class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-400 italic">
                                                    Cocok untuk: asisten umum atau chatbot konsultasi bebas.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Save Button -->
                            <div class="pt-5 border-t border-slate-100 flex justify-end">
                                <button type="submit"
                                    class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-sm font-bold shadow-sm transition-all border border-transparent">
                                    <i data-lucide="save" class="w-4 h-4 inline mr-2"></i>
                                    Save Settings
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Chat Simulator & Stats -->
                <div class="lg:col-span-1 space-y-6">

                    <!-- SECTION 5: Chat Simulator -->
                    <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col h-[480px]">
                        <div class="border-b border-slate-100 pb-4 mb-4 shrink-0 flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                                    <i data-lucide="message-square" class="w-4 h-4 text-emerald-600"></i>
                                    Test Chat
                                </h2>
                                <p class="text-slate-500 text-[11px] mt-1">Try out your bot in real-time</p>
                            </div>
                            <button @click="clearChat()"
                                class="text-slate-400 hover:text-slate-600 p-1.5 rounded transition text-xs flex items-center gap-1.5">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                Clear
                            </button>
                        </div>

                        <!-- Conversation Window -->
                        <div class="grow overflow-y-auto space-y-4 p-4 rounded-xl bg-[#efeae2] text-sm scrollbar shadow-inner border border-slate-200/40"
                            id="chatWindow">
                            <!-- Empty State -->
                            <template x-if="chatMessages.length === 0">
                                <div
                                    class="h-full flex flex-col items-center justify-center text-center text-slate-500 p-4">
                                    <div
                                        class="w-12 h-12 bg-white border border-slate-200 rounded-full flex items-center justify-center mb-3 shadow-sm">
                                        <i data-lucide="message-square" class="w-6 h-6 text-slate-400"></i>
                                    </div>
                                    <span class="font-bold text-slate-700 mb-1 text-xs">No active chat sessions</span>
                                    <p class="text-[10px] text-slate-500 max-w-[200px]">Send a message to see how the
                                        assistant replies under the current system prompt and provider routing.</p>
                                </div>
                            </template>

                            <!-- Messages List -->
                            <template x-for="msg in chatMessages">
                                <div class="flex flex-col" :class="msg.role === 'user' ? 'items-end' : 'items-start'">
                                    <div class="max-w-[85%] rounded-xl px-3.5 py-2 text-xs leading-relaxed shadow-sm border"
                                        :class="msg.role === 'user' ? 'bg-[#d9fdd3] text-slate-800 border-[#c3f7b9] rounded-tr-none' : 'bg-white text-slate-800 border-slate-100 rounded-tl-none'">
                                        <p x-text="msg.content" class="whitespace-pre-wrap"></p>
                                    </div>
                                    <div class="flex items-center gap-2 mt-1 text-[9px] text-slate-400 font-mono">
                                        <span x-text="msg.time"></span>
                                        <template x-if="msg.meta">
                                            <span>&bull; <span x-text="msg.meta"></span></span>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- Loading Indicator -->
                            <template x-if="isGeneratingResponse">
                                <div class="flex flex-col items-start">
                                    <div
                                        class="bg-white text-slate-500 rounded-xl rounded-tl-none px-3.5 py-2.5 text-xs flex items-center gap-2 border border-slate-100 shadow-sm">
                                        <span class="flex gap-1">
                                            <span class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-bounce"></span>
                                            <span
                                                class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-bounce [animation-delay:0.2s]"></span>
                                            <span
                                                class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-bounce [animation-delay:0.4s]"></span>
                                        </span>
                                        <span>AI Assistant is writing...</span>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Input Form -->
                        <form @submit.prevent="sendMessage()"
                            class="mt-4 pt-4 border-t border-slate-100 shrink-0 flex gap-2">
                            <input type="text" x-model="chatInput" placeholder="Ask something..."
                                :disabled="isGeneratingResponse"
                                class="grow px-3.5 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 disabled:opacity-50 transition shadow-sm">
                            <button type="submit" :disabled="!chatInput || isGeneratingResponse"
                                class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg transition disabled:opacity-50 border border-transparent flex items-center justify-center shrink-0 shadow-sm">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>

                    <!-- SECTION 6: Usage Stats -->
                    <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-lg font-bold text-slate-900 mb-4 flex items-center gap-2">
                            <i data-lucide="bar-chart-2" class="w-4 h-4 text-emerald-600"></i>
                            Status
                        </h2>

                        <div class="space-y-3">
                            <!-- Active Model Status -->
                            <div class="bg-emerald-50 border border-emerald-100 rounded-lg p-3.5">
                                <span class="text-[10px] text-slate-500 uppercase font-semibold tracking-wider"> Active
                                    Model</span>
                                <div class="text-sm font-bold text-emerald-700 mt-2 flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span x-text="getActiveModelLabel()"></span>
                                </div>
                            </div>

                            <!-- Custom Fallback (User) -->
                            @if(app(\App\Services\EntitlementService::class)->can(auth()->user(), 'custom_fallback_ai'))
                                <div class="bg-amber-50 border border-amber-100 rounded-lg p-3.5" x-show="fallbackProvider"
                                    x-transition>
                                    <span class="text-[10px] text-amber-800 uppercase font-semibold tracking-wider flex items-center gap-1">
                                        <i data-lucide="shield-check" class="w-3.5 h-3.5 shrink-0"></i>
                                        <span>Custom Fallback (Anti-Down)</span>
                                    </span>
                                    <div class="text-sm font-bold text-amber-900 mt-2 flex items-center gap-1.5">
                                        <span
                                            x-text="providers.find(p => p.id === fallbackProvider)?.name || fallbackProvider"></span>
                                        <span class="text-slate-400 font-normal">|</span>
                                        <span x-text="fallbackModel || 'No model selected'"></span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 mt-1.5 leading-relaxed">
                                        Cadangan kustom Anda yang akan dicoba jika provider utama mengalami kegagalan.
                                    </p>
                                </div>
                            @endif

                            <!-- Platform Fallback (fixed - BYOK only) -->
                            <div x-show="aiEngine === 'byok'" x-cloak class="bg-indigo-50 border border-indigo-100 rounded-lg p-3.5">
                                <span class="text-[10px] text-indigo-800 uppercase font-semibold tracking-wider flex items-center gap-1">
                                    <i data-lucide="shield" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span>Platform Fallback (Default)</span>
                                </span>
                                <div class="text-sm font-bold text-indigo-700 mt-2">
                                    {{ $platformFallbackLabel }}
                                </div>
                                <p class="text-[10px] text-slate-500 mt-1.5 leading-relaxed">
                                    Otomatis dipakai jika provider utama kustom (dan cadangan kustom) rate limit atau gagal.
                                </p>
                            </div>

                            <!-- Stats Grid -->
                            <div class="grid grid-cols-2 gap-3">
                                <div
                                    class="bg-slate-50/50 border border-slate-200 p-3 rounded-lg text-center hover:border-slate-300 transition">
                                    <span class="text-[10px] text-slate-500 uppercase tracking-wider block"
                                        x-text="stats.is_byok === false ? 'Balasan Bulan Ini' : 'Messages Today'"></span>
                                    <span class="text-2xl font-bold text-emerald-600 block mt-1.5 tabular-nums"
                                        x-text="stats.is_byok === false ? Number(stats.nexa_text_usage || 0).toLocaleString('id-ID') : stats.today_replies"></span>
                                    <span class="text-[9px] text-slate-500 mt-1 block">
                                        of <span x-text="stats.is_byok === false ? (stats.nexa_text_limit > 0 ? Number(stats.nexa_text_limit).toLocaleString('id-ID') : '∞') : '∞'"></span>
                                        <template x-if="stats.is_byok === false && stats.ai_plan_name">
                                            <span class="ml-1 font-bold text-purple-600" x-text="'(' + stats.ai_plan_name + ')'"></span>
                                        </template>
                                    </span>
                                </div>
                                <div
                                    class="bg-slate-50/50 border border-slate-200 p-3 rounded-lg text-center hover:border-slate-300 transition">
                                    <span class="text-[10px] text-slate-500 uppercase tracking-wider inline-flex items-center justify-center gap-1">
                                        <i data-lucide="zap" class="w-3 h-3 text-indigo-500 shrink-0"></i>
                                        <span>Response Speed</span>
                                    </span>
                                    <span class="text-2xl font-bold text-indigo-600 block mt-1.5 tabular-nums"
                                        x-text="Math.round(stats.average_response_time || 0) + 'ms'"></span>
                                    <span class="text-[9px] text-slate-500 mt-1">Average</span>
                                </div>
                            </div>

                            <!-- Token Usage Progress -->
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg">
                                <div class="flex justify-between text-xs text-slate-500 mb-2">
                                    <span class="font-semibold" x-text="stats.is_byok === false ? 'Token Bulan Ini' : 'Daily Tokens (BYOK)'"></span>
                                    <span class="font-bold text-emerald-600 tabular-nums"
                                        x-text="stats.is_byok === false ? (Number(stats.nexa_token_usage || 0).toLocaleString('id-ID') + (stats.nexa_token_limit > 0 ? ' / ' + Number(stats.nexa_token_limit).toLocaleString('id-ID') : ' / ∞')) : Number(stats.tokens_used_today || 0).toLocaleString('id-ID')"></span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden border border-slate-200">
                                    <div class="bg-gradient-to-r from-emerald-500 to-teal-500 h-full rounded-full transition-all duration-500"
                                        :style="'width: ' + (stats.is_byok === false && stats.nexa_token_limit > 0 ? Math.min(100, (stats.nexa_token_usage / stats.nexa_token_limit) * 100) : Math.min(100, (stats.tokens_used_today / 500000) * 100)) + '%'">
                                    </div>
                                </div>
                            </div>

                            <!-- Vision AI Usage Progress (Nexa AI) -->
                            <template x-if="stats.is_byok === false">
                                <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg">
                                    <div class="flex justify-between text-xs text-slate-500 mb-2">
                                        <span class="font-semibold">Vision AI Bulan Ini</span>
                                        <span class="font-bold tabular-nums"
                                            :class="stats.nexa_vision_limit === 0 ? 'text-slate-400' : 'text-purple-600'"
                                            x-text="stats.nexa_vision_limit === 0 ? 'Tidak termasuk (0)' : (Number(stats.nexa_vision_usage || 0).toLocaleString('id-ID') + (stats.nexa_vision_limit > 0 ? ' / ' + Number(stats.nexa_vision_limit).toLocaleString('id-ID') : ' / ∞'))"></span>
                                    </div>
                                    <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden border border-slate-200">
                                        <div class="bg-gradient-to-r from-purple-500 to-indigo-500 h-full rounded-full transition-all duration-500"
                                            :style="'width: ' + (stats.nexa_vision_limit > 0 ? Math.min(100, (stats.nexa_vision_usage / stats.nexa_vision_limit) * 100) : 0) + '%'">
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- Quota Exceeded Limiter & Upgrade Recommendation (Nexa AI) -->
                            <template x-if="stats.is_byok === false && stats.nexa_quota_exceeded">
                                <div class="p-3.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-800 space-y-2.5">
                                    <div class="flex items-start gap-2">
                                        <i data-lucide="alert-triangle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                                        <div class="text-[11px] leading-relaxed font-semibold" x-text="stats.nexa_quota_message"></div>
                                    </div>
                                    <a href="{{ route('dashboard.ai-subscription.index') }}"
                                        class="inline-flex items-center justify-center gap-1.5 w-full px-3 py-2 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-[11px] font-bold transition">
                                        <i data-lucide="arrow-up-circle" class="w-3.5 h-3.5"></i>
                                        <span>Upgrade Paket AI Sekarang</span>
                                    </a>
                                </div>
                            </template>

                            <!-- API Rate Limits (BYOK) -->
                            <div class="mt-4 pt-4 border-t border-slate-100 space-y-3">
                                <div
                                    class="text-[10px] text-slate-400 font-bold uppercase tracking-wider flex items-center gap-1.5">
                                    <i data-lucide="shield-alert" class="w-3.5 h-3.5 text-indigo-500"></i>
                                    API KEY RATE LIMITS
                                </div>

                                <template
                                    x-if="!stats.rate_limit || (!stats.rate_limit.limit_requests && !stats.rate_limit.limit_tokens)">
                                    <div
                                        class="p-3 bg-slate-50 border border-dashed border-slate-200 rounded-lg text-center">
                                        <p class="text-[10px] text-slate-400 leading-normal">
                                            Belum ada data monitoring. Kirim pesan tes di kolom chat kanan atau jalankan
                                            chat WhatsApp untuk memulai pemantauan rate limit secara real-time.
                                        </p>
                                    </div>
                                </template>

                                <template
                                    x-if="stats.rate_limit && (stats.rate_limit.limit_requests || stats.rate_limit.limit_tokens)">
                                    <div class="space-y-3">
                                        <!-- Request Limits -->
                                        <template x-if="stats.rate_limit.limit_requests">
                                            <div
                                                class="p-2.5 bg-slate-50/50 border border-slate-200 rounded-lg text-xs hover:border-slate-300 transition">
                                                <div class="flex justify-between text-slate-500 font-semibold mb-1">
                                                    <span>Remaining Requests</span>
                                                    <span class="text-slate-700"
                                                        x-text="stats.rate_limit.remaining_requests + ' / ' + stats.rate_limit.limit_requests"></span>
                                                </div>
                                                <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                                    <div class="bg-indigo-500 h-full rounded-full transition-all duration-500"
                                                        :style="'width: ' + getProgressBarWidth(stats.rate_limit.remaining_requests, stats.rate_limit.limit_requests)">
                                                    </div>
                                                </div>
                                                <div class="text-[9px] text-slate-400 mt-1 flex justify-between">
                                                    <span>Resets in:</span>
                                                    <span class="font-medium text-slate-500"
                                                        x-text="stats.rate_limit.reset_requests"></span>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Token Limits -->
                                        <template x-if="stats.rate_limit.limit_tokens">
                                            <div
                                                class="p-2.5 bg-slate-50/50 border border-slate-200 rounded-lg text-xs hover:border-slate-300 transition">
                                                <div class="flex justify-between text-slate-500 font-semibold mb-1">
                                                    <span>Remaining Tokens</span>
                                                    <span class="text-slate-700"
                                                        x-text="stats.rate_limit.remaining_tokens + ' / ' + stats.rate_limit.limit_tokens"></span>
                                                </div>
                                                <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                                    <div class="bg-emerald-500 h-full rounded-full transition-all duration-500"
                                                        :style="'width: ' + getProgressBarWidth(stats.rate_limit.remaining_tokens, stats.rate_limit.limit_tokens)">
                                                    </div>
                                                </div>
                                                <div class="text-[9px] text-slate-400 mt-1 flex justify-between">
                                                    <span>Resets in:</span>
                                                    <span class="font-medium text-slate-500"
                                                        x-text="stats.rate_limit.reset_tokens"></span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── Preview Modal (INSIDE x-data wrapper) ── -->
        <div x-show="previewTemplate !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="previewTemplate = null">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="previewTemplate = null"></div>
            <div
                class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden border border-slate-100">
                <div class="flex items-start justify-between p-5 border-b border-slate-100 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                            :class="previewTemplate?.color_class">
                            <i :data-lucide="previewTemplate?.icon" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-base" x-text="previewTemplate?.name"></h3>
                            <p class="text-xs text-slate-500 mt-0.5" x-text="previewTemplate?.description"></p>
                        </div>
                    </div>
                    <button type="button" @click="previewTemplate = null"
                        class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-700 transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-5">
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-2">System Prompt
                        Preview (<span x-text="previewTemplate?.prompt_length"></span> huruf)</label>
                    <pre class="text-sm text-slate-700 whitespace-pre-wrap font-sans leading-relaxed bg-slate-50 border border-slate-200 rounded-lg p-4 min-h-[120px]"
                        x-text="previewTemplate?.system_prompt"></pre>
                </div>
                <div class="p-4 border-t border-slate-100 shrink-0 flex justify-end gap-2">
                    <button type="button" @click="previewTemplate = null"
                        class="px-4 py-2 text-xs font-semibold border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 transition">Tutup</button>
                    <template x-if="previewTemplate && previewTemplate.is_accessible">
                        <button type="button" @click="applyTemplate(previewTemplate); previewTemplate = null"
                            class="px-4 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg transition flex items-center gap-1.5">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i> Gunakan Template Ini
                        </button>
                    </template>
                    <template x-if="previewTemplate && !previewTemplate.is_accessible">
                        <div
                            class="px-4 py-2 text-xs font-bold bg-slate-100 text-slate-400 rounded-lg flex items-center gap-1.5">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                            <span
                                x-text="previewTemplate.prompt_length > promptMaxLength && promptMaxLength !== 200000 ? 'Melebihi Limit Huruf Paket' : 'Upgrade ke ' + packageBadge(previewTemplate).label"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

    </div>{{-- END x-data --}}

    <script>
        function aiSettingsPage() {
            return {
                init() {
                    if (this.aiEngine === 'nexabot_ai_server') {
                        this.validateLocalServer();
                    }
                    setInterval(() => this.refreshStats(), 5000);
                },
                // Core Configurations from Backend
                isEnabled: @json($aiSetting->is_enabled),
                isSuggestionsEnabled: @json($aiSetting->is_suggestions_enabled),
                botName: @json($aiSetting->bot_name) || '',
                language: @json($aiSetting->language) || 'indonesian',
                systemPrompt: @json($aiSetting->system_prompt) || '',
                fallbackMessage: @json($aiSetting->fallback_message) || '',
                temperature: @json($aiSetting->temperature),
                maxTokens: @json($aiSetting->max_tokens),
                autoReplyDelay: @json($aiSetting->auto_reply_delay),
                knowledgeSource: @json($aiSetting->knowledge_source ?? 'use_knowledge'),
                priorityMode: @json($aiSetting->priority_mode ?? 'balanced'),
                contextLimit: @json($aiSetting->context_limit ?? 50),
                configTab: 'general',
                fallbackProvider: @json($aiSetting->fallback_provider ?? ''),
                fallbackModel: @json($aiSetting->fallback_model ?? ''),
                fallbackApiKey: @json($aiSetting->fallback_api_key ? '••••••••••••••••' : ''),
                fallbackBaseUrl: @json($aiSetting->fallback_base_url ?? ''),

                // Engine Selection & Local Server configurations
                aiEngine: @json($aiSetting->getEffectiveAiEngine()),
                localServerUrl: @json($aiSetting->local_server_url ?? config('ai.local_server.default_url')),
                localServerKey: @json($aiSetting->local_server_key ?? ''),
                localServerModel: @json($aiSetting->local_server_model ?? ''),
                savedLocalServerModel: @json($aiSetting->local_server_model ?? ''),
                localValidating: false,
                localStatus: '',
                localStatusMessage: '',
                localModels: [],
                showAdvancedLocal: false,
                isSavingFallback: false,
                fallbackValidationStatus: '',
                fallbackModelsList: [],

                // Package & Template State
                packageSlug: @json($packageSlug),
                canAccessAIServer: @json($canAccessAIServer),
                nineRouterConfigured: @json($nineRouterConfigured),
                isAIServerTrial: @json($isAIServerTrial),
                aiServerTrialDaysLeft: @json($aiServerTrialDaysLeft),
                promptMaxLength: @json($promptMaxLength),
                allTemplates: @json($allTemplates),
                activeTemplateId: @json($aiSetting->active_template_id),
                templateSearch: '',
                templateCategory: 'all',
                previewTemplate: null,
                applyingTemplate: false,
                showAllTemplates: false,

                // Connection status & provider settings
                connections: @json($connections),
                providerLimit: @json($providerLimit),
                modelCatalog: @json($modelCatalog),

                // Selected interactive state
                selectedProvider: '',
                providerSearch: '',
                providerDropdownOpen: false,
                showAllModels: false,
                apiKey: '',
                customUrl: '',
                showKey: false,
                validationStatus: '', // validating, connected, invalid_key, quota_exceeded, network_error
                saveErrorMessage: '',
                activeFilter: 'all',
                providerModels: {},
                stats: @json($stats),
                modelSearch: '',
                fallbackModelSearch: '',

                // Chat simulator state
                chatInput: '',
                chatMessages: [],
                isGeneratingResponse: false,

                // Template helpers
                get filteredTemplates() {
                    return this.allTemplates.filter(t => {
                        const matchCat = this.templateCategory === 'all' || t.category === this.templateCategory;
                        const matchSearch = !this.templateSearch || t.name.toLowerCase().includes(this.templateSearch.toLowerCase()) || t.description.toLowerCase().includes(this.templateSearch.toLowerCase());
                        return matchCat && matchSearch;
                    });
                },

                packageBadge(tpl) {
                    const map = { basic: { label: 'Basic', cls: 'bg-slate-100 text-slate-600' }, pro: { label: 'Pro', cls: 'bg-violet-100 text-violet-700' }, business: { label: 'Business', cls: 'bg-amber-100 text-amber-700' }, all: { label: 'Free', cls: 'bg-emerald-100 text-emerald-700' } };
                    return map[tpl.package_type] || map.basic;
                },

                async applyTemplate(tpl) {
                    if (!tpl.is_accessible) return;
                    this.applyingTemplate = tpl.id;
                    try {
                        const res = await fetch('{{ route("dashboard.ai-settings.apply-template") }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            body: JSON.stringify({ template_id: tpl.id })
                        });
                        const data = await res.json();
                        if (data.status === 'success') {
                            this.systemPrompt = data.system_prompt;
                            this.activeTemplateId = data.template_id;
                            this.configTab = 'prompt';
                        } else {
                            alert(data.message || 'Gagal menerapkan template.');
                        }
                    } catch (e) { alert('Network error.'); }
                    this.applyingTemplate = false;
                },

                hasReachedLimit() {
                    const isAlreadyConnected = !!this.connections[this.selectedProvider];
                    const activeCount = Object.keys(this.connections).length;
                    return !isAlreadyConnected && activeCount >= this.providerLimit;
                },

                // Supported Provider metadata (from config/ai.php)
                providers: @json($byokProviders),


                init() {
                    // Find active provider and set it as selected
                    const activeConnId = @json($aiSetting->active_connection_id);
                    if (activeConnId) {
                        for (const providerId in this.connections) {
                            if (this.connections[providerId].id === activeConnId) {
                                this.selectedProvider = providerId;
                                this.apiKey = '••••••••••••••••';
                                this.customUrl = this.connections[providerId].custom_url || '';
                                break;
                            }
                        }
                    } else if (Object.keys(this.connections).length > 0) {
                        this.selectedProvider = Object.keys(this.connections)[0];
                        this.apiKey = '••••••••••••••••';
                        this.customUrl = this.connections[this.selectedProvider].custom_url || '';
                    }

                    if (this.selectedProvider) {
                        this.loadProviderModels(this.selectedProvider);
                    }

                    // On page load: if fallback is already configured, mark as connected
                    // and pre-populate model list from static catalog — no network call needed.
                    if (this.fallbackProvider && this.fallbackApiKey) {
                        this.fallbackValidationStatus = 'connected';
                        let list = this.modelCatalog.filter(m => m.provider === this.fallbackProvider);
                        if (this.fallbackModel && !list.some(m => m.id === this.fallbackModel)) {
                            let catalogModel = this.modelCatalog.find(m => m.id === this.fallbackModel);
                            if (catalogModel) {
                                list.push(catalogModel);
                            } else {
                                list.push({
                                    id: this.fallbackModel,
                                    name: this.fallbackModel.split('/').pop() || this.fallbackModel,
                                    provider: this.fallbackProvider
                                });
                            }
                        }
                        this.fallbackModelsList = list;
                    }

                    if (this.isLocalEngine()) {
                        if (this.aiEngine !== 'ai_9router' && !this.localServerUrl) {
                            this.localServerUrl = @json(config('ai.local_server.default_url'));
                        }
                        this.validateLocalServer();
                    }
                },

                isLocalEngine() {
                    return ['nexabot_ai_server', 'ai_nexa', 'ai_9router'].includes(this.aiEngine);
                },

                getCurrentProviderName() {
                    const provider = this.providers.find(p => p.id === this.selectedProvider);
                    return provider ? provider.name : '';
                },

                getCurrentProviderLogo() {
                    const provider = this.providers.find(p => p.id === this.selectedProvider);
                    return provider ? provider.logo : '';
                },

                getCurrentProviderDesc() {
                    const provider = this.providers.find(p => p.id === this.selectedProvider);
                    return provider ? provider.desc : '';
                },

                getCurrentProviderBg() {
                    const provider = this.providers.find(p => p.id === this.selectedProvider);
                    return provider ? provider.bg : 'bg-slate-100 text-slate-600 border border-slate-200';
                },

                filteredProviders() {
                    const query = this.providerSearch.trim().toLowerCase();
                    return this.providers.filter(provider => {
                        if (!query) return true;
                        return provider.name.toLowerCase().includes(query) || (provider.desc && provider.desc.toLowerCase().includes(query));
                    });
                },

                selectProvider(providerId) {
                    this.selectedProvider = providerId;
                    this.validationStatus = '';
                    this.saveErrorMessage = '';
                    this.showKey = false;
                    this.providerSearch = '';
                    this.showAllModels = false;
                    this.modelSearch = '';

                    if (this.connections[providerId]) {
                        this.apiKey = '••••••••••••••••';
                        this.customUrl = this.connections[providerId].custom_url || '';
                        this.loadProviderModels(providerId);
                    } else {
                        this.apiKey = '';
                        this.customUrl = '';
                    }
                },

                async loadProviderModels(providerId) {
                    if (!this.connections[providerId]) return;
                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.fetch-models") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ provider: providerId })
                        });
                        const data = await response.json();
                        if (data.status === 'success' && data.models && data.models.length > 0) {
                            this.providerModels[providerId] = data.models;
                        }
                    } catch (err) {
                        console.error('Error fetching models for provider:', providerId, err);
                    }
                },

                filteredModels() {
                    if (!this.selectedProvider) return [];
                    let models = this.providerModels[this.selectedProvider] && this.providerModels[this.selectedProvider].length > 0
                        ? this.providerModels[this.selectedProvider]
                        : this.modelCatalog.filter(m => m.provider === this.selectedProvider);

                    if (this.activeFilter !== 'all') {
                        models = models.filter(m => !m.filters || m.filters.includes(this.activeFilter));
                    }

                    // Filter by search query
                    const query = this.modelSearch ? this.modelSearch.trim().toLowerCase() : '';
                    if (query) {
                        models = models.filter(m =>
                            m.name.toLowerCase().includes(query) ||
                            m.id.toLowerCase().includes(query)
                        );
                    }

                    // Sort: Active model first, then Recommended model first
                    return [...models].sort((a, b) => {
                        const aActive = this.isActiveModel(a.id);
                        const bActive = this.isActiveModel(b.id);
                        if (aActive && !bActive) return -1;
                        if (!aActive && bActive) return 1;

                        const aRec = a.recommended ? 1 : 0;
                        const bRec = b.recommended ? 1 : 0;
                        if (aRec !== bRec) return bRec - aRec;

                        return 0;
                    });
                },

                isActiveModel(modelId) {
                    const conn = this.connections[this.selectedProvider];
                    return conn && conn.selected_model === modelId;
                },

                getActiveModelLabel() {
                    if (['ai_9router', 'nexabot_ai_server', 'ai_nexa', 'ai_server_saya'].includes(this.aiEngine)) {
                        return 'Nexa AI (Auto-Routed Model)';
                    }
                    if (!this.selectedProvider || !this.connections[this.selectedProvider]) {
                        return 'No provider selected';
                    }
                    const activeModelId = this.connections[this.selectedProvider].selected_model;
                    if (!activeModelId) return 'No model selected';

                    // Try dynamically loaded models first
                    const dynModels = this.providerModels[this.selectedProvider] || [];
                    const dynModel = dynModels.find(m => m.id === activeModelId);
                    if (dynModel) return dynModel.name;

                    // Fallback to static catalog
                    const modelObj = this.modelCatalog.find(m => m.id === activeModelId);
                    return modelObj ? modelObj.name : activeModelId;
                },

                async validateApiKey() {
                    if (!this.apiKey && this.selectedProvider !== 'ollama') return;

                    this.validationStatus = 'validating';
                    this.saveErrorMessage = '';

                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.validate") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                provider: this.selectedProvider,
                                api_key: this.apiKey,
                                custom_url: this.customUrl
                            })
                        });

                        const data = await response.json();
                        this.validationStatus = data.status;
                        if (data.models && data.models.length) {
                            this.providerModels[this.selectedProvider] = data.models;
                        }
                    } catch (err) {
                        console.error(err);
                        this.validationStatus = 'network_error';
                    }
                },

                async saveConnection() {
                    if (!this.apiKey && this.selectedProvider !== 'ollama') return;

                    this.validationStatus = 'validating';

                    try {
                        const payload = {
                            provider: this.selectedProvider,
                            api_key: this.apiKey === '••••••••••••••••' ? null : this.apiKey,
                            custom_url: this.customUrl
                        };

                        const response = await fetch('{{ route("dashboard.ai-settings.connection") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await response.json();

                        if (data.status === 'success') {
                            this.connections[this.selectedProvider] = data.connection;
                            this.validationStatus = 'connected';
                            this.saveErrorMessage = '';
                            if (data.models && data.models.length) {
                                this.providerModels[this.selectedProvider] = data.models;
                            }

                            // Trigger select first model by default if not set
                            const availableModels = this.filteredModels();
                            if (availableModels.length > 0 && !data.connection.selected_model) {
                                this.selectModel(availableModels[0].id);
                            } else {
                                // Refresh stats
                                this.refreshStats();
                            }

                            alert('✓ Provider saved and active');
                        } else {
                            this.saveErrorMessage = data.message || 'Failed to save provider connection';
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Connection failure error occurred');
                        this.validationStatus = 'network_error';
                    }
                },

                async deleteConnection() {
                    if (!confirm('Apakah Anda yakin ingin menghapus koneksi provider ini?')) return;

                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.connection.delete") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                provider: this.selectedProvider
                            })
                        });

                        const data = await response.json();

                        if (data.status === 'success') {
                            delete this.connections[this.selectedProvider];
                            this.apiKey = '';
                            this.customUrl = '';
                            this.validationStatus = '';
                            this.refreshStats();

                            // Reinitialize icons if needed
                            if (typeof lucide !== 'undefined') {
                                setTimeout(() => lucide.createIcons(), 50);
                            }

                            alert('✓ Koneksi berhasil dihapus');
                        } else {
                            alert('Error: ' + (data.message || 'Gagal menghapus koneksi'));
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Gagal menghubungi server.');
                    }
                },

                async selectModel(modelId) {
                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.select-model") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                provider: this.selectedProvider,
                                model: modelId
                            })
                        });

                        const data = await response.json();

                        if (data.status === 'success') {
                            this.connections[this.selectedProvider] = data.connection;
                            this.refreshStats();
                        } else {
                            alert(data.message || 'Error selecting model');
                        }
                    } catch (err) {
                        console.error(err);
                    }
                },

                async saveConfig() {
                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.config") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                bot_name: this.botName,
                                language: this.language,
                                system_prompt: this.systemPrompt,
                                fallback_message: this.fallbackMessage,
                                temperature: this.temperature,
                                max_tokens: this.maxTokens,
                                auto_reply_delay: this.autoReplyDelay,
                                knowledge_source: this.knowledgeSource,
                                priority_mode: this.priorityMode,
                                is_enabled: this.isEnabled,
                                is_suggestions_enabled: this.isSuggestionsEnabled,
                                context_limit: this.contextLimit
                            })
                        });

                        const contentType = response.headers.get('content-type') || '';
                        if (!contentType.includes('application/json')) {
                            if (response.status === 419) {
                                alert('Sesi Anda telah berakhir. Halaman akan di-refresh.');
                                window.location.reload();
                            } else {
                                alert('Terjadi kesalahan. Halaman akan di-refresh.');
                                window.location.reload();
                            }
                            return;
                        }

                        const data = await response.json();

                        if (data.status === 'success') {
                            alert('Pengaturan Data Bisnis Berhasil Disimpan');
                        } else {
                            alert(data.message || 'Error saving configuration');
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Koneksi gagal atau terjadi kesalahan. Silakan coba lagi.');
                    }
                },

                onFallbackProviderChange() {
                    this.fallbackValidationStatus = '';
                    this.fallbackModelsList = [];
                    this.fallbackModelSearch = '';
                    if (this.fallbackProvider) {
                        const savedProvider = @json($aiSetting->fallback_provider ?? '');
                        if (this.fallbackProvider === savedProvider) {
                            this.fallbackModel = @json($aiSetting->fallback_model ?? '');
                            this.fallbackApiKey = @json($aiSetting->fallback_api_key ? '••••••••••••••••' : '');
                            this.fallbackBaseUrl = @json($aiSetting->fallback_base_url ?? '');
                            if (this.fallbackApiKey) {
                                // Key sudah tersimpan sebelumnya, langsung mark connected
                                // tanpa network call ke provider AI
                                this.fallbackValidationStatus = 'connected';
                                let list = this.modelCatalog.filter(m => m.provider === this.fallbackProvider);
                                if (this.fallbackModel && !list.some(m => m.id === this.fallbackModel)) {
                                    let catalogModel = this.modelCatalog.find(m => m.id === this.fallbackModel);
                                    if (catalogModel) {
                                        list.push(catalogModel);
                                    } else {
                                        list.push({
                                            id: this.fallbackModel,
                                            name: this.fallbackModel.split('/').pop() || this.fallbackModel,
                                            provider: this.fallbackProvider
                                        });
                                    }
                                }
                                this.fallbackModelsList = list;
                            }
                        } else {
                            this.fallbackModel = '';
                            this.fallbackApiKey = '';
                            this.fallbackBaseUrl = '';
                        }
                    } else {
                        this.fallbackModel = '';
                        this.fallbackApiKey = '';
                        this.fallbackBaseUrl = '';
                    }
                },

                async validateFallbackKey() {
                    if (!this.fallbackProvider) return;
                    if (!this.fallbackApiKey && this.fallbackProvider !== 'ollama') return;

                    // If key is still masked (unchanged), we can't re-validate without the real key
                    // Just mark as connected since it was saved previously
                    if (this.fallbackApiKey === '••••••••••••••••') {
                        this.fallbackValidationStatus = 'connected';
                        let list = this.modelCatalog.filter(m => m.provider === this.fallbackProvider);
                        if (this.fallbackModel && !list.some(m => m.id === this.fallbackModel)) {
                            let catalogModel = this.modelCatalog.find(m => m.id === this.fallbackModel);
                            if (catalogModel) {
                                list.push(catalogModel);
                            } else {
                                list.push({
                                    id: this.fallbackModel,
                                    name: this.fallbackModel.split('/').pop() || this.fallbackModel,
                                    provider: this.fallbackProvider
                                });
                            }
                        }
                        this.fallbackModelsList = list;
                        return;
                    }

                    this.fallbackValidationStatus = 'validating';

                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.validate") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                provider: this.fallbackProvider,
                                api_key: this.fallbackApiKey,
                                custom_url: this.fallbackBaseUrl,
                                is_fallback: true
                            })
                        });

                        const data = await response.json();
                        this.fallbackValidationStatus = data.status;
                        if (data.status === 'connected' && data.models && data.models.length) {
                            let list = data.models;
                            if (this.fallbackModel && !list.some(m => m.id === this.fallbackModel)) {
                                let catalogModel = this.modelCatalog.find(m => m.id === this.fallbackModel);
                                if (catalogModel) {
                                    list.push(catalogModel);
                                } else {
                                    list.push({
                                        id: this.fallbackModel,
                                        name: this.fallbackModel.split('/').pop() || this.fallbackModel,
                                        provider: this.fallbackProvider
                                    });
                                }
                            }
                            this.fallbackModelsList = list;
                        } else {
                            // Fallback to static catalog models
                            let list = this.modelCatalog.filter(m => m.provider === this.fallbackProvider);
                            if (this.fallbackModel && !list.some(m => m.id === this.fallbackModel)) {
                                let catalogModel = this.modelCatalog.find(m => m.id === this.fallbackModel);
                                if (catalogModel) {
                                    list.push(catalogModel);
                                } else {
                                    list.push({
                                        id: this.fallbackModel,
                                        name: this.fallbackModel.split('/').pop() || this.fallbackModel,
                                        provider: this.fallbackProvider
                                    });
                                }
                            }
                            this.fallbackModelsList = list;
                        }
                    } catch (err) {
                        console.error(err);
                        this.fallbackValidationStatus = 'network_error';
                        // Fallback to static catalog models
                        let list = this.modelCatalog.filter(m => m.provider === this.fallbackProvider);
                        if (this.fallbackModel && !list.some(m => m.id === this.fallbackModel)) {
                            let catalogModel = this.modelCatalog.find(m => m.id === this.fallbackModel);
                            if (catalogModel) {
                                list.push(catalogModel);
                            } else {
                                list.push({
                                    id: this.fallbackModel,
                                    name: this.fallbackModel.split('/').pop() || this.fallbackModel,
                                    provider: this.fallbackProvider
                                });
                            }
                        }
                        this.fallbackModelsList = list;
                    }
                    setTimeout(() => { if (window.lucide) lucide.createIcons(); }, 50);
                },

                getFallbackModelsOptionsHtml() {
                    let html = '<option value="">-- Pilih Model Cadangan --</option>';
                    const query = this.fallbackModelSearch ? this.fallbackModelSearch.trim().toLowerCase() : '';
                    let filtered = [...this.fallbackModelsList];

                    if (this.fallbackModel && !filtered.some(m => m.id === this.fallbackModel)) {
                        let catalogModel = this.modelCatalog.find(m => m.id === this.fallbackModel);
                        if (catalogModel) {
                            filtered.push(catalogModel);
                        } else {
                            filtered.push({
                                id: this.fallbackModel,
                                name: this.fallbackModel.split('/').pop() || this.fallbackModel,
                                provider: this.fallbackProvider
                            });
                        }
                    }

                    if (query) {
                        filtered = filtered.filter(m =>
                            m.name.toLowerCase().includes(query) ||
                            m.id.toLowerCase().includes(query) ||
                            m.id === this.fallbackModel
                        );
                    }
                    filtered.forEach(m => {
                        const isSelected = m.id === this.fallbackModel ? ' selected' : '';
                        html += `<option value="${m.id}"${isSelected}>${m.name}</option>`;
                    });
                    return html;
                },

                getFallbackModelName(modelId) {
                    if (!modelId) return '';
                    let model = this.fallbackModelsList.find(m => m.id === modelId);
                    if (!model) {
                        model = this.modelCatalog.find(m => m.id === modelId);
                    }
                    return model ? model.name : (modelId.split('/').pop() || modelId);
                },

                getFilteredFallbackModels() {
                    const query = this.fallbackModelSearch ? this.fallbackModelSearch.trim().toLowerCase() : '';
                    let filtered = [...this.fallbackModelsList];

                    if (this.fallbackModel && !filtered.some(m => m.id === this.fallbackModel)) {
                        let catalogModel = this.modelCatalog.find(m => m.id === this.fallbackModel);
                        if (catalogModel) {
                            filtered.push(catalogModel);
                        } else {
                            filtered.push({
                                id: this.fallbackModel,
                                name: this.fallbackModel.split('/').pop() || this.fallbackModel,
                                provider: this.fallbackProvider
                            });
                        }
                    }

                    if (query) {
                        filtered = filtered.filter(m =>
                            m.name.toLowerCase().includes(query) ||
                            m.id.toLowerCase().includes(query) ||
                            m.id === this.fallbackModel
                        );
                    }
                    return filtered;
                },

                async saveFallback() {
                    if (this.isSavingFallback) return;
                    this.isSavingFallback = true;
                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.save-fallback") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                fallback_provider: this.fallbackProvider,
                                fallback_model: this.fallbackModel,
                                fallback_api_key: this.fallbackApiKey,
                                fallback_base_url: this.fallbackBaseUrl
                            })
                        });

                        const data = await response.json();

                        if (data.status === 'success') {
                            alert('✓ Pengaturan AI Fallback berhasil disimpan');
                            if (data.data.fallback_api_key) {
                                this.fallbackApiKey = '••••••••••••••••';
                            }
                        } else {
                            alert('Error: ' + (data.message || 'Gagal menyimpan AI Fallback'));
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Gagal menyimpan AI Fallback. Silakan coba lagi.');
                    } finally {
                        this.isSavingFallback = false;
                    }
                },

                async disconnectFallback() {
                    if (!confirm('Apakah Anda yakin ingin memutus koneksi fallback anti-down ini?')) return;

                    this.isSavingFallback = true;
                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.save-fallback") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                fallback_provider: '',
                                fallback_model: '',
                                fallback_api_key: '',
                                fallback_base_url: ''
                            })
                        });

                        const data = await response.json();

                        if (data.status === 'success') {
                            this.fallbackProvider = '';
                            this.fallbackModel = '';
                            this.fallbackApiKey = '';
                            this.fallbackBaseUrl = '';
                            this.fallbackValidationStatus = '';
                            this.fallbackModelsList = [];
                            this.fallbackModelSearch = '';

                            if (typeof lucide !== 'undefined') {
                                setTimeout(() => lucide.createIcons(), 50);
                            }

                            alert('✓ Koneksi fallback berhasil diputus');
                        } else {
                            alert('Error: ' + (data.message || 'Gagal memutus koneksi fallback'));
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Gagal memutus koneksi fallback. Silakan coba lagi.');
                    } finally {
                        this.isSavingFallback = false;
                    }
                },

                async toggleAI() {
                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.toggle") }}', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });

                        // Handle non-JSON responses (CSRF expired, session timeout, redirect)
                        const contentType = response.headers.get('content-type') || '';
                        if (!contentType.includes('application/json')) {
                            if (response.status === 419) {
                                alert('Sesi Anda telah berakhir. Halaman akan di-refresh.');
                                window.location.reload();
                            } else {
                                alert('Terjadi kesalahan. Halaman akan di-refresh.');
                                window.location.reload();
                            }
                            return;
                        }

                        const data = await response.json();

                        if (data.status === 'success') {
                            this.isEnabled = data.is_enabled;
                        } else {
                            alert('Gagal: ' + (data.message || data.error || 'Tidak dapat mengubah status AI.'));
                        }
                    } catch (error) {
                        console.error('Error toggling AI:', error);
                        alert('Koneksi gagal. Pastikan koneksi internet Anda stabil, lalu coba lagi.');
                    }
                },

                async refreshStats() {
                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.statistics") }}');
                        this.stats = await response.json();
                    } catch (err) {
                        console.error(err);
                    }
                },

                getProgressBarWidth(remaining, limit) {
                    if (remaining === undefined || limit === undefined || remaining === null || limit === null) return '0%';
                    const remStr = String(remaining).toLowerCase();
                    const limStr = String(limit).toLowerCase();

                    // If rate limited or blocked, progress should be 0%
                    if (remStr.includes('limit') || remStr.includes('block') || remStr.includes('exceed') || remStr.includes('rate') || remStr === '0') {
                        return '0%';
                    }

                    const remNum = parseFloat(remStr.replace(/,/g, ''));
                    const limNum = parseFloat(limStr.replace(/,/g, ''));
                    if (isNaN(remNum) || isNaN(limNum) || limNum <= 0) {
                        return '100%';
                    }
                    return Math.min(100, Math.max(0, (remNum / limNum) * 100)) + '%';
                },

                // Chat Simulator Logics
                sendMessage() {
                    if (!this.chatInput.trim() || this.isGeneratingResponse) return;

                    const userText = this.chatInput;
                    const now = new Date();
                    const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

                    this.chatMessages.push({
                        role: 'user',
                        content: userText,
                        time: timeStr
                    });

                    this.chatInput = '';
                    this.isGeneratingResponse = true;

                    this.$nextTick(() => {
                        this.scrollToaBottom();
                    });

                    fetch('{{ route("dashboard.ai-settings.test-chat") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            message: userText,
                            system_prompt: this.systemPrompt,
                            priority_mode: this.priorityMode,
                            knowledge_source: this.knowledgeSource
                        })
                    })
                        .then(res => res.json())
                        .then(data => {
                            this.isGeneratingResponse = false;
                            if (data.status === 'success') {
                                const aiNow = new Date();
                                const aiTime = aiNow.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                                this.chatMessages.push({
                                    role: 'assistant',
                                    content: data.response,
                                    time: aiTime,
                                    meta: `${data.model} (${data.response_time}ms)`
                                });
                                this.refreshStats();

                                // If all checklist steps are complete, redirect to celebration after a short delay
                                // so the user sees the bot reply first
                                if (data.celebration_redirect) {
                                    setTimeout(() => {
                                        window.location.href = data.celebration_redirect;
                                    }, 1800);
                                }
                            } else {
                                this.chatMessages.push({
                                    role: 'assistant',
                                    content: 'Error: ' + (data.message || 'Unable to contact AI provider.'),
                                    time: timeStr
                                });
                            }
                            this.$nextTick(() => {
                                this.scrollToBottom();
                            });
                        })
                        .catch(err => {
                            this.isGeneratingResponse = false;
                            this.chatMessages.push({
                                role: 'assistant',
                                content: 'Error: Connection error. Please verify key credentials and endpoint URLs.',
                                time: timeStr
                            });
                            this.$nextTick(() => {
                                this.scrollToBottom();
                            });
                        });
                },

                async selectEngine(engine) {
                    if (engine === 'ai_9router' && !this.nineRouterConfigured) {
                        alert('9Router belum dikonfigurasi');
                        return;
                    }
                    if (engine !== 'byok' && !this.canAccessAIServer) {
                        alert('Upgrade paket Anda! Fitur AI Lokal hanya tersedia untuk paket dengan AI, atau masa trial 1 bulan Anda telah berakhir.');
                        return;
                    }
                    this.aiEngine = engine;

                    if (engine === 'ai_nexa' || engine === 'nexabot_ai_server') {
                        const defaultLocalUrl = @json(config('ai.local_server.default_url'));
                        const nineRouterUrl = @json(rtrim((string) config('ai.ninerouter.base_url'), '/'));
                        if (!this.localServerUrl || (nineRouterUrl && this.localServerUrl === nineRouterUrl) || this.localServerUrl.includes('localhost')) {
                            this.localServerUrl = defaultLocalUrl;
                        }
                    }

                    if (this.isLocalEngine()) {
                        this.validateLocalServer();
                    }
                    this.saveLocalServer(true);
                },

                async validateLocalServer() {
                    this.localValidating = true;
                    this.localStatus = 'validating';
                    this.localStatusMessage = 'Menghubungkan ke Server AI...';

                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.local-server.validate") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                ai_engine: this.aiEngine,
                                local_server_url: this.localServerUrl,
                                local_server_key: this.localServerKey
                            })
                        });
                        const data = await response.json();
                        this.localValidating = false;
                        if (data.status === 'connected') {
                            this.localStatus = 'connected';
                            this.localStatusMessage = data.message;
                            this.localModels = data.models || [];

                            this.$nextTick(() => {
                                setTimeout(() => {
                                    if (this.savedLocalServerModel && this.localModels.some(m => m.id === this.savedLocalServerModel)) {
                                        this.localServerModel = this.savedLocalServerModel;
                                    } else if (this.localModels.length > 0) {
                                        this.localServerModel = this.localModels[0].id;
                                        this.saveLocalServer(true);
                                    }
                                }, 100);
                            });
                        } else {
                            this.localStatus = 'offline';
                            this.localStatusMessage = data.message || 'Tidak dapat terhubung ke server.';
                            this.localModels = [];
                        }
                    } catch (e) {
                        this.localValidating = false;
                        this.localStatus = 'offline';
                        this.localStatusMessage = 'Koneksi gagal: ' + e.message;
                        this.localModels = [];
                    }
                    this.$nextTick(() => {
                        if (typeof lucide !== 'undefined' && lucide.createIcons) {
                            lucide.createIcons();
                        }
                    });
                },

                async saveLocalServer(quiet = false) {
                    this.localValidating = true;
                    try {
                        const response = await fetch('{{ route("dashboard.ai-settings.local-server.save") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                ai_engine: this.aiEngine,
                                local_server_url: this.localServerUrl,
                                local_server_key: this.localServerKey,
                                local_server_model: this.localServerModel
                            })
                        });
                        const data = await response.json();
                        this.localValidating = false;
                        if (data.status === 'success') {
                            this.savedLocalServerModel = this.localServerModel;
                            if (!quiet) {
                                alert('✓ Konfigurasi AI Engine berhasil disimpan!');
                            }
                        } else {
                            if (!quiet) {
                                alert(data.message || 'Gagal menyimpan konfigurasi.');
                            }
                        }
                    } catch (e) {
                        this.localValidating = false;
                        if (!quiet) {
                            alert('Terjadi kesalahan koneksi saat menyimpan konfigurasi.');
                        }
                    }
                },

                getAvailableModels() {
                    const defaults = [
                        { id: 'gemma4:e2b', name: 'gemma4:e2b (Ollama)' },
                        { id: 'groq/llama-3.3-70b-versatile', name: 'groq/llama-3.3-70b-versatile (9Router)' },
                        { id: 'gemini/gemini-3-flash-preview', name: 'gemini/gemini-3-flash-preview (9Router)' },
                        { id: 'qwen2.5:0.5b-16k', name: 'qwen2.5:0.5b-16k (Ollama)' },
                        { id: 'qwen2.5:0.5b', name: 'qwen2.5:0.5b (Ollama)' },
                        { id: 'gemma2:9b', name: 'gemma2:9b' },
                        { id: 'llama3:8b', name: 'llama3:8b' }
                    ];

                    let list = [];
                    if (this.localModels && this.localModels.length > 0) {
                        list = [...this.localModels];
                    } else {
                        list = [...defaults];
                    }

                    if (this.localServerModel && !list.some(m => m.id === this.localServerModel)) {
                        list.unshift({ id: this.localServerModel, name: this.localServerModel });
                    }

                    return list;
                },

                clearChat() {
                    this.chatMessages = [];
                },

                scrollToBottom() {
                    const chatWindow = document.getElementById('chatWindow');
                    if (chatWindow) {
                        chatWindow.scrollTop = chatWindow.scrollHeight;
                    }
                }
            };
        }
    </script>

    <style>
        .scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .scrollbar::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }

        .scrollbar::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }
    </style>
@endsection