@extends('dashboard.layout')

@section('title', $sheet->name)
@section('page_title', $sheet->name)

@section('content')
@php
    $rows = $sheet->data ?? [];
    $headers = [];
    foreach ($rows as $row) {
        if (is_array($row)) {
            $headers = array_unique(array_merge($headers, array_keys($row)));
        }
    }
    
    // Exclude ID (case-insensitive)
    $headers = array_values(array_filter($headers, function($h) {
        return strtolower($h) !== 'id';
    }));

    // Find if status or timestamp already exists (case-insensitive)
    $hasStatus = false;
    $hasTimestamp = false;
    $otherHeaders = [];

    foreach ($headers as $h) {
        $lower = strtolower($h);
        if ($lower === 'status') {
            $hasStatus = true;
        } elseif ($lower === 'timestamp') {
            $hasTimestamp = true;
        } else {
            $otherHeaders[] = $h;
        }
    }

    // Always ensure status and timestamp are in the headers array, normalized to lowercase status
    $headers = array_merge(['status'], $otherHeaders, ['timestamp']);

    if (empty($otherHeaders) && empty($rows)) {
        $headers = ['Nama', 'Nomor WhatsApp', 'Pesan', 'status', 'timestamp'];
    }

    // Editable fields (exclude status, timestamp, id)
    $editableHeaders = array_values(array_filter($headers, function($h) {
        return !in_array(strtolower($h), ['status', 'timestamp', 'id']);
    }));
@endphp

