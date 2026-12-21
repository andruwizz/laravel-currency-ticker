<?php

namespace App\Contracts\Services;

use App\Models\Rate;

interface RateServiceInterface
{
    public function getRate();
    public function createRate(): void;
}