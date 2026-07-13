@extends('layouts.admin')

@section('title', 'Founding Partner CRM')

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Header Page -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="font-extrabold text-slate-800">Founding Partner CRM</h4>
            <p class="text-xs text-muted">Kelola pengajuan kemitraan strategis, jadwal meeting, dan catatan internal mitra NexaBot.</p>
        </div>
        <div class="d-flex gap-2">
            <!-- Export dropdown -->
            <div class="dropdown">
                <button class="btn btn-outline-slate dropdown-toggle text-xs font-bold py-2 px-3 d-flex align-items-center gap-1.5" type="button" id="exportMenu" data-bs-toggle="dropdown" aria-expanded="false">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    Export Data
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="exportMenu">
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.founding-partners.export', 'excel') }}">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-success"></i>
                            Export Excel (CSV)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.founding-partners.export', 'csv') }}">
                            <i data-lucide="file-text" class="w-4 h-4 text-primary"></i>
                            Export Plain CSV
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.founding-partners.export', 'pdf') }}" target="_blank">
                            <i data-lucide="printer" class="w-4 h-4 text-danger"></i>
                            Cetak Laporan (PDF)
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Stats Cards Grid -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-2">
            <div class="card border-0 glass-panel shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-slate-100 text-slate-600">
                            <i data-lucide="users" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total</span>
                    </div>
                    <h3 class="font-extrabold text-slate-800">{{ $stats['total'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card border-0 glass-panel shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-warning bg-opacity-10 text-warning">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Waiting</span>
                    </div>
                    <h3 class="font-extrabold text-slate-800">{{ $stats['waiting'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card border-0 glass-panel shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-info bg-opacity-10 text-info">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Review</span>
                    </div>
                    <h3 class="font-extrabold text-slate-800">{{ $stats['review'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card border-0 glass-panel shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-primary bg-opacity-10 text-primary">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Meeting</span>
                    </div>
                    <h3 class="font-extrabold text-slate-800">{{ $stats['meeting'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card border-0 glass-panel shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-success bg-opacity-10 text-success">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Approved</span>
                    </div>
                    <h3 class="font-extrabold text-slate-800">{{ $stats['approved'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card border-0 glass-panel shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-danger bg-opacity-10 text-danger">
                            <i data-lucide="x-circle" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Rejected</span>
                    </div>
                    <h3 class="font-extrabold text-slate-800">{{ $stats['rejected'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="card border-0 glass-panel shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('admin.founding-partners.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text border-end-0 bg-transparent text-slate-400"><i data-lucide="search" class="w-4 h-4"></i></span>
                        <input type="text" class="form-control border-start-0 text-xs py-2" name="search" value="{{ request('search') }}" placeholder="Cari Perusahaan, PIC, Email, WhatsApp...">
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <select class="form-select text-xs py-2" name="status">
                        <option value="">Semua Status</option>
                        <option value="Waiting" {{ request('status') === 'Waiting' ? 'selected' : '' }}>Waiting</option>
                        <option value="Review" {{ request('status') === 'Review' ? 'selected' : '' }}>Review</option>
                        <option value="Meeting" {{ request('status') === 'Meeting' ? 'selected' : '' }}>Meeting</option>
                        <option value="Approved" {{ request('status') === 'Approved' ? 'selected' : '' }}>Approved</option>
                        <option value="Rejected" {{ request('status') === 'Rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-emerald text-xs font-bold py-2 flex-grow-1">Filter</button>
                    @if(request('search') || request('status'))
                        <a href="{{ route('admin.founding-partners.index') }}" class="btn btn-outline-slate text-xs font-bold py-2 px-3 d-flex align-items-center justify-content-center">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="card border-0 glass-panel shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="min-width: 900px;">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 px-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Perusahaan / PIC</th>
                            <th class="py-3 px-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Kontak</th>
                            <th class="py-3 px-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-center">CS & Leads / Hari</th>
                            <th class="py-3 px-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-center">Status</th>
                            <th class="py-3 px-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Catatan Internal</th>
                            <th class="py-3 px-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($partners as $partner)
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="relative shrink-0">
                                            @if($partner->logo)
                                                <img src="{{ asset('storage/' . $partner->logo) }}" class="w-10 h-10 rounded-xl object-cover border border-slate-100" alt="Logo">
                                            @else
                                                <span class="w-10 h-10 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 font-extrabold text-sm border border-emerald-500/10">
                                                    {{ strtoupper(substr($partner->company_name, 0, 2)) }}
                                                </span>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">{{ $partner->company_name }}</p>
                                            <p class="text-[10px] text-muted">{{ $partner->pic_name }} ({{ $partner->pic_position ?? 'PIC' }})</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <p class="text-xs font-semibold text-slate-700">{{ $partner->email }}</p>
                                    <p class="text-[10px] text-muted">{{ $partner->whatsapp }}</p>
                                    @if($partner->website)
                                        <a href="{{ $partner->website }}" target="_blank" class="text-[10px] text-emerald-600 font-bold d-flex align-items-center gap-0.5 mt-0.5">
                                            <i data-lucide="globe" class="w-3 h-3"></i> Website
                                        </a>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="badge bg-slate-100 text-slate-700 text-[10px] font-bold px-2.5 py-1.5 rounded-pill"><i data-lucide="headphones" class="w-3 h-3 inline-block align-middle me-1"></i>{{ $partner->cs_count }} CS</span>
                                    <span class="badge bg-emerald-500/10 text-emerald-600 text-[10px] font-bold px-2.5 py-1.5 rounded-pill ms-1"><i data-lucide="trending-up" class="w-3 h-3 inline-block align-middle me-1"></i>{{ $partner->leads_per_day }} Leads</span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if($partner->status === 'Waiting')
                                        <span class="badge bg-warning bg-opacity-10 text-warning px-2.5 py-1.5 rounded-xl text-[10px] font-extrabold tracking-wider">WAITING</span>
                                    @elseif($partner->status === 'Review')
                                        <span class="badge bg-info bg-opacity-10 text-info px-2.5 py-1.5 rounded-xl text-[10px] font-extrabold tracking-wider">REVIEW</span>
                                    @elseif($partner->status === 'Meeting')
                                        <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1.5 rounded-xl text-[10px] font-extrabold tracking-wider">MEETING</span>
                                    @elseif($partner->status === 'Approved')
                                        <span class="badge bg-success bg-opacity-10 text-success px-2.5 py-1.5 rounded-xl text-[10px] font-extrabold tracking-wider">APPROVED</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger px-2.5 py-1.5 rounded-xl text-[10px] font-extrabold tracking-wider">REJECTED</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <p class="text-xs text-slate-650 max-w-[200px] truncate">{{ $partner->notes_count }} Catatan Internal</p>
                                    <span class="text-[9px] text-muted">Submit: {{ $partner->created_at->diffForHumans() }}</span>
                                </td>
                                <td class="py-3 px-3 text-end">
                                    <div class="d-inline-flex gap-1.5">
                                        <button onclick="openDetailModal({{ $partner->id }})" class="btn btn-emerald text-[10px] font-bold py-1.5 px-2.5 d-flex align-items-center gap-1">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i> Details
                                        </button>
                                        @can('partner.delete')
                                            <button onclick="deletePartner({{ $partner->id }})" class="btn btn-outline-slate text-[10px] font-bold py-1.5 px-2.5 text-danger border-danger-subtle hover:bg-danger-subtle d-flex align-items-center justify-content-center">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-5 text-center text-slate-400">
                                    <div class="py-4">
                                        <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                        <p class="text-xs font-semibold">Tidak Ada Data Pengajuan Founding Partner</p>
                                        <p class="text-[10px] text-muted">Sesuaikan keyword pencarian Anda atau filter status.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($partners->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 bg-light">
                    {{ $partners->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('modals')
<!-- DYNAMIC DETAIL MODAL -->
<div class="modal fade" id="partnerDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content glass-panel border border-emerald-500 border-opacity-10 rounded-3xl" style="background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(20px);">
            <!-- Modal Header -->
            <div class="modal-header border-bottom border-slate-100 px-4 py-3 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <span id="modal-logo-fallback" class="w-12 h-12 rounded-2xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 font-black text-lg border border-emerald-500/10">
                        CO
                    </span>
                    <div>
                        <h5 class="modal-title font-extrabold text-slate-800" id="modal-company-name">PT Loading...</h5>
                        <p class="text-[10px] text-muted" id="modal-pic-sub">Loading PIC...</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span id="modal-status-badge" class="badge px-3 py-2 rounded-xl text-[10px] font-black tracking-widest uppercase">WAITING</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-4">
                <div class="row g-4">
                    <!-- Left Column: Details & Profile Info -->
                    <div class="col-12 col-lg-7">
                        <h6 class="font-extrabold text-xs text-slate-400 uppercase tracking-widest mb-3">Informasi Profil Mitra</h6>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase mb-1">Jumlah Customer Service</p>
                                    <h4 class="font-extrabold text-slate-700 mb-0 d-flex align-items-center gap-1.5">
                                        <i data-lucide="headphones" class="w-4 h-4 text-emerald-500"></i>
                                        <span id="modal-cs-count">0</span> Orang
                                    </h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase mb-1">Estimasi Leads / Hari</p>
                                    <h4 class="font-extrabold text-slate-700 mb-0 d-flex align-items-center gap-1.5">
                                        <i data-lucide="trending-up" class="w-4 h-4 text-indigo-500"></i>
                                        <span id="modal-leads-count">0</span> Leads
                                    </h4>
                                </div>
                            </div>
                        </div>

                        <!-- Technical obstacles -->
                        <div class="mb-3">
                            <label class="form-label font-bold text-xs text-slate-500 mb-1">Kendala Operasional / AI Saat Ini</label>
                            <div class="p-3 rounded-2xl bg-danger bg-opacity-5 border border-danger border-opacity-10 text-xs text-slate-700 leading-relaxed whitespace-pre-wrap" id="modal-ai-obstacles">
                                Loading...
                            </div>
                        </div>

                        <!-- Joining reason -->
                        <div class="mb-4">
                            <label class="form-label font-bold text-xs text-slate-500 mb-1">Alasan Bergabung / Kebutuhan Integrasi</label>
                            <div class="p-3 rounded-2xl bg-primary bg-opacity-5 border border-primary border-opacity-10 text-xs text-slate-700 leading-relaxed whitespace-pre-wrap" id="modal-joining-reason">
                                Loading...
                            </div>
                        </div>

                        <!-- Contact Grid -->
                        <h6 class="font-extrabold text-xs text-slate-400 uppercase tracking-widest mb-3">Informasi Kontak</h6>
                        <div class="card border-slate-100 rounded-2xl bg-slate-50 shadow-none mb-3">
                            <div class="card-body p-3 space-y-2.5">
                                <div class="d-flex align-items-center gap-3">
                                    <i data-lucide="mail" class="w-4 h-4 text-slate-400 shrink-0"></i>
                                    <div>
                                        <p class="text-[9px] text-muted uppercase font-bold mb-0.5">Email Profesional</p>
                                        <a href="#" id="modal-email-link" class="text-xs font-bold text-slate-800 hover:text-emerald-600">Loading...</a>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3 border-top border-slate-150 pt-2.5">
                                    <i data-lucide="message-square" class="w-4 h-4 text-slate-400 shrink-0"></i>
                                    <div>
                                        <p class="text-[9px] text-muted uppercase font-bold mb-0.5">WhatsApp / Phone</p>
                                        <a href="#" id="modal-whatsapp-link" target="_blank" class="text-xs font-bold text-slate-800 hover:text-emerald-600 d-flex align-items-center gap-1">
                                            <span id="modal-whatsapp-text">Loading...</span>
                                            <span class="badge bg-success text-[8px] font-black px-1.5 py-0.5 rounded-pill">Chat WA</span>
                                        </a>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3 border-top border-slate-150 pt-2.5">
                                    <i data-lucide="globe" class="w-4 h-4 text-slate-400 shrink-0"></i>
                                    <div>
                                        <p class="text-[9px] text-muted uppercase font-bold mb-0.5">Website Resmi</p>
                                        <a href="#" id="modal-website-link" target="_blank" class="text-xs font-bold text-slate-800 hover:text-emerald-600">Loading...</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Status Timeline, Meeting Scheduler, Notes -->
                    <div class="col-12 col-lg-5 border-start border-slate-100">
                        <!-- Status Timeline -->
                        <h6 class="font-extrabold text-xs text-slate-400 uppercase tracking-widest mb-3">Status Kemitraan</h6>
                        <div class="d-flex flex-wrap gap-1 mb-4 p-2 rounded-2xl bg-slate-50 border border-slate-100">
                            <button onclick="updateStatus('Waiting')" class="btn btn-outline-slate text-[10px] font-bold py-1 px-2.5 flex-grow-1" id="btn-status-Waiting">Waiting</button>
                            <button onclick="updateStatus('Review')" class="btn btn-outline-slate text-[10px] font-bold py-1 px-2.5 flex-grow-1" id="btn-status-Review">Review</button>
                            <button onclick="updateStatus('Meeting')" class="btn btn-outline-slate text-[10px] font-bold py-1 px-2.5 flex-grow-1" id="btn-status-Meeting">Meeting</button>
                            <button onclick="updateStatus('Approved')" class="btn btn-outline-slate text-[10px] font-bold py-1 px-2.5 flex-grow-1 text-success border-success-subtle" id="btn-status-Approved">Approve</button>
                            <button onclick="updateStatus('Rejected')" class="btn btn-outline-slate text-[10px] font-bold py-1 px-2.5 flex-grow-1 text-danger border-danger-subtle" id="btn-status-Rejected">Reject</button>
                        </div>

                        <!-- Meeting Scheduler -->
                        <div class="card border-slate-100 rounded-2xl shadow-none mb-4" id="meeting-section">
                            <div class="card-header bg-slate-50 bg-opacity-70 border-bottom border-slate-100 p-3">
                                <h6 class="font-extrabold text-xs text-slate-700 mb-0 d-flex align-items-center gap-1.5">
                                    <i data-lucide="calendar-check" class="w-4 h-4 text-emerald-500"></i>
                                    Jadwal Meeting Kelayakan
                                </h6>
                            </div>
                            <div class="card-body p-3">
                                <div id="meeting-scheduled-view" class="d-none mb-2">
                                    <div class="p-3 rounded-2xl bg-emerald-500 bg-opacity-5 border border-emerald-500 border-opacity-10 mb-3">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="badge bg-emerald-500 text-white text-[8px] font-black px-2 py-0.5 rounded">MEETING SCHEDULED</span>
                                            <span class="text-[10px] text-slate-400 font-bold" id="scheduled-meeting-status">Scheduled</span>
                                        </div>
                                        <p class="text-xs font-bold text-slate-800 mb-1" id="scheduled-meeting-time-desc">Kamis, 12 Juni 2026 pukul 14:00 WIB</p>
                                        <p class="text-[10px] text-muted mb-2">Google Meet: <a href="#" target="_blank" id="scheduled-meeting-link" class="text-emerald-600 font-bold">Gabung Sekarang <i data-lucide="external-link" class="w-3 h-3 inline-block"></i></a></p>
                                        <p class="text-[10px] text-slate-650 bg-white p-2 rounded-xl border border-slate-100" id="scheduled-meeting-notes">Catatan: Diskusi kelayakan.</p>
                                    </div>
                                    <button onclick="toggleMeetingForm(true)" class="btn btn-outline-slate text-[10px] font-bold py-1.5 w-100">Reschedule Meeting</button>
                                </div>
                                <form id="meeting-form" onsubmit="submitMeetingForm(event)">
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label text-[10px] font-bold text-slate-500 mb-0.5">Tanggal</label>
                                            <input type="date" class="form-control text-xs" id="meeting_date" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label text-[10px] font-bold text-slate-500 mb-0.5">Waktu</label>
                                            <input type="time" class="form-control text-xs" id="meeting_time" required>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label text-[10px] font-bold text-slate-500 mb-0.5">Link Google Meet / Lokasi</label>
                                        <input type="text" class="form-control text-xs" id="meeting_location" required placeholder="https://meet.google.com/xxx-xxxx-xxx">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-[10px] font-bold text-slate-500 mb-0.5">Catatan Meeting</label>
                                        <textarea class="form-control text-xs" id="meeting_notes" rows="2" placeholder="Tulis agenda rapat kelayakan..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-emerald text-xs font-bold py-2 w-100">Jadwalkan & Set Status Meeting</button>
                                    <button type="button" id="btn-cancel-reschedule" onclick="toggleMeetingForm(false)" class="btn btn-outline-slate text-[10px] font-bold py-1.5 w-100 mt-1 d-none">Batal</button>
                                </form>
                            </div>
                        </div>

                        <!-- Internal Notes System -->
                        <h6 class="font-extrabold text-xs text-slate-400 uppercase tracking-widest mb-3">Catatan Internal Admin</h6>
                        <div class="card border-slate-100 rounded-2xl shadow-none">
                            <div class="card-body p-3">
                                <!-- Add Note Form -->
                                <form onsubmit="submitNoteForm(event)" class="mb-3">
                                    <div class="input-group">
                                        <textarea class="form-control text-xs py-2" id="note_content" required placeholder="Tulis catatan internal untuk pengajuan ini..." rows="2" style="border-radius: 0.75rem 0.75rem 0 0 !important;"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-emerald text-xs font-bold py-2 w-100" style="border-radius: 0 0 0.75rem 0.75rem !important;">Tambah Catatan</button>
                                </form>

                                <!-- Notes Feed -->
                                <div id="notes-container" class="space-y-2.5 max-h-60 overflow-y-auto pr-1">
                                    <!-- Dynamic note cards list -->
                                    <p class="text-xs text-center text-slate-400 my-4" id="no-notes-placeholder">Belum ada catatan internal.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Note -->
<div class="modal fade" id="editNoteModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-panel border border-emerald-500 border-opacity-10 rounded-2xl" style="background: #ffffff;">
            <div class="modal-header border-bottom border-slate-100 p-3">
                <h6 class="modal-title font-extrabold text-slate-700" id="editNoteModalLabel">Edit Catatan Internal</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <form id="edit-note-form" onsubmit="submitEditNoteForm(event)">
                    <input type="hidden" id="edit_note_id">
                    <div class="mb-3">
                        <textarea class="form-control text-xs" id="edit_note_content" rows="4" required></textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-slate text-xs font-bold py-2 px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-emerald text-xs font-bold py-2 px-4">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let currentPartnerId = null;
    let detailModalInstance = null;
    let editNoteModalInstance = null;
    const currentUserId = {{ Auth::id() }};

    document.addEventListener("DOMContentLoaded", () => {
        detailModalInstance = new bootstrap.Modal(document.getElementById('partnerDetailModal'));
        editNoteModalInstance = new bootstrap.Modal(document.getElementById('editNoteModal'));
    });

    // Toast Alert Helper
    function showToast(message, type = 'success') {
        const toastContainer = document.getElementById('toast-container');
        if (!toastContainer) {
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.style.position = 'fixed';
            container.style.top = '24px';
            container.style.right = '24px';
            container.style.zIndex = '9999';
            container.style.display = 'flex';
            container.style.flexDirection = 'column';
            container.style.gap = '12px';
            document.body.appendChild(container);
        }
        
        const toast = document.createElement('div');
        toast.className = `glass-panel animate-fadeIn p-3 rounded-2xl shadow-lg border d-flex align-items-center gap-2`;
        toast.style.background = type === 'success' ? 'rgba(22, 163, 74, 0.95)' : 'rgba(225, 29, 72, 0.95)';
        toast.style.color = '#ffffff';
        toast.style.borderColor = type === 'success' ? '#16a34a' : '#e11d48';
        toast.style.minWidth = '280px';
        toast.style.backdropFilter = 'blur(12px)';
        toast.style.borderWidth = '1px';
        
        const icon = type === 'success' 
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-alert-circle"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>';
        
        toast.innerHTML = `
            ${icon}
            <span class="text-xs font-semibold">${message}</span>
        `;
        
        document.getElementById('toast-container').appendChild(toast);
        
        setTimeout(() => {
            toast.style.transition = 'all 0.5s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px)';
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }

    // Open detail modal with AJAX data
    function openDetailModal(partnerId) {
        currentPartnerId = partnerId;
        
        // Reset form
        document.getElementById('meeting-form').reset();
        document.getElementById('note_content').value = '';

        // Fetch detail data
        fetch(`/admin/founding-partners/${partnerId}/details`)
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    const data = res.data;

                    // Fill basic details
                    document.getElementById('modal-company-name').textContent = data.company_name;
                    document.getElementById('modal-pic-sub').textContent = `${data.pic_name} (${data.pic_position || 'PIC'})`;
                    
                    // Logo Fallback
                    const logoFallback = document.getElementById('modal-logo-fallback');
                    logoFallback.textContent = data.company_name.substring(0, 2).toUpperCase();

                    // Status Badge styling
                    const badge = document.getElementById('modal-status-badge');
                    badge.textContent = data.status;
                    badge.className = 'badge px-3 py-2 rounded-xl text-[10px] font-black tracking-widest uppercase ';
                    if (data.status === 'Waiting') badge.classList.add('bg-warning', 'bg-opacity-10', 'text-warning');
                    else if (data.status === 'Review') badge.classList.add('bg-info', 'bg-opacity-10', 'text-info');
                    else if (data.status === 'Meeting') badge.classList.add('bg-primary', 'bg-opacity-10', 'text-primary');
                    else if (data.status === 'Approved') badge.classList.add('bg-success', 'bg-opacity-10', 'text-success');
                    else badge.classList.add('bg-danger', 'bg-opacity-10', 'text-danger');

                    // CS & Leads count
                    document.getElementById('modal-cs-count').textContent = data.cs_count;
                    document.getElementById('modal-leads-count').textContent = data.leads_per_day;

                    // Obstacles and Reason
                    document.getElementById('modal-ai-obstacles').textContent = data.current_ai_obstacles || 'Tidak ada kendala yang dicatat.';
                    document.getElementById('modal-joining-reason').textContent = data.joining_reason || 'Tidak ada alasan khusus yang dicatat.';

                    // Contacts links
                    document.getElementById('modal-email-link').href = `mailto:${data.email}`;
                    document.getElementById('modal-email-link').textContent = data.email;

                    document.getElementById('modal-whatsapp-text').textContent = data.whatsapp;
                    document.getElementById('modal-whatsapp-link').href = `https://wa.me/${data.whatsapp.replace(/[^0-9]/g, '')}`;

                    if (data.website) {
                        document.getElementById('modal-website-link').href = data.website;
                        document.getElementById('modal-website-link').textContent = data.website;
                        document.getElementById('modal-website-link').closest('.d-flex').style.display = 'flex';
                    } else {
                        document.getElementById('modal-website-link').closest('.d-flex').style.display = 'none';
                    }

                    // Highlight Active Status Option
                    document.querySelectorAll('[id^="btn-status-"]').forEach(btn => {
                        btn.className = btn.className.replace('btn-emerald text-white', 'btn-outline-slate');
                    });
                    const activeBtn = document.getElementById(`btn-status-${data.status}`);
                    if (activeBtn) {
                        activeBtn.className = activeBtn.className.replace('btn-outline-slate', 'btn-emerald text-white');
                    }

                    // Handle Meeting section
                    if (data.status === 'Meeting' && data.meeting_date) {
                        document.getElementById('meeting-scheduled-view').classList.remove('d-none');
                        document.getElementById('meeting-form').classList.add('d-none');
                        
                        // Parse date
                        const mDate = new Date(data.meeting_date);
                        const dateFormatted = mDate.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                        document.getElementById('scheduled-meeting-time-desc').textContent = `${dateFormatted} pukul ${data.meeting_time.substring(0, 5)} WIB`;
                        document.getElementById('scheduled-meeting-link').href = data.meeting_location;
                        document.getElementById('scheduled-meeting-notes').textContent = `Agenda: ${data.meeting_notes || 'Diskusi Kelayakan.'}`;
                        document.getElementById('scheduled-meeting-status').textContent = data.meeting_status || 'Scheduled';
                    } else {
                        document.getElementById('meeting-scheduled-view').classList.add('d-none');
                        document.getElementById('meeting-form').classList.remove('d-none');
                        document.getElementById('btn-cancel-reschedule').classList.add('d-none');
                    }

                    // Render Notes
                    renderNotesList(data.notes);

                    // Show Modal
                    detailModalInstance.show();
                } else {
                    showToast(res.message || 'Gagal memuat detail data.', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Terjadi kesalahan koneksi server.', 'error');
            });
    }

    // Toggle meeting scheduler form inside modal
    function toggleMeetingForm(showForm) {
        if (showForm) {
            document.getElementById('meeting-scheduled-view').classList.add('d-none');
            document.getElementById('meeting-form').classList.remove('d-none');
            document.getElementById('btn-cancel-reschedule').classList.remove('d-none');
        } else {
            document.getElementById('meeting-scheduled-view').classList.remove('d-none');
            document.getElementById('meeting-form').classList.add('d-none');
        }
    }

    // Update Status Action
    function updateStatus(newStatus) {
        if (!currentPartnerId) return;

        fetch(`/admin/founding-partners/${currentPartnerId}/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ status: newStatus })
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                
                // Update state in modal badge
                const badge = document.getElementById('modal-status-badge');
                badge.textContent = newStatus;
                badge.className = 'badge px-3 py-2 rounded-xl text-[10px] font-black tracking-widest uppercase ';
                if (newStatus === 'Waiting') badge.classList.add('bg-warning', 'bg-opacity-10', 'text-warning');
                else if (newStatus === 'Review') badge.classList.add('bg-info', 'bg-opacity-10', 'text-info');
                else if (newStatus === 'Meeting') badge.classList.add('bg-primary', 'bg-opacity-10', 'text-primary');
                else if (newStatus === 'Approved') badge.classList.add('bg-success', 'bg-opacity-10', 'text-success');
                else badge.classList.add('bg-danger', 'bg-opacity-10', 'text-danger');

                // Update active status buttons
                document.querySelectorAll('[id^="btn-status-"]').forEach(btn => {
                    btn.className = btn.className.replace('btn-emerald text-white', 'btn-outline-slate');
                });
                const activeBtn = document.getElementById(`btn-status-${newStatus}`);
                if (activeBtn) {
                    activeBtn.className = activeBtn.className.replace('btn-outline-slate', 'btn-emerald text-white');
                }

                // If not meeting, hide meeting card and show empty form
                if (newStatus !== 'Meeting') {
                    document.getElementById('meeting-scheduled-view').classList.add('d-none');
                    document.getElementById('meeting-form').classList.remove('d-none');
                    document.getElementById('btn-cancel-reschedule').classList.add('d-none');
                }

                // Refresh notes feed as status change adds auto note
                fetch(`/admin/founding-partners/${currentPartnerId}/details`)
                    .then(r => r.json())
                    .then(r => {
                        if (r.success) renderNotesList(r.data.notes);
                    });
            } else {
                showToast(res.message || 'Gagal merubah status.', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Gagal terhubung ke server.', 'error');
        });
    }

    // Submit meeting schedule form
    function submitMeetingForm(event) {
        event.preventDefault();
        if (!currentPartnerId) return;

        const payload = {
            meeting_date: document.getElementById('meeting_date').value,
            meeting_time: document.getElementById('meeting_time').value,
            meeting_location: document.getElementById('meeting_location').value,
            meeting_notes: document.getElementById('meeting_notes').value
        };

        fetch(`/admin/founding-partners/${currentPartnerId}/schedule`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                
                // Refresh modal data
                openDetailModal(currentPartnerId);
            } else {
                showToast(res.message || 'Gagal menjadwalkan meeting.', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Terjadi kesalahan koneksi server.', 'error');
        });
    }

    // Render Notes Feed in modal
    function renderNotesList(notes) {
        const container = document.getElementById('notes-container');
        container.innerHTML = '';

        if (!notes || notes.length === 0) {
            container.innerHTML = '<p class="text-xs text-center text-slate-400 my-4" id="no-notes-placeholder">Belum ada catatan internal.</p>';
            return;
        }

        notes.forEach(note => {
            const isMyNote = note.user_id === currentUserId;
            
            // Format Date
            const nDate = new Date(note.created_at);
            const dateFormatted = nDate.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

            const card = document.createElement('div');
            card.className = 'p-3 rounded-2xl bg-slate-50 border border-slate-100 position-relative group-note';
            card.id = `note-card-${note.id}`;

            let actionButtons = '';
            if (isMyNote) {
                actionButtons = `
                    <div class="position-absolute top-3 end-3 d-flex gap-1">
                        <button onclick="openEditNoteModal(${note.id}, \`${note.note.replace(/"/g, '&quot;').replace(/'/g, "\\'")}\`)" class="text-slate-400 hover:text-emerald-600 transition" style="padding: 2px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="lucide lucide-pencil"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        </button>
                        <button onclick="deleteNote(${note.id})" class="text-slate-400 hover:text-danger transition" style="padding: 2px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="lucide lucide-trash-2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                        </button>
                    </div>
                `;
            }

            // Detect if system note
            const isSystem = note.note.startsWith('System log:');

            card.innerHTML = `
                ${actionButtons}
                <div class="d-flex align-items-center gap-2 mb-1.5">
                    <span class="text-[10px] font-bold ${isSystem ? 'text-indigo-650' : 'text-slate-700'}">${note.user ? note.user.name : 'System'}</span>
                    <span class="text-[9px] text-muted">${dateFormatted}</span>
                </div>
                <p class="text-xs text-slate-700 leading-relaxed mb-0 whitespace-pre-wrap ${isSystem ? 'fst-italic text-slate-500' : ''}">${note.note}</p>
            `;
            container.appendChild(card);
        });
    }

    // Submit note form
    function submitNoteForm(event) {
        event.preventDefault();
        if (!currentPartnerId) return;

        const noteContent = document.getElementById('note_content').value;

        fetch(`/admin/founding-partners/${currentPartnerId}/notes`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ note: noteContent })
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                document.getElementById('note_content').value = '';
                
                // Fetch notes again to update
                fetch(`/admin/founding-partners/${currentPartnerId}/details`)
                    .then(r => r.json())
                    .then(r => {
                        if (r.success) renderNotesList(r.data.notes);
                    });
            } else {
                showToast(res.message || 'Gagal menambahkan catatan.', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Terjadi kesalahan koneksi server.', 'error');
        });
    }

    // Open Edit Note Modal
    function openEditNoteModal(noteId, noteContent) {
        document.getElementById('edit_note_id').value = noteId;
        document.getElementById('edit_note_content').value = noteContent;
        editNoteModalInstance.show();
    }

    // Submit Edit Note Form
    function submitEditNoteForm(event) {
        event.preventDefault();
        const noteId = document.getElementById('edit_note_id').value;
        const noteContent = document.getElementById('edit_note_content').value;

        fetch(`/admin/founding-partners/notes/${noteId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ note: noteContent })
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                editNoteModalInstance.hide();
                
                // Refresh detail modal note
                if (currentPartnerId) {
                    fetch(`/admin/founding-partners/${currentPartnerId}/details`)
                        .then(r => r.json())
                        .then(r => {
                            if (r.success) renderNotesList(r.data.notes);
                        });
                }
            } else {
                showToast(res.message || 'Gagal menyimpan catatan.', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Gagal menyimpan catatan.', 'error');
        });
    }

    // Delete note
    function deleteNote(noteId) {
        if (!confirm('Apakah Anda yakin ingin menghapus catatan internal ini?')) return;

        fetch(`/admin/founding-partners/notes/${noteId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                
                // Refresh notes feed
                if (currentPartnerId) {
                    fetch(`/admin/founding-partners/${currentPartnerId}/details`)
                        .then(r => r.json())
                        .then(r => {
                            if (r.success) renderNotesList(r.data.notes);
                        });
                }
            } else {
                showToast(res.message || 'Gagal menghapus catatan.', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Terjadi kesalahan koneksi server.', 'error');
        });
    }

    // Delete Partner Request
    function deletePartner(partnerId) {
        if (!confirm('Apakah Anda yakin ingin menghapus seluruh data pengajuan Founding Partner ini secara permanen?')) return;

        fetch(`/admin/founding-partners/${partnerId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                // Reload page to reflect deletions
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(res.message || 'Gagal menghapus pengajuan.', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Terjadi kesalahan koneksi server.', 'error');
        });
    }
</script>
@endsection
