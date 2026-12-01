@extends('layouts.admin')

@section('title', 'Client Management')

@section('content')
<div class="space-y-6 animate-fadeIn" x-data="{
    showImportModal: false,
    showSuspendModal: false,
    suspendActionUrl: '',
    clientNameToSuspend: '',
    suspendReason: '',
    confirmSuspend(client) {
        this.clientNameToSuspend = client.company_name;
        this.suspendActionUrl = '{{ url('admin/clients') }}/' + client.id + '/suspend';
        this.showSuspendModal = true;
    },
    showDeleteModal: false,
    deleteActionUrl: '',
    clientNameToDelete: '',
    confirmDelete(actionUrl, name) {
        this.clientNameToDelete = name;
        this.deleteActionUrl = actionUrl;
        this.showDeleteModal = true;
    }
}">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Client Management</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola dan monitor seluruh pelanggan SaaS, status langganan, dan infrastruktur WhatsApp AI mereka.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            {{-- Export Buttons --}}
            <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950/40 p-1">
                <a href="{{ route('admin.clients.export', ['format' => 'excel']) }}" class="p-2 text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-450 hover:bg-slate-50 dark:hover:bg-slate-900 rounded-lg transition" title="Export Excel">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                </a>
                <a href="{{ route('admin.clients.export', ['format' => 'csv']) }}" class="p-2 text-slate-500 hover:text-blue-600 dark:hover:text-blue-450 hover:bg-slate-50 dark:hover:bg-slate-900 rounded-lg transition" title="Export CSV">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                </a>
                <a href="{{ route('admin.clients.export', ['format' => 'pdf']) }}" target="_blank" class="p-2 text-slate-500 hover:text-rose-600 dark:hover:text-rose-450 hover:bg-slate-50 dark:hover:bg-slate-900 rounded-lg transition" title="Export/Print PDF">
                    <i data-lucide="file-output" class="w-4 h-4"></i>
                </a>
            </div>

            @can('client.create')
                <button @click="showImportModal = true" class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-750 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold transition cursor-pointer">
                    <i data-lucide="upload" class="w-4 h-4"></i>
                    <span>Import</span>
                </button>
                <a href="{{ route('admin.clients.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Client</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Session Alerts --}}
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 dark:bg-emerald-950/20 dark:border-emerald-900/50 p-4 text-xs font-bold text-emerald-700 dark:text-emerald-400 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    {{-- Advanced Filter & Search Box --}}
    <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
        <form id="client-filter-form" action="{{ route('admin.clients') }}" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                {{-- Search --}}
                <div class="relative md:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama perusahaan, owner, email, atau phone..." class="w-full pl-10 pr-4 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    <i data-lucide="search" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400"></i>
                </div>

                {{-- Status Filter --}}
                <div>
                    <select name="status" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="trial" {{ request('status') === 'trial' ? 'selected' : '' }}>Trial</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                    </select>
                </div>

                {{-- Package Filter --}}
                <div>
                    <select name="package" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                        <option value="">Semua Paket</option>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->slug }}" {{ request('package') === $pkg->slug ? 'selected' : '' }}>{{ $pkg->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-2">
                {{-- Date Filter --}}
                <div>
                    <input type="date" name="date" value="{{ request('date') }}" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100" placeholder="Tanggal Daftar">
                </div>

                {{-- City Filter --}}
                <div>
                    <select name="city" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                        <option value="">Semua Kota</option>
                        @foreach($cities as $ct)
                            <option value="{{ $ct }}" {{ request('city') === $ct ? 'selected' : '' }}>{{ $ct }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Province Filter --}}
                <div>
                    <select name="province" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                        <option value="">Semua Provinsi</option>
                        @foreach($provinces as $pv)
                            <option value="{{ $pv }}" {{ request('province') === $pv ? 'selected' : '' }}>{{ $pv }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" style="background-color: #1e293b; color: #ffffff;" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 hover:opacity-90 rounded-2xl text-xs font-bold transition cursor-pointer border-0">
                        <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('admin.clients') }}" class="inline-flex items-center justify-center p-2.5 border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-900 rounded-2xl transition" title="Reset Filters">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- DataTable Panel --}}
    <div id="clients-table-wrapper">
    <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full divide-y divide-slate-100 dark:divide-slate-800 text-xs text-left border-collapse">
            <thead class="bg-slate-50/70 dark:bg-slate-900/50 text-left text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-400 font-extrabold">
                <tr>
                    <th class="pl-5 pr-3 py-3.5 whitespace-nowrap">Logo</th>
                    <th class="px-3 py-3.5 whitespace-nowrap">Perusahaan</th>
                    <th class="px-3 py-3.5 whitespace-nowrap">Owner</th>
                    <th class="px-3 py-3.5 whitespace-nowrap">Kontak</th>
                    <th class="px-3 py-3.5 whitespace-nowrap">Paket</th>
                    <th class="px-3 py-3.5 whitespace-nowrap">Status</th>
                    <th class="px-3 py-3.5 whitespace-nowrap">Tanggal Daftar</th>
                    <th class="pl-3 pr-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($clients as $client)
                    <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                        {{-- Logo --}}
                        <td class="pl-5 pr-3 py-3.5 align-middle whitespace-nowrap">
                            @if($client->company_logo)
                                <img src="{{ asset('storage/' . $client->company_logo) }}" alt="Logo" class="w-9 h-9 rounded-xl object-contain border border-slate-100 dark:border-slate-800">
                            @else
                                <div class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-500 text-xs font-bold uppercase">
                                    {{ substr($client->company_name, 0, 2) }}
                                </div>
                            @endif
                        </td>

                        {{-- Company --}}
                        <td class="px-3 py-3.5 align-middle max-w-[160px]">
                            <div class="font-extrabold text-slate-800 dark:text-slate-200 truncate" title="{{ $client->company_name }}">{{ $client->company_name }}</div>
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 font-semibold mt-0.5 truncate">{{ $client->industry ?? 'Other Industry' }}</div>
                        </td>

                        {{-- Owner --}}
                        <td class="px-3 py-3.5 align-middle text-slate-700 dark:text-slate-300 font-semibold max-w-[120px] truncate" title="{{ $client->owner_name }}">{{ $client->owner_name }}</td>

                        {{-- Contact --}}
                        <td class="px-3 py-3.5 align-middle max-w-[180px]">
                            <div class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate" title="{{ $client->email }}">{{ $client->email }}</div>
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5 tabular-nums truncate">{{ $client->phone }}</div>
                        </td>

                        {{-- Package --}}
                        <td class="px-3 py-3.5 align-middle whitespace-nowrap">
                            @if($client->subscription && $client->subscription->package)
                                <span class="inline-flex px-2 py-0.5 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[10px] font-extrabold rounded-lg uppercase whitespace-nowrap">
                                    {{ $client->subscription->package->name }}
                                </span>
                            @else
                                <span class="inline-flex px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-extrabold rounded-lg whitespace-nowrap">
                                    NONE
                                </span>
                            @endif
                        </td>

                        {{-- Status --}}
                        <td class="px-3 py-3.5 align-middle whitespace-nowrap">
                            @php
                                $statusColors = [
                                    'active' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                                    'inactive' => 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400',
                                    'trial' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
                                    'suspended' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                                    'expired' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                                ];
                            @endphp
                            <span class="inline-flex px-2.5 py-1 text-[10px] font-extrabold rounded-full tracking-wider uppercase whitespace-nowrap {{ $statusColors[$client->status] ?? $statusColors['trial'] }}">
                                {{ $client->status }}
                            </span>
                        </td>

                        {{-- Date --}}
                        <td class="px-3 py-3.5 align-middle text-slate-500 dark:text-slate-400 text-xs font-semibold tabular-nums whitespace-nowrap">{{ $client->created_at->format('Y-m-d') }}</td>

                        {{-- Action Buttons --}}
                        <td class="pl-3 pr-5 py-3.5 align-middle text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.clients.show', $client) }}" title="Detail Client" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-800 px-2.5 py-1.5 text-[11px] font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    <span>Detail</span>
                                </a>
                                
                                @can('client.edit')
                                    <a href="{{ route('admin.clients.edit', $client) }}" title="Edit Client" class="inline-flex items-center justify-center p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                                        <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                                    </a>
                                @endcan

                                @can('client.suspend')
                                    @if($client->status !== 'suspended')
                                        <button type="button" @click="confirmSuspend({{ json_encode($client) }})" title="Suspend Client" class="inline-flex items-center justify-center p-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/20 dark:hover:bg-rose-950/40 text-rose-600 dark:text-rose-400 transition cursor-pointer">
                                            <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @endif
                                @endcan

                                @can('client.activate')
                                    @if($client->status === 'suspended')
                                        <form action="{{ route('admin.clients.activate', $client) }}" method="POST" class="inline-block">
                                            @csrf
                                            <button type="submit" title="Aktifkan Client" class="inline-flex items-center justify-center p-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/20 dark:hover:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 transition cursor-pointer">
                                                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endcan

                                @can('client.delete')
                                    <button type="button"
                                            @click="confirmDelete('{{ route('admin.clients.destroy', $client) }}', {{ Js::from($client->company_name) }})"
                                            title="Hapus Client"
                                            class="inline-flex items-center justify-center p-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer border-0">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endcan
                            </div>
                        </td>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">Tidak ada Client terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $clients->links() }}
    </div>
    </div>

    {{-- Import Modal --}}
    <div x-show="showImportModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div x-show="showImportModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/50" @click="showImportModal = false"></div>
        
        <div x-show="showImportModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-md transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 style="font-size: 0.875rem; line-height: 1.25rem;" class="font-extrabold text-slate-900 dark:text-white uppercase tracking-wider m-0">Import Client dari CSV</h3>
                <button type="button" @click="showImportModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 border-0 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            
            <form action="{{ route('admin.clients.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="p-6 space-y-4">
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Pilih file CSV dengan struktur kolom: <strong>Company Name, Owner Name, Email, Phone, Website, Industry, City, Province, Country, Status</strong>.
                    </p>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Pilih File CSV</label>
                        <input type="file" name="import_file" required accept=".csv" class="w-full text-xs text-slate-600 dark:text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 dark:file:bg-emerald-950/20 file:text-emerald-700 dark:file:text-emerald-450 hover:file:bg-emerald-100 cursor-pointer">
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <button type="button" @click="showImportModal = false" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition">Mulai Import</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Suspend Modal --}}
    <div x-show="showSuspendModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div x-show="showSuspendModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/50" @click="showSuspendModal = false"></div>
        
        <div x-show="showSuspendModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-md transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 style="font-size: 0.875rem; line-height: 1.25rem;" class="font-extrabold text-slate-900 dark:text-white uppercase tracking-wider m-0">Tangguhkan (Suspend) Client</h3>
                <button type="button" @click="showSuspendModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 border-0 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            
            <form :action="suspendActionUrl" method="POST">
                @csrf
                <div class="p-6 space-y-4">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Anda akan menangguhkan seluruh akses untuk client <strong x-text="clientNameToSuspend"></strong>. Harap berikan alasan penangguhan untuk dicatat pada log aktivitas.
                    </p>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Alasan Penangguhan</label>
                        <textarea name="reason" required placeholder="Contoh: Keterlambatan pembayaran atau pelanggaran kebijakan penggunaan..." rows="3" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-rose-500 text-slate-800 dark:text-slate-100"></textarea>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <button type="button" @click="showSuspendModal = false" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 transition">Batal</button>
                    <button type="submit" style="background-color: #e11d48; color: #ffffff;" class="px-5 py-2.5 hover:opacity-90 rounded-xl text-xs font-bold transition border-0 cursor-pointer">Tangguhkan Akun</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div x-show="showDeleteModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/50" @click="showDeleteModal = false"></div>

        <div x-show="showDeleteModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-md transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/30 text-rose-600 flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                    </div>
                    <h3 style="font-size: 0.875rem; line-height: 1.25rem;" class="font-extrabold text-slate-900 dark:text-white uppercase tracking-wider m-0">Hapus Akun Client</h3>
                </div>
                <button type="button" @click="showDeleteModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 transition border-0 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="deleteActionUrl" method="POST">
                @csrf
                @method('DELETE')
                <div class="p-6 space-y-4">
                    <p style="font-size: 0.8125rem; line-height: 1.5;" class="text-slate-600 dark:text-slate-300 m-0">
                        Apakah Anda yakin ingin menghapus akun client <strong class="text-slate-900 dark:text-white font-bold" x-text="clientNameToDelete"></strong>?
                    </p>
                    <div class="rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-100 dark:border-rose-900/40 px-4 py-3 text-xs text-rose-700 dark:text-rose-300 font-semibold leading-relaxed">
                        Aksi ini akan menonaktifkan akun secara soft delete dan mencabut akses workspace client tersebut.
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/70 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showDeleteModal = false" style="border: 1px solid #e2e8f0; background-color: #ffffff;" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">Batal</button>
                    <button type="submit" style="background-color: #e11d48; color: #ffffff;" class="px-5 py-2.5 hover:opacity-90 rounded-xl text-xs font-bold transition border-0 cursor-pointer">Ya, Hapus Client</button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('client-filter-form');
    const wrapper = document.getElementById('clients-table-wrapper');
    if (!form || !wrapper) return;

    let debounceTimer = null;
    let currentAbort = null;

    function applyFilters(targetUrl = null) {
        let url;
        if (targetUrl) {
            url = targetUrl;
        } else {
            const params = new URLSearchParams(new FormData(form));
            for (const [key, val] of [...params.entries()]) {
                if (!val) params.delete(key);
            }
            const qs = params.toString();
            url = form.action + (qs ? '?' + qs : '');
        }

        if (currentAbort) currentAbort.abort();
        currentAbort = new AbortController();

        wrapper.style.opacity = '0.6';
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: currentAbort.signal
        })
        .then(res => res.text())
        .then(html => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newWrapper = doc.getElementById('clients-table-wrapper');
            if (newWrapper) {
                wrapper.innerHTML = newWrapper.innerHTML;
                window.history.replaceState({}, '', url);
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                form.submit();
            }
        })
        .finally(() => {
            wrapper.style.opacity = '1';
        });
    }

    const searchInput = form.querySelector('input[name="search"]');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => applyFilters(), 350);
        });
    }

    form.querySelectorAll('select, input[type="date"]').forEach(el => {
        el.addEventListener('change', () => applyFilters());
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        applyFilters();
    });

    wrapper.addEventListener('click', function (e) {
        const link = e.target.closest('nav a, .pagination a');
        if (link && link.href) {
            e.preventDefault();
            applyFilters(link.href);
        }
    });
});
</script>
@endsection
