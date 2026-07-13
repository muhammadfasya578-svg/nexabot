@extends('dashboard.layout')

@section('title', 'WhatsApp Device Details')
@section('page_title', 'Detail Perangkat WhatsApp')

@section('content')
<div class="max-w-3xl mx-auto space-y-8 animate-fadeIn">
    
    {{-- Device Detail Card --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        
        {{-- Header Detail Row --}}
        <div class="p-6 md:p-8 border-b border-slate-50 flex flex-col sm:flex-row items-center gap-6 justify-between">
            <div class="flex items-center gap-4 text-center sm:text-left flex-col sm:flex-row">
                <img src="{{ $device->profile_picture ?? 'https://www.gravatar.com/avatar/' . md5($device->session_name) . '?d=mp' }}" 
                     class="h-16 w-16 rounded-full border-2 border-emerald-500/20 object-cover shadow-sm" 
                     alt="Profile Picture">
                <div>
                    <h3 class="text-xl font-extrabold text-slate-900 tracking-tight">{{ $device->profile_name ?? 'WhatsApp Session' }}</h3>
                    <p class="text-xs text-slate-400 mt-1 font-semibold">{{ $device->phone_number ?? '-' }}</p>
                </div>
            </div>

            <div>
                @if ($device->status === 'connected')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-green-50 text-green-700 border border-green-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                        Connected
                    </span>
                @elseif ($device->status === 'connecting')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 animate-pulse">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Connecting
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-slate-50 text-slate-600 border border-slate-200">
                        Disconnected
                    </span>
                @endif
            </div>
        </div>

        {{-- Details list --}}
        <div class="p-6 md:p-8 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Session ID</label>
                    <p class="text-sm font-extrabold text-slate-800 font-mono select-all">{{ $device->session_name }}</p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Nomor WhatsApp</label>
                    <p class="text-sm font-extrabold text-slate-800">{{ $device->phone_number ?? 'Belum ada nomor terdaftar' }}</p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Nama Profil WhatsApp</label>
                    <p class="text-sm font-extrabold text-slate-800">{{ $device->profile_name ?? 'Belum terhubung' }}</p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Terhubung Sejak</label>
                    <p class="text-sm font-bold text-slate-800">{{ $device->connected_at ? $device->connected_at->format('d M Y H:i:s') : '-' }}</p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Terakhir Aktif (Last Seen)</label>
                    <p class="text-sm font-bold text-slate-800">{{ $device->last_seen ? $device->last_seen->format('d M Y H:i:s') : '-' }}</p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Dibuat Pada</label>
                    <p class="text-sm font-bold text-slate-800">{{ $device->created_at->format('d M Y H:i:s') }}</p>
                </div>
            </div>
        </div>

        {{-- Footer actions --}}
        <div class="px-6 md:p-6 bg-slate-50/50 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
            <a href="{{ route('dashboard.devices.index') }}" 
               class="px-5 py-2.5 border border-slate-200 hover:bg-slate-100 rounded-2xl font-bold text-xs text-slate-600 transition">
                Kembali ke Daftar
            </a>

            <div class="flex items-center gap-3">
                @if ($device->status === 'connected')
                    <form action="{{ route('dashboard.devices.disconnect', $device->id) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-2xl font-extrabold text-xs transition duration-200">
                            Disconnect Perangkat
                        </button>
                    </form>
                @elseif ($device->status === 'connecting')
                    <a href="{{ route('dashboard.devices.connect', $device->id) }}"
                       class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-2xl font-extrabold text-xs transition duration-200">
                        Lanjutkan Scan QR Code
                    </a>
                @else
                    <form action="{{ route('dashboard.devices.reconnect', $device->id) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-extrabold text-xs transition duration-200">
                            Hubungkan Perangkat
                        </button>
                    </form>
                @endif

                <form action="{{ route('dashboard.devices.delete', $device->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus perangkat ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-extrabold text-xs transition duration-200">
                        Hapus Permanen
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>
@endsection
