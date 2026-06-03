@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-4xl font-bold text-slate-900 mb-1">Test AI</h1>
                <p class="text-slate-600">Try your AI settings with sample messages</p>
            </div>
            <a 
                href="{{ route('dashboard.ai-settings') }}"
                class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-900 rounded-lg font-medium transition"
            >
                ← Back
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Test Panel -->
        <div class="lg:col-span-2">
            <!-- Settings Summary -->
            <div class="bg-white border border-slate-200 rounded-xl p-6 mb-6 shadow-sm">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Current Configuration</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-3 bg-slate-50 rounded-lg">
                        <p class="text-slate-600 text-sm">Bot Name</p>
                        <p class="text-slate-900 font-semibold mt-1">{{ $aiSetting->bot_name }}</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-lg">
                        <p class="text-slate-600 text-sm">Language</p>
                        <p class="text-slate-900 font-semibold mt-1 capitalize">{{ str_replace('_', ' ', $aiSetting->language) }}</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-lg">
                        <p class="text-slate-600 text-sm">Creativity</p>
                        <p class="text-slate-900 font-semibold mt-1">{{ number_format($aiSetting->temperature, 1) }} ({{ $aiSetting->getTemperatureLabel() }})</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-lg">
                        <p class="text-slate-600 text-sm">Response Length</p>
                        <p class="text-slate-900 font-semibold mt-1 capitalize">{{ $aiSetting->response_length }}</p>
                    </div>
                </div>
            </div>

            <!-- Test Input Form -->
            <div class="bg-white border border-slate-200 rounded-xl p-6 mb-6 shadow-sm">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Send a Test Message</h3>

                <form id="testForm" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-sm font-semibold text-slate-900 mb-2">Message</label>
                        <textarea 
                            id="testMessage"
                            name="message"
                            rows="4"
                            maxlength="2000"
                            placeholder="Type your test message here..."
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg text-slate-900 placeholder-slate-400 focus:outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100"
                        ></textarea>
                        <p class="text-xs text-slate-500 mt-1">
                            <span id="msgCharCount">0</span>/2000 characters
                        </p>
                    </div>

                    <button 
                        type="submit"
                        id="testBtn"
                        class="w-full px-4 py-3 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg transition flex items-center justify-center gap-2"
                    >
                        <span id="testBtnText">Send Test Message</span>
                        <span class="text-lg" id="testBtnIcon">→</span>
                    </button>
                </form>
            </div>

            <!-- AI Response -->
            <div id="responseContainer" class="hidden bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
                <h3 class="text-lg font-bold text-slate-900 mb-4">AI Response</h3>

                <div id="responseContent" class="bg-green-50 border border-green-100 rounded-lg p-4 mb-4">
                    <p id="responseText" class="text-slate-900 leading-relaxed"></p>
                </div>

                <div class="grid grid-cols-3 gap-4 text-center">
                    <div class="p-3 bg-slate-50 rounded-lg">
                        <p class="text-slate-600 text-sm">Tokens Used</p>
                        <p id="responseTokens" class="text-xl font-bold text-slate-900 mt-1">0</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-lg">
                        <p class="text-slate-600 text-sm">Response Time</p>
                        <p id="responseTime" class="text-xl font-bold text-slate-900 mt-1">0ms</p>
                    </div>
                    <div class="p-3 bg-green-50 rounded-lg border border-green-100">
                        <p class="text-slate-600 text-sm">Status</p>
                        <p id="responseStatus" class="text-xl font-bold text-green-600 mt-1">✓ Success</p>
                    </div>
                </div>
            </div>

            <!-- Error Message -->
            <div id="errorContainer" class="hidden bg-red-50 border border-red-100 rounded-xl p-6 shadow-sm">
                <h3 class="text-lg font-bold text-red-700 mb-2">Error</h3>
                <p id="errorText" class="text-red-600"></p>
            </div>
        </div>

        <!-- Right Sidebar -->
        <div class="lg:col-span-1">
            <!-- Test Examples -->
            <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm mb-6">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Example Messages</h3>
                <div class="space-y-2">
                    <button 
                        type="button"
                        class="example-btn w-full text-left p-3 bg-slate-50 hover:bg-slate-100 rounded-lg text-slate-700 hover:text-slate-900 transition text-sm font-medium border border-slate-200 hover:border-slate-300"
                        data-message="What are your business hours?"
                    >
                        What are your business hours?
                    </button>
                    <button 
                        type="button"
                        class="example-btn w-full text-left p-3 bg-slate-50 hover:bg-slate-100 rounded-lg text-slate-700 hover:text-slate-900 transition text-sm font-medium border border-slate-200 hover:border-slate-300"
                        data-message="I need help with my order"
                    >
                        I need help with my order
                    </button>
                    <button 
                        type="button"
                        class="example-btn w-full text-left p-3 bg-slate-50 hover:bg-slate-100 rounded-lg text-slate-700 hover:text-slate-900 transition text-sm font-medium border border-slate-200 hover:border-slate-300"
                        data-message="How can I contact support?"
                    >
                        How can I contact support?
                    </button>
                    <button 
                        type="button"
                        class="example-btn w-full text-left p-3 bg-slate-50 hover:bg-slate-100 rounded-lg text-slate-700 hover:text-slate-900 transition text-sm font-medium border border-slate-200 hover:border-slate-300"
                        data-message="Tell me about your products"
                    >
                        Tell me about your products
                    </button>
                </div>
            </div>

            <!-- Test History -->
            <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-slate-900">Test History</h3>
                    <button id="clearHistoryBtn" type="button" class="text-sm text-red-600 hover:text-red-700 font-medium">Clear</button>
                </div>
                <div id="testHistory" class="space-y-2 max-h-96 overflow-y-auto">
                    <p class="text-slate-500 text-sm">No test history yet</p>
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
    const btnIcon = document.getElementById('testBtnIcon');
    btn.disabled = true;
    document.getElementById('testBtnText').textContent = 'Testing...';
    btnIcon.textContent = '⏳';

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

            // Refresh history
            loadHistory();
        } else {
            document.getElementById('errorText').textContent = data.message || 'Unknown error occurred';
            document.getElementById('errorContainer').classList.remove('hidden');
            document.getElementById('responseContainer').classList.add('hidden');
            loadHistory();
        }
    } catch (error) {
        console.error('Error:', error);
        document.getElementById('errorText').textContent = 'Error: ' + error.message;
        document.getElementById('errorContainer').classList.remove('hidden');
        document.getElementById('responseContainer').classList.add('hidden');
        loadHistory();
    } finally {
        btn.disabled = false;
        document.getElementById('testBtnText').textContent = 'Send Test Message';
        btnIcon.textContent = '→';
    }
});

