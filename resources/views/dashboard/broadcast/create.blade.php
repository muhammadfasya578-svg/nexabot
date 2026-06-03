@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('dashboard.broadcast.index') }}" class="text-slate-500 hover:text-slate-800 text-xs font-bold mb-4 inline-flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to Campaigns
            </a>
            <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight mt-2 mb-2">Create New Broadcast</h1>
            <p class="text-slate-500 text-sm">Set up and launch a new WhatsApp broadcast campaign</p>
        </div>

        <!-- Errors -->
        @if ($errors->any())
            <div class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-xl">
                <h3 class="text-rose-700 font-bold mb-2 text-sm">Validation Errors</h3>
                <ul class="list-disc list-inside text-rose-600 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form -->
        <form action="{{ route('dashboard.broadcast.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Campaign Details -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5 text-emerald-600"></i>
                    Campaign Details
                </h2>

                <div class="space-y-5">
                    <!-- Campaign Name -->
                    <div>
                        <label for="campaign_name" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Campaign Name *
                        </label>
                        <input type="text" id="campaign_name" name="campaign_name" required 
                            placeholder="e.g., Monthly Newsletter, Promo Campaign"
                            value="{{ old('campaign_name') }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                    </div>

                    <!-- Device Selection -->
                    <div>
                        <label for="device_id" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            WhatsApp Device *
                        </label>
                        <select id="device_id" name="device_id" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            <option value="">Select a device...</option>
                            @foreach($devices as $device)
                                <option value="{{ $device->id }}" {{ old('device_id') == $device->id ? 'selected' : '' }}>
                                    {{ $device->phone_number }} - {{ $device->status }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Message Content -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i data-lucide="message-square" class="w-5 h-5 text-emerald-600"></i>
                    Message Content
                </h2>

                <div class="space-y-5">
                    <!-- Message Type -->
                    <div>
                        <label for="message_type" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Message Type *
                        </label>
                        <select id="message_type" name="message_type" required onchange="updateMessageTypeUI()"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            <option value="text" {{ old('message_type') == 'text' ? 'selected' : '' }}>Text Message</option>
                            <option value="image" {{ old('message_type') == 'image' ? 'selected' : '' }}>Image Message</option>
                            <option value="document" {{ old('message_type') == 'document' ? 'selected' : '' }}>Document Message</option>
                            <option value="image_caption" {{ old('message_type') == 'image_caption' ? 'selected' : '' }}>Image + Caption</option>
                            <option value="document_caption" {{ old('message_type') == 'document_caption' ? 'selected' : '' }}>Document + Caption</option>
                        </select>
                    </div>

                    <!-- Message Content -->
                    <div>
                        <label for="message_content" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Message Content *
                        </label>
                        <textarea id="message_content" name="message_content" required rows="6"
                            placeholder="Type your message here. You can use variables like @{{name}}, @{{phone}}, @{{tag}} for personalization."
                            class="w-full px-4 py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">{{ old('message_content') }}</textarea>
                        <div class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-500">
                            💡 <span class="font-bold text-slate-700">Tip:</span> Use <code class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@{{name}}</code>, <code class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@{{phone}}</code>, or <code class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@{{tag}}</code> to personalize messages dynamically.
                        </div>
                    </div>

                    <!-- Message Delay -->
                    <div>
                        <label for="message_delay" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Message Delay (seconds)
                        </label>
                        <input type="number" id="message_delay" name="message_delay" min="1" max="60" value="{{ old('message_delay', 3) }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                        <p class="text-xs text-slate-400 mt-2">
                          Delay between sending messages to avoid WhatsApp spam detection.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Recipients Selection -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i data-lucide="users" class="w-5 h-5 text-emerald-600"></i>
                    Recipients
                </h2>

                <div class="space-y-5">
                    <!-- Selection Type -->
                    <div>
                        <label for="recipient_selection_type" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Select Recipients By *
                        </label>
                        <select id="recipient_selection_type" name="recipient_selection_type" required onchange="updateRecipientTypeUI()"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            <option value="individual" {{ old('recipient_selection_type') == 'individual' ? 'selected' : '' }}>Individual Contacts</option>
                            <option value="tags" {{ old('recipient_selection_type') == 'tags' ? 'selected' : '' }}>Contact Tags</option>
                            <option value="all" {{ old('recipient_selection_type') == 'all' ? 'selected' : '' }}>All Contacts</option>
                            <option value="filtered" {{ old('recipient_selection_type') == 'filtered' ? 'selected' : '' }}>Filtered by Type</option>
                            <option value="imported" {{ old('recipient_selection_type') == 'imported' ? 'selected' : '' }}>Imported List</option>
                        </select>
                    </div>

                    <!-- Individual Contacts -->
                    <div id="individual-contacts" class="hidden">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Select Contacts</label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-64 overflow-y-auto bg-slate-50 border border-slate-200 p-4 rounded-xl">
                            @foreach($contacts as $contact)
                                <label class="flex items-center text-slate-700 cursor-pointer text-sm font-medium hover:text-slate-900">
                                    <input type="checkbox" name="contact_ids[]" value="{{ $contact->id }}"
                                        class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                                    <span class="ml-2.5">{{ $contact->name }} <span class="text-slate-400 font-normal">({{ $contact->phone_number }})</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Tags Selection -->
                    <div id="tags-selection" class="hidden">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Select Tags</label>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach($tags as $tag)
                                <label class="inline-flex items-center px-4 py-2 bg-slate-50 border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/20 rounded-full cursor-pointer transition">
                                    <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}"
                                        class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                                    <span class="ml-2 text-sm text-slate-700 font-medium">{{ $tag->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Contact Types Filter -->
                    <div id="contact-types-filter" class="hidden">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Recipients</label>
                        <p class="text-slate-500 text-sm">Selecting all contacts for filtered broadcasts</p>
                    </div>
                </div>
            </div>

            <!-- Schedule -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i data-lucide="clock" class="w-5 h-5 text-emerald-600"></i>
                    Schedule Configuration
                </h2>

                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row gap-4">
                        <label class="flex items-center text-slate-700 cursor-pointer text-sm font-semibold">
                            <input type="radio" name="schedule_type" value="now" checked onchange="updateScheduleUI()"
                                class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                            <span class="ml-2">Send Now</span>
                        </label>
                        <label class="flex items-center text-slate-700 cursor-pointer text-sm font-semibold">
                            <input type="radio" name="schedule_type" value="later" onchange="updateScheduleUI()"
                                class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                            <span class="ml-2">Schedule for Later</span>
                        </label>
                    </div>

                    <div id="schedule-later" class="hidden space-y-4 pt-3 border-t border-slate-100">
                        <div>
                            <label for="scheduled_at" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Schedule Date & Time
                            </label>
                            <input type="datetime-local" id="scheduled_at" name="scheduled_at"
                                value="{{ old('scheduled_at') }}"
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                        </div>

                        <div>
                            <label for="timezone" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Timezone
                            </label>
                            <select id="timezone" name="timezone"
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                <option value="UTC" {{ old('timezone') == 'UTC' ? 'selected' : '' }}>UTC</option>
                                <option value="Asia/Jakarta" {{ old('timezone') == 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                                <option value="Asia/Bangkok" {{ old('timezone') == 'Asia/Bangkok' ? 'selected' : '' }}>Asia/Bangkok</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 pt-2">
                <button type="submit" name="send_now" value="1"
                    class="flex-1 px-6 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    Create & Send Now
                </button>
                <button type="submit"
                    class="flex-1 px-6 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition duration-200 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    Save as Draft
                </button>
                <a href="{{ route('dashboard.broadcast.index') }}"
                    class="px-6 py-3.5 border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-bold text-xs transition duration-200 text-center">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function updateMessageTypeUI() {
    // Expand to show/hide dynamic fields if necessary
}

function updateRecipientTypeUI() {
    const type = document.getElementById('recipient_selection_type').value;
    
    document.getElementById('individual-contacts').classList.add('hidden');
    document.getElementById('tags-selection').classList.add('hidden');
    document.getElementById('contact-types-filter').classList.add('hidden');
    
    if (type === 'individual') {
        document.getElementById('individual-contacts').classList.remove('hidden');
    } else if (type === 'tags') {
        document.getElementById('tags-selection').classList.remove('hidden');
    } else if (type === 'filtered') {
        document.getElementById('contact-types-filter').classList.remove('hidden');
    }
}

function updateScheduleUI() {
    const type = document.querySelector('input[name="schedule_type"]:checked').value;
    document.getElementById('schedule-later').classList.toggle('hidden', type === 'now');
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    updateRecipientTypeUI();
    updateScheduleUI();
    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
