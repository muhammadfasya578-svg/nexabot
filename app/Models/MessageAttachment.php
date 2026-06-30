<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageAttachment extends Model
{
    protected $fillable = [
        'message_id',
        'attachment_type',
        'file_name',
        'mime_type',
        'file_size',
        'file_url',
        'thumbnail_url',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'json',
        'file_size' => 'integer',
    ];

    /**
     * Get the message that owns the attachment.
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Check if attachment is an image.
     */
    public function isImage(): bool
    {
        return in_array($this->attachment_type, ['image', 'png', 'jpg', 'jpeg', 'gif', 'webp'])
            || str_starts_with(strtolower((string)$this->mime_type), 'image/');
    }

    /**
     * Check if attachment is a document.
     */
    public function isDocument(): bool
    {
        return in_array($this->attachment_type, ['document', 'pdf', 'doc', 'docx', 'xlsx', 'ppt'])
            && !$this->isAudio()
            && !$this->isImage()
            && !$this->isVideo();
    }

    /**
     * Check if attachment is audio.
     */
    public function isAudio(): bool
    {
        $extension = strtolower(pathinfo((string)$this->file_name, PATHINFO_EXTENSION));
        $isAudioExtension = in_array($extension, ['mp3', 'wav', 'ogg', 'm4a', 'webm', 'aac', 'amr', 'opus']);
        
        return in_array($this->attachment_type, ['audio', 'mp3', 'wav', 'ogg', 'webm', 'ptt', 'voice', 'audio_message', 'audiomessage'])
            || str_starts_with(strtolower((string)$this->mime_type), 'audio/')
            || $isAudioExtension;
    }

    /**
     * Check if attachment is video.
     */
    public function isVideo(): bool
    {
        $mime = strtolower((string)$this->mime_type);
        return (in_array($this->attachment_type, ['video', 'mp4', 'mov', 'avi'])
            || str_starts_with($mime, 'video/'))
            && !in_array($this->attachment_type, ['audio', 'ptt', 'voice'])
            && !str_starts_with($mime, 'audio/');
    }

    /**
     * Get formatted file size.
     */
    public function getFormattedFileSize(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }
}