// Load history dynamically
async function loadHistory() {
    try {
        const response = await fetch('{{ route("dashboard.ai-test.history") }}');
        const data = await response.json();
        const container = document.getElementById('testHistory');
        
        if (data.length > 0) {
            container.innerHTML = '';
            data.forEach(log => {
                const item = document.createElement('div');
                item.className = 'p-3 bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-200 text-sm cursor-pointer transition';
                
                const badgeColor = log.status === 'success' ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 'bg-red-50 text-red-600 border-red-100';
                
                item.innerHTML = `
                    <div class="flex justify-between items-start gap-2">
                        <p class="text-slate-900 font-medium truncate flex-1">${log.input_text}</p>
                        <span class="text-[9px] ${badgeColor} border px-1.5 py-0.5 rounded font-extrabold uppercase shrink-0">${log.status}</span>
                    </div>
                    <p class="text-slate-500 text-xs mt-1">${log.created_at}</p>
                `;
                
                item.addEventListener('click', function() {
                    document.getElementById('testMessage').value = log.input_text;
                    document.getElementById('msgCharCount').textContent = log.input_text.length;
                    
                    if (log.status === 'success') {
                        document.getElementById('responseText').textContent = log.response_text || '';
                        document.getElementById('responseTokens').textContent = log.tokens || '0';
                        document.getElementById('responseTime').textContent = log.response_time || '0ms';
                        document.getElementById('responseContainer').classList.remove('hidden');
                        document.getElementById('errorContainer').classList.add('hidden');
                    } else {
                        document.getElementById('errorText').textContent = log.response_text || 'Execution failed';
                        document.getElementById('errorContainer').classList.remove('hidden');
                        document.getElementById('responseContainer').classList.add('hidden');
                    }
                });
                container.appendChild(item);
            });
        } else {
            container.innerHTML = '<p class="text-slate-500 text-sm">No test history yet</p>';
        }
    } catch (error) {
        console.error('Error loading history:', error);
    }
}

// Clear history
document.getElementById('clearHistoryBtn').addEventListener('click', async function() {
    if (confirm('Are you sure you want to clear the test history?')) {
        try {
            await fetch('{{ route("dashboard.ai-test.clear-history") }}', {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            
            document.getElementById('testHistory').innerHTML = '<p class="text-slate-500 text-sm">No test history yet</p>';
        } catch (error) {
            console.error('Error:', error);
        }
    }
});

// Load initial history
document.addEventListener('DOMContentLoaded', loadHistory);
@endsection
