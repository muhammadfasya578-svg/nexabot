<?php

namespace Tests\Unit;

use App\Services\AI\Providers\GeminiProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiProviderCircuitBreakerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_it_does_not_trip_circuit_breaker_on_network_timeouts(): void
    {
        // Fake a connection timeout exception (cURL error 28)
        Http::fake([
            '*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException(
                    "cURL error 28: Operation timed out after 30002 milliseconds with 0 bytes received"
                );
            }
        ]);

        config(['services.gemini.api_key' => 'test-api-key-with-long-name-12345678']);
        config(['services.gemini.model' => 'gemini-1.5-flash']);

        $provider = new GeminiProvider();
        $keySuffix = substr('test-api-key-with-long-name-12345678', -8);

        try {
            $provider->generateResponse(
                systemPrompt: 'Be helpful.',
                messageHistory: [],
                userMessage: 'Hello'
            );
            $this->fail('Expected ConnectionException to be thrown');
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // Assert that the circuit breaker was NOT tripped
            $this->assertFalse(Cache::has('gemini_cb:' . $keySuffix), 'Circuit breaker should not be tripped on network timeout');
        }
    }

    public function test_it_trips_circuit_breaker_on_quota_errors(): void
    {
        // Fake a 429 Rate Limit response
        Http::fake([
            '*' => Http::response(['error' => 'Rate Limit Exceeded'], 429)
        ]);

        config(['services.gemini.api_key' => 'test-api-key-with-long-name-87654321']);
        config(['services.gemini.model' => 'gemini-1.5-flash']);

        $provider = new GeminiProvider();
        $keySuffix = substr('test-api-key-with-long-name-87654321', -8);

        try {
            $provider->generateResponse(
                systemPrompt: 'Be helpful.',
                messageHistory: [],
                userMessage: 'Hello'
            );
            $this->fail('Expected rate limit exception to be thrown');
        } catch (\Exception $e) {
            // Assert that the circuit breaker WAS tripped
            $this->assertTrue(Cache::has('gemini_cb:' . $keySuffix), 'Circuit breaker should be tripped on 429 rate limit');
        }
    }
}
