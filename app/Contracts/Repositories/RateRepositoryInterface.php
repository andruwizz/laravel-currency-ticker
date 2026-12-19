<?php

namespace App\Contracts\Repositories;

use App\Entity\RateEntity;

interface RateRepositoryInterface
{
    public function create(RateEntity $rateEntity);
}