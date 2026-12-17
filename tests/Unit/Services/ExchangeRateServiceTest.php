<?php

namespace Tests\Unit\Services;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Services\ExchangeRateService;
use Illuminate\Support\Facades\Cache;
use Mockery\MockInterface;
use Tests\TestCase;

class ExchangeRateServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test get rate from caches
     * 
     * @return void
     */
    public function test_get_rate_fetches_from_caches(): void
    {
        $expected = [
            'timestamp' => 1790917745,
            'base' => 'USD',
            'date' => '2026-10-02',
            'rates' => ['IDR' => 15500.0],
        ];

        Cache::shouldReceive('get')
            ->once()
            ->with(ExchangeRateService::CACHE_KEY)
            ->andReturn($expected);

        $service = $this->app->make(ExchangeRateService::class);

        $this->assertSame($expected, $service->getRate());
    }

    /**
     * Test get rate from client service when cache empty
     * 
     * @return void
     */
    public function test_get_rate_fetches_from_client_when_caches_empty(): void
    {
        $expected = [
            'timestamp' => 1790917745,
            'base' => 'USD',
            'date' => '2026-10-02',
            'rates' => ['IDR' => 15500.0],
        ];

        Cache::shouldReceive('get')
            ->once()
            ->with(ExchangeRateService::CACHE_KEY)
            ->andReturn(null);

         Cache::shouldReceive('set')
            ->once()
            ->with(ExchangeRateService::CACHE_KEY, $expected, 60);

        $this->mock(
            ExchangeRateClientInterface::class,
            fn (MockInterface $mock) =>
                $mock->shouldReceive('getLatestRate')
                    ->once()
                    ->andReturn($expected)
        );

        $service = $this->app->make(ExchangeRateService::class);

        $this->assertSame($expected, $service->getRate());
    }
}
