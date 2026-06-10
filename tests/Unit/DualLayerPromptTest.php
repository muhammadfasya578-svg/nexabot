<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\AI\AIResponseService;

class DualLayerPromptTest extends TestCase
{
    /**
     * Test that cleanResponseContent correctly strips reasoning/metadata lines.
     */
    public function test_clean_response_content(): void
    {
        $dirtyResponse = "System Instructions:\n" .
            "Rule: Always be polite.\n" .
            "Is it friendly? Yes.\n" .
            "Is it a direct reply? Yes. Halo Kak! Ada yang bisa Rara bantu?";

        $cleaned = AIResponseService::cleanResponseContent($dirtyResponse);

        $this->assertEquals("Halo Kak! Ada yang bisa Rara bantu?", $cleaned);
    }

    /**
     * Test that cleanResponseContent strips bullet thinking prefix.
     */
    public function test_clean_response_bullet_stripping(): void
    {
        $dirtyResponse = "* Halo Kak! Ada yang bisa Rara bantu?\n" .
            "- Boleh kasih tahu nama Kakak?";

        $cleaned = AIResponseService::cleanResponseContent($dirtyResponse);

        $expected = "Halo Kak! Ada yang bisa Rara bantu?\nBoleh kasih tahu nama Kakak?";
        $this->assertEquals($expected, $cleaned);
    }

    /**
     * Test that cleanResponseContent strips the exact checklist leakage shown in the screenshot.
     */
    public function test_clean_response_gemma_checklist_leakage(): void
    {
        $dirtyResponse = "User says: \"HalloHallo\"\n" .
            "Incorrect (Too formal):* \"Halo, selamat datang di Pusat Tebus Emas. Apakah Anda ingin menebus emas atau menjual emas?\"\n" .
            "Correct (Kak Rara style):* \"Halo juga Kak! 😊 Ada yang bisa Rara bantu? Kakak mau tebus emas yang masih digadaikan atau mau jual emas langsung nih? 🙏\"\n" .
            "Friendly/Warm/Casual? Yes.\n" .
            "\"Kak\" used? Yes.\n" .
            "Emojis used? Yes (😊, 🙏).\n" .
            "Follows Step 1? Yes.Halo juga Kak! 😊 Ada yang bisa Rara bantu? Kakak mau tebus emas yang masih digadaikan atau mau jual emas langsung nih? 🙏";

        $cleaned = AIResponseService::cleanResponseContent($dirtyResponse);

        $expected = "Halo juga Kak! 😊 Ada yang bisa Rara bantu? Kakak mau tebus emas yang masih digadaikan atau mau jual emas langsung nih? 🙏";

        $this->assertEquals($expected, $cleaned);
    }

    /**
     * Test that cleanResponseContent correctly handles a response that contains only the closing </think> tag.
     */
    public function test_clean_response_cutoff_think_block(): void
    {
        $dirtyResponse = "I should say halo.\nSo, \"Hai Kak!\"\n</think>\nActual reply: Halo Kak!";
        $cleaned = AIResponseService::cleanResponseContent($dirtyResponse);
        $this->assertEquals("Actual reply: Halo Kak!", $cleaned);
    }
}
