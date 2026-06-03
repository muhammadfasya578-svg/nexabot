<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeDocument extends Model
{
    protected $table = 'knowledge_documents';

    protected $fillable = [
        'knowledge_base_id',
        'file_name',
        'file_type',
        'file_size',
        'status',
        'source_type',
        'source_url',
        'chunk_count',
        'error_message',
        'processed_at',
        'file_path',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'chunk_count' => 'integer',
        'processed_at' => 'datetime',
    ];

    /**
     * Get the knowledge base this document belongs to.
     */
    public function knowledgeBase(): BelongsTo
    {
        return $this->belongsTo(KnowledgeBase::class);
    }

    /**
     * Get all chunks from this document.
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(KnowledgeChunk::class, 'document_id');
    }

    /**
     * Check if document is fully processed.
     */
    public function isProcessed(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if document processing failed.
     */
    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Get human-readable file type.
     */
    public function getFileTypeLabel(): string
    {
        return match ($this->file_type) {
            'pdf' => 'PDF Document',
            'docx' => 'Word Document',
            'txt' => 'Text File',
            'url' => 'Website URL',
            'manual' => 'Manual Entry',
            'faq' => 'FAQ',
            default => $this->file_type,
        };
    }

    /**
     * Get human-readable source type.
     */
    public function getSourceTypeLabel(): string
    {
        return match ($this->source_type) {
            'upload' => 'File Upload',
            'website' => 'Website Crawl',
            'manual' => 'Manual Entry',
            'faq' => 'FAQ Entry',
            default => $this->source_type,
        };
    }

    /**
     * Format file size for display.
     */
    public function getFormattedFileSize(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
