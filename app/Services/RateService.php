<?php

namespace App\Services;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Contracts\Services\RateServiceInterface;
use Illuminate\Support\Facades\Cache;
use Override;

final class RateService implements RateServiceInterface
{
    const CACHE_KEY = 'exchange-rate-usd';

    public function __construct(private readonly ExchangeRateClientInterface $exchangeRateClient)
    {}

    #[Override]
    public function getRate()
    {
        $cached = Cache::get('exchange-rate-usd');
        if (empty($cached)) {
            $apiResponse = $this->exchangeRateClient->getLatestRate();
            Cache::set(self::CACHE_KEY, $apiResponse, 60);
            return $apiResponse;
        }

        return $cached;
    }
}