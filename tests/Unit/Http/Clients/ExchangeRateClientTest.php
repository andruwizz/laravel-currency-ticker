<?php

namespace Tests\Unit\Http\Clients;

use App\Http\Clients\ExchangeRateClient;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExchangeRateClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventingStrayRequests();

        Config::set('services.api_layer.base_url', 'https://api.example.com');
        Config::set('services.api_layer.api_key', 'test-api-key');
    }

    /**
     * Test get latest exchange rate data success
     * 
     * @return void
     */
    public function test_get_latest_rate_returns_exchange_rate_data_on_success(): void
    {
        Http::fake([
            '*' => Http::response('
                {
                    "success": true,
                    "timestamp": 1790917745,
                    "base": "EUR",
                    "date": "2026-10-02",
                    "rates": {
                        "EUR": 0.12537,
                        "USD": 1.12537,
                        "GBP": 0.851832,
                        "JPY": 177.604168
                    }
                }
            ', Response::HTTP_OK),
        ]);

        $client = new ExchangeRateClient;
        $result = $client->getLatestRate();

        $this->assertSame(1790917745, $result['timestamp']);
        $this->assertSame('EUR', $result['base']);
        $this->assertSame('2026-10-02', $result['date']);

        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.example.com/latest')
        );
    }

    /**
     * Test get latest exchange rate data throws client error
     * 
     * @return void
     */
    public function test_get_latest_rate_throws_exception_on_client_error(): void
    {
        Http::fake([
            '*' => Http::response(['message' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED),
        ]);

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Client Error!');

        (new ExchangeRateClient)->getLatestRate();
    }

    /**
     * Test get latest exchange rate data throws server error
     * 
     * @return void
     */
    public function test_get_latest_rate_throws_exception_on_server_error(): void
    {
        Http::fake([
            '*' => Http::response(['message' => 'Server Error'], Response::HTTP_INTERNAL_SERVER_ERROR),
        ]);

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Server Error!');

        (new ExchangeRateClient)->getLatestRate();
    }

    /**
     * Test missing API settings fail as a request error, not a TypeError
     * 
     * @return void
     */
    public function test_get_latest_rate_throws_client_error_when_api_settings_are_missing(): void
    {
        Config::set('services.api_layer.base_url', null);
        Config::set('services.api_layer.api_key', null);

        Http::fake([
            '*' => Http::response(['message' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED),
        ]);

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Client Error!');

        (new ExchangeRateClient)->getLatestRate();
    }
}
