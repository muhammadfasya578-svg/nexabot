@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}" class="text-slate-500 hover:text-slate-800 text-xs font-bold mb-4 inline-flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to Details
            </a>
            <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight mt-2 mb-2">Edit Broadcast</h1>
            <p class="text-slate-500 text-sm">Update your broadcast campaign</p>
        </div>

        <!-- Warning -->
        @if($broadcast->status !== 'draft')
            <div class="mb-6 p-4 bg-amber-50 border border-amber-100 rounded-xl">
                <p class="text-amber-800 text-sm">
                    <strong>Note:</strong> Only draft broadcasts can be edited. To modify a sent broadcast, duplicate it first.
                </p>
            </div>
        @endif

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
        <form action="{{ route('dashboard.broadcast.update', $broadcast->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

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
                            value="{{ old('campaign_name', $broadcast->campaign_name) }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                    </div>

                    <!-- Device Selection -->
                    <div>
                        <label for="device_id" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            WhatsApp Device *
                        </label>
                        <select id="device_id" name="device_id" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            @foreach(auth()->user()->devices()->where('status', 'connected')->get() as $device)
                                <option value="{{ $device->id }}" {{ old('device_id', $broadcast->device_id) == $device->id ? 'selected' : '' }}>
                                    {{ $device->phone_number }}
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
                        <select id="message_type" name="message_type" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            <option value="text" {{ old('message_type', $broadcast->message_type) == 'text' ? 'selected' : '' }}>Text Message</option>
                            <option value="image" {{ old('message_type', $broadcast->message_type) == 'image' ? 'selected' : '' }}>Image Message</option>
                            <option value="document" {{ old('message_type', $broadcast->message_type) == 'document' ? 'selected' : '' }}>Document Message</option>
                            <option value="image_caption" {{ old('message_type', $broadcast->message_type) == 'image_caption' ? 'selected' : '' }}>Image + Caption</option>
                            <option value="document_caption" {{ old('message_type', $broadcast->message_type) == 'document_caption' ? 'selected' : '' }}>Document + Caption</option>
                        </select>
                    </div>

                    <!-- Message Content -->
                    <div>
                        <label for="message_content" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Message Content *
                        </label>
                        <textarea id="message_content" name="message_content" required rows="6"
                            placeholder="Type your message here"
                            class="w-full px-4 py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">{{ old('message_content', $broadcast->message_content) }}</textarea>
                    </div>

                    <!-- Message Delay -->
                    <div>
                        <label for="message_delay" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Message Delay (seconds)
                        </label>
                        <input type="number" id="message_delay" name="message_delay" min="1" max="60" 
                            value="{{ old('message_delay', $broadcast->message_delay) }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 pt-2">
                <button type="submit"
                    class="flex-1 px-6 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Save Changes
                </button>
                <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}"
                    class="px-6 py-3.5 border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-bold text-xs transition duration-200 text-center">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
