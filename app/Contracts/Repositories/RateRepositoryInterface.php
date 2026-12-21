<?php

namespace App\Contracts\Repositories;

use App\Entity\RateEntity;
use App\Models\Rate;

interface RateRepositoryInterface
{
    public function create(RateEntity $rateEntity): ?Rate;
}