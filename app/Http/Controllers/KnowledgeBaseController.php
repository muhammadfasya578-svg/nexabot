<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBase;
use App\Models\KnowledgeDocument;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KnowledgeBaseController extends Controller
{
    /**
     * Show knowledge base dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Check subscription and feature access
        if (!$user->canAccessKnowledgeBase()) {
            return view('dashboard.knowledge-base-locked', [
                'message' => 'Fitur Data AI hanya tersedia pada paket Pro, Business, atau SmartAdmission.',
            ]);
        }

        // Get or create knowledge base
        $knowledgeBase = $user->knowledgeBases()->first() ?? $this->createDefaultKnowledgeBase($user);

        // Get statistics
        $stats = [
            'total_documents' => $knowledgeBase->total_documents,
            'total_chunks' => $knowledgeBase->total_chunks,
            'storage_used' => $knowledgeBase->storage_usage,
            'storage_limit' => $knowledgeBase->getMaxStorage(),
            'documents_limit' => $knowledgeBase->getMaxDocuments(),
            'remaining_slots' => $knowledgeBase->getRemainingDocumentSlots(),
            'remaining_storage' => $knowledgeBase->getRemainingStorage(),
            'last_trained' => $knowledgeBase->last_trained_at,
        ];

        // Get recent documents
        $documents = $knowledgeBase->documents()
            ->latest()
            ->limit(10)
            ->get();

        return view('dashboard.knowledge-base.index', compact('knowledgeBase', 'stats', 'documents'));
    }

    /**
     * Create default knowledge base for user.
     */
    private function createDefaultKnowledgeBase($user): KnowledgeBase
    {
        return $user->knowledgeBases()->create([
            'name' => $user->name . "'s Knowledge Base",
            'description' => 'Train AI with your business data',
            'status' => 'active',
        ]);
    }

    /**
     * Get knowledge base statistics (AJAX).
     */
    public function getStatistics(Request $request)
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            return response()->json(['error' => 'Knowledge base not found'], 404);
        }

        return response()->json([
            'total_documents' => $knowledgeBase->total_documents,
            'total_chunks' => $knowledgeBase->total_chunks,
            'storage_used' => $knowledgeBase->storage_usage,
            'storage_limit' => $knowledgeBase->getMaxStorage(),
            'storage_percent' => round(($knowledgeBase->storage_usage / $knowledgeBase->getMaxStorage()) * 100, 1),
            'documents_limit' => $knowledgeBase->getMaxDocuments(),
            'documents_percent' => round(($knowledgeBase->total_documents / $knowledgeBase->getMaxDocuments()) * 100, 1),
            'last_trained' => $knowledgeBase->last_trained_at?->diffForHumans(),
        ]);
    }
}
