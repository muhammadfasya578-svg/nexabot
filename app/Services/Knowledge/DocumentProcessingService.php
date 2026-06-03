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
            $type = strtolower($document->file_type);

            // Extract text based on file type
            $text = match ($type) {
                'pdf' => $this->extractFromPdf($document),
                'docx' => $this->extractFromDocx($document),
                'txt' => $this->extractFromTxt($document),
                'csv' => $this->extractFromCsv($document),
                'xlsx' => $this->extractFromXlsx($document),
                'json' => $this->extractFromJson($document),
                'md' => $this->extractFromMd($document),
                default => throw new \Exception("Unsupported file type: {$document->file_type}"),
            };

            if (!$text) {
                throw new \Exception("Could not extract text from document");
            }

            // Chunk the text
            $chunks = $this->chunker->chunk($text, [
                'source' => $document->file_name,
            ]);

            // Check if chunk limits are violated
            if ($document->knowledgeBase->isChunkLimitReached()) {
                throw new \Exception("Knowledge Base chunk limit reached");
            }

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
        $filePath = $this->getDocumentPath($document);

        if (!file_exists($filePath)) {
            throw new \Exception("PDF file not found: {$filePath}");
        }

        if (class_exists(PdfParser::class)) {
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
                return $this->extractPdfFallback($filePath);
            }
        } else {
            return $this->extractPdfFallback($filePath);
        }
    }

    /**
     * Fallback PDF extractor in pure PHP.
     */
    private function extractPdfFallback(string $filePath): string
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return '';
        }

        $text = '';
        preg_match_all('/stream(.*?)endstream/is', $content, $streams);
        foreach ($streams[1] as $stream) {
            preg_match_all('/\((.*?)\)/', $stream, $matches);
            foreach ($matches[1] as $match) {
                $cleaned = preg_replace('/[^\x20-\x7E]/', '', $match);
                if (strlen($cleaned) > 2) {
                    $text .= $cleaned . ' ';
                }
            }
        }

        if (strlen(trim($text)) < 50) {
            preg_match_all('/\((.*?)\)/', $content, $matches);
            foreach ($matches[1] as $match) {
                $cleaned = preg_replace('/[^\x20-\x7E]/', '', $match);
                if (strlen($cleaned) > 3 && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $match)) {
                    $text .= $cleaned . ' ';
                }
            }
        }

        return trim($text);
    }

    /**
     * Extract text from DOCX.
     */
    private function extractFromDocx(KnowledgeDocument $document): string
    {
        $filePath = $this->getDocumentPath($document);

        if (!file_exists($filePath)) {
            throw new \Exception("DOCX file not found: {$filePath}");
        }

        if (class_exists(WordFactory::class)) {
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
                return $this->extractDocxFallback($filePath);
            }
        } else {
            return $this->extractDocxFallback($filePath);
        }
    }

    /**
     * Fallback DOCX extractor in pure PHP.
     */
    private function extractDocxFallback(string $filePath): string
    {
        if (!class_exists('ZipArchive')) {
            return 'ZipArchive not available.';
        }
        $zip = new \ZipArchive();
        if ($zip->open($filePath) === true) {
            if (($index = $zip->locateName('word/document.xml')) !== false) {
                $data = $zip->getFromIndex($index);
                $zip->close();
                $text = strip_tags($data);
                return html_entity_decode($text, ENT_QUOTES, 'UTF-8');
            }
            $zip->close();
        }
        return '';
    }

    /**
     * Extract text from TXT.
     */
    private function extractFromTxt(KnowledgeDocument $document): string
    {
        $filePath = $this->getDocumentPath($document);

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
     * Extract text from CSV.
     */
    private function extractFromCsv(KnowledgeDocument $document): string
    {
        $filePath = $this->getDocumentPath($document);

        if (!file_exists($filePath)) {
            throw new \Exception("CSV file not found: {$filePath}");
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \Exception("Failed to open CSV file");
        }
        $text = '';
        while (($row = fgetcsv($handle)) !== false) {
            $text .= implode(', ', array_filter($row)) . "\n";
        }
        fclose($handle);
        return trim($text);
    }

    /**
     * Extract text from XLSX.
     */
    private function extractFromXlsx(KnowledgeDocument $document): string
    {
        $filePath = $this->getDocumentPath($document);

        if (!file_exists($filePath)) {
            throw new \Exception("XLSX file not found: {$filePath}");
        }

        if (class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
                $text = '';
                foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
                    foreach ($worksheet->getRowIterator() as $row) {
                        $cellValues = [];
                        $cellIterator = $row->getCellIterator();
                        $cellIterator->setIterateOnlyExistingCells(false);
                        foreach ($cellIterator as $cell) {
                            $cellValues[] = $cell->getValue();
                        }
                        $text .= implode(', ', array_filter($cellValues)) . "\n";
                    }
                }
                return $text;
            } catch (\Exception $e) {
                return $this->extractXlsxFallback($filePath);
            }
        } else {
            return $this->extractXlsxFallback($filePath);
        }
    }

    /**
     * Fallback XLSX extractor in pure PHP.
     */
    private function extractXlsxFallback(string $filePath): string
    {
        if (!class_exists('ZipArchive')) {
            return 'ZipArchive not available.';
        }
        $zip = new \ZipArchive();
        $text = '';
        if ($zip->open($filePath) === true) {
            $sharedStrings = [];
            if (($ssIndex = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                $ssData = $zip->getFromIndex($ssIndex);
                preg_match_all('/<t[^>]*>(.*?)<\/t>/is', $ssData, $matches);
                if (!empty($matches[1])) {
                    $sharedStrings = array_map(function($s) {
                        return html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8');
                    }, $matches[1]);
                }
            }
            
            if (!empty($sharedStrings)) {
                $text = implode("\n", $sharedStrings);
            } else {
                for ($i = 1; $i <= 10; $i++) {
                    if (($sheetIndex = $zip->locateName("xl/worksheets/sheet{$i}.xml")) !== false) {
                        $sheetData = $zip->getFromIndex($sheetIndex);
                        preg_match_all('/<v>(.*?)<\/v>/is', $sheetData, $matches);
                        foreach ($matches[1] as $val) {
                            $text .= strip_tags($val) . ' ';
                        }
                    }
                }
            }
            $zip->close();
        }
        return trim($text);
    }

    /**
     * Extract text from JSON.
     */
    private function extractFromJson(KnowledgeDocument $document): string
    {
        $filePath = $this->getDocumentPath($document);

        if (!file_exists($filePath)) {
            throw new \Exception("JSON file not found: {$filePath}");
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \Exception("Failed to read JSON file");
        }
        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception("Invalid JSON: " . json_last_error_msg());
        }

        return $this->formatJsonData($data);
    }

    /**
     * Format JSON array to readable text lines.
     */
    private function formatJsonData($data, $prefix = ''): string
    {
        if (!is_array($data)) {
            return $prefix . ': ' . $data . "\n";
        }
        $text = '';
        foreach ($data as $key => $val) {
            $currentPrefix = $prefix ? $prefix . '.' . $key : $key;
            if (is_array($val)) {
                $text .= $this->formatJsonData($val, $currentPrefix);
            } else {
                $text .= $currentPrefix . ': ' . $val . "\n";
            }
        }
        return $text;
    }

    /**
     * Extract text from MD.
     */
    private function extractFromMd(KnowledgeDocument $document): string
    {
        $filePath = $this->getDocumentPath($document);

        if (!file_exists($filePath)) {
            throw new \Exception("MD file not found: {$filePath}");
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \Exception("Failed to read MD file");
        }

        $text = preg_replace('/[#*`_~]/', '', $content);
        $text = preg_replace('/\[(.*?)\]\((.*?)\)/', '$1', $text);
        return trim($text);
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

    /**
     * Get absolute file path for a document.
     */
    private function getDocumentPath(KnowledgeDocument $document): string
    {
        if ($document->file_path) {
            return \Illuminate\Support\Facades\Storage::disk('local')->path($document->file_path);
        }
        return storage_path('app/knowledge/' . $document->id);
    }
}
