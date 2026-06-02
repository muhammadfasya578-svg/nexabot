@extends('layouts.layout')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 p-4 sm:p-6">
    <!-- Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-white mb-2">⚙️ AI Settings</h1>
                <p class="text-slate-400">Configure your AI auto-reply system</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-4 py-2 rounded-full {{ $aiSetting->is_enabled ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400' }} text-sm font-medium">
                    {{ $aiSetting->is_enabled ? '✓ AI Enabled' : '✗ AI Disabled' }}
                </span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Settings Form -->
        <div class="lg:col-span-2">
            <!-- Package Info Card -->
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-6 mb-6">
                <h3 class="text-lg font-semibold text-white mb-4">📦 Package Limits</h3>
                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <p class="text-slate-400 text-sm">Daily Limit</p>
                        <p class="text-2xl font-bold text-white mt-1">
                            @if($aiSetting->getDailyLimit() >= 999999)
                                ∞
                            @else
                                {{ $aiSetting->getDailyLimit() }}
                            @endif
                        </p>
                        <p class="text-xs text-slate-500 mt-1">{{ $package->name }} Package</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-sm">Today Used</p>
                        <p class="text-2xl font-bold text-blue-400 mt-1">{{ $stats['today_replies'] }}</p>
                        <div class="w-full bg-slate-700 rounded-full h-2 mt-2">
                            <div class="bg-blue-500 h-2 rounded-full" style="width: {{ ($stats['today_replies'] / max(1, $aiSetting->getDailyLimit())) * 100 }}%"></div>
                        </div>
                    </div>
                    <div>
                        <p class="text-slate-400 text-sm">Remaining</p>
                        <p class="text-2xl font-bold text-green-400 mt-1">{{ $stats['remaining_daily'] }}</p>
                        <p class="text-xs text-slate-500 mt-1">replies today</p>
                    </div>
                </div>
            </div>

            <!-- Settings Form -->
            <form id="aiSettingsForm" class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-6">
                @csrf

                <!-- Bot Name -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-white mb-2">🤖 Bot Name</label>
                    <input 
                        type="text" 
                        name="bot_name" 
                        value="{{ $aiSetting->bot_name }}"
                        placeholder="e.g., NexaBot Assistant"
                        class="w-full px-4 py-2 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                    <p class="text-xs text-slate-400 mt-1">The name customers will see</p>
                </div>

                <!-- Language Selection -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-white mb-2">🌍 Language</label>
                    <select 
                        name="language"
                        class="w-full px-4 py-2 bg-slate-700 border border-slate-600 rounded-lg text-white focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                        <option value="indonesian" {{ $aiSetting->language === 'indonesian' ? 'selected' : '' }}>🇮🇩 Indonesian</option>
                        <option value="english" {{ $aiSetting->language === 'english' ? 'selected' : '' }}>🇬🇧 English</option>
                        <option value="malay" {{ $aiSetting->language === 'malay' ? 'selected' : '' }}>🇲🇾 Malay</option>
                        <option value="custom" {{ $aiSetting->language === 'custom' ? 'selected' : '' }}>⚙️ Custom</option>
                    </select>
                </div>

                <!-- System Prompt -->
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-white">📝 System Prompt</label>
                        <span class="text-xs text-slate-400">
                            <span id="charCount">{{ strlen($aiSetting->system_prompt) }}</span>/2000
                        </span>
                    </div>
                    <textarea 
                        name="system_prompt"
                        rows="6"
                        maxlength="2000"
                        class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 font-mono text-sm"
                        placeholder="You are a professional customer service assistant. Always answer politely..."
                    >{{ $aiSetting->system_prompt }}</textarea>
                    <p class="text-xs text-slate-400 mt-2">
                        Instructions that guide the AI's behavior. Be specific about tone, language, and constraints.
                    </p>
                </div>

                <!-- Temperature Slider -->
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <label class="block text-sm font-medium text-white">🌡️ Temperature (Creativity)</label>
                        <div class="flex items-center gap-3">
                            <input 
                                type="range" 
                                name="temperature" 
                                min="0" 
                                max="1" 
                                step="0.1"
                                value="{{ $aiSetting->temperature }}"
                                class="w-32 h-2 bg-slate-700 rounded-lg appearance-none cursor-pointer"
                                id="tempSlider"
                            >
                            <span class="text-white font-semibold min-w-[40px]">{{ number_format($aiSetting->temperature, 1) }}</span>
                        </div>
                    </div>
                    <div class="flex justify-between text-xs text-slate-400">
                        <span>🎯 Accurate</span>
                        <span id="tempLabel">{{ $aiSetting->getTemperatureLabel() }}</span>
                        <span>✨ Creative</span>
                    </div>
                </div>

                <!-- Response Length -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-white mb-2">📏 Response Length</label>
                    <div class="grid grid-cols-3 gap-3">
                        <label class="flex items-center p-3 bg-slate-700 border border-slate-600 rounded-lg cursor-pointer {{ $aiSetting->response_length === 'short' ? 'border-blue-500 bg-blue-500/10' : '' }} hover:border-blue-400">
                            <input type="radio" name="response_length" value="short" {{ $aiSetting->response_length === 'short' ? 'checked' : '' }} class="mr-2">
                            <span class="text-white text-sm">Short</span>
                        </label>
                        <label class="flex items-center p-3 bg-slate-700 border border-slate-600 rounded-lg cursor-pointer {{ $aiSetting->response_length === 'medium' ? 'border-blue-500 bg-blue-500/10' : '' }} hover:border-blue-400">
                            <input type="radio" name="response_length" value="medium" {{ $aiSetting->response_length === 'medium' ? 'checked' : '' }} class="mr-2">
                            <span class="text-white text-sm">Medium</span>
                        </label>
                        <label class="flex items-center p-3 bg-slate-700 border border-slate-600 rounded-lg cursor-pointer {{ $aiSetting->response_length === 'long' ? 'border-blue-500 bg-blue-500/10' : '' }} hover:border-blue-400">
                            <input type="radio" name="response_length" value="long" {{ $aiSetting->response_length === 'long' ? 'checked' : '' }} class="mr-2">
                            <span class="text-white text-sm">Long</span>
                        </label>
                    </div>
                </div>

                <!-- Fallback Message -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-white mb-2">🚨 Fallback Message</label>
                    <textarea 
                        name="fallback_message"
                        rows="3"
                        maxlength="1000"
                        class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                        placeholder="Message sent when AI fails..."
                    >{{ $aiSetting->fallback_message }}</textarea>
                    <p class="text-xs text-slate-400 mt-2">Shown if AI can't generate a response</p>
                </div>

                <!-- Enable/Disable Toggle -->
                <div class="flex items-center gap-4 p-4 bg-slate-700/50 rounded-lg mb-6">
                    <div class="flex-1">
                        <p class="text-white font-medium">AI Auto Reply Status</p>
                        <p class="text-sm text-slate-400">Enable to automatically reply to messages</p>
                    </div>
                    <button 
                        type="button"
                        id="enableToggle"
                        class="px-6 py-2 rounded-lg font-medium transition-all {{ $aiSetting->is_enabled ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-green-600 text-white hover:bg-green-700' }}"
                    >
                        {{ $aiSetting->is_enabled ? '🔴 Disable AI' : '🟢 Enable AI' }}
                    </button>
                </div>

                <!-- Save Button -->
                <div class="flex gap-3">
                    <button 
                        type="submit"
                        class="flex-1 px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-all"
                    >
                        💾 Save Settings
                    </button>
                    <a 
                        href="{{ route('dashboard.ai-test') }}"
                        class="px-4 py-3 bg-purple-600 hover:bg-purple-700 text-white font-medium rounded-lg transition-all"
                    >
                        🧪 Test AI
                    </a>
                </div>
            </form>
        </div>

        <!-- Right Sidebar - Statistics & Info -->
        <div class="lg:col-span-1">
            <!-- Stats Card -->
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-6 mb-6">
                <h3 class="text-lg font-semibold text-white mb-4">📊 Statistics</h3>

                <div class="space-y-4">
                    <!-- Today's Replies -->
                    <div class="flex items-center justify-between p-3 bg-slate-700/50 rounded-lg">
                        <div>
                            <p class="text-slate-400 text-sm">Today's Replies</p>
                            <p class="text-2xl font-bold text-white mt-1">{{ $stats['today_replies'] }}</p>
                        </div>
                        <span class="text-3xl">📤</span>
                    </div>

                    <!-- Monthly Replies -->
                    <div class="flex items-center justify-between p-3 bg-slate-700/50 rounded-lg">
                        <div>
                            <p class="text-slate-400 text-sm">Monthly Replies</p>
                            <p class="text-2xl font-bold text-white mt-1">{{ $stats['monthly_replies'] }}</p>
                        </div>
                        <span class="text-3xl">📈</span>
                    </div>

                    <!-- Avg Response Time -->
                    <div class="flex items-center justify-between p-3 bg-slate-700/50 rounded-lg">
                        <div>
                            <p class="text-slate-400 text-sm">Avg Response Time</p>
                            <p class="text-2xl font-bold text-white mt-1">{{ round($stats['average_response_time']) }}ms</p>
                        </div>
                        <span class="text-3xl">⚡</span>
                    </div>

                    <!-- Tokens Used Today -->
                    <div class="flex items-center justify-between p-3 bg-slate-700/50 rounded-lg">
                        <div>
                            <p class="text-slate-400 text-sm">Tokens Used Today</p>
                            <p class="text-2xl font-bold text-white mt-1">{{ $stats['tokens_used_today'] }}</p>
                        </div>
                        <span class="text-3xl">🔋</span>
                    </div>
                </div>
            </div>

            <!-- Quick Tips -->
            <div class="bg-blue-500/10 border border-blue-500/30 rounded-xl p-4">
                <h4 class="text-white font-semibold mb-3 flex items-center gap-2">
                    <span>💡</span> Tips
                </h4>
                <ul class="text-sm text-slate-300 space-y-2">
                    <li>✓ Be specific in system prompt</li>
                    <li>✓ Test before enabling</li>
                    <li>✓ Monitor token usage</li>
                    <li>✓ Update prompts regularly</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('tempSlider').addEventListener('input', function(e) {
    const temp = parseFloat(e.target.value);
    const labels = {
        0: 'Very Accurate',
        0.3: 'Accurate',
        0.6: 'Balanced',
        0.8: 'Creative',
        1: 'Very Creative'
    };

    let label = 'Balanced';
    if (temp <= 0.3) label = 'Very Accurate';
    else if (temp <= 0.6) label = 'Accurate';
    else if (temp <= 0.8) label = 'Balanced';
    else label = 'Very Creative';

    document.getElementById('tempLabel').textContent = label;
});

document.getElementById('aiSettingsForm').addEventListener('input', function(e) {
    if (e.target.name === 'system_prompt') {
        document.getElementById('charCount').textContent = e.target.value.length;
    }
});

document.getElementById('aiSettingsForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    formData.append('is_enabled', document.querySelector('input[name="is_enabled"]')?.checked || false);

    try {
        const response = await fetch('{{ route("dashboard.ai-settings.update") }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(Object.fromEntries(formData))
        });

        const data = await response.json();

        if (data.status === 'success') {
            alert('✓ Settings saved successfully');
        } else {
            alert('Error: ' + (data.message || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error saving settings');
    }
});

document.getElementById('enableToggle').addEventListener('click', async function(e) {
    e.preventDefault();

    try {
        const response = await fetch('{{ route("dashboard.ai-settings.toggle") }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        const data = await response.json();

        if (data.status === 'success') {
            location.reload();
        }
    } catch (error) {
        console.error('Error:', error);
    }
});
</script>
@endsection
