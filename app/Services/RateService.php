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
    const CACHE_KEY = 'exchange-rate-usd';

    public function __construct(
        private readonly ExchangeRateClientInterface $exchangeRateClient,
        private readonly RateRepositoryInterface $rateRepository
    ) {}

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