<?php

namespace Tests\Unit\Repositories;

use App\Entity\RateEntity;
use App\Models\Rate;
use App\Repositories\RateRepository;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test create new rate data
     * 
     * @return void
     */
    public function test_create_rate_success(): void
    {
        $payload = [
            'date' => '2026-10-02',
            'rates' => [
                'IDR' => 15500.00,
                'USD' => 1.00,
                'AUD' => 1.00,
                'SGD' => 1.00,
            ]
        ];

        $data = RateEntity::fromArray($payload);

        $repository = $this->app->make(RateRepository::class);
        $created = $repository->create($data);

        $this->assertDatabaseCount(Rate::class, 1);
        $this->assertSame($payload['date'], $created->date);
        $this->assertSame($payload['rates']['IDR'], $created->idr);
        $this->assertSame($payload['rates']['USD'], $created->usd);
        $this->assertSame($payload['rates']['AUD'], $created->aud);
        $this->assertSame($payload['rates']['SGD'], $created->sgd);
    }

    /**
     * Test create rejects a second rate for the same date
     * 
     * @return void
     */
    public function test_create_rate_rejects_duplicate_date(): void
    {
        Rate::factory()->create(['date' => '2026-10-02']);
        $data = RateEntity::fromArray([
            'date' => '2026-10-02',
            'rates' => [
                'IDR' => 15500.00,
                'USD' => 1.00,
                'AUD' => 1.00,
                'SGD' => 1.00,
            ]
        ]);

        $repository = $this->app->make(RateRepository::class);

        $this->expectException(UniqueConstraintViolationException::class);

        $repository->create($data);
    }

    /**
     * Test get rate date by id
     * 
     * @return void
     */
    public function test_get_rate_by_id(): void
    {
        $rate = Rate::factory()->create();

        $repository = $this->app->make(RateRepository::class);

        $result = $repository->getById($rate->id);

        $this->assertNotNull($result);
        $this->assertSame($rate->id, $result->id);
        $this->assertSame($rate->date, $result->date);
        $this->assertSame($rate->idr, $result->idr);
        $this->assertSame($rate->usd, $result->usd);
        $this->assertSame($rate->aud, $result->aud);
        $this->assertSame($rate->sgd, $result->sgd);
    }

    /**
     * Test get rate date by date
     * 
     * @return void
     */
    public function test_get_rate_by_date(): void
    {
        $rate = Rate::factory()->create();

        $repository = $this->app->make(RateRepository::class);

        $result = $repository->getByDate($rate->date);

        $this->assertNotNull($result);
        $this->assertSame($rate->id, $result->id);
        $this->assertSame($rate->date, $result->date);
        $this->assertSame($rate->idr, $result->idr);
        $this->assertSame($rate->usd, $result->usd);
        $this->assertSame($rate->aud, $result->aud);
        $this->assertSame($rate->sgd, $result->sgd);
    }

    /**
     * Test update rate by id
     * 
     * @return void
     */
    public function test_update_rate_by_id(): void
    {
        $rate = Rate::factory()->create();
        $payload = [
            'date' => '2026-10-02',
            'rates' => [
                'IDR' => 15500.02,
                'USD' => 1.02,
                'AUD' => 1.02,
                'SGD' => 1.02,
            ]
        ];

        $data = RateEntity::fromArray($payload);

        $repository = $this->app->make(RateRepository::class);

        $result = $repository->updateById($rate->id, $data);

        $this->assertNotNull($result);
        $this->assertSame($rate->id, $result->id);
        $this->assertSame($payload['date'], $result->date);
        $this->assertSame($payload['rates']['IDR'], $result->idr);
        $this->assertSame($payload['rates']['USD'], $result->usd);
        $this->assertSame($payload['rates']['AUD'], $result->aud);
        $this->assertSame($payload['rates']['SGD'], $result->sgd);
    }

    /**
     * Test get rate latest
     * 
     * @return void
     */
    public function test_get_rate_latest(): void
    {
        $rates = Rate::factory()
            ->count(3)
            ->sequence(
                ['date' => '2026-10-20'],
                ['date' => '2026-10-21'],
                ['date' => '2026-10-22'],
            )
            ->create();
        $repository = $this->app->make(RateRepository::class);

        $result = $repository->getLatest();

        $latest = $rates->last();
        $this->assertSame($latest->id, $result->id);
        $this->assertSame($latest->date, $result->date);
        $this->assertSame($latest->idr, $result->idr);
        $this->assertSame($latest->usd, $result->usd);
        $this->assertSame($latest->aud, $result->aud);
        $this->assertSame($latest->sgd, $result->sgd);
    }
}