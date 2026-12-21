<?php

namespace App\Services;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Contracts\Repositories\RateRepositoryInterface;
use App\Contracts\Services\RateServiceInterface;
use App\Entity\RateEntity;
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
    public function getRate()
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (empty($cached)) {
            $rates = $this->rateRepository->getLatest();
            Cache::set(self::CACHE_KEY, $rates, 60);
            return $rates;
        }

        return $cached;
    }

    #[Override]
    public function createRate(): void
    {
        $apiResponse = $this->exchangeRateClient->getLatestRate();
        $payload = RateEntity::fromArray($apiResponse);

        $rate = $this->rateRepository->getByDate($payload->date);
        if (empty($rate)) {
            $this->rateRepository->create($payload);

            return;
        }

        $this->rateRepository->updateById($rate->id, $payload);
    }
}