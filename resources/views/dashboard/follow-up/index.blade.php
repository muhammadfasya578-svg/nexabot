@extends('dashboard.layout')

@section('title', 'AI Follow Up')
@section('page_title', 'AI Follow Up')

@section('content')
<div class="space-y-8 animate-fadeIn">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">AI Follow Up</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">Biarkan AI melakukan follow up pelanggan secara otomatis berdasarkan percakapan sebelumnya.</p>
        </div>
        <div class="flex gap-3 shrink-0">
            <a href="{{ route('dashboard.follow-up.history') }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2">
                <i data-lucide="history" class="w-4 h-4"></i>
                Riwayat Pesan
            </a>
            <a href="{{ route('dashboard.follow-up.create') }}" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2 shadow-md shadow-emerald-600/10">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Buat Follow Up
            </a>
        </div>
    </div>

    {{-- Stats Cards Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 sm:gap-6">
        {{-- Card: Total Campaign --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between min-h-32">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Campaign</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl shrink-0">
                    <i data-lucide="list" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-black text-slate-900 leading-tight mt-3">
                    {{ $totalCampaigns }}
                </h3>
            </div>
        </div>

        {{-- Card: Active Campaign --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between min-h-32">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Active Campaign</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl shrink-0">
                    <i data-lucide="activity" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-black text-slate-900 leading-tight mt-3">
                    {{ $activeCampaigns }}
                </h3>
            </div>
        </div>

        {{-- Card: Customers In Follow Up --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between min-h-32">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Customers In Follow Up</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl shrink-0">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-black text-slate-900 leading-tight mt-3">
                    {{ $customersInFollowUp }}
                </h3>
            </div>
        </div>

        {{-- Card: Messages Sent --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between min-h-32">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Messages Sent</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl shrink-0">
                    <i data-lucide="send" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-black text-slate-900 leading-tight mt-3">
                    {{ $messagesSent }}
                </h3>
            </div>
        </div>

        {{-- Card: Reply Rate --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between min-h-32">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Reply Rate</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl shrink-0">
                    <i data-lucide="message-square" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-black text-slate-900 leading-tight mt-3">
                    {{ $replyRate }}%
                </h3>
            </div>
        </div>

        {{-- Card: Conversion Rate --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between min-h-32">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Conversion Rate</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl shrink-0">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-black text-slate-900 leading-tight mt-3">
                    {{ $conversionRate }}%
                </h3>
            </div>
        </div>
    </div>

    {{-- Package Limits Warning --}}
    @if($packageSlug === 'basic')
    <div class="bg-amber-50 border border-amber-200/60 rounded-3xl p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="p-2 bg-amber-100 text-amber-800 rounded-xl mt-0.5 sm:mt-0">
                <i data-lucide="info" class="w-4 h-4"></i>
            </div>
            <div>
                <h4 class="font-bold text-slate-900 text-sm">Batas Fitur Paket Basic</h4>
                <p class="text-xs text-slate-500 font-medium mt-1">Pada paket Basic, Anda dibatasi untuk 1 campaign aktif, maks 1 follow up per pelanggan, dan delay wajib 24 jam.</p>
            </div>
        </div>
        <a href="{{ route('dashboard.subscription') }}" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition shrink-0">
            Upgrade Paket
        </a>
    </div>
    @endif

    {{-- Main campaigns list --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-50 flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900 text-base">Semua Campaign Follow Up</h3>
            <span class="text-xs font-semibold text-slate-400">Total: {{ $campaigns->total() }}</span>
        </div>

        @if($campaigns->isEmpty())
            <div class="py-16 text-center">
                <div class="w-16 h-16 bg-slate-50 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="refresh-cw" class="w-8 h-8"></i>
                </div>
                <h4 class="font-extrabold text-slate-900 text-base">Belum Ada Campaign</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mt-2">Buat campaign follow-up pertama Anda untuk menjangkau kembali prospek yang tidak membalas pesan.</p>
                <a href="{{ route('dashboard.follow-up.create') }}" class="inline-flex items-center gap-2 mt-6 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Buat Follow Up Pertama
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-100">
                            <th class="pl-6 pr-3.5 py-3.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">Nama Campaign</th>
                            <th class="px-3.5 py-3.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">Kondisi / Pemicu</th>
                            <th class="px-3.5 py-3.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider text-center whitespace-nowrap">Delay</th>
                            <th class="px-3.5 py-3.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider text-center whitespace-nowrap">Maks Follow Up</th>
                            <th class="px-3.5 py-3.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider text-center whitespace-nowrap">Pelanggan Diikuti</th>
                            <th class="px-3.5 py-3.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider text-center whitespace-nowrap">Status</th>
                            <th class="px-3.5 py-3.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">Dibuat Pada</th>
                            <th class="pl-3.5 pr-6 py-3.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($campaigns as $campaign)
                            <tr class="hover:bg-slate-50/50 transition duration-150">
                                <td class="pl-6 pr-3.5 py-3.5 align-middle">
                                    <div class="font-bold text-slate-900 text-sm whitespace-nowrap">{{ $campaign->name }}</div>
                                    <div class="text-[11px] text-slate-400 font-medium mt-0.5 truncate max-w-[220px]">{{ Str::limit($campaign->ai_instruction, 60) }}</div>
                                </td>
                                <td class="px-3.5 py-3.5 align-middle whitespace-nowrap">
                                    @php
                                        $cond = match($campaign->run_condition) {
                                            'no_reply' => 'Tidak Membalas',
                                            'no_buy' => 'Tidak Membeli',
                                            'no_respond_offer' => 'Tidak Merespon Penawaran',
                                            'all_prospects' => 'Semua Prospek Quiet',
                                            default => 'Kustom'
                                        };
                                    @endphp
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 whitespace-nowrap">
                                        {{ $cond }}
                                    </span>
                                </td>
                                <td class="px-3.5 py-3.5 align-middle text-center whitespace-nowrap">
                                    @php
                                        $unit = match($campaign->delay_unit) {
                                            'minutes' => 'Menit',
                                            'hours' => 'Jam',
                                            'days' => 'Hari',
                                            default => 'Jam'
                                        };
                                    @endphp
                                    <span class="text-xs font-bold text-slate-800 tabular-nums whitespace-nowrap">{{ $campaign->delay_value }} {{ $unit }}</span>
                                </td>
                                <td class="px-3.5 py-3.5 align-middle text-center text-xs font-bold text-slate-800 tabular-nums whitespace-nowrap">
                                    {{ $campaign->max_follow_up }}x
                                </td>
                                <td class="px-3.5 py-3.5 align-middle text-center whitespace-nowrap">
                                    <a href="{{ route('dashboard.follow-up.show', $campaign->id) }}" class="inline-flex px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-xs font-bold transition whitespace-nowrap tabular-nums">
                                        {{ $campaign->customers_count }} Pelanggan
                                    </a>
                                </td>
                                <td class="px-3.5 py-3.5 align-middle text-center whitespace-nowrap">
                                    <button onclick="toggleCampaign({{ $campaign->id }})" class="relative inline-flex items-center cursor-pointer align-middle">
                                        <input type="checkbox" id="campaign-toggle-{{ $campaign->id }}" {{ $campaign->is_active ? 'checked' : '' }} class="sr-only peer">
                                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-600"></div>
                                    </button>
                                </td>
                                <td class="px-3.5 py-3.5 align-middle text-xs font-semibold text-slate-500 tabular-nums whitespace-nowrap">
                                    {{ $campaign->created_at->format('d/m/Y') }}
                                </td>
                                <td class="pl-3.5 pr-6 py-3.5 align-middle text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <a href="{{ route('dashboard.follow-up.show', $campaign->id) }}" class="p-1.5 hover:bg-slate-100 text-slate-500 hover:text-slate-800 rounded-lg transition" title="Lihat Detail">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        <a href="{{ route('dashboard.follow-up.edit', $campaign->id) }}" class="p-1.5 hover:bg-slate-100 text-slate-500 hover:text-slate-800 rounded-lg transition" title="Edit Campaign">
                                            <i data-lucide="edit" class="w-4 h-4"></i>
                                        </a>
                                        <form action="{{ route('dashboard.follow-up.destroy', $campaign->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus campaign ini? Semua history pelacakan akan ikut dihapus.')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 hover:bg-rose-50 text-slate-500 hover:text-rose-600 rounded-lg transition" title="Hapus Campaign">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($campaigns->hasPages())
                <div class="px-6 py-4 border-t border-slate-50">
                    {{ $campaigns->links() }}
                </div>
            @endif
        @endif
    </div>

</div>

<script>
    function toggleCampaign(id) {
        fetch(`/dashboard/follow-up/${id}/toggle`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Success feedback
                const toggle = document.getElementById(`campaign-toggle-${id}`);
                toggle.checked = data.is_active;
            }
        })
        .catch(error => {
            console.error('Error toggling campaign status:', error);
            alert('Gagal memperbarui status campaign.');
        });
    }
</script>
@endsection
