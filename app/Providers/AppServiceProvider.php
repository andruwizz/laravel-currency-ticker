<?php

namespace App\Providers;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Contracts\Repositories\RateRepositoryInterface;
use App\Contracts\Services\RateServiceInterface;
use App\Http\Clients\ExchangeRateClient;
use App\Repositories\RateRepository;
use App\Services\RateService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * All of the container singletons that should be registered.
     *
     * @var array
     */
    public $singletons = [
        // HTTP Clients
        ExchangeRateClientInterface::class => ExchangeRateClient::class,

        // Repositories
        RateRepositoryInterface::class => RateRepository::class,

        // Services
        RateServiceInterface::class => RateService::class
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
