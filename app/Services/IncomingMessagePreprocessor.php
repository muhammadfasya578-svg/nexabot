<?php

namespace App\Services;

use App\Models\Message;

class IncomingMessagePreprocessor
{
    public const VISUAL_PLACEHOLDER = '[Customer mengirim gambar]';
    public const DOCUMENT_PLACEHOLDER = '[Customer mengirim dokumen]';
    public const AUDIO_PLACEHOLDER = '[Customer mengirim audio]';

    /**
     * @param  array<int, array<string, mixed>>  $attachmentPayloads
     */
    public function preprocess(string $text, string $messageType = 'text', array $attachmentPayloads = [], ?Message $message = null): string
    {
        if ($this->isVisualMedia($messageType, $attachmentPayloads, $message)) {
            $trimmed = trim($text);
            if ($trimmed !== '' && $trimmed !== self::VISUAL_PLACEHOLDER) {
                return self::VISUAL_PLACEHOLDER . ' ' . $trimmed;
            }
            return self::VISUAL_PLACEHOLDER;
        }

        if ($this->isAudioMedia($messageType, $attachmentPayloads, $message)) {
            $trimmed = trim($text);
            if ($trimmed !== '' && $trimmed !== self::AUDIO_PLACEHOLDER) {
                return self::AUDIO_PLACEHOLDER . ' ' . $trimmed;
            }
            return self::AUDIO_PLACEHOLDER;
        }

        if ($this->isDocumentMedia($messageType, $attachmentPayloads, $message)) {
            $trimmed = trim($text);
            if ($trimmed !== '' && $trimmed !== self::DOCUMENT_PLACEHOLDER) {
                return self::DOCUMENT_PLACEHOLDER . ' ' . $trimmed;
            }
            return self::DOCUMENT_PLACEHOLDER;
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

    /**
     * @param  array<int, array<string, mixed>>  $attachmentPayloads
     */
    public function isDocumentMedia(string $messageType, array $attachmentPayloads = [], ?Message $message = null): bool
    {
        $docTypes = [
            'document',
            'document_message',
            'documentmessage',
            'documentMessage',
            'pdf',
            'video',
            'file',
        ];

        if (in_array(strtolower($messageType), $docTypes, true)) {
            return true;
        }

        if ($message) {
            $mime = strtolower((string) ($message->file_mime ?? ''));
            // If it is audio or image, it's not a document media
            if (!empty($mime) && !str_starts_with($mime, 'image/') && !str_starts_with($mime, 'audio/')) {
                return true;
            }

            $fileUrl = (string) ($message->file_url ?? '');
            if (!empty($fileUrl) && !$this->urlLooksLikeImage($fileUrl) && !$this->urlLooksLikeAudio($fileUrl)) {
                return true;
            }

            foreach ($message->attachments as $attachment) {
                $attachmentMime = strtolower((string) $attachment->mime_type);
                if (!empty($attachmentMime) && !str_starts_with($attachmentMime, 'image/') && !str_starts_with($attachmentMime, 'audio/')) {
                    return true;
                }

                $attachmentUrl = (string) ($attachment->file_url ?? '');
                if (!empty($attachmentUrl) && !$this->urlLooksLikeImage($attachmentUrl) && !$this->urlLooksLikeAudio($attachmentUrl)) {
                    return true;
                }
            }
        }

        foreach ($attachmentPayloads as $attachment) {
            $attachmentMime = strtolower((string) ($attachment['mime_type'] ?? ''));
            $attachmentType = strtolower((string) ($attachment['attachment_type'] ?? $attachment['type'] ?? ''));

            if (in_array($attachmentType, $docTypes, true)) {
                return true;
            }

            if (!empty($attachmentMime) && !str_starts_with($attachmentMime, 'image/') && !str_starts_with($attachmentMime, 'audio/')) {
                return true;
            }

            $attachmentUrl = (string) ($attachment['file_url'] ?? '');
            if (!empty($attachmentUrl) && !$this->urlLooksLikeImage($attachmentUrl) && !$this->urlLooksLikeAudio($attachmentUrl)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $attachmentPayloads
     */
    public function isAudioMedia(string $messageType, array $attachmentPayloads = [], ?Message $message = null): bool
    {
        $audioTypes = [
            'audio',
            'audio_message',
            'audiomessage',
            'audioMessage',
            'voice',
            'ptt',
        ];

        if (in_array(strtolower($messageType), $audioTypes, true)) {
            return true;
        }

        if ($message) {
            $mime = strtolower((string) ($message->file_mime ?? ''));
            if (str_starts_with($mime, 'audio/')) {
                return true;
            }

            $fileUrl = (string) ($message->file_url ?? '');
            if ($this->urlLooksLikeAudio($fileUrl)) {
                return true;
            }

            foreach ($message->attachments as $attachment) {
                $attachmentMime = strtolower((string) $attachment->mime_type);
                if (str_starts_with($attachmentMime, 'audio/')) {
                    return true;
                }

                if ($this->urlLooksLikeAudio((string) ($attachment->file_url ?? ''))) {
                    return true;
                }
            }
        }

        foreach ($attachmentPayloads as $attachment) {
            $attachmentMime = strtolower((string) ($attachment['mime_type'] ?? ''));
            $attachmentType = strtolower((string) ($attachment['attachment_type'] ?? $attachment['type'] ?? ''));

            if (in_array($attachmentType, $audioTypes, true)) {
                return true;
            }

            if (str_starts_with($attachmentMime, 'audio/')) {
                return true;
            }

            if ($this->urlLooksLikeAudio((string) ($attachment['file_url'] ?? ''))) {
                return true;
            }
        }

        return false;
    }

    private function urlLooksLikeAudio(string $url): bool
    {
        return (bool) preg_match('/\.(mp3|wav|ogg|m4a|webm|aac|amr|opus)(\?.*)?$/i', $url);
    }

    private function urlLooksLikeImage(string $url): bool
    {
        return (bool) preg_match('/\.(png|jpe?g|gif|webp|bmp)(\?.*)?$/i', $url);
    }
}
