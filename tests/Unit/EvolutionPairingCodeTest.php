<?php

namespace Tests\Unit;

use App\Services\EvolutionApiService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EvolutionPairingCodeTest extends TestCase
{
    private function makeNonMockService(): EvolutionApiService
    {
        config([
            'services.evolution.url' => 'http://wa-engine:3000',
            'services.evolution.key' => 'test-secret',
        ]);

        $service = new EvolutionApiService();
        $reflection = new \ReflectionProperty(EvolutionApiService::class, 'isMock');
        $reflection->setAccessible(true);
        $reflection->setValue($service, false);

        return $service;
    }

    public function test_normalize_pairing_phone_handles_common_indonesian_and_jid_formats(): void
    {
        $service = $this->makeNonMockService();

        $this->assertSame('6281234567890', $service->normalizePairingPhone('0812-3456-7890'));
        $this->assertSame('6281234567890', $service->normalizePairingPhone('+62 812 3456 7890'));
        $this->assertSame('6281234567890', $service->normalizePairingPhone('62081234567890'));
        $this->assertSame('6281234567890', $service->normalizePairingPhone('006281234567890'));
        $this->assertSame('6281234567890', $service->normalizePairingPhone('6281234567890:12@s.whatsapp.net'));
    }

    public function test_phones_match_handles_local_format_and_baileys_device_jid(): void
    {
        $service = $this->makeNonMockService();

        $this->assertTrue($service->phonesMatch('081234567890', '6281234567890:15@s.whatsapp.net'));
        $this->assertTrue($service->phonesMatch('6281234567890', '6281234567890:1@s.whatsapp.net'));
        $this->assertFalse($service->phonesMatch('6281234567890', '6289999999999:1@s.whatsapp.net'));
    }

    public function test_request_pairing_code_recreates_missing_session_and_retries(): void
    {
        $service = $this->makeNonMockService();

        Http::fake([
            'wa-engine:3000/session/status/sess_1' => Http::response(['connected' => false, 'state' => 'connecting'], 200),
            'wa-engine:3000/session/pairing-code/sess_1' => Http::sequence()
                ->push(['error' => 'Session not found'], 404)
                ->push(['pairingCode' => 'ABCD-EFGH'], 200),
            'wa-engine:3000/session/create' => Http::response(['success' => true], 200),
        ]);

        $code = $service->requestPairingCode('sess_1', '0812-3456-7890');

        $this->assertSame('ABCD-EFGH', $code);
        Http::assertSent(function ($request) {
            return $request->url() === 'http://wa-engine:3000/session/pairing-code/sess_1'
                && $request['phone'] === '6281234567890';
        });
    }

    public function test_request_pairing_code_throws_when_server_returns_empty_code(): void
    {
        $service = $this->makeNonMockService();

        Http::fake([
            'wa-engine:3000/session/status/sess_empty' => Http::response(['connected' => false, 'state' => 'connecting'], 200),
            'wa-engine:3000/session/pairing-code/sess_empty' => Http::response(['code' => ''], 200),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Kode pairing tidak tersedia');

        $service->requestPairingCode('sess_empty', '6281234567890');
    }
}
