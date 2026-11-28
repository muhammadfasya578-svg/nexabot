<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TestimonialAdminController extends Controller
{
    public function index(Request $request): View
    {
        $query = Testimonial::latest();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('company', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        if ($request->filled('company')) {
            $query->where('company', 'like', '%' . $request->company . '%');
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $testimonials = $query->paginate(15)->withQueryString();

        $stats = [
            'total'    => Testimonial::count(),
            'waiting'  => Testimonial::where('status', 'waiting')->count(),
            'approved' => Testimonial::where('status', 'approved')->count(),
            'rejected' => Testimonial::where('status', 'rejected')->count(),
            'avg_rating' => round(Testimonial::where('status', 'approved')->avg('rating') ?? 0, 1),
        ];

        $companies = Testimonial::distinct()->orderBy('company')->pluck('company');

        return view('admin.testimonials.index', compact('testimonials', 'stats', 'companies'));
    }

    public function show(Testimonial $testimonial): View
    {
        return view('admin.testimonials.show', compact('testimonial'));
    }

    public function approve(Testimonial $testimonial): RedirectResponse
    {
        $oldStatus = $testimonial->status;
        $testimonial->update(['status' => 'approved', 'admin_notes' => null]);

        \App\Services\AuditLogger::logSystem('Approve Testimonial #' . $testimonial->id, 'admin_testimonial', [
            'testimonial_id' => $testimonial->id,
            'old' => ['status' => $oldStatus],
            'new' => ['status' => 'approved'],
        ], \Illuminate\Support\Facades\Auth::guard('admin')->id());

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', "Testimoni dari {$testimonial->name} telah diapprove dan akan ditampilkan di landing page.");
    }

    public function reject(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $testimonial->status;
        $testimonial->update([
            'status'      => 'rejected',
            'admin_notes' => $request->admin_notes,
        ]);

        \App\Services\AuditLogger::logSystem('Reject Testimonial #' . $testimonial->id, 'admin_testimonial', [
            'testimonial_id' => $testimonial->id,
            'old' => ['status' => $oldStatus],
            'new' => ['status' => 'rejected', 'admin_notes' => $request->admin_notes],
        ], \Illuminate\Support\Facades\Auth::guard('admin')->id());

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', "Testimoni dari {$testimonial->name} telah direject.");
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        // Delete uploaded files
        if ($testimonial->photo) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($testimonial->photo);
        }
        if ($testimonial->company_logo) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($testimonial->company_logo);
        }

        $testimonialId = $testimonial->id;
        $testimonialName = $testimonial->name;
        $testimonial->delete();

        \App\Services\AuditLogger::logSystem('Hapus Testimonial #' . $testimonialId, 'admin_testimonial', [
            'testimonial_id' => $testimonialId,
            'name' => $testimonialName,
        ], \Illuminate\Support\Facades\Auth::guard('admin')->id());

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', 'Testimoni berhasil dihapus.');
    }

    public function addNote(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $request->validate([
            'admin_notes' => ['required', 'string', 'max:1000'],
        ]);

        $testimonial->update(['admin_notes' => $request->admin_notes]);

        \App\Services\AuditLogger::logSystem('Tambah Catatan Testimonial #' . $testimonial->id, 'admin_testimonial', [
            'testimonial_id' => $testimonial->id,
            'admin_notes' => $request->admin_notes,
        ], \Illuminate\Support\Facades\Auth::guard('admin')->id());

        return redirect()
            ->back()
            ->with('success', 'Catatan admin berhasil disimpan.');
    }

    public function export(Request $request): StreamedResponse
    {
        $format = $request->query('format', 'csv');
        $status = $request->query('status');

        $query = Testimonial::latest();
        if ($status) {
            $query->where('status', $status);
        }

        $testimonials = $query->get();

        $headers = ['ID', 'Nama', 'Jabatan', 'Perusahaan', 'Rating', 'Status', 'Testimoni', 'Catatan Admin', 'Tanggal'];

        if ($format === 'excel') {
            $filename = 'testimonials_' . now()->format('Ymd_His') . '.xls';
            $contentType = 'application/vnd.ms-excel';
        } else {
            $filename = 'testimonials_' . now()->format('Ymd_His') . '.csv';
            $contentType = 'text/csv';
        }

        $callback = function () use ($testimonials, $headers, $format) {
            $handle = fopen('php://output', 'w');

            if ($format === 'excel') {
                // BOM for Excel UTF-8
                fputs($handle, "\xEF\xBB\xBF");
            }

            fputcsv($handle, $headers);

            foreach ($testimonials as $t) {
                fputcsv($handle, [
                    $t->id,
                    $t->name,
                    $t->position,
                    $t->company,
                    $t->rating,
                    $t->status,
                    $t->testimonial,
                    $t->admin_notes,
                    $t->created_at->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type'        => $contentType,
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
