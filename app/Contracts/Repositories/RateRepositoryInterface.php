<?php

namespace App\Contracts\Repositories;

use App\Entity\RateEntity;
use App\Models\Rate;

interface RateRepositoryInterface
{
    public function create(RateEntity $rateEntity): ?Rate;
    public function getLatest():? Rate;
    public function getById(string $id): ?Rate;
    public function getByDate(string $date): ?Rate;
    public function updateById(string $id, RateEntity $rateEntity): ?Rate;
}