<div class="min-h-screen bg-slate-50 p-4 md:p-8" x-data="sheetDetailComponent()" x-cloak>
    <div class="max-w-7xl mx-auto">
        <!-- Breadcrumbs -->
        <nav class="flex text-[10px] font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
            <a href="{{ route('dashboard') }}" class="hover:text-slate-800 transition">Dashboard</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('dashboard.automation.sheets.index') }}" class="hover:text-slate-800 transition">Data Tersimpan</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-800">{{ $sheet->name }}</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-green-500 animate-pulse"></span>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $sheet->name }}</h1>
                </div>
                <p class="text-slate-500 text-sm">
                    Koleksi data otomatis dari alur kerja. Total <strong class="text-slate-800" x-text="allRows.length"></strong> baris tersimpan.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <!-- Back Button -->
                <a href="{{ route('dashboard.automation.sheets.index') }}" class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition font-bold text-xs shadow-sm gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4 text-green-600"></i>
                    Kembali
                </a>

                <!-- Add Manual Button -->
                <button @click="showAddModal = true" class="inline-flex items-center px-4.5 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-xl transition font-bold text-xs shadow-md shadow-green-500/10 gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Data Manual</span>
                </button>

                <!-- Export Dropdown -->
                <div class="relative">
                    <button @click="exportOpen = !exportOpen" @click.away="exportOpen = false" class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition font-bold text-xs shadow-sm gap-2">
                        <i data-lucide="download" class="w-4 h-4 text-slate-500"></i>
                        <span>Export</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                    </button>
                    <div x-show="exportOpen" class="absolute right-0 mt-2 w-40 bg-white border border-slate-100 rounded-xl shadow-lg py-1 z-35" style="display: none;">
                        <a href="{{ route('dashboard.automation.sheets.export', [$sheet->id, 'format' => 'excel']) }}" class="flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                            Excel (.xls)
                        </a>
                        <a href="{{ route('dashboard.automation.sheets.export', [$sheet->id, 'format' => 'csv']) }}" class="flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            <i data-lucide="file-text" class="w-4 h-4 text-blue-600"></i>
                            CSV File
                        </a>
                        <a href="{{ route('dashboard.automation.sheets.export', [$sheet->id, 'format' => 'pdf']) }}" target="_blank" class="flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            <i data-lucide="printer" class="w-4 h-4 text-rose-600"></i>
                            Print / PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-green-50 border border-green-100 text-green-800 rounded-xl text-sm font-semibold flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-green-600"></i>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-50 border border-rose-100 text-rose-800 rounded-xl text-sm font-semibold flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                {{ session('error') }}
            </div>
        @endif

        <!-- Filter and Search Toolbar -->
        <div class="bg-white border border-slate-100 rounded-2xl p-5 mb-6 shadow-sm flex flex-col md:flex-row gap-4 items-center justify-between">
            <div class="w-full md:w-80 relative">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" x-model="searchQuery" placeholder="Cari nama, pesan, status..." 
                       class="w-full bg-slate-50 border border-slate-100 rounded-xl pl-10 pr-4 py-2.5 text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:border-green-500 transition">
            </div>

            <div class="flex flex-wrap items-center gap-3 w-full md:w-auto justify-end">
                <!-- Date Filter -->
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tanggal</span>
                    <input type="date" x-model="filterDate" 
                           class="bg-slate-50 border border-slate-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:border-green-500">
                </div>

                <!-- Status Filter -->
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status</span>
                    <select x-model="filterStatus" 
                            class="bg-slate-50 border border-slate-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:border-green-500">
                        <option value="">Semua Status</option>
                        <option value="Baru">Baru</option>
                        <option value="Diproses">Diproses</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Batal">Batal</option>
                    </select>
                </div>

                <!-- Reset button -->
                <button @click="searchQuery = ''; filterStatus = ''; filterDate = ''; selectedRows = []" 
                        class="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl transition" title="Reset Filters">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- Table Display Card -->
        <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/70 text-slate-500 border-b border-slate-100">
                        <tr>
                            <!-- Select All Checkbox -->
                            <th class="px-6 py-4 text-left w-12">
                                <input type="checkbox" :checked="filteredRows.length > 0 && selectedRows.length === filteredRows.length" @click="toggleSelectAll()" class="rounded text-green-600 focus:ring-green-500 border-slate-200">
                            </th>
                            <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-wider w-16">#</th>
                            <!-- Dynamic Header Columns -->
                            <template x-for="header in headers" :key="header">
                                <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-wider" x-text="header === 'status' ? 'Status' : header"></th>
                            </template>
                            <th class="px-6 py-4 text-left text-[10px] font-bold uppercase tracking-wider w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <!-- Empty State -->
                        <template x-if="filteredRows.length === 0">
                            <tr>
                                <td :colspan="headers.length + 3" class="px-6 py-16 text-center text-slate-500">
                                    <div class="w-12 h-12 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-slate-100">
                                        <i data-lucide="info" class="w-6 h-6 text-slate-400"></i>
                                    </div>
                                    <p class="text-sm font-semibold mb-1">Tidak ada data ditemukan</p>
                                    <p class="text-xs text-slate-400">Coba ubah filter atau pencarian Anda.</p>
                                </td>
                            </tr>
                        </template>

                        <!-- Row Loop -->
                        <template x-for="(row, index) in filteredRows" :key="row.id">
                            <tr class="hover:bg-slate-50/20 transition-colors">
                                <!-- Row Checkbox -->
                                <td class="px-6 py-4">
                                    <input type="checkbox" :value="row.id" x-model="selectedRows" class="rounded text-green-600 focus:ring-green-500 border-slate-200">
                                </td>
                                
                                <td class="px-6 py-4 text-slate-400 font-mono text-xs" x-text="index + 1"></td>
                                
                                <!-- Dynamic Cells -->
                                <template x-for="header in headers" :key="header">
                                    <td class="px-6 py-4 text-slate-800 font-semibold text-xs">
                                        <!-- Colored status badge -->
                                        <template x-if="header === 'status'">
                                            <span :class="{
                                                'px-2.5 py-1 text-[10px] font-bold rounded-full border border-green-100 bg-green-50/80 text-green-700': (row.status || row.Status || 'Baru') === 'Baru' || (row.status || row.Status || 'Baru') === 'Selesai',
                                                'px-2.5 py-1 text-[10px] font-bold rounded-full border border-amber-100 bg-amber-50/80 text-amber-700': (row.status || row.Status || 'Baru') === 'Diproses',
                                                'px-2.5 py-1 text-[10px] font-bold rounded-full border border-rose-100 bg-rose-50/80 text-rose-700': (row.status || row.Status || 'Baru') === 'Batal'
                                            }" x-text="row.status || row.Status || 'Baru'"></span>
                                        </template>

                                        <!-- Date Field format -->
                                        <template x-if="header === 'timestamp'">
                                            <span class="text-slate-500 font-normal" x-text="row.timestamp"></span>
                                        </template>

                                        <!-- General Columns -->
                                        <template x-if="header !== 'status' && header !== 'timestamp'">
                                            <span x-text="typeof row[header] === 'object' ? JSON.stringify(row[header]) : row[header]"></span>
                                        </template>
                                    </td>
                                </template>

                                <!-- Row Action buttons -->
                                <td class="px-6 py-4 flex items-center gap-2">
                                    <!-- Edit Button -->
                                    <button @click="openEditModal(row)" class="p-2 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-xl transition" title="Edit Data">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                        </svg>
                                    </button>

                                    <!-- Delete form -->
                                    <form :action="'{{ url('/dashboard/automation/mock-sheets/' . $sheet->id . '/delete-row') }}/' + row.id" method="POST" 
                                          onsubmit="return confirm('Hapus baris data ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl transition" title="Hapus Data">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Floating Bulk Action Bar (Shows when rows checked) -->
        <div x-show="selectedRows.length > 0" 
             class="fixed bottom-6 left-1/2 transform -translate-x-1/2 bg-slate-900 text-white px-6 py-4 rounded-2xl shadow-xl flex items-center gap-6 z-40 transition-all duration-300 border border-slate-800"
             style="display: none;">
            <span class="text-xs font-bold"><span x-text="selectedRows.length"></span> data terpilih</span>
            <div class="flex items-center gap-2">
                <form action="{{ route('dashboard.automation.sheets.bulk-delete', $sheet->id) }}" method="POST" 
                      onsubmit="return confirm('Hapus semua data terpilih?')">
                    @csrf
                    <template x-for="id in selectedRows" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-xs transition">
                        Hapus Terpilih
                    </button>
                </form>
                <button @click="selectedRows = []" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 rounded-xl text-slate-300 font-bold text-xs transition">
                    Batal
                </button>
            </div>
        </div>

        <!-- Add Data Modal -->
        <div x-show="showAddModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4" style="display: none;">
            <div class="bg-white border border-slate-100 rounded-3xl w-full max-w-md overflow-hidden shadow-2xl animate-in fade-in duration-200">
                <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-800">Tambah Data Manual</h2>
                    <button @click="showAddModal = false" class="p-1.5 hover:bg-slate-50 text-slate-400 rounded-lg transition">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form action="{{ route('dashboard.automation.sheets.add-row', $sheet->id) }}" method="POST" class="p-6">
                    @csrf
                    <!-- Dynamic fields -->
                    <template x-for="header in editableHeaders" :key="header">
                        <div class="mb-4">
                            <label class="block text-[10px] font-bold text-slate-450 uppercase mb-1.5 tracking-wider" x-text="header"></label>
                            <input type="text" :name="header" required 
                                   class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:border-green-500 transition shadow-inner">
                        </div>
                    </template>

                    <!-- Status -->
                    <div class="mb-6">
                        <label class="block text-[10px] font-bold text-slate-450 uppercase mb-1.5 tracking-wider">Status</label>
                        <select name="status" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:border-green-500 transition">
                            <option value="Baru">Baru</option>
                            <option value="Diproses">Diproses</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Batal">Batal</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-50">
                        <button type="button" @click="showAddModal = false" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-650 rounded-xl font-bold text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-xl font-bold text-xs transition shadow-md shadow-green-550/10">
                            Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Data Modal -->
        <div x-show="showEditModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4" style="display: none;">
            <div class="bg-white border border-slate-100 rounded-3xl w-full max-w-md overflow-hidden shadow-2xl animate-in fade-in duration-200">
                <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-800">Edit Baris Data</h2>
                    <button @click="showEditModal = false" class="p-1.5 hover:bg-slate-50 text-slate-400 rounded-lg transition">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form :action="'{{ url('/dashboard/automation/mock-sheets/' . $sheet->id . '/update-row') }}/' + editRowId" method="POST" class="p-6">
                    @csrf
                    @method('PUT')
                    <!-- Dynamic fields -->
                    <template x-for="header in editableHeaders" :key="header">
                        <div class="mb-4">
                            <label class="block text-[10px] font-bold text-slate-450 uppercase mb-1.5 tracking-wider" x-text="header"></label>
                            <input type="text" :name="header" x-model="editRowData[header]" required 
                                   class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:border-green-500 transition shadow-inner">
                        </div>
                    </template>

                    <!-- Status -->
                    <div class="mb-6">
                        <label class="block text-[10px] font-bold text-slate-450 uppercase mb-1.5 tracking-wider">Status</label>
                        <select name="status" x-model="editRowData.status" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:border-green-500 transition">
                            <option value="Baru">Baru</option>
                            <option value="Diproses">Diproses</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Batal">Batal</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-50">
                        <button type="button" @click="showEditModal = false" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-650 rounded-xl font-bold text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-xl font-bold text-xs transition shadow-md shadow-green-550/10">
                            Perbarui Data
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('sheetDetailComponent', () => ({
        searchQuery: '',
        filterStatus: '',
        filterDate: '',
        selectedRows: [],
        showAddModal: false,
        showEditModal: false,
        editRowId: null,
        editRowData: {},
        allRows: @json($rows),
        editableHeaders: @json($editableHeaders),
        headers: @json($headers),
        exportOpen: false,

        get filteredRows() {
            return this.allRows.filter(row => {
                let matchesSearch = true;
                if (this.searchQuery) {
                    const query = this.searchQuery.toLowerCase();
                    matchesSearch = Object.keys(row).some(key => {
                        if (key === 'id') return false;
                        return String(row[key] || '').toLowerCase().includes(query);
                    });
                }

                let matchesStatus = true;
                if (this.filterStatus) {
                    matchesStatus = (row.status || 'Baru').toLowerCase() === this.filterStatus.toLowerCase();
                }

                let matchesDate = true;
                if (this.filterDate) {
                    const dateStr = (row.timestamp || '').split(' ')[0];
                    matchesDate = dateStr === this.filterDate;
                }

                return matchesSearch && matchesStatus && matchesDate;
            });
        },

        toggleSelectAll() {
            if (this.selectedRows.length === this.filteredRows.length) {
                this.selectedRows = [];
            } else {
                this.selectedRows = this.filteredRows.map(r => r.id);
            }
        },

        openEditModal(row) {
            this.editRowId = row.id;
            this.editRowData = { ...row };
            this.editRowData.status = row.status || row.Status || 'Baru';
            this.showEditModal = true;
        }
    }));
});

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
