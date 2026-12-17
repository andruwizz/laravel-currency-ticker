<?php

namespace App\Contracts\Clients;

interface ExchangeRateClientInterface
{
    public function getLatestRate(): array;
}