<?php

namespace App\Jobs;

use App\Models\KnowledgeDocument;
use App\Services\Knowledge\DocumentProcessingService;
use App\Services\Knowledge\WebsiteCrawlerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public KnowledgeDocument $document;

    public function __construct(KnowledgeDocument $document)
    {
        $this->document = $document;
    }

    /**
     * Execute the job.
     */
    public function handle(DocumentProcessingService $processor, WebsiteCrawlerService $crawler): void
    {
        $document = $this->document->fresh();

        $document->update(['status' => 'processing']);

        try {
            // Process based on source type
            if ($document->source_type === 'website') {
                $crawler->crawlWebsite($document);
            } else {
                $processor->processDocument($document);
            }
        } catch (\Exception $e) {
            $document->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
