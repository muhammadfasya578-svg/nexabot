<?php

namespace App\Services;

use App\Models\Message;

class IncomingMessagePreprocessor
{
    public const VISUAL_PLACEHOLDER = '[Customer mengirim gambar]';

    /**
     * @param  array<int, array<string, mixed>>  $attachmentPayloads
     */
    public function preprocess(string $text, string $messageType = 'text', array $attachmentPayloads = [], ?Message $message = null): string
    {
        if ($this->isVisualMedia($messageType, $attachmentPayloads, $message)) {
            return self::VISUAL_PLACEHOLDER;
        }

        return $text;
    }

    /**
     * @param  array<int, array<string, mixed>>  $attachmentPayloads
     */
    public function isVisualMedia(string $messageType, array $attachmentPayloads = [], ?Message $message = null): bool
    {
        $visualTypes = [
            'image',
            'image_message',
            'imagemessage',
            'image_caption',
            'imagecaption',
            'imageMessage',
            'photo',
            'picture',
            'picture_message',
            'sticker',
        ];

        if (in_array(strtolower($messageType), $visualTypes, true)) {
            return true;
        }

        if ($message) {
            $mime = strtolower((string) ($message->file_mime ?? ''));
            if (str_starts_with($mime, 'image/')) {
                return true;
            }

            $fileUrl = (string) ($message->file_url ?? '');
            if ($this->urlLooksLikeImage($fileUrl)) {
                return true;
            }

            foreach ($message->attachments as $attachment) {
                if (
                    $attachment->isImage()
                    || str_starts_with((string) $attachment->mime_type, 'image/')
                ) {
                    return true;
                }

                if ($this->urlLooksLikeImage((string) ($attachment->file_url ?? ''))) {
                    return true;
                }
            }

            if (!empty($message->image_url) || !empty($message->media_url)) {
                return true;
            }
        }

        foreach ($attachmentPayloads as $attachment) {
            $attachmentMime = strtolower((string) ($attachment['mime_type'] ?? ''));
            $attachmentType = strtolower((string) ($attachment['attachment_type'] ?? $attachment['type'] ?? ''));

            if (str_starts_with($attachmentMime, 'image/') || in_array($attachmentType, $visualTypes, true)) {
                return true;
            }

            if ($this->urlLooksLikeImage((string) ($attachment['file_url'] ?? ''))) {
                return true;
            }
        }

        return false;
    }

    private function urlLooksLikeImage(string $url): bool
    {
        return (bool) preg_match('/\.(png|jpe?g|gif|webp|bmp)(\?.*)?$/i', $url);
    }
}
