@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-6xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('dashboard.broadcast.index') }}" class="text-slate-500 hover:text-slate-800 text-xs font-bold mb-4 inline-flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to Campaigns
            </a>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mt-2">
                <div>
                    <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight mb-2">{{ $broadcast->campaign_name }}</h1>
                    <p class="text-slate-500 text-sm">Created {{ $broadcast->created_at->format('d M Y H:i') }}</p>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    @if($broadcast->status === 'draft')
                        <a href="{{ route('dashboard.broadcast.edit', $broadcast->id) }}" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold text-xs transition duration-200 inline-flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Edit Campaign
                        </a>
                    @endif
                    @if($broadcast->status === 'scheduled' || $broadcast->status === 'queued')
                        <form action="{{ route('dashboard.broadcast.cancel', $broadcast->id) }}" method="POST" class="inline" onsubmit="return confirm('Cancel broadcast?')">
                            @csrf
                            <button type="submit" class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-xs transition duration-200 inline-flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Cancel
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('dashboard.broadcast.export', $broadcast->id) }}" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 inline-flex items-center gap-2 shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Export CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Status Badge -->
        <div class="mb-6">
            <span class="px-4 py-2 rounded-full text-xs font-bold border 
                @if($broadcast->status === 'sent') bg-emerald-50 text-emerald-700 border-emerald-100
                @elseif($broadcast->status === 'queued' || $broadcast->status === 'scheduled') bg-blue-50 text-blue-700 border-blue-100
                @elseif($broadcast->status === 'draft') bg-amber-50 text-amber-700 border-amber-100
                @else bg-rose-50 text-rose-700 border-rose-100
                @endif">
                Status: {{ ucfirst($broadcast->status) }}
            </span>
        </div>

        <!-- Analytics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Total Recipients</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total'] }}</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Delivered</p>
                <p class="text-3xl font-extrabold text-emerald-600">{{ $stats['delivered'] }}</p>
                <p class="text-xs text-slate-400 mt-1.5 font-medium">{{ $stats['delivery_rate'] }}% delivery rate</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Failed</p>
                <p class="text-3xl font-extrabold text-rose-600">{{ $stats['failed'] }}</p>
                <p class="text-xs text-slate-400 mt-1.5 font-medium">{{ $stats['failure_rate'] }}% failure rate</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Success Rate</p>
                <p class="text-3xl font-extrabold text-blue-600">{{ $stats['success_rate'] }}%</p>
            </div>
        </div>

        <!-- Campaign Details -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Main Details -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-800 mb-4">Campaign Information</h2>

                    <div class="space-y-1">
                        <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                            <span class="text-slate-400 font-medium">Message Type</span>
                            <span class="text-slate-800 font-bold">{{ ucfirst(str_replace('_', ' ', $broadcast->message_type)) }}</span>
                        </div>

                        <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                            <span class="text-slate-400 font-medium">Device</span>
                            <span class="text-slate-800 font-bold">{{ $broadcast->device?->phone_number ?? 'N/A' }}</span>
                        </div>

                        <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                            <span class="text-slate-400 font-medium">Recipients Selection</span>
                            <span class="text-slate-800 font-bold">{{ ucfirst(str_replace('_', ' ', $broadcast->recipient_selection_type)) }}</span>
                        </div>

                        <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                            <span class="text-slate-400 font-medium">Message Delay</span>
                            <span class="text-slate-800 font-bold">{{ $broadcast->message_delay }} seconds</span>
                        </div>

                        @if($broadcast->scheduled_at)
                            <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                                <span class="text-slate-400 font-medium">Scheduled For</span>
                                <span class="text-slate-800 font-bold">{{ $broadcast->scheduled_at->format('d M Y H:i') }}</span>
                            </div>
                        @endif

                        @if($broadcast->sent_at)
                            <div class="flex justify-between py-3.5 text-sm">
                                <span class="text-slate-400 font-medium">Sent At</span>
                                <span class="text-slate-800 font-bold">{{ $broadcast->sent_at->format('d M Y H:i') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Message Content -->
                <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-800 mb-4">Message Content</h2>
                    <div class="bg-slate-50 border border-slate-150 p-4 rounded-xl text-slate-700 text-sm whitespace-pre-wrap break-words leading-relaxed">
                        {{ $broadcast->message_content }}
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Progress -->
                <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-md font-bold text-slate-800 mb-4">Delivery Status</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-400 uppercase tracking-wider">Pending</span>
                                <span class="text-slate-800 font-bold">{{ $stats['pending'] }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5">
                                <div class="bg-yellow-500 h-1.5 rounded-full" style="width: {{ $stats['total'] > 0 ? ($stats['pending'] / $stats['total'] * 100) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-400 uppercase tracking-wider">Queued</span>
                                <span class="text-slate-800 font-bold">{{ $stats['queued'] }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5">
                                <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $stats['total'] > 0 ? ($stats['queued'] / $stats['total'] * 100) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-400 uppercase tracking-wider">Delivered</span>
                                <span class="text-slate-800 font-bold">{{ $stats['delivered'] }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5">
                                <div class="bg-emerald-550 bg-emerald-600 h-1.5 rounded-full" style="width: {{ $stats['total'] > 0 ? ($stats['delivered'] / $stats['total'] * 100) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-400 uppercase tracking-wider">Failed</span>
                                <span class="text-slate-800 font-bold">{{ $stats['failed'] }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5">
                                <div class="bg-rose-500 h-1.5 rounded-full" style="width: {{ $stats['total'] > 0 ? ($stats['failed'] / $stats['total'] * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-md font-bold text-slate-800 mb-4">Operations</h3>
                    
                    <div class="space-y-3">
                        @if($stats['failed'] > 0)
                            <form action="{{ route('dashboard.broadcast.resend-failed', $broadcast->id) }}" method="POST" class="w-full">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl transition duration-200 text-xs font-bold shadow-sm">
                                    Resend Failed Messages
                                </button>
                            </form>
                        @endif
                        
                        <a href="{{ route('dashboard.broadcast.duplicate', $broadcast->id) }}" class="block w-full px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl transition duration-200 text-center text-xs font-bold shadow-sm">
                            Duplicate Campaign
                        </a>
                        
                        <form action="{{ route('dashboard.broadcast.destroy', $broadcast->id) }}" method="POST" class="w-full" onsubmit="return confirm('Delete broadcast?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full px-4 py-2.5 border border-rose-200 hover:bg-rose-50 text-rose-600 rounded-xl transition duration-200 text-xs font-bold">
                                Delete Campaign
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recipients Table -->
        <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-800">Recipients List</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Phone Number</th>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Contact Name</th>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Sent At</th>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Delivered At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recipients as $recipient)
                            <tr class="hover:bg-slate-50/30 transition-colors">
                                <td class="px-6 py-4 font-bold text-slate-800">{{ $recipient->phone_number }}</td>
                                <td class="px-6 py-4 text-slate-600 font-medium">{{ $recipient->contact?->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold border
                                        @if($recipient->status === 'delivered') bg-emerald-50 text-emerald-700 border-emerald-100
                                        @elseif($recipient->status === 'sending') bg-blue-50 text-blue-700 border-blue-100
                                        @elseif($recipient->status === 'pending' || $recipient->status === 'queued') bg-yellow-50 text-yellow-700 border-yellow-100
                                        @else bg-rose-50 text-rose-700 border-rose-100
                                        @endif">
                                        {{ ucfirst($recipient->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-slate-500 text-xs">{{ $recipient->sent_at?->format('d M H:i') ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-500 text-xs">{{ $recipient->delivered_at?->format('d M H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                    No recipients in this broadcast
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($recipients->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $recipients->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
