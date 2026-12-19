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
            'idr' => 15500,
            'usd' => 1,
            'aud' => 1,
            'sgd' => 1,
        ];

        $data = RateEntity::fromArray($payload);

        $repository = $this->app->make(RateRepository::class);
        $repository->create($data);

        $this->assertDatabaseCount(Rate::class, 1);
    }
}