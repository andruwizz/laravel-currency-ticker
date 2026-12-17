<?php

namespace App\Providers;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Http\Clients\ExchangeRateClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * All of the container singletons that should be registered.
     *
     * @var array
     */
    public $singletons = [
        ExchangeRateClientInterface::class => ExchangeRateClient::class
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
