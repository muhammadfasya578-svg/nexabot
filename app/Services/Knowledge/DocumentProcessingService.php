<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeDocument;
use App\Models\KnowledgeChunk;
use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpWord\IOFactory as WordFactory;

class DocumentProcessingService
{
    private ChunkingEngine $chunker;

    public function __construct(ChunkingEngine $chunker)
    {
        $this->chunker = $chunker;
    }

    /**
     * Process a document file.
     */
    public function processDocument(KnowledgeDocument $document): bool
    {
        try {
            // Extract text based on file type
            $text = match ($document->file_type) {
                'pdf' => $this->extractFromPdf($document),
                'docx' => $this->extractFromDocx($document),
                'txt' => $this->extractFromTxt($document),
                default => throw new \Exception("Unsupported file type: {$document->file_type}"),
            };

            if (!$text) {
                throw new \Exception("Could not extract text from document");
            }

            // Chunk the text
            $chunks = $this->chunker->chunk($text, [
                'source' => $document->file_name,
            ]);

            // Store chunks
            $chunkCount = $this->storeChunks($document, $chunks);

            // Update document status
            $document->update([
                'status' => 'completed',
                'chunk_count' => $chunkCount,
                'processed_at' => now(),
            ]);

            // Update knowledge base totals
            $document->knowledgeBase->increment('total_chunks', $chunkCount);
            $document->knowledgeBase->touch('last_trained_at');

            return true;
        } catch (\Exception $e) {
            $document->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Extract text from PDF.
     */
    private function extractFromPdf(KnowledgeDocument $document): string
    {
        $filePath = storage_path('app/' . $document->file_path ?? 'knowledge/' . $document->id);

        if (!file_exists($filePath)) {
            throw new \Exception("PDF file not found: {$filePath}");
        }

        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($filePath);
            $pages = $pdf->getPages();

            $text = '';
            foreach ($pages as $page) {
                $text .= $page->getText() . "\n";
            }

            return $text;
        } catch (\Exception $e) {
            throw new \Exception("Failed to parse PDF: " . $e->getMessage());
        }
    }

    /**
     * Extract text from DOCX.
     */
    private function extractFromDocx(KnowledgeDocument $document): string
    {
        $filePath = storage_path('app/' . $document->file_path ?? 'knowledge/' . $document->id);

        if (!file_exists($filePath)) {
            throw new \Exception("DOCX file not found: {$filePath}");
        }

        try {
            $doc = WordFactory::load($filePath);
            $text = '';

            foreach ($doc->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) {
                        $text .= $element->getText() . "\n";
                    }
                }
            }

            return $text;
        } catch (\Exception $e) {
            throw new \Exception("Failed to parse DOCX: " . $e->getMessage());
        }
    }

    /**
     * Extract text from TXT.
     */
    private function extractFromTxt(KnowledgeDocument $document): string
    {
        $filePath = storage_path('app/' . $document->file_path ?? 'knowledge/' . $document->id);

        if (!file_exists($filePath)) {
            throw new \Exception("TXT file not found: {$filePath}");
        }

        $text = file_get_contents($filePath);

        if ($text === false) {
            throw new \Exception("Failed to read TXT file");
        }

        return $text;
    }

    /**
     * Store chunks in database.
     */
    private function storeChunks(KnowledgeDocument $document, array $chunks): int
    {
        $count = 0;

        foreach ($chunks as $chunk) {
            KnowledgeChunk::create([
                'document_id' => $document->id,
                'content' => $chunk['content'],
                'chunk_index' => $chunk['chunk_index'],
                'token_count' => $chunk['token_count'],
                'metadata_source' => $chunk['metadata_source'] ?? null,
            ]);

            $count++;
        }

        return $count;
    }
}
