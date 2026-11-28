@extends('dashboard.layout')

@section('title', 'WhatsApp Devices')
@section('page_title', 'WhatsApp Devices')

@section('content')
<div class="space-y-8 animate-fadeIn">
    
    {{-- Device Limit Banner --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col md:flex-row items-center justify-between gap-6">
        <div>
            <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Kapasitas Perangkat WhatsApp</h3>
            <p class="text-xs text-slate-400 mt-1 font-medium">Batas maksimum perangkat berdasarkan paket aktif Anda.</p>
            
            {{-- Progress bar --}}
            <div class="mt-4 flex items-center gap-3">
                <div class="w-48 bg-slate-100 h-2.5 rounded-full overflow-hidden">
                    @php
                        $percent = $deviceLimit > 0 ? min(100, round(($deviceCount / $deviceLimit) * 100)) : 0;
                    @endphp
                    <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $percent }}%"></div>
                </div>
                <span class="text-xs font-bold text-slate-700">{{ $deviceCount }} / {{ $deviceLimit }} Perangkat Terhubung</span>
            </div>
        </div>

        <div>
            @if ($deviceCount >= $deviceLimit)
                <button type="button" disabled
                        class="px-5 py-3 bg-slate-100 text-slate-400 rounded-2xl font-extrabold text-xs cursor-not-allowed flex items-center gap-2">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    Batas Tercapai (Upgrade Paket)
                </button>
            @else
                <form action="{{ route('dashboard.devices.connect.initiate') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center gap-2">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        Hubungkan WhatsApp
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Devices Grid --}}
    @if ($devices->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach ($devices as $device)
                <div class="bg-white border border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-5 hover:shadow-md transition duration-300">
                    <div>
                        {{-- Top Metadata Row --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                @php
                                    $deviceInitial = substr($device->profile_name ?? 'W', 0, 1);
                                @endphp
                                <div class="relative h-11 w-11 rounded-full border border-slate-100 shadow-sm overflow-hidden shrink-0">
                                    @if ($device->profile_picture)
                                        <img src="{{ $device->profile_picture }}" 
                                             class="h-full w-full object-cover" 
                                             alt="Profile"
                                             onerror="document.getElementById('device-avatar-fallback-{{ $loop->index }}').style.display='flex'">
                                    @endif
                                    <div id="device-avatar-fallback-{{ $loop->index }}"
                                         class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-sm {{ $device->profile_picture ? 'hidden' : '' }}"
                                         style="{{ $device->profile_picture ? 'display:none' : '' }}">
                                        {{ $deviceInitial }}
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="font-extrabold text-slate-900 truncate leading-tight" title="{{ $device->profile_name ?? 'WhatsApp Session' }}">{{ $device->profile_name ?? 'WhatsApp Session' }}</h4>
                                    <p class="text-xs text-slate-400 font-semibold tabular-nums mt-0.5 whitespace-nowrap">{{ $device->phone_number ? '+' . ltrim($device->phone_number, '+') : '-' }}</p>
                                </div>
                            </div>

                            <div class="shrink-0">
                                @if ($device->status === 'connected')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Connected
                                    </span>
                                @elseif ($device->status === 'connecting')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 animate-pulse whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Connecting
                                    </span>
                                @elseif ($device->status === 'expired')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
                                        Expired
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-50 text-slate-600 border border-slate-200 whitespace-nowrap">
                                        Disconnected
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Metadata Details --}}
                        <div class="mt-5 space-y-2.5 border-t border-slate-100 pt-4 text-xs text-slate-500 font-medium">
                            <div class="flex items-center justify-between gap-4">
                                <span class="shrink-0">Session ID</span>
                                <span class="font-mono font-bold text-slate-700 truncate select-all" title="{{ $device->session_name }}">{{ $device->session_name }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <span class="shrink-0">Terhubung Sejak</span>
                                <span class="font-bold text-slate-700 whitespace-nowrap">{{ $device->connected_at ? $device->connected_at->format('d M Y H:i') : '-' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Actions Block --}}
                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <a href="{{ route('dashboard.devices.show', $device->id) }}"
                           class="inline-flex items-center justify-center h-9 px-4 border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-bold text-xs transition duration-200 whitespace-nowrap">
                            Detail
                        </a>

                        <div class="flex items-center gap-2">
                            @if ($device->status === 'connecting')
                                <a href="{{ route('dashboard.devices.connect', $device->id) }}"
                                   class="inline-flex items-center justify-center h-9 px-4 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-extrabold text-xs transition duration-200 whitespace-nowrap">
                                    Scan QR
                                </a>
                            @elseif ($device->status === 'connected')
                                <form action="{{ route('dashboard.devices.disconnect', $device->id) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center justify-center h-9 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-extrabold text-xs transition duration-200 whitespace-nowrap">
                                        Disconnect
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('dashboard.devices.reconnect', $device->id) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center justify-center h-9 px-4 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl font-extrabold text-xs transition duration-200 whitespace-nowrap">
                                        Connect
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('dashboard.devices.delete', $device->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus perangkat ini secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center justify-center h-9 w-9 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl font-extrabold text-xs transition duration-200"
                                        title="Hapus Perangkat">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        {{-- Empty State --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-12 text-center shadow-sm">
            <div class="w-20 h-20 bg-emerald-50 text-emerald-500 rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-sm border border-emerald-100">
                <i data-lucide="message-square" class="w-10 h-10"></i>
            </div>
            <h4 class="text-lg font-extrabold text-slate-900">Belum ada perangkat terhubung</h4>
            <p class="text-slate-500 text-sm max-w-md mx-auto leading-relaxed mt-1 mb-8">
                Mulailah mengintegrasikan bisnis Anda dengan menghubungkan akun WhatsApp Anda ke dalam platform NexaBot AI.
            </p>
            @if ($deviceCount < $deviceLimit)
                <form action="{{ route('dashboard.devices.connect.initiate') }}" method="POST" class="inline-block">
                    @csrf
                    <button type="submit"
                            class="px-6 py-3.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center gap-2 mx-auto">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        Hubungkan WhatsApp Pertama Anda
                    </button>
                </form>
            @else
                <a href="{{ route('dashboard.subscription') }}"
                   class="px-6 py-3.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center gap-2 mx-auto inline-flex">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                    Upgrade Paket Langganan
                </a>
            @endif
        </div>
    @endif

</div>
@endsection
