<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\KnowledgeBase;
use App\Models\KnowledgeDocument;
use App\Models\KnowledgeChunk;
use App\Services\Knowledge\DocumentProcessingService;
use App\Services\Knowledge\ChunkingEngine;
use App\Services\Knowledge\KnowledgeSearchEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KnowledgeBaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /**
     * Test tiered limits.
     */
    public function test_tiered_subscription_limits(): void
    {
        $user = User::factory()->create();

        // 1. Basic Plan
        $basicPackage = Package::create([
            'name' => 'Basic Plan',
            'slug' => 'basic',
            'price' => 0,
            'features' => [],
        ]);
        $sub = Subscription::create([
            'user_id' => $user->id,
            'package_id' => $basicPackage->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $kb = KnowledgeBase::create([
            'user_id' => $user->id,
            'name' => 'Test KB',
        ]);

        $this->assertEquals(20, $kb->getMaxDocuments());
        $this->assertEquals(100 * 1024 * 1024, $kb->getMaxStorage());
        $this->assertEquals(2000, $kb->getMaxChunks());

        // 2. Pro Plan
        $sub->delete();
        $proPackage = Package::create([
            'name' => 'Pro Plan',
            'slug' => 'pro',
            'price' => 49000,
            'features' => [],
        ]);
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $proPackage->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->assertEquals(200, $kb->getMaxDocuments());
        $this->assertEquals(2 * 1024 * 1024 * 1024, $kb->getMaxStorage());
        $this->assertEquals(20000, $kb->getMaxChunks());

        // 3. Business Plan
        Subscription::query()->delete();
        $bizPackage = Package::create([
            'name' => 'Business Plan',
            'slug' => 'business',
            'price' => 99000,
            'features' => [],
        ]);
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $bizPackage->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->assertEquals(99999, $kb->getMaxDocuments());
        $this->assertEquals(100 * 1024 * 1024 * 1024, $kb->getMaxStorage()); // 100GB
        $this->assertEquals(999999, $kb->getMaxChunks());
    }

    /**
     * Test Markdown parser fallback.
     */
    public function test_markdown_and_json_parsing_fallbacks(): void
    {
        $user = User::factory()->create();
        $kb = KnowledgeBase::create(['user_id' => $user->id, 'name' => 'Test KB']);

        // 1. JSON
        $jsonData = json_encode(['greeting' => 'hello', 'nested' => ['name' => 'world']]);
        Storage::disk('local')->put("knowledge-base/{$user->id}/test.json", $jsonData);

        $doc = KnowledgeDocument::create([
            'knowledge_base_id' => $kb->id,
            'file_name' => 'test.json',
            'file_type' => 'json',
            'file_size' => strlen($jsonData),
            'file_path' => "knowledge-base/{$user->id}/test.json",
            'status' => 'pending',
            'source_type' => 'upload',
        ]);

        $chunker = new ChunkingEngine();
        $processor = new DocumentProcessingService($chunker);
        $result = $processor->processDocument($doc);

        $this->assertTrue($result);
        $this->assertEquals('completed', $doc->fresh()->status);
        $this->assertGreaterThan(0, $doc->fresh()->chunk_count);

        $chunkContent = KnowledgeChunk::where('document_id', $doc->id)->first()->content;
        $this->assertStringContainsString('greeting: hello', $chunkContent);
        $this->assertStringContainsString('nested.name: world', $chunkContent);

        // 2. Markdown
        $mdData = "# Header\nThis is a **bold** statement. [Link](http://example.com)";
        Storage::disk('local')->put("knowledge-base/{$user->id}/test.md", $mdData);

        $docMd = KnowledgeDocument::create([
            'knowledge_base_id' => $kb->id,
            'file_name' => 'test.md',
            'file_type' => 'md',
            'file_size' => strlen($mdData),
            'file_path' => "knowledge-base/{$user->id}/test.md",
            'status' => 'pending',
            'source_type' => 'upload',
        ]);

        $resultMd = $processor->processDocument($docMd);
        $this->assertTrue($resultMd);
        $this->assertEquals('completed', $docMd->fresh()->status);

        $chunkContentMd = KnowledgeChunk::where('document_id', $docMd->id)->first()->content;
        $this->assertStringContainsString('Header', $chunkContentMd);
        $this->assertStringContainsString('This is a bold statement', $chunkContentMd);
        $this->assertStringContainsString('Link', $chunkContentMd);
    }
}
