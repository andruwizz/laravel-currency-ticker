<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Rate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateControllerTest extends TestCase
{
    use RefreshDatabase;
    
    /**
     * Test get latest rate
     * 
     * @return void
     */
    public function test_get_latest_rate(): void
    {
        Rate::factory()->create();

        $response = $this->get(route('api.rates.index'));

        $response->assertStatus(200);
    }
}
