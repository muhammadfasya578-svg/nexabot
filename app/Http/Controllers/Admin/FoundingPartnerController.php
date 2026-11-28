<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoundingPartnerRequest;
use App\Models\FoundingPartnerNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FoundingPartnerController extends Controller
{
    /**
     * Display the founding partner dashboard with stats, filter, and search.
     */
    public function index(Request $request)
    {
        $query = FoundingPartnerRequest::withCount('notes');

        // Search functionality
        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('whatsapp', 'like', "%{$search}%");
            });
        }

        // Status Filter
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $partners = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // Calculate Stats
        $stats = [
            'total' => FoundingPartnerRequest::count(),
            'waiting' => FoundingPartnerRequest::where('status', 'Waiting')->count(),
            'review' => FoundingPartnerRequest::where('status', 'Review')->count(),
            'meeting' => FoundingPartnerRequest::where('status', 'Meeting')->count(),
            'approved' => FoundingPartnerRequest::where('status', 'Approved')->count(),
            'rejected' => FoundingPartnerRequest::where('status', 'Rejected')->count(),
        ];

        return view('admin.founding-partners.index', compact('partners', 'stats'));
    }

    /**
     * Get JSON details of a single request including notes and timeline.
     */
    public function details(FoundingPartnerRequest $requestModel)
    {
        $requestModel->load(['notes.user']);
        
        return response()->json([
            'success' => true,
            'data' => $requestModel
        ]);
    }

    /**
     * Update the status of a request.
     */
    public function updateStatus(Request $request, FoundingPartnerRequest $requestModel)
    {
        $validated = $request->validate([
            'status' => 'required|in:Waiting,Review,Meeting,Approved,Rejected',
        ]);

        $oldStatus = $requestModel->status;
        $requestModel->update([
            'status' => $validated['status']
        ]);

        // Add an auto note for status change
        $requestModel->notes()->create([
            'user_id' => Auth::id(),
            'note' => 'System log: Status updated to ' . $validated['status'] . '.'
        ]);

        \App\Services\AuditLogger::logSystem('Update Status Founding Partner #' . $requestModel->id, 'admin_partner', [
            'request_id' => $requestModel->id,
            'old' => ['status' => $oldStatus],
            'new' => ['status' => $validated['status']],
        ], Auth::guard('admin')->id());

        return response()->json([
            'success' => true,
            'message' => 'Status changed successfully to ' . $validated['status'],
            'data' => $requestModel
        ]);
    }

    /**
     * Schedule a meeting.
     */
    public function scheduleMeeting(Request $request, FoundingPartnerRequest $requestModel)
    {
        $validated = $request->validate([
            'meeting_date' => 'required|date',
            'meeting_time' => 'required',
            'meeting_location' => 'required|string|max:255',
            'meeting_notes' => 'nullable|string',
        ]);

        $requestModel->update([
            'status' => 'Meeting',
            'meeting_date' => $validated['meeting_date'],
            'meeting_time' => $validated['meeting_time'],
            'meeting_location' => $validated['meeting_location'],
            'meeting_notes' => $validated['meeting_notes'],
            'meeting_status' => 'Scheduled'
        ]);

        // Add auto note
        $requestModel->notes()->create([
            'user_id' => Auth::id(),
            'note' => 'System log: Meeting scheduled on ' . $validated['meeting_date'] . ' at ' . $validated['meeting_time'] . ' - Location: ' . $validated['meeting_location']
        ]);

        \App\Services\AuditLogger::logSystem('Schedule Meeting Founding Partner #' . $requestModel->id, 'admin_partner', [
            'request_id' => $requestModel->id,
            'meeting_date' => $validated['meeting_date'],
            'meeting_time' => $validated['meeting_time'],
        ], Auth::guard('admin')->id());

        return response()->json([
            'success' => true,
            'message' => 'Meeting scheduled successfully.',
            'data' => $requestModel
        ]);
    }

    /**
     * Delete a request.
     */
    public function destroy(FoundingPartnerRequest $requestModel)
    {
        $requestId = $requestModel->id;
        $requestModel->delete();

        \App\Services\AuditLogger::logSystem('Hapus Founding Partner #' . $requestId, 'admin_partner', [
            'request_id' => $requestId,
        ], Auth::guard('admin')->id());

        return response()->json([
            'success' => true,
            'message' => 'Founding partner request deleted successfully.'
        ]);
    }

    /**
     * Export data to CSV or Print PDF.
     */
    public function export($format)
    {
        $records = FoundingPartnerRequest::orderBy('created_at', 'desc')->get();

        if ($format === 'csv' || $format === 'excel') {
            $filename = 'founding_partners_' . date('Ymd_His') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0'
            ];

            $callback = function () use ($records) {
                $file = fopen('php://output', 'w');
                // UTF-8 BOM
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                
                fputcsv($file, [
                    'ID', 'Nama Perusahaan', 'Nama PIC', 'Jabatan PIC', 'Email', 
                    'WhatsApp', 'Website', 'Jumlah CS', 'Leads per Hari', 
                    'Kendala AI', 'Alasan Bergabung', 'Status', 'Tanggal Meeting', 
                    'Waktu Meeting', 'Lokasi Meeting', 'Catatan Meeting', 'Tanggal Pengajuan'
                ]);

                foreach ($records as $row) {
                    fputcsv($file, [
                        $row->id,
                        $row->company_name,
                        $row->pic_name,
                        $row->pic_position,
                        $row->email,
                        $row->whatsapp,
                        $row->website,
                        $row->cs_count,
                        $row->leads_per_day,
                        $row->current_ai_obstacles,
                        $row->joining_reason,
                        $row->status,
                        $row->meeting_date ? \Carbon\Carbon::parse($row->meeting_date)->format('Y-m-d') : '',
                        $row->meeting_time,
                        $row->meeting_location,
                        $row->meeting_notes,
                        $row->created_at->format('Y-m-d H:i:s'),
                    ]);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        if ($format === 'pdf') {
            return view('admin.founding-partners.print', compact('records'));
        }

        return redirect()->back();
    }

    /**
     * Add a note.
     */
    public function addNote(Request $request, FoundingPartnerRequest $requestModel)
    {
        $validated = $request->validate([
            'note' => 'required|string',
        ]);

        $note = $requestModel->notes()->create([
            'user_id' => Auth::id(),
            'note' => $validated['note']
        ]);

        \App\Services\AuditLogger::logSystem('Tambah Catatan Founding Partner #' . $requestModel->id, 'admin_partner', [
            'request_id' => $requestModel->id,
            'note_id' => $note->id,
        ], Auth::guard('admin')->id());

        return response()->json([
            'success' => true,
            'message' => 'Note added successfully.',
            'data' => [
                'id' => $note->id,
                'note' => $note->note,
                'user_name' => Auth::user()->name,
                'created_at' => $note->created_at->format('d M Y H:i')
            ]
        ]);
    }

    /**
     * Update a note.
     */
    public function updateNote(Request $request, FoundingPartnerNote $note)
    {
        if ($note->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to edit this note.'
            ], 403);
        }

        $validated = $request->validate([
            'note' => 'required|string',
        ]);

        $note->update([
            'note' => $validated['note']
        ]);

        \App\Services\AuditLogger::logSystem('Update Catatan Founding Partner #' . $note->id, 'admin_partner', [
            'note_id' => $note->id,
        ], Auth::guard('admin')->id());

        return response()->json([
            'success' => true,
            'message' => 'Note updated successfully.',
            'data' => $note
        ]);
    }

    /**
     * Delete a note.
     */
    public function deleteNote(FoundingPartnerNote $note)
    {
        if ($note->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this note.'
            ], 403);
        }

        $noteId = $note->id;
        $note->delete();

        \App\Services\AuditLogger::logSystem('Hapus Catatan Founding Partner #' . $noteId, 'admin_partner', [
            'note_id' => $noteId,
        ], Auth::guard('admin')->id());

        return response()->json([
            'success' => true,
            'message' => 'Note deleted successfully.'
        ]);
    }

    /**
     * Store a public submission from the landing page.
     */
    public function storePublic(Request $request)
    {
        $validated = $request->validate([
            'partner_name' => 'required|string|max:255',
            'partner_company' => 'required|string|max:255',
            'partner_email' => 'required|email|max:255',
            'partner_whatsapp' => 'required|string|max:50',
            'partner_notes' => 'nullable|string',
        ]);

        $requestModel = FoundingPartnerRequest::create([
            'company_name' => $validated['partner_company'],
            'pic_name' => $validated['partner_name'],
            'email' => $validated['partner_email'],
            'whatsapp' => $validated['partner_whatsapp'],
            'joining_reason' => $validated['partner_notes'] ?? '-',
            'status' => 'Waiting',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih! Berkas pengajuan kemitraan Anda telah kami terima secara aman. Tim Solutions Architect NexaBot akan meninjau kelayakan berkas Anda dan menghubungi Anda via email atau WhatsApp dalam 1x24 jam.',
            'data' => $requestModel
        ]);
    }
}
