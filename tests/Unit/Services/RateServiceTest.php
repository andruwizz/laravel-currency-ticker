<?php

namespace Tests\Unit\Services;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Contracts\Repositories\RateRepositoryInterface;
use App\Entity\RateEntity;
use App\Models\Rate;
use App\Repositories\RateRepository;
use App\Services\RateService;
use Illuminate\Support\Facades\Cache;
use Mockery\MockInterface;
use Tests\TestCase;

class RateServiceTest extends TestCase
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
            'rates' => [
                'IDR' => 15500.00,
                'USD' => 1.00,
                'AUD' => 1.00,
                'SGD' => 1.00,
            ],
        ];

        Cache::shouldReceive('get')
            ->once()
            ->with(RateService::CACHE_KEY)
            ->andReturn($expected);

        $service = $this->app->make(RateService::class);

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
            'rates' => [
                'IDR' => 15500.00,
                'USD' => 1.00,
                'AUD' => 1.00,
                'SGD' => 1.00,
            ],
        ];

        Cache::shouldReceive('get')
            ->once()
            ->with(RateService::CACHE_KEY)
            ->andReturn(null);

         Cache::shouldReceive('set')
            ->once()
            ->with(RateService::CACHE_KEY, $expected, 60);

        $this->mock(
            ExchangeRateClientInterface::class,
            fn (MockInterface $mock) =>
                $mock->shouldReceive('getLatestRate')
                    ->once()
                    ->andReturn($expected)
        );

        $service = $this->app->make(RateService::class);

        $this->assertSame($expected, $service->getRate());
    }

    public function test_create_rate_success(): void
    {
        $expected = [
            'timestamp' => 1790917745,
            'base' => 'USD',
            'date' => '2026-10-02',
            'rates' => [
                'IDR' => 15500.00,
                'USD' => 1.00,
                'AUD' => 1.00,
                'SGD' => 1.00,
            ],
        ];

        $this->mock(
            ExchangeRateClientInterface::class,
            fn (MockInterface $mock) =>
                $mock->shouldReceive('getLatestRate')
                    ->once()
                    ->andReturn($expected)
        );

        $mockData = RateEntity::fromArray($expected);
        $created = Rate::query()->make($mockData->toArray());

        $this->mock(
            RateRepositoryInterface::class,
            fn (MockInterface $mock) =>
                $mock->shouldReceive('create')
                    ->once()
                    ->andReturn($created)
        );

        $service = $this->app->make(RateService::class);

        $service->createRate();
    }
}
