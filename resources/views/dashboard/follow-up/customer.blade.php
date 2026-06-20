@extends('dashboard.layout')

@section('title', 'Detail Pelanggan Follow Up')
@section('page_title', 'Detail Pelanggan Follow Up')

@section('content')
<div class="space-y-8 animate-fadeIn">

    {{-- Back Link & Header --}}
    <div class="flex flex-col gap-4">
        <a href="{{ route('dashboard.follow-up.show', $customer->campaign_id) }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-slate-800 transition">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            Kembali ke Detail Campaign
        </a>
        
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6">
            <div class="space-y-1">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $customer->contact->name ?? 'Pelanggan' }}</h1>
                <p class="text-sm text-slate-500 font-medium">{{ $customer->contact->display_phone }}</p>
            </div>
            <div>
                @php
                    $badgeClass = match($customer->status) {
                        'scheduled' => 'bg-blue-50 border-blue-200 text-blue-700',
                        'waiting' => 'bg-amber-50 border-amber-200 text-amber-700',
                        'replied' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
                        'converted' => 'bg-teal-50 border-teal-200 text-teal-700',
                        'completed' => 'bg-slate-50 border-slate-200 text-slate-600',
                        'stopped' => 'bg-rose-50 border-rose-200 text-rose-700',
                        default => 'bg-slate-50 border-slate-200 text-slate-600'
                    };
                    $statusText = match($customer->status) {
                        'scheduled' => 'Scheduled',
                        'waiting' => 'Waiting',
                        'replied' => 'Replied',
                        'converted' => 'Converted',
                        'completed' => 'Completed',
                        'stopped' => 'Stopped',
                        default => ucfirst($customer->status)
                    };
                @endphp
                <span class="inline-flex px-3 py-1 border {{ $badgeClass }} text-xs font-bold rounded-full uppercase tracking-wider shadow-sm">
                    {{ $statusText }}
                </span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {{-- Left sidebar status / history timeline --}}
        <div class="space-y-8 lg:col-span-1">
            <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm space-y-5">
                <h3 class="font-extrabold text-slate-900 text-sm border-b border-slate-50 pb-3 flex items-center gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-emerald-600"></i>
                    Detail Pelacakan
                </h3>
                
                <div class="space-y-4">
                    <div class="flex justify-between items-center text-xs font-semibold">
                        <span class="text-slate-400">Campaign</span>
                        <a href="{{ route('dashboard.follow-up.show', $customer->campaign->id) }}" class="text-emerald-600 hover:text-emerald-700 hover:underline">
                            {{ $customer->campaign->name }}
                        </a>
                    </div>
                    <div class="flex justify-between items-center text-xs font-semibold">
                        <span class="text-slate-400">Tahap Saat Ini</span>
                        <span class="text-slate-800">{{ $customer->follow_up_count }} / {{ $customer->campaign->max_follow_up }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs font-semibold">
                        <span class="text-slate-400">Follow-up Terakhir</span>
                        <span class="text-slate-800">{{ $customer->last_follow_up_at ? $customer->last_follow_up_at->format('d/m/Y H:i') : '-' }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs font-semibold">
                        <span class="text-slate-400">Jadwal Berikutnya</span>
                        <span class="text-slate-800">{{ $customer->next_follow_up_at ? $customer->next_follow_up_at->format('d/m/Y H:i') : '-' }}</span>
                    </div>
                </div>

                @if(in_array($customer->status, ['waiting', 'scheduled']))
                    <div class="pt-4 border-t border-slate-50">
                        <form action="{{ route('dashboard.follow-up.customer.stop', $customer->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghentikan follow up otomatis untuk pelanggan ini?')">
                            @csrf
                            <button type="submit" class="w-full py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs transition duration-200 flex items-center justify-center gap-2 shadow-sm">
                                <i data-lucide="ban" class="w-4 h-4"></i>
                                Hentikan Follow Up
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Follow Up logs list --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm space-y-5">
                <h3 class="font-extrabold text-slate-900 text-sm border-b border-slate-50 pb-3 flex items-center gap-2">
                    <i data-lucide="history" class="w-4 h-4 text-emerald-600"></i>
                    Log Jangkauan AI
                </h3>

                @if($customer->logs->isEmpty())
                    <p class="text-xs text-slate-400 text-center py-6 font-medium">Belum ada pesan follow up yang dikirim.</p>
                @else
                    <div class="relative pl-6 border-l-2 border-slate-100 space-y-6">
                        @foreach($customer->logs as $log)
                            <div class="relative">
                                <div class="absolute -left-[31px] top-1.5 w-4 h-4 rounded-full border-2 border-white {{ $log->status === 'success' ? 'bg-emerald-500' : 'bg-rose-500' }} shadow-sm"></div>
                                <div class="space-y-1">
                                    <div class="flex justify-between items-center text-[10px] font-bold text-slate-400">
                                        <span>Pesan #{{ $customer->logs->count() - $loop->index }}</span>
                                        <span>{{ $log->sent_at->format('d/m H:i') }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 font-medium bg-slate-50 p-2.5 rounded-xl border border-slate-100/60 leading-relaxed italic">
                                        "{{ $log->message_text }}"
                                    </p>
                                    <span class="inline-block text-[9px] font-extrabold uppercase {{ $log->status === 'success' ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $log->status === 'success' ? 'Terkirim' : 'Gagal' }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Right side full chat view --}}
        <div class="lg:col-span-2 bg-white border border-slate-100 rounded-3xl shadow-sm flex flex-col h-[600px] overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-50 flex items-center gap-3">
                <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center font-bold text-sm shrink-0">
                    {{ substr($customer->contact->name ?? 'P', 0, 1) }}
                </div>
                <div>
                    <h3 class="font-extrabold text-slate-900 text-sm">{{ $customer->contact->name ?? 'Pelanggan' }}</h3>
                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
                        WhatsApp Thread
                    </p>
                </div>
            </div>

            {{-- Messages Area --}}
            <div class="flex-1 bg-slate-50/70 p-6 overflow-y-auto space-y-4 flex flex-col">
                @if($messages->isEmpty())
                    <div class="my-auto text-center text-slate-400 text-xs py-8">
                        Tidak ada riwayat obrolan di database.
                    </div>
                @else
                    @foreach($messages as $msg)
                        @if($msg->direction === 'inbound')
                            {{-- Customer Bubble --}}
                            <div class="self-start max-w-[75%] space-y-1">
                                <div class="bg-white text-slate-800 px-4 py-2.5 rounded-2xl rounded-tl-none text-xs font-semibold shadow-sm leading-relaxed">
                                    {{ $msg->message_text }}
                                </div>
                                <div class="text-[9px] text-slate-400 font-semibold pl-1">{{ $msg->created_at->format('H:i') }}</div>
                            </div>
                        @else
                            {{-- Bot/Agent Bubble --}}
                            <div class="self-end max-w-[75%] space-y-1 text-right">
                                <div class="bg-emerald-600 text-white px-4 py-2.5 rounded-2xl rounded-tr-none text-xs font-semibold shadow-sm leading-relaxed text-left">
                                    {{ $msg->message_text }}
                                </div>
                                <div class="text-[9px] text-slate-400 font-semibold pr-1">
                                    {{ $msg->created_at->format('H:i') }}
                                    @if($msg->status === 'sent' || $msg->status === 'delivered')
                                        <span class="text-emerald-500 font-bold ml-1">✓✓</span>
                                    @else
                                        <span class="text-slate-300 font-bold ml-1">✓</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endforeach
                @endif
            </div>
        </div>
    </div>

</div>
@endsection
