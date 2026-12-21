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

    #[Override]
    public function getLatest(): ?Rate
    {
        return $this->model->query()->latest('date')->first();
    }

    #[Override]
    public function getById(string $id): ?Rate
    {
        return $this->model->query()->find($id);
    }

    #[Override]
    public function getByDate(string $date): ?Rate
    {
        return $this->model->query()->where('date', $date)->first();
    }

    #[Override]
    public function updateById(string $id, RateEntity $rateEntity): ?Rate
    {
        $this->model->query()->where('id', $id)->update($rateEntity->toArray());

        return $this->getById($id);
    }
}