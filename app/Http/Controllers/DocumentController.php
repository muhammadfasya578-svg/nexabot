<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeDocument;
use App\Services\Knowledge\DocumentProcessingService;
use App\Jobs\ProcessDocumentJob;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DocumentController extends Controller
{
    /**
     * Show documents page.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return view('dashboard.knowledge-base-locked', [
                'message' => 'Fitur Data AI hanya tersedia pada paket aktif.',
            ]);
        }

        $entitlements = app(\App\Services\EntitlementService::class);
        $packageSlug = $entitlements->plan($user)?->slug ?? 'default';
        if (in_array($packageSlug, ['basic', 'starter'], true) || $entitlements->limit($user, 'data_ai_entries_max', 0) <= 5) {
            return redirect()->route('dashboard.knowledge-base')
                ->with('error', 'Batas maksimal Paket Basic hanya mendukung Tambah Informasi Manual. Silakan upgrade ke Paket Pro untuk mengunggah dokumen.');
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            abort(404);
        }

        $documents = $knowledgeBase->documents()->latest()->paginate(10);

        return view('dashboard.knowledge-base.documents', compact('knowledgeBase', 'documents'));
    }

    /**
     * Upload a document.
     */
    public function upload(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $entitlements = app(\App\Services\EntitlementService::class);
        $packageSlug = $entitlements->plan($user)?->slug ?? 'default';
        if (in_array($packageSlug, ['basic', 'starter'], true) || $entitlements->limit($user, 'data_ai_entries_max', 0) <= 5) {
            return response()->json(['error' => 'Fitur Upload Dokumen tidak tersedia untuk paket Basic. Silakan upgrade ke Paket Pro.'], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            return response()->json(['error' => 'Knowledge base not found'], 404);
        }

        // Check document limit
        if ($knowledgeBase->isDocumentLimitReached()) {
            return response()->json([
                'error' => 'Document limit reached',
                'limit' => $knowledgeBase->getMaxDocuments(),
            ], 403);
        }

        $request->validate([
            'file' => 'required|file|mimes:pdf,docx,txt,csv,xlsx,xls,json,md,html,htm,rtf,odt,ppt,pptx,xml,log|max:20480', // 20 MB
        ]);

        try {
            $file = $request->file('file');
            $fileSize = $file->getSize();

            // Check storage limit
            if ($knowledgeBase->storage_usage + $fileSize > $knowledgeBase->getMaxStorage()) {
                return response()->json([
                    'error' => 'Storage limit would be exceeded',
                    'remaining' => $knowledgeBase->getRemainingStorage(),
                ], 403);
            }

            // Store file under knowledge-base/{user-id}
            $filename = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs("knowledge-base/{$user->id}", $filename, 'local');

            // Create document record
            $document = $knowledgeBase->documents()->create([
                'file_name' => $file->getClientOriginalName(),
                'file_type' => strtolower($file->getClientOriginalExtension()),
                'file_size' => $fileSize,
                'status' => 'pending',
                'source_type' => 'upload',
                'file_path' => $filePath,
            ]);

            // Update knowledge base
            $knowledgeBase->increment('total_documents');
            $knowledgeBase->increment('storage_usage', $fileSize);

            // Dispatch processing job
            ProcessDocumentJob::dispatch($document);

            return response()->json([
                'status' => 'success',
                'message' => 'Document uploaded successfully',
                'document' => [
                    'id' => $document->id,
                    'file_name' => $document->file_name,
                    'file_type' => $document->getFileTypeLabel(),
                    'file_size' => $document->getFormattedFileSize(),
                    'status' => $document->status,
                    'created_at' => $document->created_at->format('Y-m-d H:i'),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a document.
     */
    public function delete(Request $request, KnowledgeDocument $document): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase || $document->knowledge_base_id !== $knowledgeBase->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            // Delete chunks
            $chunkCount = $document->chunks()->count();
            $document->chunks()->delete();

            // Update knowledge base
            $knowledgeBase->decrement('total_documents');
            $knowledgeBase->decrement('total_chunks', $chunkCount);
            $knowledgeBase->decrement('storage_usage', $document->file_size);

            // Delete file
            if ($document->file_path && \Storage::disk('local')->exists($document->file_path)) {
                \Storage::disk('local')->delete($document->file_path);
            }

            // Delete document
            $document->delete();

            return response()->json(['status' => 'success', 'message' => 'Document deleted']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get document status.
     */
    public function status(Request $request, KnowledgeDocument $document): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase || $document->knowledge_base_id !== $knowledgeBase->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'id' => $document->id,
            'status' => $document->status,
            'chunk_count' => $document->chunk_count,
            'error_message' => $document->error_message,
            'processed_at' => $document->processed_at?->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Reindex a document.
     */
    public function reindex(Request $request, KnowledgeDocument $document): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase || $document->knowledge_base_id !== $knowledgeBase->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            // Delete old chunks
            $chunkCount = $document->chunks()->count();
            $document->chunks()->delete();

            // Update knowledge base and document
            $knowledgeBase->decrement('total_chunks', $chunkCount);
            $document->update([
                'status' => 'pending',
                'chunk_count' => 0,
                'error_message' => null,
            ]);

            // Dispatch processing job
            ProcessDocumentJob::dispatch($document);

            return response()->json(['status' => 'success', 'message' => 'Reindexing started']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
