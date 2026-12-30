<?php

namespace App\Contracts\Services;

interface RateServiceInterface
{
    public function getRate(): ?array;

    public function createRate(): void;
}
