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
            'idr' => 15500.00,
            'usd' => 1.00,
            'aud' => 1.00,
            'sgd' => 1.00,
        ];

        $data = RateEntity::fromArray($payload);

        $repository = $this->app->make(RateRepository::class);
        $created = $repository->create($data);

        $this->assertDatabaseCount(Rate::class, 1);
        $this->assertSame($payload['date'], $created->date);
        $this->assertSame($payload['idr'], $created->idr);
        $this->assertSame($payload['usd'], $created->usd);
        $this->assertSame($payload['aud'], $created->aud);
        $this->assertSame($payload['sgd'], $created->sgd);
    }
}