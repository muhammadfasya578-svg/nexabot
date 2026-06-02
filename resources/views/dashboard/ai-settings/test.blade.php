@extends('layouts.layout')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 p-4 sm:p-6">
    <!-- Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-white mb-2">🧪 Test AI</h1>
                <p class="text-slate-400">Test your AI responses before enabling auto-reply</p>
            </div>
            <a 
                href="{{ route('dashboard.ai-settings') }}"
                class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-lg font-medium transition-all"
            >
                ← Back to Settings
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Test Panel -->
        <div class="lg:col-span-2">
            <!-- Settings Summary -->
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-6 mb-6">
                <h3 class="text-lg font-semibold text-white mb-4">⚙️ Current Settings</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-slate-400 text-sm">Bot Name</p>
                        <p class="text-white font-semibold mt-1">{{ $aiSetting->bot_name }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-sm">Language</p>
                        <p class="text-white font-semibold mt-1 capitalize">{{ $aiSetting->language }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-sm">Temperature</p>
                        <p class="text-white font-semibold mt-1">{{ number_format($aiSetting->temperature, 1) }} ({{ $aiSetting->getTemperatureLabel() }})</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-sm">Response Length</p>
                        <p class="text-white font-semibold mt-1 capitalize">{{ $aiSetting->response_length }}</p>
                    </div>
                </div>
            </div>

            <!-- Test Input Form -->
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-6 mb-6">
                <h3 class="text-lg font-semibold text-white mb-4">📨 Send Test Message</h3>

                <form id="testForm" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-white mb-2">Message</label>
                        <textarea 
                            id="testMessage"
                            name="message"
                            rows="4"
                            maxlength="2000"
                            placeholder="Enter a test message to see how the AI responds..."
                            class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                        ></textarea>
                        <p class="text-xs text-slate-400 mt-1">
                            <span id="msgCharCount">0</span>/2000 characters
                        </p>
                    </div>

                    <button 
                        type="submit"
                        id="testBtn"
                        class="w-full px-4 py-3 bg-purple-600 hover:bg-purple-700 text-white font-semibold rounded-lg transition-all flex items-center justify-center gap-2"
                    >
                        <span>🚀</span>
                        <span id="testBtnText">Send Test Message</span>
                    </button>
                </form>
            </div>

            <!-- AI Response -->
            <div id="responseContainer" class="hidden">
                <div class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-6 mb-6">
                    <h3 class="text-lg font-semibold text-white mb-4">💬 AI Response</h3>

                    <div id="responseContent" class="bg-slate-700/50 rounded-lg p-4 mb-4">
                        <p id="responseText" class="text-white leading-relaxed"></p>
                    </div>

                    <div class="grid grid-cols-3 gap-4 text-sm">
                        <div>
                            <p class="text-slate-400">Tokens Used</p>
                            <p id="responseTokens" class="text-xl font-bold text-white mt-1">0</p>
                        </div>
                        <div>
                            <p class="text-slate-400">Response Time</p>
                            <p id="responseTime" class="text-xl font-bold text-white mt-1">0ms</p>
                        </div>
                        <div>
                            <p class="text-slate-400">Status</p>
                            <p id="responseStatus" class="text-xl font-bold text-green-400 mt-1">✓ Success</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Error Message -->
            <div id="errorContainer" class="hidden bg-red-500/10 border border-red-500/30 rounded-xl p-6 mb-6">
                <h3 class="text-lg font-semibold text-red-400 mb-2">❌ Error</h3>
                <p id="errorText" class="text-red-300"></p>
            </div>
        </div>

        <!-- Right Sidebar -->
        <div class="lg:col-span-1">
            <!-- Test Examples -->
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-6 mb-6">
                <h3 class="text-lg font-semibold text-white mb-4">📝 Example Messages</h3>
                <div class="space-y-3">
                    <button 
                        type="button"
                        class="example-btn w-full text-left p-3 bg-slate-700/50 hover:bg-slate-700 rounded-lg text-slate-300 hover:text-white transition-all text-sm"
                        data-message="What are your business hours?"
                    >
                        "What are your business hours?"
                    </button>
                    <button 
                        type="button"
                        class="example-btn w-full text-left p-3 bg-slate-700/50 hover:bg-slate-700 rounded-lg text-slate-300 hover:text-white transition-all text-sm"
                        data-message="I need help with my order"
                    >
                        "I need help with my order"
                    </button>
                    <button 
                        type="button"
                        class="example-btn w-full text-left p-3 bg-slate-700/50 hover:bg-slate-700 rounded-lg text-slate-300 hover:text-white transition-all text-sm"
                        data-message="How can I contact support?"
                    >
                        "How can I contact support?"
                    </button>
                    <button 
                        type="button"
                        class="example-btn w-full text-left p-3 bg-slate-700/50 hover:bg-slate-700 rounded-lg text-slate-300 hover:text-white transition-all text-sm"
                        data-message="Tell me about your products"
                    >
                        "Tell me about your products"
                    </button>
                </div>
            </div>

            <!-- Test History -->
            <div class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-white">📋 Recent Tests</h3>
                    <button 
                        type="button"
                        id="clearHistoryBtn"
                        class="text-xs text-red-400 hover:text-red-300 transition-all"
                    >
                        Clear
                    </button>
                </div>

                <div id="historyContainer" class="space-y-3 max-h-96 overflow-y-auto">
                    <p class="text-slate-400 text-sm">No test history yet</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Character counter
document.getElementById('testMessage').addEventListener('input', function(e) {
    document.getElementById('msgCharCount').textContent = e.target.value.length;
});

// Example buttons
document.querySelectorAll('.example-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('testMessage').value = this.dataset.message;
        document.getElementById('msgCharCount').textContent = this.dataset.message.length;
        document.getElementById('testMessage').focus();
    });
});

