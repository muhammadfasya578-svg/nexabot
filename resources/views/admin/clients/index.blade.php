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
        <form action="{{ route('admin.clients') }}" method="GET" class="space-y-4">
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
                    <button type="submit" class="flex-1 inline-flex items-center justify-center px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-white rounded-2xl text-xs font-bold transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('admin.clients') }}" class="inline-flex items-center justify-center p-2.5 border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-900 rounded-2xl transition" title="Reset Filters">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- DataTable Panel --}}
    <div class="overflow-hidden rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm">
        <table class="w-full min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-sm">
            <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                <tr>
                    <th class="px-6 py-4">Logo</th>
                    <th class="px-6 py-4">Perusahaan</th>
                    <th class="px-6 py-4">Owner</th>
                    <th class="px-6 py-4">Kontak</th>
                    <th class="px-6 py-4">Paket</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Tanggal Daftar</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($clients as $client)
                    <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                        {{-- Logo --}}
                        <td class="px-6 py-4">
                            @if($client->company_logo)
                                <img src="{{ asset('storage/' . $client->company_logo) }}" alt="Logo" class="w-10 h-10 rounded-xl object-contain border border-slate-100 dark:border-slate-800">
                            @else
                                <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-500 text-xs font-bold uppercase">
                                    {{ substr($client->company_name, 0, 2) }}
                                </div>
                            @endif
                        </td>

                        {{-- Company --}}
                        <td class="px-6 py-4">
                            <div class="font-extrabold text-slate-800 dark:text-slate-200">{{ $client->company_name }}</div>
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 font-semibold mt-0.5">{{ $client->industry ?? 'Other Industry' }}</div>
                        </td>

                        {{-- Owner --}}
                        <td class="px-6 py-4 text-slate-700 dark:text-slate-300 font-semibold">{{ $client->owner_name }}</td>

                        {{-- Contact --}}
                        <td class="px-6 py-4">
                            <div class="text-xs font-semibold text-slate-850 dark:text-slate-200">{{ $client->email }}</div>
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5">{{ $client->phone }}</div>
                        </td>

                        {{-- Package --}}
                        <td class="px-6 py-4">
                            @if($client->subscription && $client->subscription->package)
                                <span class="px-2 py-0.5 bg-emerald-500/10 text-emerald-600 dark:text-emerald-450 text-[10px] font-extrabold rounded-lg uppercase">
                                    {{ $client->subscription->package->name }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-extrabold rounded-lg">
                                    NONE
                                </span>
                            @endif
                        </td>

                        {{-- Status --}}
                        <td class="px-6 py-4">
                            @php
                                $statusColors = [
                                    'active' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-450',
                                    'inactive' => 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400',
                                    'trial' => 'bg-blue-500/10 text-blue-600 dark:text-blue-450',
                                    'suspended' => 'bg-rose-500/10 text-rose-600 dark:text-rose-450',
                                    'expired' => 'bg-amber-500/10 text-amber-600 dark:text-amber-450',
                                ];
                            @endphp
                            <span class="px-2.5 py-1 text-[10px] font-extrabold rounded-full tracking-wider uppercase {{ $statusColors[$client->status] ?? $statusColors['trial'] }}">
                                {{ $client->status }}
                            </span>
                        </td>

                        {{-- Date --}}
                        <td class="px-6 py-4 text-slate-500 dark:text-slate-400 text-xs font-semibold">{{ $client->created_at->format('Y-m-d') }}</td>

                        {{-- Action Buttons --}}
                        <td class="px-6 py-4 text-right space-x-1.5 whitespace-nowrap">
                            <a href="{{ route('admin.clients.show', $client) }}" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-800 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                <span>Detail</span>
                            </a>
                            
                            @can('client.edit')
                                <a href="{{ route('admin.clients.edit', $client) }}" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-800 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                                    <span>Edit</span>
                                </a>
                            @endcan

                            @can('client.suspend')
                                @if($client->status !== 'suspended')
                                    <button @click="confirmSuspend({{ json_encode($client) }})" class="inline-flex items-center gap-1 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/20 dark:hover:bg-rose-950/40 px-3 py-1.5 text-xs font-bold text-rose-650 dark:text-rose-455 transition cursor-pointer">
                                        <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                                        <span>Suspend</span>
                                    </button>
                                @endif
                            @endcan

                            @can('client.activate')
                                @if($client->status === 'suspended')
                                    <form action="{{ route('admin.clients.activate', $client) }}" method="POST" class="inline-block">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/20 dark:hover:bg-emerald-950/40 px-3 py-1.5 text-xs font-bold text-emerald-650 dark:text-emerald-455 transition cursor-pointer">
                                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                            <span>Aktifkan</span>
                                        </button>
                                    </form>
                                @endif
                            @endcan

                            @can('client.delete')
                                <form action="{{ route('admin.clients.destroy', $client) }}" method="POST" class="inline-block" onsubmit="return confirm('Yakin ingin menghapus client {{ $client->company_name }}? Aksi ini akan menonaktifkan akun secara soft delete.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center p-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-600 transition cursor-pointer">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            @endcan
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

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $clients->links() }}
    </div>

    {{-- Import Modal --}}
    <div x-show="showImportModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div x-show="showImportModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showImportModal = false"></div>
        
        <div x-show="showImportModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-md transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider">Import Client dari CSV</h3>
                <button @click="showImportModal = false" class="text-slate-400 hover:text-slate-650 dark:hover:text-slate-200"><i data-lucide="x" class="w-5 h-5"></i></button>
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
        <div x-show="showSuspendModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showSuspendModal = false"></div>
        
        <div x-show="showSuspendModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-md transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider">Tangguhkan (Suspend) Client</h3>
                <button @click="showSuspendModal = false" class="text-slate-400 hover:text-slate-650 dark:hover:text-slate-200"><i data-lucide="x" class="w-5 h-5"></i></button>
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
                    <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition">Tangguhkan Akun</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
