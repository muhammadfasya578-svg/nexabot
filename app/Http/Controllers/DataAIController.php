<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBase;
use App\Models\KnowledgeSource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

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
                'message' => 'Fitur Data AI hanya tersedia pada paket aktif.',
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

        // Calculate limits and storage
        $activeSubscription = $user->activeSubscription();
        $packageSlug = $activeSubscription?->package?->slug ?? 'default';
        $limitData = config("package_features.{$packageSlug}.data_ai_entries_max", 0);
        
        $limitStorageBytes = match ($packageSlug) {
            'basic' => 500 * 1024,
            'pro', 'pro-ai', 'smart-admission' => 200 * 1024 * 1024,
            'business', 'business-ai' => 999999 * 1024 * 1024 * 1024,
            default => 0,
        };

        $sourcesContentLength = $knowledgeBase->sources()
            ->whereIn('type', self::DATA_AI_TYPES)
            ->selectRaw('SUM(LENGTH(question) + LENGTH(answer)) as total_length')
            ->first()
            ->total_length ?? 0;
        
        $mediaFilesSize = $knowledgeBase->sources()
            ->whereIn('type', self::DATA_AI_TYPES)
            ->sum('media_file_size');

        $docsSize = $knowledgeBase->documents()->sum('file_size');
        $storageUsedBytes = ((int)$sourcesContentLength) + $mediaFilesSize + $docsSize;

        // Format storage usage
        if ($storageUsedBytes < 1024) {
            $storageUsedText = $storageUsedBytes . ' B';
        } elseif ($storageUsedBytes < 1024 * 1024) {
            $storageUsedText = round($storageUsedBytes / 1024, 1) . ' KB';
        } else {
            $storageUsedText = round($storageUsedBytes / (1024 * 1024), 1) . ' MB';
        }

        // Format storage limit
        if ($limitStorageBytes >= 999999 * 1024 * 1024 * 1024) {
            $limitStorageText = 'Unlimited';
        } elseif ($limitStorageBytes < 1024 * 1024) {
            $limitStorageText = round($limitStorageBytes / 1024, 0) . ' KB';
        } else {
            $limitStorageText = round($limitStorageBytes / (1024 * 1024), 0) . ' MB';
        }

        $jumlahDokumen = $knowledgeBase->documents()->count();
        $jumlahFaq = $knowledgeBase->sources()
            ->where(function($q) {
                $q->where('category', 'like', 'FAQ')
                  ->orWhere('type', 'faq');
            })->count();
        $jumlahProduk = $knowledgeBase->sources()
            ->where(function($q) {
                $q->where('category', 'like', 'Produk')
                  ->orWhere('category', 'like', 'Product')
                  ->orWhere('type', 'product');
            })->count();
        
        $latestSource = $knowledgeBase->sources()->latest('updated_at')->first();
        $latestDoc = $knowledgeBase->documents()->latest('updated_at')->first();
        $lastUpdate = null;
        if ($latestSource && $latestDoc) {
            $lastUpdate = $latestSource->updated_at->gt($latestDoc->updated_at) ? $latestSource->updated_at : $latestDoc->updated_at;
        } elseif ($latestSource) {
            $lastUpdate = $latestSource->updated_at;
        } elseif ($latestDoc) {
            $lastUpdate = $latestDoc->updated_at;
        }
        $lastUpdateText = $lastUpdate ? $lastUpdate->diffForHumans() : 'Belum ada update';

        return view('dashboard.knowledge-base.index', compact(
            'knowledgeBase',
            'entries',
            'categories',
            'totalEntries',
            'search',
            'filter',
            'limitData',
            'storageUsedText',
            'limitStorageText',
            'storageUsedBytes',
            'limitStorageBytes',
            'packageSlug',
            'jumlahDokumen',
            'jumlahFaq',
            'jumlahProduk',
            'lastUpdateText'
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

         $mediaType = $request->input('media_type', 'text');
         $fileRules = 'nullable|file';
         if ($mediaType === 'image') {
             $fileRules .= '|mimes:jpg,jpeg,png,webp|max:10240';
         } elseif ($mediaType === 'pdf') {
             $fileRules .= '|mimes:pdf|max:20480';
         } elseif ($mediaType === 'video') {
             $fileRules .= '|mimes:mp4,mov,webm|max:51200';
         } elseif ($mediaType === 'audio') {
             $fileRules .= '|mimes:mp3,wav,ogg,oga|max:20480';
         } elseif ($mediaType === 'document') {
             $fileRules .= '|max:20480';
         }

         $request->validate([
             'title'         => 'required|string|max:255',
             'content'       => $mediaType === 'text' ? 'required|string|max:10000' : 'nullable|string|max:10000',
             'category'      => 'nullable|string|max:100',
             'media_type'    => 'required|string|in:text,image,pdf,video,audio,document',
             'media_url'     => 'nullable|url|max:2048',
             'media_caption' => 'nullable|string|max:1000',
             'media_file'    => $fileRules,
         ]);
 
         $knowledgeBase = $this->getOrCreateKnowledgeBase($user);
 
         // Enforce package-specific entry limits
         $subscription = $user->activeSubscription();
         $packageSlug = $subscription?->package?->slug ?? 'default';
         $maxEntries = config("package_features.{$packageSlug}.data_ai_entries_max", 0);
         $currentCount = $knowledgeBase->sources()->whereIn('type', self::DATA_AI_TYPES)->count();
 
         if ($currentCount >= $maxEntries) {
             if ($packageSlug === 'basic') {
                 return response()->json([
                     'error' => 'Anda telah mencapai batas maksimal 20 Data AI. Upgrade ke Paket Pro untuk menambahkan lebih banyak informasi dan upload dokumen.'
                 ], 403);
             }
             return response()->json([
                 'error' => "Batas maksimal Informasi Data AI untuk paket Anda adalah {$maxEntries} entri. Silakan upgrade paket Anda untuk menambah lebih banyak."
             ], 403);
         }

         // Calculate storage limits and usage
         $limitStorageBytes = match ($packageSlug) {
             'basic' => 500 * 1024,
             'pro', 'pro-ai', 'smart-admission' => 200 * 1024 * 1024,
             'business', 'business-ai' => 999999 * 1024 * 1024 * 1024,
             default => 0,
         };

         $uploadSize = 0;
         if ($request->hasFile('media_file')) {
             $uploadSize = $request->file('media_file')->getSize();
         }

         $newSize = strlen($request->input('title') ?? '') + strlen($request->input('content') ?? '') + $uploadSize;
         
         $sourcesSize = $knowledgeBase->sources()
             ->whereIn('type', self::DATA_AI_TYPES)
             ->selectRaw('SUM(LENGTH(question) + LENGTH(answer)) as total_length')
             ->first()
             ->total_length ?? 0;

         $mediaFilesSize = $knowledgeBase->sources()
             ->whereIn('type', self::DATA_AI_TYPES)
             ->sum('media_file_size');
             
         $docsSize = $knowledgeBase->documents()->sum('file_size');
         $totalStorageUsed = $sourcesSize + $mediaFilesSize + $docsSize;

         if ($totalStorageUsed + $newSize > $limitStorageBytes) {
             $formattedLimit = $packageSlug === 'basic' ? '500 KB' : '200 MB';
             return response()->json([
                 'error' => "Penyimpanan penuh! Batas penyimpanan paket Anda adalah {$formattedLimit}."
             ], 403);
         }
 
         try {
             $mediaPath = null;
             if ($request->hasFile('media_file')) {
                 $mediaPath = $request->file('media_file')->store('media_knowledge_base', 'public');
             }

             $entry = $knowledgeBase->sources()->create([
                 'type'            => $this->resolveType(),
                 'media_type'      => $mediaType,
                 'title'           => $request->input('title'),
                 'question'        => $request->input('title'), // keep compat with existing search
                 'answer'          => $request->input('content'),
                 'media_file'      => $mediaPath,
                 'media_url'       => $request->input('media_url'),
                 'media_caption'   => $request->input('media_caption'),
                 'media_file_size' => $uploadSize,
                 'category'        => $request->input('category') ?: null,
                 'status'          => 'active',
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

        $mediaType = $request->input('media_type', 'text');
        $fileRules = 'nullable|file';
        if ($mediaType === 'image') {
            $fileRules .= '|mimes:jpg,jpeg,png,webp|max:10240';
        } elseif ($mediaType === 'pdf') {
            $fileRules .= '|mimes:pdf|max:20480';
        } elseif ($mediaType === 'video') {
            $fileRules .= '|mimes:mp4,mov,webm|max:51200';
        } elseif ($mediaType === 'audio') {
            $fileRules .= '|mimes:mp3,wav,ogg,oga|max:20480';
        } elseif ($mediaType === 'document') {
            $fileRules .= '|max:20480';
        }

        $request->validate([
            'title'         => 'required|string|max:255',
            'content'       => $mediaType === 'text' ? 'required|string|max:10000' : 'nullable|string|max:10000',
            'category'      => 'nullable|string|max:100',
            'media_type'    => 'required|string|in:text,image,pdf,video,audio,document',
            'media_url'     => 'nullable|url|max:2048',
            'media_caption' => 'nullable|string|max:1000',
            'media_file'    => $fileRules,
        ]);

        // Calculate old size and new size
        $oldSize = strlen($entry->title ?? '') + strlen($entry->answer ?? '') + (int)$entry->media_file_size;
        $uploadSize = $request->hasFile('media_file') ? $request->file('media_file')->getSize() : (int)$entry->media_file_size;
        $newSize = strlen($request->input('title') ?? '') + strlen($request->input('content') ?? '') + $uploadSize;
        $diff = $newSize - $oldSize;

        if ($diff > 0) {
            $subscription = $user->activeSubscription();
            $packageSlug = $subscription?->package?->slug ?? 'default';
            $limitStorageBytes = match ($packageSlug) {
                'basic' => 500 * 1024,
                'pro', 'pro-ai', 'smart-admission' => 200 * 1024 * 1024,
                'business', 'business-ai' => 999999 * 1024 * 1024 * 1024,
                default => 0,
            };

            $sourcesSize = $knowledgeBase->sources()
                ->whereIn('type', self::DATA_AI_TYPES)
                ->selectRaw('SUM(LENGTH(question) + LENGTH(answer)) as total_length')
                ->first()
                ->total_length ?? 0;

            $mediaFilesSize = $knowledgeBase->sources()
                ->whereIn('type', self::DATA_AI_TYPES)
                ->sum('media_file_size');
                
            $docsSize = $knowledgeBase->documents()->sum('file_size');
            $totalStorageUsed = $sourcesSize + $mediaFilesSize + $docsSize;

            if ($totalStorageUsed + $diff > $limitStorageBytes) {
                $formattedLimit = $packageSlug === 'basic' ? '500 KB' : '200 MB';
                return response()->json([
                    'error' => "Penyimpanan penuh! Batas penyimpanan paket Anda adalah {$formattedLimit}."
                ], 403);
            }
        }

        try {
            $mediaPath = $entry->media_file;
            $finalUploadSize = $entry->media_file_size;

            if ($request->hasFile('media_file')) {
                // Delete old file if exists
                if ($entry->media_file) {
                    Storage::disk('public')->delete($entry->media_file);
                }
                $mediaPath = $request->file('media_file')->store('media_knowledge_base', 'public');
                $finalUploadSize = $uploadSize;
            }

            $entry->update([
                'title'           => $request->input('title'),
                'question'        => $request->input('title'),
                'answer'          => $request->input('content'),
                'media_type'      => $mediaType,
                'media_file'      => $mediaPath,
                'media_url'       => $request->input('media_url'),
                'media_caption'   => $request->input('media_caption'),
                'media_file_size' => $finalUploadSize,
                'category'        => $request->input('category') ?: null,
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
            'id'            => $entry->id,
            'title'         => $entry->title,
            'content'       => $entry->answer,
            'category'      => $entry->category,
            'media_type'    => $entry->media_type ?? 'text',
            'media_url'     => $entry->media_url,
            'media_caption' => $entry->media_caption,
            'media_file'    => $entry->media_file ? Storage::disk('public')->url($entry->media_file) : null,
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
            if ($entry->media_file) {
                Storage::disk('public')->delete($entry->media_file);
            }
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
