<?php

namespace App\Http\Clients;

use App\Contracts\Clients\ExchangeRateClientInterface;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use JsonException;

final class ExchangeRateClient implements ExchangeRateClientInterface
{
    private readonly string $baseUrl;
    private readonly string $apiKey;
    private readonly string $baseCurrency;
    private readonly string $targetCurrency;

    public function __construct()
    {
        $this->baseUrl = config('services.api_layer.base_url', '');
        $this->apiKey = config('services.api_layer.api_key', '');
        $this->baseCurrency = 'USD';
        $this->targetCurrency = 'IDR,AUD,SGD';
    }

    /**
     * Get Latest Exchange Rate
     * 
     * @return array
     * 
     * @throws \Illuminate\Http\Client\HttpClientException
     */
    public final function getLatestRate(): array
    {
        $response = $this->dispatchRequest();
        
        return match(true) {
            $response->successful() => $this->handleSuccessResponse($response),
            $response->clientError() => throw new HttpClientException("Client Error!"),
            $response->serverError() => throw new HttpClientException("Server Error!"),
        };
    }

    /**
     * Dispatch Http Request
     * 
     * @return \Illuminate\Http\Client\Response
     */
    private function dispatchRequest(): Response
    {
        return Http::baseUrl($this->baseUrl)
            ->asJson()
            ->acceptJson()
            ->withQueryParameters([
                'access_key' => $this->apiKey,
                'base' => $this->baseCurrency,
                'symbols' => explode(",", $this->targetCurrency)
            ])
            ->timeout(5)
            ->get('/latest');
    }

    /**
     * Handle Success Response 
     * 
     * @param \Illuminate\Http\Client\Response $response
     * @return array
     * 
     * @throws \JsonException
     */
    private function handleSuccessResponse(Response $response): array
    {
        $res = json_decode($response->body(), false);
        if (is_null($res)) {
            throw new JsonException("Failed to decode JSON!");
        }

        return [
            'timestamp' => $res->timestamp,
            'base' => $res->base,
            'date' => $res->date,
            'rates' => $res->rates,
        ];
    }
}