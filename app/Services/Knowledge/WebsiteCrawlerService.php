<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeDocument;
use App\Models\KnowledgeChunk;
use GuzzleHttp\Client;
use Symfony\Component\DomCrawler\Crawler;

class WebsiteCrawlerService
{
    private ChunkingEngine $chunker;
    private Client $client;
    private array $visitedUrls = [];

    public function __construct(ChunkingEngine $chunker)
    {
        $this->chunker = $chunker;
        $this->client = new Client([
            'timeout' => 10,
            'verify' => false,
        ]);
    }

    /**
     * Crawl a website and extract content.
     */
    public function crawlWebsite(KnowledgeDocument $document): bool
    {
        try {
            $baseUrl = $document->source_url;

            if (!$baseUrl) {
                throw new \Exception("No URL provided");
            }

            // Get domain for boundary checking
            $domain = parse_url($baseUrl, PHP_URL_HOST);
            $this->visitedUrls = [];

            // Crawl the website
            $allContent = '';
            $this->crawl($baseUrl, $domain, $allContent, 5); // Max 5 pages

            if (empty($allContent)) {
                throw new \Exception("No content extracted from website");
            }

            // Chunk the content
            $chunks = $this->chunker->chunk($allContent, [
                'source' => $baseUrl,
            ]);

            // Store chunks
            $chunkCount = $this->storeChunks($document, $chunks);

            // Update document
            $document->update([
                'status' => 'completed',
                'chunk_count' => $chunkCount,
                'processed_at' => now(),
            ]);

            // Update knowledge base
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
     * Recursively crawl website pages.
     */
    private function crawl(string $url, string $domain, string &$content, int $maxPages): void
    {
        if (count($this->visitedUrls) >= $maxPages) {
            return;
        }

        if (in_array($url, $this->visitedUrls)) {
            return;
        }

        try {
            $response = $this->client->get($url);
            $html = (string) $response->getBody();

            $this->visitedUrls[] = $url;

            // Extract content
            $crawler = new Crawler($html);

            // Remove script and style tags
            $crawler->filterXPath('//script | //style | //nav | //footer')->each(function (Crawler $node) {
                $node->getNode(0)?->parentNode?->removeChild($node->getNode(0));
            });

            // Get main content
            $bodyContent = $crawler->filterXPath('//body')->text();
            $content .= $bodyContent . "\n\n";

            // Extract links to crawl
            $crawler->filterXPath('//a[@href]')->each(function (Crawler $node) use ($domain, $maxPages) {
                if (count($this->visitedUrls) >= $maxPages) {
                    return;
                }

                $href = $node->attr('href');

                if (!$href || strpos($href, 'javascript:') === 0 || strpos($href, '#') === 0) {
                    return;
                }

                $absoluteUrl = $this->normalizeUrl($href);
                $linkDomain = parse_url($absoluteUrl, PHP_URL_HOST);

                // Only crawl pages from same domain
                if ($linkDomain === $domain && !in_array($absoluteUrl, $this->visitedUrls)) {
                    $this->crawl($absoluteUrl, $domain, $content, $maxPages);
                }
            });
        } catch (\Exception $e) {
            // Skip failed pages
        }
    }

    /**
     * Normalize URL to absolute.
     */
    private function normalizeUrl(string $url): string
    {
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        if (strpos($url, '/') === 0) {
            return $url;
        }

        return '/' . $url;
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
