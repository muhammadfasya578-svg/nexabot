<?php
// Bootstrap Laravel
require __DIR__.'/../bootstrap/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use App\Models\User;
use App\Models\KnowledgeBase;
use App\Models\KnowledgeDocument;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeSource;
use App\Services\Knowledge\KnowledgeSearchEngine;
use Illuminate\Support\Facades\DB;

ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=UTF-8');

$userId = 50;
$user = User::find($userId);

if (!$user) {
    echo "ERROR: User with ID {$userId} not found. Trying first user with KB...\n";
    $user = User::whereHas('knowledgeBases')->first();
}

if (!$user) {
    echo "ERROR: No user found at all.\n";
    exit;
}

echo "=== USER INFORMATION ===\n";
echo "ID: " . $user->id . "\n";
echo "Name: " . $user->name . "\n";
echo "Email: " . $user->email . "\n";
echo "Can Access KB: " . ($user->canAccessKnowledgeBase() ? 'YES' : 'NO') . "\n\n";

$aiSetting = $user->aiSetting;
echo "=== AI SETTINGS ===\n";
if ($aiSetting) {
    echo "ID: " . $aiSetting->id . "\n";
    echo "Language: " . $aiSetting->language . "\n";
    echo "Knowledge Source/Mode: " . ($aiSetting->knowledge_source ?? 'N/A') . "\n";
    echo "Priority Mode: " . ($aiSetting->priority_mode ?? 'N/A') . "\n";
    echo "Fallback Message: " . ($aiSetting->fallback_message ?? 'N/A') . "\n";
} else {
    echo "No AI settings found.\n";
}
echo "\n";

$kb = $user->knowledgeBases()->first();
echo "=== KNOWLEDGE BASE ===\n";
if ($kb) {
    echo "ID: " . $kb->id . "\n";
    echo "Total Chunks: " . $kb->total_chunks . "\n";
    echo "Last Trained At: " . $kb->last_trained_at . "\n\n";

    echo "=== DOCUMENTS ===\n";
    $docs = $kb->knowledgeDocuments()->get();
    if ($docs->isEmpty()) {
        echo "No documents uploaded.\n";
    } else {
        foreach ($docs as $doc) {
            echo "----------------------------------------\n";
            echo "Document ID: " . $doc->id . "\n";
            echo "File Name: " . $doc->file_name . "\n";
            echo "File Type: " . $doc->file_type . "\n";
            echo "File Size: " . $doc->file_size . " bytes\n";
            echo "Status: " . $doc->status . "\n";
            echo "Chunk Count: " . $doc->chunk_count . "\n";
            echo "Error Message: " . ($doc->error_message ?? 'None') . "\n";
            echo "Created At: " . $doc->created_at . "\n";
            
            $chunks = KnowledgeChunk::where('document_id', $doc->id)->get();
            echo "Total Chunks found in DB: " . $chunks->count() . "\n";
            echo "Sample Chunks (max 3):\n";
            foreach ($chunks->take(3) as $c) {
                echo "  - [" . $c->chunk_index . "] (Token: " . $c->token_count . "): " . substr($c->content, 0, 150) . "...\n";
            }
        }
    }

    echo "\n=== SOURCES / FAQ ===\n";
    $sources = KnowledgeSource::where('knowledge_base_id', $kb->id)->get();
    if ($sources->isEmpty()) {
        echo "No FAQ/sources found.\n";
    } else {
        foreach ($sources as $source) {
            echo "  - [" . $source->id . "] Type: " . $source->type . " | Q: " . $source->question . " | Status: " . $source->status . "\n";
            echo "    A: " . substr($source->answer, 0, 100) . "...\n";
        }
    }

    echo "\n=== TESTING SEARCH FOR 'Pegadaian' ===\n";
    $searchEngine = app(KnowledgeSearchEngine::class);
    $results = $searchEngine->search('Pegadaian', $kb->id, 5);
    echo "Combined results count: " . count($results['combined'] ?? []) . "\n";
    foreach ($results['combined'] ?? [] as $idx => $res) {
        echo "  [" . ($idx + 1) . "] Relevance: " . round($res['relevance'], 4) . " | Source: " . $res['source'] . " | Content snippet: " . substr($res['content'], 0, 150) . "...\n";
    }

    echo "\n=== TESTING SEARCH FOR 'Pemalang' ===\n";
    $results2 = $searchEngine->search('Pemalang', $kb->id, 5);
    echo "Combined results count: " . count($results2['combined'] ?? []) . "\n";
    foreach ($results2['combined'] ?? [] as $idx => $res) {
        echo "  [" . ($idx + 1) . "] Relevance: " . round($res['relevance'], 4) . " | Source: " . $res['source'] . " | Content snippet: " . substr($res['content'], 0, 150) . "...\n";
    }
} else {
    echo "No Knowledge Base found.\n";
}

echo "\n=== QUEUE STATUS ===\n";
try {
    $pendingJobs = DB::table('jobs')->count();
    echo "Pending Jobs in 'jobs' table: " . $pendingJobs . "\n";
    if ($pendingJobs > 0) {
        $jobs = DB::table('jobs')->take(5)->get();
        foreach ($jobs as $j) {
            echo "  - Job ID: " . $j->id . " | Queue: " . $j->queue . " | Payload: " . substr($j->payload, 0, 100) . "...\n";
        }
    }
} catch (\Exception $e) {
    echo "Could not query 'jobs' table: " . $e->getMessage() . "\n";
}

try {
    $failedJobs = DB::table('failed_jobs')->count();
    echo "Failed Jobs in 'failed_jobs' table: " . $failedJobs . "\n";
    if ($failedJobs > 0) {
        $fjobs = DB::table('failed_jobs')->latest()->take(5)->get();
        foreach ($fjobs as $fj) {
            echo "  - Failed Job ID: " . $fj->id . " | Connection: " . $fj->connection . " | Queue: " . $fj->queue . " | Failed At: " . $fj->failed_at . "\n";
            echo "    Exception: " . substr($fj->exception, 0, 200) . "...\n";
        }
    }
} catch (\Exception $e) {
    echo "Could not query 'failed_jobs' table: " . $e->getMessage() . "\n";
}
