<?php

namespace Tests\Unit\Services;

use App\Contracts\Clients\ExchangeRateClientInterface;
use App\Contracts\Repositories\RateRepositoryInterface;
use App\Entity\RateEntity;
use App\Events\RateUpdated;
use App\Models\Rate;
use App\Services\RateService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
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
        $cached = [
            'date' => '2026-10-02',
            'idr' => '15500.00',
            'usd' => '1.00',
            'aud' => '1.00',
            'sgd' => '1.00',
        ];

        Cache::shouldReceive('get')
            ->once()
            ->with(RateService::CACHE_KEY)
            ->andReturn($cached);

        $service = $this->app->make(RateService::class);

        $this->assertSame($cached, $service->getRate());
    }

    /**
     * Test get rate from repository when cache empty
     * 
     * @return void
     */
    public function test_get_rate_fetches_from_repository_when_caches_empty(): void
    {
        $mockData = [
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

        $created = Rate::query()->make($mockData);
        $created->id = Str::uuid()->toString();
        $expected = $created->only(['date', 'idr', 'usd', 'aud', 'sgd']);

        Cache::shouldReceive('get')
            ->once()
            ->with(RateService::CACHE_KEY)
            ->andReturnNull();

        Cache::shouldReceive('set')
            ->once()
            ->with(RateService::CACHE_KEY, $expected, 60)
            ->andReturnTrue();

        $this->mock(
            RateRepositoryInterface::class,
            fn (MockInterface $mock) => $mock->shouldReceive('getLatest')
                ->once()
                ->andReturn($created)
        );

        $service = $this->app->make(RateService::class);

        $this->assertSame($expected, $service->getRate());
    }

    /**
     * Test create new rate
     * 
     * @return void
     */
    public function test_create_rate_success(): void
    {
        $apiResponse = [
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
            fn (MockInterface $mock) => $mock->shouldReceive('getLatestRate')
                ->once()
                ->andReturn($apiResponse)
        );

        $mockData = RateEntity::fromArray($apiResponse);
        $created = Rate::query()->make($mockData->toArray());
        $created->id = Str::uuid()->toString();

        $this->mock(
            RateRepositoryInterface::class,
            function (MockInterface $mock) use ($created) {
                $mock->shouldReceive('getByDate')
                    ->once()
                    ->andReturnNull();

                $mock->shouldReceive('create')
                    ->once()
                    ->andReturn($created);

                return $mock;
            }
        );

        Event::fake([RateUpdated::class]);

        $service = $this->app->make(RateService::class);

        $service->createRate();

        Event::assertDispatched(RateUpdated::class);
        $this->assertNotNull($created->id);
        $this->assertSame($apiResponse['date'], $created->date);
        $this->assertSame($apiResponse['rates']['IDR'], $created->idr);
        $this->assertSame($apiResponse['rates']['USD'], $created->usd);
        $this->assertSame($apiResponse['rates']['AUD'], $created->aud);
        $this->assertSame($apiResponse['rates']['SGD'], $created->sgd);
    }

    /**
     * Test update existing rate
     * 
     * @return void
     */
    public function test_update_rate_success(): void
    {
        $apiResponse1 = [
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

        $apiResponse2 = [
            'timestamp' => 1790917750,
            'base' => 'USD',
            'date' => '2026-10-02',
            'rates' => [
                'IDR' => 16500.00,
                'USD' => 2.00,
                'AUD' => 2.00,
                'SGD' => 2.00,
            ],
        ];

        $mockData1 = RateEntity::fromArray($apiResponse1);
        $created = Rate::query()->make($mockData1->toArray());
        $created->id = Str::uuid()->toString();

        $mockData2 = RateEntity::fromArray($apiResponse2);
        $updated = $created->fill($mockData2->toArray());

        $this->mock(
            ExchangeRateClientInterface::class,
            fn (MockInterface $mock) => $mock->shouldReceive('getLatestRate')
                ->once()
                ->andReturn($apiResponse2)
        );

        $this->mock(
            RateRepositoryInterface::class,
            function (MockInterface $mock) use ($created, $updated) {
                $mock->shouldReceive('getByDate')
                    ->once()
                    ->andReturn($created);

                $mock->shouldReceive('updateById')
                    ->once()
                    ->andReturn($updated);

                return $mock;
            }
        );

        Event::fake([RateUpdated::class]);

        $service = $this->app->make(RateService::class);

        $service->createRate();

        Event::assertDispatched(RateUpdated::class);
        $this->assertNotNull($updated->id);
        $this->assertSame($apiResponse2['date'], $updated->date);
        $this->assertSame($apiResponse2['rates']['IDR'], $updated->idr);
        $this->assertSame($apiResponse2['rates']['USD'], $updated->usd);
        $this->assertSame($apiResponse2['rates']['AUD'], $updated->aud);
        $this->assertSame($apiResponse2['rates']['SGD'], $updated->sgd);
    }

    /**
     * Test get rate return null when rate data empty
     * 
     * @return void
     */
    public function test_get_rate_returns_null_when_no_rate_is_stored(): void
    {
        $this->mock(
            RateRepositoryInterface::class,
            fn (MockInterface $mock) => $mock->shouldReceive('getLatest')
                ->once()
                ->andReturnNull()
        );

        $this->assertNull($this->app->make(RateService::class)->getRate());
    }
}
