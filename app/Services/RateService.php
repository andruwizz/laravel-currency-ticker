<?php

namespace App\Services;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Contracts\Repositories\RateRepositoryInterface;
use App\Contracts\Services\RateServiceInterface;
use App\Entity\RateEntity;
use Override;

final class RateService implements RateServiceInterface
{
    public function __construct(
        private readonly ExchangeRateClientInterface $exchangeRateClient,
        private readonly RateRepositoryInterface $rateRepository
    ) {}

    #[Override]
    public function getRate()
    {
        return $this->exchangeRateClient->getLatestRate();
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