// Test form submission
document.getElementById('testForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const message = document.getElementById('testMessage').value;
    if (!message.trim()) {
        alert('Please enter a message');
        return;
    }

    const btn = document.getElementById('testBtn');
    btn.disabled = true;
    document.getElementById('testBtnText').textContent = 'Testing...';

    try {
        const response = await fetch('{{ route("dashboard.ai-test.test") }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ message })
        });

        const data = await response.json();

        if (data.status === 'success') {
            document.getElementById('responseText').textContent = data.response;
            document.getElementById('responseTokens').textContent = data.tokens_used;
            document.getElementById('responseTime').textContent = data.response_time + 'ms';
            document.getElementById('responseContainer').classList.remove('hidden');
            document.getElementById('errorContainer').classList.add('hidden');

            // Add to history
            addToHistory(message, data.response);
        } else {
            document.getElementById('errorText').textContent = data.message || 'Unknown error occurred';
            document.getElementById('errorContainer').classList.remove('hidden');
            document.getElementById('responseContainer').classList.add('hidden');
        }
    } catch (error) {
        console.error('Error:', error);
        document.getElementById('errorText').textContent = 'Error: ' + error.message;
        document.getElementById('errorContainer').classList.remove('hidden');
        document.getElementById('responseContainer').classList.add('hidden');
    } finally {
        btn.disabled = false;
        document.getElementById('testBtnText').textContent = 'Send Test Message';
    }
});

// Add to history
function addToHistory(message, response) {
    const container = document.getElementById('historyContainer');
    
    if (container.querySelector('p')) {
        container.innerHTML = '';
    }

    const item = document.createElement('div');
    item.className = 'p-3 bg-slate-700/50 rounded-lg text-sm';
    item.innerHTML = `
        <p class="text-slate-300 font-medium truncate">${message}</p>
        <p class="text-slate-400 text-xs mt-1">${new Date().toLocaleTimeString()}</p>
    `;
    
    container.insertBefore(item, container.firstChild);
    
    if (container.children.length > 10) {
        container.removeChild(container.lastChild);
    }
}

// Clear history
document.getElementById('clearHistoryBtn').addEventListener('click', async function() {
    if (confirm('Clear test history?')) {
        try {
            await fetch('{{ route("dashboard.ai-test.clear-history") }}', {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            document.getElementById('historyContainer').innerHTML = '<p class="text-slate-400 text-sm">No test history yet</p>';
        } catch (error) {
            console.error('Error:', error);
        }
    }
});

// Load initial history
loadHistory();

function loadHistory() {
    fetch('{{ route("dashboard.ai-test.history") }}')
        .then(r => r.json())
        .then(logs => {
            const container = document.getElementById('historyContainer');
            if (logs.length === 0) {
                container.innerHTML = '<p class="text-slate-400 text-sm">No test history yet</p>';
                return;
            }

            container.innerHTML = logs.map(log => `
                <div class="p-3 bg-slate-700/50 rounded-lg text-sm">
                    <p class="text-slate-300 font-medium truncate">${log.input_text}</p>
                    <p class="text-slate-400 text-xs mt-1">${log.created_at}</p>
                </div>
            `).join('');
        });
}
</script>
@endsection
