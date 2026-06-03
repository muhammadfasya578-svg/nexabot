<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBase;
use App\Models\KnowledgeSource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DataAIController extends Controller
{
    /**
     * Valid types used for Data AI entries.
     * After migration: 'data_ai'. Before migration (fallback): 'manual'.
     */
    private const DATA_AI_TYPES = ['data_ai', 'manual'];

    /**
     * Resolve the correct type string for saving.
     * Returns 'data_ai' if the ENUM column supports it, else 'manual'.
     */
    private function resolveType(): string
    {
        try {
            // Try to detect if data_ai is in the ENUM by checking existing rows
            // or by attempting a describe. Fastest: just use DB::select.
            $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();

            if ($driver === 'sqlite') {
                return 'manual'; // SQLite = string col, any value is fine but we use manual
            }

            $col = collect(\Illuminate\Support\Facades\DB::select("SHOW COLUMNS FROM `knowledge_sources` LIKE 'type'"));
            $enumDef = $col->first()?->Type ?? '';

            return str_contains($enumDef, 'data_ai') ? 'data_ai' : 'manual';
        } catch (\Exception) {
            return 'manual';
        }
    }

    /**
     * Get or create the user's knowledge base.
     */
    private function getOrCreateKnowledgeBase($user): KnowledgeBase
    {
        return $user->knowledgeBases()->first() ?? $user->knowledgeBases()->create([
            'name'        => $user->name . "'s Data AI",
            'description' => 'Data AI - Informasi bisnis untuk AI',
            'status'      => 'active',
        ]);
    }

    /**
     * Show the Data AI main page (Notion-style notes).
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

        $knowledgeBase = $this->getOrCreateKnowledgeBase($user);

        $search  = $request->get('search', '');
        $filter  = $request->get('filter', 'all'); // all, or category name

        $query = $knowledgeBase->sources()
            ->whereIn('type', self::DATA_AI_TYPES)
            ->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('answer', 'like', "%{$search}%");
            });
        }

        if ($filter && $filter !== 'all') {
            $query->where('category', $filter);
        }

        $entries = $query->paginate(20);

        $categories = $knowledgeBase->sources()
            ->whereIn('type', self::DATA_AI_TYPES)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        $totalEntries = $knowledgeBase->sources()->whereIn('type', self::DATA_AI_TYPES)->count();

        return view('dashboard.knowledge-base.index', compact(
            'knowledgeBase',
            'entries',
            'categories',
            'totalEntries',
            'search',
            'filter'
        ));
    }

    /**
     * Store a new Data AI entry.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $request->validate([
            'title'    => 'required|string|max:255',
            'content'  => 'required|string|max:10000',
            'category' => 'nullable|string|max:100',
        ]);

        $knowledgeBase = $this->getOrCreateKnowledgeBase($user);

        try {
            $entry = $knowledgeBase->sources()->create([
                'type'     => $this->resolveType(),
                'title'    => $request->input('title'),
                'question' => $request->input('title'), // keep compat with existing search
                'answer'   => $request->input('content'),
                'category' => $request->input('category') ?: null,
                'status'   => 'active',
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Informasi berhasil disimpan.',
                'entry'   => [
                    'id'         => $entry->id,
                    'title'      => $entry->title,
                    'content'    => $entry->answer,
                    'preview'    => \Str::limit($entry->answer, 120),
                    'category'   => $entry->category,
                    'updated_at' => $entry->updated_at->diffForHumans(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update an existing Data AI entry.
     */
    public function update(Request $request, KnowledgeSource $entry): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase || $entry->knowledge_base_id !== $knowledgeBase->id || !in_array($entry->type, self::DATA_AI_TYPES)) {
            return response()->json(['error' => 'Tidak diizinkan.'], 403);
        }

        $request->validate([
            'title'    => 'required|string|max:255',
            'content'  => 'required|string|max:10000',
            'category' => 'nullable|string|max:100',
        ]);

        try {
            $entry->update([
                'title'    => $request->input('title'),
                'question' => $request->input('title'),
                'answer'   => $request->input('content'),
                'category' => $request->input('category') ?: null,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Informasi berhasil diperbarui.',
                'entry'   => [
                    'id'         => $entry->id,
                    'title'      => $entry->title,
                    'content'    => $entry->answer,
                    'preview'    => \Str::limit($entry->answer, 120),
                    'category'   => $entry->category,
                    'updated_at' => $entry->updated_at->diffForHumans(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get a single entry (for edit modal).
     */
    public function show(Request $request, KnowledgeSource $entry): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase || $entry->knowledge_base_id !== $knowledgeBase->id || !in_array($entry->type, self::DATA_AI_TYPES)) {
            return response()->json(['error' => 'Tidak ditemukan.'], 404);
        }

        return response()->json([
            'id'       => $entry->id,
            'title'    => $entry->title,
            'content'  => $entry->answer,
            'category' => $entry->category,
        ]);
    }

    /**
     * Delete an entry.
     */
    public function destroy(Request $request, KnowledgeSource $entry): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json(['error' => 'Fitur Data AI tidak tersedia untuk paket Anda.'], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase || $entry->knowledge_base_id !== $knowledgeBase->id || !in_array($entry->type, self::DATA_AI_TYPES)) {
            return response()->json(['error' => 'Tidak diizinkan.'], 403);
        }

        try {
            $entry->delete();
            return response()->json(['status' => 'success', 'message' => 'Informasi dihapus.']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get all categories for dropdown.
     */
    public function categories(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->canAccessKnowledgeBase()) {
            return response()->json([], 403);
        }

        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            return response()->json([]);
        }

        $categories = $knowledgeBase->sources()
            ->whereIn('type', self::DATA_AI_TYPES)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        return response()->json($categories);
    }
}
