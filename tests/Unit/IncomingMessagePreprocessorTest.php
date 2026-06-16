<?php

namespace Tests\Unit;

use App\Services\IncomingMessagePreprocessor;
use PHPUnit\Framework\TestCase;

class IncomingMessagePreprocessorTest extends TestCase
{
    public function test_visual_media_returns_placeholder_with_caption(): void
    {
        $preprocessor = new IncomingMessagePreprocessor();

        $result = $preprocessor->preprocess('berapa harga ini?', 'image', [[
            'attachment_type' => 'image',
            'mime_type' => 'image/jpeg',
            'file_url' => 'https://example.com/image.jpg',
        ]]);

        $this->assertSame('[Customer mengirim gambar] berapa harga ini?', $result);
    }

    public function test_text_message_is_forwarded_unchanged(): void
    {
        $preprocessor = new IncomingMessagePreprocessor();

        $result = $preprocessor->preprocess('Halo admin', 'text');

        $this->assertSame('Halo admin', $result);
    }

    public function test_sticker_is_treated_as_visual_media(): void
    {
        $preprocessor = new IncomingMessagePreprocessor();

        $this->assertTrue($preprocessor->isVisualMedia('sticker'));
    }
}
