<?php

namespace App\Console\Commands;

use App\Contracts\Services\RateServiceInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:update-rate')]
#[Description('Fetch conversion rate update')]
class UpdateRate extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(RateServiceInterface $service)
    {
        $service->createRate();
    }
}
