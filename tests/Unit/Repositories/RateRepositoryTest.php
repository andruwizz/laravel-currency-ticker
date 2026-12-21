<?php

namespace Tests\Unit\Repositories;

use App\Entity\RateEntity;
use App\Models\Rate;
use App\Repositories\RateRepository;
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
}