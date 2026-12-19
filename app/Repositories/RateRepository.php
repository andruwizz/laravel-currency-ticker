<?php

namespace App\Repositories;

use App\Contracts\Repositories\RateRepositoryInterface;
use App\Entity\RateEntity;
use App\Models\Rate;
use Override;

final class RateRepository implements RateRepositoryInterface
{
    public function __construct(private Rate $model)
    {
        // 
    }

    #[Override]
    public function create(RateEntity $data): ?Rate
    {
        return $this->model->query()->create($data->toArray());
    }
}