<?php

namespace App\Services;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Contracts\Repositories\RateRepositoryInterface;
use App\Contracts\Services\RateServiceInterface;
use App\Entity\RateEntity;
use App\Events\RateUpdated;
use Illuminate\Support\Facades\Cache;
use Override;

final class RateService implements RateServiceInterface
{
    const CACHE_KEY = 'exchange-rate';

    public function __construct(
        private readonly ExchangeRateClientInterface $exchangeRateClient,
        private readonly RateRepositoryInterface $rateRepository
    ) {}

    #[Override]
    public function getRate(): ?array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (empty($cached)) {
            $rates = $this->rateRepository->getLatest();
            $data = $rates->only(['date', 'idr', 'usd', 'aud', 'sgd']);
            Cache::set(self::CACHE_KEY, $data, 60);
            return $data;
        }

        return $cached;
    }

    #[Override]
    public function createRate(): void
    {
        $apiResponse = $this->exchangeRateClient->getLatestRate();
        $payload = RateEntity::fromArray($apiResponse);
        $existing = $this->rateRepository->getByDate($payload->date);

        $rate = empty($existing)
            ? $this->rateRepository->create($payload)
            : $this->rateRepository->updateById($existing->id, $payload);
        
        Cache::forget(self::CACHE_KEY);
        RateUpdated::dispatch($rate);
    }
}