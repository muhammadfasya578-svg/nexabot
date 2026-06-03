<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeSource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class FAQController extends Controller
{
    /**
     * Show FAQ management page.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            abort(404);
        }

        $faqs = $knowledgeBase->sources()
            ->where('type', 'faq')
            ->latest()
            ->paginate(15);

        return view('dashboard.knowledge-base.faq', compact('knowledgeBase', 'faqs'));
    }

    /**
     * Create a new FAQ.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            return response()->json(['error' => 'Knowledge base not found'], 404);
        }

        $request->validate([
            'question' => 'required|string|max:500',
            'answer' => 'required|string|max:2000',
            'category' => 'required|string|max:50',
        ]);

        try {
            $faq = $knowledgeBase->sources()->create([
                'type' => 'faq',
                'title' => substr($request->question, 0, 50),
                'question' => $request->question,
                'answer' => $request->answer,
                'category' => $request->category,
                'status' => 'active',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'FAQ created successfully',
                'faq' => $faq,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update an FAQ.
     */
    public function update(Request $request, KnowledgeSource $faq): JsonResponse
    {
        $user = $request->user();
        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase || $faq->knowledge_base_id !== $knowledgeBase->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'question' => 'required|string|max:500',
            'answer' => 'required|string|max:2000',
            'category' => 'required|string|max:50',
            'status' => 'required|in:active,inactive',
        ]);

        try {
            $faq->update([
                'title' => substr($request->question, 0, 50),
                'question' => $request->question,
                'answer' => $request->answer,
                'category' => $request->category,
                'status' => $request->status,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'FAQ updated successfully',
                'faq' => $faq,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete an FAQ.
     */
    public function delete(Request $request, KnowledgeSource $faq): JsonResponse
    {
        $user = $request->user();
        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase || $faq->knowledge_base_id !== $knowledgeBase->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $faq->delete();

            return response()->json(['status' => 'success', 'message' => 'FAQ deleted']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get FAQ categories.
     */
    public function getCategories(Request $request): JsonResponse
    {
        $user = $request->user();
        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            return response()->json(['error' => 'Knowledge base not found'], 404);
        }

        $categories = $knowledgeBase->sources()
            ->where('type', 'faq')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values();

        return response()->json($categories);
    }
}
